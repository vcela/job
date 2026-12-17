<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    private static array $shared = [];

    public static function share(string $key, mixed $value): void
    {
        self::$shared[$key] = $value;
    }

    public static function render(string $template, array $data = [], ?string $layout = 'site'): void
    {
        $content = self::fetch($template, $data);
        if ($layout === null) {
            echo $content;
            return;
        }
        echo self::fetch('layouts/' . $layout, $data + ['content' => $content]);
    }

    public static function fetch(string $template, array $data = []): string
    {
        $file = ROOT . '/templates/' . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("Template not found: $template");
        }
        extract(self::$shared + $data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }

    // Renders components/<name>/<name>.php with $props available.
    public static function component(string $name, array $props = []): string
    {
        $file = ROOT . "/components/$name/$name.php";
        if (!is_file($file)) {
            throw new \RuntimeException("Component not found: $name");
        }
        extract(self::$shared, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }
}
