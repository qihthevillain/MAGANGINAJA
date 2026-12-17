<?php
require __DIR__ . '/_boot.php';
$me = $user; $notifBase = 'user/';
if (!is_post()) { page_begin(['layout' => 'user', 'active' => '', 'title' => 'Notifikasi']); }
include __DIR__ . '/../includes/partials/notifications_view.php';
page_end();
