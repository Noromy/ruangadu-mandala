</main>
    <footer class="dash-foot">
      <p>&copy; <?= date('Y') ?> <?= e($app['nama']) ?> &middot; <?= e($app['email']) ?> &middot; <?= e($app['telepon']) ?></p>
    </footer>
  </div>
</div>
<script src="<?= e(url('assets/js/app.js')) ?>?v=<?= versi('assets/js/app.js') ?>" defer></script>
</body>
</html>
