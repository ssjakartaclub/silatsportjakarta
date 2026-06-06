<?php
require_once __DIR__ . '/config/database.php';
$db = getDB();

$updates = [
    ['Alina Saraswati', '5A'],
    ['Berryl radif ramadhan', '5A'],
    ['M FATHAN', '5A'],
    ['M NUR ALMUSTAJABI', '5A'],
    ['HAFIDZI ALI', '5B'],
    ['Adelfio Alyarasy', '5B'],
    ['ARETHA ZETTA', '5B'],
    ['FAHMI AMMAR S.', '5B'],
    ['M ARSYA', '5B'],
    ['M HABIBI', '5B'],
    ['RAISYA RAHMA', '5B'],
    ['SAFARAZ', '5B'],
    ['alma alsyafiah', '5C'],
    ['Aqila syaukina muriza', '5C'],
    ['Chayra cintana akbar', '5C'],
    ['EIRENE', '5C'],
    ['Faika zahra wahdana', '5C'],
    ['FAIZ', '5C'],
    ['Keanu Bilfaqih Mufanti', '5C'],
    ['KINARA APRILIA', '5C'],
    ['Muhammad Farhan Zein', '5C'],
    ['Razita Nayyara Azwa', '5C'],
    ['ASLAM SYAFIQ AHMAD', '5D'],
    ['M FIKRY RAMADHAN', '5D'],
    ['M MAULIDAN AMMAR', '5D'],
    ['M RAFA ZAKARIA', '5D'],
    ['M RIZIQ', '5D'],
    ['ZAIN', '5D'],
];

$updated = 0;
foreach ($updates as $u) {
    $stmt = $db->prepare("UPDATE atlet SET kelas = ? WHERE LOWER(nama_atlet) LIKE LOWER(?)");
    $stmt->execute([$u[1], '%' . $u[0] . '%']);
    $updated += $stmt->rowCount();
}

echo "<h1>Update Kelas Selesai</h1>";
echo "<p>Total diupdate: $updated</p>";
?>
