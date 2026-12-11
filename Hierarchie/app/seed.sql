INSERT
OR IGNORE INTO users (
    username,
    hash_password,
    email,
    role,
    jwt_token
)
VALUES (
        'demo_user',
        '$2y$12$38wGFO9ntzFU9y4HXL7GnuZ/.Cq94ryleC16/q98swXQyTEboRV1u',
        'demo_user@example.test',
        'user',
        ''
    ),
    (
        'demo_manager',
        '$2y$12$38wGFO9ntzFU9y4HXL7GnuZ/.Cq94ryleC16/q98swXQyTEboRV1u',
        'demo_manager@example.test',
        'manager',
        ''
    ),
    (
        'demo_admin',
        '$2y$12$38wGFO9ntzFU9y4HXL7GnuZ/.Cq94ryleC16/q98swXQyTEboRV1u',
        'demo_admin@example.test',
        'admin',
        ''
    );


INSERT OR IGNORE INTO categories (id, name)
VALUES
    (1, 'Écriture'),
    (2, 'Papier'),
    (3, 'Rangement'),
    (4, 'Bureau');


INSERT OR IGNORE INTO products (
    id,
    name,
    description,
    price_cents,
    stock,
    category_id
)

VALUES
    (1, 'Stylo bille bleu', 'Pointe moyenne, encre bleue.', 120, 200, 1),
    (2, 'Stylo bille noir', 'Pointe moyenne, encre noire.', 120, 180, 1),
    (3, 'Crayon HB', 'Crayon à papier, mine HB.', 80, 300, 1),
    (4, 'Surligneur jaune', 'Encre fluorescente.', 150, 90, 1),
    (5, 'Cahier A4 96 pages', 'Grands carreaux.', 450, 60, 2),
    (6, 'Bloc-notes A5', 'Lot de 5 blocs.', 600, 45, 2),
    (7, 'Ramette papier A4', '500 feuilles, 80 g/m².', 1200, 25, 2),
    (8, 'Classeur à levier', 'Dos 80 mm, format A4.', 700, 40, 3),
    (9, 'Pochettes plastiques', 'Boîte de 100 pochettes perforées.', 550, 35, 3),
    (10, 'Agrafeuse', 'Capacité 20 feuilles.', 900, 15, 4),
    (11, 'Ciseaux', 'Lames inox, 17 cm.', 400, 0, 4),
    (12, 'Ruban adhésif', 'Lot de 6 rouleaux.', 350, 70, 4);

-- ----------------------------------------------------------------------
-- Étape 2 : commandes de démonstration
-- Les clients sont retrouvés par leur nom (et non par leur id) pour que
-- le seed fonctionne même si la table users contient déjà d'autres comptes.
-- Les prix unitaires sont ceux des produits à la date du seed, et
-- total_cents = somme des (quantité × prix unitaire) de la commande.
-- ----------------------------------------------------------------------

INSERT OR IGNORE INTO orders (
    id,
    user_id,
    status,
    total_cents
)
VALUES
    -- 10 × 120 + 2 × 450 = 2100
    (1, (SELECT id FROM users WHERE username = 'demo_user'), 'validated', 2100),
    -- 1 × 1200 = 1200
    (2, (SELECT id FROM users WHERE username = 'demo_user'), 'draft', 1200),
    -- 20 × 80 + 2 × 350 = 2300
    (3, (SELECT id FROM users WHERE username = 'demo_user'), 'delivered', 2300),
    -- 3 × 700 + 1 × 550 = 2650
    (4, (SELECT id FROM users WHERE username = 'demo_manager'), 'validated', 2650),
    -- 1 × 900 = 900
    (5, (SELECT id FROM users WHERE username = 'demo_admin'), 'cancelled', 900);


INSERT OR IGNORE INTO order_lines (
    id,
    order_id,
    product_id,
    quantity,
    unit_price_cents
)
VALUES
    (1, 1, 1, 10, 120),
    (2, 1, 5, 2, 450),
    (3, 2, 7, 1, 1200),
    (4, 3, 3, 20, 80),
    (5, 3, 12, 2, 350),
    (6, 4, 8, 3, 700),
    (7, 4, 9, 1, 550),
    (8, 5, 10, 1, 900);