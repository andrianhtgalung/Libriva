  <footer class="public-footer">
    <div class="container public-footer-inner">
      <div>
        <strong><?= e(APP_NAME) ?></strong> — <?= e(APP_SUBTITLE) ?>
      </div>
      <div>
        <?php if (is_admin()): ?>
          Masuk sebagai <strong>Admin / Petugas</strong>. <a href="<?= e(url('admin/index.php')) ?>">Buka Panel Admin</a>
        <?php elseif (is_pengguna()): ?>
          Masuk sebagai <strong>Pengguna / Anggota</strong>. <a href="<?= e(url('user/index.php')) ?>">Buka Panel Saya</a>
        <?php else: ?>
          <a href="<?= e(url('login.php?role=pengguna')) ?>">Login Pengguna</a> &nbsp;•&nbsp;
          <a href="<?= e(url('login.php?role=admin')) ?>">Login Admin / Petugas</a>
        <?php endif; ?>
      </div>
    </div>
  </footer>
  <script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
