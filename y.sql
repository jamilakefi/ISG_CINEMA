-- Ce script crée la base de données du projet e-commerce :
-- suppression et création des tables utilisateurs, produits, commandes et lignes de commande,
-- insertion de données de test,
-- définition des relations entre tables,
-- puis réinitialisation des séquences d’auto-incrémentation.
-- Nettoyage (important)
DROP TABLE IF EXISTS lignes_commande;
DROP TABLE IF EXISTS commandes;
DROP TABLE IF EXISTS produits;
DROP TABLE IF EXISTS utilisateurs;

-- ========================
-- TABLE utilisateurs
-- ========================
CREATE TABLE utilisateurs (
    id SERIAL PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    nom VARCHAR(100) NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ========================
-- TABLE produits
-- ========================
CREATE TABLE produits (
    id SERIAL PRIMARY KEY,
    nom VARCHAR(255) NOT NULL,
    prix NUMERIC(8,2) NOT NULL,
    stock INTEGER DEFAULT 0,
    image_url VARCHAR(500)
);

-- ========================
-- TABLE commandes
-- ========================
CREATE TABLE commandes (
    id SERIAL PRIMARY KEY,
    date_cmd TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    total NUMERIC(10,2) NOT NULL,
    utilisateur_id INTEGER,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

-- ========================
-- TABLE lignes_commande
-- ========================
CREATE TABLE lignes_commande (
    id SERIAL PRIMARY KEY,
    commande_id INTEGER NOT NULL,
    produit_id INTEGER NOT NULL,
    quantite INTEGER CHECK (quantite > 0),
    prix_unit NUMERIC(8,2) NOT NULL,
    FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id) REFERENCES produits(id)
);

-- ========================
-- INSERT DATA utilisateurs
-- ========================
INSERT INTO utilisateurs (id, email, nom, mot_de_passe)
VALUES (1, 'Fares@gmail.com', 'Fares', '$2y$10$SlamFaCM5WgB6PJQ1lnEg.quQVTTRAgNXHOY.gcapJ3F2JDoVF.ji');

-- ========================
-- INSERT DATA produits
-- ========================
INSERT INTO produits (id, nom, prix, stock, image_url) VALUES
(9,'Inception',12.99,9,'https://image.tmdb.org/t/p/w500/9gk7adHYeDvHkCSEqAvQNLV5Uge.jpg'),
(10,'The Dark Knight',9.99,10,'https://image.tmdb.org/t/p/w500/qJ2tW6WMUDux911r6m7haRef0WH.jpg'),
(12,'Parasite',10.99,9,'https://image.tmdb.org/t/p/w500/7IiTTgloJzvGI1TAYymCfbfl3vT.jpg'),
(13,'Pulp Fiction',8.99,2,'https://image.tmdb.org/t/p/w500/d5iIlFn5s0ImszYzBPb8JPIfbXD.jpg'),
(14,'Interstellar',11.99,8,'https://image.tmdb.org/t/p/w500/rAiYTfKGqDCRIIqo664sY9XZIvQ.jpg'),
(15,'Fight Club',7.99,6,'https://image.tmdb.org/t/p/w500/bptfVGEQuv6vDTIMVCHjJ9Dz8PX.jpg'),
(16,'The Matrix',9.49,12,'https://image.tmdb.org/t/p/w500/aOIuZAjPaRIE6CMzbazvcHuHXDc.jpg'),
(17,'Forrest Gump',8.49,5,'https://image.tmdb.org/t/p/w500/arw2vcBveWOVZr6pxd9XTd1TdQa.jpg'),
(18,'The Shawshank Redemption',10.49,7,'https://image.tmdb.org/t/p/w500/q6y0Go1tsGEsmtFryDOJo3dEmqu.jpg'),
(19,'Avengers: Endgame',12.49,10,'https://image.tmdb.org/t/p/w500/or06FN3Dka5tukK1e9sl16pB3iy.jpg'),
(20,'Joker',11.49,9,'https://image.tmdb.org/t/p/w500/udDclJoHjfjb8Ekgsd4FDteOkCU.jpg');


-- ========================
-- INSERT DATA commandes
-- ========================
INSERT INTO commandes (id, total, utilisateur_id) VALUES
(1,23.98,NULL),
(2,8.99,NULL),
(5,12.99,1);

-- ========================
-- INSERT DATA lignes_commande
-- ========================
INSERT INTO lignes_commande (commande_id, produit_id, quantite, prix_unit) VALUES
(1,9,1,12.99),
(1,12,1,10.99),
(2,13,1,8.99),
(5,9,1,12.99);

-- ========================
-- RESET SEQUENCES
-- ========================
SELECT setval('utilisateurs_id_seq', (SELECT MAX(id) FROM utilisateurs));
SELECT setval('produits_id_seq', (SELECT MAX(id) FROM produits));
SELECT setval('commandes_id_seq', (SELECT MAX(id) FROM commandes));
SELECT setval('lignes_commande_id_seq', (SELECT MAX(id) FROM lignes_commande));