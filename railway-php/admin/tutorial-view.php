<?php $can=static fn(string $menu): bool=>in_array($menu,$allowedTabs,true); ?>
<p class="tutorial-intro">Buka topik yang dibutuhkan. Panduan mengikuti menu yang tersedia untuk akun Anda.</p>
<?php if($can('pengaturan')):?>
<details class="panel tutorial-topic" id="rekening" open>
 <summary>Rekening &amp; QRIS</summary><div class="tutorial-body">
 <ol>
  <li>Buka <strong>Pengaturan → Pembayaran</strong>. Isi bank, nomor rekening, dan nama pemilik sesuai rekening resmi yang disetujui pengurus.</li>
  <li>Cocokkan ulang nomor dan nama penerima. Centang konfirmasi, masukkan sandi Superadmin, lalu klik <strong>Simpan rekening</strong>.</li>
  <li>Untuk QRIS, unggah gambar resmi tanpa dipotong. Cocokkan nama merchant, lalu klik <strong>Simpan QRIS</strong>.</li>
 </ol>
 <p>Menyimpan rekening atau QRIS tidak membuka pembayaran publik. Cek status pembayaran di bagian atas menu.</p>
 <figure class="tutorial-shot"><a href="/tutorial/gambar/rekening.webp" target="_blank" rel="noopener" aria-label="Perbesar screenshot Rekening & QRIS"><img src="/tutorial/gambar/rekening.webp" loading="lazy" decoding="async" alt="Petunjuk nomor rekening, nama penerima, dan tombol simpan."></a><figcaption>Contoh tampilan · Ketuk gambar untuk memperbesar</figcaption></figure>
 <figure class="tutorial-shot"><a href="/tutorial/gambar/qris.webp" target="_blank" rel="noopener" aria-label="Perbesar screenshot QRIS"><img src="/tutorial/gambar/qris.webp" loading="lazy" decoding="async" alt="Form unggah gambar QRIS resmi dan tombol Simpan QRIS."></a><figcaption>Contoh pengaturan QRIS · Ketuk gambar untuk memperbesar</figcaption></figure>
 <a class="tutorial-link" href="/admin/?tab=pengaturan">Buka Pembayaran</a>
 </div>
</details>
<?php endif;?>
<?php if($can('artikel')):?>
<details class="panel tutorial-topic" id="artikel">
 <summary>Artikel</summary><div class="tutorial-body">
 <ol>
  <li>Buka <strong>Artikel → Tulis artikel</strong>, atau klik <strong>Edit</strong> di kartu artikel.</li>
  <li>Isi judul dan tulisan. Tambahkan foto sampul, kategori, dan kata kunci jika perlu.</li>
  <li>Cek <strong>Skor SEO</strong> dan <strong>Pratinjau isi artikel</strong>. Klik <strong>Simpan draf</strong> atau <strong>Terbitkan</strong>.</li>
  <li>Untuk menampilkan artikel di beranda, centang <strong>Tampilkan di beranda setelah terbit</strong> jika mode beranda otomatis. Dalam mode pilihan, minta Superadmin memasukkannya ke <strong>Artikel Pilihan</strong>.</li>
 </ol>
 <p>Untuk menarik artikel dari publikasi tanpa menghapusnya, pilih <strong>Tarik ke draf</strong> di editor.</p>
 <figure class="tutorial-shot"><a href="/tutorial/gambar/artikel.webp" target="_blank" rel="noopener" aria-label="Perbesar screenshot Artikel"><img src="/tutorial/gambar/artikel.webp" loading="lazy" decoding="async" alt="Grid artikel dengan tombol Tulis artikel dan Edit."></a><figcaption>Contoh tampilan · Ketuk gambar untuk memperbesar</figcaption></figure>
 <a class="tutorial-link" href="/admin/?tab=artikel">Buka Artikel</a>
 </div>
</details>
<?php endif;?>
<?php if($can('program')):?>
<details class="panel tutorial-topic" id="program">
 <summary>Program donasi</summary><div class="tutorial-body">
 <ol>
  <li>Buka <strong>Program → Tambah program</strong>. Isi nama, ringkasan, detail, dan foto sampul. Target donasi dan batas waktu bersifat opsional.</li>
  <li>Gunakan status <strong>Draf</strong> untuk persiapan atau <strong>Terbit</strong> agar program punya halaman sendiri. Centang <strong>Tampilkan di halaman Program jika diterbitkan</strong> agar masuk katalog.</li>
  <li>Klik <strong>Simpan program</strong>, lalu gunakan <strong>Lihat</strong> di kartu untuk memeriksa halaman publik.</li>
 </ol>
 <p>Gunakan status <strong>Arsip</strong> untuk program yang sudah tidak ditayangkan. Riwayat donasi tidak ikut terhapus.</p>
 <figure class="tutorial-shot"><a href="/tutorial/gambar/program.webp" target="_blank" rel="noopener" aria-label="Perbesar screenshot Program"><img src="/tutorial/gambar/program.webp" loading="lazy" decoding="async" alt="Katalog program dengan filter status dan tombol Tambah program."></a><figcaption>Contoh tampilan · Ketuk gambar untuk memperbesar</figcaption></figure>
 <a class="tutorial-link" href="/admin/?tab=program">Buka Program</a>
 </div>
