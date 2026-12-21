# KemahIn

KemahIn adalah aplikasi web untuk menyewakan perlengkapan berkemah. Pengunjung bisa mencari barang dan melihat stok tanpa masuk ke akun. Setelah mendaftar, penyewa bisa memesan beberapa jenis barang untuk periode yang sama dan mengunggah bukti pembayaran. Staf gudang menangani barang dan status penyewaan, sedangkan kasir memeriksa pembayaran.

## Katalog perlengkapan

Data contoh berisi **44 pilihan sewa dalam 7 kategori**. Jumlah di tabel menghitung jenis barang dan paket. Setiap pilihan memiliki stok dan tarif harian sendiri.

| Kategori | Jumlah | Contoh |
| --- | ---: | --- |
| Tenda | 8 | Tenda dome, tenda regu 10 orang, tarp |
| Tidur | 7 | Kantong tidur, matras angin, hammock |
| Masak | 6 | Kompor portabel, ketel, panggangan lipat |
| Carrier & Tas | 5 | Carrier 80 liter, daypack, dry bag |
| Penerangan & Navigasi | 6 | Lampu kepala, kompas, GPS genggam |
| Paket Camping | 6 | Paket Solo, Berdua, Keluarga, Piknik, Dapur Lapangan, dan Tektok |
| Furnitur Camping | 6 | Kursi lipat, meja piknik, rak susun |

**Stok paket dihitung terpisah.** Menyewa satu Paket Camping Berdua mengurangi ketersediaan paket selama periode sewa. Stok tenda, matras, kantong tidur, dan lentera yang disewakan satuan tetap sama.

Harga dan stok awal merupakan data contoh. Jika foto barang belum tersedia, [Item.php](app/Models/Item.php) memilih gambar kategori atau gambar pengganti dari [public/images](public/images).

Penyewa dapat memberi rating 1–5 dan komentar setelah status penyewaan menjadi **Dikembalikan**. Setiap barang hanya dapat diulas satu kali untuk setiap penyewaan. Ringkasan rating tampil di kartu katalog dan halaman detail barang.

## Halaman dan hak akses

| Pengguna | Halaman | Kegunaan |
| --- | --- | --- |
| Semua pengunjung | `/`, `/katalog`, `/katalog/{item}` | Melihat beranda, mencari barang, menyaring berdasarkan kategori, dan membuka detail barang. |
| Superadmin | `/users`, `/categories`, `/rentals`, `/payments` | Mengelola akun, peran, dan kategori serta mengakses transaksi. |
| Staf gudang | `/items`, `/rentals` | Mengatur stok, foto, dan tarif harian serta memperbarui status penyewaan. |
| Kasir | `/rentals`, `/payments` | Membaca data penyewaan dan memverifikasi atau menolak pembayaran. |
| Penyewa | `/rentals`, `/payments` | Mengelola pesanan dan bukti pembayaran milik sendiri. |

[RegisteredUserController.php](app/Http/Controllers/Auth/RegisteredUserController.php) memberikan peran `penyewa` saat pendaftaran. Setelah masuk, pengguna dapat membuka `/profile` untuk mengubah profil. Rute `/dashboard` mengarahkan pengguna ke dasbor sesuai perannya.

## Cara kerja penyewaan

1. **Pilih barang dan tanggal.** Katalog menunjukkan stok yang tersedia saat ini. Saat pesanan disimpan, aplikasi memeriksa kembali stok sepanjang periode sewa. Aplikasi menghitung jumlah terbanyak yang dipesan secara bersamaan agar pesanan pada tanggal berbeda tidak mengurangi stok dua kali.
2. **Hitung biaya.** Server menghitung subtotal setiap barang dari jumlah unit × tarif harian × jumlah hari. Tanggal awal dan akhir ikut dihitung. Dua tenda seharga Rp50.000 per unit per hari dari 10 sampai 12 Juni dikenai biaya 2 × Rp50.000 × 3 = **Rp300.000**. Perubahan tarif katalog tidak mengubah tarif barang yang sudah tercatat dalam pesanan.
3. **Kirim bukti pembayaran.** Setelah pembayaran tercatat, penyewa tidak bisa lagi mengubah atau menghapus pesanan. Jika kasir menolak bukti, kasir harus memberikan alasan dan penyewa perlu mengunggah bukti baru. Bukti yang sudah diverifikasi terkunci.
4. **Catat pengembalian.** Setelah status penyewaan menjadi sedang disewa, staf gudang mencatat waktu dan kondisi barang melalui tindakan **Catat pengembalian**. Denda keterlambatan dihitung otomatis dari total tarif harian barang dikalikan jumlah hari setelah tanggal kembali. Staf dapat menambahkan biaya kerusakan dan foto kondisi. Status baru menjadi dikembalikan setelah catatan berhasil disimpan; penyewa dapat melihat rincian pengembalian di detail penyewaan.

