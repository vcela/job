<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Events;
use App\Core\Session;
use App\Repos\Companies;
use App\Repos\Tracker as Repo;

final class Tracker extends Controller
{
    public function index(): void
    {
        $userId = (int) Auth::id();
        if ($this->request->isPost()) {
            $id = Repo::create($userId, $this->request->post);
            if ($id === null) {
                Session::flash('error', t('tracker.err_title'));
            } else {
                Events::track('tracker_added', ['from' => 'board']);
            }
            redirect(url('/app/tracker'));
        }
        $this->view('pages/app/tracker', [
            'meta' => ['title' => t('tracker.title'), 'robots' => 'noindex'],
            'nav' => 'tracker',
            'board' => Repo::board($userId),
            'companies' => Companies::options($userId),
        ], 'app');
    }

    public function show(string $id): void
    {
        $userId = (int) Auth::id();
        $item = Repo::find($userId, (int) $id) ?? $this->notFound();
        if ($this->request->isPost()) {
            if (Repo::update($userId, (int) $item['id'], $this->request->post)) {
                if (($this->request->post['status'] ?? '') !== $item['status']) {
                    Events::track('tracker_moved', ['to' => (string) ($this->request->post['status'] ?? '')]);
                }
                Session::flash('success', t('form.saved'));
            } else {
                Session::flash('error', t('tracker.err_title'));
            }
            redirect(url('/app/tracker/' . $item['id']));
        }
        $this->view('pages/app/tracker-item', [
            'meta' => ['title' => $item['title'], 'robots' => 'noindex'],
            'nav' => 'tracker',
            'item' => $item,
            'history' => Repo::history((int) $item['id']),
        ], 'app');
    }

    public function move(string $id): void
    {
        $status = (string) ($this->request->post['status'] ?? '');
        if (Repo::move((int) Auth::id(), (int) $id, $status)) {
            Events::track('tracker_moved', ['to' => $status]);
        }
        redirect(url('/app/tracker') . '#item-' . (int) $id);
    }

    public function delete(string $id): void
    {
        Repo::delete((int) Auth::id(), (int) $id);
        Session::flash('success', t('tracker.deleted'));
        redirect(url('/app/tracker'));
    }
}
