<?php
require_once __DIR__ . '/includes/auth.php';
$db = getDB();

// Helper to save setting value
function saveSettingValue($db, $key, $value) {
    $stmt = $db->prepare("SELECT COUNT(*) FROM ssj_settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    if ($stmt->fetchColumn() > 0) {
        $stmtUpdate = $db->prepare("UPDATE ssj_settings SET setting_value = ? WHERE setting_key = ?");
        $stmtUpdate->execute([$value, $key]);
    } else {
        $stmtInsert = $db->prepare("INSERT INTO ssj_settings (setting_key, setting_value) VALUES (?, ?)");
        $stmtInsert->execute([$key, $value]);
    }
}

// Helper for file upload
function uploadLandingImage($fieldName) {
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    
    $file = $_FILES[$fieldName];
    $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
    $fileType = mime_content_type($file['tmp_name']);
    
    if (!in_array($fileType, $allowedTypes)) {
        return 'invalid_type';
    }
    
    if ($file['size'] > 5 * 1024 * 1024) { // Max 5MB
        return 'too_large';
    }
    
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $fileName = 'landing_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
    $targetPath = __DIR__ . '/assets/img/' . $fileName;
    
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return $fileName;
    }
    
    return null;
}

// Get current setting values
$settingsList = $db->query("SELECT setting_key, setting_value FROM ssj_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
$banners = isset($settingsList['landing_banners']) ? json_decode($settingsList['landing_banners'], true) : [];
$gallery = isset($settingsList['landing_gallery']) ? json_decode($settingsList['landing_gallery'], true) : [];

if (!is_array($banners)) $banners = [];
if (!is_array($gallery)) $gallery = [];

// Handle GET delete actions (integrated with premium showCustomConfirm modal)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['delete_banner'])) {
        $index = (int)$_GET['delete_banner'];
        if (isset($banners[$index])) {
            $imageFile = __DIR__ . '/assets/img/' . $banners[$index]['image'];
            if (file_exists($imageFile)) {
                @unlink($imageFile);
            }
            array_splice($banners, $index, 1);
            try {
                saveSettingValue($db, 'landing_banners', json_encode($banners));
                setFlashMessage('success', 'Slide banner berhasil dihapus.');
            } catch (PDOException $e) {
                setFlashMessage('error', 'Gagal menghapus slide: ' . $e->getMessage());
            }
        }
        redirectReferer('pengaturan_landing.php');
        exit;
    }
    
    if (isset($_GET['delete_gallery'])) {
        $index = (int)$_GET['delete_gallery'];
        if (isset($gallery[$index])) {
            $imageFile = __DIR__ . '/assets/img/' . $gallery[$index]['image'];
            if (file_exists($imageFile)) {
                @unlink($imageFile);
            }
            array_splice($gallery, $index, 1);
            try {
                saveSettingValue($db, 'landing_gallery', json_encode($gallery));
                setFlashMessage('success', 'Foto galeri berhasil dihapus.');
            } catch (PDOException $e) {
                setFlashMessage('error', 'Gagal menghapus foto: ' . $e->getMessage());
            }
        }
        redirectReferer('pengaturan_landing.php');
        exit;
    }
}

