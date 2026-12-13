-- Active: 1796793703739@@127.0.0.1@3306
PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

-- =========================================
-- 1. ROLES
-- =========================================

INSERT INTO roles (id_role, nom) VALUES
(1, 'VETERINAIRE'),
(2, 'UTILISATEUR'),
(3, 'GESTIONNAIRE'),
(4, 'ADMINISTRATEUR');


-- =========================================
-- 2. UTILISATEURS
-- =========================================

INSERT INTO utilisateurs
(id_utilisateur, nom, prenom, mail, mdp, telephone)
VALUES
(1, 'Rakoto', 'Jean', 'jean.veto@clinique.mg',
 '$2y$12$Dur6j35eOCnNYdFhhOb/ye2KIQ1i5c1tl1fjsMETJ6gpJU2y7CT8.', '0340000001'),
(2, 'Rabe', 'Marie', 'marie.employe@clinique.mg',
 '$2y$12$jJq4qVYBi1Ez92zczD.HlOrvM1QlWJZA6ShvSvfD1YK.jWCtq2nSG', '0340000002'),
(3, 'Andria', 'Paul', 'paul.gestion@clinique.mg',
 '$2y$12$x2Qea5Q6yPAJi8yA/EEniOW12QIno9dvex.hU3JCidhgeBP1K4XpS', '0340000003'),
(4, 'Rasoanaivo', 'Luc', 'luc.admin@clinique.mg',
 '$2y$12$vLwMwcnNLY2Z/q.PsLiVHOODsDixx1zvKa2KG.78IM75bN90NPNES', '0340000004');


-- =========================================
-- 3. UTILISATEUR_ROLE
-- =========================================

INSERT INTO utilisateur_role
(id_utilisateur, id_role)
VALUES
(1, 1),
(2, 2),
(3, 3),
(4, 4);


-- =========================================
-- 4. PROPRIETAIRES
-- =========================================

INSERT INTO proprietaires
(id_proprietaire, nom, prenom, telephone, adresse, mail)
VALUES
(1, 'Randria', 'Nadia', '0341234567', 'Antananarivo', 'nadia@gmail.com'),
(2, 'Rakotomalala', 'Hery', '0331234567', 'Anjomakely', 'hery@gmail.com'),
(3, 'Razanakoto', 'Lina', '0321234567', 'Ambohimanarina', 'lina@gmail.com');


-- =========================================
-- 5. ESPECES
-- =========================================

INSERT INTO especes (id_espece, nom) VALUES
(1, 'Chien'),
(2, 'Chat'),
(3, 'Lapin');


-- =========================================
-- 6. RACES
-- =========================================

INSERT INTO races (id_race, id_espece, nom) VALUES
(1, 1, 'Berger allemand'),
(2, 1, 'Labrador'),
(3, 2, 'Persan'),
(4, 2, 'Siamois'),
(5, 3, 'Lapin nain');


-- =========================================
-- 7. ANIMAUX
-- =========================================

INSERT INTO animaux
(id_animal, nom, naissance, id_race, sexe)
VALUES
(1, 'Rex', '2022-03-15', 1, 'Male'),
(2, 'Mimi', '2023-06-20', 3, 'Femelle'),
(3, 'Max', '2021-01-10', 2, 'Male'),
(4, 'Luna', '2024-02-05', 4, 'Femelle'),
(5, 'Flocon', '2023-09-12', 5, 'Male');


-- =========================================
-- 8. ANIMAL_PROPRIO
-- =========================================

INSERT INTO animal_proprio
(id_animal_proprio, id_animal, id_proprietaire)
VALUES
(1, 1, 1),
(2, 2, 1),
(3, 3, 2),
(4, 4, 3),
(5, 5, 2);


-- =========================================
-- 9. VETERINAIRES
-- =========================================

INSERT INTO veterinaires (id_veterinaire, id_utilisateur)
VALUES
(1, 1);


-- =========================================
-- 10. SPECIALITES
-- =========================================

INSERT INTO specialites (id_specialite, nom) VALUES
(1, 'Chirurgie vétérinaire'),
(2, 'Dermatologie'),
(3, 'Médecine générale');


-- =========================================
-- 11. VETO_SPECIALITE
-- =========================================

INSERT INTO veto_specialite (id_veterinaire, id_specialite)
VALUES
(1, 1),
(1, 3);


-- =========================================
-- 12. RENDEZVOUS
-- =========================================

INSERT INTO rendezvous
(id_rendezvous, id_animal, id_veterinaire,
 date_rendezvous, motif, statut)
