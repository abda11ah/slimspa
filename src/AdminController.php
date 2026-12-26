<?php

declare(strict_types=1);

namespace Fulguleaf;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Message\UploadedFileInterface;
use Slim\Psr7\Response as SlimResponse;

class AdminController
{
    private const MAX_LOGO_BYTES = 2 * 1024 * 1024;
    private const MAX_DOWNLOAD_BYTES = 20 * 1024 * 1024;
    private const MAX_IMAGE_BYTES = 10 * 1024 * 1024;

    public function __construct(private readonly Runtime $rt)
    {
    }

    private function flash(string $type, string $message): void
    {
        $_SESSION['flash'][$type] = $message;
    }

    /** @param array<string, mixed> $data */
    private function jsonResponse(array $data, int $status = 200): Response
    {
        $res = new SlimResponse();
        $res->getBody()->write((string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return $res->withHeader('Content-Type', 'application/json; charset=utf-8')->withStatus($status);
    }

    /**
     * AJAX slug suggestion used by new article/page/category forms on title blur.
     * Returns a unique, normalised slug for the given title and content type.
     */
    public function slugAutocomplete(Request $request, Response $response): Response
    {
        $query = $request->getQueryParams();
        $title = trim((string) (is_string($query['title'] ?? null) ? $query['title'] : ''));
        $type = (string) (is_string($query['type'] ?? null) ? $query['type'] : '');
        if (!in_array($type, ['article', 'page', 'category'], true)) {
            return $this->jsonResponse(['slug' => '', 'error' => 'invalid_type'], 400);
        }
        if ($title === '') {
            return $this->jsonResponse(['slug' => '']);
        }
        try {
            if ($type === 'article') {
                $repo = $this->rt->articles();
                $slug = Slug::resolve('', $title, fn (string $s): bool => $repo->slugExists($s));
            } elseif ($type === 'page') {
                $repo = $this->rt->pages();
                $slug = Slug::resolve('', $title, fn (string $s): bool => $repo->slugExists($s));
            } else {
                $repo = $this->rt->categories();
                $slug = Slug::resolve('', $title, fn (string $s): bool => $repo->slugExists($s));
            }
        } catch (ValidationException $e) {
            return $this->jsonResponse(['slug' => '', 'error' => $e->getMessage()], 422);
        }
        return $this->jsonResponse(['slug' => $slug]);
    }

    /**
     * AJAX image upload for the Trix "insert image" toolbar button. Stores
     * validated raster images under storage/uploads and returns their URL so
     * Trix can attach them and persist them in the rendered article/page HTML.
     */
    public function uploadTrixImage(Request $request, Response $response): Response
    {
        $locale = $this->rt->localeFromRequest($request);
        $t = $this->rt->translations();
        $file = $this->uploadedFile($request, 'file');
        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return $this->jsonResponse(['error' => $t->get('file_required', $locale)], 422);
        }
        if ($file->getError() !== UPLOAD_ERR_OK) {
            return $this->jsonResponse(['error' => $t->get('upload_failed', $locale)], 422);
        }
        $size = (int) $file->getSize();
        if ($size <= 0 || $size > self::MAX_IMAGE_BYTES) {
            return $this->jsonResponse(['error' => $t->get('file_too_large', $locale)], 422);
        }
        $tmp = $file->getStream()->getMetadata('uri');
        $info = is_string($tmp) && is_file($tmp) ? @getimagesize($tmp) : false;
        $types = [
            IMAGETYPE_JPEG => ['jpg', 'image/jpeg'],
            IMAGETYPE_PNG => ['png', 'image/png'],
            IMAGETYPE_GIF => ['gif', 'image/gif'],
            IMAGETYPE_WEBP => ['webp', 'image/webp'],
        ];
        $imageType = is_array($info) ? (int) ($info[2] ?? 0) : 0;
        if (!isset($types[$imageType])) {
            return $this->jsonResponse(['error' => $t->get('trix_image_invalid', $locale)], 422);
        }
        $dir = $this->rt->config->uploadsDir();
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            return $this->jsonResponse(['error' => $t->get('upload_failed', $locale)], 422);
        }
        $filename = 'trix-' . bin2hex(random_bytes(12)) . '.' . $types[$imageType][0];
        try {
            $file->moveTo($dir . '/' . $filename);
        } catch (\Throwable) {
            return $this->jsonResponse(['error' => $t->get('upload_failed', $locale)], 422);
        }
        @chmod($dir . '/' . $filename, 0640);
        $url = '/media/' . $filename;
        return $this->jsonResponse([
            'url' => $url,
            'href' => $url,
            'filename' => $filename,
            'content_type' => $types[$imageType][1],
            'size' => $size,
        ]);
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
        $vars['currentQuery'] = $request->getQueryParams();
        $vars['theme'] = $this->rt->pageTheme();
        $vars['admin'] = $this->rt->auth()->user();
        $vars['flash'] = $this->takeFlash();
        $vars['settings'] = $settings->all();
        $vars['mobile_menu_position'] = Settings::mobileMenuPosition($settings->get('mobile_menu_position'));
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
        $locale = $this->rt->localeFromRequest($request);
        $data = (array) $request->getParsedBody();
        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $ip = (string) ($request->getServerParams()['REMOTE_ADDR'] ?? '127.0.0.1');
        $settings = $this->rt->settings();
        if (Settings::bool($settings->get('login_captcha_enabled', '0'))) {
            $token = trim((string) ($data['h-captcha-response'] ?? ''));
            $verifier = $this->rt->captchaVerifier();
            if ($verifier === null || !$verifier->verify($token, $ip)) {
                return $this->render($request, 'login', [
                    'error' => $this->rt->translations()->get('captcha_failed', $locale),
                    'username' => $username,
                ], 'login_title', 422);
            }
        }
        $result = $this->rt->auth()->attempt($username, $password, $ip);
        if ($result === 'locked') {
            return $this->render($request, 'login', [
                'error' => $this->rt->translations()->get('too_many_attempts', $locale),
                'username' => $username,
            ], 'login_title', 429);
        }
        if ($result !== 'ok') {
            return $this->render($request, 'login', [
                'error' => $this->rt->translations()->get('invalid_credentials', $locale),
                'username' => $username,
            ], 'login_title', 401);
        }
        return redirect($response, '/admin?lang=' . rawurlencode($locale));
    }