## Panduan file proyek

Untuk menelusuri sebuah fitur, mulai dari [routes/web.php](routes/web.php). File ini menghubungkan alamat halaman dengan controller. [CheckRole.php](app/Http/Middleware/CheckRole.php) memeriksa peran sebelum permintaan diteruskan. Aturan isian formulir berada di [app/Http/Requests](app/Http/Requests), sedangkan tampilan halaman berada di [resources/views](resources/views).

| Fitur | File utama | Tanggung jawab |
| --- | --- | --- |
| Akun | [routes/auth.php](routes/auth.php) dan [ProfileController.php](app/Http/Controllers/ProfileController.php) | Mengatur rute autentikasi serta menangani perubahan dan penghapusan profil. |
| Dasbor | [DashboardController.php](app/Http/Controllers/DashboardController.php) dan [dashboard.blade.php](resources/views/dashboard.blade.php) | Menyiapkan dan menampilkan halaman ringkasan pengguna. |
| Katalog | [CatalogController.php](app/Http/Controllers/CatalogController.php) dan [catalog](resources/views/catalog) | Memproses pencarian dan filter serta menampilkan daftar dan detail barang. |
| Administrasi | [UserController.php](app/Http/Controllers/UserController.php) dan [CategoryController.php](app/Http/Controllers/CategoryController.php) | Mengelola pengguna dan kategori. Kategori yang masih memiliki barang tidak bisa dihapus. |
| Inventaris | [ItemController.php](app/Http/Controllers/ItemController.php) dan [SaveItemRequest.php](app/Http/Requests/SaveItemRequest.php) | Memeriksa data barang, menyimpan foto, dan membatasi pengurangan stok sesuai reservasi. |
| Penyewaan | [RentalController.php](app/Http/Controllers/RentalController.php) dan [SaveRentalRequest.php](app/Http/Requests/SaveRentalRequest.php) | Memeriksa tanggal dan barang, menghitung biaya, serta mengatur perubahan status. |
| Pengembalian | [ReturnRecordController.php](app/Http/Controllers/ReturnRecordController.php), [SaveReturnRecordRequest.php](app/Http/Requests/SaveReturnRecordRequest.php), dan [ReturnRecord.php](app/Models/ReturnRecord.php) | Mencatat kondisi barang dan foto, menghitung hari keterlambatan serta denda, dan menutup status penyewaan. |
| Pembayaran | [PaymentController.php](app/Http/Controllers/PaymentController.php) dan [SavePaymentRequest.php](app/Http/Requests/SavePaymentRequest.php) | Memeriksa unggahan, menyimpan bukti, dan mencatat hasil verifikasi. |

### Tampilan Blade

- [AppLayout.php](app/View/Components/AppLayout.php) menghubungkan komponen `<x-app-layout>` dengan [layouts/app.blade.php](resources/views/layouts/app.blade.php). Buka template ini untuk mengubah kerangka halaman aplikasi.
- [GuestLayout.php](app/View/Components/GuestLayout.php) menghubungkan `<x-guest-layout>` dengan [layouts/guest.blade.php](resources/views/layouts/guest.blade.php). Tampilan khusus autentikasi ada di [auth](resources/views/auth).
- Folder [manage](resources/views/manage), [rentals](resources/views/rentals), dan [payments](resources/views/payments) masing-masing memiliki `index.blade.php` untuk daftar data dan `form.blade.php` untuk formulir.

### Data dan relasi

