<?php

declare(strict_types=1);

namespace BlogCms;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class PublicController
{
    public function __construct(private readonly Runtime $rt)
    {
    }

    public function home(Request $request, Response $response): Response
    {
        $locale = $this->rt->localeFromRequest($request);
        $vars = [
            'locale' => $locale,
            'tree' => $this->rt->categories()->tree(),
            'articles' => $this->rt->articles()->latest(20),
            'currentPath' => $request->getUri()->getPath(),
            'title' => $this->rt->translations()->get('site_title', $locale),
        ];
        $html = $this->rt->view()->publicPage('home', $vars, $locale, $this->rt->pageTheme(), $vars['title'], $this->rt->wantsPartial($request));
        return $this->rt->htmlResponse($html);
    }

    public function category(Request $request, Response $response, array $args): Response
    {
        $locale = $this->rt->localeFromRequest($request);
        $cat = $this->rt->categories()->findBySlug((string) $args['slug']);
        if ($cat === null) {
            throw new NotFoundException($this->rt->translations()->get('category_not_found', $locale));
        }
        $id = (int) $cat['id'];
        $vars = [
            'locale' => $locale,
            'category' => $cat,
            'breadcrumbs' => $this->rt->categories()->breadcrumbs($id),
            'children' => $this->rt->categories()->children($id),
            'articles' => $this->rt->articles()->byCategory($id),
            'tree' => $this->rt->categories()->tree(),
            'title' => (string) $cat['name'],
            'currentPath' => $request->getUri()->getPath(),
        ];
        $html = $this->rt->view()->publicPage('category', $vars, $locale, $this->rt->pageTheme(), $vars['title'], $this->rt->wantsPartial($request));
        return $this->rt->htmlResponse($html);
    }

    public function article(Request $request, Response $response, array $args): Response
    {
        $locale = $this->rt->localeFromRequest($request);
        $article = $this->rt->articles()->findBySlug((string) $args['slug']);
        if ($article === null) {
            throw new NotFoundException($this->rt->translations()->get('article_not_found', $locale));
        }
        $cat = $this->rt->categories()->find((int) $article['category_id']);
        $crumbs = $cat !== null ? $this->rt->categories()->breadcrumbs((int) $cat['id']) : [];
        $vars = [
            'locale' => $locale,
            'article' => $article,
            'category' => $cat,
            'breadcrumbs' => $crumbs,
            'comments' => $this->rt->comments()->forArticle((int) $article['id']),
            'tree' => $this->rt->categories()->tree(),
            'captcha_provider' => $this->rt->settings()->get('captcha_provider'),
            'captcha_site_key' => $this->rt->settings()->get('captcha_site_key'),
            'comment_error' => null,
            'comment_old' => ['author_name' => '', 'author_email' => '', 'body' => ''],
            'title' => (string) $article['title'],
            'currentPath' => $request->getUri()->getPath(),
        ];
        $html = $this->rt->view()->publicPage('article', $vars, $locale, $this->rt->pageTheme(), $vars['title'], $this->rt->wantsPartial($request));
        return $this->rt->htmlResponse($html);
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
            $cat = $this->rt->categories()->find((int) $article['category_id']);
            $vars = [
                'locale' => $locale,
                'article' => $article,
                'category' => $cat,
                'breadcrumbs' => $cat !== null ? $this->rt->categories()->breadcrumbs((int) $cat['id']) : [],
                'comments' => $this->rt->comments()->forArticle((int) $article['id']),
                'tree' => $this->rt->categories()->tree(),
                'captcha_provider' => $this->rt->settings()->get('captcha_provider'),
                'captcha_site_key' => $this->rt->settings()->get('captcha_site_key'),
                'comment_error' => $error,
                'comment_old' => ['author_name' => $author, 'author_email' => $email, 'body' => $body],
                'title' => (string) $article['title'],
                'currentPath' => $request->getUri()->getPath(),
            ];
            $html = $this->rt->view()->publicPage('article', $vars, $locale, $this->rt->pageTheme(), $vars['title'], $this->rt->wantsPartial($request));
            return $this->rt->htmlResponse($html, 422);
        }

        $this->rt->comments()->create((int) $article['id'], $author, $email === '' ? null : $email, $body);
        $redirect = '/article/' . rawurlencode((string) $article['slug']) . '?lang=' . rawurlencode($locale);
        return redirect($response, $redirect, 303);
    }
}