    public function logout(Request $request, Response $response): Response
    {
        $locale = $this->rt->localeFromRequest($request);
        $this->rt->auth()->logout();
        return redirect($response, '/?lang=' . rawurlencode($locale));
    }

    public function dashboard(Request $request, Response $response): Response
    {
        $db = $this->rt->db();
        $counts = [
            'categories' => (int) ($db->fetchOne('SELECT COUNT(*) AS c FROM categories')['c'] ?? 0),
            'articles' => (int) ($db->fetchOne('SELECT COUNT(*) AS c FROM articles')['c'] ?? 0),
            'pages' => (int) ($db->fetchOne('SELECT COUNT(*) AS c FROM pages')['c'] ?? 0),
            'downloads' => (int) ($db->fetchOne('SELECT COUNT(*) AS c FROM downloads')['c'] ?? 0),
            'comments' => (int) ($db->fetchOne('SELECT COUNT(*) AS c FROM comments')['c'] ?? 0),
        ];
        return $this->render($request, 'dashboard', ['counts' => $counts], 'dashboard');
    }

    // ---- Categories ---------------------------------------------------------

    public function categories(Request $request, Response $response): Response
    {
        $locale = $this->rt->localeFromRequest($request);
        $perPage = $this->rt->itemsPerPage();
        $query = $request->getQueryParams();
        $q = trim((string) (is_string($query['q'] ?? null) ? $query['q'] : ''));
        $total = $this->rt->categories()->count($q);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min((int) ($query['page'] ?? '1'), $totalPages));
        $vars = [
            'tree' => $this->rt->categories()->tree(),
            'items' => $this->rt->categories()->paginated($q, $perPage, ($page - 1) * $perPage),
            'q' => $q,
            'page' => $page,
            'totalPages' => $totalPages,
            'pageUrl' => static fn (int $p): string => '/admin/categories?lang=' . rawurlencode($locale) . '&q=' . rawurlencode($q) . ($p > 1 ? '&page=' . $p : ''),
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
        $locale = $this->rt->localeFromRequest($request);
        $perPage = $this->rt->itemsPerPage();
        $query = $request->getQueryParams();
        $q = trim((string) (is_string($query['q'] ?? null) ? $query['q'] : ''));
        $total = $this->rt->articles()->count($q);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min((int) ($query['page'] ?? '1'), $totalPages));
        $vars = [
            'articles' => $this->rt->articles()->paginated($q, $perPage, ($page - 1) * $perPage),
            'q' => $q,
            'page' => $page,
            'totalPages' => $totalPages,
            'pageUrl' => static fn (int $p): string => '/admin/articles?lang=' . rawurlencode($locale) . '&q=' . rawurlencode($q) . ($p > 1 ? '&page=' . $p : ''),
        ];
        return $this->render($request, 'articles', $vars, 'manage_articles');
    }

    public function articleNew(Request $request, Response $response): Response
    {
        $vars = [
            'article' => null,
            'categories' => $this->rt->categories()->all(),
            'error' => null,
            'old' => [
                'title' => '',
                'slug' => '',
                'category_id' => '',
                'body_html' => '',
                'in_menu' => 0,
                'published_at' => gmdate('Y-m-d\TH:i'),
            ],
        ];
        return $this->render($request, 'article_form', $vars, 'new_article', 200, true);
    }

    /** @return array{title: string, slug: string, category_id: int, body: string, in_menu: bool, published_at: string} */
    private function articleInput(Request $request): array
    {
        $data = (array) $request->getParsedBody();
        return [
            'title' => trim((string) ($data['title'] ?? '')),
            'slug' => trim((string) ($data['slug'] ?? '')),
            'category_id' => (int) ($data['category_id'] ?? 0),
            'body' => (string) ($data['body'] ?? ''),
            'in_menu' => Settings::bool((string) ($data['in_menu'] ?? '0')),
            'published_at' => trim((string) ($data['published_at'] ?? '')),
        ];
    }

    public function articleCreate(Request $request, Response $response): Response
    {
        $locale = $this->rt->localeFromRequest($request);
        $in = $this->articleInput($request);
        $old = [
            'title' => $in['title'], 'slug' => $in['slug'], 'category_id' => $in['category_id'] ?: '',
            'body_html' => $in['body'], 'in_menu' => $in['in_menu'] ? 1 : 0, 'published_at' => $in['published_at'],
        ];
        try {
            if ($in['title'] === '') {
                throw new ValidationException($this->rt->translations()->get('title_required', $locale));
            }
            if ($this->rt->categories()->find($in['category_id']) === null) {
                throw new ValidationException($this->rt->translations()->get('category_required', $locale));
            }
            $repo = $this->rt->articles();
            $slug = Slug::resolve($in['slug'], $in['title'], fn (string $s): bool => $repo->slugExists($s));
            $repo->create($in['category_id'], $in['title'], $slug, RichText::sanitize($in['body']), $in['in_menu'], $in['published_at']);
        } catch (ValidationException $e) {
            $vars = ['article' => null, 'categories' => $this->rt->categories()->all(), 'error' => $e->getMessage(), 'old' => $old];
            return $this->render($request, 'article_form', $vars, 'new_article', 422, true);
        }
        $this->flash('success', $this->rt->translations()->get('saved', $locale));
        return redirect($response, '/admin/articles?lang=' . rawurlencode($locale));
    }

    public function articleEdit(Request $request, Response $response, array $args): Response
    {
        $article = $this->rt->articles()->find((int) $args['id']);
        if ($article === null) {
            throw new NotFoundException($this->rt->translations()->get('article_not_found', $this->rt->localeFromRequest($request)));
        }
        $old = $article;
        $old['published_at'] = isset($article['published_at']) && $article['published_at'] !== null && $article['published_at'] !== ''
            ? str_replace(' ', 'T', substr((string) $article['published_at'], 0, 16))
            : '';
        $vars = [
            'article' => $article,
            'categories' => $this->rt->categories()->all(),
            'error' => null,
            'old' => $old,
        ];
        return $this->render($request, 'article_form', $vars, 'edit_article', 200, true);
    }

    public function articleUpdate(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        $locale = $this->rt->localeFromRequest($request);
        $article = $this->rt->articles()->find($id);
        if ($article === null) {
            throw new NotFoundException($this->rt->translations()->get('article_not_found', $locale));
        }
        $in = $this->articleInput($request);
        $old = [
            'id' => $id, 'title' => $in['title'], 'slug' => $in['slug'], 'category_id' => $in['category_id'] ?: '',
            'body_html' => $in['body'], 'in_menu' => $in['in_menu'] ? 1 : 0, 'published_at' => $in['published_at'],
        ];
        try {
            if ($in['title'] === '') {
                throw new ValidationException($this->rt->translations()->get('title_required', $locale));
            }
            if ($this->rt->categories()->find($in['category_id']) === null) {
                throw new ValidationException($this->rt->translations()->get('category_required', $locale));
            }
            $repo = $this->rt->articles();
            $finalSlug = Slug::resolve($in['slug'], $in['title'], fn (string $s): bool => $repo->slugExists($s, $id));
            if ($in['slug'] !== '' && Slug::normalize($in['slug']) === (string) $article['slug']) {
                $finalSlug = (string) $article['slug'];
            }
            $repo->update($id, $in['category_id'], $in['title'], $finalSlug, RichText::sanitize($in['body']), $in['in_menu'], $in['published_at']);
        } catch (ValidationException $e) {
            $vars = [
                'article' => $article,
                'categories' => $this->rt->categories()->all(),
                'error' => $e->getMessage(),
                'old' => $old,
            ];
            return $this->render($request, 'article_form', $vars, 'edit_article', 422, true);
        }
        $this->flash('success', $this->rt->translations()->get('saved', $locale));
        return redirect($response, '/admin/articles?lang=' . rawurlencode($locale));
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

    // ---- Pages --------------------------------------------------------------

    public function pages(Request $request, Response $response): Response
    {
        $locale = $this->rt->localeFromRequest($request);
        $perPage = $this->rt->itemsPerPage();
        $query = $request->getQueryParams();
        $q = trim((string) (is_string($query['q'] ?? null) ? $query['q'] : ''));
        $total = $this->rt->pages()->count($q);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min((int) ($query['page'] ?? '1'), $totalPages));
        $vars = [
            'items' => $this->rt->pages()->paginated($q, $perPage, ($page - 1) * $perPage),
            'q' => $q,
            'page' => $page,
            'totalPages' => $totalPages,
            'pageUrl' => static fn (int $p): string => '/admin/pages?lang=' . rawurlencode($locale) . '&q=' . rawurlencode($q) . ($p > 1 ? '&page=' . $p : ''),
        ];
        return $this->render($request, 'pages', $vars, 'manage_pages');
    }

    public function pageNew(Request $request, Response $response): Response
    {
        $vars = [
            'page' => null,
            'error' => null,
            'old' => ['title' => '', 'slug' => '', 'body_html' => '', 'in_menu' => 1],
        ];
        return $this->render($request, 'page_form', $vars, 'new_page', 200, true);
    }

    /** @return array{title: string, slug: string, body: string, in_menu: bool} */
    private function pageInput(Request $request): array
    {
        $data = (array) $request->getParsedBody();
        return [
            'title' => trim((string) ($data['title'] ?? '')),
            'slug' => trim((string) ($data['slug'] ?? '')),
            'body' => (string) ($data['body'] ?? ''),
            'in_menu' => Settings::bool((string) ($data['in_menu'] ?? '0')),
        ];
    }

    public function pageCreate(Request $request, Response $response): Response
    {
        $locale = $this->rt->localeFromRequest($request);
        $in = $this->pageInput($request);
        $old = ['title' => $in['title'], 'slug' => $in['slug'], 'body_html' => $in['body'], 'in_menu' => $in['in_menu'] ? 1 : 0];
        try {
            if ($in['title'] === '') {
                throw new ValidationException($this->rt->translations()->get('title_required', $locale));
            }
            $repo = $this->rt->pages();
            $slug = Slug::resolve($in['slug'], $in['title'], fn (string $s): bool => $repo->slugExists($s));
            $repo->create($in['title'], $slug, RichText::sanitize($in['body']), $in['in_menu']);
        } catch (ValidationException $e) {
            $vars = ['page' => null, 'error' => $e->getMessage(), 'old' => $old];
            return $this->render($request, 'page_form', $vars, 'new_page', 422, true);
        }
        $this->flash('success', $this->rt->translations()->get('saved', $locale));
        return redirect($response, '/admin/pages?lang=' . rawurlencode($locale));
    }

    public function pageEdit(Request $request, Response $response, array $args): Response
    {
        $page = $this->rt->pages()->find((int) $args['id']);
        if ($page === null) {
            throw new NotFoundException($this->rt->translations()->get('page_not_found', $this->rt->localeFromRequest($request)));
        }
        $old = $page;
        $old['body_html'] = $page['body_html'] ?? '';
        $vars = ['page' => $page, 'error' => null, 'old' => $old];
        return $this->render($request, 'page_form', $vars, 'edit_page', 200, true);
    }

    public function pageUpdate(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        $locale = $this->rt->localeFromRequest($request);
        $page = $this->rt->pages()->find($id);
        if ($page === null) {
            throw new NotFoundException($this->rt->translations()->get('page_not_found', $locale));
        }
        $in = $this->pageInput($request);
        $old = ['id' => $id, 'title' => $in['title'], 'slug' => $in['slug'], 'body_html' => $in['body'], 'in_menu' => $in['in_menu'] ? 1 : 0];
        try {
            if ($in['title'] === '') {
                throw new ValidationException($this->rt->translations()->get('title_required', $locale));
            }
            $repo = $this->rt->pages();
            $finalSlug = Slug::resolve($in['slug'], $in['title'], fn (string $s): bool => $repo->slugExists($s, $id));
            if ($in['slug'] !== '' && Slug::normalize($in['slug']) === (string) $page['slug']) {
                $finalSlug = (string) $page['slug'];
            }
            $repo->update($id, $in['title'], $finalSlug, RichText::sanitize($in['body']), $in['in_menu']);
        } catch (ValidationException $e) {
            $vars = ['page' => $page, 'error' => $e->getMessage(), 'old' => $old];
            return $this->render($request, 'page_form', $vars, 'edit_page', 422, true);
        }
        $this->flash('success', $this->rt->translations()->get('saved', $locale));
        return redirect($response, '/admin/pages?lang=' . rawurlencode($locale));
    }

    public function pageDelete(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        $page = $this->rt->pages()->find($id);
        if ($page === null) {
            throw new NotFoundException($this->rt->translations()->get('page_not_found', $this->rt->localeFromRequest($request)));
        }
        $this->rt->pages()->delete($id);
        $this->deleteLinkedMedia((string) ($page['body_html'] ?? ''));
        $this->flash('success', $this->rt->translations()->get('deleted', $this->rt->localeFromRequest($request)));
        return redirect($response, '/admin/pages?lang=' . rawurlencode($this->rt->localeFromRequest($request)));
    }

    /**
     * Remove uploaded Trix images referenced by a deleted page from
     * storage/uploads (only files following our generated trix-* pattern).
     */
    private function deleteLinkedMedia(string $html): void
    {
        if ($html === '' || !preg_match_all('~/media/(trix-[a-f0-9]{24}\.(?:jpe?g|png|gif|webp))~i', $html, $matches)) {
            return;
        }
        foreach (array_unique($matches[1]) as $filename) {
            if (!preg_match('/^trix-[a-f0-9]{24}\.(?:jpe?g|png|gif|webp)$/i', $filename)) {
                continue;
            }
            $path = $this->rt->config->uploadsDir() . '/' . $filename;
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    // ---- Downloads ----------------------------------------------------------

    /** @return array{filename: string, original_name: string, mime: string, size: int} */
    private function storeDownloadUpload(UploadedFileInterface $file, string $locale): array
    {
        if ($file->getError() !== UPLOAD_ERR_OK) {
            throw new ValidationException($this->rt->translations()->get('file_required', $locale));
        }
        $size = (int) $file->getSize();
        if ($size <= 0 || $size > self::MAX_DOWNLOAD_BYTES) {
            throw new ValidationException($this->rt->translations()->get('file_too_large', $locale));
        }
        $original = basename(str_replace('\\', '/', (string) $file->getClientFilename()));
        $original = trim((string) preg_replace('/[\x00-\x1F\x7F"]+/', '', $original));
        if ($original === '') {
            $original = 'download.bin';
        }
        if (mb_strlen($original) > 180) {
            $original = mb_substr($original, 0, 180);
        }
        $ext = strtolower((string) pathinfo($original, PATHINFO_EXTENSION));
        if (!preg_match('/^[a-z0-9]{1,10}$/', $ext)) {
            $ext = 'bin';
        }
        $dir = $this->rt->config->downloadsDir();
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new ValidationException($this->rt->translations()->get('upload_failed', $locale));
        }
        $stored = 'file-' . bin2hex(random_bytes(12)) . '.' . $ext;
        $target = $dir . '/' . $stored;
        try {
            $file->moveTo($target);
        } catch (\Throwable) {
            throw new ValidationException($this->rt->translations()->get('upload_failed', $locale));
        }
        @chmod($target, 0640);
        $mime = 'application/octet-stream';
        if (function_exists('finfo_open')) {
            $fi = finfo_open(FILEINFO_MIME_TYPE);
            if ($fi !== false) {
                $detected = finfo_file($fi, $target);
                if (is_string($detected) && $detected !== '') {
                    $mime = $detected;
                }
            }
        }
        return ['filename' => $stored, 'original_name' => $original, 'mime' => $mime, 'size' => $size];
    }

    public function downloads(Request $request, Response $response): Response
    {
        $locale = $this->rt->localeFromRequest($request);
        $perPage = $this->rt->itemsPerPage();
        $query = $request->getQueryParams();
        $q = trim((string) (is_string($query['q'] ?? null) ? $query['q'] : ''));
        $total = $this->rt->downloads()->count($q);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min((int) ($query['page'] ?? '1'), $totalPages));
        $vars = [
            'items' => $this->rt->downloads()->paginated($q, $perPage, ($page - 1) * $perPage),
            'q' => $q,
            'page' => $page,
            'totalPages' => $totalPages,
            'pageUrl' => static fn (int $p): string => '/admin/downloads?lang=' . rawurlencode($locale) . '&q=' . rawurlencode($q) . ($p > 1 ? '&page=' . $p : ''),
        ];
        return $this->render($request, 'downloads', $vars, 'manage_downloads');
    }

    public function downloadNew(Request $request, Response $response): Response
    {
        $vars = [
            'download' => null,
            'error' => null,
            'old' => ['title' => '', 'description' => ''],
        ];
        return $this->render($request, 'download_form', $vars, 'new_download');
    }

    /** @return array{title: string, description: string} */
    private function downloadInput(Request $request): array
    {
        $data = (array) $request->getParsedBody();
        return [
            'title' => trim((string) ($data['title'] ?? '')),
            'description' => trim((string) ($data['description'] ?? '')),
        ];
    }

    /** @return UploadedFileInterface|null */
    private function uploadedFile(Request $request, string $name): ?UploadedFileInterface
    {
        $files = $request->getUploadedFiles();
        $file = $files[$name] ?? null;
        if ($file instanceof UploadedFileInterface && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            return $file;
        }
        return null;
    }

    public function downloadCreate(Request $request, Response $response): Response
    {
        $locale = $this->rt->localeFromRequest($request);
        $in = $this->downloadInput($request);
        $old = ['title' => $in['title'], 'description' => $in['description']];
        $stored = null;
        try {
            if ($in['title'] === '') {
                throw new ValidationException($this->rt->translations()->get('title_required', $locale));
            }
            $file = $this->uploadedFile($request, 'file');
            if ($file === null) {
                throw new ValidationException($this->rt->translations()->get('file_required', $locale));
            }
            $stored = $this->storeDownloadUpload($file, $locale);
            $this->rt->downloads()->create(
                $in['title'],
                $in['description'],
                $stored['filename'],
                $stored['original_name'],
                $stored['mime'],
                $stored['size']
            );
        } catch (ValidationException $e) {
            if ($stored !== null) {
                @unlink($this->rt->config->downloadsDir() . '/' . $stored['filename']);
            }
            $vars = ['download' => null, 'error' => $e->getMessage(), 'old' => $old];
            return $this->render($request, 'download_form', $vars, 'new_download', 422);
        }
        $this->flash('success', $this->rt->translations()->get('saved', $locale));
        return redirect($response, '/admin/downloads?lang=' . rawurlencode($locale));
    }

    public function downloadEdit(Request $request, Response $response, array $args): Response
    {
        $download = $this->rt->downloads()->find((int) $args['id']);
        if ($download === null) {
            throw new NotFoundException($this->rt->translations()->get('download_not_found', $this->rt->localeFromRequest($request)));
        }
        $vars = ['download' => $download, 'error' => null, 'old' => $download];
        return $this->render($request, 'download_form', $vars, 'edit_download');
    }

    public function downloadUpdate(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        $locale = $this->rt->localeFromRequest($request);
        $download = $this->rt->downloads()->find($id);
        if ($download === null) {
            throw new NotFoundException($this->rt->translations()->get('download_not_found', $locale));
        }
        $in = $this->downloadInput($request);
        $old = ['id' => $id, 'title' => $in['title'], 'description' => $in['description']];
        $stored = null;
        try {
            if ($in['title'] === '') {
                throw new ValidationException($this->rt->translations()->get('title_required', $locale));
            }
            $file = $this->uploadedFile($request, 'file');
            if ($file !== null) {
                $stored = $this->storeDownloadUpload($file, $locale);
            }
            $this->rt->downloads()->update($id, $in['title'], $in['description']);
            if ($stored !== null) {
                $this->rt->downloads()->setFile($id, $stored['filename'], $stored['original_name'], $stored['mime'], $stored['size']);
                $oldFile = basename((string) $download['filename']);
                if ($oldFile !== '' && $oldFile !== $stored['filename']) {
                    @unlink($this->rt->config->downloadsDir() . '/' . $oldFile);
                }
            }
        } catch (ValidationException $e) {
            if ($stored !== null) {
                @unlink($this->rt->config->downloadsDir() . '/' . $stored['filename']);
            }
            $vars = ['download' => $download, 'error' => $e->getMessage(), 'old' => $old];
            return $this->render($request, 'download_form', $vars, 'edit_download', 422);
        }
        $this->flash('success', $this->rt->translations()->get('saved', $locale));
        return redirect($response, '/admin/downloads?lang=' . rawurlencode($locale));
    }

    public function downloadDelete(Request $request, Response $response, array $args): Response
    {
        $id = (int) $args['id'];
        $download = $this->rt->downloads()->find($id);
        if ($download === null) {
            throw new NotFoundException($this->rt->translations()->get('download_not_found', $this->rt->localeFromRequest($request)));
        }
        $this->rt->downloads()->delete($id);
        $stored = basename((string) $download['filename']);
        if ($stored !== '') {
            @unlink($this->rt->config->downloadsDir() . '/' . $stored);
        }
        $this->flash('success', $this->rt->translations()->get('deleted', $this->rt->localeFromRequest($request)));
        return redirect($response, '/admin/downloads?lang=' . rawurlencode($this->rt->localeFromRequest($request)));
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

    // ---- Settings & password ------------------------------------------------

    /** @return array<string, mixed> */
    private function settingsVars(): array
    {
        $secrets = $this->rt->config->secrets();
        $dbCfg = Database::loadConfig($this->rt->config);
        $dbPasswordSet = ((string) ($dbCfg['password'] ?? '')) !== '';
        unset($dbCfg['password']);
        $settings = $this->rt->settings();
        $logo = basename(trim($settings->get('logo_filename', '')));
        return [
            'themes' => Settings::themes(),
            'captcha_secret_set' => $secrets->has('captcha_secret'),
            'db' => $dbCfg,
            'db_password_set' => $dbPasswordSet,
            'logo_exists' => $logo !== '' && is_file($this->rt->config->uploadsDir() . '/' . $logo),
            'error' => null,
            'password_error' => null,
        ];
    }

    public function settings(Request $request, Response $response): Response
    {
        return $this->render($request, 'settings', $this->settingsVars(), 'settings');
    }

    private function storeLogo(UploadedFileInterface $file, string $locale): string
    {
        if ($file->getError() !== UPLOAD_ERR_OK) {
            throw new ValidationException($this->rt->translations()->get('logo_invalid', $locale));
        }
        if ((int) $file->getSize() > self::MAX_LOGO_BYTES) {
            throw new ValidationException($this->rt->translations()->get('logo_invalid', $locale));
        }
        $tmp = $file->getStream()->getMetadata('uri');
        $info = is_string($tmp) && is_file($tmp) ? @getimagesize($tmp) : false;
        $mimes = [
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_GIF => 'gif',
            IMAGETYPE_WEBP => 'webp',
        ];
        $type = is_array($info) ? (int) ($info[2] ?? 0) : 0;
        if (!isset($mimes[$type])) {
            throw new ValidationException($this->rt->translations()->get('logo_invalid', $locale));
        }
        $dir = $this->rt->config->uploadsDir();
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new ValidationException($this->rt->translations()->get('upload_failed', $locale));
        }
        $filename = 'logo-' . bin2hex(random_bytes(10)) . '.' . $mimes[$type];
        try {
            $file->moveTo($dir . '/' . $filename);
        } catch (\Throwable) {
            throw new ValidationException($this->rt->translations()->get('upload_failed', $locale));
        }
        @chmod($dir . '/' . $filename, 0640);
        return $filename;
    }

    public function settingsSave(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();
        $locale = $this->rt->localeFromRequest($request);
        $settings = $this->rt->settings();
        try {
            $theme = (string) ($data['theme'] ?? 'default');
            if (!in_array($theme, Settings::themes(), true)) {
                throw new ValidationException($this->rt->translations()->get('invalid_theme', $locale));
            }
            if (array_key_exists('items_per_page', $data)) {
                $raw = trim((string) $data['items_per_page']);
                if (!ctype_digit($raw) || (int) $raw < 1 || (int) $raw > 100) {
                    throw new ValidationException($this->rt->translations()->get('items_per_page_invalid', $locale));
                }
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
            if (array_key_exists('login_captcha_enabled', $data)) {
                $settings->set('login_captcha_enabled', Settings::bool((string) $data['login_captcha_enabled']) ? '1' : '0');
            }
            if (array_key_exists('header_html', $data)) {
                $settings->set('header_html', RichText::sanitize((string) $data['header_html']));
            }
            if (array_key_exists('footer_html', $data)) {
                $settings->set('footer_html', RichText::sanitize((string) $data['footer_html']));
            }
            if (array_key_exists('sitemap_in_menu', $data)) {
                $settings->set('sitemap_in_menu', Settings::bool((string) $data['sitemap_in_menu']) ? '1' : '0');
            }
            if (array_key_exists('downloads_in_menu', $data)) {
                $settings->set('downloads_in_menu', Settings::bool((string) $data['downloads_in_menu']) ? '1' : '0');
            }
            if (array_key_exists('items_per_page', $data)) {
                $settings->set('items_per_page', (string) (int) $data['items_per_page']);
            }
            if (array_key_exists('mobile_menu_position', $data)) {
                $position = strtolower(trim((string) $data['mobile_menu_position']));
                if (!in_array($position, ['left', 'right'], true)) {
                    throw new ValidationException($this->rt->translations()->get('invalid_mobile_menu_position', $locale));
                }
                $settings->set('mobile_menu_position', $position);
            }
            $oldLogo = basename(trim($settings->get('logo_filename', '')));
            if (Settings::bool((string) ($data['remove_logo'] ?? '0'))) {
                $settings->set('logo_filename', '');
                if ($oldLogo !== '') {
                    @unlink($this->rt->config->uploadsDir() . '/' . $oldLogo);
                }
                $oldLogo = '';
            }
            $logoFile = $this->uploadedFile($request, 'logo');
            if ($logoFile !== null) {
                $newLogo = $this->storeLogo($logoFile, $locale);
                $settings->set('logo_filename', $newLogo);
                if ($oldLogo !== '' && $oldLogo !== $newLogo) {
                    @unlink($this->rt->config->uploadsDir() . '/' . $oldLogo);
                }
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
        } catch (ValidationException $e) {
            $vars = $this->settingsVars();
            $vars['error'] = $e->getMessage();
            return $this->render($request, 'settings', $vars, 'settings', 422);
        }
        $this->flash('success', $this->rt->translations()->get('saved', $locale));
        return redirect($response, '/admin/settings?lang=' . rawurlencode($locale));
    }

    public function passwordForm(Request $request, Response $response): Response
    {
        return $this->render($request, 'settings', $this->settingsVars(), 'settings');
    }

    public function passwordSave(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();
        $locale = $this->rt->localeFromRequest($request);
        $current = (string) ($data['current_password'] ?? '');
        $new = (string) ($data['new_password'] ?? '');
        $confirm = (string) ($data['confirm_password'] ?? '');
        try {
            $this->rt->auth()->changePassword((int) $this->rt->auth()->userId(), $current, $new, $confirm);
        } catch (ValidationException $e) {
            $vars = $this->settingsVars();
            $vars['password_error'] = $e->getMessage();
            return $this->render($request, 'settings', $vars, 'settings', 422);
        }
        $this->flash('success', $this->rt->translations()->get('password_changed', $locale));
        return redirect($response, '/admin/settings?lang=' . rawurlencode($locale) . '#password');
    }
}
