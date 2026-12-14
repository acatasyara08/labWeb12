PRAKTIKUM 12 - INTEGRASI API DAN WEB DINAMIS
Project dasar: lab10_php_oop

ISI PAKET
- api/artikel.php                 Endpoint REST API GET, POST, PUT, PATCH, DELETE
- assets/js/artikel-api.js        Fetch untuk GET dan POST
- module/artikel/api-demo.php     Halaman demo Fetch
- README-PRAKTIKUM-12.txt         Petunjuk pemasangan

CARA MEMASANG
1. Ekstrak ZIP ini.
2. Salin folder api, assets, dan module ke:
   C:\xampp\htdocs\lab10_php_oop\
3. Jika Windows bertanya apakah folder/file akan digabung, pilih gabungkan.
   Jangan mengganti file Praktikum 10/11 yang sudah ada.
4. Pastikan config.php mengembalikan array berisi host, username,
   password, dan db_name. Paket ini menggunakan konfigurasi latihan_oop
   dari file config.php yang diberikan.
5. Pastikan database latihan_oop memiliki tabel artikel dengan kolom:
   id (INT, PRIMARY KEY, AUTO_INCREMENT),
   judul (VARCHAR/TEXT),
   isi (TEXT).
6. Jalankan Apache dan MySQL di XAMPP.

PENTING: PENDAFTARAN ROUTE
File index.php project yang dikirim menggunakan whitelist route.
Tambahkan baris berikut di dalam array $routes, sebelum penutup ];:

"artikel/api-demo" => __DIR__ . "/module/artikel/api-demo.php",

Jangan mengganti seluruh index.php. Tambahkan satu baris tersebut saja.

UJI
1. Buka:
   http://localhost/lab10_php_oop/api/artikel.php
   Hasil yang diharapkan: JSON, misalnya {"success":true,"data":[]}.
2. Buka halaman demo:
   http://localhost/lab10_php_oop/index.php?route=artikel/api-demo
3. GET dapat diuji tanpa login.
4. POST, PUT, PATCH, DELETE hanya dapat digunakan jika session login
   project menetapkan $_SESSION['user'] dan token CSRF tersedia dari halaman demo.
5. POST dari form demo mengirim JSON dan tidak me-reload halaman.

CATATAN KOMPATIBILITAS
- Endpoint membaca config.php dan membuka koneksi MySQLi sendiri karena
  file class/Database.php tidak disertakan dalam unggahan file.
- Endpoint mengasumsikan tabel artikel memiliki kolom id, judul, isi.
- Endpoint mengasumsikan penanda login adalah $_SESSION['user'], sesuai
  pola contoh pada modul Praktikum 12.
- URL asset/API memakai nama folder /lab10_php_oop. Jika nama folder
  project berbeda, sesuaikan konstanta API_ARTIKEL_URL dan URL script.
- PUT/PATCH/DELETE merupakan pengayaan modul dan tetap memerlukan autentikasi
  serta token CSRF.
- Jika nama kolom atau tabel berbeda, sesuaikan query pada api/artikel.php.
