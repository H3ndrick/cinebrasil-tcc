<?php
// Autoteste de comprimirImagem() (includes/functions.php): tamanho, rotação da câmera, transparência e GIF intocado.
// Rode: php scripts/testar_imagem.php (precisa de GD e EXIF; não usa o banco)
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../includes/functions.php';

$dir = sys_get_temp_dir() . '/cb_img_' . bin2hex(random_bytes(4));
mkdir($dir);
$confere = function($ok, $oque) { if (!$ok) { echo "FALHOU: $oque\n"; exit(1); } };
$cor = function($img, $x, $y) { $c = imagecolorsforindex($img, imagecolorat($img, $x, $y)); return ($c['red'] > 128 ? 'R' : '') . ($c['green'] > 128 ? 'G' : '') . ($c['blue'] > 128 ? 'B' : ''); };

// foto 800x600 com um quarto de cada cor: R (vermelho), G (verde), B (azul), RG (amarelo)
$foto = imagecreatetruecolor(800, 600);
foreach ([[0, 0, 0xFF0000], [400, 0, 0x00FF00], [0, 300, 0x0000FF], [400, 300, 0xFFFF00]] as [$x, $y, $c]) imagefilledrectangle($foto, $x, $y, $x + 399, $y + 299, $c);
ob_start(); imagejpeg($foto, null, 95); $jpeg = ob_get_clean();

// cantos esperados na tela (cima esquerda/direita, baixo esquerda/direita) para cada Orientation do EXIF
$esperado = [1 => 'R G B RG', 2 => 'G R RG B', 3 => 'RG B G R', 4 => 'B RG R G', 5 => 'R B G RG', 6 => 'B R RG G', 7 => 'RG G B R', 8 => 'G RG R B'];
foreach ($esperado as $orientacao => $cantos) {
    $exif = "Exif\0\0MM\0*" . pack('NnnnNnnN', 8, 1, 0x0112, 3, 1, $orientacao, 0, 0);
    file_put_contents("$dir/o.jpg", "\xFF\xD8\xFF\xE1" . pack('n', strlen($exif) + 2) . $exif . substr($jpeg, 2));
    $ext = comprimirImagem("$dir/o.jpg", getimagesize("$dir/o.jpg"), "$dir/saida", 400);
    $confere($ext === 'jpg', "orientação $orientacao não foi regravada");
    $s = imagecreatefromjpeg("$dir/saida.jpg"); [$l, $a] = [imagesx($s), imagesy($s)];
    $confere([$l, $a] === ($orientacao < 5 ? [400, 300] : [300, 400]), "orientação $orientacao: tamanho {$l}x$a");
    $confere(implode(' ', [$cor($s, 20, 20), $cor($s, $l - 20, 20), $cor($s, 20, $a - 20), $cor($s, $l - 20, $a - 20)]) === $cantos, "orientação $orientacao: cantos trocados");
}

$png = imagecreatetruecolor(1200, 1200); imagealphablending($png, false); imagesavealpha($png, true);
for ($i = 0; $i < 1200; $i++) imageline($png, $i, 0, $i, 1199, imagecolorallocatealpha($png, $i % 256, 80, 80, $i < 600 ? 127 : 0));
imagepng($png, "$dir/t.png");
$confere(comprimirImagem("$dir/t.png", getimagesize("$dir/t.png"), "$dir/alfa", 400) === 'webp', 'PNG não virou WEBP');
$s = imagecreatefromwebp("$dir/alfa.webp");
$confere((imagecolorat($s, 50, 50) >> 24 & 127) > 120 && (imagecolorat($s, 350, 50) >> 24 & 127) < 5, 'transparência perdida');

imagegif($foto, "$dir/g.gif");
$confere(comprimirImagem("$dir/g.gif", getimagesize("$dir/g.gif"), "$dir/gif", 400) === null, 'GIF não pode ser regravado');

array_map('unlink', glob("$dir/*"));
rmdir($dir);
echo "OK\n";
