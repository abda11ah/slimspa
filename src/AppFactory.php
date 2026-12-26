<?php

declare(strict_types=1);

namespace Fulguleaf;

use Slim\App;
use Slim\Factory\AppFactory as SlimAppFactory;

class AppFactory
{
    public static function create(string $root, ?TranslationCache $cache = null): App
    {
        $config = new Config($root);
        $rt = new Runtime($config, $cache);
        $app = SlimAppFactory::create();
        $public = new PublicController($rt);
        $admin = new AdminController($rt);

        $app->get('/', [$public, 'home']);
        $app->get('/category/{slug}', [$public, 'category']);
        $app->get('/article/{slug}', [$public, 'article']);
        $app->get('/page/{slug}', [$public, 'page']);
        $app->get('/search', [$public, 'search']);
        $app->get('/sitemap', [$public, 'sitemap']);
        $app->get('/sitemap.xml', [$public, 'sitemapXml']);
        $app->get('/downloads', [$public, 'downloads']);
        $app->get('/downloads/{id:[0-9]+}/file', [$public, 'downloadFile']);
        $app->get('/site/logo', [$public, 'logo']);
        $app->get('/media/{filename:[A-Za-z0-9._-]+}', [$public, 'media']);
        $app->post('/article/{slug}/comment', [$public, 'comment']);

        $app->get('/admin/login', [$admin, 'loginForm']);
        $app->post('/admin/login', [$admin, 'login']);
        $app->post('/admin/logout', [$admin, 'logout']);
        $app->get('/admin/slug', [$admin, 'slugAutocomplete']);
        $app->post('/admin/trix-upload', [$admin, 'uploadTrixImage']);
        $app->get('/admin', [$admin, 'dashboard']);

        $app->get('/admin/categories', [$admin, 'categories']);
        $app->get('/admin/categories/new', [$admin, 'categoryNew']);
        $app->post('/admin/categories', [$admin, 'categoryCreate']);
        $app->get('/admin/categories/{id:[0-9]+}/edit', [$admin, 'categoryEdit']);
        $app->post('/admin/categories/{id:[0-9]+}', [$admin, 'categoryUpdate']);
        $app->post('/admin/categories/{id:[0-9]+}/delete', [$admin, 'categoryDelete']);

        $app->get('/admin/articles', [$admin, 'articles']);
        $app->get('/admin/articles/new', [$admin, 'articleNew']);
        $app->post('/admin/articles', [$admin, 'articleCreate']);
        $app->get('/admin/articles/{id:[0-9]+}/edit', [$admin, 'articleEdit']);
        $app->post('/admin/articles/{id:[0-9]+}', [$admin, 'articleUpdate']);
        $app->post('/admin/articles/{id:[0-9]+}/delete', [$admin, 'articleDelete']);

        $app->get('/admin/pages', [$admin, 'pages']);
        $app->get('/admin/pages/new', [$admin, 'pageNew']);
        $app->post('/admin/pages', [$admin, 'pageCreate']);
        $app->get('/admin/pages/{id:[0-9]+}/edit', [$admin, 'pageEdit']);
        $app->post('/admin/pages/{id:[0-9]+}', [$admin, 'pageUpdate']);
        $app->post('/admin/pages/{id:[0-9]+}/delete', [$admin, 'pageDelete']);

        $app->get('/admin/downloads', [$admin, 'downloads']);
        $app->get('/admin/downloads/new', [$admin, 'downloadNew']);
        $app->post('/admin/downloads', [$admin, 'downloadCreate']);
        $app->get('/admin/downloads/{id:[0-9]+}/edit', [$admin, 'downloadEdit']);
        $app->post('/admin/downloads/{id:[0-9]+}', [$admin, 'downloadUpdate']);
        $app->post('/admin/downloads/{id:[0-9]+}/delete', [$admin, 'downloadDelete']);

        $app->get('/admin/translations', [$admin, 'translations']);
        $app->post('/admin/translations', [$admin, 'translationsSave']);
        $app->get('/admin/settings', [$admin, 'settings']);
        $app->post('/admin/settings', [$admin, 'settingsSave']);
        $app->get('/admin/password', [$admin, 'passwordForm']);
        $app->post('/admin/password', [$admin, 'passwordSave']);

        $app->addRoutingMiddleware();
        $app->add(new AuthMiddleware($rt));
        $app->add(new CsrfMiddleware());
        $app->add(new SessionMiddleware($rt));
        $errorMiddleware = $app->addErrorMiddleware($config->debug(), true, $config->debug());
        $errorMiddleware->setDefaultErrorHandler(new ErrorHandler($rt));

        return $app;
    }
}
