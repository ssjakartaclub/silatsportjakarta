<?php
require_once __DIR__ . '/config/database.php';
$db = getDB();

$names = [
    'ALINA SARASWATI', 'BERRYL RADIF RAMADHAN', 'M FATHAN', 'M NUR ALMUSTAJABI', 
    'HAFIDZI ALI', 'ADELFIO ALYARASY', 'ARETHA ZETTA', 'FAHMI AMMAR S.', 
    'M ARSYA', 'M HABIBI', 'RAISYA RAHMA', 'SAFARAZ', 'ALMA ALSYAFIAH', 
    'AQILA SYAUKINA MURIZA', 'CHAYRA CINTANA AKBAR', 'EIRENE', 'FAIKA ZAHRA WAHDANA', 
    'FAIZ', 'KEANU BILFAQIH MUFANTI', 'KINARA APRILIA', 'MUHAMMAD FARHAN ZEIN', 
    'RAZITA NAYYARA AZWA', 'ASLAM SYAFIQ AHMAD', 'M FIKRY RAMADHAN', 
    'M MAULIDAN AMMAR', 'M RAFA ZAKARIA', 'M RIZIQ', 'ZAIN'
];

$updated = 0;
foreach ($names as $n) {
    $n = trim($n);
    $upd = $db->prepare("UPDATE atlet SET kategori_usia = 'Usia Dini' WHERE nama_atlet = ? OR nama_atlet = ?");
    $upd->execute([$n, $n . ' (Anak 09)']);
    $updated += $upd->rowCount();
}

// Untuk jaga-jaga kalau ada nama yang terlewat tapi tanggal daftarnya hari ini dan di SDN 09
$upd2 = $db->query("UPDATE atlet SET kategori_usia = 'Usia Dini' WHERE id_cabang = (SELECT id FROM cabang WHERE nama_cabang = 'SDN Kebon Baru 09' LIMIT 1) AND DATE(created_at) = CURDATE() AND kategori_usia = 'Pra-Remaja'");
$updated += $upd2->rowCount();

echo "<h1>Sukses Update Usia Dini</h1>";
echo "<p>Total Data Diupdate: $updated</p>";
?>
