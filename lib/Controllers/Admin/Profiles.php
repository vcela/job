<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Db;
use App\Core\Session;

final class Profiles extends Controller
{
    public function index(): void
    {
        $profiles = Db::all(
            'SELECT pp.user_id, pp.nick, pp.display_name, pp.enabled, pp.indexable, pp.hidden_by_admin, pp.updated_at, u.email,
               (SELECT COUNT(*) FROM portfolio_items pi WHERE pi.user_id = pp.user_id) AS items,
               (SELECT COUNT(*) FROM profile_reports pr WHERE pr.user_id = pp.user_id AND pr.resolved_at IS NULL) AS reports
             FROM public_profiles pp JOIN users u ON u.id = pp.user_id
             ORDER BY reports DESC, pp.updated_at DESC LIMIT 300'
        );
        $reports = Db::all(
            'SELECT pr.id, pr.user_id, pr.reason, pr.created_at, pp.nick, pp.hidden_by_admin
             FROM profile_reports pr LEFT JOIN public_profiles pp ON pp.user_id = pr.user_id
             WHERE pr.resolved_at IS NULL ORDER BY pr.created_at DESC LIMIT 200'
        );
        $this->view('pages/admin/profiles', [
            'meta' => ['title' => 'Veřejné profily', 'robots' => 'noindex, nofollow'],
            'nav' => 'profiles',
            'profiles' => $profiles,
            'reports' => $reports,
        ], 'admin');
    }

    public function hide(string $id): void
    {
        $hide = $this->request->input('hide') === '1';
        Db::run('UPDATE public_profiles SET hidden_by_admin = ? WHERE user_id = ?', [$hide ? 1 : 0, (int) $id]);
        Session::flash('success', $hide ? 'Profil je skrytý, veřejně vrací 404.' : 'Profil je znovu viditelný (pokud ho má uživatel zapnutý).');
        redirect(url('/admin/profily'));
    }

    public function resolve(string $id): void
    {
        Db::run('UPDATE profile_reports SET resolved_at = UTC_TIMESTAMP() WHERE id = ? AND resolved_at IS NULL', [(int) $id]);
        Session::flash('success', 'Hlášení je vyřízené.');
        redirect(url('/admin/profily'));
    }
}
