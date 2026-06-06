<?php
require_once __DIR__ . '/includes/auth.php';
if ($currentRole !== 'admin') {
    setFlashMessage('error', 'Akses ditolak: Hanya admin yang dapat mengelola pengguna.');
    header('Location: dashboard.php');
    exit;
}

$db = getDB();

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $username = trim($_POST['username'] ?? '');
    $role = $_POST['role'] ?? 'atlet';
    $pelatih_id = !empty($_POST['pelatih_id']) ? (int)$_POST['pelatih_id'] : null;
    $atlet_id = !empty($_POST['atlet_id']) ? (int)$_POST['atlet_id'] : null;
    
    // Admin/Koordinator role cannot be linked to coach/athlete
    if ($role === 'admin' || $role === 'koordinator') {
        $pelatih_id = null;
        $atlet_id = null;
    } elseif ($role === 'headcoach') {
        $atlet_id = null;
    } elseif ($role === 'pelatih') {
        $atlet_id = null;
    } elseif ($role === 'atlet') {
        $pelatih_id = null;
    }

    if ($action === 'create') {
        $password = $_POST['password'] ?? '';
        
        if (empty($username) || empty($password) || empty($role)) {
            setFlashMessage('error', 'Semua kolom wajib diisi!');
        } else {
            // Check if username already exists
            $stmtCheck = $db->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
            $stmtCheck->execute([$username]);
            if ($stmtCheck->fetchColumn() > 0) {
                setFlashMessage('error', 'Username sudah digunakan oleh akun lain.');
            } else {
                try {
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $db->prepare("INSERT INTO users (username, password, role, pelatih_id, atlet_id) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$username, $hashedPassword, $role, $pelatih_id, $atlet_id]);
                    setFlashMessage('success', 'User berhasil dibuat.');
                } catch (PDOException $e) {
                    setFlashMessage('error', 'Gagal membuat user: ' . $e->getMessage());
                }
            }
        }
    } elseif ($action === 'update') {
        $id = (int)$_POST['id'];
        $password = $_POST['password'] ?? '';
        
        if (empty($username) || empty($role)) {
            setFlashMessage('error', 'Username dan Role wajib diisi!');
        } else {
            // Check username uniqueness (excluding current user)
            $stmtCheck = $db->prepare("SELECT COUNT(*) FROM users WHERE username = ? AND id != ?");
            $stmtCheck->execute([$username, $id]);
            if ($stmtCheck->fetchColumn() > 0) {
                setFlashMessage('error', 'Username sudah digunakan oleh akun lain.');
            } else {
                try {
                    if (!empty($password)) {
                        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $db->prepare("UPDATE users SET username = ?, password = ?, role = ?, pelatih_id = ?, atlet_id = ? WHERE id = ?");
                        $stmt->execute([$username, $hashedPassword, $role, $pelatih_id, $atlet_id, $id]);
                    } else {
                        $stmt = $db->prepare("UPDATE users SET username = ?, role = ?, pelatih_id = ?, atlet_id = ? WHERE id = ?");
                        $stmt->execute([$username, $role, $pelatih_id, $atlet_id, $id]);
                    }
                    setFlashMessage('success', 'User berhasil diperbarui.');
                } catch (PDOException $e) {
                    setFlashMessage('error', 'Gagal memperbarui user: ' . $e->getMessage());
                }
            }
        }
    }
    redirectReferer('manajemen_user.php');
}

// Handle Delete User
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    if ($id === (int)$_SESSION['user_id']) {
        setFlashMessage('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.');
    } else {
        try {
            $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);
            setFlashMessage('success', 'User berhasil dihapus.');
        } catch (PDOException $e) {
            setFlashMessage('error', 'Gagal menghapus user: ' . $e->getMessage());
        }
    }
    redirectReferer('manajemen_user.php');
}

