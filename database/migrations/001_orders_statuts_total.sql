-- Migration 001 : statuts du suivi niveau 2 et colonne total dans orders.
-- Appliquée une seule fois par database/migrate.php.
--
-- SQLite ne sait pas modifier une contrainte CHECK avec ALTER TABLE.
-- Méthode officielle : créer une nouvelle table, copier les données, remplacer l'ancienne.
-- Les clés étrangères sont coupées pendant l'opération, sinon supprimer l'ancienne
-- table effacerait toutes les lignes de commande (ON DELETE CASCADE).

PRAGMA foreign_keys = OFF;

BEGIN TRANSACTION;

CREATE TABLE orders_new (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    customer_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    date_commande TEXT NOT NULL DEFAULT (datetime('now')),
    statut TEXT NOT NULL DEFAULT 'draft'
           CHECK (statut IN ('draft', 'validated', 'delivered', 'cancelled')),
    total INTEGER NOT NULL DEFAULT 0 CHECK (total >= 0),
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Copie des commandes : anciens statuts convertis, total calculé à partir des lignes.
INSERT INTO orders_new (id, customer_id, user_id, date_commande, statut, total)
SELECT o.id,
       o.customer_id,
       o.user_id,
       o.date_commande,
       CASE o.statut
           WHEN 'en_cours' THEN 'draft'
           WHEN 'livree'   THEN 'delivered'
           WHEN 'annulee'  THEN 'cancelled'
       END,
       (SELECT COALESCE(SUM(l.quantite * l.prix_unitaire), 0)
          FROM order_lines l
         WHERE l.order_id = o.id)
FROM orders o;

DROP TABLE orders;
ALTER TABLE orders_new RENAME TO orders;

COMMIT;

PRAGMA foreign_keys = ON;