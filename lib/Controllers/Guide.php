<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Ai\AiException;
use App\Ai\Budget;
use App\Ai\IdeaMaker;
use App\Core\Auth;
use App\Core\Db;
use App\Core\Events;
use App\Core\Session;
use App\Core\Settings;
use App\Guide\Goals;
use App\Guide\Paths;
use App\Guide\Quizzes;
use App\Radar\Radar;

/** F4: questionnaires, career paths, money × fun matrix, personal radar, goal roadmap. */
final class Guide extends Controller
{
    private function uid(): int
    {
        return (int) Auth::id();
    }

    public function quizzes(): void
    {
        $this->view('pages/app/quizzes', [
            'meta' => ['title' => t('quiz.title'), 'robots' => 'noindex'],
            'nav' => 'quizzes',
            'done' => Quizzes::all($this->uid()),
        ], 'app');
    }

    public function quiz(string $code): void
    {
        $def = Quizzes::def($code) ?? $this->notFound();
        $saved = Quizzes::all($this->uid())[$code] ?? null;
        $error = false;
        $answers = $saved['answers'] ?? [];
        if ($this->request->isPost()) {
            $clean = Quizzes::clean($code, $this->request->post);
            if ($clean !== null) {
                Quizzes::save($this->uid(), $code, $clean);
                Events::track('quiz_done', ['quiz' => $code]);
                redirect(url('/app/dotazniky/' . $code) . '#vysledek');
            }
            $error = true;
            $answers = (array) ($this->request->post['a'] ?? []);
        }
        $this->view('pages/app/quiz', [
            'meta' => ['title' => Quizzes::tr([$def['cs']['title'], $def['en']['title']]), 'robots' => 'noindex'],
            'nav' => 'quizzes',
            'code' => $code,
            'def' => $def,
            'answers' => $answers,
            'result' => $error ? null : ($saved['result'] ?? null),
            'error' => $error,
        ], 'app');
    }

    public function paths(): void
    {
        $ctx = Paths::context($this->uid());
        $rec = Paths::recommend($ctx);
        $limit = (int) Settings::get('ai.ideas_daily_limit', '3');
        $this->view('pages/app/paths', [
            'meta' => ['title' => t('paths.title'), 'robots' => 'noindex'],
            'nav' => 'paths',
            'ctx' => $ctx,
            'bands' => ['close' => $rec['close'], 'hybrid' => $rec['hybrid'], 'outside' => $rec['outside']],
            'quizzes' => Quizzes::all($this->uid()),
            'goal' => Goals::active($this->uid()),
            'ideas' => IdeaMaker::latest($this->uid()),
            'aiOn' => Settings::get('ai.enabled', '1') === '1' && Budget::hasKey(),
            'ideasLeft' => max(0, $limit - Budget::userCallsToday($this->uid(), IdeaMaker::FEATURE)),
            'aiError' => Session::get('ideas_error'),
        ], 'app');
        Session::forget('ideas_error');
    }

    public function setGoal(): void
    {
        $slug = $this->request->input('slug');
        if (!Radar::exists($slug)) {
            $this->notFound();
        }
        $ctx = Paths::context($this->uid());
        $p = Paths::score($slug, $ctx);
        $band = in_array($this->request->input('band'), Paths::BANDS, true) ? $this->request->input('band') : 'close';
        Goals::fromProfession($this->uid(), $slug, $band, Paths::why($p), $p['effort']);
        Events::track('goal_set', ['band' => $band]);
        Session::flash('success', t('goal.created'));
        redirect(url('/app/cil'));
    }

    public function ideas(): void
    {
        $userId = $this->uid();
        @set_time_limit(180);
        try {
            Budget::guard($userId, IdeaMaker::FEATURE, (int) Settings::get('ai.ideas_daily_limit', '3'));
            $ctx = Paths::context($userId);
            if ($ctx['filled'] < 3) {
                throw new AiException('profile');
            }
            $country = Db::value('SELECT country FROM profiles WHERE user_id = ?', [$userId]);
            IdeaMaker::make($userId, $ctx, is_string($country) ? $country : null, Quizzes::all($userId)['business']['result'] ?? null);
            Events::track('ideas_generated');
        } catch (AiException $e) {
            Session::set('ideas_error', 'paths.ai_err_' . $e->reason);
        } catch (\Throwable $e) {
            error_log('Ideas failed: ' . $e->getMessage());
            Session::set('ideas_error', 'paths.ai_err_failed');
        }
        redirect(url('/app/cesty') . '#vlastni');
    }

