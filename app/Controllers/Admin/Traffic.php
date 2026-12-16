<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;

// Placeholder: visit statistics come from Andy's "Statistiky návštěvnosti" module, plugged in later.
final class Traffic extends Controller
{
    public function index(): void
    {
        $this->view('pages/admin/traffic', ['meta' => ['title' => 'Návštěvnost'], 'nav' => 'traffic'], 'admin');
    }
}