VALUES
(1, 1, 1, '2026-12-08 09:00:00', 'Contrôle général', 'Confirmé'),
(2, 2, 1, '2026-12-08 10:00:00', 'Vaccination', 'En attente'),
(3, 3, 1, '2026-12-09 14:00:00', 'Problème digestif', 'Confirmé');


-- =========================================
-- 13. CONSULTATIONS
-- =========================================

INSERT INTO consultations
(id_consultation, id_animal, id_veterinaire,
 date_consultation, symptomes, diagnostique,
 observations, prix_consultation)
VALUES
(1, 1, 1, '2026-12-01',
 'Fatigue et perte d''appétit',
 'Infection digestive',
 'Repos et surveillance recommandés',
 30000),

(2, 2, 1, '2026-12-02',
 'Démangeaisons',
 'Irritation cutanée',
 'Surveiller l''évolution',
 25000),

(3, 3, 1, '2026-12-03',
 'Vomissements',
 'Trouble digestif',
 'Alimentation adaptée',
 35000);


-- =========================================
-- 14. PRESCRIPTIONS
-- =========================================

INSERT INTO prescriptions
(id_prescription, id_consultation, medicament, posologie, duree)
VALUES
(1, 1, 'Médicament digestif', '1 comprimé par jour', '5 jours'),
(2, 2, 'Crème dermatologique', 'Application matin et soir', '7 jours'),
(3, 3, 'Traitement anti-vomitif', 'Selon prescription', '3 jours');


-- =========================================
-- 15. VACCINS
-- =========================================

INSERT INTO vaccins
(id_vaccin, nom, description)
VALUES
(1, 'Vaccin antirabique', 'Protection contre la rage'),
(2, 'Vaccin polyvalent chien', 'Protection contre plusieurs maladies canines'),
(3, 'Vaccin typhus chat', 'Protection contre le typhus félin');


-- =========================================
-- 16. VACCINATIONS
-- =========================================

INSERT INTO vaccinations
(id_vaccination, id_animal, id_vaccin, id_veterinaire,
 date_vaccination, date_rappel, observations)
VALUES
(1, 1, 1, 1, '2026-11-01', '2027-11-01', 'Vaccination effectuée'),
(2, 2, 3, 1, '2026-11-15', '2027-11-15', 'Aucun effet secondaire'),
(3, 3, 2, 1, '2026-10-20', '2027-10-20', 'Rappel annuel');


-- =========================================
-- 17. PRODUITS
-- =========================================

INSERT INTO produits
(id_produit, nom, description, prix_unitaire, stock)
VALUES
(1, 'Croquettes chien', 'Sac de croquettes pour chien', 45000, 12),
(2, 'Croquettes chat', 'Sac de croquettes pour chat', 35000, 8),
(3, 'Shampoing vétérinaire', 'Shampoing pour animaux', 20000, 3),
(4, 'Collier antiparasitaire', 'Collier contre les parasites', 25000, 0),
(5, 'Jouet pour animaux', 'Jouet pour chien et chat', 10000, 15);


-- =========================================
-- 18. VENTES
-- =========================================

INSERT INTO ventes
(id_vente, id_proprietaire, date_vente)
VALUES
(1, 1, '2026-12-04 10:30:00'),
(2, 2, '2026-12-05 14:15:00'),
(3, 3, '2026-12-06 09:45:00');


-- =========================================
-- 19. VENTE_LIGNES
-- =========================================

INSERT INTO vente_lignes
(id_vente_ligne, id_vente, id_produit, quantite, prix_unitaire)
VALUES
(1, 1, 1, 2, 45000),
(2, 1, 3, 1, 20000),
(3, 2, 2, 1, 35000),
(4, 2, 4, 2, 25000),
(5, 3, 5, 3, 10000);


-- =========================================
-- 20. HISTORIQUE
-- =========================================

INSERT INTO historique
(id_historique, id_utilisateur, action,
 table_concernee, id_element, description, date_action)
VALUES
(1, 4, 'CREATION', 'utilisateurs', 1,
 'Création du compte du vétérinaire Jean Rakoto',
 '2026-11-20 08:00:00'),

(2, 2, 'AJOUT', 'proprietaires', 1,
 'Enregistrement du propriétaire Nadia Randria',
 '2026-11-21 09:30:00'),

(3, 1, 'AJOUT', 'consultations', 1,
 'Ajout de la consultation de Rex',
 '2026-12-01 10:00:00'),

(4, 1, 'AJOUT', 'vaccinations', 1,
 'Vaccination de Rex contre la rage',
 '2026-11-01 11:00:00'),

(5, 3, 'AJOUT', 'ventes', 1,
 'Enregistrement de la vente numéro 1',
 '2026-12-04 10:30:00');

COMMIT;
