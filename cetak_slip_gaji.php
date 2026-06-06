<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/club_contact.php';
$db = getDB();
$currentRole = $_SESSION['role'];
$clubContact = getClubContact();

$id_pelatih = isset($_GET['id_pelatih']) ? (int)$_GET['id_pelatih'] : 0;
$defaultPeriod = getDefaultPayrollPeriod();
$selectedMonth = isset($_GET['month']) ? (int)$_GET['month'] : $defaultPeriod['month'];
$selectedYear = isset($_GET['year']) ? (int)$_GET['year'] : $defaultPeriod['year'];
$printMonth = (int)date('n');
$printYear = (int)date('Y');

// Role check
if ($currentRole === 'pelatih') {
    if ($id_pelatih !== (int)$_SESSION['pelatih_id']) {
        die("Akses ditolak: Anda tidak memiliki izin untuk melihat slip gaji pelatih lain.");
    }
} elseif ($currentRole === 'atlet') {
    die("Akses ditolak: Atlet tidak memiliki akses ke fitur ini.");
}

if ($id_pelatih <= 0) {
    die("ID Pelatih tidak valid.");
}

// Fetch pelatih details
$stmt = $db->prepare("SELECT * FROM pelatih WHERE id = ?");
$stmt->execute([$id_pelatih]);
$pelatih = $stmt->fetch();

if (!$pelatih) {
    die("Pelatih tidak ditemukan.");
}

$monthsList = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

// Fetch attendance details for this coach
$sqlBreakdown = "SELECT 
    ap.tanggal,
    c.nama_cabang,
    c.tipe as tipe_cabang,
    c.gaji_pelatih
FROM absen_pelatih ap
JOIN cabang c ON ap.id_cabang = c.id
WHERE ap.id_pelatih = ? 
    AND ap.status = 'Hadir' 
    AND MONTH(ap.tanggal) = ? 
    AND YEAR(ap.tanggal) = ?
ORDER BY ap.tanggal ASC";

$stmtBreakdown = $db->prepare($sqlBreakdown);
$stmtBreakdown->execute([$id_pelatih, $selectedMonth, $selectedYear]);
$breakdowns = $stmtBreakdown->fetchAll();

$totalGaji = 0;
foreach ($breakdowns as $b) {
    $totalGaji += $b['gaji_pelatih'];
}

// Decode bank accounts
$rekList = !empty($pelatih['rekening_bank']) ? json_decode($pelatih['rekening_bank'], true) : [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Slip Gaji - <?= htmlspecialchars($pelatih['nama_pelatih']) ?> - <?= $monthsList[$selectedMonth] ?> <?= $selectedYear ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: 'Inter', sans-serif;
            color: #1e293b;
        }
        .signature-name {
            white-space: nowrap;
            font-size: 11px;
            line-height: 1.3;
            display: inline-block;
            max-width: 100%;
        }
        .signature-line {
            min-width: 220px;
            max-width: 100%;
            margin-left: auto;
            margin-right: auto;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: white;
                color: black;
            }
            .print-border {
                border: 1px solid #cbd5e1 !important;
            }
            .signature-name {
                white-space: nowrap !important;
            }
        }
    </style>
