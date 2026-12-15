PRAGMA foreign_keys = ON;

-- Utilisateur par défaut (id = 1) pour satisfaire la clé étrangère orders.user_id
INSERT OR IGNORE INTO users (id, nom, prenom, email, password_hash, telephone, role) VALUES
    (1, 'Rakoto', 'Vendeur', 'seed-vendeur@papeterie.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '034 00 000 01', 'vendeur');
-- =========================================================
-- 1. CATEGORIES (4 catégories)
-- =========================================================
INSERT INTO categories (id, nom) VALUES
    (1, 'Cahiers'),
    (2, 'Écriture'),
    (3, 'Papier'),
    (4, 'Fournitures de bureau');

-- =========================================================
-- 2. ARTICLES / PRODUITS (32 articles, prix en ariary)
-- =========================================================
INSERT INTO products (id, category_id, nom, prix, stock, stock_min, deleted_at) VALUES
    -- Cahiers (1 à 8)
    (1, 1, 'Cahier 100 pages petits carreaux', 2200, 85, 20, NULL),
    (2, 1, 'Cahier 200 pages grands carreaux', 3800, 60, 15, NULL),
    (3, 1, 'Cahier de brouillon 96 pages', 1800, 12, 25, NULL),
    (4, 1, 'Cahier spirale A4 180 pages', 6500, 40, 10, NULL),
    (5, 1, 'Cahier de textes relié', 5200, 28, 10, NULL),
    (6, 1, 'Cahier d''appel / registre', 9500, 8, 5, NULL),
    (7, 1, 'Cahier musique 32 pages', 2500, 35, 10, NULL),
    (8, 1, 'Lot de 5 cahiers 100 pages', 10000, 22, 8, NULL),

    -- Écriture (9 à 16)
    (9, 2, 'Stylo bille bleu pointe moyenne', 800, 240, 50, NULL),
    (10, 2, 'Stylo bille noir pointe fine', 850, 180, 40, NULL),
    (11, 2, 'Stylo bille rouge', 800, 110, 30, NULL),
    (12, 2, 'Crayon à papier HB avec gomme', 700, 195, 40, NULL),
    (13, 2, 'Surligneur jaune fluo', 2400, 14, 20, NULL),
    (14, 2, 'Feutre tableau blanc noir', 3200, 45, 15, NULL),
    (15, 2, 'Porte-mine 0.7 mm', 2800, 55, 15, NULL),
    (16, 2, 'Boîte de 12 crayons de couleur', 7500, 30, 10, NULL),

    -- Papier (17 à 24)
    (17, 3, 'Ramette papier A4 80g (500 feuilles)', 29000, 48, 15, NULL),
    (18, 3, 'Ramette papier A4 75g (500 feuilles)', 26500, 9, 15, NULL),
    (19, 3, 'Ramette papier A5 80g (500 feuilles)', 19500, 25, 10, NULL),
    (20, 3, 'Bloc-notes A4 ligné 100 feuilles', 4200, 50, 12, NULL),
    (21, 3, 'Enveloppes blanches format DL (lot de 50)', 5500, 34, 10, NULL),
    (22, 3, 'Enveloppes kraft A5 (lot de 25)', 6000, 19, 10, NULL),
    (23, 3, 'Papier calque A4 (pochette de 20)', 4800, 27, 8, NULL),
    (24, 3, 'Fiches bristol A6 quadrillées (lot de 100)', 3600, 42, 12, NULL),

    -- Fournitures de bureau (25 à 32)
    (25, 4, 'Agrafeuse métallique standard', 12500, 18, 6, NULL),
    (26, 4, 'Boîte de 1000 agrafes 24/6', 1800, 90, 25, NULL),
    (27, 4, 'Règle plastique transparente 30 cm', 1500, 75, 20, NULL),
    (28, 4, 'Gomme blanche plastique souple', 900, 130, 30, NULL),
    (29, 4, 'Taille-crayon métallique double usage', 1600, 6, 15, NULL),
    (30, 4, 'Chemise cartonnée à rabats A4', 2100, 65, 20, NULL),
    (31, 4, 'Rouleau scotch transparent 19 mm', 1700, 88, 25, NULL),
    (32, 4, 'Ciseaux de bureau lame inox 17 cm', 5800, 24, 8, NULL);

-- =========================================================
-- 3. CLIENTS (22 clients : ecole, bureau, particulier)
-- =========================================================
INSERT INTO customers (id, nom, telephone, email, adresse, type, created_at, deleted_at) VALUES
    (1, 'Collège Saint-Michel Amparibe', '034 12 345 01', 'contact@stmichel-tana.mg', 'Amparibe, Antananarivo', 'ecole', '2026-10-05 08:30:00', NULL),
    (2, 'Lycée Privé Les Collines', '033 21 456 02', 'direction@lescollines.mg', 'Ivandry, Antananarivo', 'ecole', '2026-10-06 09:15:00', NULL),
    (3, 'École Primaire Soarano', '032 45 789 03', 'epsoarano@gmail.com', 'Soarano, Antananarivo', 'ecole', '2026-10-08 10:00:00', NULL),
    (4, 'Institut Moderne Analakely', '034 55 112 04', 'scolarite@ima-tana.mg', 'Analakely, Antananarivo', 'ecole', '2026-10-10 14:20:00', NULL),
    (5, 'Cabinet Comptable Fanantenana', '033 11 987 05', 'admin@fanantenana-compta.mg', 'Behoririka, Antananarivo', 'bureau', '2026-10-11 08:45:00', NULL),
    (6, 'Agence Digitale Tsaralalàna', '032 67 321 06', 'ops@tsaradigital.mg', 'Tsaralalàna, Antananarivo', 'bureau', '2026-10-12 11:10:00', NULL),
    (7, 'Étude Juridique Anosy', '034 88 654 07', 'secretariat@etude-anosy.mg', 'Anosy, Antananarivo', 'bureau', '2026-10-14 15:00:00', NULL),
    (8, 'Logistique Highlands SARL', '033 74 209 08', 'achats@highlands-log.mg', '67 Ha, Antananarivo', 'bureau', '2026-10-15 09:05:00', NULL),
    (9, 'Rindra Rakoto', '034 01 223 09', 'rindra.rakoto@gmail.com', 'Ankorondrano, Antananarivo', 'particulier', '2026-10-16 16:40:00', NULL),
    (10, 'Mialy Andriamanantena', '032 19 884 10', 'mialy.andria@yahoo.fr', 'Ambohipo, Antananarivo', 'particulier', '2026-10-17 10:25:00', NULL),
    (11, 'Hery Razafindrakoto', '033 40 551 11', 'hery.raza@gmail.com', 'Isotry, Antananarivo', 'particulier', '2026-10-18 13:15:00', NULL),
    (12, 'Fanja Rabemananjara', '034 62 770 12', 'fanja.rabe@gmail.com', 'Mahamasina, Antananarivo', 'particulier', '2026-10-19 11:50:00', NULL),
    (13, 'École Maternelle Les Petits Pas', '032 83 410 13', 'petitspas.tana@gmail.com', 'Ambatonakanga, Antananarivo', 'ecole', '2026-10-20 08:15:00', NULL),
    (14, 'Coopérative Fivoarana Bureau', '033 59 632 14', 'contact@fivoarana-coop.mg', 'Antaninarenina, Antananarivo', 'bureau', '2026-10-21 14:05:00', NULL),
    (15, 'Tahiry Randrianasolo', '034 27 904 15', 'tahiry.randria@gmail.com', 'Tanjombato, Antananarivo', 'particulier', '2026-10-22 17:10:00', NULL),
    (16, 'Vololona Ratsimba', '032 91 318 16', 'vololona.ratsimba@gmail.com', 'Andohalo, Antananarivo', 'particulier', '2026-10-24 09:40:00', NULL),
    (17, 'Centre de Formation Vakinankaratra', '033 82 147 17', 'cfv.admin@gmail.com', 'Ankadifotsy, Antananarivo', 'ecole', '2026-10-25 11:30:00', NULL),
    (18, 'Bureau d''Études Mandroseza', '034 44 529 18', 'etudes@mandroseza-be.mg', 'Mandroseza, Antananarivo', 'bureau', '2026-10-27 15:20:00', NULL),
    (19, 'Tiana Rakotomalala', '032 54 673 19', 'tiana.rm@gmail.com', 'Ambohimanarina, Antananarivo', 'particulier', '2026-10-28 10:50:00', NULL),
    (20, 'Naina Randriamampionona', '033 66 812 20', 'naina.rmp@gmail.com', 'Alarobia, Antananarivo', 'particulier', '2026-10-29 16:00:00', NULL),
    (21, 'Groupe Scolaire Horizon', '034 73 951 21', 'horizon.ecole@gmail.com', 'Ambatoroka, Antananarivo', 'ecole', '2026-11-01 08:20:00', NULL),
    (22, 'Ancien Client Archivé', '032 10 000 22', 'archive@exemple.mg', 'Faravohitra, Antananarivo', 'particulier', '2026-10-02 10:00:00', '2026-11-02 12:00:00');

-- =========================================================
-- 4. COMMANDES (12 commandes, user_id = 1)
-- =========================================================
INSERT INTO orders (id, customer_id, user_id, date_commande, statut) VALUES
    (1, 1, 1, '2026-11-02 09:10:00', 'livree'),
    (2, 5, 1, '2026-11-03 10:25:00', 'livree'),
    (3, 9, 1, '2026-11-04 14:40:00', 'livree'),
    (4, 2, 1, '2026-11-05 08:50:00', 'en_cours'),
    (5, 6, 1, '2026-11-05 11:15:00', 'livree'),
    (6, 10, 1, '2026-11-06 15:30:00', 'annulee'),
    (7, 3, 1, '2026-11-06 16:05:00', 'en_cours'),
    (8, 7, 1, '2026-11-07 09:45:00', 'livree'),
    (9, 11, 1, '2026-11-07 13:20:00', 'livree'),
    (10, 8, 1, '2026-11-08 10:00:00', 'en_cours'),
    (11, 14, 1, '2026-11-08 14:10:00', 'livree'),
    (12, 22, 1, '2026-10-15 11:00:00', 'livree');

-- =========================================================
-- 5. LIGNES DE COMMANDE (28 lignes, prix_unitaire figé)
-- =========================================================
INSERT INTO order_lines (id, order_id, product_id, quantite, prix_unitaire) VALUES
    -- Commande 1 (Collège Saint-Michel)
    (1, 1, 1, 30, 2200),
    (2, 1, 9, 50, 800),
    (3, 1, 17, 5, 29000),

    -- Commande 2 (Cabinet Fanantenana)
    (4, 2, 17, 10, 29000),
    (5, 2, 25, 2, 12500),
    (6, 2, 26, 5, 1800),

    -- Commande 3 (Rindra Rakoto)
    (7, 3, 2, 3, 3800),
    (8, 3, 12, 4, 700),
    (9, 3, 28, 2, 900),

    -- Commande 4 (Lycée Les Collines)
    (10, 4, 4, 20, 6500),
    (11, 4, 14, 10, 3200),
    (12, 4, 18, 4, 26500),

    -- Commande 5 (Agence Tsaralalàna)
    (13, 5, 20, 12, 4200),
    (14, 5, 30, 25, 2100),
    (15, 5, 31, 10, 1700),

    -- Commande 6 (Mialy Andriamanantena - annulée)
    (16, 6, 7, 2, 2500),
    (17, 6, 16, 1, 7500),

    -- Commande 7 (École Primaire Soarano)
    (18, 7, 3, 20, 1800),
    (19, 7, 11, 30, 800),
    (20, 7, 27, 25, 1500),

    -- Commande 8 (Étude Juridique Anosy)
    (21, 8, 17, 8, 29000),
    (22, 8, 21, 4, 5500),
    (23, 8, 32, 3, 5800),

    -- Commande 9 (Hery Razafindrakoto)
    (24, 9, 15, 2, 2800),
    (25, 9, 24, 2, 3600),

    -- Commande 10 (Logistique Highlands)
    (26, 10, 19, 6, 19500),
    (27, 10, 22, 5, 6000),

    -- Commande 11 (Coopérative Fivoarana)
    (28, 11, 8, 4, 10000),

    -- Commande 12 (Ancien Client Archivé - historique conservé)
    (29, 12, 10, 10, 850),
    (30, 12, 23, 3, 4800);