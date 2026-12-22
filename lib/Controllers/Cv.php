<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Ai\AiException;
use App\Ai\Budget;
use App\Ai\CvParser;
use App\Core\Auth;
use App\Core\Events;
use App\Core\Session;
use App\Core\Settings;
use App\Repos\Profile;

final class Cv extends Controller
{
    private const KEY = 'cv_import';
    private const TTL = 3600;

    public function index(): void
    {
        $userId = (int) Auth::id();
        $limit = (int) Settings::get('ai.cv_daily_limit', '3');
        $error = null;
        if ($this->request->isPost()) {
            @set_time_limit(180);
            try {
                Budget::guard($userId, CvParser::FEATURE, $limit);
                $content = CvParser::content($this->request->files['cv'] ?? [], (string) ($this->request->post['text'] ?? ''));
                $items = CvParser::parse($userId, $content);
                Session::set(self::KEY, ['at' => time(), 'items' => $items]);
                Events::track('cv_imported', ['skills' => count($items['skills'])]);
                redirect(url('/app/cv/nahled'));
            } catch (AiException $e) {
                $error = 'cv.err_' . $e->reason;
            } catch (\Throwable $e) {
                error_log('CV import failed: ' . $e->getMessage());
                $error = 'cv.err_failed';
            }
        }
        $available = Settings::get('ai.enabled', '1') === '1' && Budget::hasKey();
        $this->view('pages/app/cv', [
            'meta' => ['title' => t('cv.title'), 'robots' => 'noindex'],
            'nav' => 'cv',
            'error' => $error,
            'available' => $available,
            'left' => max(0, $limit - Budget::userCallsToday($userId, CvParser::FEATURE)),
        ], 'app');
    }

    public function review(): void
    {
        $import = Session::get(self::KEY);
        if (!is_array($import) || time() - (int) $import['at'] > self::TTL) {
            Session::forget(self::KEY);
            redirect(url('/app/cv'));
        }
        $items = $import['items'];
        if ($this->request->isPost()) {
            $pick = fn(string $k): array => array_map('intval', (array) ($this->request->post[$k] ?? []));
            $picked = [];
            foreach (['skills', 'languages', 'interests', 'experience'] as $k) {
                $picked[$k] = array_values(array_intersect_key($items[$k], array_flip($pick($k))));
            }
            foreach (['headline', 'location'] as $k) {
                if (($this->request->post[$k] ?? '') === '1' && $items[$k] !== null) {
                    $picked[$k] = $items[$k];
                }
            }
            $n = Profile::merge((int) Auth::id(), $picked);
            Session::forget(self::KEY);
            Session::flash('success', t('cv.saved', ['n' => array_sum($n)]));
            redirect(url('/app/profil'));
        }
        $existing = Profile::load((int) Auth::id());
        $lower = static fn(array $rows, string $k): array => array_map(static fn($r) => mb_strtolower((string) $r[$k]), $rows);
        $this->view('pages/app/cv-review', [
            'meta' => ['title' => t('cv.review_title'), 'robots' => 'noindex'],
            'nav' => 'cv',
            'items' => $items,
            'haveSkills' => $lower($existing['skills'], 'name'),
            'haveInterests' => $lower($existing['interests'], 'name'),
            'haveLangs' => array_column(array_map(static fn($r) => ['k' => mb_strtolower($r['lang']), 'v' => $r['cefr']], $existing['languages']), 'v', 'k'),
            'profile' => $existing['profile'],
        ], 'app');
    }
}
