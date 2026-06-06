<?php
require_once __DIR__ . '/includes/auth.php';
$db = getDB();

// Handle Create / Update / Delete Pelatih
$editPelatih = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        $nama_pelatih = trim($_POST['nama_pelatih']);
        $username = trim($_POST['username']);
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'pelatih';
        $status = $_POST['status'] ?? 'Aktif';

        if (empty($nama_pelatih) || empty($username) || ($action === 'create' && empty($password))) {
            setFlashMessage('error', 'Nama Lengkap, Username, dan Password wajib diisi!');
        } else {
            // Check username uniqueness
            $checkSql = "SELECT COUNT(*) FROM users WHERE username = ?";
            $checkParams = [$username];
            if ($action === 'update') {
                $id = (int)$_POST['id'];
                // Get the users.id associated with this coach
                $stmtUser = $db->prepare("SELECT id FROM users WHERE pelatih_id = ?");
                $stmtUser->execute([$id]);
                $userId = $stmtUser->fetchColumn();
                if ($userId) {
                    $checkSql .= " AND id != ?";
                    $checkParams[] = $userId;
                }
            }
            $stmtCheck = $db->prepare($checkSql);
            $stmtCheck->execute($checkParams);
            if ($stmtCheck->fetchColumn() > 0) {
                setFlashMessage('error', 'Username sudah digunakan oleh akun lain.');
            } else {
                if ($action === 'create') {
                    try {
                        $db->beginTransaction();
                        // Insert into pelatih with empty/null for other values
                        $stmt = $db->prepare("INSERT INTO pelatih (nama_pelatih, no_telepon, status, rekening_bank, foto, alamat, bio, spesialisasi) VALUES (?, '', ?, NULL, NULL, NULL, NULL, NULL)");
                        $stmt->execute([$nama_pelatih, $status]);
                        $newPelatihId = $db->lastInsertId();

                        // Insert into users
                        $hashedPass = password_hash($password, PASSWORD_DEFAULT);
                        $stmtUser = $db->prepare("INSERT INTO users (username, password, role, pelatih_id) VALUES (?, ?, ?, ?)");
                        $stmtUser->execute([$username, $hashedPass, $role, $newPelatihId]);

                        $db->commit();
                        setFlashMessage('success', 'Akun pelatih baru berhasil ditambahkan.');
                    } catch (PDOException $e) {
                        $db->rollBack();
                        setFlashMessage('error', 'Gagal menambahkan pelatih: ' . $e->getMessage());
                    }
                } elseif ($action === 'update') {
                    $id = (int)$_POST['id'];
                    try {
                        $db->beginTransaction();
                        // Update pelatih
                        $stmt = $db->prepare("UPDATE pelatih SET nama_pelatih = ?, status = ? WHERE id = ?");
                        $stmt->execute([$nama_pelatih, $status, $id]);

                        // Update users
                        // Check if user entry exists for this coach, if not create one
                        $stmtUserExist = $db->prepare("SELECT id FROM users WHERE pelatih_id = ?");
                        $stmtUserExist->execute([$id]);
                        $existUser = $stmtUserExist->fetch();
                        if ($existUser) {
                            if (!empty($password)) {
                                $hashedPass = password_hash($password, PASSWORD_DEFAULT);
                                $stmtUser = $db->prepare("UPDATE users SET username = ?, password = ?, role = ? WHERE pelatih_id = ?");
                                $stmtUser->execute([$username, $hashedPass, $role, $id]);
                            } else {
                                $stmtUser = $db->prepare("UPDATE users SET username = ?, role = ? WHERE pelatih_id = ?");
                                $stmtUser->execute([$username, $role, $id]);
                            }
                        } else {
                            // Link existing coach to a new user
                            $hashedPass = password_hash(!empty($password) ? $password : 'coach123', PASSWORD_DEFAULT);
                            $stmtUser = $db->prepare("INSERT INTO users (username, password, role, pelatih_id) VALUES (?, ?, ?, ?)");
                            $stmtUser->execute([$username, $hashedPass, $role, $id]);
                        }

                        $db->commit();
                        setFlashMessage('success', 'Data pelatih berhasil diperbarui.');
                    } catch (PDOException $e) {
                        $db->rollBack();
                        setFlashMessage('error', 'Gagal memperbarui pelatih: ' . $e->getMessage());
                    }
                }
            }
            redirectReferer('pelatih.php');
            exit;
        }
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $db->beginTransaction();
        
        // Delete user first
        $stmtUser = $db->prepare("DELETE FROM users WHERE pelatih_id = ?");
        $stmtUser->execute([$id]);

        // Delete coach
        $stmt = $db->prepare("DELETE FROM pelatih WHERE id = ?");
        $stmt->execute([$id]);
        
        $db->commit();
        setFlashMessage('success', 'Pelatih dan akun loginnya berhasil dihapus.');
    } catch (PDOException $e) {
        $db->rollBack();
        setFlashMessage('error', 'Gagal menghapus pelatih karena sudah memiliki riwayat absensi.');
    }
    redirectReferer('pelatih.php');
}

