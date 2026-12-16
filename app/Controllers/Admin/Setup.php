<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Config;
use App\Core\Db;
use App\Core\HttpException;
use App\Core\Migrator;
use App\Core\Session;

// One-time installer for hosting without SSH: runs migrations and creates the first admin.
final class Setup extends Controller
{
    public function index(): void
    {
        $token = (string) Config::get('setup_token', '');
        $given = $this->request->input('token');
        if ($token === '' || !hash_equals($token, $given)) {
            throw new HttpException(404);
        }
        // The page is behind the setup token, so the database error may be shown to help the install.
        try {
            $ran = Migrator::run();
            $hasAdmin = (bool) Db::value("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
        } catch (\Throwable $e) {
            error_log((string) $e);
            $this->view('pages/admin/setup', ['meta' => ['title' => 'Instalace', 'robots' => 'noindex'], 'ran' => [], 'error' => 'Databáze hlásí chybu: ' . $e->getMessage(), 'token' => $given, 'dbFailed' => true], 'admin-bare');
            return;
        }
        if ($hasAdmin) {
            throw new HttpException(404);
        }
        $error = '';
        if ($this->request->isPost()) {
            $email = mb_strtolower($this->request->input('email'));
            $password = (string) ($this->request->post['password'] ?? '');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($password) < 12) {
                $error = 'Zadej platný e-mail a heslo o délce aspoň 12 znaků.';
            } else {
                $id = Db::insert('users', [
                    'email' => $email,
                    'password_hash' => Auth::hash($password),
                    'name' => mb_substr($this->request->input('name'), 0, 120),
                    'role' => 'admin',
                    'verified_at' => gmdate('Y-m-d H:i:s'),
                ]);
                Auth::login(Db::one('SELECT * FROM users WHERE id = ?', [$id]));
                Session::flash('success', 'Administrátor je vytvořený. Teď v config.php vymaž setup_token.');
                redirect(url('/admin'));
            }
        }
        $this->view('pages/admin/setup', ['meta' => ['title' => 'Instalace', 'robots' => 'noindex'], 'ran' => $ran, 'error' => $error, 'token' => $given], 'admin-bare');
    }
}
