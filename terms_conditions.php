<?php
require_once __DIR__ . '/config/database.php';
$db = getDB();

require_once __DIR__ . '/includes/public_header.php';
?>

<!-- Banner Section -->
<section class="gradient-bg py-16 border-b border-slate-100 relative overflow-hidden">
    <div class="absolute -right-24 -top-24 w-96 h-96 rounded-full bg-brand-500/5 blur-3xl"></div>
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 text-center space-y-4">
        <h1 class="text-3xl sm:text-4xl font-black text-slate-900 tracking-tight">Syarat & Ketentuan</h1>
        <div class="w-16 h-1 bg-brand-500 mx-auto rounded-full"></div>
        <p class="text-xs text-slate-500">Terakhir diperbarui: <?= date('d F Y') ?></p>
    </div>
</section>

<!-- Content Section -->
<section class="py-16 bg-white">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="bg-slate-50 border border-slate-100 rounded-3xl p-8 sm:p-12 shadow-sm space-y-8 text-sm text-slate-650 leading-relaxed text-justify">
            <div>
                <h3 class="text-lg font-black text-slate-900 mb-3">1. Ketentuan Anggota Atlet</h3>
                <p>Setiap atlet yang bergabung di Silat Sport Jakarta (SSJ) diwajibkan mengikuti seluruh tata tertib latihan, menghormati dewan pelatih, menjaga nama baik klub, serta menggunakan seragam silat resmi klub selama sesi latihan berlangsung.</p>
            </div>

            <div>
                <h3 class="text-lg font-black text-slate-900 mb-3">2. Registrasi & Dokumen Pendukung</h3>
                <p>Orang tua atau atlet wajib memberikan data identitas asli dan akurat. Pemalsuan data umur atau dokumen administrasi (seperti KK/Akte) demi kepentingan kategori tanding kejuaraan dapat berakibat sanksi diskualifikasi dari turnamen dan keanggotaan klub.</p>
            </div>

            <div>
                <h3 class="text-lg font-black text-slate-900 mb-3">3. Kewajiban Finansial / Biaya Bulanan</h3>
                <p>Iuran pembinaan bulanan (SPP) wajib diselesaikan tepat waktu sesuai dengan ketentuan nominal cabang latihan masing-masing. Biaya pendaftaran turnamen/kejuaraan diatur secara terpisah berdasarkan kategori pertandingan yang diikuti oleh atlet.</p>
            </div>

            <div>
                <h3 class="text-lg font-black text-slate-900 mb-3">4. Keikutsertaan Turnamen</h3>
                <p>Keputusan pendelegasian atlet untuk mengikuti suatu kejuaraan/turnamen berada di bawah wewenang Dewan Pelatih dan Head Coach berdasarkan tingkat kedisiplinan, kesiapan fisik, serta performa teknik selama sesi latihan.</p>
            </div>

            <div>
                <h3 class="text-lg font-black text-slate-900 mb-3">5. Perubahan Syarat & Ketentuan</h3>
                <p>SSJ berhak mengubah atau memperbarui syarat dan ketentuan ini sewaktu-waktu tanpa pemberitahuan sebelumnya. Perubahan akan berlaku segera setelah dipublikasikan pada halaman situs web ini.</p>
            </div>
        </div>
    </div>
</section>

<?php
require_once __DIR__ . '/includes/public_footer.php';
?>
