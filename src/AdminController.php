<?php

declare(strict_types=1);

namespace BlogCms;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class AdminController
{
    public function __construct(private readonly Runtime $rt)
    {
    }

    private function flash(string $type, string $message): void
    {
        $_SESSION['flash'][$type] = $message;
    }

    /** @return array<string, string> */
    private function takeFlash(): array
    {
        $flash = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return is_array($flash) ? $flash : [];
    }

    /** @param array<string, mixed> $vars */
    private function render(Request $request, string $template, array $vars, string $titleKey, int $status = 200, bool $trix = false): Response
    {
        $locale = $this->rt->localeFromRequest($request);
        $settings = $this->rt->settings();
        $vars['locale'] = $locale;
        $vars['currentPath'] = $request->getUri()->getPath();
        $vars['theme'] = $this->rt->pageTheme();
        $vars['admin'] = $this->rt->auth()->user();
        $vars['flash'] = $this->takeFlash();
        $vars['settings'] = $settings->all();
        $t = $this->rt->translations();
        $title = $t->get($titleKey, $locale);
        return $this->rt->htmlResponse($this->rt->view()->adminPage($template, $vars, $title, $trix), $status);
    }

    public function loginForm(Request $request, Response $response): Response
    {
        if ($this->rt->auth()->check()) {
            return redirect($response, '/admin?lang=' . rawurlencode($this->rt->localeFromRequest($request)));
        }
        $vars = ['error' => null, 'username' => ''];
        if (!empty($_SESSION['expired'])) {
            $vars['error'] = $this->rt->translations()->get('session_expired', $this->rt->localeFromRequest($request));
            unset($_SESSION['expired']);
        }
        return $this->render($request, 'login', $vars, 'login_title');
    }

    public function login(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();
        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $ip = (string) ($request->getServerParams()['REMOTE_ADDR'] ?? '127.0.0.1');
        $result = $this->rt->auth()->attempt($username, $password, $ip);
        if ($result === 'locked') {
            return $this->render($request, 'login', [
                'error' => $this->rt->translations()->get('too_many_attempts', $this->rt->localeFromRequest($request)),
                'username' => $username,
            ], 'login_title', 429);
        }
        if ($result !== 'ok') {
            return $this->render($request, 'login', [
                'error' => $this->rt->translations()->get('invalid_credentials', $this->rt->localeFromRequest($request)),
                'username' => $username,
            ], 'login_title', 401);
        }
        return redirect($response, '/admin?lang=' . rawurlencode($this->rt->localeFromRequest($request)));
    }

    public function logout(Request $request, Response $response): Response
    {
        $this->rt->auth()->logout();
        return redirect($response, '/admin/login');
    }

    public function dashboard(Request $request, Response $response): Response
    {
        $db = $this->rt->db();
        $counts = [
            'categories' => (int) ($db->fetchOne('SELECT COUNT(*) AS c FROM categories')['c'] ?? 0),
            'articles' => (int) ($db->fetchOne('SELECT COUNT(*) AS c FROM articles')['c'] ?? 0),
            'comments' => (int) ($db->fetchOne('SELECT COUNT(*) AS c FROM comments')['c'] ?? 0),
        ];
        return $this->render($request, 'dashboard', ['counts' => $counts], 'dashboard');
    }

    // ---- Categories ---------------------------------------------------------

    public function categories(Request $request, Response $response): Response
    {
        $vars = [
            'tree' => $this->rt->categories()->tree(),
            'all' => $this->rt->categories()->all(),
        ];
        return $this->render($request, 'categories', $vars, 'manage_categories');
    }

    public function categoryNew(Request $request, Response $response): Response
    {
        $vars = [
            'category' => null,
            'all' => $this->rt->categories()->all(),
            'error' => null,
            'old' => ['name' => '', 'slug' => '', 'parent_id' => ''],
        ];
        return $this->render($request, 'category_form', $vars, 'new_category');
    }

