<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
$admin = App\Core\Auth::requireAdmin();   // hanya admin