[Rental.php](app/Models/Rental.php) menghubungkan satu [pengguna](app/Models/User.php) dengan satu atau lebih [barang](app/Models/Item.php). Setiap barang memiliki [kategori](app/Models/Category.php). Tabel penghubung menyimpan jumlah unit, tarif harian, dan subtotal per barang. Satu penyewaan dapat memiliki satu [pembayaran](app/Models/Payment.php) dan satu [catatan pengembalian](app/Models/ReturnRecord.php).

Lihat [database/migrations](database/migrations) untuk struktur tabel dan [DatabaseSeeder.php](database/seeders/DatabaseSeeder.php) untuk urutan pengisian peran, akun, kategori, barang, dan contoh penyewaan.

## Menjalankan proyek secara lokal

Siapkan PHP 8.4.1 atau lebih baru, Composer, MySQL, Node.js, dan npm. Proyek menggunakan Laravel 13 dan Spatie Laravel Permission 8 untuk pengelolaan peran. Tampilan menggunakan Blade, Tailwind CSS 4, dan Alpine.js 3 dengan Vite 8. Daftar dependensi tersedia di [composer.json](composer.json) dan [package.json](package.json).

Untuk instalasi baru, jalankan dari direktori utama proyek. Lewati langkah penyalinan jika file `.env` sudah ada.

```bash
cp .env.example .env
```

Buat basis data MySQL kosong bernama `db_kemahin` atau sesuaikan `DB_DATABASE` di `.env`. Atur juga `DB_HOST`, `DB_PORT`, `DB_USERNAME`, dan `DB_PASSWORD` sesuai konfigurasi lokal. Pastikan koneksi mengarah ke basis data pengembangan sebelum menjalankan migrasi.

```bash
composer run setup
php artisan db:seed --no-interaction
php artisan storage:link --no-interaction
composer run dev
```

Skrip `setup` memasang dependensi, membuat kunci aplikasi, menjalankan migrasi, dan membangun aset. Perintah `storage:link` membuat tautan agar foto publik bisa ditampilkan. Buka alamat yang muncul di terminal. Untuk mencoba setiap peran, lihat akun contoh di [UserSeeder.php](database/seeders/UserSeeder.php). Gunakan akun tersebut hanya di lingkungan lokal.

### Memperbarui katalog lama

Lewati langkah ini jika sudah menjalankan seluruh seeder pada instalasi baru. Untuk instalasi lama yang sudah memiliki lima kategori dari [CategorySeeder.php](database/seeders/CategorySeeder.php) dan 20 barang dari [ItemSeeder.php](database/seeders/ItemSeeder.php), cukup jalankan perintah berikut.

```bash
php artisan db:seed --class=AdditionalItemSeeder --no-interaction
```

[AdditionalItemSeeder.php](database/seeders/AdditionalItemSeeder.php) menambahkan dua kategori dan 24 pilihan sewa. Seeder memeriksa kategori berdasarkan slug dan barang berdasarkan nama. Jika nama barang sudah ada, harga, stok, dan foto yang tersimpan tetap dipertahankan.

## Pengujian

Jalankan pengujian sesuai fitur yang diubah dari terminal kedua nya.

```bash
vendor/bin/phpunit tests/Feature/CatalogTest.php
vendor/bin/phpunit tests/Feature/InventoryManagementTest.php
vendor/bin/phpunit tests/Feature/RentalPaymentManagementTest.php
vendor/bin/phpunit tests/Feature/ReturnManagementTest.php
```

[CatalogTest.php](tests/Feature/CatalogTest.php) memeriksa pencarian, foto, dan stok katalog. [InventoryManagementTest.php](tests/Feature/InventoryManagementTest.php) mencakup hak akses dan pengelolaan inventaris. [RentalPaymentManagementTest.php](tests/Feature/RentalPaymentManagementTest.php) memeriksa perhitungan biaya, benturan reservasi, kepemilikan transaksi, dan verifikasi pembayaran.
[ReturnManagementTest.php](tests/Feature/ReturnManagementTest.php) memeriksa pencatatan pengembalian, denda otomatis, unggahan foto kondisi, hak akses, dan perlindungan perubahan status.
