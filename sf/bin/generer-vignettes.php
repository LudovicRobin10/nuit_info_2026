<?php
/**
 * Génère une vignette WebP légère (640 px de large max) pour chaque image de carte.
 * Les originaux ne sont pas modifiés : la visite charge les vignettes, la fiche garde l'original.
 *
 * Usage (depuis sf/) : php bin/generer-vignettes.php [--force]
 * Sortie : public/img/vignettes/<même chemin que l'original, extension .webp>
 */
$racine = dirname(__DIR__);
$force = in_array('--force', $argv, true);
$largeurMax = 640;
$qualite = 75;

$url = getenv('DATABASE_URL');
if (!$url && is_file($racine.'/.env.local')) {
    preg_match('/^DATABASE_URL="?([^"\r\n]+)"?/m', file_get_contents($racine.'/.env.local'), $m);
    $url = $m[1] ?? null;
}
if (!$url || !preg_match('#mysql://([^:]*):([^@]*)@([^:/]+):(\d+)/([^?]+)#', $url, $m)) {
    fwrite(STDERR, "DATABASE_URL (mysql) introuvable.\n");
    exit(1);
}
$pdo = new PDO("mysql:host=$m[3];port=$m[4];dbname=$m[5];charset=utf8mb4", $m[1], $m[2]);
$images = $pdo->query("SELECT DISTINCT image FROM carte WHERE image LIKE '/img/%'")->fetchAll(PDO::FETCH_COLUMN);

$ok = $ignore = $erreurs = 0;
$avant = $apres = 0;
foreach ($images as $chemin) {
    $source = $racine.'/public'.$chemin;
    $cible = $racine.'/public'.preg_replace('#^/img/#', '/img/vignettes/', preg_replace('/\.[^.\/]+$/', '', $chemin)).'.webp';
    if (!is_file($source)) { $erreurs++; echo "absent : $chemin\n"; continue; }
    if (is_file($cible) && !$force && filemtime($cible) >= filemtime($source)) { $ignore++; continue; }

    $img = @imagecreatefromstring(file_get_contents($source));
    if (!$img) { $erreurs++; echo "illisible : $chemin\n"; continue; }
    $l = imagesx($img); $h = imagesy($img);
    if ($l > $largeurMax) {
        $redim = imagescale($img, $largeurMax, (int) round($h * $largeurMax / $l), IMG_BICUBIC);
        $img = $redim;
    }
    imagepalettetotruecolor($img);
    imagealphablending($img, false);
    imagesavealpha($img, true);
    @mkdir(dirname($cible), 0777, true);
    imagewebp($img, $cible, $qualite);
    $ok++; $avant += filesize($source); $apres += filesize($cible);
}
printf("%d vignettes créées (%d ignorées, %d erreurs) : %.1f Mo -> %.1f Mo\n", $ok, $ignore, $erreurs, $avant / 1048576, $apres / 1048576);
