<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Db;
use App\Feeds\Ats;
use App\Core\Events;
use App\Core\Session;
use App\Repos\Companies as Repo;
use App\Repos\Jobs;

final class Companies extends Controller
{
    public function index(): void
    {
        $userId = (int) Auth::id();
        $errors = [];
        $old = [];
        if ($this->request->isPost()) {
            [$row, $errors] = Repo::clean($this->request->post);
            if ($row !== null) {
                Repo::create($userId, $row);
                Events::track('company_added', ['mode' => $row['mode']]);
                Session::flash('success', t('companies.added'));
                redirect(url('/app/firmy'));
            }
            $old = $this->request->post;
        }
        $this->view('pages/app/companies', [
            'meta' => ['title' => t('companies.title'), 'robots' => 'noindex'],
            'nav' => 'companies',
            'companies' => Repo::all($userId),
            'errors' => $errors,
            'form' => $old,
        ], 'app');
    }

    public function edit(string $id): void
    {
        $userId = (int) Auth::id();
        $company = Repo::find($userId, (int) $id) ?? $this->notFound();
        $errors = [];
        $form = $company;
        if ($this->request->isPost()) {
            [$row, $errors] = Repo::clean($this->request->post);
            if ($row !== null) {
                Repo::update($userId, (int) $company['id'], $row);
                Session::flash('success', t('form.saved'));
                redirect(url('/app/firmy/' . $company['id']));
            }
            $form = $this->request->post;
        }
        $this->view('pages/app/company', [
            'meta' => ['title' => $company['name'], 'robots' => 'noindex'],
            'nav' => 'companies',
            'company' => $company,
            'jobs' => Jobs::all($userId, (int) $company['id']),
            'postings' => $company['ats'] ? Repo::postings((int) $company['id']) : [],
            'errors' => $errors,
            'form' => $form,
        ], 'app');
    }

    /** Checks the careers feed right now (at most every 10 minutes). */
    public function check(string $id): void
    {
        $company = Repo::find((int) Auth::id(), (int) $id) ?? $this->notFound();
        if (!$company['ats']) {
            redirect(url('/app/firmy/' . $company['id']));
        }
        if ($company['ats_checked'] && strtotime((string) $company['ats_checked']) > time() - 600) {
            Session::flash('success', t('companies.checked_recently'));
            redirect(url('/app/firmy/' . $company['id']) . '#pozice');
        }
        $res = Ats::check([$company])[(int) $company['id']] ?? null;
        Events::track('company_checked', ['ats' => $company['ats']]);
        if ($res && $res['error']) {
            Session::flash('error', t('companies.check_failed'));
        } else {
            Session::flash('success', t('companies.check_done', ['n' => (string) ($res['count'] ?? 0)]));
        }
        redirect(url('/app/firmy/' . $company['id']) . '#pozice');
    }

    /** Copies one posting from the careers feed into saved offers. */
    public function take(string $id): void
    {
        $userId = (int) Auth::id();
        $company = Repo::find($userId, (int) $id) ?? $this->notFound();
        $ext = (string) ($this->request->post['ext_id'] ?? '');
        $p = Db::one('SELECT * FROM company_postings WHERE company_id = ? AND ext_id = ?', [$company['id'], $ext]) ?? $this->notFound();
        $jobId = Jobs::create($userId, [
            'company_id' => (int) $company['id'],
            'company_name' => null,
            'title' => mb_substr($p['title'], 0, 200),
            'url' => mb_substr($p['url'], 0, 500),
            'location' => $p['location'],
            'country' => $company['country'],
            'source' => 'ats',
        ]);
        Events::track('job_added', ['from' => 'ats']);
        Session::flash('success', t('jobs.added'));
        redirect(url('/app/nabidky/' . $jobId));
    }

    public function delete(string $id): void
    {
        Repo::delete((int) Auth::id(), (int) $id);
        Session::flash('success', t('companies.deleted'));
        redirect(url('/app/firmy'));
    }
}
