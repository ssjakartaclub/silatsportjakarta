<?php
require_once __DIR__ . '/includes/auth.php';
$db = getDB();
$uploadDir = __DIR__ . '/assets/img/';

function uploadBerkasFile($fieldName, $athleteName) {
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $file = $_FILES[$fieldName];
    $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
    if (!in_array(mime_content_type($file['tmp_name']), $allowedTypes)) {
        return 'invalid_type';
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        return 'too_large';
    }
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $cleanName = preg_replace('/[^a-zA-Z0-9]/', '_', strtolower($athleteName));
    $fileName = time() . '_' . $fieldName . '_' . $cleanName . '.' . $ext;
    
    require_once __DIR__ . '/includes/upload_helper.php';
    if (compressAndUploadImage($file, __DIR__ . '/assets/img/' . $fileName, 1000, 60)) {
        return $fileName;
    }
    return null;
}

if (!isset($_GET['id'])) {
    $searchQuery = $_GET['search'] ?? '';
    $sql = "SELECT a.id, a.nama_atlet, a.foto, a.file_kk, a.file_kia, a.file_akte,
                   GROUP_CONCAT(c.nama_cabang ORDER BY c.nama_cabang SEPARATOR ', ') AS nama_cabang_all
            FROM atlet a
            LEFT JOIN atlet_cabang ac ON a.id = ac.id_atlet
            LEFT JOIN cabang c ON ac.id_cabang = c.id
            WHERE 1=1";
    $params = [];
    if ($searchQuery !== '') {
        $sql .= " AND a.nama_atlet LIKE ?";
        $params[] = '%' . $searchQuery . '%';
    }
    $sql .= " GROUP BY a.id ORDER BY a.nama_atlet ASC LIMIT 100";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $atletList = $stmt->fetchAll();
    require_once __DIR__ . '/includes/header.php';
    ?>
    <div class="mb-8 border-b border-dark-border/60 pb-5">
        <h2 class="text-2xl font-extrabold text-dark-text tracking-tight">Berkas Atlet</h2>
        <p class="text-sm text-dark-muted">Kelola pas foto, KK, KIA, dan akta kelahiran setiap atlet.</p>
    </div>
    <form action="atlet_berkas.php" method="GET" class="mb-6 flex gap-3">
        <input type="text" name="search" value="<?= htmlspecialchars($searchQuery) ?>" placeholder="Cari nama atlet..." class="flex-1 bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-sm">
        <button type="submit" class="bg-brand-500 text-white text-xs font-bold px-5 py-2.5 rounded-xl">Cari</button>
    </form>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php foreach ($atletList as $a):
            $docs = [
                !empty($a['foto']),
                !empty($a['file_kk']),
                !empty($a['file_kia']),
                !empty($a['file_akte'])
            ];
            $complete = count(array_filter($docs));
        ?>
        <a href="atlet_berkas.php?id=<?= $a['id'] ?>" class="bg-dark-card border border-dark-border rounded-2xl p-5 hover:border-brand-500/40 transition-all">
            <h3 class="font-bold text-dark-text mb-2"><?= htmlspecialchars($a['nama_atlet']) ?></h3>
            <p class="text-[11px] text-dark-muted mb-3"><?= htmlspecialchars($a['nama_cabang_all'] ?? '-') ?></p>
            <span class="text-[10px] font-bold px-2 py-1 rounded-full <?= $complete === 4 ? 'bg-emerald-500/10 text-emerald-600' : 'bg-amber-500/10 text-amber-600' ?>">
                <?= $complete ?>/4 berkas lengkap
            </span>
        </a>
        <?php endforeach; ?>
    </div>
    <?php require_once __DIR__ . '/includes/footer.php';
    exit;
}

