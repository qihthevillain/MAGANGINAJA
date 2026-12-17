<?php
require __DIR__ . '/_boot.php';
page_begin(['layout' => 'user', 'active' => 'search', 'title' => 'Cari Magang', 'intro' => 'Gunakan kata kunci dan filter untuk menemukan lowongan. Klik lowongan untuk melihat detail dan melamar.']);
$searchAction = url('user/search.php');
include __DIR__ . '/../includes/partials/search_view.php';
page_end();