    public function categoryCreate(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();
        $name = trim((string) ($data['name'] ?? ''));
        $slug = trim((string) ($data['slug'] ?? ''));
        $parentId = ($data['parent_id'] ?? '') !== '' ? (int) $data['parent_id'] : null;
        try {
            if ($name === '') {
                throw new ValidationException($this->rt->translations()->get('name_required', $this->rt->localeFromRequest($request)));
            }
            $repo = $this->rt->categories();
            $finalSlug = Slug::resolve($slug, $name, fn (string $s): bool => $repo->slugExists($s));
            $repo->create($name, $finalSlug, $parentId);
        } catch (ValidationException $e) {
            $vars = [
                'category' => null,
                'all' => $this->rt->categories()->all(),
                'error' => $e->getMessage(),
                'old' => ['name' => $name, 'slug' => $slug, 'parent_id' => $parentId ?? ''],
            ];
            return $this->render($request, 'category_form', $vars, 'new_category', 422);
        }
        $this->flash('success', $this->rt->translations()->get('saved', $this->rt->localeFromRequest($request)));
        return redirect($response, '/admin/categories?lang=' . rawurlencode($this->rt->localeFromRequest($request)));
    }

    public function categoryEdit(Request $request, Response $response, array $args): Response
    {
        $cat = $this->rt->categories()->find((int) $args['id']);
        if ($cat === null) {
            throw new NotFoundException($this->rt->translations()->get('category_not_found', $this->rt->localeFromRequest($request)));
        }
        $all = $this->rt->categories()->all();
        $repo = $this->rt->categories();
        $all = array_values(array_filter($all, fn (array $c): bool => (int) $c['id'] !== (int) $cat['id'] && !$repo->isDescendant((int) $c['id'], (int) $cat['id'])));
        $vars = ['category' => $cat, 'all' => $all, 'error' => null, 'old' => $cat];
        return $this->render($request, 'category_form', $vars, 'edit_category');
    }

    public function categoryUpdate(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        $cat = $this->rt->categories()->find($id);
        if ($cat === null) {
            throw new NotFoundException($this->rt->translations()->get('category_not_found', $this->rt->localeFromRequest($request)));
        }
        $data = (array) $request->getParsedBody();
        $name = trim((string) ($data['name'] ?? ''));
        $slug = trim((string) ($data['slug'] ?? ''));
        $parentId = ($data['parent_id'] ?? '') !== '' ? (int) $data['parent_id'] : null;
        try {
            if ($name === '') {
                throw new ValidationException($this->rt->translations()->get('name_required', $this->rt->localeFromRequest($request)));
            }
            $repo = $this->rt->categories();
            $finalSlug = Slug::resolve($slug, $name, fn (string $s): bool => $repo->slugExists($s, $id), 'slug');
            // When the slug field is left equal to the existing slug, treat it as explicit unchanged.
            if ($slug !== '' && Slug::normalize($slug) === (string) $cat['slug']) {
                $finalSlug = (string) $cat['slug'];
            }
            $repo->update($id, $name, $finalSlug, $parentId);
        } catch (ValidationException $e) {
            $all = array_values(array_filter($this->rt->categories()->all(), fn (array $c): bool => (int) $c['id'] !== $id));
            $vars = [
                'category' => $cat,
                'all' => $all,
                'error' => $e->getMessage(),
                'old' => ['id' => $id, 'name' => $name, 'slug' => $slug, 'parent_id' => $parentId ?? ''],
            ];
            return $this->render($request, 'category_form', $vars, 'edit_category', 422);
        }
        $this->flash('success', $this->rt->translations()->get('saved', $this->rt->localeFromRequest($request)));
        return redirect($response, '/admin/categories?lang=' . rawurlencode($this->rt->localeFromRequest($request)));
    }

    public function categoryDelete(Request $request, Response $response, array $args): Response
    {
        try {
            $this->rt->categories()->delete((int) $args['id']);
            $this->flash('success', $this->rt->translations()->get('deleted', $this->rt->localeFromRequest($request)));
        } catch (ValidationException $e) {
            $this->flash('error', $e->getMessage());
        }
        return redirect($response, '/admin/categories?lang=' . rawurlencode($this->rt->localeFromRequest($request)));
    }

    // ---- Articles -----------------------------------------------------------

    public function articles(Request $request, Response $response): Response
    {
        return $this->render($request, 'articles', ['articles' => $this->rt->articles()->all()], 'manage_articles');
    }

    public function articleNew(Request $request, Response $response): Response
    {
        $vars = [
            'article' => null,
            'categories' => $this->rt->categories()->all(),
            'error' => null,
            'old' => ['title' => '', 'slug' => '', 'category_id' => '', 'body_html' => ''],
        ];
        return $this->render($request, 'article_form', $vars, 'new_article', 200, true);
    }

