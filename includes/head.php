<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#13141b">
    <title>Cine Brasil</title>
    <link rel="icon" href="assets/img/icon-192.png" type="image/png">
    <link rel="apple-touch-icon" href="assets/img/apple-touch-icon.png">
    <!-- use-credentials: sem o cookie anti-robô do InfinityFree o manifest volta como página HTML -->
    <link rel="manifest" href="manifest.webmanifest" crossorigin="use-credentials">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <script src="assets/js/util.js"></script>
    <script src="assets/js/transicao.js?v=<?= @filemtime(__DIR__ . '/../assets/js/transicao.js') ?>" defer></script>
    <script src="assets/js/menu.js?v=<?= @filemtime(__DIR__ . '/../assets/js/menu.js') ?>" defer></script>
    <script src="assets/js/mencoes.js?v=<?= @filemtime(__DIR__ . '/../assets/js/mencoes.js') ?>" defer></script>
</head>
<body>
