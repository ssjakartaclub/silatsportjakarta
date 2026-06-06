<?php
require_once __DIR__ . '/config/database.php';
$db = getDB();

// Fetch settings
$settingsList = $db->query("SELECT setting_key, setting_value FROM ssj_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
$siteTitle = $settingsList['site_title'] ?? 'Silat Sport Jakarta';
$siteDesc = $settingsList['site_description'] ?? 'Silat Sport Jakarta';
$contactWa = $settingsList['contact_whatsapp'] ?? '628123456789';
$socialInstagram = $settingsList['social_instagram'] ?? '';
$socialTiktok = $settingsList['social_tiktok'] ?? '';

$gallery = isset($settingsList['landing_gallery']) ? json_decode($settingsList['landing_gallery'], true) : [];
if (!is_array($gallery)) $gallery = [];

// Filter out invalid/non-existent/empty images
$gallery = array_filter($gallery, function($g) {
    if (empty($g['image'])) return false;
    $filePath = __DIR__ . '/assets/img/' . $g['image'];
    return file_exists($filePath) && filesize($filePath) > 100;
});
$gallery = array_values($gallery);

$pageTitle = "Galeri Kegiatan";
require_once __DIR__ . '/includes/public_header.php';
?>

    <!-- Main Content -->
    <main class="flex-grow">
        <!-- Banner Title Section -->
        <section class="gradient-bg py-16 border-b border-slate-100 relative overflow-hidden">
            <div class="absolute -right-24 -top-24 w-96 h-96 rounded-full bg-brand-500/5 blur-3xl"></div>
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 text-center space-y-4">
                <a href="index.php" class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-600 hover:text-brand-700 transition-colors">
                    <i class="fa-solid fa-arrow-left"></i>
                    Kembali ke Beranda
                </a>
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black text-slate-900 tracking-tight">Galeri Dokumentasi SSJ</h1>
                <div class="w-16 h-1 bg-brand-500 mx-auto rounded-full"></div>
                <p class="text-sm text-slate-500 max-w-lg mx-auto">Kumpulan dokumentasi foto keseruan kegiatan latihan dan kejuaraan dari seluruh cabang Silat Sport Jakarta.</p>
            </div>
        </section>

        <!-- Gallery Grid -->
        <section class="py-16 bg-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <?php if (empty($gallery)): ?>
                    <div class="text-center py-20">
                        <div class="w-16 h-16 rounded-full bg-slate-100 flex items-center justify-center mx-auto text-slate-400 text-2xl mb-4">
                            <i class="fa-solid fa-image"></i>
                        </div>
                        <h3 class="text-base font-bold text-slate-900">Belum ada foto galeri</h3>
                        <p class="text-xs text-slate-500 mt-1">Admin belum mengunggah dokumentasi latihan.</p>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                        <?php foreach ($gallery as $idx => $g): ?>
                            <div class="group relative aspect-[4/3] rounded-2xl overflow-hidden shadow-sm hover:shadow-lg transition-all border border-slate-100 cursor-pointer" onclick="openLightbox(<?= $idx ?>)">
                                <img src="assets/img/<?= htmlspecialchars($g['image']) ?>" alt="Gallery Image" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                
                                <!-- Hover Caption Overlay -->
                                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-slate-950/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300 p-4 flex flex-col justify-end">
                                    <p class="text-xs font-bold text-white leading-snug"><?= htmlspecialchars($g['caption'] ?: '') ?></p>
                                    <span class="text-[9px] text-brand-400 font-bold uppercase tracking-wider mt-1 flex items-center gap-1">
                                        <i class="fa-solid fa-magnifying-glass-plus"></i> Perbesar
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Lightbox Modal -->
        <div id="lightbox" class="fixed inset-0 bg-black/95 backdrop-blur-md z-[100] hidden items-center justify-center p-4">
            <button onclick="closeLightbox()" class="absolute top-6 right-6 text-white/70 hover:text-white text-3xl transition-colors z-20">
                <i class="fa-solid fa-xmark"></i>
            </button>
            
            <!-- Left Arrow -->
            <button onclick="prevLightbox()" class="absolute left-4 sm:left-6 text-white/70 hover:text-white text-3xl transition-colors hover:scale-110 active:scale-95 bg-slate-900/50 p-3 rounded-full hover:bg-slate-800/80 z-20">
                <i class="fa-solid fa-chevron-left"></i>
            </button>
            
            <!-- Right Arrow -->
            <button onclick="nextLightbox()" class="absolute right-4 sm:right-6 text-white/70 hover:text-white text-3xl transition-colors hover:scale-110 active:scale-95 bg-slate-900/50 p-3 rounded-full hover:bg-slate-800/80 z-20">
                <i class="fa-solid fa-chevron-right"></i>
            </button>

            <div class="max-w-4xl w-full flex flex-col items-center gap-4 relative">
                <img id="lightbox-img" src="" alt="Zoomed Image" class="max-h-[80vh] w-auto max-w-full rounded-2xl shadow-2xl object-contain border border-white/10 select-none">
                <p id="lightbox-caption" class="text-sm font-bold text-slate-200 text-center max-w-xl leading-relaxed"></p>
            </div>
        </div>
    </main>

    <!-- Page Specific Script for Lightbox -->
    <script>
        let currentLightboxIdx = 0;
        const galleryItems = <?= json_encode(array_map(function($g) {
            return [
                'src' => 'assets/img/' . $g['image'],
                'caption' => $g['caption'] ?: ''
            ];
        }, $gallery)) ?>;

        function openLightbox(idx) {
            currentLightboxIdx = idx;
            updateLightboxContent();
            const lightbox = document.getElementById('lightbox');
            if (lightbox) {
                lightbox.classList.remove('hidden');
                lightbox.classList.add('flex');
                document.body.style.overflow = 'hidden';
            }
        }
        function updateLightboxContent() {
            const img = document.getElementById('lightbox-img');
            const cap = document.getElementById('lightbox-caption');
            if (img && cap && galleryItems[currentLightboxIdx]) {
                img.src = galleryItems[currentLightboxIdx].src;
                cap.textContent = galleryItems[currentLightboxIdx].caption;
            }
        }
        function nextLightbox() {
            if (galleryItems.length === 0) return;
            currentLightboxIdx = (currentLightboxIdx + 1) % galleryItems.length;
            updateLightboxContent();
        }
        function prevLightbox() {
            if (galleryItems.length === 0) return;
            currentLightboxIdx = (currentLightboxIdx - 1 + galleryItems.length) % galleryItems.length;
            updateLightboxContent();
        }
        function closeLightbox() {
            const lightbox = document.getElementById('lightbox');
            if (lightbox) {
                lightbox.classList.add('hidden');
                lightbox.classList.remove('flex');
                document.body.style.overflow = '';
            }
        }

        document.addEventListener('keydown', function(e) {
            const lightbox = document.getElementById('lightbox');
            if (lightbox && !lightbox.classList.contains('hidden')) {
                if (e.key === 'ArrowRight') {
                    nextLightbox();
                } else if (e.key === 'ArrowLeft') {
                    prevLightbox();
                } else if (e.key === 'Escape') {
                    closeLightbox();
                }
            }
        });
    </script>

<?php
require_once __DIR__ . '/includes/public_footer.php';
?>
