<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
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
            'errors' => $errors,
            'form' => $form,
        ], 'app');
    }

    public function delete(string $id): void
    {
        Repo::delete((int) Auth::id(), (int) $id);
        Session::flash('success', t('companies.deleted'));
        redirect(url('/app/firmy'));
    }
}