// Handle form submission to update website configurations
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'save_settings') {
        $settingsToSave = [
            'site_title' => trim($_POST['site_title']),
            'site_description' => trim($_POST['site_description']),
            'hero_heading' => trim($_POST['hero_heading']),
            'hero_subheading' => trim($_POST['hero_subheading']),
            'contact_whatsapp' => trim($_POST['contact_whatsapp']),
            'about_text' => trim($_POST['about_text']),
            'social_instagram' => trim($_POST['social_instagram'] ?? ''),
            'social_tiktok' => trim($_POST['social_tiktok'] ?? '')
        ];

        try {
            $db->beginTransaction();
            foreach ($settingsToSave as $key => $value) {
                saveSettingValue($db, $key, $value);
            }
            $db->commit();
            setFlashMessage('success', 'Pengaturan website berhasil disimpan.');
        } catch (PDOException $e) {
            $db->rollBack();
            setFlashMessage('error', 'Gagal menyimpan pengaturan: ' . $e->getMessage());
        }
    } 
    elseif ($action === 'add_banner') {
        $heading = trim($_POST['banner_heading'] ?? '');
        $subheading = trim($_POST['banner_subheading'] ?? '');
        
        $image = uploadLandingImage('banner_image');
        if ($image === 'invalid_type') {
            setFlashMessage('error', 'Format berkas gambar tidak didukung! Hanya JPG, WebP, dan PNG.');
        } elseif ($image === 'too_large') {
            setFlashMessage('error', 'Ukuran gambar terlalu besar! Maksimal 5MB.');
        } elseif ($image === null) {
            setFlashMessage('error', 'Silakan pilih file gambar untuk banner.');
        } else {
            $banners[] = [
                'image' => $image,
                'heading' => $heading,
                'subheading' => $subheading
            ];
            try {
                saveSettingValue($db, 'landing_banners', json_encode($banners));
                setFlashMessage('success', 'Slide banner berhasil ditambahkan.');
            } catch (PDOException $e) {
                setFlashMessage('error', 'Gagal menambahkan slide banner: ' . $e->getMessage());
            }
        }
    } 
    elseif ($action === 'delete_banner') {
        $index = (int)$_POST['banner_index'];
        if (isset($banners[$index])) {
            $imageFile = __DIR__ . '/assets/img/' . $banners[$index]['image'];
            if (file_exists($imageFile)) {
                @unlink($imageFile);
            }
            array_splice($banners, $index, 1);
            try {
                saveSettingValue($db, 'landing_banners', json_encode($banners));
                setFlashMessage('success', 'Slide banner berhasil dihapus.');
            } catch (PDOException $e) {
                setFlashMessage('error', 'Gagal menghapus slide: ' . $e->getMessage());
            }
        }
    } 
    elseif ($action === 'add_gallery') {
        $caption = trim($_POST['gallery_caption'] ?? '');
        
        $image = uploadLandingImage('gallery_image');
        if ($image === 'invalid_type') {
            setFlashMessage('error', 'Format berkas gambar tidak didukung! Hanya JPG, WebP, dan PNG.');
        } elseif ($image === 'too_large') {
            setFlashMessage('error', 'Ukuran gambar terlalu besar! Maksimal 5MB.');
        } elseif ($image === null) {
            setFlashMessage('error', 'Silakan pilih file gambar untuk galeri.');
        } else {
            $gallery[] = [
                'image' => $image,
                'caption' => $caption
            ];
            try {
                saveSettingValue($db, 'landing_gallery', json_encode($gallery));
                setFlashMessage('success', 'Foto galeri berhasil ditambahkan.');
            } catch (PDOException $e) {
                setFlashMessage('error', 'Gagal menambahkan foto galeri: ' . $e->getMessage());
            }
        }
    } 
    elseif ($action === 'delete_gallery') {
        $index = (int)$_POST['gallery_index'];
        if (isset($gallery[$index])) {
            $imageFile = __DIR__ . '/assets/img/' . $gallery[$index]['image'];
            if (file_exists($imageFile)) {
                @unlink($imageFile);
            }
            array_splice($gallery, $index, 1);
            try {
                saveSettingValue($db, 'landing_gallery', json_encode($gallery));
                setFlashMessage('success', 'Foto galeri berhasil dihapus.');
            } catch (PDOException $e) {
                setFlashMessage('error', 'Gagal menghapus foto: ' . $e->getMessage());
            }
        }
    }

    redirectReferer('pengaturan_landing.php');
    exit;
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Title & Description -->
<div class="mb-8 border-b border-dark-border/60 pb-5">
    <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight">Pengaturan Website</h2>
    <p class="text-sm text-dark-muted">Kustomisasi informasi, slide banner hero, dan galeri kegiatan yang ditampilkan pada halaman utama (landing page).</p>
</div>

