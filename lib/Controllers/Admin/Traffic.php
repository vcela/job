<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Stats\Report;

final class Traffic extends Controller
{
    public function index(): void
    {
        $report = new Report($this->request->input('obdobi', '30d'));
        $this->view('pages/admin/traffic', ['meta' => ['title' => 'Návštěvnost'], 'nav' => 'traffic', 'report' => $report], 'admin');
    }
}
