<?php

declare(strict_types=1);

namespace BlogCms;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Psr7\Response as SlimResponse;
use Slim\Psr7\Stream;

class PublicController
{
    public function __construct(private readonly Runtime $rt)
    {
    }

    /**
     * Build the layout/chrome data shared by every public page. Missing/undefined
     * keys in error pages fall back in the templates so errors can render even
     * when the database is unavailable.
     *
     * @return array<string, mixed>
     */
    private function shellVars(Request $request, string $locale): array
    {
        $settings = $this->rt->settings();
        $logo = trim($settings->get('logo_filename', ''));
        return [
            'locale' => $locale,
            'tree' => $this->rt->categories()->tree(),
            'pages' => $this->rt->pages()->inMenu(),
            'menuArticles' => $this->rt->articles()->inMenu(),
            'settings' => $settings->all(),
            'logoUrl' => $logo === '' ? '' : '/site/logo?v=' . rawurlencode($logo),
            'header_html' => $settings->get('header_html', ''),
            'footer_html' => $settings->get('footer_html', ''),
            'sitemap_in_menu' => Settings::bool($settings->get('sitemap_in_menu', '1')),
            'downloads_in_menu' => Settings::bool($settings->get('downloads_in_menu', '1')),
            'currentPath' => $request->getUri()->getPath(),
        ];
    }

    /** @param array<string, mixed> $vars */
    private function renderPublic(Request $request, string $template, array $vars, string $locale, int $status = 200): Response
    {
        $shell = $this->shellVars($request, $locale);
        $all = array_merge($shell, $vars, ['locale' => $locale]);
        $title = (string) ($all['title'] ?? $this->rt->translations()->get('site_title', $locale));
        $html = $this->rt->view()->publicPage(
            $template,
            $all,
            $locale,
            $this->rt->pageTheme(),
            $title,
            $this->rt->wantsPartial($request)
        );
        return $this->rt->htmlResponse($html, $status);
    }

