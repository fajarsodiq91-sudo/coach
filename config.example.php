<?php
// Salin file ini jadi config.php, lalu isi sesuai lingkungan kamu.
// config.php TIDAK ikut masuk ke git (lihat .gitignore) karena berisi kredensial.
//
// - Lokal (Laragon): default di bawah ini (root tanpa password, 127.0.0.1) sudah benar.
// - Production / shared hosting (cPanel, Hostinger, dll): WAJIB diubah semua
//   sesuai info di panel hosting (menu "MySQL Databases"), dan DB_HOST biasanya
//   harus "localhost" (bukan 127.0.0.1) agar konek lewat socket lokal, bukan jaringan.
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'gym_tracker');
define('DB_USER', 'root');
define('DB_PASS', '');

// PIN untuk masuk ke aplikasi (dibagikan ke Fajar & Khusnul, bukan akun terpisah).
// GANTI nilai di bawah ini ke PIN pilihan kamu sendiri sebelum dipakai di production.
define('APP_PIN', '123456');
