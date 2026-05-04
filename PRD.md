📐 Rencana Eksekusi Proyek – “LaraPOS”
🛠️ Lingkungan & Tools
Laravel 11 (PHP 8.2+)

Database: MySQL 8 / MariaDB 10.6+

Frontend: Bootstrap 5 (via laravel/ui preset Bootstrap)

Autentikasi: Laravel UI Bootstrap (akun admin dibuat via seeder)

Package Pendukung:

simplesoftwareio/simple-qrcode (generasi QR untuk simulasi QRIS)

maatwebsite/excel atau barryvdh/laravel-dompdf (jika laporan diinginkan nanti)

Tanpa JavaScript kustom – semua aksi menggunakan full‑page reload (POST / GET), dropdown & modal Bootstrap diaktifkan oleh bootstrap.bundle.js bawaan (tidak kita tulis sendiri).

🔁 Siklus Hidup Pengembangan: “Back-end First → Cek Keamanan → Bootstrap → Cek Ulang → Approval”
Kita bagi menjadi 6 milestone dengan Checkpoint Security di antaranya.

Milestone 1 – Inisialisasi & Fondasi Back‑end (Back‑End First)
Tujuan: Semua logika bisnis inti berjalan murni melalui console command / test route tanpa tampilan grafis.

1.1 Setup Project & Database
Install Laravel 11: composer create-project laravel/laravel LaraPOS

Konfigurasi .env (database, app name, dll.)

Pasang package authentication Bootstrap: composer require laravel/ui, lalu jalankan php artisan ui bootstrap --auth → halaman login/register sudah tersedia (kita akan non‑aktifkan registrasi publik nanti)

1.2 Desain Database & Migrations
Buat tabel sesuai PRD:

Tabel	Kolom Penting
users	name, email, password, role (enum: admin, cashier)
categories	name, slug
products	barcode (unique), name, category_id, cost_price, selling_price, stock, min_stock, image_path
transactions	invoice_number, user_id, subtotal, discount (numeric), total, payment_method (cash/qris), created_at
transaction_items	transaction_id, product_id, product_name, quantity, unit_price, subtotal
Catatan: Keranjang belanja akan disimpan di session, bukan di database, agar ringan dan bebas clean‑up otomatis.

1.3 Model & Relasi
Definisikan relasi Eloquent:

Product milik Category

Transaction punya banyak TransactionItem

TransactionItem milik Transaction & Product

1.4 Logic Inti (Service Class / Action)
Buat service class tanpa bergantung HTTP layer agar bisa di‑test via CLI.

CartService – mengelola session cart: addItem(), removeItem(), updateQuantity(), getCart(), clearCart(), calculateTotals().

TransactionService – processTransaction(user, cart, payment_method, discount): begin DB transaction, kurangi stok, buat record transaction & item, clear cart, return transaction. Gunakan database transaction + lock untuk menghindari race condition saat pengurangan stok.

ProductService – CRUD produk + gambar.

PaymentSimulator – jika metode qris, generate QR Code berisi string “QRIS|INV123|AMOUNT” lalu simpan sebagai gambar (atau tampilkan sebagai data‑URI dari package QR code).

1.5 Autentikasi & Otorisasi
Matikan fitur registrasi publik (RegisterController). Admin dibuat manual via seeder.

Buat Policy untuk Product dan Transaction:

Admin bisa semua aksi.

Cashier hanya bisa melihat produk, membuat transaksi (POS), dan melihat riwayat transaksi.

Middleware role:admin,cashier kita daftarkan untuk route terkait.

1.6 Artisan Command untuk Uji Cepat
Buat command pos:test yang menjalankan simulasi:

Login user (pakai Auth::loginUsingId()),

Tambah produk lewat service,

Simulasikan transaksi,

Cek stok berkurang, cetak invoice dummy.
Ini untuk memastikan back‑end bisa dijalankan tanpa browser.

🧪 Hasil Milestone 1: Semua fitur bisnis bisa diakses dari terminal, menyelesaikan masalah stok, transaksi, dan role-based access. Belum ada tampilan HTML.

🔒 Checkpoint Security 1 – Audit Back‑end (Back‑end Only)
Sebelum menyentuh front‑end, kita pastikan keamanan di level kode dan logika.