// Handle Reset User to Default
if (isset($_GET['reset_default'])) {
    $id = (int)$_GET['reset_default'];
    
    // Fetch the user and linked athlete info
    $stmtUser = $db->prepare("SELECT u.*, a.nama_atlet FROM users u LEFT JOIN atlet a ON u.atlet_id = a.id WHERE u.id = ?");
    $stmtUser->execute([$id]);
    $user = $stmtUser->fetch();
    
    if (!$user) {
        setFlashMessage('error', 'User tidak ditemukan.');
    } elseif ($user['role'] !== 'atlet' || empty($user['atlet_id'])) {
        setFlashMessage('error', 'User ini bukan akun Atlet/Orang Tua yang ditautkan.');
    } elseif (empty($user['nama_atlet'])) {
        setFlashMessage('error', 'Data atlet tidak ditemukan.');
    } else {
        try {
            // Get first name of athlete
            $parts = explode(' ', trim($user['nama_atlet']), 2);
            $nama_depan = $parts[0];
            
            // Generate unique username from first name
            $base_username = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $nama_depan));
            $username = $base_username;
            $counter = 1;
            while (true) {
                // Check if username is already taken by SOMEONE ELSE
                $stmtCheckUser = $db->prepare("SELECT COUNT(*) FROM users WHERE username = ? AND id != ?");
                $stmtCheckUser->execute([$username, $id]);
                if ($stmtCheckUser->fetchColumn() == 0) {
                    break;
                }
                $username = $base_username . $counter;
                $counter++;
            }
            
            $defaultPass = password_hash('kssj2023', PASSWORD_DEFAULT);
            
            $stmtUpdate = $db->prepare("UPDATE users SET username = ?, password = ? WHERE id = ?");
            $stmtUpdate->execute([$username, $defaultPass, $id]);
            
            setFlashMessage('success', 'Username & Password berhasil direset. Username baru: <strong>' . htmlspecialchars($username) . '</strong>, Password: <strong>kssj2023</strong>');
        } catch (PDOException $e) {
            setFlashMessage('error', 'Gagal mereset user: ' . $e->getMessage());
        }
    }
    redirectReferer('manajemen_user.php');
}

// Search and Filter Setup
$search = trim($_GET['search'] ?? '');
$filterRole = trim($_GET['role'] ?? '');

$sql = "SELECT u.*, p.nama_pelatih, a.nama_atlet 
        FROM users u 
        LEFT JOIN pelatih p ON u.pelatih_id = p.id 
        LEFT JOIN atlet a ON u.atlet_id = a.id 
        WHERE 1=1";
$params = [];

