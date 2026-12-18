<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Db;
use App\Core\Events;
use App\Core\RateLimit;
use App\Core\Session;
use App\Feeds\Fit;
use App\Feeds\Search as Engine;
use App\Feeds\Sources;
use App\Repos\Jobs;
use App\Repos\Profile;
use App\Repos\SavedSearches;

final class Search extends Controller
{
    public function index(): void
    {
        $userId = (int) Auth::id();
        $query = SavedSearches::queryFrom($this->request->query);
        $result = null;
        $limited = false;
        $fit = new Fit(Profile::load($userId));
        if ($query !== null) {
            if (RateLimit::hit('search', (string) $userId, 40, 3600)) {
                $result = Engine::run($query);
                $result['jobs'] = $fit->rank($result['jobs']);
                Events::track('search', ['country' => $query->country ?? '-', 'remote' => (int) $query->remote, 'n' => count($result['jobs'])]);
            } else {
                $limited = true;
            }
        }
        $profile = Profile::load($userId)['profile'];
        $saved = SavedSearches::all($userId);
        $this->view('pages/app/search', [
            'meta' => ['title' => t('search.title'), 'robots' => 'noindex'],
            'nav' => 'search',
            'query' => $query,
            'form' => [
                'q' => $this->request->input('q'),
                'zeme' => $query?->country ?? ($this->request->query === [] ? ($profile['country'] ?? '') : $this->request->input('zeme')),
                'misto' => $this->request->input('misto'),
                'remote' => $this->request->input('remote'),
            ],
            'result' => $result,
            'limited' => $limited,
            'hasProfile' => $fit->hasProfile(),
            'saved' => $saved,
            'isSaved' => $query !== null && in_array($query->hash(), array_map(static fn($s) => SavedSearches::toQuery($s)->hash(), $saved), true),
            'labels' => array_map(static fn($s) => $s->label(), Sources::all()),
        ], 'app');
    }

    /** Copies an offer from the search into the user's saved offers. */
    public function save(): void
    {
        $userId = (int) Auth::id();
        $job = Db::one('SELECT * FROM feed_jobs WHERE id = ?', [(int) ($this->request->post['id'] ?? 0)]) ?? $this->notFound();
        $existing = Db::value('SELECT id FROM jobs WHERE user_id = ? AND url = ?', [$userId, mb_substr($job['url'], 0, 500)]);
        if ($existing) {
            Session::flash('success', t('search.already_saved'));
            redirect(url('/app/nabidky/' . $existing));
        }
        $id = Jobs::create($userId, [
            'title' => mb_substr($job['title'], 0, 200),
            'company_name' => $job['company'],
            'url' => mb_substr($job['url'], 0, 500),
            'location' => $job['location'],
            'country' => in_array($job['country'], Profile::COUNTRIES, true) ? $job['country'] : null,
            'work_mode' => $job['remote'] ? 'remote' : null,
            'salary_min' => $job['salary_min'],
            'salary_max' => $job['salary_max'],
            'currency' => in_array($job['currency'], ['CZK', 'EUR', 'GBP', 'CHF'], true) ? $job['currency'] : 'CZK',
            'notes' => $job['snippet'] ? mb_substr($job['snippet'], 0, 2000) : null,
            'source' => mb_substr($job['source'], 0, 20),
        ]);
        Events::track('job_added', ['from' => 'search', 'source' => $job['source']]);
        Session::flash('success', t('jobs.added'));
        redirect(url('/app/nabidky/' . $id));
    }

    public function watch(): void
    {
        $userId = (int) Auth::id();
        $query = SavedSearches::queryFrom($this->request->post) ?? $this->notFound();
        if (SavedSearches::count($userId) >= SavedSearches::MAX) {
            Session::flash('error', t('search.too_many', ['n' => (string) SavedSearches::MAX]));
            redirect(url('/app/hledani?' . SavedSearches::params($query)));
        }
        $id = SavedSearches::create($userId, $query);
        $res = Engine::run($query);
        SavedSearches::markSeen($id, array_column($res['jobs'], 'hash'));
        Db::run('UPDATE saved_searches SET last_checked = NOW() WHERE id = ?', [$id]);
        Events::track('search_saved');
        Session::flash('success', t('search.watching'));
        redirect(url('/app/hledani?' . SavedSearches::params($query)));
    }

    public function toggle(string $id): void
    {
        SavedSearches::toggle((int) Auth::id(), (int) $id);
        redirect(url('/app/hledani') . '#ulozena');
    }

    public function delete(string $id): void
    {
        SavedSearches::delete((int) Auth::id(), (int) $id);
        Session::flash('success', t('search.deleted'));
        redirect(url('/app/hledani') . '#ulozena');
    }
}
