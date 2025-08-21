<?php
// Uključujemo init.php koristeći ispravnu relativnu putanju.
// require_once osigurava da se datoteka učita samo jednom, čak i ako je druge skripte pozovu.
require_once __DIR__ . '/../includes/init.php';

// Provjera koristi ispravne session ključeve ('is_logged_in' i 'user_role')
if (empty($_SESSION['is_logged_in']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
  // Preusmjerava na ISPRAVNU, glavnu login stranicu s apsolutnom putanjom
  header('Location: /project/public/login.php?err=auth');
  exit;
}