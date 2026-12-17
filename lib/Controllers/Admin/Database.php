<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Migrator;
use App\Core\Session;

final class Database extends Controller
{
    public function index(): void
    {
        if ($this->request->isPost()) {
            $ran = Migrator::run();
            Session::flash('success', $ran ? 'Provedeno: ' . implode(', ', $ran) : 'Databáze je aktuální.');
            redirect(url('/admin/databaze'));
        }
        $this->view('pages/admin/database', ['meta' => ['title' => 'Databáze'], 'nav' => 'database', 'pending' => Migrator::pending()], 'admin');
    }
}
