<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Db;

final class Users extends Controller
{
    private const PER_PAGE = 50;

    public function index(): void
    {
        $q = $this->request->input('q');
        $page = max(1, $this->request->int('strana', 1));
        $where = 'deleted_at IS NULL';
        $params = [];
        if ($q !== '') {
            $where .= ' AND (email LIKE ? OR name LIKE ?)';
            $params = ['%' . $q . '%', '%' . $q . '%'];
        }
        $total = (int) Db::value("SELECT COUNT(*) FROM users WHERE $where", $params);
        $rows = Db::all(
            "SELECT id, email, name, role, locale, created_at, verified_at, last_login_at FROM users WHERE $where ORDER BY created_at DESC LIMIT " . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE),
            $params
        );
        $byLocale = Db::all('SELECT locale, COUNT(*) AS n FROM users WHERE deleted_at IS NULL GROUP BY locale ORDER BY n DESC');

        $this->view('pages/admin/users', [
            'meta' => ['title' => 'Uživatelé'],
            'nav' => 'users',
            'rows' => $rows,
            'total' => $total,
            'q' => $q,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / self::PER_PAGE)),
            'byLocale' => $byLocale,
        ], 'admin');
    }
}
