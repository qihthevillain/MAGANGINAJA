<?php
// Installer berbasis web: tidak perlu terminal. Buka http://localhost/<nama-folder>/install.php
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/database/demo_seed.php';

$locked = is_file(STORAGE_DIR . '/installed.lock');
$errors = [];
$checks = [
    'PHP 8.0 atau lebih baru' => version_compare(PHP_VERSION, '8.0.0', '>='),
    'Ekstensi PDO MySQL aktif' => extension_loaded('pdo_mysql') || getenv('MAGANGIN_TEST') === '1',
    'Ekstensi fileinfo aktif (cek PDF)' => extension_loaded('fileinfo'),
    'Folder storage bisa ditulis' => is_writable(STORAGE_DIR) && is_writable(STORAGE_DIR . '/documents'),
    'Folder config bisa ditulis' => is_writable(ROOT_DIR . '/config'),
    'Folder unggahan gambar bisa ditulis' => is_writable(ROOT_DIR . '/assets/uploads/logos'),
];
$ready = !in_array(false, $checks, true);

if (!$locked && is_post() && $ready) {
    verify_csrf();
    $d = [
        'db_host' => post_str('db_host', '127.0.0.1'), 'db_port' => post_str('db_port', '3306'), 'db_user' => post_str('db_user', 'root'),
        'db_pass' => (string)($_POST['db_pass'] ?? ''), 'db_name' => post_str('db_name', 'magangin_aja'),
        'admin_name' => post_str('admin_name'), 'admin_email' => post_str('admin_email'),
        'admin_password' => (string)($_POST['admin_password'] ?? ''), 'admin_password2' => (string)($_POST['admin_password2'] ?? ''),
    ];
    $v = new App\Core\Validator($d);
    $v->required('db_host', 'Host')->required('db_user', 'User database')->required('db_name', 'Nama database')
      ->custom('db_name', (bool)preg_match('/^[A-Za-z0-9_]{1,60}$/', $d['db_name']), 'Nama database hanya boleh huruf, angka, dan underscore.')
      ->required('admin_name', 'Nama admin')->required('admin_email', 'Email admin')->email('admin_email')
      ->required('admin_password', 'Password admin')->password('admin_password')
      ->custom('admin_password2', $d['admin_password'] === $d['admin_password2'], 'Konfirmasi password tidak sama.');
    $errors = $v->errors;

    if (!$errors) {
        try {
            $driver = (getenv('MAGANGIN_TEST') === '1' && getenv('MAGANGIN_SQLITE')) ? 'sqlite' : 'mysql';
            if ($driver === 'sqlite') {
                $pdo = new PDO('sqlite:' . getenv('MAGANGIN_SQLITE'));
                $pdo->exec('PRAGMA foreign_keys = ON');
            } else {
                $pdo = new PDO("mysql:host={$d['db_host']};port={$d['db_port']};charset=utf8mb4", $d['db_user'], $d['db_pass']);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $d['db_name'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                $pdo->exec('USE `' . $d['db_name'] . '`');
                $pdo->exec("SET time_zone = '+07:00'");
            }
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $exists = $driver === 'sqlite'
                ? $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'")->fetch()
                : $pdo->query("SHOW TABLES LIKE 'users'")->fetch();
            if ($exists) {
                $errors['db_name'] = 'Database "' . $d['db_name'] . '" sudah berisi tabel MAGANGIN AJA. Pakai nama database lain, atau hapus database lama lewat phpMyAdmin.';
            } else {
                App\Core\Database::runSqlFile($pdo, ROOT_DIR . '/database/schema.sql', $driver);
                $now = date('Y-m-d H:i:s');
                $pdo->prepare("INSERT INTO users (name,email,password_hash,role,is_active,created_at,updated_at) VALUES (?,?,?,?,1,?,?)")
                    ->execute([$d['admin_name'], strtolower($d['admin_email']), password_hash($d['admin_password'], PASSWORD_DEFAULT), 'admin', $now, $now]);
                $demo = !empty($_POST['demo_data']);
                if ($demo) seed_demo($pdo);
                $set = $pdo->prepare('INSERT INTO settings (skey, svalue) VALUES (?, ?)');
                $set->execute(['demo_data', $demo ? '1' : '0']);
                $set->execute(['contact_email', config('contact_email')]);
                $set->execute(['registration_open', '1']);

                $cfg = ['db' => ['driver' => $driver, 'host' => $d['db_host'], 'port' => (int)$d['db_port'], 'name' => $d['db_name'], 'user' => $d['db_user'], 'pass' => $d['db_pass']]];
                if ($driver === 'sqlite') $cfg['db']['sqlite_path'] = getenv('MAGANGIN_SQLITE');
                file_put_contents(ROOT_DIR . '/config/config.local.php', "<?php\n// Dibuat otomatis oleh installer.\nreturn " . var_export($cfg, true) . ";\n");
                file_put_contents(STORAGE_DIR . '/installed.lock', date('c'));
                flash('success', 'Instalasi berhasil! Silakan masuk dengan akun admin yang barusan kamu buat.');
                redirect('login.php');
            }
        } catch (PDOException $e) {
            error_log('Installer: ' . $e->getMessage());
            $msg = $e->getMessage();
            $errors['db_host'] = (stripos($msg, 'Access denied') !== false) ? 'User/password MySQL salah. Di XAMPP bawaan: user "root" dan password dikosongkan.'
                : ((stripos($msg, 'refused') !== false || stripos($msg, 'No such file') !== false || stripos($msg, 'getaddrinfo') !== false) ? 'MySQL belum menyala. Buka XAMPP Control Panel lalu klik Start di baris MySQL.' : 'Gagal menghubungi database: ' . $msg);
        }
    }
    if ($errors) { $GLOBALS['__errors'] = $errors; $GLOBALS['__old'] = $d; unset($GLOBALS['__old']['db_pass'], $GLOBALS['__old']['admin_password'], $GLOBALS['__old']['admin_password2']); }
}

require __DIR__ . '/includes/layout.php';
page_begin(['layout' => 'auth', 'title' => 'Pemasangan']);
?>
<div class="auth-main" style="min-height:100vh;background:var(--bg)">
  <div class="auth-box" style="max-width:560px">
    <img src="<?= e(asset('img/logo.png')) ?>" alt="MAGANGIN AJA" style="height:38px;margin-bottom:18px">
    <?php if ($locked): ?>
      <div class="card"><h1>Sudah terpasang</h1><p class="muted mt">MAGANGIN AJA sudah terpasang. Untuk memasang ulang, hapus file <code>storage/installed.lock</code> dan <code>config/config.local.php</code>.</p><a class="btn mt" href="<?= e(url('')) ?>">Ke beranda</a></div>
    <?php else: ?>
    <div class="card">
      <h1>Pasang MAGANGIN AJA</h1>
      <p class="muted mt">Cukup isi form ini sekali. Tidak perlu terminal.</p>
      <ul class="mt stack small">
        <?php foreach ($checks as $label => $ok): ?><li class="row gap-sm"><?= icon($ok ? 'check-circle-2' : 'alert-circle') ?><span style="color:<?= $ok ? 'var(--green)' : 'var(--red)' ?>"><?= e($label) ?></span></li><?php endforeach; ?>
      </ul>
      <?php if (!$ready): ?><div class="alert alert-error mt"><?= icon('alert-circle') ?><span>Perbaiki dulu poin yang merah di atas, lalu muat ulang halaman ini.</span></div><?php else: ?>
      <form method="post" class="mt-lg stack" data-once novalidate>
        <?= csrf_field() ?>
        <h3>1. Database MySQL</h3>
        <p class="muted small">Kalau pakai XAMPP bawaan, biarkan isian ini apa adanya (password kosong). Database akan dibuat otomatis.</p>
        <div class="form-grid">
          <div class="field"><label for="db_host">Host</label><input class="input" id="db_host" name="db_host" value="<?= e(old('db_host', '127.0.0.1')) ?>"><?= field_error('db_host') ?></div>
          <div class="field"><label for="db_port">Port</label><input class="input" id="db_port" name="db_port" value="<?= e(old('db_port', '3306')) ?>"></div>
          <div class="field"><label for="db_user">User</label><input class="input" id="db_user" name="db_user" value="<?= e(old('db_user', 'root')) ?>"><?= field_error('db_user') ?></div>
          <div class="field"><label for="db_pass">Password</label><input class="input" id="db_pass" name="db_pass" type="password" autocomplete="off"></div>
          <div class="field full"><label for="db_name">Nama database</label><input class="input" id="db_name" name="db_name" value="<?= e(old('db_name', 'magangin_aja')) ?>"><?= field_error('db_name') ?></div>
        </div>
        <h3>2. Akun Admin</h3>
        <p class="muted small">Ini satu-satunya cara membuat admin pertama. Pendaftaran publik hanya membuat akun mahasiswa.</p>
        <div class="form-grid">
          <div class="field full"><label for="admin_name">Nama admin</label><input class="input" id="admin_name" name="admin_name" value="<?= e(old('admin_name')) ?>"><?= field_error('admin_name') ?></div>
          <div class="field full"><label for="admin_email">Email admin</label><input class="input" id="admin_email" name="admin_email" type="email" value="<?= e(old('admin_email')) ?>"><?= field_error('admin_email') ?></div>
          <div class="field"><label for="admin_password">Password</label><input class="input" id="admin_password" name="admin_password" type="password" autocomplete="new-password"><span class="hint">Min. 8 karakter, huruf + angka.</span><?= field_error('admin_password') ?></div>
          <div class="field"><label for="admin_password2">Ulangi password</label><input class="input" id="admin_password2" name="admin_password2" type="password" autocomplete="new-password"><?= field_error('admin_password2') ?></div>
        </div>
        <h3>3. Data contoh</h3>
        <label class="check"><input type="checkbox" name="demo_data" value="1" checked> Isi dengan lowongan &amp; perusahaan contoh (berlabel “Demo”)</label>
        <button class="btn btn-lg btn-block" type="submit">Pasang sekarang</button>
      </form>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php page_end();