Checklist Pengujian
Area	Uji dengan
Mass Assignment	Pastikan hanya kolom yang diizinkan di $fillable. Gunakan $guarded jika perlu.
SQL Injection	Semua query pakai Eloquent atau Query Builder. Tidak ada raw SQL dari input user.
XSS	Seluruh output di Blade akan otomatis di‑escape. Validasi input dengan strip_tags jika perlu.
CSRF	Semua form POST nantinya harus menyertakan @csrf. Di service layer tidak relevan.
Autorisasi	Coba akses endpoint seperti /admin/products dengan user role cashier via session mocking.
Stok Negatif	Gunakan DB::transaction + lockForUpdate() saat kurangi stok. Uji simulasi pembelian bersamaan (concurent).
File Upload	Validasi tipe MIME (png, jpg) dan ukuran, simpan di storage/app/public yang tidak dapat dieksekusi.
Session Security	Pastikan config session.secure, http_only, same_site disetel benar.
Password Hashing	Gunakan bcrypt otomatis (Laravel default).
Lakukan uji penetrasi sederhana dengan cURL atau Postman, pastikan error hanya muncul pada validasi yang benar, dan akses yang tidak sah direspons dengan 403/redirect.

✅ Lolos Checkpoint 1 → lanjut ke front‑end.

🎨 Milestone 2 – Implementasi Antarmuka Bootstrap (No Custom JS)
Tujuan: Semua halaman dibuat dengan Blade + Bootstrap 5; seluruh interaksi (add to cart, checkout) menggunakan POST/GET penuh tanpa AJAX.

2.1 Layout & Partials
Gunakan layout Bootstrap dari laravel/ui yang sudah tersedia (layouts/app.blade.php).

Modif sidebar/navbar sesuai role:

Admin: Dashboard, Produk (CRUD), Kategori, Transaksi (lihat semua), Laporan.

Cashier: POS (layar penjualan), Riwayat Transaksi saya.

2.2 Halaman Manajemen Produk (Admin)
Tabel produk dengan Bootstrap, pagination.

Form tambah/edit produk menggunakan route resource (Route::resource('products', ProductController::class)).

Hapus produk dengan form method DELETE (pakai @method('DELETE')).

Semua action refresh halaman.

2.3 Layar POS (Kasir)
Ini inti aplikasi, didesain tanpa JS sama sekali:

Pencarian Produk: Form GET sederhana di atas: user ketik nama/barcode, submit, halaman reload menampilkan hasil pencarian. Bisa gunakan select multiple dengan tombol “Tambah” di sebelah daftar hasil?
Rencana lebih solid: Di bawah form pencarian kita tampilkan satu form untuk memasukkan barang ke keranjang (product_id hidden, quantity input) dan tombol “Tambah ke Keranjang”. Setelah submit, halaman kembali menampilkan pos.

Keranjang: Data cart dibaca dari session di controller, ditampilkan dalam tabel Bootstrap. Setiap baris item punya dua form kecil:

Form untuk ubah qty (input number, submit otomatis? Tidak ada JS, jadi tombol “Update”).