</details>
<?php endif;?>
<?php if($can('donasi')):?>
<details class="panel tutorial-topic" id="transaksi">
 <summary>Transaksi &amp; laporan donasi</summary><div class="tutorial-body">
 <ol>
  <li>Buka <strong>Donasi</strong> untuk melihat total donasi terkonfirmasi dan penggunaan dana yang tercatat.</li>
  <li>Di daftar transaksi, cek nama, tanggal WIB, dan nominal. Di HP, geser tabel ke samping untuk melihat semua kolom.</li>
  <li>Kalau ada transaksi ganda atau keliru, catat tanggal dan nominalnya, cocokkan dengan mutasi resmi, lalu laporkan ke Superadmin untuk ditindaklanjuti.</li>
 </ol>
 <p>Menu ini <strong>hanya untuk laporan</strong>. Ubah, hapus, dan verifikasi transaksi belum tersedia di panel ini.</p>
 <figure class="tutorial-shot"><a href="/tutorial/gambar/transaksi.webp" target="_blank" rel="noopener" aria-label="Perbesar screenshot Laporan donasi"><img src="/tutorial/gambar/transaksi.webp" loading="lazy" decoding="async" alt="Ringkasan dan tabel transaksi terkonfirmasi."></a><figcaption>Contoh tampilan · Ketuk gambar untuk memperbesar</figcaption></figure>
 <a class="tutorial-link" href="/admin/?tab=donasi">Buka Donasi</a>
 </div>
</details>
<?php endif;?>
<?php if($can('pengaturan')):?>
<details class="panel tutorial-topic" id="beranda">
 <summary>Foto, slide &amp; isi beranda</summary><div class="tutorial-body">
 <ol>
  <li>Buka <strong>Pengaturan → Beranda</strong>. Atur Program Unggulan, Artikel Pilihan, foto pembuka, dan slide hero.</li>
  <li>Pakai <strong>Pratinjau HP</strong>. <strong>Simpan Draf</strong> belum mengubah halaman publik.</li>
  <li>Klik <strong>Terbitkan Beranda</strong> saat sudah siap.</li>
 </ol>
 <figure class="tutorial-shot"><a href="/tutorial/gambar/beranda.webp" target="_blank" rel="noopener" aria-label="Perbesar screenshot Pengaturan beranda"><img src="/tutorial/gambar/beranda.webp" loading="lazy" decoding="async" alt="Kontrol slide hero dan tombol untuk menyimpan atau menerbitkan."></a><figcaption>Contoh tampilan · Ketuk gambar untuk memperbesar</figcaption></figure>
 <a class="tutorial-link" href="/admin/?tab=pengaturan&amp;area=beranda">Buka Pengaturan Beranda</a>
 </div>
</details>
<details class="panel tutorial-topic" id="tim">
 <summary>Atur tim admin</summary><div class="tutorial-body">
 <ol>
  <li>Buka <strong>Pengaturan → Tim Admin</strong>. Isi nama dan email, lalu pilih role sesuai tugasnya.</li>
  <li>Pilih <strong>Aktifkan langsung</strong> untuk mendapat chat WhatsApp siap salin, atau <strong>Buat undangan</strong> agar admin menetapkan sandi sendiri.</li>
  <li>Kirim akses melalui chat pribadi. Sandi sementara berlaku 48 jam dan harus diganti saat pertama masuk.</li>
 </ol>
 <figure class="tutorial-shot"><a href="/tutorial/gambar/tim.webp" target="_blank" rel="noopener" aria-label="Perbesar screenshot Tim Admin"><img src="/tutorial/gambar/tim.webp" loading="lazy" decoding="async" alt="Form nama, email, role, dan pilihan aktivasi."></a><figcaption>Contoh tampilan · Ketuk gambar untuk memperbesar</figcaption></figure>
 <a class="tutorial-link" href="/admin/?tab=pengaturan&amp;area=tim">Buka Tim Admin</a>
 </div>
</details>
<?php endif;?>
<?php if($can('analytics')):?>
<details class="panel tutorial-topic" id="analitik">
 <summary>Analitik &amp; SEO</summary><div class="tutorial-body">
 <p>Menu <strong>Analitik</strong> memuat ringkasan kunjungan dan Dashboard SEO. Integrasi Google diatur oleh Superadmin.</p>
 <figure class="tutorial-shot"><a href="/tutorial/gambar/analitik.webp" target="_blank" rel="noopener" aria-label="Perbesar screenshot Analitik"><img src="/tutorial/gambar/analitik.webp" loading="lazy" decoding="async" alt="Ringkasan kunjungan dan pengaturan GA4."></a><figcaption>Contoh tampilan · Ketuk gambar untuk memperbesar</figcaption></figure>
 <a class="tutorial-link" href="/admin/?tab=analytics">Buka Analitik</a>
 </div>
</details>
<?php endif;?>
<details class="panel tutorial-topic" id="akun">
 <summary>Akun saya &amp; ganti sandi</summary><div class="tutorial-body">
 <p>Buka <strong>Akun saya</strong> untuk mengubah profil, membuat sandi baru, atau keluar dari panel.</p>
 <figure class="tutorial-shot"><a href="/tutorial/gambar/akun.webp" target="_blank" rel="noopener" aria-label="Perbesar screenshot Ganti sandi"><img src="/tutorial/gambar/akun.webp" loading="lazy" decoding="async" alt="Form untuk mengganti sandi akun sendiri."></a><figcaption>Contoh tampilan · Ketuk gambar untuk memperbesar</figcaption></figure>
 <a class="tutorial-link" href="/admin/?tab=akun#sandi">Buka Akun saya</a>
 </div>
</details>
