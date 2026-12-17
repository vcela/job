<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;

abstract class Controller
{
    public function __construct(protected Request $request)
    {
    }

    protected function view(string $template, array $data = [], string $layout = 'site'): void
    {
        View::render($template, $data, $layout);
        Session::forget('_old');
    }

    protected function back(string $to, string $type = '', string $message = ''): never
    {
        if ($message !== '') {
            Session::flash($type, $message);
        }
        Session::set('_old', array_diff_key($this->request->post, array_flip(['password', 'password2', '_csrf'])));
        redirect($to);
    }

    protected function notFound(): never
    {
        throw new HttpException(404);
    }
}
