INSERT INTO users (username, password_hash) VALUES
('admin', '$2y$12$1N4hSMHdf0oGMRNLLwWqrOXA2w8wfi5Cszy9TdemojKYixf2psIdS');

INSERT INTO settings (`key`, `value`) VALUES
('theme', 'default'),
('captcha_provider', ''),
('captcha_site_key', '');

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

INSERT INTO articles (id, category_id, title, slug, body_html) VALUES
(1, 3, 'Bienvenue sur le Blog CMS', 'bienvenue-blog-cms',
 '<p>Bienvenue sur ce blog léger et multilingue construit avec <strong>Slim</strong>, <strong>FrankenPHP</strong> et <strong>SQLite</strong>.</p>'),
(2, 4, 'Carnet de voyage', 'carnet-de-voyage',
 '<p>Quelques notes de voyage pour tester la hiérarchie des catégories et le fil d''Ariane.</p>');