</head>
<body class="bg-slate-50 min-h-screen py-10 print:py-0">

    <!-- Action Bar (Hidden in Print) -->
    <div class="max-w-3xl mx-auto mb-6 px-4 no-print flex justify-between items-center">
        <a href="gaji_pelatih.php?month=<?= $selectedMonth ?>&year=<?= $selectedYear ?>" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600 hover:text-slate-900 bg-white border border-slate-200 px-4 py-2 rounded-xl transition-all shadow-sm">
            ← Kembali ke Laporan Gaji
        </a>
        <button onclick="window.print()" class="inline-flex items-center gap-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 px-5 py-2.5 rounded-xl transition-all shadow-md shadow-emerald-600/10">
            Print / Simpan PDF
        </button>
    </div>

    <!-- Slip Page Container -->
    <div class="max-w-3xl mx-auto bg-white border border-slate-200 shadow-xl rounded-2xl p-8 print:p-0 print:border-none print:shadow-none print:rounded-none">
        
        <!-- Header / Kop Surat -->
        <div class="flex items-center justify-between border-b-2 border-slate-800 pb-5 mb-6">
            <div class="flex items-center gap-4">
                <img src="logo_ssj.png" alt="SSJ Logo" class="w-16 h-16 object-contain" onerror="this.style.display='none'">
                <div>
                    <h1 class="text-xl font-extrabold tracking-tight text-slate-900"><?= htmlspecialchars($clubContact['club_name']) ?></h1>
                    <p class="text-[10px] text-slate-500 font-medium"><?= htmlspecialchars($clubContact['club_subtitle']) ?> — Penggajian & Absensi Pelatih</p>
                    <p class="text-[10px] text-slate-500 font-medium leading-relaxed"><?= htmlspecialchars($clubContact['address']) ?></p>
                    <p class="text-[10px] text-slate-500 font-medium">Email: <?= htmlspecialchars($clubContact['email']) ?> | Web: <?= htmlspecialchars($clubContact['website']) ?></p>
                    <?php if (!empty($clubContact['phones'])): ?>
                    <p class="text-[10px] text-slate-500 font-medium">Telp: <?= htmlspecialchars(implode(' / ', $clubContact['phones'])) ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="text-right shrink-0">
                <span class="inline-block bg-slate-100 text-slate-800 text-[10px] font-extrabold px-3 py-1 rounded-full uppercase tracking-wider mb-2">SLIP GAJI PELATIH</span>
                <p class="text-xs text-slate-500">Periode Gaji: <strong class="text-slate-800"><?= $monthsList[$selectedMonth] ?> <?= $selectedYear ?></strong></p>
                <p class="text-[10px] text-slate-400 mt-0.5">Dicetak: <?= $monthsList[$printMonth] ?> <?= $printYear ?></p>
            </div>
        </div>

        <!-- Coach Information -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div>
                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-1.5">Informasi Pelatih</h3>
                <table class="w-full text-xs">
                    <tr>
                        <td class="py-1 text-slate-500 w-28">Nama Lengkap</td>
                        <td class="py-1 font-bold text-slate-900">: <?= htmlspecialchars($pelatih['nama_pelatih']) ?></td>
                    </tr>
                    <tr>
                        <td class="py-1 text-slate-500">No. Telepon</td>
                        <td class="py-1 text-slate-800">: <?= htmlspecialchars($pelatih['no_telepon']) ?></td>
                    </tr>
                </table>
            </div>
            <div>
                <h3 class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-1.5">Informasi Pembayaran (Transfer)</h3>
                <?php if (empty($rekList)): ?>
                    <p class="text-xs text-rose-500 italic font-semibold">Rekening Bank belum dikonfigurasi di profil.</p>
                <?php else: ?>
                    <div class="space-y-1 text-xs">
                        <?php foreach ($rekList as $rek): ?>
                            <div class="p-2 bg-slate-50 rounded-lg border border-slate-100 print:bg-white print:border-slate-200">
                                <span class="font-bold text-slate-800"><?= htmlspecialchars($rek['bank']) ?></span>
                                <span class="text-slate-500">- <?= htmlspecialchars($rek['no_rek']) ?></span>
                                <span class="text-slate-400 italic">(a.n. <?= htmlspecialchars($rek['nama']) ?>)</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Breakdown Details Table -->
        <div class="mb-8">
            <h3 class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-2.5">Rincian Kegiatan Mengajar</h3>
            <table class="w-full text-left border-collapse text-xs print-border">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold print:bg-slate-100">
                        <th class="px-4 py-2.5 w-10 text-center">No</th>
                        <th class="px-4 py-2.5">Tanggal</th>
                        <th class="px-4 py-2.5">Cabang / Unit Latihan</th>
                        <th class="px-4 py-2.5">Tipe Cabang</th>
                        <th class="px-4 py-2.5 text-right">Fee / Honor</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <?php if (empty($breakdowns)): ?>
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-slate-400 italic">Tidak ada data mengajar/kehadiran pada bulan ini.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($breakdowns as $idx => $b): ?>
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-4 py-2.5 text-center text-slate-500"><?= $idx + 1 ?></td>
                                <td class="px-4 py-2.5"><?= date('d/m/Y', strtotime($b['tanggal'])) ?></td>
                                <td class="px-4 py-2.5 font-semibold text-slate-800"><?= htmlspecialchars($b['nama_cabang']) ?></td>
                                <td class="px-4 py-2.5 text-slate-500"><?= htmlspecialchars($b['tipe_cabang']) ?></td>
                                <td class="px-4 py-2.5 text-right font-bold text-slate-900"><?= formatRupiah($b['gaji_pelatih']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="bg-slate-50 font-bold border-t-2 border-slate-300 print:bg-slate-100">
                        <td colspan="4" class="px-4 py-3 text-right text-slate-700">TOTAL DITERIMA :</td>
                        <td class="px-4 py-3 text-right text-emerald-700 font-black text-sm print:text-black"><?= formatRupiah($totalGaji) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Signature Section -->
        <div class="grid grid-cols-2 gap-10 text-center text-xs mt-12 pt-8 border-t border-slate-100">
            <div class="px-2">
                <p class="text-slate-400 mb-14">Disetujui Oleh,</p>
                <div class="signature-line border-b border-slate-400 pb-1">
                    <strong class="text-slate-800 signature-name">Bendahara Club</strong>
                </div>
            </div>
            <div class="px-2">
                <p class="text-slate-400 mb-14">Diterima Oleh Pelatih,</p>
                <div class="signature-line border-b border-slate-400 pb-1">
                    <strong class="text-slate-800 signature-name"><?= htmlspecialchars($pelatih['nama_pelatih']) ?></strong>
                </div>
            </div>
        </div>

    </div>

    <!-- Auto Print Trigger -->
    <script>
        window.addEventListener('DOMContentLoaded', () => {
            // Uncomment the line below to auto-print upon load
            // window.print();
        });
    </script>
</body>
</html>