    public function ideaGoal(): void
    {
        $ideas = IdeaMaker::latest($this->uid()) ?? $this->notFound();
        $idea = $ideas[(int) $this->request->input('i')] ?? $this->notFound();
        Goals::fromIdea($this->uid(), $idea);
        Events::track('goal_set', ['band' => 'own']);
        Session::flash('success', t('goal.created'));
        redirect(url('/app/cil'));
    }

    public function matrix(): void
    {
        $ctx = Paths::context($this->uid());
        $rec = Paths::recommend($ctx, 4);
        $points = [];
        foreach (Paths::BANDS as $band) {
            foreach ($rec[$band] as $p) {
                $points[] = $p;
            }
        }
        $current = $ctx['current'] ? Paths::score($ctx['current'], $ctx) + ['band' => 'current'] : null;
        $this->view('pages/app/matrix', [
            'meta' => ['title' => t('matrix.title'), 'robots' => 'noindex'],
            'nav' => 'paths',
            'points' => $points,
            'current' => $current,
            'hasRiasec' => $ctx['riasec'] !== null,
        ], 'app');
    }

    public function radar(): void
    {
        $userId = $this->uid();
        if ($this->request->isPost()) {
            $slug = $this->request->input('slug');
            Db::run(
                'INSERT INTO profiles (user_id, radar_slug) VALUES (?, ?) ON DUPLICATE KEY UPDATE radar_slug = VALUES(radar_slug)',
                [$userId, Radar::exists($slug) ? $slug : null]
            );
            Events::track('radar_personal');
            redirect(url('/app/muj-radar'));
        }
        $ctx = Paths::context($userId);
        $slug = $ctx['current'];
        $prof = $slug ? Radar::find($slug) : null;
        $have = [];
        $missing = [];
        if ($prof) {
            $folded = array_keys($ctx['skills']);
            foreach (array_merge($prof['human'], $prof['learn']) as $item) {
                $fi = \App\Feeds\Text::fold($item);
                $hit = false;
                foreach ($folded as $s) {
                    if (mb_strlen($s) >= 3 && (str_contains($fi, $s) || str_contains($s, $fi))) {
                        $hit = true;
                        break;
                    }
                }
                if ($hit) {
                    $have[] = $item;
                } elseif (in_array($item, $prof['learn'], true)) {
                    $missing[] = $item;
                }
            }
        }
        $options = ['' => t('myradar.pick')];
        foreach (Radar::all() as $p) {
            $options[$p['slug']] = $p['name'];
        }
        asort($options);
        $goal = Goals::active($userId);
        $this->view('pages/app/my-radar', [
            'meta' => ['title' => t('myradar.title'), 'robots' => 'noindex'],
            'nav' => 'radar',
            'prof' => $prof,
            'options' => $options,
            'have' => $have,
            'missing' => $missing,
            'score' => $prof ? Paths::score($slug, $ctx) : null,
            'goalProf' => $goal && $goal['slug'] ? Radar::find($goal['slug']) : null,
            'safer' => $prof ? array_values(array_filter(array_map([Radar::class, 'find'], $prof['related']), static fn($r) => $r && ($r['exp'][0] + $r['exp'][1]) < ($prof['exp'][0] + $prof['exp'][1]))) : [],
        ], 'app');
    }

    public function goal(): void
    {
        $this->view('pages/app/goal', [
            'meta' => ['title' => t('goal.title'), 'robots' => 'noindex'],
            'nav' => 'goal',
            'goal' => Goals::active($this->uid()),
        ], 'app');
    }

    public function addStep(): void
    {
        Session::flash(Goals::addStep($this->uid(), $this->request->post) ? 'success' : 'error', Goals::active($this->uid()) ? t('goal.step_added') : t('goal.none'));
        redirect(url('/app/cil') . '#kroky');
    }

    public function toggleStep(string $id): void
    {
        Goals::toggle($this->uid(), (int) $id);
        Events::track('step_toggled');
        redirect(url('/app/cil') . '#kroky');
    }

    public function dueStep(string $id): void
    {
        Goals::setDue($this->uid(), (int) $id, $this->request->input('due'));
        redirect(url('/app/cil') . '#kroky');
    }

    public function deleteStep(string $id): void
    {
        Goals::deleteStep($this->uid(), (int) $id);
        redirect(url('/app/cil') . '#kroky');
    }

    public function stepTracker(string $id): void
    {
        $tid = Goals::toTracker($this->uid(), (int) $id) ?? $this->notFound();
        Session::flash('success', t('goal.in_tracker'));
        redirect(url('/app/tracker/' . $tid));
    }

    public function abandon(): void
    {
        Goals::abandon($this->uid());
        Session::flash('success', t('goal.abandoned'));
        redirect(url('/app/cesty'));
    }
}
