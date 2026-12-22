<?php
declare(strict_types=1);

// [methods, path, 'Controller@method', options]
$routes = [
    ['GET', '/', 'Home@index'],
    ['GET', '/blog', 'Blog@index'],
    ['GET', '/blog/feed.xml', 'Blog@feed'],
    ['GET', '/blog/kategorie/{slug}', 'Blog@category'],
    ['GET', '/blog/{slug}', 'Blog@show'],

    ['GET|POST', '/test', 'Play@test'],
    ['GET', '/test/vysledek', 'Play@result'],
    ['POST', '/test/sdilet', 'Play@shareTest'],
    ['GET', '/s/{token}', 'Play@show'],
    ['GET', '/s/{token}/obrazek.png', 'Play@image'],
    ['POST', '/s/{token}/smazat', 'Play@delete', ['auth' => 'user']],
    ['POST', '/app/sdilet', 'Play@share', ['auth' => 'user']],

    ['GET', '/ai-radar', 'Radar@index'],
    ['GET', '/ai-radar/{slug}', 'Radar@show'],

    ['GET', '/u/{nick}', 'PublicProfile@show'],
    ['POST', '/u/{nick}/zprava', 'PublicProfile@contact'],
    ['POST', '/u/{nick}/nahlasit', 'PublicProfile@report'],

    ['GET|POST', '/registrace', 'Account@register'],
    ['GET|POST', '/prihlaseni', 'Account@login'],
    ['POST', '/odhlaseni', 'Account@logout'],
    ['GET', '/overeni/{token}', 'Account@verify'],
    ['GET|POST', '/zapomenute-heslo', 'Account@forgot'],
    ['GET|POST', '/nove-heslo/{token}', 'Account@reset'],

    ['GET', '/app', 'Dashboard@index', ['auth' => 'user']],
    ['GET|POST', '/app/profil', 'Profile@edit', ['auth' => 'user']],
    ['GET', '/app/ikigai', 'Ikigai@index', ['auth' => 'user']],
    ['GET|POST', '/app/ikigai/krok/{n}', 'Ikigai@step', ['auth' => 'user']],
    ['GET|POST', '/app/firmy', 'Companies@index', ['auth' => 'user']],
    ['GET|POST', '/app/firmy/{id}', 'Companies@edit', ['auth' => 'user']],
    ['POST', '/app/firmy/{id}/smazat', 'Companies@delete', ['auth' => 'user']],
    ['POST', '/app/firmy/{id}/kontrola', 'Companies@check', ['auth' => 'user']],
    ['POST', '/app/firmy/{id}/prevzit', 'Companies@take', ['auth' => 'user']],
    ['GET|POST', '/app/nabidky', 'Jobs@index', ['auth' => 'user']],
    ['GET|POST', '/app/nabidky/{id}', 'Jobs@edit', ['auth' => 'user']],
    ['POST', '/app/nabidky/{id}/do-trackeru', 'Jobs@toTracker', ['auth' => 'user']],
    ['POST', '/app/nabidky/{id}/smazat', 'Jobs@delete', ['auth' => 'user']],
    ['GET|POST', '/app/tracker', 'Tracker@index', ['auth' => 'user']],
    ['GET|POST', '/app/tracker/{id}', 'Tracker@show', ['auth' => 'user']],
    ['POST', '/app/tracker/{id}/presun', 'Tracker@move', ['auth' => 'user']],
    ['POST', '/app/tracker/{id}/smazat', 'Tracker@delete', ['auth' => 'user']],

    ['GET', '/app/hledani', 'Search@index', ['auth' => 'user']],
    ['POST', '/app/hledani/ulozit', 'Search@save', ['auth' => 'user']],
    ['POST', '/app/hledani/hlidat', 'Search@watch', ['auth' => 'user']],
    ['POST', '/app/hledani/{id}/upozorneni', 'Search@toggle', ['auth' => 'user']],
    ['POST', '/app/hledani/{id}/smazat', 'Search@delete', ['auth' => 'user']],

    ['GET', '/app/upozorneni', 'Notifications@index', ['auth' => 'user']],
    ['POST', '/app/upozorneni/nastaveni', 'Notifications@prefs', ['auth' => 'user']],
    ['POST', '/app/push/prihlasit', 'Notifications@subscribe', ['auth' => 'user']],
    ['POST', '/app/push/odhlasit', 'Notifications@unsubscribe', ['auth' => 'user']],
    ['POST', '/app/push/test', 'Notifications@test', ['auth' => 'user']],

    ['GET', '/app/dotazniky', 'Guide@quizzes', ['auth' => 'user']],
    ['GET|POST', '/app/dotazniky/{code}', 'Guide@quiz', ['auth' => 'user']],
    ['GET', '/app/cesty', 'Guide@paths', ['auth' => 'user']],
    ['GET', '/app/cesty/matice', 'Guide@matrix', ['auth' => 'user']],
    ['POST', '/app/cesty/cil', 'Guide@setGoal', ['auth' => 'user']],
    ['POST', '/app/cesty/napady', 'Guide@ideas', ['auth' => 'user']],
    ['POST', '/app/cesty/napad-cil', 'Guide@ideaGoal', ['auth' => 'user']],
    ['GET|POST', '/app/muj-radar', 'Guide@radar', ['auth' => 'user']],
    ['GET', '/app/cil', 'Guide@goal', ['auth' => 'user']],
    ['POST', '/app/cil/krok', 'Guide@addStep', ['auth' => 'user']],
    ['POST', '/app/cil/krok/{id}/hotovo', 'Guide@toggleStep', ['auth' => 'user']],
    ['POST', '/app/cil/krok/{id}/termin', 'Guide@dueStep', ['auth' => 'user']],
    ['POST', '/app/cil/krok/{id}/smazat', 'Guide@deleteStep', ['auth' => 'user']],
    ['POST', '/app/cil/krok/{id}/tracker', 'Guide@stepTracker', ['auth' => 'user']],
    ['POST', '/app/cil/zrusit', 'Guide@abandon', ['auth' => 'user']],

    ['GET', '/app/simulator', 'Simulator@index', ['auth' => 'user']],
    ['POST', '/app/simulator/cil', 'Simulator@toGoal', ['auth' => 'user']],

    ['GET|POST', '/app/cv', 'Cv@index', ['auth' => 'user']],
    ['GET|POST', '/app/cv/nahled', 'Cv@review', ['auth' => 'user']],

    ['GET|POST', '/app/verejny-profil', 'PublicProfile@edit', ['auth' => 'user']],
    ['POST', '/app/verejny-profil/portfolio', 'PublicProfile@addItem', ['auth' => 'user']],
    ['POST', '/app/verejny-profil/portfolio/{id}/posun', 'PublicProfile@moveItem', ['auth' => 'user']],
    ['POST', '/app/verejny-profil/portfolio/{id}/smazat', 'PublicProfile@deleteItem', ['auth' => 'user']],
    ['POST', '/app/verejny-profil/zpravy/{id}/smazat', 'PublicProfile@deleteMessage', ['auth' => 'user']],
    ['GET', '/app/cv/dokument', 'CvDoc@show', ['auth' => 'user']],

    ['GET', '/podminky', 'Pages@terms'],
    ['GET', '/soukromi', 'Pages@privacy'],
    ['GET', '/sitemap.xml', 'Seo@sitemap'],
    ['GET', '/llms.txt', 'Seo@llms'],
    ['POST', '/navsteva', 'Visit@collect', ['no_csrf' => true]],
    ['GET', '/cron/{key}', 'CronHook@run'],

    ['GET|POST', '/admin/prihlaseni', 'Account@adminLogin'],
    ['GET|POST', '/admin/setup', 'Admin\\Setup@index'],
    ['GET', '/admin', 'Admin\\Overview@index', ['auth' => 'admin']],
    ['GET', '/admin/navstevnost', 'Admin\\Traffic@index', ['auth' => 'admin']],
    ['GET', '/admin/uzivatele', 'Admin\\Users@index', ['auth' => 'admin']],
    ['GET', '/admin/analytika', 'Admin\\Analytics@index', ['auth' => 'admin']],
    ['GET', '/admin/clanky', 'Admin\\Articles@index', ['auth' => 'admin']],
    ['POST', '/admin/clanky/import', 'Admin\\Articles@import', ['auth' => 'admin']],
    ['GET|POST', '/admin/clanky/novy', 'Admin\\Articles@create', ['auth' => 'admin']],
    ['POST', '/admin/obrazek', 'Admin\\Articles@upload', ['auth' => 'admin']],
    ['GET|POST', '/admin/clanky/{id}', 'Admin\\Articles@edit', ['auth' => 'admin']],
    ['POST', '/admin/clanky/{id}/smazat', 'Admin\\Articles@delete', ['auth' => 'admin']],
    ['GET|POST', '/admin/ai', 'Admin\\Ai@index', ['auth' => 'admin']],
    ['GET', '/admin/zdroje', 'Admin\\Feeds@index', ['auth' => 'admin']],
    ['POST', '/admin/zdroje', 'Admin\\Feeds@save', ['auth' => 'admin']],
    ['POST', '/admin/zdroje/test', 'Admin\\Feeds@test', ['auth' => 'admin']],
    ['POST', '/admin/zdroje/ats', 'Admin\\Feeds@atsTest', ['auth' => 'admin']],
    ['POST', '/admin/zdroje/cron', 'Admin\\Feeds@cron', ['auth' => 'admin']],
    ['POST', '/admin/zdroje/vapid', 'Admin\\Feeds@vapid', ['auth' => 'admin']],
    ['GET|POST', '/admin/databaze', 'Admin\\Database@index', ['auth' => 'admin']],
    ['GET', '/admin/profily', 'Admin\\Profiles@index', ['auth' => 'admin']],
    ['POST', '/admin/profily/{id}/skryt', 'Admin\\Profiles@hide', ['auth' => 'admin']],
    ['POST', '/admin/profily/hlaseni/{id}/vyresit', 'Admin\\Profiles@resolve', ['auth' => 'admin']],
];

// Feature route files in lib/routes/*.php are appended in name order.
foreach (glob(__DIR__ . '/routes/*.php') ?: [] as $file) {
    $routes = array_merge($routes, require $file);
}

return $routes;
