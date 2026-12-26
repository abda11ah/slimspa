<?php

declare(strict_types=1);

namespace Fulguleaf;

/**
 * Per-request service graph. Built fresh for every HTTP request so no state
 * leaks between FrankenPHP worker requests and database switches take effect.
 */
class Runtime
{
    private bool $dbTried = false;
    private ?Database $db = null;
    private ?DatabaseException $dbError = null;
    private ?Translations $translations = null;

    public function __construct(public readonly Config $config, private readonly ?TranslationCache $cache = null)
    {
    }

    public function db(): Database
    {
        if (!$this->dbTried) {
            $this->dbTried = true;
            try {
                $this->db = Database::connect($this->config);
            } catch (DatabaseException $e) {
                $this->dbError = $e;
            }
        }
        if ($this->dbError !== null) {
            throw $this->dbError;
        }
        assert($this->db !== null);
        return $this->db;
    }

    public function settings(): Settings
    {
        return new Settings($this->db());
    }

    public function auth(): Auth
    {
        return new Auth($this->db(), $this->config);
    }

    public function translations(): Translations
    {
        if ($this->translations === null) {
            $this->translations = Translations::create($this->config, $this->cache);
        }
        return $this->translations;
    }

    public function view(): View
    {
        return new View($this->config->templatesDir(), $this->translations());
    }

    public function categories(): CategoryRepository
    {
        return new CategoryRepository($this->db());
    }

    public function articles(): ArticleRepository
    {
        return new ArticleRepository($this->db());
    }

    public function comments(): CommentRepository
    {
        return new CommentRepository($this->db());
    }

    public function pages(): PageRepository
    {
        return new PageRepository($this->db());
    }

    public function downloads(): DownloadRepository
    {
        return new DownloadRepository($this->db());
    }

    public function itemsPerPage(): int
    {
        return Settings::itemsPerPageValue($this->settings()->get('items_per_page', '6'));
    }

    public function wantsPartial(\Psr\Http\Message\ServerRequestInterface $request): bool
    {
        return wantsPartialRequest(['HTTP_X_REQUESTED_WITH' => $request->getHeaderLine('X-Requested-With')]);
    }

    public function pageTheme(): string
    {
        return Settings::resolveTheme($this->settings()->get('theme', 'default'));
    }

    /**
     * Site chrome data shared by public pages and the error page (menus, logo,
     * header/footer content, menu toggles and current path).
     *
     * @return array<string, mixed>
     */
    public function publicShellVars(\Psr\Http\Message\ServerRequestInterface $request, string $locale): array
    {
        $settings = $this->settings();
        $logo = trim($settings->get('logo_filename', ''));
        return [
            'locale' => $locale,
            'tree' => $this->categories()->tree(),
            'pages' => $this->pages()->inMenu(),
            'menuArticles' => $this->articles()->inMenu(),
            'settings' => $settings->all(),
            'logoUrl' => $logo === '' ? '' : '/site/logo?v=' . rawurlencode($logo),
            'header_html' => $settings->get('header_html', ''),
            'footer_html' => $settings->get('footer_html', ''),
            'sitemap_in_menu' => Settings::bool($settings->get('sitemap_in_menu', '1')),
            'downloads_in_menu' => Settings::bool($settings->get('downloads_in_menu', '1')),
            'mobile_menu_position' => Settings::mobileMenuPosition($settings->get('mobile_menu_position')),
            'currentPath' => $request->getUri()->getPath(),
            'currentQuery' => $request->getQueryParams(),
        ];
    }

    public function htmlResponse(string $html, int $status = 200): \Psr\Http\Message\ResponseInterface
    {
        $res = new \Slim\Psr7\Response();
        $res->getBody()->write($html);
        return $res->withHeader('Content-Type', 'text/html; charset=utf-8')->withStatus($status);
    }

    public function localeFromRequest(\Psr\Http\Message\ServerRequestInterface $request): string
    {
        $q = $request->getQueryParams();
        $lang = is_string($q['lang'] ?? null) ? $q['lang'] : null;
        if ($lang === null) {
            $parsed = (array) $request->getParsedBody();
            $lang = is_string($parsed['lang'] ?? null) ? $parsed['lang'] : null;
        }
        return $this->translations()->normalizeLocale($lang);
    }

    /**
     * Return the configured CAPTCHA verifier, or null meaning fail closed.
     */
    public function captchaVerifier(): ?CaptchaVerifier
    {
        $provider = trim($this->settings()->get('captcha_provider'));
        if ($provider === 'hcaptcha') {
            $secret = trim((string) $this->config->secrets()->get('captcha_secret', ''));
            if ($secret === '') {
                return null;
            }
            $endpoint = $this->config->isTest()
                ? (getenv('CWF_HCAPTCHA_VERIFY_URL') ?: 'https://hcaptcha.com/siteverify')
                : 'https://hcaptcha.com/siteverify';
            $timeout = $this->config->isTest() ? $this->config->intSetting('CWF_HCAPTCHA_TIMEOUT', 2) : 5;
            return new HcaptchaVerifier($secret, (string) $endpoint, $timeout);
        }
        if ($provider === 'test' && $this->config->isTest()) {
            return new TestCaptchaVerifier();
        }
        return null;
    }
}
