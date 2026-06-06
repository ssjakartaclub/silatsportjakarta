<?php
require_once __DIR__ . '/config/database.php';
$db = getDB();

// Fetch settings
$settingsList = $db->query("SELECT setting_key, setting_value FROM ssj_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
$siteTitle = $settingsList['site_title'] ?? 'Silat Sport Jakarta';
$aboutText = $settingsList['about_text'] ?? 'Silat Sport Jakarta (SSJ) adalah wadah pembinaan olahraga bela diri Pencak Silat prestasi di Jakarta.';
$socialInstagram = $settingsList['social_instagram'] ?? '';
$socialTiktok = $settingsList['social_tiktok'] ?? '';

$pageTitle = "Tentang Kami";
require_once __DIR__ . '/includes/public_header.php';
?>

    <!-- Main Container -->
    <main class="flex-1">
        <!-- Hero Section -->
        <section class="relative bg-slate-950 text-white overflow-hidden py-24 md:py-32">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_30%_30%,#ea580c18,transparent_45%)]"></div>
            <div class="absolute inset-0 bg-grid-pattern opacity-10"></div>
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center relative z-10">
                <span class="text-xs font-black text-brand-500 tracking-widest uppercase mb-4 block">SIAPA KAMI</span>
                <h1 class="text-3xl md:text-5xl lg:text-6xl font-black tracking-tight leading-none mb-6">Membangun Karakter & Prestasi Melalui Pencak Silat</h1>
                <p class="text-sm md:text-lg text-slate-400 max-w-3xl mx-auto leading-relaxed">Silat Sport Jakarta (SSJ) adalah wadah pembinaan olahraga bela diri Pencak Silat prestasi yang berdedikasi melahirkan atlet-atlet profesional, kompetitif, dan berkarakter mulia.</p>
            </div>
        </section>

        <!-- Profile Section -->
        <section class="py-20 bg-white">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-12 items-center">
                    <div>
                        <span class="text-xs font-black text-brand-600 tracking-widest uppercase mb-3 block">Profil Klub</span>
                        <h2 class="text-2xl md:text-3xl font-black text-slate-900 leading-tight mb-6">Mengenal Silat Sport Jakarta</h2>
                        <div class="space-y-4 text-sm text-slate-600 leading-relaxed text-justify">
                            <p>Silat Sport Jakarta (SSJ) lahir dari kebersamaan yang sederhana — sebuah perbincangan di <strong class="text-slate-800">Warkop Pakde Manju</strong>, di sudut gang dekat GOR Brigif, Kalisari, Ps. Rebo, Jakarta Timur. Dari obrolan di warung kopi itulah gagasan mendirikan wadah pembinaan pencak silat prestasi untuk anak-anak muda mulai diperjuangkan.</p>
                            <p>Langkah pertama dimulai dengan berlatih langsung di <strong class="text-slate-800">GOR Brigif, Kalisari</strong>. Dengan semangat dan tekad yang kuat, SSJ kemudian dipercaya untuk mulai melatih di sekolah pertamanya: <strong class="text-slate-800">SDN Kebon Baru 09</strong>. Dari sini, perjalanan panjang membangun generasi pesilat berprestasi dimulai.</p>
                            <p>Satu demi satu sekolah membuka pintu. Atlet demi atlet naik podium. Hingga kini SSJ telah hadir di berbagai cabang latihan di wilayah Depok dan Jakarta, membimbing ratusan atlet muda dengan program terstruktur yang memadukan teknik tradisional dengan pendekatan sport science modern.</p>
                        </div>
                    </div>
                    <div class="relative">
                        <div class="absolute -inset-4 bg-gradient-to-tr from-brand-500 to-amber-500 rounded-3xl opacity-10 blur-xl"></div>
                        <img src="assets/img/logo_ssj.png" alt="SSJ Club" class="relative rounded-3xl border border-slate-100 shadow-2xl w-full max-w-sm mx-auto aspect-square object-cover bg-white p-6">
                    </div>
                </div>
            </div>
        </section>

        <!-- Vision and Mission Section -->
        <section class="py-20 bg-slate-50 border-y border-slate-100">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-16">
                    <span class="text-xs font-black text-brand-600 tracking-widest uppercase mb-3 block">ARAH & TUJUAN</span>
                    <h2 class="text-2xl md:text-3xl font-black text-slate-900 leading-tight">Visi & Misi SSJ</h2>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-12">
                    <!-- Vision Card -->
                    <div class="bg-white border border-slate-200/60 rounded-3xl p-8 md:p-10 shadow-xl relative overflow-hidden flex flex-col justify-between">
                        <div class="absolute -right-8 -top-8 w-24 h-24 rounded-full bg-brand-500/5"></div>
                        <div>
                            <div class="w-12 h-12 rounded-2xl bg-brand-100 text-brand-600 flex items-center justify-center text-lg mb-6">
                                <i class="fa-solid fa-eye"></i>
                            </div>
                            <h3 class="text-xl font-extrabold text-slate-950 mb-4">Visi Kami</h3>
                            <p class="text-sm text-slate-650 leading-relaxed text-justify">Menjadi klub pembinaan Pencak Silat prestasi terkemuka di Indonesia yang melahirkan generasi atlet berkelas dunia, berintegritas tinggi, dan melestarikan warisan budaya luhur bangsa Indonesia.</p>
                        </div>
                    </div>

                    <!-- Mission Card -->
                    <div class="bg-white border border-slate-200/60 rounded-3xl p-8 md:p-10 shadow-xl relative overflow-hidden flex flex-col">
                        <div class="absolute -right-8 -top-8 w-24 h-24 rounded-full bg-amber-500/5"></div>
                        <div class="w-12 h-12 rounded-2xl bg-amber-100 text-amber-600 flex items-center justify-center text-lg mb-6">
                            <i class="fa-solid fa-bullseye"></i>
                        </div>
                        <h3 class="text-xl font-extrabold text-slate-950 mb-4">Misi Kami</h3>
                        <ul class="space-y-3.5 text-sm text-slate-650">
                            <li class="flex gap-3 items-start">
                                <i class="fa-solid fa-circle-check text-brand-600 mt-1 flex-shrink-0"></i>
                                <span>Menyediakan program latihan berkualitas tinggi berbasis sport science untuk mengoptimalkan potensi atlet.</span>
                            </li>
                            <li class="flex gap-3 items-start">
                                <i class="fa-solid fa-circle-check text-brand-600 mt-1 flex-shrink-0"></i>
                                <span>Menyalurkan atlet berbakat ke berbagai ajang kejuaraan pencak silat resmi di tingkat daerah hingga internasional.</span>
                            </li>
                            <li class="flex gap-3 items-start">
                                <i class="fa-solid fa-circle-check text-brand-600 mt-1 flex-shrink-0"></i>
                                <span>Membina karakter atlet yang disiplin, jujur, tangguh, dan berakhlak mulia melalui nilai-nilai luhur Pencak Silat.</span>
                            </li>
                            <li class="flex gap-3 items-start">
                                <i class="fa-solid fa-circle-check text-brand-600 mt-1 flex-shrink-0"></i>
                                <span>Menjalin kemitraan strategis dengan sekolah-sekolah dan instansi guna mempromosikan pencak silat sebagai olahraga prestasi utama.</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <!-- Core Values Section -->
        <section class="py-20 bg-white">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-16">
                    <span class="text-xs font-black text-brand-600 tracking-widest uppercase mb-3 block">PRINSIP UTAMA</span>
                    <h2 class="text-2xl md:text-3xl font-black text-slate-900 leading-tight">Nilai-Nilai Luhur Kami</h2>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-8">
                    <!-- Value 1 -->
                    <div class="text-center p-6 space-y-4">
                        <div class="w-16 h-16 rounded-full bg-brand-50 text-brand-600 flex items-center justify-center text-xl mx-auto shadow-md">
                            <i class="fa-solid fa-handshake"></i>
                        </div>
                        <h4 class="font-extrabold text-slate-900 text-lg">Integritas</h4>
                        <p class="text-xs text-slate-500 leading-relaxed">Menjunjung tinggi sportivitas, kejujuran dalam kompetisi, serta bersikap ksatria di dalam maupun di luar arena.</p>
                    </div>

                    <!-- Value 2 -->
                    <div class="text-center p-6 space-y-4">
                        <div class="w-16 h-16 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center text-xl mx-auto shadow-md">
                            <i class="fa-solid fa-user-shield"></i>
                        </div>
                        <h4 class="font-extrabold text-slate-900 text-lg">Disiplin</h4>
                        <p class="text-xs text-slate-500 leading-relaxed">Disiplin dalam kehadiran, kepatuhan instruksi pelatih, serta konsistensi menjaga kebugaran fisik adalah kunci keberhasilan.</p>
                    </div>

                    <!-- Value 3 -->
                    <div class="text-center p-6 space-y-4">
                        <div class="w-16 h-16 rounded-full bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl mx-auto shadow-md">
                            <i class="fa-solid fa-trophy"></i>
                        </div>
                        <h4 class="font-extrabold text-slate-900 text-lg">Prestasi</h4>
                        <p class="text-xs text-slate-500 leading-relaxed">Mengembangkan mental juara untuk selalu memberikan usaha terbaik dan pantang menyerah dalam mencapai tujuan tertinggi.</p>
                    </div>
                </div>
            </div>
        </section>
    </main>/main>

<?php
require_once __DIR__ . '/includes/public_footer.php';
?>
