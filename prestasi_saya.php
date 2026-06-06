<?php
require_once __DIR__ . '/includes/auth.php';
if ($currentRole !== 'atlet') {
    setFlashMessage('error', 'Akses ditolak: Halaman ini hanya untuk orang tua / atlet.');
    header('Location: dashboard.php');
    exit;
}

$db = getDB();
$atletId = (int)$_SESSION['atlet_id'];

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'ajukan_prestasi') {
    $nama_pertandingan = trim($_POST['nama_pertandingan']);
    $tanggal = trim($_POST['tanggal']);
    $kategori = trim($_POST['kategori']);
    $kelas = trim($_POST['kelas']);
    $prestasi = trim($_POST['prestasi']);
    $keterangan = trim($_POST['keterangan']);
    
    if (empty($nama_pertandingan) || empty($tanggal) || empty($prestasi) || empty($_FILES['sertifikat']['name'])) {
        setFlashMessage('error', 'Nama Kejuaraan, Tanggal, Hasil, dan file Sertifikat wajib diisi!');
    } else {
        $allowedExts = ['jpg', 'jpeg', 'png', 'pdf'];
        $ext = strtolower(pathinfo($_FILES['sertifikat']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExts)) {
            setFlashMessage('error', 'Format file sertifikat tidak didukung (hanya JPG, PNG, PDF).');
        } else {
            $filename = time() . '_' . rand(1000, 9999) . '_sertifikat.' . $ext;
            $dest = __DIR__ . '/assets/img/' . $filename;
            if (move_uploaded_file($_FILES['sertifikat']['tmp_name'], $dest)) {
                $stmtInsert = $db->prepare("INSERT INTO pertandingan (id_atlet, nama_pertandingan, tanggal, kategori, kelas, prestasi, keterangan, sertifikat, status_pengajuan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending')");
                $stmtInsert->execute([$atletId, $nama_pertandingan, $tanggal, $kategori, $kelas, $prestasi, $keterangan, $filename]);
                setFlashMessage('success', 'Pengajuan prestasi berhasil dikirim dan sedang menunggu validasi pelatih.');
            } else {
                setFlashMessage('error', 'Gagal mengunggah file sertifikat.');
            }
        }
    }
    header("Location: prestasi_saya.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'koreksi_kelas') {
    $id_pertandingan = (int)$_POST['id_pertandingan'];
    $req_kategori = trim($_POST['req_kategori']);
    $req_kelas = trim($_POST['req_kelas']);
    $req_keterangan = trim($_POST['req_keterangan']);
    
    $stmt = $db->prepare("UPDATE pertandingan SET req_kategori = ?, req_kelas = ?, req_keterangan = ?, req_status = 'Pending' WHERE id = ? AND id_atlet = ?");
    $stmt->execute([$req_kategori, $req_kelas, $req_keterangan, $id_pertandingan, $atletId]);
    setFlashMessage('success', 'Pengajuan koreksi kelas tanding berhasil dikirim ke pelatih.');
    header("Location: prestasi_saya.php");
    exit;
}

// Fetch tournament matches
$stmtM = $db->prepare("SELECT * FROM pertandingan WHERE id_atlet = ? ORDER BY tanggal DESC");
$stmtM->execute([$atletId]);
$matches = $stmtM->fetchAll();

// Count medals (only approved)
$goldCount = 0;
$silverCount = 0;
$bronzeCount = 0;
foreach ($matches as $match) {
    if (isset($match['status_pengajuan']) && $match['status_pengajuan'] === 'Pending') continue;
    if ($match['prestasi'] === 'Juara 1') $goldCount++;
    elseif ($match['prestasi'] === 'Juara 2') $silverCount++;
    elseif ($match['prestasi'] === 'Juara 3') $bronzeCount++;
}

// Format Helper
if (!function_exists('formatRupiah')) {
    function formatRupiah($angka) {
        return 'Rp ' . number_format($angka, 0, ',', '.');
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Title -->
<div class="mb-8 border-b border-dark-border/60 pb-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h2 class="text-2xl font-extrabold text-dark-text tracking-tight">Prestasi & Kejuaraan Atlet</h2>
        <p class="text-sm text-dark-muted">Pantau data medali yang diperoleh anak, riwayat pendaftaran tanding, serta ajukan prestasi secara mandiri.</p>
    </div>
    <button onclick="document.getElementById('modal-ajukan').classList.remove('hidden')" class="inline-flex items-center gap-2 bg-gradient-to-r from-brand-600 to-brand-500 hover:from-brand-500 hover:to-brand-600 text-white font-bold text-sm px-5 py-2.5 rounded-xl transition-all shadow-md shadow-brand-500/10 active:scale-[0.98]">
        <i class="fa-solid fa-file-arrow-up"></i>
        <span>Ajukan Prestasi Baru</span>
    </button>
</div>

<!-- Medals Dashboard -->
<div class="grid grid-cols-1 sm:grid-cols-4 gap-6 mb-8">
    <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-indigo-500/10 text-indigo-400 flex items-center justify-center text-xl flex-shrink-0 font-extrabold">
            🏅
        </div>
        <div>
            <span class="text-[9px] text-dark-muted font-bold block uppercase tracking-wider">Total Tanding</span>
            <span class="text-lg font-black text-dark-text"><?= count(array_filter($matches, function($m) { return !isset($m['status_pengajuan']) || $m['status_pengajuan'] === 'Disetujui'; })) ?> Turnamen</span>
        </div>
    </div>
    <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-amber-500/10 text-amber-400 flex items-center justify-center text-xl flex-shrink-0 font-extrabold">
            🥇
        </div>
        <div>
            <span class="text-[9px] text-dark-muted font-bold block uppercase tracking-wider">Medali Emas</span>
            <span class="text-lg font-black text-dark-text"><?= $goldCount ?> Emas</span>
        </div>
    </div>
    <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-slate-400/10 text-slate-300 flex items-center justify-center text-xl flex-shrink-0 font-extrabold">
            🥈
        </div>
        <div>
            <span class="text-[9px] text-dark-muted font-bold block uppercase tracking-wider">Medali Perak</span>
            <span class="text-lg font-black text-dark-text"><?= $silverCount ?> Perak</span>
        </div>
    </div>
    <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-orange-700/10 text-orange-500 flex items-center justify-center text-xl flex-shrink-0 font-extrabold">
            🥉
        </div>
        <div>
            <span class="text-[9px] text-dark-muted font-bold block uppercase tracking-wider">Medali Perunggu</span>
            <span class="text-lg font-black text-dark-text"><?= $bronzeCount ?> Perunggu</span>
        </div>
    </div>
</div>

<!-- Detailed Achievements Table -->
<div class="bg-dark-card border border-dark-border rounded-3xl p-6 shadow-xl">
    <h3 class="text-sm font-extrabold text-dark-text uppercase tracking-wider mb-6 flex items-center gap-2">
        <i class="fa-solid fa-trophy text-amber-400"></i>
        <span>Daftar Riwayat Prestasi Kejuaraan</span>
    </h3>

    <?php if (empty($matches)): ?>
        <div class="py-12 text-center text-dark-muted">
            <i class="fa-solid fa-medal text-4xl mb-3 text-slate-500/30"></i>
            <p class="text-xs">Siswa belum memiliki riwayat pertandingan atau kejuaraan.</p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-dark-border/60 text-dark-muted text-[10px] uppercase font-bold tracking-wider">
                        <th class="py-3 px-4">Tanggal</th>
                        <th class="py-3 px-4">Nama Turnamen</th>
                        <th class="py-3 px-4">Kategori & Kelas</th>
                        <th class="py-3 px-4">Hasil Prestasi</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dark-border/30 text-xs">
                    <?php foreach ($matches as $m): 
                        $medalColor = 'text-slate-400 bg-slate-500/10 border border-slate-500/20';
                        if ($m['prestasi'] === 'Juara 1') $medalColor = 'text-amber-400 bg-amber-500/10 border border-amber-500/20';
                        elseif ($m['prestasi'] === 'Juara 2') $medalColor = 'text-slate-300 bg-slate-400/10 border border-slate-400/20';
                        elseif ($m['prestasi'] === 'Juara 3') $medalColor = 'text-orange-400 bg-orange-500/10 border border-orange-500/20';
                        
                        $isPending = (isset($m['status_pengajuan']) && $m['status_pengajuan'] === 'Pending');
                    ?>
                        <tr class="hover:bg-dark-base/20 transition-all <?= $isPending ? 'opacity-60 bg-yellow-500/5' : 'text-slate-200' ?>">
                            <td class="py-3.5 px-4 font-bold"><?= date('d F Y', strtotime($m['tanggal'])) ?></td>
                            <td class="py-3.5 px-4 font-bold text-dark-text">
                                <?= htmlspecialchars($m['nama_pertandingan']) ?>
                                <?php if (!empty($m['keterangan'])): ?>
                                    <span class="text-[10px] text-dark-muted block mt-1 leading-normal font-normal"><?= htmlspecialchars($m['keterangan']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="font-bold block text-dark-text"><?= htmlspecialchars($m['kategori']) ?></span>
                                <span class="text-[10px] text-dark-muted"><?= htmlspecialchars($m['kelas']) ?></span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider <?= $medalColor ?>">
                                    <?= $m['prestasi'] ?>
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <?php if ($isPending): ?>
                                    <span class="inline-block px-2 py-1 rounded bg-yellow-500/10 text-yellow-500 border border-yellow-500/20 text-[9px] font-bold uppercase tracking-wider animate-pulse">
                                        <i class="fa-solid fa-clock-rotate-left mr-1"></i> Menunggu Validasi
                                    </span>
                                <?php else: ?>
                                    <span class="inline-block px-2 py-1 rounded bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 text-[9px] font-bold uppercase tracking-wider">
                                        <i class="fa-solid fa-check mr-1"></i> Disetujui
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <?php if (isset($m['req_status']) && $m['req_status'] === 'Pending'): ?>
                                    <span class="inline-block px-2 py-1 rounded bg-indigo-500/10 text-indigo-400 border border-indigo-500/20 text-[9px] font-bold uppercase tracking-wider">
                                        Revisi Diproses
                                    </span>
                                <?php elseif (isset($m['req_status']) && $m['req_status'] === 'Ditolak'): ?>
                                    <span class="inline-block px-2 py-1 rounded bg-rose-500/10 text-rose-400 border border-rose-500/20 text-[9px] font-bold uppercase tracking-wider mb-1">Revisi Ditolak</span>
                                    <button type="button" onclick="openKoreksiModal(<?= $m['id'] ?>, '<?= htmlspecialchars($m['kategori']) ?>', '<?= htmlspecialchars($m['kelas']) ?>', '<?= htmlspecialchars($m['nama_pertandingan']) ?>')" class="text-[10px] text-dark-muted hover:text-white transition-colors block ml-auto">
                                        <i class="fa-solid fa-pen-to-square"></i> Ajukan Lagi
                                    </button>
                                <?php else: ?>
                                    <button type="button" onclick="openKoreksiModal(<?= $m['id'] ?>, '<?= htmlspecialchars($m['kategori']) ?>', '<?= htmlspecialchars($m['kelas']) ?>', '<?= htmlspecialchars($m['nama_pertandingan']) ?>')" class="text-[10px] bg-dark-base border border-dark-border px-2.5 py-1.5 rounded hover:bg-dark-border text-dark-text hover:text-white transition-colors">
                                        <i class="fa-solid fa-pen-to-square"></i> Koreksi Kelas
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Ajukan Prestasi -->
<div id="modal-ajukan" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center hidden">
    <div class="bg-dark-card border border-dark-border rounded-3xl w-full max-w-lg overflow-hidden shadow-2xl mx-4 max-h-[90vh] flex flex-col">
        <div class="p-6 border-b border-dark-border flex items-center justify-between">
            <h3 class="text-lg font-extrabold text-white tracking-tight flex items-center gap-2">
                <i class="fa-solid fa-file-arrow-up text-brand-500"></i> Ajukan Prestasi
            </h3>
            <button type="button" onclick="document.getElementById('modal-ajukan').classList.add('hidden')" class="text-dark-muted hover:text-white transition-colors">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
        </div>
        <div class="p-6 overflow-y-auto">
            <form action="prestasi_saya.php" method="POST" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                <input type="hidden" name="action" value="ajukan_prestasi">

                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Nama Kejuaraan / Turnamen <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama_pertandingan" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" placeholder="Contoh: O2SN Tingkat Kota" required>
                </div>
                
                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Tanggal Kejuaraan <span class="text-rose-500">*</span></label>
                    <input type="date" name="tanggal" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Kategori Tanding</label>
                        <input type="text" name="kategori" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" placeholder="Tanding / Seni">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Kelas</label>
                        <input type="text" name="kelas" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" placeholder="Contoh: A / Bebas">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Hasil / Prestasi <span class="text-rose-500">*</span></label>
                    <select name="prestasi" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
                        <option value="Juara 1">Juara 1 (Emas)</option>
                        <option value="Juara 2">Juara 2 (Perak)</option>
                        <option value="Juara 3">Juara 3 (Perunggu)</option>
                        <option value="Juara Harapan">Juara Harapan</option>
                        <option value="Peserta">Peserta</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Upload Sertifikat/Bukti <span class="text-rose-500">*</span></label>
                    <div class="flex items-center justify-center w-full">
                        <label for="sertifikat" class="flex flex-col items-center justify-center w-full h-32 border-2 border-dark-border border-dashed rounded-xl cursor-pointer bg-dark-base hover:bg-dark-border/30 hover:border-brand-500 transition-all">
                            <div class="flex flex-col items-center justify-center pt-5 pb-6">
                                <i class="fa-solid fa-cloud-arrow-up text-2xl text-dark-muted mb-2"></i>
                                <p class="mb-1 text-xs text-dark-muted font-bold"><span class="text-brand-500">Klik untuk upload</span> foto sertifikat</p>
                                <p class="text-[10px] text-dark-muted">JPG, PNG, atau PDF (Max. 2MB)</p>
                            </div>
                            <input id="sertifikat" name="sertifikat" type="file" accept=".jpg,.jpeg,.png,.pdf" class="hidden" required />
                        </label>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Keterangan / Catatan Tambahan</label>
                    <textarea name="keterangan" rows="2" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" placeholder="Opsional"></textarea>
                </div>

                <div class="pt-4 flex items-center justify-end gap-3 border-t border-dark-border">
                    <button type="button" onclick="document.getElementById('modal-ajukan').classList.add('hidden')" class="px-5 py-2.5 rounded-xl text-xs font-bold text-dark-muted hover:text-white transition-colors">Batal</button>
                    <button type="submit" class="bg-gradient-to-r from-brand-600 to-brand-500 hover:from-brand-500 hover:to-brand-600 text-white font-bold text-xs px-5 py-2.5 rounded-xl transition-all shadow-md shadow-brand-500/10 active:scale-[0.98]">
                        Kirim Pengajuan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Koreksi Data -->
<div id="modal-koreksi" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center hidden">
    <div class="bg-dark-card border border-dark-border rounded-3xl w-full max-w-sm overflow-hidden shadow-2xl mx-4 flex flex-col">
        <div class="p-6 border-b border-dark-border flex items-center justify-between bg-dark-card/50">
            <h3 class="text-lg font-extrabold text-white tracking-tight flex items-center gap-2">
                <i class="fa-solid fa-pen-to-square text-brand-500"></i> Koreksi Data
            </h3>
            <button type="button" onclick="document.getElementById('modal-koreksi').classList.add('hidden')" class="text-dark-muted hover:text-white transition-colors">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
        </div>
        <div class="p-6">
            <p class="text-[10px] text-dark-muted mb-4 pb-4 border-b border-dark-border">
                Event: <span id="koreksi-event-name" class="font-bold text-white"></span>
            </p>
            <form action="prestasi_saya.php" method="POST" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                <input type="hidden" name="action" value="koreksi_kelas">
                <input type="hidden" name="id_pertandingan" id="koreksi-id">

                <div>
                    <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Kategori Tanding Sebenarnya</label>
                    <select name="req_kategori" id="koreksi-kategori" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-white focus:outline-none focus:border-brand-500 transition-all font-semibold">
                        <option value="Tanding">Tanding</option>
                        <option value="Seni">Seni</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Kelas Sebenarnya</label>
                    <input type="text" name="req_kelas" id="koreksi-kelas" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-white focus:outline-none focus:border-brand-500 transition-all" required placeholder="Contoh: Kelas A Pra-Remaja">
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Keterangan / Alasan Tambahan</label>
                    <textarea name="req_keterangan" rows="2" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-white focus:outline-none focus:border-brand-500 transition-all" placeholder="Misal: Salah berat badan waktu pendaftaran..."></textarea>
                </div>

                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('modal-koreksi').classList.add('hidden')" class="px-5 py-3 rounded-xl text-xs font-bold text-dark-muted hover:text-white transition-colors">Batal</button>
                    <button type="submit" class="bg-gradient-to-r from-brand-600 to-brand-500 hover:from-brand-500 hover:to-brand-600 text-white font-bold text-xs px-5 py-3 rounded-xl transition-all shadow-md shadow-brand-500/10 active:scale-[0.98]">
                        Ajukan Koreksi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openKoreksiModal(id, kategori, kelas, eventName) {
    document.getElementById('koreksi-id').value = id;
    
    // Auto select kategori if match, else default to Tanding
    const katSelect = document.getElementById('koreksi-kategori');
    if (kategori === 'Seni' || kategori === 'Tanding') {
        katSelect.value = kategori;
    } else {
        katSelect.value = 'Tanding'; // default fallback
    }
    
    document.getElementById('koreksi-kelas').value = kelas;
    document.getElementById('koreksi-event-name').textContent = eventName;
    document.getElementById('modal-koreksi').classList.remove('hidden');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
