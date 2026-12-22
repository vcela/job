<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Ai\Budget;
use App\Controllers\Controller;
use App\Core\Db;
use App\Core\Session;
use App\Core\Settings;

final class Ai extends Controller
{
    public function index(): void
    {
        if ($this->request->isPost()) {
            $num = static fn(string $v, float $min, float $max): string => (string) max($min, min($max, (float) str_replace(',', '.', $v)));
            $model = preg_replace('/[^a-z0-9._-]/i', '', $this->request->input('model')) ?: 'gpt-6-luna';
            Settings::set('ai.enabled', $this->request->input('enabled') === '1' ? '1' : '0');
            Settings::set('ai.model', substr($model, 0, 60));
            Settings::set('ai.price_in', $num($this->request->input('price_in'), 0, 1000));
            Settings::set('ai.price_out', $num($this->request->input('price_out'), 0, 1000));
            Settings::set('ai.monthly_budget', $num($this->request->input('monthly_budget'), 0, 100000));
            Settings::set('ai.cv_daily_limit', (string) max(0, min(100, $this->request->int('cv_daily_limit', 3))));
            Settings::set('ai.ideas_daily_limit', (string) max(0, min(100, $this->request->int('ideas_daily_limit', 3))));
            Settings::set('ai.tailor_daily_limit', (string) max(0, min(100, $this->request->int('tailor_daily_limit', 10))));
            Settings::set('ai.letter_daily_limit', (string) max(0, min(100, $this->request->int('letter_daily_limit', 10))));
            Session::flash('success', 'Nastavení AI je uložené.');
            redirect(url('/admin/ai'));
        }
        $month = "created_at >= DATE_FORMAT(UTC_TIMESTAMP(), '%Y-%m-01')";
        $this->view('pages/admin/ai', [
            'meta' => ['title' => 'AI', 'robots' => 'noindex'],
            'nav' => 'ai',
            'settings' => [
                'enabled' => Settings::get('ai.enabled', '1'),
                'model' => Budget::model(),
                'price_in' => Settings::get('ai.price_in', '0.10'),
                'price_out' => Settings::get('ai.price_out', '0.50'),
                'monthly_budget' => Settings::get('ai.monthly_budget', '5'),
                'cv_daily_limit' => Settings::get('ai.cv_daily_limit', '3'),
                'ideas_daily_limit' => Settings::get('ai.ideas_daily_limit', '3'),
                'tailor_daily_limit' => Settings::get('ai.tailor_daily_limit', '10'),
                'letter_daily_limit' => Settings::get('ai.letter_daily_limit', '10'),
            ],
            'hasKey' => Budget::hasKey(),
            'spend' => Budget::monthSpend(),
            'byFeature' => Db::all("SELECT feature, COUNT(*) calls, SUM(status = 'error') errors, SUM(input_tokens) tin, SUM(output_tokens) tout, SUM(cost_usd) cost FROM ai_usage WHERE $month GROUP BY feature ORDER BY cost DESC"),
            'byMonth' => Db::all("SELECT DATE_FORMAT(created_at, '%Y-%m') m, COUNT(*) calls, SUM(cost_usd) cost FROM ai_usage GROUP BY m ORDER BY m DESC LIMIT 12"),
            'errors' => Db::all("SELECT created_at, feature, model, error FROM ai_usage WHERE status = 'error' ORDER BY id DESC LIMIT 10"),
        ], 'admin');
    }
}
