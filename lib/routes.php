<?php
declare(strict_types=1);

// [methods, path, 'Controller@method', options]
return [
    ['GET', '/', 'Home@index'],
    ['GET', '/blog', 'Blog@index'],
    ['GET', '/blog/feed.xml', 'Blog@feed'],
    ['GET', '/blog/kategorie/{slug}', 'Blog@category'],
    ['GET', '/blog/{slug}', 'Blog@show'],

    ['GET', '/ai-radar', 'Radar@index'],
    ['GET', '/ai-radar/{slug}', 'Radar@show'],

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
    ['GET|POST', '/app/nabidky', 'Jobs@index', ['auth' => 'user']],
    ['GET|POST', '/app/nabidky/{id}', 'Jobs@edit', ['auth' => 'user']],
    ['POST', '/app/nabidky/{id}/do-trackeru', 'Jobs@toTracker', ['auth' => 'user']],
    ['POST', '/app/nabidky/{id}/smazat', 'Jobs@delete', ['auth' => 'user']],
    ['GET|POST', '/app/tracker', 'Tracker@index', ['auth' => 'user']],
    ['GET|POST', '/app/tracker/{id}', 'Tracker@show', ['auth' => 'user']],
    ['POST', '/app/tracker/{id}/presun', 'Tracker@move', ['auth' => 'user']],
    ['POST', '/app/tracker/{id}/smazat', 'Tracker@delete', ['auth' => 'user']],

    ['GET|POST', '/app/cv', 'Cv@index', ['auth' => 'user']],
    ['GET|POST', '/app/cv/nahled', 'Cv@review', ['auth' => 'user']],

    ['GET', '/podminky', 'Pages@terms'],
    ['GET', '/soukromi', 'Pages@privacy'],
    ['GET', '/sitemap.xml', 'Seo@sitemap'],
    ['GET', '/llms.txt', 'Seo@llms'],
    ['POST', '/navsteva', 'Visit@collect', ['no_csrf' => true]],

    ['GET|POST', '/admin/prihlaseni', 'Account@adminLogin'],
    ['GET|POST', '/admin/setup', 'Admin\\Setup@index'],
    ['GET', '/admin', 'Admin\\Overview@index', ['auth' => 'admin']],
    ['GET', '/admin/navstevnost', 'Admin\\Traffic@index', ['auth' => 'admin']],
    ['GET', '/admin/uzivatele', 'Admin\\Users@index', ['auth' => 'admin']],
    ['GET', '/admin/analytika', 'Admin\\Analytics@index', ['auth' => 'admin']],
    ['GET', '/admin/clanky', 'Admin\\Articles@index', ['auth' => 'admin']],
    ['GET|POST', '/admin/clanky/novy', 'Admin\\Articles@create', ['auth' => 'admin']],
    ['POST', '/admin/obrazek', 'Admin\\Articles@upload', ['auth' => 'admin']],
    ['GET|POST', '/admin/clanky/{id}', 'Admin\\Articles@edit', ['auth' => 'admin']],
    ['POST', '/admin/clanky/{id}/smazat', 'Admin\\Articles@delete', ['auth' => 'admin']],
    ['GET|POST', '/admin/ai', 'Admin\\Ai@index', ['auth' => 'admin']],
    ['GET|POST', '/admin/databaze', 'Admin\\Database@index', ['auth' => 'admin']],
];
