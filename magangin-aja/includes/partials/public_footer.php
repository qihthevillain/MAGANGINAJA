<?php $contact = \App\Models\Setting::get('contact_email', config('contact_email')); ?>
<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div>
        <img src="<?= e(asset('img/logo.png')) ?>" alt="MAGANGIN AJA" style="height:32px;filter:brightness(0) invert(1)">
        <p style="margin-top:12px;max-width:340px">Platform yang mempertemukan mahasiswa dan fresh graduate dengan kesempatan magang, dari mencari sampai memantau hasil lamaran.</p>
      </div>
      <div><h4>Jelajahi</h4><ul class="stack"><li><a href="<?= e(url('internships.php')) ?>">Cari Magang</a></li><li><a href="<?= e(url('register.php')) ?>">Daftar Akun</a></li><li><a href="<?= e(url('login.php')) ?>">Masuk</a></li></ul></div>
      <div><h4>Bantuan</h4><ul class="stack"><li><a href="<?= e(url('panduan.php')) ?>">Panduan penggunaan</a></li><li><a href="<?= e(url('faq.php')) ?>">Pertanyaan umum (FAQ)</a></li><li><a href="<?= e(url('forgot-password.php')) ?>">Lupa password</a></li></ul></div>
      <div><h4>Legal &amp; kontak</h4><ul class="stack"><li><a href="<?= e(url('privacy.php')) ?>">Kebijakan Privasi</a></li><li><a href="<?= e(url('terms.php')) ?>">Syarat &amp; Ketentuan</a></li><li><?= icon('mail') ?> <a href="mailto:<?= e($contact) ?>"><?= e($contact) ?></a></li></ul></div>
    </div>
    <p class="footer-bottom">&copy; <?= date('Y') ?> MAGANGIN AJA. <?php if (\App\Models\Setting::get('demo_data') === '1'): ?>Data lowongan di situs ini adalah data contoh (demo).<?php endif; ?></p>
  </div>
</footer>
