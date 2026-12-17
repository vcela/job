<?php
declare(strict_types=1);

namespace App\Controllers;

final class Pages extends Controller
{
    public function terms(): void
    {
        $this->view('pages/legal', ['meta' => ['title' => t('legal.terms'), 'canonical' => abs_url('/podminky')], 'doc' => 'terms']);
    }

    public function privacy(): void
    {
        $this->view('pages/legal', ['meta' => ['title' => t('legal.privacy'), 'canonical' => abs_url('/soukromi')], 'doc' => 'privacy']);
    }
}
