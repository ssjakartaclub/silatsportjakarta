<?php
require_once __DIR__ . '/club_contact.php';
if (!isset($settingsList)) {
    require_once __DIR__ . '/../config/database.php';
    $db = getDB();
    $settingsList = $db->query("SELECT setting_key, setting_value FROM ssj_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
}
$clubContact = getClubContact();
$socialInstagram = $settingsList['social_instagram'] ?? '';
$socialTiktok = $settingsList['social_tiktok'] ?? '';
?>
    </main>

    <!-- Redesigned Professional Footer -->
    <footer class="bg-slate-950 text-slate-400 py-16 border-t border-slate-900/60 relative overflow-hidden">
        <div class="absolute -right-32 -bottom-32 w-64 h-64 rounded-full bg-brand-500/5 blur-3xl"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-12 mb-12">
                <!-- Column 1: Info Brand -->
                <div class="md:col-span-5 space-y-6">
                    <div class="flex items-center gap-3">
                        <img src="assets/img/logo_ssj.png" alt="Logo SSJ" class="w-12 h-12 rounded-2xl object-cover border border-slate-800 p-1 bg-white">
                        <div>
                            <span class="text-white font-extrabold text-base block tracking-tight">SSJ CLUB</span>
                            <span class="text-[10px] text-slate-500 uppercase font-black tracking-widest">Silat Sport Jakarta</span>
                        </div>
                    </div>
                    <p class="text-xs text-slate-400 leading-relaxed max-w-sm">Wadah Pembinaan Olahraga Bela Diri Pencak Silat Prestasi Terbaik di Jakarta. Kami melatih dengan disiplin, integritas, dan semangat mental juara.</p>
                    <!-- Social icons -->
                    <div class="flex items-center gap-3 pt-2">
                        <?php if (!empty($socialInstagram)): ?>
                            <a href="<?= htmlspecialchars($socialInstagram) ?>" target="_blank" class="w-9 h-9 rounded-xl bg-slate-900 hover:bg-brand-600 text-slate-400 hover:text-white flex items-center justify-center transition-all duration-200 border border-slate-900 hover:border-brand-500/25" title="Instagram">
                                <i class="fa-brands fa-instagram text-lg"></i>
                            </a>
                        <?php endif; ?>
                        <?php if (!empty($socialTiktok)): ?>
                            <a href="<?= htmlspecialchars($socialTiktok) ?>" target="_blank" class="w-9 h-9 rounded-xl bg-slate-900 hover:bg-brand-600 text-slate-400 hover:text-white flex items-center justify-center transition-all duration-200 border border-slate-900 hover:border-brand-500/25" title="TikTok">
                                <i class="fa-brands fa-tiktok text-base"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Column 2: Quick Links -->
                <div class="md:col-span-3 space-y-5">
                    <h4 class="text-white text-xs font-black uppercase tracking-widest border-l-2 border-brand-500 pl-3">Tautan Pintas</h4>
                    <ul class="space-y-2.5 text-xs">
                        <li><a href="index.php" class="hover:text-brand-500 transition-colors">Beranda</a></li>
                        <li><a href="tentang_kami.php" class="hover:text-brand-500 transition-colors">Tentang Kami</a></li>
                        <li><a href="index.php#branches" class="hover:text-brand-500 transition-colors">Tempat Latihan</a></li>
                        <li><a href="index.php#coaches" class="hover:text-brand-500 transition-colors">Dewan Pelatih</a></li>
                        <li><a href="index.php#achievements" class="hover:text-brand-500 transition-colors">Daftar Prestasi</a></li>
                        <li><a href="galeri.php" class="hover:text-brand-500 transition-colors">Galeri Foto</a></li>
                    </ul>
                </div>

                <!-- Column 3: Contact Info -->
                <div class="md:col-span-4 space-y-5">
                    <h4 class="text-white text-xs font-black uppercase tracking-widest border-l-2 border-brand-500 pl-3">Hubungi Kami</h4>
                    <ul class="space-y-3.5 text-xs text-slate-400">
                        <li class="flex items-start gap-3">
                            <i class="fa-solid fa-location-dot text-brand-500 mt-0.5"></i>
                            <span class="leading-relaxed text-slate-400"><?= htmlspecialchars($clubContact['address']) ?></span>
                        </li>
                        <li class="flex items-center gap-3">
                            <i class="fa-solid fa-envelope text-brand-500"></i>
                            <a href="mailto:<?= htmlspecialchars($clubContact['email']) ?>" class="text-slate-400 hover:text-brand-500 transition-colors"><?= htmlspecialchars($clubContact['email']) ?></a>
                        </li>
                        <li class="flex items-center gap-3">
                            <i class="fa-solid fa-globe text-brand-500"></i>
                            <span class="text-slate-400"><?= htmlspecialchars($clubContact['website']) ?></span>
                        </li>
                        <li class="flex items-start gap-3">
                            <i class="fa-solid fa-phone text-brand-500 mt-0.5"></i>
                            <div class="flex flex-col gap-1">
                                <?php foreach ($clubContact['phones'] as $phone): ?>
                                <span class="text-slate-400"><?= htmlspecialchars($phone) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </li>
                    </ul>
                    <!-- WhatsApp widgets in footer -->
                    <div class="pt-2 flex flex-wrap gap-2">
                        <a href="https://wa.me/6283879795778" target="_blank" class="inline-flex items-center gap-2 px-3 py-2.5 rounded-xl bg-emerald-600/10 hover:bg-emerald-600 text-emerald-450 hover:text-white border border-emerald-500/25 transition-all text-[11px] font-bold shadow-md shadow-emerald-500/5 hover:scale-[1.02]">
                            <i class="fa-brands fa-whatsapp text-sm"></i>
                            <span>WhatsApp 1</span>
                        </a>
                        <a href="https://wa.me/6289673651810" target="_blank" class="inline-flex items-center gap-2 px-3 py-2.5 rounded-xl bg-emerald-600/10 hover:bg-emerald-600 text-emerald-450 hover:text-white border border-emerald-500/25 transition-all text-[11px] font-bold shadow-md shadow-emerald-500/5 hover:scale-[1.02]">
                            <i class="fa-brands fa-whatsapp text-sm"></i>
                            <span>WhatsApp 2</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Divider -->
            <div class="border-t border-slate-900/60 my-10"></div>

            <!-- Bottom footer -->
            <div class="flex flex-col md:flex-row items-center justify-between gap-4 text-xs">
                <p>&copy; <?= date('Y') ?> Silat Sport Jakarta. All rights reserved.</p>
                <div class="flex items-center gap-4">
                    <a href="privacy_policy.php" class="hover:text-brand-500 transition-colors">Kebijakan Privasi</a>
                    <span>•</span>
                    <a href="terms_conditions.php" class="hover:text-brand-500 transition-colors">Syarat & Ketentuan</a>
                    <span>•</span>
                    <a href="login.php" class="hover:text-brand-500 transition-colors">Portal Admin</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Collaboration Popup Modal -->
    <div id="collab-modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-md z-[100] hidden items-center justify-center p-4">
        <!-- Modal Box -->
        <div class="bg-white border border-slate-100 rounded-3xl p-6 sm:p-8 shadow-2xl w-full max-w-xl relative max-h-[90vh] overflow-y-auto">
            <button onclick="closeCollabModal()" class="absolute top-6 right-6 text-slate-400 hover:text-slate-650 text-xl transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
            
            <div class="space-y-6 text-left">
                <div class="text-center space-y-2">
                    <span class="text-xs font-black text-brand-600 uppercase tracking-widest block">FORMULIR PENGAJUAN</span>
                    <h3 class="text-xl font-black text-slate-900 tracking-tight">Kemitraan Pelatih SSJ</h3>
                    <p class="text-[11px] text-slate-500 max-w-xs mx-auto">Silakan isi detail di bawah ini. Tim kami akan segera menghubungi Anda melalui WhatsApp.</p>
                </div>

                <form action="index.php" method="POST" class="space-y-4">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                    <input type="hidden" name="action" value="request_coach">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Nama Sekolah / Instansi / Individu</label>
                            <input type="text" name="nama_sekolah" placeholder="Contoh: SMPN 12 Jakarta" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-slate-400" required>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Nama Kontak Person</label>
                            <input type="text" name="nama_kontak" placeholder="Contoh: Budi Gunawan" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-slate-400" required>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Nomor WhatsApp Aktif</label>
                        <input type="text" name="no_whatsapp" placeholder="Contoh: 081234567890" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-slate-400" required>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Alamat / Lokasi Latihan</label>
                        <textarea name="alamat" rows="2" placeholder="Alamat lengkap lokasi..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-slate-400" required></textarea>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Maksud & Keterangan</label>
                        <textarea name="maksud_tujuan" rows="3" placeholder="Kebutuhan eskul silat untuk 30 siswa SMP, latihan seminggu 2 kali..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-slate-400" required></textarea>
                    </div>

                    <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-extrabold text-xs py-3.5 rounded-xl shadow-lg shadow-brand-500/10 active:scale-[0.98] transition-all flex items-center justify-center gap-2">
                        <i class="fa-solid fa-paper-plane"></i>
                        <span>Kirim Pengajuan Sekarang</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Script for mobile menu & collaboration popup modal -->
    <script>
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const mobileMenu = document.getElementById('mobile-menu');

        if (mobileMenuBtn && mobileMenu) {
            mobileMenuBtn.addEventListener('click', () => {
                mobileMenu.classList.toggle('hidden');
            });
        }

        function toggleMenu() {
            if (mobileMenu) {
                mobileMenu.classList.toggle('hidden');
            }
        }

        function openCollabModal() {
            const modal = document.getElementById('collab-modal');
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.style.overflow = 'hidden';
            }
        }
        function closeCollabModal() {
            const modal = document.getElementById('collab-modal');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.body.style.overflow = '';
            }
        }
        // Auto-open Collab Modal if there is validation feedback (set from index.php)
        <?php if (!empty($successMessage) || !empty($errorMessage)): ?>
        document.addEventListener('DOMContentLoaded', () => {
            openCollabModal();
        });
        <?php endif; ?>
    </script>
</body>
</html>
