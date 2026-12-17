<?php
// Tampilan pencarian lowongan, dipakai halaman publik & dashboard user. Variabel: $searchAction (URL form)
use App\Models\Internship;

$f = [
    'public' => true, 'open_only' => get_str('status') !== 'semua',
    'q' => get_str('q'), 'category' => get_str('category'), 'location' => get_str('location'),
    'work_type' => get_str('work_type'), 'duration' => get_str('duration'),
];
if (!isset(Internship::WORK_TYPES[$f['work_type']])) $f['work_type'] = '';
$sort = in_array(get_str('sort'), ['terbaru', 'deadline', 'judul'], true) ? get_str('sort') : 'terbaru';
$total = Internship::count($f);
$pg = paginate($total, get_page(), (int)config('per_page', 9));
$items = Internship::search($f, $pg['per_page'], $pg['offset'], $sort);
$hasFilter = $f['q'] || $f['category'] || $f['location'] || $f['work_type'] || $f['duration'] || get_str('status') === 'semua';
?>
<form class="card filters" method="get" action="<?= e($searchAction) ?>" role="search">
  <div class="field q"><label for="q">Kata kunci</label><input class="input" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Posisi, perusahaan, atau bidang"></div>
  <div class="field"><label for="category">Kategori</label><select class="select" id="category" name="category"><option value="">Semua</option><?= select_options(Internship::CATEGORIES, $f['category']) ?></select></div>
  <div class="field"><label for="location">Lokasi</label><select class="select" id="location" name="location"><option value="">Semua</option><?= select_options(Internship::locations(), $f['location']) ?></select></div>
  <div class="field"><label for="work_type">Sistem kerja</label><select class="select" id="work_type" name="work_type"><option value="">Semua</option><?= select_options(Internship::WORK_TYPES, $f['work_type'], true) ?></select></div>
  <div class="field"><label for="duration">Durasi</label><select class="select" id="duration" name="duration"><option value="">Semua</option><?php foreach (Internship::durations() as $d): ?><option value="<?= $d ?>" <?= (string)$d === $f['duration'] ? 'selected' : '' ?>><?= $d ?> bulan</option><?php endforeach; ?></select></div>
  <div class="field filter-check"><label class="check"><input type="checkbox" name="status" value="semua" <?= get_str('status') === 'semua' ? 'checked' : '' ?>> Tampilkan juga yang sudah ditutup</label></div>
  <button class="btn" type="submit"><?= icon('search') ?> Cari</button>
</form>
<p class="small muted mt" style="margin-top:10px"><?= term('Sistem kerja', 'Onsite = bekerja di kantor. Hybrid = sebagian di kantor, sebagian dari rumah. Remote = sepenuhnya dari mana saja.') ?>: Onsite, Hybrid, atau Remote. Lowongan ditutup otomatis setelah batas pendaftaran.</p>

<div class="row between wrap mt" style="margin-bottom:14px">
  <p><strong><?= number_format($total, 0, ',', '.') ?></strong> lowongan ditemukan<?= $hasFilter ? ' &middot; <a href="' . e($searchAction) . '">Reset filter</a>' : '' ?></p>
  <form method="get" action="<?= e($searchAction) ?>" class="row gap-sm">
    <?php foreach (['q', 'category', 'location', 'work_type', 'duration'] as $k): if ($f[$k] !== ''): ?><input type="hidden" name="<?= $k ?>" value="<?= e($f[$k]) ?>"><?php endif; endforeach; ?>
    <label class="small muted" for="sort">Urutkan</label>
    <?php if (get_str('status') === 'semua'): ?><input type="hidden" name="status" value="semua"><?php endif; ?>
    <select class="select" style="width:auto;min-height:38px" id="sort" name="sort" data-autosubmit>
      <option value="terbaru" <?= $sort === 'terbaru' ? 'selected' : '' ?>>Terbaru</option><option value="deadline" <?= $sort === 'deadline' ? 'selected' : '' ?>>Deadline terdekat</option><option value="judul" <?= $sort === 'judul' ? 'selected' : '' ?>>Judul A–Z</option>
    </select>
  </form>
</div>

<?php if (!$items): ?>
  <div class="card"><?= empty_state('Belum ada lowongan yang cocok', 'Coba ubah kata kunci atau longgarkan filter.', $hasFilter ? '<a class="btn btn-outline" href="' . e($searchAction) . '">Reset filter</a>' : '', 'search') ?></div>
<?php else: ?>
  <div class="grid cols-3"><?php foreach ($items as $i) echo internship_card($i); ?></div>
  <?= pagination($pg) ?>
<?php endif; ?>
