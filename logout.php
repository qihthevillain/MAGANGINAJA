<?php
require __DIR__ . '/app/bootstrap.php';
use App\Core\Auth;
if (is_post()) {
    verify_csrf();
    Auth::logout();
    session_start();
    flash('success', 'Kamu sudah keluar. Sampai jumpa!');
}
redirect('login.php');
