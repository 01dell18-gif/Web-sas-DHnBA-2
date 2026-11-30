<?php
// Menu Arsip Daftar Hadir telah digabung ke "Arsip Daftar Hadir dan Berita Acara"
$query = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
header('Location: /admin/arsip-dhba.php' . $query, true, 301);
exit;
