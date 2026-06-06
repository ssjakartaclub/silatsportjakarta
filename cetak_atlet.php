<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config/database.php';

// Enforce login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$db = getDB();
$currentRole = $_SESSION['role'];

if (!isset($_GET['id'])) {
    die("ID Atlet tidak ditentukan.");
}

$id = (int)$_GET['id'];

// Enforce athlete restriction: parent/athlete can only print their own card!
if ($currentRole === 'atlet') {
    if ($id !== (int)$_SESSION['atlet_id']) {
        die("Akses ditolak: Anda tidak memiliki izin untuk melihat data atlet lain.");
    }
}

// Fetch Athlete details
$stmt = $db->prepare("SELECT a.*, 
                             GROUP_CONCAT(c.nama_cabang ORDER BY c.nama_cabang SEPARATOR ', ') AS nama_cabang_all,
                             GROUP_CONCAT(c.tipe ORDER BY c.nama_cabang SEPARATOR ', ') AS tipe_cabang_all
                      FROM atlet a 
                      LEFT JOIN atlet_cabang ac ON a.id = ac.id_atlet
                      LEFT JOIN cabang c ON ac.id_cabang = c.id
                      WHERE a.id = ?
                      GROUP BY a.id");
$stmt->execute([$id]);
$atlet = $stmt->fetch();

if (!$atlet) {
    die("Atlet tidak ditemukan.");
}

// Fetch Tournament history
$stmtMatches = $db->prepare("SELECT * FROM pertandingan WHERE id_atlet = ? ORDER BY tanggal DESC");
$stmtMatches->execute([$id]);
$matches = $stmtMatches->fetchAll();

// Calculate Age
$age = '-';
if (!empty($atlet['tanggal_lahir']) && $atlet['tanggal_lahir'] !== '0000-00-00') {
    try {
        $birthDate = new DateTime($atlet['tanggal_lahir']);
        $today = new DateTime();
        $age = $today->diff($birthDate)->y . ' Tahun';
    } catch (Exception $e) {}
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Atlet - <?= htmlspecialchars($atlet['nama_atlet']) ?></title>
    <!-- Google Font: Outfit -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- FontAwesome v6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Outfit', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background-color: #f8fafc;
            color: #0f172a;
        }
        @media print {
            body {
                background-color: #ffffff;
                color: #000000;
            }
            .no-print {
                display: none !important;
            }
            .print-border {
                border-color: #000000 !important;
            }
            .print-bg-gray {
                background-color: #f1f5f9 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body class="p-6 md:p-12 min-h-screen flex flex-col items-center">

    <!-- Action Toolbar (No Print) -->
    <div class="no-print w-full max-w-4xl mb-6 flex items-center justify-between bg-white border border-slate-200 rounded-2xl p-4 shadow-sm">
        <a href="atlet_detail.php?id=<?= $id ?>" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-500 hover:text-slate-800 transition-colors">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali ke Detail Atlet</span>
        </a>
        <button onclick="window.print()" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-4 py-2 rounded-xl transition-all shadow-md shadow-emerald-600/10 flex items-center gap-2">
            <i class="fa-solid fa-print"></i>
            <span>Cetak Profil</span>
        </button>
    </div>

    <!-- Official Profile Sheet -->
    <div class="w-full max-w-4xl bg-white border border-slate-200 print-border rounded-3xl p-8 md:p-12 shadow-xl print:shadow-none relative overflow-hidden space-y-8">
        
        <!-- Document Header (Kop Surat) -->
        <div class="flex items-center gap-6 pb-6 border-b-2 border-emerald-600">
            <!-- Latest SSJ Logo -->
            <img src="logo_ssj.png" alt="Logo SSJ" class="w-20 h-20 md:w-24 md:h-24 object-contain rounded-xl">
            <div>
                <h1 class="text-xl md:text-2xl font-black text-slate-800 tracking-tight uppercase">PERSATUAN PENCAK SILAT SSJ</h1>
                <p class="text-xs md:text-sm text-emerald-600 font-bold tracking-wider uppercase">Sistem Informasi & Database Atlet Resmi</p>
                <p class="text-[10px] md:text-xs text-slate-500 mt-1">Alamat Klub Pusat Silat SSJ • Telp: +62 812-3456-7890 • Email: ssjakarta.club@gmail.com • Website: silatsportjakarta.site.je</p>
            </div>
        </div>

        <!-- Section: Athlete Biodata -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
            <!-- Photo Box -->
            <div class="md:col-span-1 flex flex-col items-center">
                <?php if (!empty($atlet['foto']) && file_exists(__DIR__ . '/assets/img/' . $atlet['foto'])): ?>
                    <img src="assets/img/<?= $atlet['foto'] ?>" alt="<?= htmlspecialchars($atlet['nama_atlet']) ?>" class="w-40 h-48 object-cover border border-slate-300 rounded-2xl shadow-md bg-slate-50">
                <?php else: ?>
                    <div class="w-40 h-48 border-2 border-dashed border-slate-300 rounded-2xl flex flex-col items-center justify-center text-slate-400 bg-slate-50 text-center p-4">
                        <i class="fa-solid fa-user text-4xl mb-2 text-slate-300"></i>
                        <span class="text-[10px] font-semibold">Tidak Ada Foto</span>
                    </div>
                <?php endif; ?>
                <div class="mt-3 text-center">
                    <span class="inline-flex text-[10px] font-bold px-2.5 py-0.5 rounded-full <?= $atlet['status'] === 'Aktif' ? 'bg-emerald-500/10 text-emerald-700' : 'bg-rose-500/10 text-rose-700' ?>">
                        Atlet <?= $atlet['status'] ?>
                    </span>
                </div>
            </div>

            <!-- Details Block -->
            <div class="md:col-span-3 space-y-4">
                <h3 class="text-lg font-bold text-slate-800 border-b pb-1.5 flex items-center gap-1.5">
                    <i class="fa-solid fa-address-card text-emerald-600"></i>
                    <span>Biodata Atlet</span>
                </h3>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3.5 text-sm">
                    <div>
                        <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block">Nama Lengkap</span>
                        <span class="text-slate-800 font-bold text-base"><?= htmlspecialchars($atlet['nama_atlet']) ?></span>
                    </div>
                    <div>
                        <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block">Jenis Kelamin</span>
                        <span class="text-slate-800 font-semibold"><?= htmlspecialchars($atlet['jenis_kelamin']) ?></span>
                    </div>
                    <div>
                        <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block">Tempat, Tanggal Lahir</span>
                        <span class="text-slate-800 font-semibold">
                            <?php if (!empty($atlet['tanggal_lahir']) && $atlet['tanggal_lahir'] !== '0000-00-00'): ?>
                                <?= htmlspecialchars($atlet['tempat_lahir'] ?? '-') ?>, <?= date('d F Y', strtotime($atlet['tanggal_lahir'])) ?>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </span>
                    </div>
                    <div>
                        <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block">Umur</span>
                        <span class="text-slate-800 font-semibold"><?= $age ?></span>
                    </div>
                    <div>
                        <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block">Cabang Latihan</span>
                        <span class="text-slate-800 font-semibold"><?= htmlspecialchars($atlet['nama_cabang_all'] ?? '') ?></span>
                    </div>
                    <div>
                        <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block">Tanggal Registrasi</span>
                        <span class="text-slate-800 font-semibold"><?= date('d F Y', strtotime($atlet['created_at'])) ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section: Document Verifications -->
        <div class="space-y-4">
            <h3 class="text-base font-bold text-slate-800 border-b pb-1.5 flex items-center gap-1.5">
                <i class="fa-solid fa-circle-check text-emerald-600"></i>
                <span>Kelengkapan Berkas Administrasi</span>
            </h3>
            
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                <?php
                $docs = [
                    ['label' => 'Kartu Keluarga (KK)', 'key' => 'file_kk'],
                    ['label' => 'Kartu Identitas Anak (KIA)', 'key' => 'file_kia'],
                    ['label' => 'Akta Kelahiran', 'key' => 'file_akte']
                ];
                foreach ($docs as $doc):
                    $exists = (!empty($atlet[$doc['key']]) && file_exists(__DIR__ . '/assets/img/' . $atlet[$doc['key']]));
                ?>
                    <div class="flex items-center justify-between p-3 rounded-xl border <?= $exists ? 'border-emerald-200 bg-emerald-50/20 text-emerald-800' : 'border-slate-200 bg-slate-50 text-slate-500' ?>">
                        <span class="font-semibold"><?= $doc['label'] ?></span>
                        <span class="font-bold flex items-center gap-1">
                            <i class="fa-solid <?= $exists ? 'fa-check-circle text-emerald-600' : 'fa-times-circle text-slate-400' ?>"></i>
                            <?= $exists ? 'Lengkap' : 'Belum Ada' ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Section: Tournament Achievements -->
        <div class="space-y-4">
            <h3 class="text-base font-bold text-slate-800 border-b pb-1.5 flex items-center gap-1.5">
                <i class="fa-solid fa-trophy text-amber-500"></i>
                <span>Riwayat Kejuaraan & Pertandingan</span>
            </h3>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-300 print-bg-gray bg-slate-50">
                            <th class="py-2.5 px-4 font-bold text-slate-600">Tanggal</th>
                            <th class="py-2.5 px-4 font-bold text-slate-600">Nama Turnamen / Pertandingan</th>
                            <th class="py-2.5 px-4 font-bold text-slate-600">Kategori</th>
                            <th class="py-2.5 px-4 font-bold text-slate-600">Kelas</th>
                            <th class="py-2.5 px-4 font-bold text-slate-600 text-center">Prestasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($matches)): ?>
                            <tr>
                                <td colspan="5" class="py-4 px-4 text-center text-slate-400 italic">Belum ada riwayat pertandingan yang tercatat.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($matches as $match): ?>
                                <tr>
                                    <td class="py-2.5 px-4 text-slate-600 whitespace-nowrap"><?= date('d M Y', strtotime($match['tanggal'])) ?></td>
                                    <td class="py-2.5 px-4">
                                        <div class="text-slate-800 font-bold"><?= htmlspecialchars($match['nama_pertandingan']) ?></div>
                                        <?php if (isset($match['biaya_pendaftaran']) && $match['biaya_pendaftaran'] > 0): ?>
                                            <div class="text-[10px] text-slate-500 font-medium">Biaya: <?= formatRupiah($match['biaya_pendaftaran']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-2.5 px-4 text-slate-700"><?= htmlspecialchars($match['kategori']) ?></td>
                                    <td class="py-2.5 px-4 text-slate-700"><?= htmlspecialchars($match['kelas']) ?></td>
                                    <td class="py-2.5 px-4 text-center whitespace-nowrap">
                                        <span class="font-bold text-slate-800 uppercase tracking-wider text-[10px]">
                                            <?= htmlspecialchars($match['prestasi']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Document Footer / Signatures -->
        <div class="pt-12 flex justify-between text-xs text-slate-600">
            <div>
                <p>Dicetak pada: <b><?= date('d F Y') ?></b></p>
                <p>Oleh: Sistem Informasi Silat SSJ</p>
            </div>
            <div class="text-center w-48">
                <p class="mb-16">Mengetahui,<br><b>Pengurus Pusat Silat SSJ</b></p>
                <div class="border-t border-slate-400 pt-1 font-bold text-slate-800">
                    (................................................)
                </div>
            </div>
        </div>

    </div>

</body>
</html>
