-- Migration 004 : Comptes de démonstration (vendeur, gérant, admin)
-- Identifiants de connexion :
--   vendeur@papeterie.local / Vendeur123!
--   gerant@papeterie.local  / Gerant123!
--   admin@papeterie.local   / Admin123!

INSERT INTO users (prenom, nom, email, telephone, password_hash, role, email_verified_at)
VALUES
    ('Vendeur', 'Demo', 'vendeur@papeterie.local', '0320000001', '$2b$12$YPO/0fx7nzPyJz7zIG4/8e5eDPXS8d0P.u0CmUdJ25FvXbWYyobxm', 'vendeur', datetime('now')),
    ('Gérant',  'Demo', 'gerant@papeterie.local',  '0320000002', '$2b$12$ObYy3hvo1NzrPVJx4TXtd.DouTF.EvBpOKUlDLoyi4Eus3qoaHndi',  'gerant',  datetime('now')),
    ('Admin',   'Demo', 'admin@papeterie.local',   '0320000003', '$2b$12$q9k1mPswSz584RhlV3m/0uwvUCOGLKLyREPAJyL3ONrcWGiEA3Rae',   'admin',   datetime('now'))
ON CONFLICT(email) DO UPDATE SET
    prenom = excluded.prenom,
    nom = excluded.nom,
    telephone = COALESCE(users.telephone, excluded.telephone),
    password_hash = excluded.password_hash,
    role = excluded.role,
    email_verified_at = COALESCE(users.email_verified_at, excluded.email_verified_at);