Form untuk hapus item (method DELETE dengan konfirmasi modal Bootstrap? Modal Bootstrap butuh JS, tapi bisa kita ganti dengan halaman konfirmasi terpisah atau cukup tombol “Hapus” yang langsung submit dengan pesan konfirmasi sederhana pakai onclick="return confirm('Sure?')". Itu JavaScript satu baris, tapi kita hindari. Kita bisa gunakan intercept dengan halaman konfirmasi terpisah: route /cart/remove/{product_id} method DELETE dan redirect kembali ke pos. Atau kita akali: gunakan <button> dengan form action DELETE, dan untuk konfirmasi, gunakan onclick="return confirm('Yakin?')"—ini hanya satu baris inline, bukan JavaScript terpisah. Untuk ketat “tanpa embel-embel JavaScript”, kita pakai cara murni server: ketika klik “Hapus”, arahkan ke route /cart/remove/{id} yang langsung menghapus dan redirect, tanpa konfirmasi. Tampilkan pesan sukses via flash message. Itu lebih murni.

Checkout: Di bawah keranjang tampilkan input diskon (form GET/POST?) dan pilihan metode pembayaran (radio button). Tombol “Proses Pembayaran” akan submit form POST ke pos/checkout. Di backend, jalankan TransactionService::processTransaction(). Jika sukses, redirect ke halaman struk/invoice.

Keuntungan: Tidak ada AJAX, tidak ada Node.js, semua logika di server. Keranjang selalu sinkron dengan session.

2.4 Invoice / Struk
Halaman sederhana menampilkan detail transaksi, dengan opsi “Cetak” yang cukup menggunakan window.print() (inline di tag <button onclick="window.print()">Cetak</button>). Sekali lagi hanya satu baris, tapi tetap tanpa file JS. Bisa juga pakai CSS @media print agar tampilan cetak rapi.

2.5 Halaman QRIS
Untuk transaksi qris, setelah checkout, alihkan ke halaman pembayaran yang menampilkan gambar QR Code (generate via SimpleSoftwareIO\QrCode) dan petunjuk pembayaran. Tidak perlu refresh otomatis, cukup teks “Setelah dibayar, klik tombol Konfirmasi” yang mengarah ke transaksi tersebut (simulasi).

2.6 Laporan (Admin)
Daftar transaksi harian dengan filter tanggal (form GET).

Rangkuman pendapatan, jumlah transaksi.

Tombol export (jika diinginkan) berupa link download PDF/Excel (server‑side, tidak perlu JS).

🧪 Hasil Milestone 2: Antarmuka lengkap, berfungsi baik di desktop maupun tablet (dengan Bootstrap grid), tanpa satu pun file .js custom.

🔍 Milestone 3 – Pengujian Terintegrasi & Pengecekan (Checking)
Lakukan pengujian menyeluruh dengan alur pengguna nyata:

3.1 Pengujian Fungsional
Daftarkan dua user (admin, kasir). Login sebagai masing‑masing.

Admin: tambah produk, edit stok, hapus produk, lihat laporan.

Kasir: buka POS, tambah barang ke keranjang (cari via barcode/nama), ubah jumlah, hapus dari keranjang, checkout tunai & QRIS.

Verifikasi stok produk berkurang tepat, invoice tercetak, riwayat transaksi muncul.

Cek validasi form (misal stok kosong tidak bisa ditambahkan).

3.2 Pengujian Tampilan
Responsivitas di ponsel (Bootstrap grid akan menyesuaikan; layar POS mungkin lebih baik pakai tablet).

Tidak ada elemen yang pecah saat dicetak.

3.3 Pengujian Batasan
Input negatif, harga jual tidak masuk akal.

Barcode unik terduplikasi.

Stok habis, tetapi masih bisa masuk keranjang? (Harus dicegah saat add item: validasi stok > 0)

Proses transaksi bersamaan oleh dua kasir dengan stok terbatas; pastikan salah satu gagal dengan pesan jelas.

🧪 Hasil Milestone 3: Semua skenario berjalan, bug minor diperbaiki.

🔒 Checkpoint Security 2 – Audit Keamanan Menyeluruh
Sekarang, setelah UI ada, kita uji dari sisi pengguna.

4.1 Simulasi Serangan
XSS: Masukkan script di input nama produk, alamat, dsb. Pastikan Blade escape semua HTML.

CSRF: Gunakan tool seperti Burp Suite atau cURL untuk mencoba submit form tanpa token CSRF; harus ditolak 419.

IDOR (Insecure Direct Object Reference): Kasir mengakses rute admin seperti /admin/products/create atau mengedit produk milik admin. Harus diblokir Policy.

Rate Limiting: Coba login berkali‑kali dengan password salah; pastikan ada throttle (Laravel default di auth).

Sensitive Data Exposure: Periksa tidak ada password atau token di source code, session config aman.

4.2 Hardening
Atur APP_DEBUG=false di production.

Gunakan HTTPS (force dengan middleware).

Periksa permission folder (storage, bootstrap/cache) hanya untuk web server.

Jalankan php artisan route:list untuk cek middleware di setiap rute.

✅ Lolos Checkpoint 2 → masuk finalisasi.

✅ Milestone 4 – Approval & Packaging
5.1 Dokumentasi
Buat README.md lengkap:

Cara instalasi (clone, composer install, .env, migrate, seed, storage link).

Panduan penggunaan singkat untuk admin & kasir.

Lisensi (contoh: personal/commercial, white-label).

Screenshot semua halaman utama.

5.2 Persiapan Penjualan
Buat kode lisensi sederhana (opsional) atau cukup bungkus dalam ZIP.

Hapus data testing, sisakan hanya seeder admin (email: admin@test.com, password: password).

Pastikan storage/app/public symlink dibuat otomatis (bisa dimasukkan ke post-install script di composer.json).

Periksa ukuran file, bersihkan cache.

5.3 Final Walkthrough & Approval
Jalankan instalasi fresh di environment bersih (beda server) mengikuti dokumentasi.

Lakukan transaksi dari awal sampai cetak struk.

Tandatangani checklist bahwa produk siap dijual.