if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $db->prepare("SELECT p.*, u.username, u.role FROM pelatih p LEFT JOIN users u ON u.pelatih_id = p.id WHERE p.id = ?");
    $stmt->execute([$id]);
    $editPelatih = $stmt->fetch();
}

// 1. Get total coaches count
$totalCoaches = $db->query("SELECT COUNT(*) FROM pelatih")->fetchColumn();

// 2. Pagination variables
$limit = 10;
$totalPages = ceil($totalCoaches / $limit);
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $limit;

// 3. Fetch current page of coaches with user details joined
$stmt = $db->prepare("SELECT p.*, u.username, u.role,
    (SELECT COUNT(*) FROM absen_pelatih WHERE id_pelatih = p.id AND status = 'Hadir') as total_mengajar 
    FROM pelatih p 
    LEFT JOIN users u ON u.pelatih_id = p.id
    ORDER BY p.status ASC, p.nama_pelatih ASC 
    LIMIT ? OFFSET ?");
$stmt->bindValue(1, $limit, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();
$pelatihList = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Title Section -->
<div class="mb-8">
    <h2 class="text-2xl font-extrabold text-dark-text tracking-tight">Data Nama Pelatih</h2>
    <p class="text-sm text-dark-muted">Kelola nama pelatih silat beserta riwayat melatih.</p>
</div>

<div class="space-y-8">
    <!-- Form Area -->
    <div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl backdrop-blur-md">
        <h3 class="text-lg font-bold text-dark-text mb-6 flex items-center gap-2">
            <i class="fa-solid <?= $editPelatih ? 'fa-user-pen text-amber-500' : 'fa-user-plus text-brand-500' ?>"></i>
            <span><?= $editPelatih ? 'Edit Data Pelatih' : 'Tambah Pelatih Baru' ?></span>
        </h3>
        
        <form action="pelatih.php" method="POST" class="space-y-6">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
            <input type="hidden" name="action" value="<?= $editPelatih ? 'update' : 'create' ?>">
            <?php if ($editPelatih): ?>
                <input type="hidden" name="id" value="<?= $editPelatih['id'] ?>">
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Nama Lengkap Pelatih</label>
                    <input type="text" name="nama_pelatih" value="<?= $editPelatih ? htmlspecialchars($editPelatih['nama_pelatih']) : '' ?>" placeholder="Masukkan nama pelatih..." class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-dark-muted/65" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Username Login</label>
                    <input type="text" name="username" value="<?= $editPelatih ? htmlspecialchars($editPelatih['username'] ?? '') : '' ?>" placeholder="Masukkan username..." class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-dark-muted/65" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2"><?= $editPelatih ? 'Ganti Password (Opsional)' : 'Password Login' ?></label>
                    <input type="password" name="password" placeholder="<?= $editPelatih ? 'Kosongkan jika tidak diganti' : 'Masukkan password...' ?>" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-dark-muted/65" <?= $editPelatih ? '' : 'required' ?>>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Peran (Role)</label>
                    <select name="role" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
                        <option value="pelatih" <?= ($editPelatih && $editPelatih['role'] === 'pelatih') ? 'selected' : '' ?>>Pelatih (Coach)</option>
                        <option value="headcoach" <?= ($editPelatih && $editPelatih['role'] === 'headcoach') ? 'selected' : '' ?>>Head Coach</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Status Pelatih</label>
                    <select name="status" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
                        <option value="Aktif" <?= ($editPelatih && $editPelatih['status'] === 'Aktif') ? 'selected' : '' ?>>Aktif</option>
                        <option value="Nonaktif" <?= ($editPelatih && $editPelatih['status'] === 'Nonaktif') ? 'selected' : '' ?>>Nonaktif / Cuti</option>
                    </select>
                </div>
                <div class="flex items-end gap-3 pb-0.5">
                    <?php if ($editPelatih): ?>
                        <a href="pelatih.php" class="bg-dark-border hover:bg-dark-border/80 border border-dark-border text-white font-bold text-sm px-5 py-3 rounded-xl transition-all flex items-center justify-center h-[46px] w-[90px]">
                            Batal
                        </a>
                    <?php endif; ?>
                    <button type="submit" class="flex-grow bg-gradient-to-r from-brand-600 to-brand-500 text-white font-bold text-sm px-8 py-3.5 rounded-xl hover:from-brand-500 hover:to-brand-600 focus:outline-none shadow-lg shadow-brand-500/10 hover:shadow-brand-500/20 active:scale-[0.98] transition-all flex items-center justify-center gap-2 h-[46px]">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Simpan</span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Table Area -->
    <div class="space-y-4">
        <!-- Search bar -->
        <div class="relative">
            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-dark-muted">
                <i class="fa-solid fa-magnifying-glass"></i>
            </span>
            <input type="text" id="search-pelatih" placeholder="Cari pelatih..." class="w-full bg-dark-card border border-dark-border rounded-xl pl-10 pr-4 py-3.5 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-dark-muted/65">
        </div>

        <div class="bg-dark-card border border-dark-border rounded-2xl overflow-hidden shadow-xl">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-dark-border bg-dark-base/55">
                            <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider">Nama Pelatih</th>
                            <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider">Username Login</th>
                            <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider">Peran (Role)</th>
                            <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider">No. Telepon</th>
                            <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider text-center">Status</th>
                            <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider text-center">Total Mengajar</th>
                            <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="table-body" class="divide-y divide-dark-border/60">
                        <?php if (empty($pelatihList)): ?>
                            <tr>
                                <td colspan="7" class="px-6 py-8 text-center text-sm text-dark-muted">Belum ada data pelatih.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($pelatihList as $p): ?>
                                <tr class="hover:bg-dark-border/20 transition-colors duration-150 cursor-default row-pelatih">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <?php if (!empty($p['foto']) && file_exists(__DIR__ . '/assets/img/' . $p['foto'])): ?>
                                                <img src="assets/img/<?= htmlspecialchars($p['foto']) ?>" class="w-8 h-8 rounded-lg object-cover border border-dark-border" alt="">
                                            <?php else: ?>
                                                <div class="w-8 h-8 rounded-lg bg-brand-500/10 text-brand-500 font-bold flex items-center justify-center text-xs">
                                                    <?= strtoupper(substr($p['nama_pelatih'], 0, 1)) ?>
                                                </div>
                                            <?php endif; ?>
                                            <div class="font-semibold text-dark-text cell-nama"><?= htmlspecialchars($p['nama_pelatih']) ?></div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="text-sm text-dark-text font-medium">
                                            <?= htmlspecialchars($p['username'] ?? '-') ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php if ($p['role'] === 'headcoach'): ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-500/10 text-indigo-400 border border-indigo-500/20 uppercase tracking-wider">
                                                Head Coach
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20 uppercase tracking-wider">
                                                Pelatih
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="text-sm text-dark-muted">
                                            <?php if (!empty($p['no_telepon'])): ?>
                                                <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $p['no_telepon']) ?>" target="_blank" class="hover:text-brand-500 flex items-center gap-1.5 transition-colors">
                                                    <i class="fa-brands fa-whatsapp text-emerald-500"></i>
                                                    <?= htmlspecialchars($p['no_telepon']) ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-xs text-dark-muted/50 italic">Belum diisi</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <?php if ($p['status'] === 'Aktif'): ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                                Aktif
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/20">
                                                Nonaktif
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="text-xs font-semibold text-dark-text">
                                            <?= $p['total_mengajar'] ?> Sesi
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex items-center justify-end gap-2.5">
                                            <a href="pelatih.php?edit=<?= $p['id'] ?>" class="w-8 h-8 rounded-lg bg-amber-500/10 border border-amber-500/20 text-amber-400 hover:bg-amber-500 hover:text-white flex items-center justify-center transition-all" title="Edit">
                                                <i class="fa-solid fa-pen text-xs"></i>
                                            </a>
                                            <a href="#" onclick="return showCustomConfirm('Apakah Anda yakin ingin menghapus pelatih <?= htmlspecialchars($p['nama_pelatih']) ?>?', 'pelatih.php?delete=<?= $p['id'] ?>')" class="w-8 h-8 rounded-lg bg-rose-500/10 border border-rose-500/20 text-rose-400 hover:bg-rose-500 hover:text-white flex items-center justify-center transition-all" title="Hapus">
                                                <i class="fa-solid fa-trash text-xs"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Controls -->
            <?php if ($totalPages > 1): ?>
                <div class="mt-4 flex flex-col sm:flex-row items-center justify-between gap-4 bg-dark-base/40 border-t border-dark-border/40 p-4">
                    <span class="text-xs text-dark-muted font-semibold">
                        Halaman <strong class="text-dark-text"><?= $page ?></strong> dari <strong class="text-dark-text"><?= $totalPages ?></strong> (Total <strong class="text-dark-text"><?= $totalCoaches ?></strong> pelatih)
                    </span>
                    <div class="flex items-center gap-1.5">
                        <?php 
                        if (!function_exists('getPageUrl')) {
                            function getPageUrl($p) {
                                $query = $_GET;
                                $query['page'] = $p;
                                return 'pelatih.php?' . http_build_query($query);
                            }
                        }
                        ?>
                        <!-- Prev Button -->
                        <?php if ($page > 1): ?>
                            <a href="<?= getPageUrl(page: $page - 1) ?>" class="w-8 h-8 rounded-lg bg-dark-base border border-dark-border text-dark-muted hover:text-white hover:border-brand-500 flex items-center justify-center transition-all font-bold text-xs"><i class="fa-solid fa-chevron-left"></i></a>
                        <?php else: ?>
                            <span class="w-8 h-8 rounded-lg bg-dark-base/40 border border-dark-border/40 text-dark-muted/40 flex items-center justify-center font-bold text-xs cursor-not-allowed"><i class="fa-solid fa-chevron-left"></i></span>
                        <?php endif; ?>

                        <!-- Pages -->
                        <?php for ($p = 1; $p <= $totalPages; $p++): 
                            $activeClass = ($p === $page) ? 'bg-brand-500 border-brand-500 text-white' : 'bg-dark-base border-dark-border text-dark-muted hover:text-white';
                        ?>
                            <a href="<?= getPageUrl($p) ?>" class="w-8 h-8 rounded-lg border flex items-center justify-center transition-all font-bold text-xs <?= $activeClass ?>"><?= $p ?></a>
                        <?php endfor; ?>

                        <!-- Next Button -->
                        <?php if ($page < $totalPages): ?>
                            <a href="<?= getPageUrl($page + 1) ?>" class="w-8 h-8 rounded-lg bg-dark-base border border-dark-border text-dark-muted hover:text-white hover:border-brand-500 flex items-center justify-center transition-all font-bold text-xs"><i class="fa-solid fa-chevron-right"></i></a>
                        <?php else: ?>
                            <span class="w-8 h-8 rounded-lg bg-dark-base/40 border border-dark-border/40 text-dark-muted/40 flex items-center justify-center font-bold text-xs cursor-not-allowed"><i class="fa-solid fa-chevron-right"></i></span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    // Client-side search filtering
    const searchInput = document.getElementById('search-pelatih');
    const tableRows = document.querySelectorAll('.row-pelatih');

    if (searchInput) {
        searchInput.addEventListener('input', function(e) {
            const query = e.target.value.toLowerCase();
            tableRows.forEach(row => {
                const nama = row.querySelector('.cell-nama').textContent.toLowerCase();
                if (nama.includes(query)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
