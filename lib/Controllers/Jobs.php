<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Events;
use App\Core\Session;
use App\Repos\Companies;
use App\Repos\Jobs as Repo;
use App\Repos\Tracker;

final class Jobs extends Controller
{
    public function index(): void
    {
        $userId = (int) Auth::id();
        $errors = [];
        $form = ['company_id' => $this->request->input('firma')];
        if ($this->request->isPost()) {
            [$row, $errors] = Repo::clean($userId, $this->request->post);
            if ($row !== null) {
                $id = Repo::create($userId, $row);
                Events::track('job_added');
                if (($this->request->post['to_tracker'] ?? '') === '1') {
                    Tracker::fromJob($userId, $id);
                }
                Session::flash('success', t('jobs.added'));
                redirect(url('/app/nabidky'));
            }
            $form = $this->request->post;
        }
        $this->view('pages/app/jobs', [
            'meta' => ['title' => t('jobs.title'), 'robots' => 'noindex'],
            'nav' => 'jobs',
            'jobs' => Repo::all($userId),
            'companies' => Companies::options($userId),
            'errors' => $errors,
            'form' => $form,
        ], 'app');
    }

    public function edit(string $id): void
    {
        $userId = (int) Auth::id();
        $job = Repo::find($userId, (int) $id) ?? $this->notFound();
        $errors = [];
        $form = $job;
        if ($this->request->isPost()) {
            [$row, $errors] = Repo::clean($userId, $this->request->post);
            if ($row !== null) {
                Repo::update($userId, (int) $job['id'], $row);
                Session::flash('success', t('form.saved'));
                redirect(url('/app/nabidky'));
            }
            $form = $this->request->post;
        }
        $this->view('pages/app/job', [
            'meta' => ['title' => $job['title'], 'robots' => 'noindex'],
            'nav' => 'jobs',
            'job' => $job,
            'companies' => Companies::options($userId),
            'errors' => $errors,
            'form' => $form,
        ], 'app');
    }

    public function toTracker(string $id): void
    {
        $itemId = Tracker::fromJob((int) Auth::id(), (int) $id) ?? $this->notFound();
        Events::track('tracker_added', ['from' => 'job']);
        Session::flash('success', t('jobs.in_tracker'));
        redirect(url('/app/tracker/' . $itemId));
    }

    public function delete(string $id): void
    {
        Repo::delete((int) Auth::id(), (int) $id);
        Session::flash('success', t('jobs.deleted'));
        redirect(url('/app/nabidky'));
    }
}
