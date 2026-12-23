<?php
// Regenerates the default share images assets/img/share-{cs,en}.png: php tools/share-image.php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
require ROOT . '/lib/Play/OgImage.php';

$texts = [
    'cs' => ['Kariérní navigátor · zdarma', 'Najdi práci, která dává smysl a má budoucnost.', 'Ikigai · AI radar profesí · relokace do 22 zemí'],
    'en' => ['Career navigator · free', 'Find work that makes sense and has a future.', 'Ikigai · AI job radar · relocation to 22 countries'],
];
foreach ($texts as $lang => [$eyebrow, $title, $footer]) {
    file_put_contents(ROOT . "/assets/img/share-$lang.png", App\Play\OgImage::render($eyebrow, $title, $footer, [], -1));
    echo "assets/img/share-$lang.png\n";
}
