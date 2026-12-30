-- CINEHAUS — demo seed: extension-module registry rows (Dev/Test; idempotent).
-- Loader: dev_and_test/seed_cli.py seed --module=modules
-- Production: the setup wizard selects the initial active modules instead.

INSERT IGNORE INTO `modules`
  (`module_key`, `display_name`, `description`, `is_active`, `version`, `requires`) VALUES
('cinema_club',     'CineClub Loyalty',        'Loyalty tiers, membership, points and rewards.',            1, '1.0.0', NULL),
('restaurant',      'Restaurant & Menu',       'Table reservations, menu plans and kitchen workflows.',    1, '1.0.0', NULL),
('bar',             'Bar & Lounge',            'Beverage and snack counter POS.',                           1, '1.0.0', NULL),
('kiosk_display',   'Kiosk & Digital Signage', 'Self-service kiosks, foyer displays and playlists.',        1, '1.0.0', NULL),
('shop',            'Fan Shop & Vouchers',     'Merchandising, fan shop and vouchers.',                     1, '1.0.0', NULL),
('interactive_map', 'Interactive Cinema Map',  'Interactive floorplan, site map and parking zones.',        1, '1.0.0', NULL),
('marketing',       'Cinema Marketing',        'Campaigns, ads, social posts, promo codes and templates.', 1, '1.0.0', NULL);
