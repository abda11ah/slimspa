<?php

declare(strict_types=1);

namespace BlogCms;

class View
{
    public function __construct(
        private readonly string $templatesDir,
        private readonly Translations $translations
    ) {
    }

    /** @param array<string, mixed> $vars */
    private function render(string $template, array $vars): string
    {
        $path = rtrim($this->templatesDir, '/') . '/' . $template . '.php';
        if (!is_file($path)) {
            throw new \RuntimeException('Template not found: ' . $template);
        }
        $render = static function (string $__path, array $__vars): string {
            extract($__vars, EXTR_SKIP);
            ob_start();
            include $__path;
            return (string) ob_get_clean();
        };
        return $render($path, $vars);
    }

    /**
     * @param array<string, mixed> $vars
     */
    public function publicPage(
        string $template,
        array $vars,
        string $locale,
        string $theme,
        string $title,
        bool $partial
    ): string {
        $t = fn (string $k): string => $this->translations->get($k, $locale);
        $e = static fn (mixed $v): string => \BlogCms\e($v);
        $base = [
            't' => $t,
            'e' => $e,
            'locale' => $locale,
            'locales' => $this->translations->locales(),
            'localeLabel' => fn (string $code): string => $this->translations->label($code),
            'theme' => $theme,
            'title' => $title,
            'csrf' => '',
        ];
        $content = $this->render('public/' . $template, array_merge($base, $vars));
        if ($partial) {
            return '<title>' . $e($title) . "</title>\n" . '<div id="app">' . $content . '</div>';
        }
        return $this->render('public/layout', array_merge($base, ['content' => $content]));
    }

    /**
     * @param array<string, mixed> $vars
     */
    public function adminPage(string $template, array $vars, string $title, bool $trix = false): string
    {
        $locale = (string) ($vars['locale'] ?? $this->translations->defaultLocale());
        $theme = (string) ($vars['theme'] ?? 'default');
        $t = fn (string $k): string => $this->translations->get($k, $locale);
        $e = static fn (mixed $v): string => \BlogCms\e($v);
        $layoutVars = [
            't' => $t,
            'e' => $e,
            'locale' => $locale,
            'locales' => $this->translations->locales(),
            'localeLabel' => fn (string $code): string => $this->translations->label($code),
            'theme' => $theme,
            'title' => $title,
            'trix' => $trix,
            'csrf' => Csrf::token(),
            'admin' => $vars['admin'] ?? null,
        ];
        $content = $this->render('admin/' . $template, array_merge($layoutVars, $vars));
        return $this->render('admin/layout', array_merge($layoutVars, ['content' => $content]));
    }

    /**
     * @param array<string, mixed> $vars
     */
    public function errorPage(string $message, int $status, string $locale, string $theme, bool $partial): string
    {
        $title = 'Error ' . $status;
        return $this->publicPage('error', ['message' => $message, 'status' => $status], $locale, $theme, $title, $partial);
    }
}
