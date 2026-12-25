INSERT INTO users (username, password_hash) VALUES
('admin', '$2y$12$1N4hSMHdf0oGMRNLLwWqrOXA2w8wfi5Cszy9TdemojKYixf2psIdS');

INSERT INTO settings (`key`, `value`) VALUES
('theme', 'default'),
('captcha_provider', ''),
('captcha_site_key', ''),
('login_captcha_enabled', '0'),
('header_html', ''),
('footer_html', ''),
('logo_filename', ''),
('sitemap_in_menu', '1'),
('downloads_in_menu', '1'),
('items_per_page', '6');

INSERT INTO categories (id, parent_id, name, slug) VALUES
(1, NULL, 'Actualités', 'actualites'),
(2, 1, 'Technologie', 'technologie'),
(3, 2, 'Développement web', 'developpement-web'),
(4, NULL, 'Voyages', 'voyages');

INSERT INTO category_closure (ancestor_id, descendant_id, depth) VALUES
(1, 1, 0),
(2, 2, 0),
(1, 2, 1),
(3, 3, 0),
(2, 3, 1),
(1, 3, 2),
(4, 4, 0);

INSERT INTO articles (id, category_id, title, slug, body_html, in_menu, published_at, created_at, updated_at) VALUES
(1, 3, 'Bienvenue sur le Blog CMS', 'bienvenue-blog-cms',
 '<p>Bienvenue sur ce blog léger et multilingue construit avec <strong>Slim</strong>, <strong>FrankenPHP</strong> et <strong>SQLite</strong>.</p>', 0, NOW(), NOW(), NOW()),
(2, 4, 'Carnet de voyage', 'carnet-de-voyage',
 '<p>Quelques notes de voyage pour tester la hiérarchie des catégories et le fil d''Ariane.</p>', 0, NOW(), NOW(), NOW()),
(3, 1, 'Les tendances du web en 2026', 'tendances-web-2026',
 '<p>Panorama des pratiques web légères : performance, accessibilité et publication multilingue.</p>', 0, NOW(), NOW(), NOW()),
(4, 4, 'Guide du voyage léger', 'guide-voyage-leger',
 '<p>Préparer un sac minimaliste et profiter pleinement de chaque étape.</p>', 0, NOW(), NOW(), NOW());

INSERT INTO pages (id, title, slug, body_html, in_menu, created_at, updated_at) VALUES
(1, 'À propos', 'a-propos', '<p>Ce site est un blog léger construit avec Slim, FrankenPHP et SQLite.</p>', 1, NOW(), NOW());
