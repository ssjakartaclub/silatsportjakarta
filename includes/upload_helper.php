<?php
/**
 * Fungsi cerdas untuk mengompres dan mengunggah gambar.
 * Jika file adalah PDF atau dokumen lain, fungsi akan memindahkannya secara normal.
 * Jika file adalah Gambar, fungsi akan me-resize dan mengompresnya.
 * 
 * @param array $file Array dari $_FILES['name']
 * @param string $targetPath Path lengkap tujuan akhir file (termasuk nama file)
 * @param int $maxWidth Lebar maksimal gambar dalam pixel (default 1000px)
 * @param int $quality Kualitas kompresi 0-100 (default 60)
 * @return bool True jika berhasil, False jika gagal
 */
function compressAndUploadImage($file, $targetPath, $maxWidth = 1000, $quality = 60) {
    $sourcePath = $file['tmp_name'];
    $fileType = mime_content_type($sourcePath);

    // Jika bukan gambar (misal PDF), pindahkan secara normal tanpa kompresi
    if (strpos($fileType, 'image/') === false) {
        return move_uploaded_file($sourcePath, $targetPath);
    }

    // Ambil informasi dimensi dan tipe gambar asli
    $info = getimagesize($sourcePath);
    if (!$info) return false;

    // Buat resource gambar baru berdasarkan tipe
    $image = null;
    if ($info['mime'] == 'image/jpeg' || $info['mime'] == 'image/jpg') {
        $image = imagecreatefromjpeg($sourcePath);
    } elseif ($info['mime'] == 'image/png') {
        $image = imagecreatefrompng($sourcePath);
    } elseif ($info['mime'] == 'image/webp') {
        $image = imagecreatefromwebp($sourcePath);
    } elseif ($info['mime'] == 'image/gif') {
        // GIF biasanya tidak perlu dikompres agresif karena animasi bisa hilang
        return move_uploaded_file($sourcePath, $targetPath);
    } else {
        // Fallback untuk format gambar asing
        return move_uploaded_file($sourcePath, $targetPath);
    }

    if (!$image) return false;

    // Kalkulasi rasio untuk Resize
    $width = imagesx($image);
    $height = imagesy($image);
    
    if ($width > $maxWidth) {
        $ratio = $maxWidth / $width;
        $newWidth = $maxWidth;
        $newHeight = round($height * $ratio);
    } else {
        $newWidth = $width;
        $newHeight = $height;
    }

    // Buat kanvas baru untuk gambar hasil resize
    $newImage = imagecreatetruecolor($newWidth, $newHeight);

    // Pertahankan transparansi untuk PNG dan WebP
    if ($info['mime'] == 'image/png' || $info['mime'] == 'image/webp') {
        imagealphablending($newImage, false);
        imagesavealpha($newImage, true);
        $transparent = imagecolorallocatealpha($newImage, 255, 255, 255, 127);
        imagefilledrectangle($newImage, 0, 0, $newWidth, $newHeight, $transparent);
    }

    // Salin dan resize gambar ke kanvas baru
    imagecopyresampled($newImage, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

    // Simpan gambar ke tempat tujuan berdasarkan tipe aslinya
    $success = false;
    if ($info['mime'] == 'image/jpeg' || $info['mime'] == 'image/jpg') {
        $success = imagejpeg($newImage, $targetPath, $quality);
    } elseif ($info['mime'] == 'image/png') {
        // Kualitas PNG di GD adalah 0-9. Konversi dari 0-100 ke 0-9 terbalik.
        $pngQuality = round((100 - $quality) / 100 * 9);
        $success = imagepng($newImage, $targetPath, $pngQuality);
    } elseif ($info['mime'] == 'image/webp') {
        $success = imagewebp($newImage, $targetPath, $quality);
    }

    // Bebaskan memori
    imagedestroy($image);
    imagedestroy($newImage);

    return $success;
}
?>