    /** @return array{title: string, slug: string, category_id: int, body: string} */
    private function articleInput(Request $request): array
    {
        $data = (array) $request->getParsedBody();
        return [
            'title' => trim((string) ($data['title'] ?? '')),
            'slug' => trim((string) ($data['slug'] ?? '')),
            'category_id' => (int) ($data['category_id'] ?? 0),
            'body' => (string) ($data['body'] ?? ''),
        ];
    }

    public function articleCreate(Request $request, Response $response): Response
    {
        $in = $this->articleInput($request);
        $old = ['title' => $in['title'], 'slug' => $in['slug'], 'category_id' => $in['category_id'] ?: '', 'body_html' => $in['body']];
        try {
            if ($in['title'] === '') {
                throw new ValidationException($this->rt->translations()->get('title_required', $this->rt->localeFromRequest($request)));
            }
            $cats = $this->rt->categories();
            if ($cats->find($in['category_id']) === null) {
                throw new ValidationException($this->rt->translations()->get('category_required', $this->rt->localeFromRequest($request)));
            }
            $repo = $this->rt->articles();
            $slug = Slug::resolve($in['slug'], $in['title'], fn (string $s): bool => $repo->slugExists($s));
            $repo->create($in['category_id'], $in['title'], $slug, RichText::sanitize($in['body']));
        } catch (ValidationException $e) {
            $vars = ['article' => null, 'categories' => $this->rt->categories()->all(), 'error' => $e->getMessage(), 'old' => $old];
            return $this->render($request, 'article_form', $vars, 'new_article', 422, true);
        }
        $this->flash('success', $this->rt->translations()->get('saved', $this->rt->localeFromRequest($request)));
        return redirect($response, '/admin/articles?lang=' . rawurlencode($this->rt->localeFromRequest($request)));
    }

    public function articleEdit(Request $request, Response $response, array $args): Response
    {
        $article = $this->rt->articles()->find((int) $args['id']);
        if ($article === null) {
            throw new NotFoundException($this->rt->translations()->get('article_not_found', $this->rt->localeFromRequest($request)));
        }
        $vars = [
            'article' => $article,
            'categories' => $this->rt->categories()->all(),
            'error' => null,
            'old' => $article,
        ];
        return $this->render($request, 'article_form', $vars, 'edit_article', 200, true);
    }

    public function articleUpdate(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        $article = $this->rt->articles()->find($id);
        if ($article === null) {
            throw new NotFoundException($this->rt->translations()->get('article_not_found', $this->rt->localeFromRequest($request)));
        }
        $in = $this->articleInput($request);
        $old = ['id' => $id, 'title' => $in['title'], 'slug' => $in['slug'], 'category_id' => $in['category_id'] ?: '', 'body_html' => $in['body']];
        try {
            if ($in['title'] === '') {
                throw new ValidationException($this->rt->translations()->get('title_required', $this->rt->localeFromRequest($request)));
            }
            if ($this->rt->categories()->find($in['category_id']) === null) {
                throw new ValidationException($this->rt->translations()->get('category_required', $this->rt->localeFromRequest($request)));
            }
            $repo = $this->rt->articles();
            $finalSlug = Slug::resolve($in['slug'], $in['title'], fn (string $s): bool => $repo->slugExists($s, $id));
            if ($in['slug'] !== '' && Slug::normalize($in['slug']) === (string) $article['slug']) {
                $finalSlug = (string) $article['slug'];
            }
            $repo->update($id, $in['category_id'], $in['title'], $finalSlug, RichText::sanitize($in['body']));
        } catch (ValidationException $e) {
            $vars = [
                'article' => $article,
                'categories' => $this->rt->categories()->all(),
                'error' => $e->getMessage(),
                'old' => $old,
            ];
            return $this->render($request, 'article_form', $vars, 'edit_article', 422, true);
        }
        $this->flash('success', $this->rt->translations()->get('saved', $this->rt->localeFromRequest($request)));
        return redirect($response, '/admin/articles?lang=' . rawurlencode($this->rt->localeFromRequest($request)));
    }

    public function articleDelete(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        if ($this->rt->articles()->find($id) === null) {
            throw new NotFoundException($this->rt->translations()->get('article_not_found', $this->rt->localeFromRequest($request)));
        }
        $this->rt->articles()->delete($id);
        $this->flash('success', $this->rt->translations()->get('deleted', $this->rt->localeFromRequest($request)));
        return redirect($response, '/admin/articles?lang=' . rawurlencode($this->rt->localeFromRequest($request)));
    }

    // ---- Translations -------------------------------------------------------

