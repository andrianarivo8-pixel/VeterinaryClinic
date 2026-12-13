PRAGMA foreign_keys = ON;

-- =====================================
-- 1. UTILISATEURS ET ROLES
-- =====================================

CREATE TABLE utilisateurs (
    id_utilisateur INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prenom TEXT NOT NULL,
    mail TEXT NOT NULL UNIQUE,
    mdp TEXT NOT NULL,
    telephone TEXT,
    statut TEXT NOT NULL DEFAULT 'ACTIF'
        CHECK (statut IN ('EN_ATTENTE', 'ACTIF', 'SUSPENDU'))
);

CREATE TABLE roles (
    id_role INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE
);

CREATE TABLE utilisateur_role (
    id_utilisateur INTEGER NOT NULL,
    id_role INTEGER NOT NULL,

    PRIMARY KEY (id_utilisateur, id_role),

    FOREIGN KEY (id_utilisateur)
        REFERENCES utilisateurs(id_utilisateur),

    FOREIGN KEY (id_role)
        REFERENCES roles(id_role)
);


-- =====================================
-- 2. PROPRIETAIRES
-- =====================================

CREATE TABLE proprietaires (
    id_proprietaire INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prenom TEXT NOT NULL,
    telephone TEXT,
    adresse TEXT,
    mail TEXT,
    archive INTEGER NOT NULL DEFAULT 0
);

-- =====================================
-- 3. ESPECES, RACES ET ANIMAUX
-- =====================================

CREATE TABLE especes (
    id_espece INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE
);

CREATE TABLE races (
    id_race INTEGER PRIMARY KEY AUTOINCREMENT,
    id_espece INTEGER NOT NULL,
    nom TEXT NOT NULL,

    FOREIGN KEY (id_espece)
        REFERENCES especes(id_espece),

    UNIQUE (id_espece, nom)
);

CREATE TABLE animaux (
    id_animal INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    naissance TEXT,
    id_race INTEGER,
    sexe TEXT CHECK (sexe IN ('Male', 'Femelle')),
    archive INTEGER NOT NULL DEFAULT 0,

    FOREIGN KEY (id_race)
        REFERENCES races(id_race)
);

CREATE TABLE animal_proprio (
    id_animal_proprio INTEGER PRIMARY KEY AUTOINCREMENT,
    id_animal INTEGER NOT NULL,
    id_proprietaire INTEGER NOT NULL,

    FOREIGN KEY (id_animal)
        REFERENCES animaux(id_animal),

    FOREIGN KEY (id_proprietaire)
        REFERENCES proprietaires(id_proprietaire),

    UNIQUE (id_animal, id_proprietaire)
);


-- =====================================
-- 4. VETERINAIRES ET SPECIALITES
-- =====================================

CREATE TABLE veterinaires (
    id_veterinaire INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER NOT NULL UNIQUE,

    FOREIGN KEY (id_utilisateur)
        REFERENCES utilisateurs(id_utilisateur)
);

CREATE TABLE specialites (
    id_specialite INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE
);

CREATE TABLE veto_specialite (
    id_veterinaire INTEGER NOT NULL,
    id_specialite INTEGER NOT NULL,

    PRIMARY KEY (id_veterinaire, id_specialite),

    FOREIGN KEY (id_veterinaire)
        REFERENCES veterinaires(id_veterinaire),

    FOREIGN KEY (id_specialite)
        REFERENCES specialites(id_specialite)
);


-- =====================================
-- 5. RENDEZ-VOUS
-- =====================================

CREATE TABLE rendezvous (
    id_rendezvous INTEGER PRIMARY KEY AUTOINCREMENT,
    id_animal INTEGER NOT NULL,
    id_veterinaire INTEGER NOT NULL,
    date_rendezvous TEXT NOT NULL,
    motif TEXT,
    statut TEXT DEFAULT 'En attente',

    FOREIGN KEY (id_animal)
        REFERENCES animaux(id_animal),

    FOREIGN KEY (id_veterinaire)
        REFERENCES veterinaires(id_veterinaire)
);


-- =====================================
-- 6. CONSULTATIONS ET PRESCRIPTIONS
-- =====================================

CREATE TABLE consultations (
    id_consultation INTEGER PRIMARY KEY AUTOINCREMENT,
    id_animal INTEGER NOT NULL,
    id_veterinaire INTEGER NOT NULL,
    date_consultation TEXT NOT NULL,
    symptomes TEXT,
    diagnostique TEXT,
    observations TEXT,
    prix_consultation INTEGER NOT NULL DEFAULT 0
        CHECK (prix_consultation >= 0),

    FOREIGN KEY (id_animal)
        REFERENCES animaux(id_animal),

    FOREIGN KEY (id_veterinaire)
        REFERENCES veterinaires(id_veterinaire)
);

CREATE TABLE prescriptions (
    id_prescription INTEGER PRIMARY KEY AUTOINCREMENT,
    id_consultation INTEGER NOT NULL,
    medicament TEXT NOT NULL,
    posologie TEXT,
    duree TEXT,

    FOREIGN KEY (id_consultation)
        REFERENCES consultations(id_consultation)
);


-- =====================================
-- 7. VACCINS ET VACCINATIONS
-- =====================================

CREATE TABLE vaccins (
    id_vaccin INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    description TEXT
);

CREATE TABLE vaccinations (
    id_vaccination INTEGER PRIMARY KEY AUTOINCREMENT,
    id_animal INTEGER NOT NULL,
    id_vaccin INTEGER NOT NULL,
    id_veterinaire INTEGER NOT NULL,
    date_vaccination TEXT NOT NULL,
    date_rappel TEXT,
    observations TEXT,

    FOREIGN KEY (id_animal)
        REFERENCES animaux(id_animal),

    FOREIGN KEY (id_vaccin)
        REFERENCES vaccins(id_vaccin),

    FOREIGN KEY (id_veterinaire)
        REFERENCES veterinaires(id_veterinaire)
);


-- =====================================
-- 8. PRODUITS ET VENTES
-- =====================================

CREATE TABLE produits (
    id_produit INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    description TEXT,
    prix_unitaire INTEGER NOT NULL CHECK (prix_unitaire >= 0),
    stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0)
);

CREATE TABLE ventes (
    id_vente INTEGER PRIMARY KEY AUTOINCREMENT,
    id_proprietaire INTEGER,
    date_vente TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (id_proprietaire)
        REFERENCES proprietaires(id_proprietaire)
);

CREATE TABLE vente_lignes (
    id_vente_ligne INTEGER PRIMARY KEY AUTOINCREMENT,
    id_vente INTEGER NOT NULL,
    id_produit INTEGER NOT NULL,
    quantite INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire INTEGER NOT NULL CHECK (prix_unitaire >= 0),

    FOREIGN KEY (id_vente)
        REFERENCES ventes(id_vente),

    FOREIGN KEY (id_produit)
        REFERENCES produits(id_produit)
);


-- =====================================
-- 9. HISTORIQUE
-- =====================================

CREATE TABLE historique (
    id_historique INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER,
    action TEXT NOT NULL,
    table_concernee TEXT NOT NULL,
    id_element INTEGER,
    description TEXT,
    date_action TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (id_utilisateur)
        REFERENCES utilisateurs(id_utilisateur)
);
