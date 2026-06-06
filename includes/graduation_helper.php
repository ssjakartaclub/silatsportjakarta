<?php
// includes/graduation_helper.php

/**
 * Automatically handle athlete graduation and age categorization.
 * 
 * @param PDO $db Database connection
 */
function handleAthletesGraduationAndCategories($db) {
    checkSchoolGraduation($db);
    updateClubAthleteCategories($db);
}

/**
 * School branch graduation:
 * - Age >= 14
 * - If athlete belongs to BOTH School and Club: remove School branch mappings.
 * - If athlete belongs ONLY to School: delete athlete entirely (preserving pertandingan history).
 */
function checkSchoolGraduation($db) {
    $stmt = $db->query("SELECT id, nama_atlet, tanggal_lahir, id_cabang FROM atlet");
    $athletes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $today = new DateTime();
    $uploadDir = __DIR__ . '/../assets/img/';
    
    foreach ($athletes as $ath) {
        if (empty($ath['tanggal_lahir'])) continue;
        
        try {
            $birthDate = new DateTime($ath['tanggal_lahir']);
            $age = $today->diff($birthDate)->y;
        } catch (Exception $e) {
            continue;
        }
        
        // School graduation age is 14 years old
        if ($age >= 14) {
            // Find all branches this athlete belongs to
            $stmtBranches = $db->prepare("
                SELECT ac.id_cabang, c.tipe 
                FROM atlet_cabang ac 
                JOIN cabang c ON ac.id_cabang = c.id 
                WHERE ac.id_atlet = ?
            ");
            $stmtBranches->execute([$ath['id']]);
            $branches = $stmtBranches->fetchAll(PDO::FETCH_ASSOC);
            
            $hasSchool = false;
            $hasClub = false;
            $clubBranchId = null;
            
            foreach ($branches as $b) {
                if ($b['tipe'] === 'Sekolah') {
                    $hasSchool = true;
                } elseif ($b['tipe'] === 'Klub') {
                    $hasClub = true;
                    $clubBranchId = $b['id_cabang'];
                }
            }
            
            if ($hasSchool) {
                if ($hasClub) {
                    // Participant of both Club and School -> Remove school branch mapping
                    $stmtDelSchool = $db->prepare("
                        DELETE ac FROM atlet_cabang ac 
                        JOIN cabang c ON ac.id_cabang = c.id 
                        WHERE ac.id_atlet = ? AND c.tipe = 'Sekolah'
                    ");
                    $stmtDelSchool->execute([$ath['id']]);
                    
                    // If the primary id_cabang was a School branch, update it to the Club branch
                    $stmtPrimary = $db->prepare("SELECT tipe FROM cabang WHERE id = ?");
                    $stmtPrimary->execute([$ath['id_cabang']]);
                    $primType = $stmtPrimary->fetchColumn();
                    if ($primType === 'Sekolah') {
                        $db->prepare("UPDATE atlet SET id_cabang = ? WHERE id = ?")->execute([$clubBranchId, $ath['id']]);
                    }
                } else {
                    // Participant of only School -> Delete from database
                    
                    // First, copy their athlete name to any of their pertandingan records to preserve history
                    $db->prepare("UPDATE pertandingan SET nama_atlet = ? WHERE id_atlet = ? AND (nama_atlet IS NULL OR nama_atlet = '')")
                       ->execute([$ath['nama_atlet'], $ath['id']]);
                    
                    // Delete physical files
                    $stmtFiles = $db->prepare("SELECT foto, file_kk, file_kia, file_akte FROM atlet WHERE id = ?");
                    $stmtFiles->execute([$ath['id']]);
                    $files = $stmtFiles->fetch(PDO::FETCH_ASSOC);
                    if ($files) {
                        foreach ($files as $file) {
                            if ($file && file_exists($uploadDir . $file)) {
                                @unlink($uploadDir . $file);
                            }
                        }
                    }
                    
                    // Delete user account if exists
                    $db->prepare("DELETE FROM users WHERE atlet_id = ?")->execute([$ath['id']]);
                    
                    // Delete from atlet_cabang
                    $db->prepare("DELETE FROM atlet_cabang WHERE id_atlet = ?")->execute([$ath['id']]);
                    
                    // Delete from atlet table
                    $db->prepare("DELETE FROM atlet WHERE id = ?")->execute([$ath['id']]);
                }
            }
        }
    }
}

/**
 * Automatically update Club athletes' kategori_usia based on age:
 * - Age > 15: Remaja
 * - Age > 13: Pra-Remaja
 * - Age <= 13: Usia Dini
 */
function updateClubAthleteCategories($db) {
    // Select all athletes that belong to at least one Club branch
    $stmt = $db->query("
        SELECT DISTINCT a.id, a.tanggal_lahir, a.kategori_usia 
        FROM atlet a
        JOIN atlet_cabang ac ON a.id = ac.id_atlet
        JOIN cabang c ON ac.id_cabang = c.id
        WHERE c.tipe = 'Klub'
    ");
    $athletes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $today = new DateTime();
    foreach ($athletes as $ath) {
        if (empty($ath['tanggal_lahir'])) continue;
        
        try {
            $birthDate = new DateTime($ath['tanggal_lahir']);
            $age = $today->diff($birthDate)->y;
        } catch (Exception $e) {
            continue;
        }
        
        $newKategori = $ath['kategori_usia'];
        if ($age > 15) {
            $newKategori = 'Remaja';
        } elseif ($age > 13) {
            $newKategori = 'Pra-Remaja';
        } else {
            if (empty($newKategori) || $newKategori === 'Pra-Remaja' || $newKategori === 'Remaja') {
                $newKategori = 'Usia Dini';
            }
        }
        
        if ($newKategori !== $ath['kategori_usia']) {
            $db->prepare("UPDATE atlet SET kategori_usia = ? WHERE id = ?")->execute([$newKategori, $ath['id']]);
        }
    }
}