    public function home(Request $request, Response $response): Response
    {
        $locale = $this->rt->localeFromRequest($request);
        $perPage = $this->rt->itemsPerPage();
        $total = $this->rt->articles()->count();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min((int) ($request->getQueryParams()['page'] ?? '1'), $totalPages));
        $articles = $this->rt->articles()->latest($perPage, ($page - 1) * $perPage);
        $featured = $page === 1 ? ($articles[0] ?? null) : null;
        $cards = $featured !== null ? array_slice($articles, 1) : $articles;
        $featuredPosts = $this->rt->articles()->latest(5);
        $vars = [
            'articles' => $articles,
            'featured' => $featured,
            'cards' => $cards,
            'featuredPosts' => $featuredPosts,
            'page' => $page,
            'totalPages' => $totalPages,
            'pageUrl' => static fn (int $p): string => '/?lang=' . rawurlencode($locale) . ($p > 1 ? '&page=' . $p : ''),
            'title' => $this->rt->translations()->get('site_title', $locale),
        ];
        return $this->renderPublic($request, 'home', $vars, $locale);
    }

    public function category(Request $request, Response $response, array $args): Response
    {
        $locale = $this->rt->localeFromRequest($request);
        $cat = $this->rt->categories()->findBySlug((string) $args['slug']);
        if ($cat === null) {
            throw new NotFoundException($this->rt->translations()->get('category_not_found', $locale));
        }
        $id = (int) $cat['id'];
        $perPage = $this->rt->itemsPerPage();
        $total = $this->rt->articles()->countByCategory($id);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min((int) ($request->getQueryParams()['page'] ?? '1'), $totalPages));
        $vars = [
            'category' => $cat,
            'breadcrumbs' => $this->rt->categories()->breadcrumbs($id),
            'children' => $this->rt->categories()->children($id),
            'articles' => $this->rt->articles()->byCategoryPaginated($id, $perPage, ($page - 1) * $perPage),
            'page' => $page,
            'totalPages' => $totalPages,
            'pageUrl' => static fn (int $p): string => '/category/' . rawurlencode((string) $cat['slug']) . '?lang=' . rawurlencode($locale) . ($p > 1 ? '&page=' . $p : ''),
            'title' => (string) $cat['name'],
        ];
        return $this->renderPublic($request, 'category', $vars, $locale);
    }

    /** @return array<string, mixed> */
    private function articleVars(Request $request, array $article, string $locale): array
    {
        $cat = $this->rt->categories()->find((int) $article['category_id']);
        $crumbs = $cat !== null ? $this->rt->categories()->breadcrumbs((int) $cat['id']) : [];
        return [
            'article' => $article,
            'category' => $cat,
            'breadcrumbs' => $crumbs,
            'comments' => $this->rt->comments()->forArticle((int) $article['id']),
            'captcha_provider' => $this->rt->settings()->get('captcha_provider'),
            'captcha_site_key' => $this->rt->settings()->get('captcha_site_key'),
            'comment_error' => null,
            'comment_old' => ['author_name' => '', 'author_email' => '', 'body' => ''],
            'title' => (string) $article['title'],
        ];
    }

    public function article(Request $request, Response $response, array $args): Response
    {
        $locale = $this->rt->localeFromRequest($request);
        $article = $this->rt->articles()->findBySlug((string) $args['slug']);
        if ($article === null) {
            throw new NotFoundException($this->rt->translations()->get('article_not_found', $locale));
        }
        return $this->renderPublic($request, 'article', $this->articleVars($request, $article, $locale), $locale);
    }

    public function page(Request $request, Response $response, array $args): Response
    {
        $locale = $this->rt->localeFromRequest($request);
        $page = $this->rt->pages()->findBySlug((string) $args['slug']);
        if ($page === null) {
            throw new NotFoundException($this->rt->translations()->get('page_not_found', $locale));
        }
        $vars = [
            'page' => $page,
            'title' => (string) $page['title'],
        ];
        return $this->renderPublic($request, 'page', $vars, $locale);
    }

    public function search(Request $request, Response $response): Response
    {
        $locale = $this->rt->localeFromRequest($request);
        $query = $request->getQueryParams();
        $q = trim((string) (is_string($query['q'] ?? null) ? $query['q'] : ''));
        $perPage = $this->rt->itemsPerPage();
        $total = $q === '' ? 0 : $this->rt->articles()->count($q);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min((int) ($query['page'] ?? '1'), $totalPages));
        $vars = [
            'q' => $q,
            'articles' => $q === '' ? [] : $this->rt->articles()->paginated($q, $perPage, ($page - 1) * $perPage),
            'pages' => $q === '' ? [] : $this->rt->pages()->search($q),
            'categories' => $q === '' ? [] : $this->rt->categories()->search($q),
            'page' => $page,
            'totalPages' => $totalPages,
            'pageUrl' => static fn (int $p): string => '/search?lang=' . rawurlencode($locale) . '&q=' . rawurlencode($q) . ($p > 1 ? '&page=' . $p : ''),
            'title' => $this->rt->translations()->get('search', $locale),
        ];
        return $this->renderPublic($request, 'search', $vars, $locale);
    }

    public function sitemap(Request $request, Response $response): Response
    {
        $locale = $this->rt->localeFromRequest($request);
        $vars = [
            'categories' => $this->rt->categories()->tree(),
            'articles' => $this->rt->articles()->all(),
            'allPages' => $this->rt->pages()->all(),
            'downloads' => $this->rt->downloads()->all(),
            'title' => $this->rt->translations()->get('sitemap', $locale),
        ];
        return $this->renderPublic($request, 'sitemap', $vars, $locale);
    }

    public function sitemapXml(Request $request, Response $response): Response
    {
        $uri = $request->getUri();
        $base = $uri->getScheme() . '://' . $uri->getHost() . ($uri->getPort() !== null ? ':' . $uri->getPort() : '');
        $urls = [['loc' => $base . '/']];
        foreach ($this->rt->categories()->all() as $cat) {
            $urls[] = ['loc' => $base . '/category/' . rawurlencode((string) $cat['slug'])];
        }
        foreach ($this->rt->pages()->all() as $page) {
            $urls[] = ['loc' => $base . '/page/' . rawurlencode((string) $page['slug'])];
        }
        foreach ($this->rt->articles()->all() as $article) {
            $urls[] = [
                'loc' => $base . '/article/' . rawurlencode((string) $article['slug']),
                'lastmod' => ArticleRepository::normalizeDatetime((string) ($article['updated_at'] ?? '')),
            ];
        }
        $urls[] = ['loc' => $base . '/sitemap'];
        $urls[] = ['loc' => $base . '/downloads'];
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            $xml .= '  <url><loc>' . e($u['loc']) . '</loc>';
            if (!empty($u['lastmod'])) {
                $xml .= '<lastmod>' . e(str_replace(' ', 'T', $u['lastmod']) . 'Z') . '</lastmod>';
            }
            $xml .= "</url>\n";
        }
        $xml .= '</urlset>';
        $res = new SlimResponse();
        $res->getBody()->write($xml);
        return $res->withHeader('Content-Type', 'application/xml; charset=utf-8');
    }

    public function downloads(Request $request, Response $response): Response
    {
        $locale = $this->rt->localeFromRequest($request);
        $vars = [
            'downloads' => $this->rt->downloads()->all(),
            'title' => $this->rt->translations()->get('downloads', $locale),
        ];
        return $this->renderPublic($request, 'downloads', $vars, $locale);
    }

    public function downloadFile(Request $request, Response $response, array $args): Response
    {
        $locale = $this->rt->localeFromRequest($request);
        $download = $this->rt->downloads()->find((int) $args['id']);
        if ($download === null) {
            throw new NotFoundException($this->rt->translations()->get('download_not_found', $locale));
        }
        $filename = basename((string) $download['filename']);
        $path = $this->rt->config->downloadsDir() . '/' . $filename;
        if ($filename === '' || !is_file($path)) {
            throw new NotFoundException($this->rt->translations()->get('download_not_found', $locale));
        }
        $original = str_replace(["\r", "\n", '"'], '', (string) $download['original_name']);
        if ($original === '') {
            $original = $filename;
        }
        $stream = new Stream(fopen($path, 'rb'));
        $res = new SlimResponse();
        $res = $res->withBody($stream)
            ->withHeader('Content-Type', (string) ($download['mime'] ?: 'application/octet-stream'))
            ->withHeader('Content-Length', (string) filesize($path))
            ->withHeader('Content-Disposition', 'attachment; filename="' . $original . '"; filename*=UTF-8\'\'' . rawurlencode($original));
        return $res;
    }

    public function logo(Request $request, Response $response): Response
    {
        $filename = basename(trim($this->rt->settings()->get('logo_filename', '')));
        $path = $this->rt->config->uploadsDir() . '/' . $filename;
        if ($filename === '' || !is_file($path)) {
            $fallback = $this->rt->config->root . '/public/assets/favicon.svg';
            if (!is_file($fallback)) {
                throw new NotFoundException('Logo not found.');
            }
            $res = new SlimResponse();
            $res->getBody()->write((string) file_get_contents($fallback));
            return $res->withHeader('Content-Type', 'image/svg+xml');
        }
        $info = @getimagesize($path);
        $mime = is_array($info) && isset($info['mime']) ? (string) $info['mime'] : 'application/octet-stream';
        $res = new SlimResponse();
        $res->getBody()->write((string) file_get_contents($path));
        return $res->withHeader('Content-Type', $mime)->withHeader('Cache-Control', 'public, max-age=3600');
    }

    public function comment(Request $request, Response $response, array $args): Response
    {
        $locale = $this->rt->localeFromRequest($request);
        $article = $this->rt->articles()->findBySlug((string) $args['slug']);
        if ($article === null) {
            throw new NotFoundException($this->rt->translations()->get('article_not_found', $locale));
        }
        $data = (array) $request->getParsedBody();
        $author = trim((string) ($data['author_name'] ?? ''));
        $email = trim((string) ($data['author_email'] ?? ''));
        $body = trim((string) ($data['body'] ?? ''));
        $token = trim((string) ($data['h-captcha-response'] ?? ''));

        $error = null;
        $t = $this->rt->translations();
        if ($author === '') {
            $error = $t->get('comment_name_required', $locale);
        } elseif (mb_strlen($author) > 100) {
            $error = $t->get('comment_name_too_long', $locale);
        } elseif ($email !== '' && (mb_strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false)) {
            $error = $t->get('comment_email_invalid', $locale);
        } elseif ($body === '') {
            $error = $t->get('comment_body_required', $locale);
        } elseif (mb_strlen($body) > 5000) {
            $error = $t->get('comment_body_too_long', $locale);
        }
        if ($error === null) {
            $verifier = $this->rt->captchaVerifier();
            $ip = (string) ($request->getServerParams()['REMOTE_ADDR'] ?? '');
            if ($verifier === null || !$verifier->verify($token, $ip)) {
                $error = $t->get('comment_captcha_failed', $locale);
            }
        }
        if ($error !== null) {
            $vars = $this->articleVars($request, $article, $locale);
            $vars['comment_error'] = $error;
            $vars['comment_old'] = ['author_name' => $author, 'author_email' => $email, 'body' => $body];
            return $this->renderPublic($request, 'article', $vars, $locale, 422);
        }

        $this->rt->comments()->create((int) $article['id'], $author, $email === '' ? null : $email, $body);
        $redirect = '/article/' . rawurlencode((string) $article['slug']) . '?lang=' . rawurlencode($locale);
        return redirect($response, $redirect, 303);
    }
}
