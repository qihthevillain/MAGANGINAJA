<?php
require __DIR__ . '/_boot.php';
$me = $admin; $notifBase = 'admin/';
if (!is_post()) { page_begin(['layout' => 'admin', 'active' => '', 'title' => 'Notifikasi']); }
include __DIR__ . '/../includes/partials/notifications_view.php';
page_end();
