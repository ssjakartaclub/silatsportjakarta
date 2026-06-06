<?php
require_once __DIR__ . '/config/database.php';
$db = getDB();

$athletes = [
    ['nama' => 'Alina Saraswati', 'kelas' => '5A', 'gender' => 'Perempuan'],
    ['nama' => 'Berryl radif ramadhan', 'kelas' => '5A', 'gender' => 'Laki-laki'],
    ['nama' => 'M FATHAN', 'kelas' => '5A', 'gender' => 'Laki-laki'],
    ['nama' => 'M NUR ALMUSTAJABI', 'kelas' => '5A', 'gender' => 'Laki-laki'],
    ['nama' => 'HAFIDZI ALI', 'kelas' => '5B', 'gender' => 'Laki-laki'],
    ['nama' => 'Adelfio Alyarasy', 'kelas' => '5B', 'gender' => 'Laki-laki'],
    ['nama' => 'ARETHA ZETTA', 'kelas' => '5B', 'gender' => 'Perempuan'],
    ['nama' => 'FAHMI AMMAR S.', 'kelas' => '5B', 'gender' => 'Laki-laki'],
    ['nama' => 'M ARSYA', 'kelas' => '5B', 'gender' => 'Laki-laki'],
    ['nama' => 'M HABIBI', 'kelas' => '5B', 'gender' => 'Laki-laki'],
    ['nama' => 'RAISYA RAHMA', 'kelas' => '5B', 'gender' => 'Perempuan'],
    ['nama' => 'SAFARAZ', 'kelas' => '5B', 'gender' => 'Laki-laki'],
    ['nama' => 'alma alsyafiah', 'kelas' => '5C', 'gender' => 'Perempuan'],
    ['nama' => 'Aqila syaukina muriza', 'kelas' => '5C', 'gender' => 'Perempuan'],
    ['nama' => 'Chayra cintana akbar', 'kelas' => '5C', 'gender' => 'Perempuan'],
    ['nama' => 'EIRENE', 'kelas' => '5C', 'gender' => 'Perempuan'],
    ['nama' => 'Faika zahra wahdana', 'kelas' => '5C', 'gender' => 'Perempuan'],
    ['nama' => 'FAIZ', 'kelas' => '5C', 'gender' => 'Laki-laki'],
    ['nama' => 'Keanu Bilfaqih Mufanti', 'kelas' => '5C', 'gender' => 'Laki-laki'],
    ['nama' => 'KINARA APRILIA', 'kelas' => '5C', 'gender' => 'Perempuan'],
    ['nama' => 'Muhammad Farhan Zein', 'kelas' => '5C', 'gender' => 'Laki-laki'],
    ['nama' => 'Razita Nayyara Azwa', 'kelas' => '5C', 'gender' => 'Perempuan'],
    ['nama' => 'ASLAM SYAFIQ AHMAD', 'kelas' => '5D', 'gender' => 'Laki-laki'],
    ['nama' => 'M FIKRY RAMADHAN', 'kelas' => '5D', 'gender' => 'Laki-laki'],
    ['nama' => 'M MAULIDAN AMMAR', 'kelas' => '5D', 'gender' => 'Laki-laki'],
    ['nama' => 'M RAFA ZAKARIA', 'kelas' => '5D', 'gender' => 'Laki-laki'],
    ['nama' => 'M RIZIQ', 'kelas' => '5D', 'gender' => 'Laki-laki'],
    ['nama' => 'ZAIN', 'kelas' => '5D', 'gender' => 'Laki-laki'],
];

$stmtCabang = $db->query("SELECT id, nama_cabang, tipe FROM cabang");
$cabangs = [];
while ($r = $stmtCabang->fetch(PDO::FETCH_ASSOC)) {
    $cabangs[strtolower($r['nama_cabang'])] = $r;
}

$stmtAtlet = $db->query("SELECT id, nama_atlet, id_cabang FROM atlet");
$existing = $stmtAtlet->fetchAll(PDO::FETCH_ASSOC);

$inserted = 0;
$updated = 0;

$id_cabang = $cabangs['sdn kebon baru 09']['id'];

foreach ($athletes as $a) {
    $nama = $a['nama'];
    $kelas = $a['kelas'];
    $gender = $a['gender'];
    
    $found = false;
    foreach ($existing as $ex) {
        if (stripos($ex['nama_atlet'], $nama) !== false || stripos($nama, $ex['nama_atlet']) !== false) {
            $found = true;
            
            // Tandain jika dia di klub
            $ex_cabang_id = $ex['id_cabang'];
            $ex_tipe = 'Sekolah';
            foreach ($cabangs as $c) {
                if ($c['id'] == $ex_cabang_id) {
                    $ex_tipe = $c['tipe'];
                    break;
                }
            }
            
            $newName = $ex['nama_atlet'];
            if ($ex_tipe === 'Klub' && stripos($ex['nama_atlet'], '(Anak 09)') === false) {
                $newName = $ex['nama_atlet'] . ' (Anak 09)';
            }
            
            $upd = $db->prepare("UPDATE atlet SET nama_atlet = ?, kelas = ?, jenis_kelamin = ?, kategori_usia = 'Usia Dini' WHERE id = ?");
            $upd->execute([$newName, $kelas, $gender, $ex['id']]);
            $updated++;
            break;
        }
    }
    
    if (!$found) {
        $ins = $db->prepare("INSERT INTO atlet (nama_atlet, id_cabang, kelas, jenis_kelamin, kategori_usia, status_registrasi, nominal_registrasi) VALUES (?, ?, ?, ?, 'Usia Dini', 'Belum Bayar', 0)");
        $ins->execute([$nama, $id_cabang, $kelas, $gender]);
        $inserted++;
    }
}

echo "<h1>Sukses Import Data Atlet dari File Absen KB 09</h1>";
echo "<p>Total Inserted Baru: $inserted</p>";
echo "<p>Total Diupdate (Termasuk Jenis Kelamin, Kelas, & Kategori Usia): $updated</p>";
?>
