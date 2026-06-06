<?php
require_once __DIR__ . '/config/database.php';
$db = getDB();

require_once __DIR__ . '/includes/public_header.php';
?>

<!-- Banner Section -->
<section class="gradient-bg py-16 border-b border-slate-100 relative overflow-hidden">
    <div class="absolute -right-24 -top-24 w-96 h-96 rounded-full bg-brand-500/5 blur-3xl"></div>
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 text-center space-y-4">
        <h1 class="text-3xl sm:text-4xl font-black text-slate-900 tracking-tight">Kebijakan Privasi</h1>
        <div class="w-16 h-1 bg-brand-500 mx-auto rounded-full"></div>
        <p class="text-xs text-slate-500">Terakhir diperbarui: <?= date('d F Y') ?></p>
    </div>
</section>

<!-- Content Section -->
<section class="py-16 bg-white">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="bg-slate-50 border border-slate-100 rounded-3xl p-8 sm:p-12 shadow-sm space-y-8 text-sm text-slate-650 leading-relaxed text-justify">
            <div>
                <h3 class="text-lg font-black text-slate-900 mb-3">1. Informasi yang Kami Kumpulkan</h3>
                <p>Silat Sport Jakarta (SSJ) mengumpulkan informasi pribadi yang Anda berikan secara langsung saat mendaftarkan atlet, mengajukan kemitraan pelatih, atau menghubungi kami. Informasi ini mencakup nama lengkap, tempat/tanggal lahir, jenis kelamin, alamat, nomor telepon WhatsApp, dokumen identitas (KK, KIA, Akta Kelahiran), dan detail instansi sekolah.</p>
            </div>

            <div>
                <h3 class="text-lg font-black text-slate-900 mb-3">2. Penggunaan Informasi</h3>
                <p>Kami menggunakan data yang dikumpulkan untuk keperluan administrasi internal klub, verifikasi keabsahan umur atlet dalam partisipasi kejuaraan pencak silat resmi, penyusunan program pelatihan, dan komunikasi terkait jadwal latihan, biaya bulanan, serta pengumuman penting lainnya.</p>
            </div>

            <div>
                <h3 class="text-lg font-black text-slate-900 mb-3">3. Keamanan & Perlindungan Data</h3>
                <p>SSJ berkomitmen menjaga kerahasiaan dokumen berkas penting seperti Kartu Keluarga, KIA, dan Akta Kelahiran. Berkas digital disimpan dengan aman di server kami dan hanya dapat diakses oleh petugas administratif/admin resmi klub yang berwenang demi mencegah kebocoran informasi.</p>
            </div>

            <div>
                <h3 class="text-lg font-black text-slate-900 mb-3">4. Pembagian Informasi Pihak Ketiga</h3>
                <p>Kami tidak akan menjual, menyewakan, atau menyebarluaskan data pribadi Anda kepada pihak luar. Informasi pribadi atlet hanya akan diserahkan kepada panitia kejuaraan pencak silat resmi (seperti IPSI atau penyelenggara turnamen terkait) atas persetujuan orang tua/atlet demi kepentingan registrasi pertandingan.</p>
            </div>

            <div>
                <h3 class="text-lg font-black text-slate-900 mb-3">5. Kontak Kebijakan</h3>
                <p>Apabila Anda memiliki pertanyaan, perubahan data pribadi, atau keluhan terkait kebijakan privasi kami, silakan hubungi tim sekretariat Silat Sport Jakarta melalui email <b>ssjakarta.club@gmail.com</b>.</p>
            </div>
        </div>
    </div>
</section>

<?php
require_once __DIR__ . '/includes/public_footer.php';
?>