if (!empty($search)) {
    $sql .= " AND (u.username LIKE ? OR p.nama_pelatih LIKE ? OR a.nama_atlet LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

if (!empty($filterRole)) {
    $sql .= " AND u.role = ?";
    $params[] = $filterRole;
}

$sql .= " ORDER BY u.id DESC";
$stmtUsers = $db->prepare($sql);
$stmtUsers->execute($params);
$users = $stmtUsers->fetchAll();

// Get list of coaches and athletes for linking
$allCoaches = $db->query("SELECT id, nama_pelatih FROM pelatih ORDER BY nama_pelatih ASC")->fetchAll();
$allAthletes = $db->query("SELECT id, nama_atlet FROM atlet ORDER BY nama_atlet ASC")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Header -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-6 mb-8 border-b border-dark-border/60 pb-5">
    <div>
        <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight">Manajemen Pengguna</h2>
        <p class="text-sm text-dark-muted">Kelola akun login untuk Admin, Pelatih, dan Atlet/Orang Tua serta keterkaitannya. <span class="text-amber-500 font-semibold">(Password default akun atlet klub: kssj2023)</span></p>
    </div>
    <button onclick="openAddModal()" class="bg-gradient-to-r from-brand-600 to-brand-500 text-white font-bold text-xs px-5 py-3 rounded-xl hover:from-brand-500 hover:to-brand-600 shadow-lg shadow-brand-500/10 hover:shadow-brand-500/20 active:scale-[0.98] transition-all flex items-center gap-2">
        <i class="fa-solid fa-user-plus text-sm"></i>
        <span>Tambah Pengguna</span>
    </button>
</div>

<!-- Filters & Search -->
<div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl mb-6">
    <form action="manajemen_user.php" method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Pencarian</label>
            <div class="relative">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-dark-muted">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                </span>
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari username atau nama..." class="w-full bg-dark-base border border-dark-border rounded-xl pl-9 pr-4 py-3 text-xs text-slate-900 focus:outline-none focus:border-brand-500 transition-all">
            </div>
        </div>
        <div>
            <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Filter Peran (Role)</label>
            <select name="role" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-slate-900 focus:outline-none focus:border-brand-500 transition-all">
                <option value="">Semua Peran</option>
                <option value="admin" <?= $filterRole === 'admin' ? 'selected' : '' ?>>Admin</option>
                <option value="koordinator" <?= $filterRole === 'koordinator' ? 'selected' : '' ?>>Koordinator</option>
                <option value="headcoach" <?= $filterRole === 'headcoach' ? 'selected' : '' ?>>Head Coach</option>
                <option value="pelatih" <?= $filterRole === 'pelatih' ? 'selected' : '' ?>>Pelatih</option>
                <option value="atlet" <?= $filterRole === 'atlet' ? 'selected' : '' ?>>Atlet / Orang Tua</option>
            </select>
        </div>
        <div class="flex items-end gap-3">
            <button type="submit" class="flex-1 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs py-3.5 rounded-xl transition-all shadow-md">
                Filter Data
            </button>
            <?php if (!empty($search) || !empty($filterRole)): ?>
                <a href="manajemen_user.php" class="bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200/50 font-bold text-xs px-4 py-3.5 rounded-xl transition-all flex items-center justify-center">
                    Reset
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Table List -->
<div class="bg-dark-card border border-dark-border rounded-2xl overflow-hidden shadow-xl">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse font-sans text-xs">
            <thead>
                <tr class="bg-dark-base/55 border-b border-dark-border">
                    <th class="p-4 font-bold text-dark-muted uppercase tracking-wider w-16">ID</th>
                    <th class="p-4 font-bold text-dark-muted uppercase tracking-wider">Username</th>
                    <th class="p-4 font-bold text-dark-muted uppercase tracking-wider">Peran (Role)</th>
                    <th class="p-4 font-bold text-dark-muted uppercase tracking-wider">Tautan Akun</th>
                    <th class="p-4 font-bold text-dark-muted uppercase tracking-wider">Tanggal Dibuat</th>
                    <th class="p-4 font-bold text-dark-muted uppercase tracking-wider text-center w-32">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-dark-border/60">
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="6" class="p-8 text-center text-dark-muted">
                            <i class="fa-solid fa-users-slash text-3xl mb-3 block text-dark-border"></i>
                            Tidak ada pengguna ditemukan.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $user): ?>
                        <tr class="hover:bg-dark-base/20 transition-colors">
                            <td class="p-4 font-semibold text-slate-900">#<?= $user['id'] ?></td>
                            <td class="p-4">
                                <?php
                                $isOnline = false;
                                if (!empty($user['last_active'])) {
                                    $lastActiveTime = strtotime($user['last_active']);
                                    if (time() - $lastActiveTime < 300) {
                                        $isOnline = true;
                                    }
                                }
                                ?>
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-full <?= $isOnline ? 'bg-emerald-500 animate-pulse' : 'bg-slate-300' ?>" title="<?= $isOnline ? 'Online' : 'Offline' ?>"></span>
                                    <span class="font-bold text-slate-900"><?= htmlspecialchars($user['username']) ?></span>
                                </div>
                                <?php if ($user['id'] === (int)$_SESSION['user_id']): ?>
                                    <span class="inline-block bg-brand-500/10 text-brand-500 text-[9px] px-1.5 py-0.5 rounded font-bold uppercase mt-1">Sesi Aktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="p-4">
                                <?php if ($user['role'] === 'admin'): ?>
                                    <span class="px-2.5 py-1 rounded-md bg-purple-500/10 text-purple-600 border border-purple-500/20 text-[10px] font-black uppercase tracking-wider">Admin</span>
                                <?php elseif ($user['role'] === 'koordinator'): ?>
                                    <span class="px-2.5 py-1 rounded-md bg-amber-500/10 text-amber-600 border border-amber-500/20 text-[10px] font-black uppercase tracking-wider">Koordinator</span>
                                <?php elseif ($user['role'] === 'headcoach'): ?>
                                    <span class="px-2.5 py-1 rounded-md bg-rose-500/10 text-rose-600 border border-rose-500/20 text-[10px] font-black uppercase tracking-wider">Head Coach</span>
                                <?php elseif ($user['role'] === 'pelatih'): ?>
                                    <span class="px-2 py-1 rounded bg-amber-500/10 text-amber-400 font-bold uppercase tracking-wider text-[9px]">Pelatih</span>
                                <?php else: ?>
                                    <span class="px-2 py-1 rounded bg-emerald-500/10 text-emerald-400 font-bold uppercase tracking-wider text-[9px]">Atlet / Ortu</span>
                                <?php endif; ?>
                            </td>
                            <td class="p-4">
                                <?php if ($user['role'] === 'admin'): ?>
                                    <span class="text-dark-muted">-</span>
                                <?php elseif ($user['role'] === 'headcoach'): ?>
                                    <div class="flex items-center gap-1.5">
                                        <i class="fa-solid fa-user-tie text-indigo-500"></i>
                                        <span class="font-medium text-slate-900"><?= htmlspecialchars($user['nama_pelatih'] ?? 'Belum Ditautkan') ?></span>
                                    </div>
                                <?php elseif ($user['role'] === 'pelatih'): ?>
                                    <div class="flex items-center gap-1.5">
                                        <i class="fa-solid fa-user-tie text-brand-500"></i>
                                        <span class="font-medium text-slate-900"><?= htmlspecialchars($user['nama_pelatih'] ?? 'Pelatih Terhapus') ?></span>
                                    </div>
                                <?php else: ?>
                                    <div class="flex items-center gap-1.5">
                                        <i class="fa-solid fa-user-group text-brand-500"></i>
                                        <span class="font-medium text-slate-900"><?= htmlspecialchars($user['nama_atlet'] ?? 'Atlet Terhapus') ?></span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="p-4 text-dark-muted"><?= formatTanggalIndo(date('Y-m-d', strtotime($user['created_at']))) ?></td>
                            <td class="p-4">
                                <div class="flex items-center justify-center gap-2">
                                    <?php if ($user['id'] !== (int)$_SESSION['user_id']): ?>
                                        <a href="impersonate.php?id=<?= $user['id'] ?>" class="w-8 h-8 rounded-lg bg-slate-100 border border-slate-200/50 hover:bg-indigo-500 text-slate-700 hover:text-white flex items-center justify-center transition-colors" title="Login sebagai User">
                                            <i class="fa-solid fa-user-secret text-[11px]"></i>
                                        </a>
                                    <?php endif; ?>
                                    <button onclick="openEditModal(<?= htmlspecialchars(json_encode($user), ENT_QUOTES, 'UTF-8') ?>)" class="w-8 h-8 rounded-lg bg-slate-100 border border-slate-200/50 hover:bg-brand-500 text-slate-700 hover:text-white flex items-center justify-center transition-colors" title="Edit Akun">
                                        <i class="fa-solid fa-pen-to-square text-[11px]"></i>
                                    </button>
                                    <?php if ($user['role'] === 'atlet' && !empty($user['atlet_id'])): ?>
                                        <a href="#" onclick="return showCustomConfirm('Apakah Anda yakin ingin mereset username dan password akun ini ke default (nama awal anak & password kssj2023)?', 'manajemen_user.php?reset_default=<?= $user['id'] ?>')" class="w-8 h-8 rounded-lg bg-slate-100 border border-slate-200/50 hover:bg-amber-500 text-slate-700 hover:text-white flex items-center justify-center transition-colors" title="Reset Username & Password ke Default">
                                            <i class="fa-solid fa-arrows-rotate text-[11px]"></i>
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($user['id'] !== (int)$_SESSION['user_id']): ?>
                                        <a href="#" onclick="return showCustomConfirm('Apakah Anda yakin ingin menghapus user ini?', 'manajemen_user.php?delete=<?= $user['id'] ?>')" class="w-8 h-8 rounded-lg bg-slate-100 border border-slate-200/50 hover:bg-rose-500 text-slate-700 hover:text-white flex items-center justify-center transition-colors" title="Hapus Akun">
                                            <i class="fa-solid fa-trash-can text-[11px]"></i>
                                        </a>
                                    <?php else: ?>
                                        <div class="w-8 h-8 rounded-lg bg-slate-100/40 text-dark-muted/40 flex items-center justify-center cursor-not-allowed" title="Tidak dapat menghapus sesi sendiri">
                                            <i class="fa-solid fa-ban text-[11px]"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ==================== USER MODAL (ADD & EDIT) ==================== -->
