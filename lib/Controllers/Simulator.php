<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Db;
use App\Core\Events;
use App\Core\Session;
use App\Guide\Goals;
use App\Guide\Paths;
use App\Guide\Simulator as Model;
use App\Radar\Radar;

/** M8: transition simulator with three scenarios and "what if" sliders. */
final class Simulator extends Controller
{
    public function index(): void
    {
        $userId = (int) Auth::id();
        [$in, $result] = $this->compute($userId, $this->request->query);
        if (isset($this->request->query['to'])) {
            Events::track('simulator_run', ['hours' => $in['hours']]);
        }
        $vars = ['in' => $in, 'result' => $result];
        if (($this->request->query['partial'] ?? '') === '1') {
            header('Cache-Control: no-store');
            echo \App\Core\View::fetch('partials/sim-result', $vars);
            return;
        }
        $names = [];
        foreach (Radar::all() as $p) {
            if (isset(Paths::traits()[$p['slug']])) {
                $names[$p['slug']] = $p['name'];
            }
        }
        asort($names, SORT_LOCALE_STRING);
        $this->view('pages/app/simulator', $vars + [
            'meta' => ['title' => t('sim.title'), 'robots' => 'noindex'],
            'nav' => 'simulator',
            'names' => $names,
        ], 'app');
    }

    /** Adds the milestones of the chosen scenario to the goal (creates the goal when there is none for this profession). */
    public function toGoal(): void
    {
        $userId = (int) Auth::id();
        [$in, $result] = $this->compute($userId, $this->request->post);
        $key = in_array($this->request->input('scenario'), Model::SCENARIOS, true) ? $this->request->input('scenario') : 'balanced';
        if ($result === null) {
            redirect(url('/app/simulator'));
        }
        $goal = Goals::active($userId);
        if ($goal === null || $goal['slug'] !== $in['to']) {
            $p = $result['profession'];
            Goals::fromProfession($userId, $in['to'], 'close', Paths::why($p), $p['effort']);
        }
        foreach (Model::milestones($result['scenarios'][$key], $result) as [$title, $months]) {
            Goals::addStep($userId, ['title' => $title, 'due' => date('Y-m-d', strtotime('+' . max(1, $months) . ' months'))]);
        }
        Events::track('simulator_goal', ['scenario' => $key]);
        Session::flash('success', t('sim.goal_added'));
        redirect(url('/app/cil') . '#kroky');
    }

    private function compute(int $userId, array $src): array
    {
        $profile = Db::one('SELECT min_salary, currency FROM profiles WHERE user_id = ?', [$userId]) ?? [];
        $goal = Goals::active($userId);
        $in = Model::input($src, $profile, $goal['slug'] ?? null, Paths::current($userId));
        return [$in, Model::run($in, Paths::context($userId))];
    }
}
