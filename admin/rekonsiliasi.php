<?php
// Menu Audit & Rekonsiliasi telah digabung ke "Arsip Daftar Hadir dan Berita Acara"
$query = !empty($_SERVER['QUERY_STRING']) ? '&' . $_SERVER['QUERY_STRING'] : '';
header('Location: /admin/arsip-dhba.php?status=mismatch' . $query, true, 301);
exit;
