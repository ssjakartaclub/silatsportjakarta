<?php
require_once __DIR__ . '/includes/auth.php';
$db = getDB();

if (!isset($_GET['id'])) {
    die("ID Kejuaraan tidak ditentukan.");
}

$id_kejuaraan = (int)$_GET['id'];

// Fetch Kejuaraan
$stmtK = $db->prepare("SELECT * FROM kejuaraan WHERE id = ?");
$stmtK->execute([$id_kejuaraan]);
$kejuaraan = $stmtK->fetch();

if (!$kejuaraan) {
    die("Kejuaraan tidak ditemukan.");
}

// Fetch all active athletes
$athletes = $db->query("SELECT a.*, c.nama_cabang FROM atlet a JOIN cabang c ON a.id_cabang = c.id WHERE a.status = 'Aktif' ORDER BY a.nama_atlet ASC")->fetchAll();

// Fetch already registered participants for this kejuaraan
$stmtRegistered = $db->prepare("SELECT * FROM pertandingan WHERE id_kejuaraan = ?");
$stmtRegistered->execute([$id_kejuaraan]);
$registeredMatches = $stmtRegistered->fetchAll();

// Index registered matches by id_atlet
$registeredIndexed = [];
foreach ($registeredMatches as $m) {
    $registeredIndexed[$m['id_atlet']] = $m;
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_participants') {
    // Selected athletes (array of IDs)
    $selected_ids = isset($_POST['atlet_ids']) ? array_map('intval', $_POST['atlet_ids']) : [];
    
    try {
        $db->beginTransaction();
        
        // 1. Process unchecked athletes (delete their match registrations)
        foreach ($registeredIndexed as $old_atlet_id => $old_match) {
            if (!in_array($old_atlet_id, $selected_ids)) {
                // Delete cash book entries
                if ($old_match['id_pengeluaran']) {
                    $db->prepare("DELETE FROM pengeluaran WHERE id = ?")->execute([$old_match['id_pengeluaran']]);
                }
                if ($old_match['id_pemasukan']) {
                    $db->prepare("DELETE FROM pemasukan WHERE id = ?")->execute([$old_match['id_pemasukan']]);
                }
                // Delete match
                $db->prepare("DELETE FROM pertandingan WHERE id = ?")->execute([$old_match['id']]);
            }
        }
        
        // 2. Process checked athletes (insert or update)
        foreach ($selected_ids as $atlet_id) {
            // Find athlete name and contingent for cash log & match details
            $athName = '';
            $athCabang = '';
            $athGender = '';
            $athDob = '';
            foreach ($athletes as $ath) {
                if ($ath['id'] === $atlet_id) {
                    $athName = $ath['nama_atlet'];
                    $athCabang = $ath['nama_cabang'];
                    $athGender = $ath['jenis_kelamin'];
                    $athDob = $ath['tanggal_lahir'];
                    break;
                }
            }
            
            // Calculate dynamic age category at the time of the event
            $computedAgeCategory = 'Usia Dini';
            if (!empty($athDob)) {
                try {
                    $birthDate = new DateTime($athDob);
                    $eventDate = new DateTime($kejuaraan['tanggal']);
                    $age = $eventDate->diff($birthDate)->y;
                    if ($age > 15) {
                        $computedAgeCategory = 'Remaja';
                    } elseif ($age > 13) {
                        $computedAgeCategory = 'Pra-Remaja';
                    }
                } catch (Exception $e) {}
            }
            
            $computedGender = ($athGender === 'Laki-laki') ? 'Putra' : (($athGender === 'Perempuan') ? 'Putri' : '');
            
            // Row inputs
            $kategori = trim($_POST['kategori'][$atlet_id] ?? 'Tanding');
            $raw_kelas = trim($_POST['kelas'][$atlet_id] ?? '');
            
            $kelas = $raw_kelas;
            if (!empty($computedGender) && stripos($kelas, $computedGender) === false) {
                $kelas .= ' ' . $computedGender;
            }
            if (stripos($kelas, $computedAgeCategory) === false) {
                $kelas .= ' ' . $computedAgeCategory;
            }
            
            $biaya_pendaftaran = isset($_POST['biaya_pendaftaran'][$atlet_id]) ? (float)$_POST['biaya_pendaftaran'][$atlet_id] : $kejuaraan['biaya'];
            $nominal_dibayar = isset($_POST['nominal_dibayar'][$atlet_id]) ? (float)$_POST['nominal_dibayar'][$atlet_id] : 0.0;
            $tipe_pembayaran = $_POST['tipe_pembayaran'][$atlet_id] ?? 'Atlet Mandiri';
            $status_pembayaran = $_POST['status_pembayaran'][$atlet_id] ?? 'Belum Bayar';
            
            // Auto adjust status and paid values based on type
            if ($biaya_pendaftaran > 0) {
                if ($tipe_pembayaran === 'Kas Klub') {
                    $status_pembayaran = 'Lunas';
                    $nominal_dibayar = $biaya_pendaftaran;
                } else {
                    if ($status_pembayaran === 'Lunas') {
                        $nominal_dibayar = $biaya_pendaftaran;
                    } elseif ($nominal_dibayar >= $biaya_pendaftaran) {
                        $status_pembayaran = 'Lunas';
                        $nominal_dibayar = $biaya_pendaftaran;
                    } elseif ($nominal_dibayar > 0) {
                        $status_pembayaran = 'Dicicil';
                    } else {
                        $status_pembayaran = 'Belum Bayar';
                    }
                }
            } else {
                $nominal_dibayar = 0.0;
                $status_pembayaran = 'Lunas';
            }
            
            // Default prestasi
            $prestasi = 'Partisipasi';
            $keterangan = '';
            
            $id_pengeluaran = null;
            $id_pemasukan = null;
            
            if (isset($registeredIndexed[$atlet_id])) {
                // UPDATE existing registration
                $existing = $registeredIndexed[$atlet_id];
                $id_pengeluaran = $existing['id_pengeluaran'];
                $id_pemasukan = $existing['id_pemasukan'];
                $prestasi = $existing['prestasi']; // keep existing achievement
                $keterangan = $existing['keterangan'];
                
                // Sync cash book logs
                if ($biaya_pendaftaran > 0) {
                    $keterangan_kas = "Pendaftaran Kejuaraan: " . $kejuaraan['nama_kejuaraan'] . " - " . $athName;
                    
                    // Case A: Paid by Club (Kas Klub)
                    if ($tipe_pembayaran === 'Kas Klub') {
                        // Delete pemasukan if exists
                        if ($id_pemasukan) {
                            $db->prepare("DELETE FROM pemasukan WHERE id = ?")->execute([$id_pemasukan]);
                            $id_pemasukan = null;
                        }
                        // Insert or Update pengeluaran
                        if ($id_pengeluaran) {
                            $db->prepare("UPDATE pengeluaran SET keterangan = ?, nominal = ? WHERE id = ?")->execute([$keterangan_kas, $biaya_pendaftaran, $id_pengeluaran]);
                        } else {
                            $stmtExp = $db->prepare("INSERT INTO pengeluaran (tanggal, keterangan, nominal) VALUES (?, ?, ?)");
                            $stmtExp->execute([$kejuaraan['tanggal'], $keterangan_kas, $biaya_pendaftaran]);
                            $id_pengeluaran = $db->lastInsertId();
                        }
                    } 
                    // Case B: Paid by Athlete (Atlet Mandiri)
                    else {
                        // Delete pengeluaran if exists
                        if ($id_pengeluaran) {
                            $db->prepare("DELETE FROM pengeluaran WHERE id = ?")->execute([$id_pengeluaran]);
                            $id_pengeluaran = null;
                        }
                        
                        if ($nominal_dibayar > 0) {
                            $keterangan_kas .= ($status_pembayaran === 'Lunas' ? ' (Lunas)' : ' (Cicilan)');
                            // Insert or Update pemasukan
                            if ($id_pemasukan) {
                                $db->prepare("UPDATE pemasukan SET keterangan = ?, nominal = ? WHERE id = ?")->execute([$keterangan_kas, $nominal_dibayar, $id_pemasukan]);
                            } else {
                                $stmtInc = $db->prepare("INSERT INTO pemasukan (tanggal, keterangan, nominal) VALUES (?, ?, ?)");
                                $stmtInc->execute([date('Y-m-d'), $keterangan_kas, $nominal_dibayar]);
                                $id_pemasukan = $db->lastInsertId();
                            }
                        } else {
                            // Status Belum Bayar -> Delete pemasukan if it exists
                            if ($id_pemasukan) {
                                $db->prepare("DELETE FROM pemasukan WHERE id = ?")->execute([$id_pemasukan]);
                                $id_pemasukan = null;
                            }
                        }
                    }
                } else {
                    // Cost = 0 -> delete all associated cash book logs
                    if ($id_pengeluaran) {
                        $db->prepare("DELETE FROM pengeluaran WHERE id = ?")->execute([$id_pengeluaran]);
                        $id_pengeluaran = null;
                    }
                    if ($id_pemasukan) {
                        $db->prepare("DELETE FROM pemasukan WHERE id = ?")->execute([$id_pemasukan]);
                        $id_pemasukan = null;
                    }
                }
                
                // Update pertandingan table
                $stmtUpd = $db->prepare("UPDATE pertandingan SET kategori = ?, kelas = ?, biaya_pendaftaran = ?, nominal_dibayar = ?, tipe_pembayaran = ?, status_pembayaran = ?, id_pengeluaran = ?, id_pemasukan = ?, kontingen = ? WHERE id = ?");
                $stmtUpd->execute([$kategori, $kelas, $biaya_pendaftaran, $nominal_dibayar, $tipe_pembayaran, $status_pembayaran, $id_pengeluaran, $id_pemasukan, $athCabang, $existing['id']]);
                
            } else {
                // INSERT new registration
                if ($biaya_pendaftaran > 0) {
                    $keterangan_kas = "Pendaftaran Kejuaraan: " . $kejuaraan['nama_kejuaraan'] . " - " . $athName;
                    if ($tipe_pembayaran === 'Kas Klub') {
                        $stmtExp = $db->prepare("INSERT INTO pengeluaran (tanggal, keterangan, nominal) VALUES (?, ?, ?)");
                        $stmtExp->execute([$kejuaraan['tanggal'], $keterangan_kas, $biaya_pendaftaran]);
                        $id_pengeluaran = $db->lastInsertId();
                    } else {
                        if ($nominal_dibayar > 0) {
                            $keterangan_kas .= ($status_pembayaran === 'Lunas' ? ' (Lunas)' : ' (Cicilan)');
                            $stmtInc = $db->prepare("INSERT INTO pemasukan (tanggal, keterangan, nominal) VALUES (?, ?, ?)");
                            $stmtInc->execute([date('Y-m-d'), $keterangan_kas, $nominal_dibayar]);
                            $id_pemasukan = $db->lastInsertId();
                        }
                    }
                }
                
                $stmtIns = $db->prepare("INSERT INTO pertandingan (id_atlet, nama_atlet, id_kejuaraan, nama_pertandingan, tanggal, kategori, kelas, prestasi, keterangan, biaya_pendaftaran, nominal_dibayar, tipe_pembayaran, status_pembayaran, id_pengeluaran, id_pemasukan, kontingen) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmtIns->execute([$atlet_id, $athName, $id_kejuaraan, $kejuaraan['nama_kejuaraan'], $kejuaraan['tanggal'], $kategori, $kelas, $prestasi, $keterangan, $biaya_pendaftaran, $nominal_dibayar, $tipe_pembayaran, $status_pembayaran, $id_pengeluaran, $id_pemasukan, $athCabang]);
            }
        }
        
        $db->commit();
        setFlashMessage('success', 'Pendaftaran atlet untuk kejuaraan ini berhasil diperbarui.');
        header("Location: kejuaraan.php?tab=event");
        exit;
    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        setFlashMessage('error', 'Gagal memproses pendaftaran: ' . $e->getMessage());
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Title Section -->
<div class="mb-8 border-b border-dark-border/60 pb-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <a href="kejuaraan.php?tab=event" class="inline-flex items-center gap-1.5 text-xs text-brand-500 hover:text-brand-600 font-bold mb-2 transition-colors">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali ke Kelola Kejuaraan</span>
        </a>
        <h2 class="text-2xl font-extrabold text-dark-text tracking-tight">Ceklis Atlet Keikutsertaan</h2>
        <p class="text-sm text-dark-muted flex items-center gap-2 flex-wrap">
            Event: <span class="text-dark-text font-bold"><?= htmlspecialchars($kejuaraan['nama_kejuaraan']) ?></span>
            <?php if (!empty($kejuaraan['tingkat_kejuaraan'])): ?>
                <span class="inline-flex px-1.5 py-0.5 rounded text-[10px] font-black uppercase tracking-wider bg-indigo-500/10 text-indigo-400 border border-indigo-500/20">
                    <?= htmlspecialchars($kejuaraan['tingkat_kejuaraan']) ?>
                </span>
            <?php endif; ?>
            <span>(<?php 
            if (!empty($kejuaraan['tanggal_selesai']) && $kejuaraan['tanggal_selesai'] !== $kejuaraan['tanggal']) {
                echo date('d/m/Y', strtotime($kejuaraan['tanggal'])) . ' - ' . date('d/m/Y', strtotime($kejuaraan['tanggal_selesai']));
            } else {
                echo date('d/m/Y', strtotime($kejuaraan['tanggal']));
            }
            ?>)</span>
        </p>
    </div>
</div>

<!-- Search & Settings -->
<div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-xl mb-6">
    <div>
        <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2 font-sans">Filter Nama Atlet</label>
        <div class="relative">
            <input type="text" id="athleteSearch" placeholder="Ketik nama atlet untuk menyaring..." class="w-full bg-dark-base border border-dark-border rounded-xl pl-10 pr-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-dark-muted/65">
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-dark-muted text-xs"></i>
        </div>
    </div>
</div>

<!-- Main Form Checklist -->
<form action="daftar_peserta_kejuaraan.php?id=<?= $id_kejuaraan ?>
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">" method="POST">
    <input type="hidden" name="action" value="save_participants">
    
    <div class="bg-dark-card border border-dark-border rounded-2xl overflow-hidden shadow-xl mb-6">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse font-sans text-xs">
                <thead>
                    <tr class="border-b border-dark-border bg-dark-base/55">
                        <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider w-16 text-center">Pilih</th>
                        <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider">Nama Atlet</th>
                        <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider">Cabang Latihan</th>
                        <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider">Kategori *</th>
                        <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider">Kelas *</th>
                        <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider w-36">Biaya Pendaftaran</th>
                        <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider w-36">Nominal Terbayar</th>
                        <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider w-40">Ditanggung *</th>
                        <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider w-36">Status Bayar</th>
                    </tr>
                </thead>
                <tbody id="athleteTableBody" class="divide-y divide-dark-border/60">
                    <?php if (empty($athletes)): ?>
                        <tr>
                            <td colspan="9" class="px-6 py-8 text-center text-dark-muted">Tidak ada atlet aktif terdaftar.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($athletes as $row): 
                            $isRegistered = isset($registeredIndexed[$row['id']]);
                            $matchData = $isRegistered ? $registeredIndexed[$row['id']] : null;
                            
                            $valKategori = $matchData ? $matchData['kategori'] : 'Tanding';
                            $valKelas = $matchData ? $matchData['kelas'] : 'Pra-Remaja';
                            $valBiaya = $matchData ? $matchData['biaya_pendaftaran'] : $kejuaraan['biaya'];
                            $valDibayar = $matchData ? $matchData['nominal_dibayar'] : 0.0;
                            $valTipe = $matchData ? $matchData['tipe_pembayaran'] : 'Atlet Mandiri';
                            $valStatus = $matchData ? $matchData['status_pembayaran'] : 'Belum Bayar';
                        ?>
                            <tr class="hover:bg-dark-border/10 transition-colors duration-150 athlete-row">
                                <td class="px-6 py-4 text-center">
                                    <input type="checkbox" name="atlet_ids[]" value="<?= $row['id'] ?>" <?= $isRegistered ? 'checked' : '' ?> class="w-4 h-4 rounded text-brand-500 bg-dark-base border-dark-border focus:ring-brand-500 focus:ring-offset-dark-card focus:ring-2 cursor-pointer athlete-checkbox">
                                </td>
                                <td class="px-6 py-4 font-bold text-dark-text whitespace-nowrap athlete-name">
                                    <?= htmlspecialchars($row['nama_atlet']) ?>
                                    <span class="block text-[9px] text-dark-muted font-normal mt-0.5"><?= htmlspecialchars($row['jenis_kelamin']) ?></span>
                                </td>
                                <td class="px-6 py-4 text-dark-muted whitespace-nowrap">
                                    <?= htmlspecialchars($row['nama_cabang']) ?>
                                </td>
                                <td class="px-6 py-4">
                                    <select name="kategori[<?= $row['id'] ?>]" data-athlete-id="<?= $row['id'] ?>" class="athlete-kategori-select w-full bg-dark-base border border-dark-border rounded px-2 py-1.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all font-semibold">
                                        <option value="Tanding" <?= $valKategori === 'Tanding' ? 'selected' : '' ?>>Tanding</option>
                                        <option value="Seni" <?= $valKategori === 'Seni' ? 'selected' : '' ?>>Seni</option>
                                    </select>
                                </td>
                                <td class="px-6 py-4">
                                    <select name="kelas[<?= $row['id'] ?>]" id="kelas-select-<?= $row['id'] ?>" data-preselected="<?= htmlspecialchars($valKelas) ?>" class="athlete-kelas-select w-full bg-dark-base border border-dark-border rounded px-2 py-1.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all font-semibold">
                                        <!-- Will be populated dynamically by JS on load/change -->
                                    </select>
                                </td>
                                <td class="px-6 py-4">
                                    <input type="number" step="any" name="biaya_pendaftaran[<?= $row['id'] ?>]" value="<?= (float)$valBiaya ?>" class="w-full bg-dark-base border border-dark-border rounded px-2.5 py-1.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all font-bold text-dark-text">
                                </td>
                                <td class="px-6 py-4">
                                    <input type="number" step="any" name="nominal_dibayar[<?= $row['id'] ?>]" value="<?= (float)$valDibayar ?>" class="w-full bg-dark-base border border-dark-border rounded px-2.5 py-1.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all font-bold text-emerald-400">
                                </td>
                                <td class="px-6 py-4">
                                    <select name="tipe_pembayaran[<?= $row['id'] ?>]" class="w-full bg-dark-base border border-dark-border rounded px-2 py-1.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
                                        <option value="Atlet Mandiri" <?= $valTipe === 'Atlet Mandiri' ? 'selected' : '' ?>>Atlet Mandiri</option>
                                        <option value="Kas Klub" <?= $valTipe === 'Kas Klub' ? 'selected' : '' ?>>Kas Klub</option>
                                    </select>
                                </td>
                                <td class="px-6 py-4">
                                    <select name="status_pembayaran[<?= $row['id'] ?>]" class="w-full bg-dark-base border border-dark-border rounded px-2 py-1.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all font-bold <?= $valStatus === 'Lunas' ? 'text-emerald-400' : ($valStatus === 'Dicicil' ? 'text-amber-400' : 'text-rose-400') ?>" onchange="adjustStatusColor(this)">
                                        <option value="Belum Bayar" class="text-rose-400" <?= $valStatus === 'Belum Bayar' ? 'selected' : '' ?>>Belum Bayar</option>
                                        <option value="Dicicil" class="text-amber-400" <?= $valStatus === 'Dicicil' ? 'selected' : '' ?>>Dicicil</option>
                                        <option value="Lunas" class="text-emerald-400" <?= $valStatus === 'Lunas' ? 'selected' : '' ?>>Lunas</option>
                                    </select>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Action buttons -->
    <div class="flex items-center justify-end gap-3 mb-10">
        <a href="kejuaraan.php?tab=event" class="bg-dark-border text-dark-text text-xs font-semibold px-5 py-3 rounded-xl hover:bg-dark-border/80 transition-all">Batal</a>
        <button type="submit" class="bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold px-6 py-3 rounded-xl transition-all shadow-md shadow-brand-500/10 flex items-center gap-1.5 active:scale-[0.98]">
            <i class="fa-solid fa-circle-check"></i>
            <span>Simpan Peserta Kejuaraan</span>
        </button>
    </div>
</form>

<script>
    // Live Search
    document.getElementById('athleteSearch').addEventListener('input', function(e) {
        const val = e.target.value.toLowerCase();
        const rows = document.querySelectorAll('#athleteTableBody tr.athlete-row');
        rows.forEach(row => {
            const name = row.querySelector('.athlete-name').textContent.toLowerCase();
            if (name.includes(val)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    });

    // Handle dynamically changing status text color on select input
    function adjustStatusColor(selectEl) {
        selectEl.classList.remove('text-rose-400', 'text-emerald-400', 'text-amber-400');
        if (selectEl.value === 'Lunas') {
            selectEl.classList.add('text-emerald-400');
        } else if (selectEl.value === 'Dicicil') {
            selectEl.classList.add('text-amber-400');
        } else {
            selectEl.classList.add('text-rose-400');
        }
    }

    function updateRowKelasOptions(athleteId, preselectedValue = '') {
        const katSelect = document.querySelector(`.athlete-kategori-select[data-athlete-id="${athleteId}"]`);
        const kelasSelect = document.getElementById(`kelas-select-${athleteId}`);
        if (!katSelect || !kelasSelect) return;
        
        const kategori = katSelect.value;
        kelasSelect.innerHTML = '';
        
        let options = [];
        if (kategori === 'Tanding') {
            options = [
                'Kelas Mini',
                'Kelas A', 'Kelas B', 'Kelas C', 'Kelas D', 'Kelas E', 
                'Kelas F', 'Kelas G', 'Kelas H', 'Kelas I', 'Kelas J', 
                'Kelas K', 'Kelas L', 'Kelas M', 'Kelas N', 'Kelas O', 
                'Kelas P', 'Kelas Q', 'Kelas R', 'Kelas S', 'Open'
            ];
        } else if (kategori === 'Seni') {
            options = ['Tunggal', 'Ganda', 'Regu'];
        }
        
        options.forEach(optVal => {
            const opt = document.createElement('option');
            opt.value = optVal;
            opt.textContent = optVal;
            if (optVal === preselectedValue) {
                opt.selected = true;
            }
            kelasSelect.appendChild(opt);
        });
        
        if (preselectedValue && !options.includes(preselectedValue)) {
            const opt = document.createElement('option');
            opt.value = preselectedValue;
            opt.textContent = preselectedValue;
            opt.selected = true;
            kelasSelect.appendChild(opt);
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.athlete-kategori-select').forEach(select => {
            const athleteId = select.getAttribute('data-athlete-id');
            const kelasSelect = document.getElementById(`kelas-select-${athleteId}`);
            const preselected = kelasSelect ? kelasSelect.getAttribute('data-preselected') : '';
            
            updateRowKelasOptions(athleteId, preselected);
            
            select.addEventListener('change', () => {
                updateRowKelasOptions(athleteId);
            });
        });
    });
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
