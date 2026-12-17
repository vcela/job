<?php
declare(strict_types=1);

namespace App\Core;

use App\Stats\Stats;
use Throwable;

final class App
{
    public function __construct(private array $routes)
    {
    }

    public function run(): void
    {
        $request = Request::fromGlobals();
        $path = $request->path;

        $lang = Config::get('default_lang', 'cs');
        if (preg_match('#^/(en)(/.*)?$#', $path, $m)) {
            $lang = $m[1];
            $path = $m[2] ?? '/';
            if ($path === '') {
                $path = '/';
            }
        }
        Lang::set($lang);
        View::share('currentPath', $path);
        if ($path !== '/navsteva') {
            Session::resume();
        }
        Security::sendHeaders();

        try {
            [$handler, $params, $options] = $this->match($request->method, $path);
            if (($options['auth'] ?? null) === 'user' && !Auth::check()) {
                redirect(url('/prihlaseni') . '?next=' . rawurlencode(url($path)));
            }
            if (($options['auth'] ?? null) === 'admin' && !Auth::isAdmin()) {
                redirect(url('/admin/prihlaseni'));
            }
            if ($request->isPost() && !($options['no_csrf'] ?? false)) {
                Csrf::verify($request->input('_csrf'));
            }
            [$class, $method] = explode('@', $handler);
            $fqcn = 'App\\Controllers\\' . $class;
            (new $fqcn($request))->$method(...$params);
            if ($request->method === 'GET' && !isset($options['auth']) && http_response_code() === 200) {
                Stats::logCrawler($request->userAgent(), (string) ($_SERVER['REQUEST_URI'] ?? '/'));
            }
        } catch (HttpException $e) {
            $this->error($e->status);
        } catch (Throwable $e) {
            error_log((string) $e);
            if (Config::get('env') === 'development') {
                http_response_code(500);
                echo '<pre>' . e((string) $e) . '</pre>';
                return;
            }
            $this->error(500);
        }
    }

    private function match(string $method, string $path): array
    {
        $allowed = false;
        foreach ($this->routes as $route) {
            [$m, $pattern, $handler] = $route;
            $options = $route[3] ?? [];
            $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#u';
            if (!preg_match($regex, $path, $mm)) {
                continue;
            }
            $methods = explode('|', $m);
            if ($method === 'HEAD') {
                $method = 'GET';
            }
            if (!in_array($method, $methods, true)) {
                $allowed = true;
                continue;
            }
            $params = array_values(array_filter($mm, 'is_string', ARRAY_FILTER_USE_KEY));
            return [$handler, $params, $options];
        }
        throw new HttpException($allowed ? 405 : 404);
    }

    private function error(int $status): void
    {
        http_response_code($status);
        View::render('pages/error', ['status' => $status], 'site');
    }
}
