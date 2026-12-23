      </main>
      <footer class="admin-footer">
        <span><strong><?= e(APP_NAME) ?></strong> — <?= e(APP_SUBTITLE) ?></span>
        <span><?= e(format_tanggal(date('Y-m-d'), false)) ?></span>
      </footer>
    </div>
  </div>
  <script src="<?= e(asset_url('assets/js/app.js')) ?>"></script>
</body>
</html>
