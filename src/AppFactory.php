<?php

declare(strict_types=1);

namespace BlogCms;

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
        $app->post('/article/{slug}/comment', [$public, 'comment']);

        $app->get('/admin/login', [$admin, 'loginForm']);
        $app->post('/admin/login', [$admin, 'login']);
        $app->post('/admin/logout', [$admin, 'logout']);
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
