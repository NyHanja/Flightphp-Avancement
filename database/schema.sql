-- Schéma SQLite de la papeterie.
-- Table users : fixée en commun (phase 0), le membre 2 s'appuie dessus.

PRAGMA foreign_keys = ON;

DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    nom           TEXT NOT NULL,
    prenom        TEXT NOT NULL,
    email         TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    telephone     TEXT NOT NULL,
    role          TEXT NOT NULL DEFAULT 'vendeur'
                  CHECK (role IN ('vendeur', 'gerant', 'admin')),
    created_at    TEXT NOT NULL DEFAULT (datetime('now'))
);

-- Membre 1 : categories, customers, products, orders, order_lines