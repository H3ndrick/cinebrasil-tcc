<?php
    // Baixar o app: instala o Cine Brasil na tela inicial (PWA) no Android, iPhone e computador
    include "includes/functions.php";
    include "includes/head.php";
    include "includes/header.php";

    $endereco = preg_replace('#^https?://#', '', rtrim(config('APP_URL', 'localhost/cinebrasil-tcc'), '/')) . '/app.php';
    $scripts = ['assets/js/install.js'];
?>
    <main class="container doc-page">
        <div class="install-hero text-center">
            <img src="assets/img/icon-192.png" alt="" class="install-icon" width="96" height="96">
            <h1>Instalar o Cine Brasil</h1>
            <p class="text-white-50">Android, iPhone e computador.</p>

            <!-- install.js mostra o bloco certo para o aparelho -->
            <div data-install="prompt" hidden>
                <button class="btn btn-primary btn-lg" id="install-btn" type="button"><i class="bi bi-download me-2"></i>Instalar o app</button>
            </div>
            <div class="alert alert-success mx-auto" data-install="done" hidden role="status">O app já está instalado neste aparelho. Procure o ícone do Cine Brasil na tela inicial.</div>
        </div>

        <div class="install-steps so-navegador">
            <section class="card-soft" data-install-os="android">
                <h2>Android</h2>
                <ol>
                    <li>Abra <strong><?= e($endereco) ?></strong> no <strong>Chrome</strong>.</li>
                    <li>Toque em <strong>Instalar o app</strong> acima. Se o botão não aparecer, toque no menu <strong>⋮</strong> e escolha <strong>Instalar app</strong> ou <strong>Adicionar à tela inicial</strong>.</li>
                    <li>Confirme. O ícone aparece na tela inicial.</li>
                </ol>
            </section>
            <section class="card-soft" data-install-os="ios">
                <h2>iPhone e iPad</h2>
                <ol>
                    <li>Abra <strong><?= e($endereco) ?></strong> no <strong>Safari</strong>.</li>
                    <li>Toque em <strong>Compartilhar</strong> (o quadrado com a seta para cima).</li>
                    <li>Toque em <strong>Adicionar à Tela de Início</strong> e depois em <strong>Adicionar</strong>.</li>
                </ol>
            </section>
            <section class="card-soft" data-install-os="desktop">
                <h2>Computador</h2>
                <ol>
                    <li>No <strong>Chrome</strong> ou no <strong>Edge</strong>, clique em <strong>Instalar o app</strong> acima ou no ícone de instalar na barra de endereço.</li>
                    <li>O Cine Brasil abre na própria janela, como um programa.</li>
                </ol>
            </section>
        </div>
    </main>
<?php include "includes/fim.php"; ?>