    public function translations(Request $request, Response $response): Response
    {
        $locale = $this->rt->localeFromRequest($request);
        $all = $this->rt->translations();
        $vars = [
            'editLocale' => $locale,
            'keys' => $all->keys(),
            'values' => $all->all($locale),
        ];
        return $this->render($request, 'translations', $vars, 'manage_translations');
    }

    public function translationsSave(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();
        $rawLocale = is_string($data['locale'] ?? null) ? $data['locale'] : $this->rt->translations()->defaultLocale();
        $redirectLocale = $this->rt->translations()->normalizeLocale($rawLocale);
        $strings = $data['strings'] ?? [];
        try {
            if (!is_array($strings)) {
                throw new ValidationException('Invalid translation payload.');
            }
            $clean = [];
            foreach ($strings as $k => $v) {
                if (is_string($k)) {
                    $clean[$k] = (string) $v;
                }
            }
            $this->rt->translations()->save($rawLocale, $clean);
            $this->flash('success', $this->rt->translations()->get('saved', $rawLocale));
        } catch (ValidationException $e) {
            $this->flash('error', $e->getMessage());
        }
        return redirect($response, '/admin/translations?lang=' . rawurlencode($redirectLocale));
    }

    // ---- Settings -----------------------------------------------------------

    public function settings(Request $request, Response $response): Response
    {
        $settings = $this->rt->settings();
        $secrets = $this->rt->config->secrets();
        $dbCfg = Database::loadConfig($this->rt->config);
        $dbPasswordSet = ((string) ($dbCfg['password'] ?? '')) !== '';
        unset($dbCfg['password']);
        $vars = [
            'themes' => Settings::themes(),
            'captcha_secret_set' => $secrets->has('captcha_secret'),
            'db' => $dbCfg,
            'db_password_set' => $dbPasswordSet,
            'error' => null,
        ];
        return $this->render($request, 'settings', $vars, 'settings');
    }

    public function settingsSave(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();
        $locale = $this->rt->localeFromRequest($request);
        $settings = $this->rt->settings();
        $theme = (string) ($data['theme'] ?? 'default');
        if (!in_array($theme, Settings::themes(), true)) {
            throw new ValidationException($this->rt->translations()->get('invalid_theme', $locale));
        }
        $settings->set('theme', $theme);
        $provider = (string) ($data['captcha_provider'] ?? '');
        if (!in_array($provider, ['', 'hcaptcha', 'test'], true)) {
            $provider = '';
        }
        if ($provider === 'test' && !$this->rt->config->isTest()) {
            $provider = '';
        }
        $settings->set('captcha_provider', $provider);
        $settings->set('captcha_site_key', trim((string) ($data['captcha_site_key'] ?? '')));
        $captchaSecret = trim((string) ($data['captcha_secret'] ?? ''));
        if ($captchaSecret !== '') {
            $this->rt->config->secrets()->put(['captcha_secret' => $captchaSecret]);
        }
        if (isset($data['db_driver'])) {
            (new DatabaseConfigWriter($this->rt->config))->save([
                'driver' => (string) $data['db_driver'],
                'sqlite_path' => $data['db_sqlite_path'] ?? null,
                'host' => (string) ($data['db_host'] ?? ''),
                'port' => $data['db_port'] ?? 3306,
                'database' => (string) ($data['db_database'] ?? ''),
                'user' => (string) ($data['db_user'] ?? ''),
                'password' => (string) ($data['db_password'] ?? ''),
            ]);
        }
        $this->flash('success', $this->rt->translations()->get('saved', $locale));
        return redirect($response, '/admin/settings?lang=' . rawurlencode($locale));
    }

    // ---- Password -----------------------------------------------------------

    public function passwordForm(Request $request, Response $response): Response
    {
        return $this->render($request, 'password', ['error' => null], 'change_password');
    }

    public function passwordSave(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();
        $current = (string) ($data['current_password'] ?? '');
        $new = (string) ($data['new_password'] ?? '');
        $confirm = (string) ($data['confirm_password'] ?? '');
        try {
            $this->rt->auth()->changePassword((int) $this->rt->auth()->userId(), $current, $new, $confirm);
        } catch (ValidationException $e) {
            return $this->render($request, 'password', ['error' => $e->getMessage()], 'change_password', 422);
        }
        $this->flash('success', $this->rt->translations()->get('password_changed', $this->rt->localeFromRequest($request)));
        return redirect($response, '/admin/password?lang=' . rawurlencode($this->rt->localeFromRequest($request)));
    }
}
