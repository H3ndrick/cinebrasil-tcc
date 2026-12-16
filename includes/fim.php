<?php include __DIR__ . '/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="assets/js/confirmar.js?v=<?= @filemtime(__DIR__ . '/../assets/js/confirmar.js') ?>"></script>
    <script src="assets/js/cards.js?v=<?= @filemtime(__DIR__ . '/../assets/js/cards.js') ?>"></script>
    <script src="assets/js/push.js?v=<?= @filemtime(__DIR__ . '/../assets/js/push.js') ?>"></script>
<?php foreach ($scripts ?? [] as $script): ?>
    <script src="<?= e($script) ?>?v=<?= @filemtime(__DIR__ . '/../' . $script) ?>"></script>
<?php endforeach; ?>
</body>
</html>
