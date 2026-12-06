<?php
// LOGOUT: mengakhiri sesi admin dan mengarahkan pengguna kembali ke halaman login.

// Memulai session agar data sesi admin dapat diakses.
session_start();

// Menghapus seluruh data yang tersimpan dalam session saat ini.
session_unset();

// Menghancurkan session sehingga sesi login admin berakhir.
session_destroy();

// Mengarahkan pengguna kembali ke halaman login setelah logout.
header('Location: login.php');

// Menghentikan eksekusi kode setelah proses pengalihan halaman.
exit;
?>