<div id="user-modal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 items-center justify-center hidden">
    <div class="bg-dark-card border border-dark-border rounded-2xl w-full max-w-md overflow-hidden shadow-2xl mx-4">
        <div class="p-6 border-b border-dark-border flex items-center justify-between">
            <h3 id="modal-title" class="text-base font-bold text-slate-900">Tambah Pengguna</h3>
            <button onclick="closeModal()" class="text-dark-muted hover:text-slate-900 transition-colors">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        
        <form action="manajemen_user.php" method="POST" class="p-6 space-y-4">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
            <input type="hidden" name="action" id="form-action" value="create">
            <input type="hidden" name="id" id="form-id" value="">

            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Username</label>
                <input type="text" name="username" id="form-username" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-slate-900 focus:outline-none focus:border-brand-500 transition-all" required>
            </div>

            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2" id="label-password">Password</label>
                <input type="password" name="password" id="form-password" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-slate-900 focus:outline-none focus:border-brand-500 transition-all">
                <span id="password-help" class="text-[9px] text-dark-muted mt-1 block hidden">Biarkan kosong jika tidak ingin mengubah password.</span>
                <span class="text-[9px] text-amber-500 font-semibold mt-1 block">Catatan: Akun atlet Klub yang dibuat otomatis menggunakan password default: <span class="underline">kssj2023</span></span>
            </div>

            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Peran (Role)</label>
                <select name="role" id="form-role" onchange="toggleLinkedSelects()" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-slate-900 focus:outline-none focus:border-brand-500 transition-all" required>
                    <option value="admin">Admin</option>
                    <option value="koordinator">Koordinator</option>
                    <option value="headcoach">Head Coach</option>
                    <option value="pelatih">Pelatih</option>
                    <option value="atlet" selected>Atlet / Orang Tua</option>
                </select>
            </div>

            <div id="linked-coach-group" class="hidden">
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Tautkan dengan Pelatih</label>
                <select name="pelatih_id" id="form-pelatih-id" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-slate-900 focus:outline-none focus:border-brand-500 transition-all">
                    <option value="">-- Pilih Pelatih --</option>
                    <?php foreach ($allCoaches as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nama_pelatih']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div id="linked-athlete-group" class="hidden">
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Tautkan dengan Atlet</label>
                <select name="atlet_id" id="form-atlet-id" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-slate-900 focus:outline-none focus:border-brand-500 transition-all">
                    <option value="">-- Pilih Atlet --</option>
                    <?php foreach ($allAthletes as $a): ?>
                        <option value="<?= $a['id'] ?>"><?= htmlspecialchars($a['nama_atlet']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-dark-border">
                <button type="button" onclick="closeModal()" class="bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200/50 font-bold text-xs px-4 py-3 rounded-xl transition-all">
                    Batal
                </button>
                <button type="submit" class="bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs px-5 py-3 rounded-xl transition-all shadow-md">
                    Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
const modal = document.getElementById('user-modal');
const modalTitle = document.getElementById('modal-title');
const formAction = document.getElementById('form-action');
const formId = document.getElementById('form-id');
const formUsername = document.getElementById('form-username');
const formPassword = document.getElementById('form-password');
const formRole = document.getElementById('form-role');
const formPelatihId = document.getElementById('form-pelatih-id');
const formAtletId = document.getElementById('form-atlet-id');

const labelPassword = document.getElementById('label-password');
const passwordHelp = document.getElementById('password-help');

const linkedCoachGroup = document.getElementById('linked-coach-group');
const linkedAthleteGroup = document.getElementById('linked-athlete-group');

function toggleLinkedSelects() {
    const role = formRole.value;
    if (role === 'pelatih' || role === 'headcoach') {
        linkedCoachGroup.classList.remove('hidden');
        linkedAthleteGroup.classList.add('hidden');
    } else if (role === 'atlet') {
        linkedAthleteGroup.classList.remove('hidden');
        linkedCoachGroup.classList.add('hidden');
    } else {
        linkedCoachGroup.classList.add('hidden');
        linkedAthleteGroup.classList.add('hidden');
    }
}

function openAddModal() {
    modalTitle.textContent = 'Tambah Pengguna';
    formAction.value = 'create';
    formId.value = '';
    formUsername.value = '';
    formPassword.value = '';
    formPassword.required = true;
    labelPassword.textContent = 'Password';
    passwordHelp.classList.add('hidden');
    formRole.value = 'atlet';
    formPelatihId.value = '';
    formAtletId.value = '';
    toggleLinkedSelects();
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function openEditModal(user) {
    modalTitle.textContent = 'Edit Pengguna';
    formAction.value = 'update';
    formId.value = user.id;
    formUsername.value = user.username;
    formPassword.value = '';
    formPassword.required = false;
    labelPassword.textContent = 'Ganti Password';
    passwordHelp.classList.remove('hidden');
    formRole.value = user.role;
    formPelatihId.value = user.pelatih_id || '';
    formAtletId.value = user.atlet_id || '';
    toggleLinkedSelects();
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeModal() {
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
