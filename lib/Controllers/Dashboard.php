<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Repos\Ikigai;
use App\Repos\Profile;
use App\Repos\Tracker;

final class Dashboard extends Controller
{
    public function index(): void
    {
        $userId = (int) Auth::id();
        $ikigai = Ikigai::load($userId);
        $this->view('pages/app/dashboard', [
            'meta' => ['title' => t('app.title'), 'robots' => 'noindex'],
            'nav' => 'overview',
            'user' => Auth::user(),
            'ikigai' => $ikigai,
            'levels' => Ikigai::levels($ikigai),
            'completeness' => Profile::completeness($userId),
            'trackerCounts' => Tracker::counts($userId),
            'upcoming' => Tracker::upcoming($userId),
            'goal' => \App\Guide\Goals::active($userId),
            'journey' => \App\Play\Journey::load($userId),
        ], 'app');
    }
}
