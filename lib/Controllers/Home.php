<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Lang;
use App\Repos\Articles;

final class Home extends Controller
{
    public function index(): void
    {
        $this->view('pages/home', [
            'meta' => [
                'title' => t('home.meta_title'),
                'description' => t('home.meta_description'),
                'canonical' => abs_url('/'),
                'alternates' => true,
            ],
            'articles' => Articles::latest(Lang::current(), 6),
            'bodyClass' => 'page-home',
        ]);
    }
}
