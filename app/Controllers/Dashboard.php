<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;

final class Dashboard extends Controller
{
    public function index(): void
    {
        $this->view('pages/app/dashboard', [
            'meta' => ['title' => t('app.title'), 'robots' => 'noindex'],
            'user' => Auth::user(),
        ], 'app');
    }
}
