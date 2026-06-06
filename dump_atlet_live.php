<?php
require_once __DIR__ . '/config/database.php';
$db = getDB();
$res = $db->query("SELECT a.id, a.nama_atlet, c.nama_cabang FROM atlet a JOIN atlet_cabang ac ON a.id=ac.id_atlet JOIN cabang c ON ac.id_cabang=c.id WHERE c.tipe='Sekolah'");
$data = $res->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($data);
