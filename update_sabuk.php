<?php
require_once __DIR__ . '/config/database.php';
$db = getDB();

$kuning = [
    "Ahmad Al Zubair", "Ahmad Fatir Al-Rasyid", "Ain'nayya Azmi Zulaikha", "Aina Thalita Zahran", 
    "Alika aulia putri", "Annaya rizky altsani", "Aqila Safitri", "Aqliansyah rizky ramdhani", 
    "Arafah Sriyani", "Arfan Abdul Hafizh", "Assyifah Nuraini putri", "Azzam khalif putra ahmad", 
    "Fahri Ardiansyah", "Falisha aufia Imelda", "Kanaya Azka Divari", "Kaysan humam ali", 
    "Kinanti Alifa Zidni", "Muhamad Abdillah Pratama", "Muhamad rizki mursyidan", 
    "Muhammad adam aydin khalfani", "Muhammad Daffa Zein", "Muhammad Fahry Ardiansyah", 
    "Muhammad nagib muhktar", "Muhammad Nizam ariwibowo", "Muhammad Radika Atharazka", 
    "Raisya Aprilia", "Raysha Ananda", "Sabrina Dirgahayu putri", "Sakinah nisa adzani", 
    "Satria yudha pratama", "Shazia Putri Nugraha", "Shehan adiba varisya", 
    "Talita Adzka Azzahra", "Varisha Almira", "Zarima zoka"
];

$biru = [
    "Sella nurissa", "Shafa az-Zahra", "Shavira nur salihah", "Sahira Aaleyah Rijal", 
    "Rasya Muhammad Athaya", "Muhammad Riski fadilah", "Nur Aulia Rahmah", "Rahadinar putri sujuddi", 
    "Muhammad Al Ghozali", "Muhammad Ammar altaf", "Fatimah Sobrina Fajariyanti", 
    "Delipa Ramadani", "Asyraaf Duta Suhandi", "Aira Nurhaliza", "Ahmad fiqri hadzami", "Abel Anindita Putri"
];

// Get all athletes
$stmt = $db->query("SELECT id, nama_atlet FROM atlet");
$allAthletes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$updated = 0;
$matches = [];

function findBestMatch($name, $athletes) {
    $bestMatch = null;
    $bestScore = 0;
    $nameLower = strtolower(trim($name));
    
    foreach ($athletes as $a) {
        $dbName = strtolower(trim($a['nama_atlet']));
        
        // Exact match
        if ($nameLower === $dbName) {
            return $a['id'];
        }
        
        // similar_text percentage
        similar_text($nameLower, $dbName, $perc);
        if ($perc > $bestScore) {
            $bestScore = $perc;
            $bestMatch = $a['id'];
        }
    }
    
    if ($bestScore > 75) { // 75% similarity threshold
        return $bestMatch;
    }
    return null;
}

$db->beginTransaction();

try {
    // Reset all to Putih first? 
    // "sisanya berarti putih" -> Let's update all athletes to 'Putih' first.
    $db->exec("UPDATE atlet SET sabuk = 'Putih'");
    
    $stmtUpd = $db->prepare("UPDATE atlet SET sabuk = ? WHERE id = ?");
    
    foreach ($kuning as $name) {
        $id = findBestMatch($name, $allAthletes);
        if ($id) {
            $stmtUpd->execute(['Kuning', $id]);
            $updated++;
            $matches[] = "Kuning: $name -> ID $id";
        } else {
            $matches[] = "Kuning: $name -> NO MATCH";
        }
    }
    
    foreach ($biru as $name) {
        $id = findBestMatch($name, $allAthletes);
        if ($id) {
            $stmtUpd->execute(['Biru', $id]);
            $updated++;
            $matches[] = "Biru: $name -> ID $id";
        } else {
            $matches[] = "Biru: $name -> NO MATCH";
        }
    }
    
    $db->commit();
    echo "<h1>Update Sabuk Selesai</h1>";
    echo "<p>Total diupdate (Kuning/Biru): $updated</p>";
    echo "<p>Semua atlet lainnya telah di-reset ke Putih.</p>";
    echo "<ul>";
    foreach ($matches as $m) {
        echo "<li>$m</li>";
    }
    echo "</ul>";
} catch (Exception $e) {
    $db->rollBack();
    echo "Error: " . $e->getMessage();
}
