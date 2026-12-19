# Modul donasi Bunyanun Marshush

Beranda Vercel adalah katalog program donasi. Halaman pendaftaran santri V3.1 tetap di /v3/index.html. /donasi/?program=<id> membawa pilihan program ke formulir dan rekam donasi; /donasi/?admin tetap untuk pengurus. Tidak ada layanan payment gateway. Pengurus memeriksa mutasi rekening atau riwayat QRIS resmi dan memasukkan referensi transaksi yang unik. Hanya donasi yang terverifikasi dihitung; pengiriman ulang ID sama tidak membuat baris kedua.

## Sebelum donasi dibuka
Pada versi review Vercel, pembayaran tidak aktif. Formulir dapat ditinjau, tetapi tidak menampilkan rekening atau QRIS dan tidak mengirim data. Jangan menambahkan host review ke DONASI_HOSTS.

## Sebelum produksi
- Dapatkan persetujuan pesantren atas penerima, penggunaan QRIS, dan cek kewajiban izin serta pelaporan sebelum meminta donasi publik.
- Gunakan PostgreSQL khusus proyek memakai koneksi TLS dan akun aplikasi dengan akses minimum. Jalankan server/schema.sql dengan akun migrasi. Tetapkan backup serta masa retensi, SOP pengurus dan pemulihan transaksi. Jangan menggunakan basis data aplikasi lain.
- Tambahkan DATABASE_URL dan DONASI_ADMIN_KEY acak (minimal 32 karakter; simpan di pengelola sandi) sebagai secret hosting. Buat DONASI_BANK, DONASI_ACCOUNT, DONASI_HOLDER, dan DONASI_QRIS_URL sesuai data resmi. File QRIS pada URL HTTPS harus berasal dari pengelola resmi, tidak diedit; cek nama merchant dengan pemindaian sebelum publikasi. Pisahkan env preview dari produksi.
- Lindungi akses admin dengan lapisan tambahan dan terapkan pembatasan request untuk endpoint pembuatan/percobaan login/status sebelum buka publik. Jangan menaruh kunci di frontend atau repo. Status publik hanya dapat dilihat dengan kode acak lengkap; kode adalah tautan privat, jangan sebar.
- Publikasikan pemberitahuan privasi dan kontak resmi. Halaman tidak meminta unggah bukti; operator membandingkan jumlah, referensi, dan waktu dengan catatan resmi. Setelah persetujuan, aktifkan DONASI_LIVE=1, verifikasi secara end-to-end dan baru arahkan domain/alias jika diminta. Bila konfigurasi tidak lengkap aplikasi tidak menerima donasi.
- Saat pengurus memverifikasi, gunakan referensi transaksi settlement (bank/QRIS) yang benar-benar unik. Cocokkan dana sebelum verifikasi. Keputusan final, pembetulan/refund mengikuti SOP pengurus di luar modul.

## Verifikasi lokal
npm ci && npm test. Tes menggunakan PostgreSQL embedded dan tidak menghubungi bank, QRIS, atau database produksi.
