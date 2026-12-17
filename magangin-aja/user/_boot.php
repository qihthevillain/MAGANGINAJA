<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
$user = App\Core\Auth::requireUser();   // hanya pengguna yang sudah login (peran user)