<div class="space-y-8 max-w-5xl">
    
    <!-- CARD 1: KONTEN & INFORMASI UMUM -->
    <div class="bg-dark-card border border-dark-border rounded-2xl p-6 md:p-8 shadow-xl">
        <h3 class="text-base font-bold text-slate-900 mb-6 flex items-center gap-2 border-b border-dark-border pb-3">
            <i class="fa-solid fa-sliders text-brand-500"></i>
            <span>1. Konten Teks & SEO Halaman Depan</span>
        </h3>

        <form action="pengaturan_landing.php" method="POST" class="space-y-6">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
            <input type="hidden" name="action" value="save_settings">

            <div class="bg-dark-base/30 border border-dark-border/50 rounded-2xl p-5 space-y-4">
                <h4 class="text-xs font-extrabold text-brand-500 uppercase tracking-widest flex items-center gap-2">
                    <i class="fa-solid fa-magnifying-glass-chart"></i>
                    <span>SEO & Metadata Dasar</span>
                </h4>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Judul Website (Title)</label>
                        <input type="text" name="site_title" value="<?= htmlspecialchars($settingsList['site_title'] ?? '') ?>" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-slate-900 focus:outline-none focus:border-brand-500 transition-all" required>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Kontak WhatsApp Hubungi Kami</label>
                        <input type="text" name="contact_whatsapp" value="<?= htmlspecialchars($settingsList['contact_whatsapp'] ?? '') ?>" placeholder="Format: 62812xxxxxx" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-slate-900 focus:outline-none focus:border-brand-500 transition-all" required>
                        <span class="text-[10px] text-dark-muted mt-1 block">Gunakan kode negara (62...) tanpa tanda '+' atau spasi.</span>
                    </div>
                </div>
                
                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Deskripsi Website (Meta Description)</label>
                    <textarea name="site_description" rows="2" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-slate-900 focus:outline-none focus:border-brand-500 transition-all" required><?= htmlspecialchars($settingsList['site_description'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="bg-dark-base/30 border border-dark-border/50 rounded-2xl p-5 space-y-4">
                <h4 class="text-xs font-extrabold text-brand-500 uppercase tracking-widest flex items-center gap-2">
                    <i class="fa-solid fa-share-nodes"></i>
                    <span>Media Sosial Resmi SSJ</span>
                </h4>
                <p class="text-[10px] text-dark-muted leading-relaxed">Masukkan tautan lengkap ke akun media sosial resmi Silat Sport Jakarta.</p>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Tautan Instagram</label>
                        <input type="url" name="social_instagram" value="<?= htmlspecialchars($settingsList['social_instagram'] ?? '') ?>" placeholder="https://www.instagram.com/username" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-slate-900 focus:outline-none focus:border-brand-500 transition-all">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Tautan TikTok</label>
                        <input type="url" name="social_tiktok" value="<?= htmlspecialchars($settingsList['social_tiktok'] ?? '') ?>" placeholder="https://www.tiktok.com/@username" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-slate-900 focus:outline-none focus:border-brand-500 transition-all">
                    </div>
                </div>
            </div>

            <div class="bg-dark-base/30 border border-dark-border/50 rounded-2xl p-5 space-y-4">
                <h4 class="text-xs font-extrabold text-brand-500 uppercase tracking-widest flex items-center gap-2">
                    <i class="fa-solid fa-rectangle-ad"></i>
                    <span>Hero Section Statis (Default)</span>
                </h4>
                <p class="text-[10px] text-dark-muted leading-relaxed">Informasi ini digunakan sebagai fallback jika Anda tidak memiliki Slide Banner aktif di bawah.</p>
                
                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Judul Utama Banner (Heading)</label>
                    <input type="text" name="hero_heading" value="<?= htmlspecialchars($settingsList['hero_heading'] ?? '') ?>" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-slate-900 focus:outline-none focus:border-brand-500 transition-all" required>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Sub-judul / Tagline Banner (Subheading)</label>
                    <textarea name="hero_subheading" rows="2" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-slate-900 focus:outline-none focus:border-brand-500 transition-all" required><?= htmlspecialchars($settingsList['hero_subheading'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="bg-dark-base/30 border border-dark-border/50 rounded-2xl p-5 space-y-4">
                <h4 class="text-xs font-extrabold text-brand-500 uppercase tracking-widest flex items-center gap-2">
                    <i class="fa-solid fa-info-circle"></i>
                    <span>Profil / Tentang SSJ</span>
                </h4>
                
                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Teks Deskripsi Tentang Kami</label>
                    <textarea name="about_text" rows="4" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-slate-900 focus:outline-none focus:border-brand-500 transition-all" required><?= htmlspecialchars($settingsList['about_text'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-dark-border">
                <button type="submit" class="bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs px-6 py-3 rounded-xl transition-all shadow-md">
                    Simpan Teks & SEO
                </button>
            </div>
        </form>
    </div>

    <!-- CARD 2: SLIDE BANNER HERO (CAROUSEL) -->
    <div class="bg-dark-card border border-dark-border rounded-2xl p-6 md:p-8 shadow-xl">
        <h3 class="text-base font-bold text-slate-900 mb-6 flex items-center gap-2 border-b border-dark-border pb-3">
            <i class="fa-solid fa-images text-brand-500"></i>
            <span>2. Manajemen Slide Banner (Slideshow Halaman Utama)</span>
        </h3>

        <!-- Form Add Banner -->
        <form action="pengaturan_landing.php" method="POST" enctype="multipart/form-data" class="bg-dark-base/30 border border-dark-border/50 rounded-2xl p-5 mb-6 space-y-4">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
            <input type="hidden" name="action" value="add_banner">
            <h4 class="text-xs font-extrabold text-slate-900 uppercase tracking-wider flex items-center gap-1.5">
                <i class="fa-solid fa-plus-circle text-brand-500"></i>
                <span>Tambah Slide Baru</span>
            </h4>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Pilih File Gambar Banner</label>
                    <input type="file" name="banner_image" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-xs text-slate-900 focus:outline-none focus:border-brand-500 transition-all" required>
                    <span class="text-[9px] text-dark-muted mt-1 block">Format: JPG, PNG, WebP (Rasio ideal horizontal 16:9, Maksimal 5MB)</span>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Judul Slide (Heading)</label>
                    <input type="text" name="banner_heading" placeholder="Contoh: Juara Kejurnas Silat 2026" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-slate-900 focus:outline-none focus:border-brand-500 transition-all">
                </div>
            </div>
            
            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Tagline Slide (Subheading)</label>
                <input type="text" name="banner_subheading" placeholder="Teks kecil di bawah judul slide" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-slate-900 focus:outline-none focus:border-brand-500 transition-all">
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs px-5 py-2.5 rounded-xl transition-all shadow-md">
                    Unggah Slide
                </button>
            </div>
        </form>

        <!-- Current Banners List -->
        <div>
            <h4 class="text-xs font-extrabold text-dark-muted uppercase tracking-wider mb-4">Daftar Slide Aktif saat ini</h4>
            
            <?php if (empty($banners)): ?>
                <div class="p-8 text-center text-dark-muted border border-dashed border-dark-border rounded-xl">
                    Belum ada Slide Banner kustom. Menggunakan banner default.
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <?php foreach ($banners as $idx => $b): ?>
                        <div class="bg-dark-base/40 border border-dark-border rounded-xl overflow-hidden shadow-md flex flex-col justify-between">
                            <div class="relative h-40 bg-black">
                                <img src="assets/img/<?= htmlspecialchars($b['image']) ?>" alt="Slide" class="w-full h-full object-cover opacity-80">
                                <div class="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-black/80 to-transparent p-3">
                                    <h5 class="text-xs font-bold text-white truncate"><?= htmlspecialchars($b['heading'] ?: 'Tanpa Judul') ?></h5>
                                    <p class="text-[10px] text-slate-300 truncate mt-0.5"><?= htmlspecialchars($b['subheading'] ?: '-') ?></p>
                                </div>
                            </div>
                            <div class="p-3 bg-dark-card flex items-center justify-between border-t border-dark-border/50">
                                <span class="text-[10px] text-dark-muted font-bold uppercase">Slide #<?= $idx + 1 ?></span>
                                <a href="#" onclick="return showCustomConfirm('Apakah Anda yakin ingin menghapus slide banner ini?', 'pengaturan_landing.php?delete_banner=<?= $idx ?>')" class="text-xs bg-rose-500/10 text-rose-500 border border-rose-500/20 px-3 py-1.5 rounded-lg hover:bg-rose-500 hover:text-white transition-all font-bold flex items-center justify-center gap-1.5" title="Hapus Slide">
                                    <i class="fa-solid fa-trash-can"></i> Hapus
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- CARD 3: GALERI LATIHAN -->
    <div class="bg-dark-card border border-dark-border rounded-2xl p-6 md:p-8 shadow-xl">
        <h3 class="text-base font-bold text-slate-900 mb-6 flex items-center gap-2 border-b border-dark-border pb-3">
            <i class="fa-solid fa-photo-film text-brand-500"></i>
            <span>3. Galeri Kegiatan Latihan</span>
        </h3>

        <!-- Form Add Gallery -->
        <form action="pengaturan_landing.php" method="POST" enctype="multipart/form-data" class="bg-dark-base/30 border border-dark-border/50 rounded-2xl p-5 mb-6 space-y-4">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
            <input type="hidden" name="action" value="add_gallery">
            <h4 class="text-xs font-extrabold text-slate-900 uppercase tracking-wider flex items-center gap-1.5">
                <i class="fa-solid fa-plus-circle text-brand-500"></i>
                <span>Tambah Foto Galeri Baru</span>
            </h4>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Pilih File Foto</label>
                    <input type="file" name="gallery_image" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-xs text-slate-900 focus:outline-none focus:border-brand-500 transition-all" required>
                    <span class="text-[9px] text-dark-muted mt-1 block">Format: JPG, PNG, WebP (Rasio ideal 4:3 or 16:9, Maksimal 5MB)</span>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Deskripsi Singkat / Caption</label>
                    <input type="text" name="gallery_caption" placeholder="Contoh: Latihan sparing rutin sabtu sore" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-slate-900 focus:outline-none focus:border-brand-500 transition-all">
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs px-5 py-2.5 rounded-xl transition-all shadow-md">
                    Unggah Foto
                </button>
            </div>
        </form>

        <!-- Current Gallery List -->
        <div>
            <h4 class="text-xs font-extrabold text-dark-muted uppercase tracking-wider mb-4">Daftar Foto Galeri Aktif</h4>
            
            <?php if (empty($gallery)): ?>
                <div class="p-8 text-center text-dark-muted border border-dashed border-dark-border rounded-xl">
                    Belum ada foto galeri terunggah.
                </div>
            <?php else: ?>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
                    <?php foreach ($gallery as $idx => $g): ?>
                        <div class="bg-dark-base/40 border border-dark-border rounded-xl overflow-hidden shadow-md flex flex-col justify-between group">
                            <div class="relative h-28 bg-black">
                                <img src="assets/img/<?= htmlspecialchars($g['image']) ?>" alt="Galeri" class="w-full h-full object-cover">
                                <div class="absolute inset-0 bg-black/60 opacity-0 group-hover:opacity-100 transition-opacity p-2 flex items-center justify-center text-center">
                                    <p class="text-[9px] text-white leading-snug font-medium line-clamp-3"><?= htmlspecialchars($g['caption'] ?: 'Tanpa Keterangan') ?></p>
                                </div>
                            </div>
                            <div class="p-2 bg-dark-card flex items-center justify-between border-t border-dark-border/50">
                                <span class="text-[8px] text-dark-muted font-bold uppercase">Foto #<?= $idx + 1 ?></span>
                                <a href="#" onclick="return showCustomConfirm('Apakah Anda yakin ingin menghapus foto galeri ini?', 'pengaturan_landing.php?delete_gallery=<?= $idx ?>')" class="text-[9px] text-rose-500 hover:underline font-bold flex items-center justify-center gap-1" title="Hapus Foto">
                                    <i class="fa-solid fa-trash-can"></i> Hapus
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
