<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Events;
use App\Core\Session;
use App\Repos\Profile as ProfileRepo;

final class Profile extends Controller
{
    public function edit(): void
    {
        $userId = (int) Auth::id();
        if ($this->request->isPost()) {
            ProfileRepo::save($userId, $this->request->post);
            Events::track('profile_saved', ['percent' => ProfileRepo::completeness($userId)['percent']]);
            Session::flash('success', t('profile.saved'));
            redirect(url('/app/profil'));
        }
        $this->view('pages/app/profile', [
            'meta' => ['title' => t('profile.title'), 'robots' => 'noindex'],
            'nav' => 'profile',
            'form' => ProfileRepo::load($userId),
            'completeness' => ProfileRepo::completeness($userId),
        ], 'app');
    }
}