$id = (int)$_GET['id'];
$stmt = $db->prepare("SELECT a.*, GROUP_CONCAT(c.nama_cabang SEPARATOR ', ') AS nama_cabang_all FROM atlet a LEFT JOIN atlet_cabang ac ON a.id = ac.id_atlet LEFT JOIN cabang c ON ac.id_cabang = c.id WHERE a.id = ? GROUP BY a.id");
$stmt->execute([$id]);
$atlet = $stmt->fetch();
if (!$atlet) {
    setFlashMessage('error', 'Atlet tidak ditemukan.');
    header('Location: atlet_berkas.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_berkas') {
    $stmtOld = $db->prepare("SELECT foto, file_kk, file_kia, file_akte FROM atlet WHERE id = ?");
    $stmtOld->execute([$id]);
    $old = $stmtOld->fetch();
    $foto = uploadBerkasFile('foto', $atlet['nama_atlet']);
    $file_kk = uploadBerkasFile('file_kk', $atlet['nama_atlet']);
    $file_kia = uploadBerkasFile('file_kia', $atlet['nama_atlet']);
    $file_akte = uploadBerkasFile('file_akte', $atlet['nama_atlet']);
    if (in_array('invalid_type', [$foto, $file_kk, $file_kia, $file_akte], true)) {
        setFlashMessage('error', 'Format berkas tidak didukung! Hanya JPG, PNG, dan PDF.');
    } elseif (in_array('too_large', [$foto, $file_kk, $file_kia, $file_akte], true)) {
        setFlashMessage('error', 'Ukuran berkas maksimal 5MB.');
    } else {
        $fotoFile = ($foto && !in_array($foto, ['invalid_type', 'too_large'])) ? $foto : $old['foto'];
        $kkFile = ($file_kk && !in_array($file_kk, ['invalid_type', 'too_large'])) ? $file_kk : $old['file_kk'];
        $kiaFile = ($file_kia && !in_array($file_kia, ['invalid_type', 'too_large'])) ? $file_kia : $old['file_kia'];
        $akteFile = ($file_akte && !in_array($file_akte, ['invalid_type', 'too_large'])) ? $file_akte : $old['file_akte'];
        foreach ([['foto', $foto, $old['foto']], ['file_kk', $file_kk, $old['file_kk']], ['file_kia', $file_kia, $old['file_kia']], ['file_akte', $file_akte, $old['file_akte']]] as $f) {
            if ($f[1] && $f[2] && $f[1] !== $f[2] && file_exists($uploadDir . $f[2])) {
                @unlink($uploadDir . $f[2]);
            }
        }
        $db->prepare("UPDATE atlet SET foto = ?, file_kk = ?, file_kia = ?, file_akte = ? WHERE id = ?")->execute([$fotoFile, $kkFile, $kiaFile, $akteFile, $id]);
        setFlashMessage('success', 'Berkas atlet berhasil diperbarui.');
    }
    header('Location: atlet_berkas.php?id=' . $id);
    exit;
}

require_once __DIR__ . '/includes/header.php';
$files_list = [
    ['label' => 'Pas Foto Atlet', 'key' => 'foto', 'field' => 'foto', 'icon' => 'fa-image'],
    ['label' => 'Kartu Keluarga (KK)', 'key' => 'file_kk', 'field' => 'file_kk', 'icon' => 'fa-id-card'],
    ['label' => 'Kartu Identitas Anak (KIA)', 'key' => 'file_kia', 'field' => 'file_kia', 'icon' => 'fa-id-badge'],
    ['label' => 'Akta Kelahiran', 'key' => 'file_akte', 'field' => 'file_akte', 'icon' => 'fa-file-invoice'],
];
?>
<div class="mb-6 flex items-center justify-between">
    <a href="atlet_berkas.php" class="text-xs font-semibold text-dark-muted hover:text-brand-500 flex items-center gap-2"><i class="fa-solid fa-arrow-left-long"></i> Kembali</a>
    <div class="flex gap-2">
        <a href="atlet_detail.php?id=<?= $id ?>" class="text-xs font-bold px-3 py-2 rounded-xl bg-dark-border text-dark-text">Profil</a>
        <a href="atlet_riwayat.php?id=<?= $id ?>" class="text-xs font-bold px-3 py-2 rounded-xl bg-amber-500/10 text-amber-600 border border-amber-500/20">Riwayat</a>
    </div>
</div>
<div class="mb-6">
    <h2 class="text-xl font-extrabold text-dark-text">Berkas: <?= htmlspecialchars($atlet['nama_atlet']) ?></h2>
    <p class="text-sm text-dark-muted"><?= htmlspecialchars($atlet['nama_cabang_all'] ?? '-') ?></p>
</div>
<form action="atlet_berkas.php?id=<?= $id ?>
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">" method="POST" enctype="multipart/form-data" class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl space-y-6">
    <input type="hidden" name="action" value="upload_berkas">
    <?php foreach ($files_list as $file):
        $fileName = $atlet[$file['key']];
        $exists = !empty($fileName) && file_exists($uploadDir . $fileName);
    ?>
    <div class="p-4 rounded-xl border border-dark-border bg-dark-base/30">
        <div class="flex items-center justify-between mb-3">
            <h4 class="text-sm font-bold text-dark-text flex items-center gap-2"><i class="fa-solid <?= $file['icon'] ?> text-brand-500"></i> <?= $file['label'] ?></h4>
            <span class="text-[10px] font-bold <?= $exists ? 'text-emerald-600' : 'text-rose-500' ?>"><?= $exists ? 'Tersedia' : 'Belum diunggah' ?></span>
        </div>
        <?php if ($exists): ?>
        <div class="flex gap-2 mb-3">
            <a href="assets/img/<?= $fileName ?>" target="_blank" class="text-xs font-bold text-brand-500 hover:underline">Lihat</a>
            <a href="assets/img/<?= $fileName ?>" download class="text-xs font-bold text-dark-muted hover:underline">Unduh</a>
        </div>
        <?php endif; ?>
        <input type="file" name="<?= $file['field'] ?>" accept=".jpg,.jpeg,.png,.pdf" class="w-full text-xs text-dark-muted file:mr-3 file:py-2 file:px-3 file:rounded-lg file:bg-dark-border file:text-dark-text">
    </div>
    <?php endforeach; ?>
    <button type="submit" class="bg-brand-500 hover:bg-brand-600 text-white font-bold text-sm px-6 py-3 rounded-xl w-full sm:w-auto">Simpan Berkas</button>
</form>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
