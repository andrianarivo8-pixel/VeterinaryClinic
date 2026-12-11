* [ ] 

Binôme : 3929 (initialisation, pages, connexion) et 4190 (base de données, partie métier)

`[ ]` à faire, `[x]` fait

## Structure du projet

```
clinique/
├── public/index.php            # point d’entrée Flight
├── app/
│   ├── config/                # bootstrap.php, routes.php, services.php, config.php
│   ├── Controller/            # ProprietaireController.php, ...
│   ├── Model/                 # Proprietaire.php, ...
│   ├── views/                 # layout.php, proprietaires/liste.php, ...
│   ├── Middleware/            # AuthMiddleware.php, RoleMiddleware.php
│   └── Utils/                 # Config.php, DatabaseFactory.php, ...
├── database/schema.sql
├── database/seed.sql
├── migrations/
├── tests/Unit/
├── docs/maquettes/
├── README.md
└── SECURITY.md
```

---

## Phase 1 – Mise en place (étapes 1 à 4 du suivi)

### Étape 1 – Organisation (3929)

- [X] Choisir le contexte : **Docteur Pet**, nom du projet
- [X] Créer le dépôt Git, ajouter 4190 comme collaborateur
- [X] `.gitignore` : `vendor/`, `database/clinique.db` (4190)
- [X] Écrire les règles de travail (branches, commits) dans `README.md`
- [X] Remplir l'identité du binôme dans `avancement.md`

### Étape 2 – Environnement (ensemble)

- [X] Installer PHP et Composer, noter les versions
- [X] Vérifier SQLite : `php -m | grep -i sqlite` (doit afficher `pdo_sqlite`)
- [X] Vérifier `sqlite3 --version`
- [X] Comparer les versions entre 3929 et 4190

### Étape 3 – Premier « Hello » Flight (3929)

- [X] `composer require flightphp/core`
- [X] Créer `public/index.php` avec une route `/` qui affiche « Bonjour »
- [X] Lancer : `php -S localhost:8000 -t public`
- [X] Choisir **minimal ou squelette** (barrer l'autre dans `avancement.md`
- [X] Écrire en 3 lignes le trajet d'une requête (navigateur → route → réponse)

### Étape 4 – Cahier des charges et recherche

- [X] Lire le cahier des charges et le catalogue des fonctionnalités (ensemble)
- [X] Définir les rôles et le tableau des droits dans `docs/droits_roles.md` (4190)

- 4 rôles avec compte (ceux du fichier de fonctionnalités) :
  - **Utilisateur** : enregistre les propriétaires et les animaux
  - **Vétérinaire** : gère les consultations et les prescriptions
  - **Gestionnaire** : consulte les statistiques et gère les produits
  - **Administrateur** : gère les comptes et les rôles
- **Visiteur** : pas de compte (accès seulement à la connexion)
- Tableau des droits : colonnes Visiteur, Utilisateur, Vétérinaire, Gestionnaire, Administrateur (une colonne Vétérinaire ajoutée au modèle du fichier d'avancement)

## Phase 2 – Base de données SQLite (étape 5) – **4190**

### Choix pour la base (à écrire dans `avancement.md`)

- Un animal peut avoir plusieurs propriétaires (un couple par exemple), donc table de liaison réelle `animal_proprio`
- Suppression logique prévue avec une future colonne `archive` pour les entités concernées ; le schéma actuel ne possède pas encore cette colonne
- Les statuts sont juste une colonne `statut`, pas de table à part

### Tables créées (`database/schema.sql`)

- [X] `roles(id_role, nom)` : 4 lignes (VETERINAIRE, UTILISATEUR, GESTIONNAIRE, ADMINISTRATEUR).
- [X] `utilisateurs(id_utilisateur, nom, prenom, mail UNIQUE, mdp)`
- [X] `utilisateur_role(id_utilisateur, id_role)` : liaison utilisateurs ↔ rôles.
- [X] `proprietaires(id_proprietaire, nom, prenom, telephone, adresse, mail)`
- [X] `especes(id_espece, nom)` · `races(id_race, id_espece, nom)`
- [X] `animaux(id_animal, nom, naissance, id_race, sexe)`
- [X] `animal_proprio(id_animal_proprio, id_animal, id_proprietaire)` : liaison unique animal ↔ propriétaire, sans colonne `principal`.
- [X] `veterinaires(id_veterinaire, id_utilisateur)` · `specialites(id_specialite, nom)` · `veto_specialite(id_veterinaire, id_specialite)`
- [X] `rendezvous(id_rendezvous, id_animal, id_veterinaire, date_rendezvous, motif, statut)`
- [X] `consultations(id_consultation, id_animal, id_veterinaire, date_consultation, symptomes, diagnostique, observations, prix_consultation)`
- [X] `prescriptions(id_prescription, id_consultation, medicament, posologie, duree)`
- [X] `vaccins(id_vaccin, nom, description)` · `vaccinations(id_vaccination, id_animal, id_vaccin, id_veterinaire, date_vaccination, date_rappel, observations)`
- [X] `produits(id_produit, nom, description, prix_unitaire)`
- [X] `ventes(id_vente, id_proprietaire, date_vente)` · `vente_lignes(id_vente_ligne, id_vente, id_produit, quantite, prix_unitaire)`
- [X] `historique(id_historique, id_utilisateur, action, table_concernee, id_element, description, date_action)`

Exemple réel de la liaison animal ↔ propriétaires :

```sql
CREATE TABLE animal_proprio (
  id_animal_proprio INTEGER PRIMARY KEY AUTOINCREMENT,
  id_animal INTEGER NOT NULL REFERENCES animaux(id_animal),
  id_proprietaire INTEGER NOT NULL REFERENCES proprietaires(id_proprietaire),
  UNIQUE (id_animal, id_proprietaire)
);
```

### Commandes SQLite de la base

```bash
# Créer la base depuis les scripts
sqlite3 database/clinique.db < database/schema.sql
sqlite3 database/clinique.db < database/seed.sql

# Vérifier
sqlite3 database/clinique.db ".tables"
sqlite3 database/clinique.db ".schema animaux"
sqlite3 database/clinique.db "SELECT * FROM proprietaires LIMIT 5;"

# Recréer la base de zéro (après modification du schéma)
rm database/clinique.db
sqlite3 database/clinique.db < database/schema.sql && sqlite3 database/clinique.db < database/seed.sql

# Contrôler les clés étrangères
sqlite3 database/clinique.db "PRAGMA foreign_key_check;"
```

> `PRAGMA foreign_keys = ON;` à exécuter **à chaque connexion** (dans `database/schema.sql` et via `App\Utils\DatabaseFactory`).

### Tâches

- [ ] Dessiner le modèle → `docs/modele_donnees.png` (4190)
- [X] Écrire `base/schema.sql` avec types, clés, contraintes, index (4190)
- [X] Écrire `base/seed.sql` : 5 propriétaires, 8 animaux (dont 1 avec 2 propriétaires), 4 rôles, 2 vétérinaires (compte avec le rôle vétérinaire), produits… (4190)
- [ ] Mots de passe du seed hachés avec `password_hash()` (générés via PHP CLI)

  ================================================================

---

## Phase 3 – Première entité de bout en bout : propriétaires (étape 6)

Dans le fichier de suivi on parle de « clients », ici c'est les **propriétaires**.

### 3929 – Lecture

- [X] `app/Model/Proprietaire.php` : `tous($page, $recherche)`, `trouver($id)`, `compter()`
- [X] `app/Controller/ProprietaireController.php` : `lister()`, `afficher($id)`
- [X] Vue `app/views/proprietaires/liste.php` (tableau, recherche nom/prénom/téléphone, tri)
- [X] **Pagination** (`LIMIT/OFFSET`, nombre de résultats)
- [X] Vue `app/views/proprietaires/detail.php` (infos + animaux associés)
- [X] **Page 404** `app/views/erreurs/404.php` pour identifiant inexistant (`$app->halt()` / retour 404)
- [X] Mise en page commune `app/views/layout.php` (menu, fil d’Ariane)

### 4190 – Écriture

- [X] Méthodes du modèle `app/Model/Proprietaire.php` : `creer($donnees)`, `modifier($id, $donnees)`, `archiver($id)`
- [X] Contrôleur `app/Controller/ProprietaireController.php` : `formulaireCreation()`, `enregistrer()`, `formulaireModification($id)`, `mettreAJour($id)`, `archiver($id)`
- [X] Vue `app/views/proprietaires/formulaire.php` (création + modification, erreurs près des champs, valeurs conservées)
- [ ] **Validation côté serveur** : `app/Utils/Validator.php` (obligatoire, e-mail valide, téléphone)
- [ ] **Suppression avec confirmation** : page `app/views/proprietaires/confirmer_archivage.php`
- [ ] Empêcher la double soumission (jeton de formulaire)

### Ensemble

- [X] Expliquer nos choix techniques dans `avancement.md` (organisation, erreurs, validation)
- [X] Remplir le tableau d’étape 6 (qui a fait quoi, dates)

---

## Phase 4 – Authentification et rôles (étape 7)

### 3929

- [X] `app/Controller/AuthController.php` : `formulaireInscription()`, `inscrire()`, `formulaireConnexion()`, `connecter()`, `deconnecter()`
- [X] Vues `app/views/auth/inscription.php`, `app/views/auth/connexion.php`
- [X] `password_hash()` / `password_verify()`, session démarrée dans `app/config/bootstrap.php`
- [X] Expiration de session + limitation des tentatives de connexion

### 4190

- [X] `app/Middleware/AuthMiddleware.php` : refuse si non connecté
- [X] `app/Middleware/RoleMiddleware.php` : `exiger('gestionnaire')` sur chaque route
- [ ] Empêcher un utilisateur de changer son propre rôle
- [X] Page `app/views/erreurs/403.php`
- [ ] **Test de sécurité** : changer l’identifiant dans l’adresse, accéder à une route administrateur en visiteur → noter le résultat dans `avancement.md`

---

## Plan de reprise après l'avancement du 08/12/2026

Le fichier `Flightphp-Avancement-20261208.md` sert de grille de rendu. Le
présent projet conserve toutefois ses noms et ses choix réels :
`proprietaires`, `animaux`, `produits`, `ventes` et `vente_lignes` (et non
les noms génériques `clients`, `categories`, `orders`).

### Priorité 0 – terminer le niveau 1 avant les nouveaux modules

| Tâche                                                                 | Responsable | Condition de validation                                              |
| ---------------------------------------------------------------------- | ----------- | -------------------------------------------------------------------- |
| Finaliser création, modification et archivage des propriétaires      | 3929        | Formulaires, validation serveur, confirmation et tests passent       |
| Ajouter `AuthMiddleware`, `RoleMiddleware` et la page 403          | 4190        | Visiteur et rôle insuffisant refusés côté serveur                |
| Tester qu'un utilisateur ne peut pas modifier son propre rôle         | 4190        | Test de sécurité documenté dans le suivi                          |
| Vérifier la recréation de SQLite avec `schema.sql` et `seed.sql` | 4190        | Base recréée, clés étrangères contrôlées, comptes utilisables |
| Mettre à jour README, suivi d'avancement et répartition réelle      | Ensemble    | Installation et parcours de démonstration reproductibles            |

### Décisions à prendre avant les phases métier

- [X] Confirmer que le vétérinaire possède un compte avec le rôle `VETERINAIRE` et une fiche `veterinaires` séparée.
- [X] Confirmer que les ventes concernent les produits uniquement ; la facturation des consultations est reportée ou intégrée explicitement.
- [X] Décider si catégories, fournisseurs, mouvements de stock, factures et paiements restent hors périmètre. Ne pas créer ces tables sans décision du binôme.
- [X] Décider les règles d'archivage : conserver l'historique médical d'un animal et éviter les suppressions incohérentes des données liées.
- [ ] Choisir les comptes de démonstration à documenter sans mettre de secret réel dans Git.

## Phase 5 – Maquettes et retours visuels (étape 8)

- [X] Croquis des écrans principaux dans `docs/maquettes/` (ensemble)
- [X] Couleurs, police, composants : `public/css/style.css` + décisions dans `avancement.md` (3929)
- [ ] Messages flash succès / erreur : `app/Utils/FlashMessages.php` (4190)
- [ ] État « liste vide » : `app/views/composants/liste_vide.php` (3929)
- [ ] Indicateur de chargement / retour après action (4190)

---

## Répartition synthétique des modules métier

Pour chaque module, reprendre la même organisation que pour les propriétaires : `app/Model/`, `app/Controller/`, vues PHP `liste / detail / formulaire`, archivage ou annulation, droits par rôle.

| Module                                                                                                | Fichiers principaux                                                                                                                                                                                                                        | Qui            |
| ----------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | -------------- |
| Animaux (plusieurs propriétaires, fiche, historique médical)                                        | `app/Model/Animal.php`, `app/Controller/AnimalController.php`, `app/views/animaux/liste.php`, `app/views/animaux/detail.php`, `app/views/animaux/formulaire.php`, méthodes `ajouterProprietaire()`, `retirerProprietaire()` | **3929** |
| Liste des vétérinaires et leurs consultations (filtre sur `utilisateurs` par rôle vétérinaire) | `app/Model/User.php`, méthodes `veterinaires()`, `app/Controller/VeterinarianController.php`, vues PHP `liste.php` / `detail.php`                                                                                               | **4190** |
| Rendez-vous (`rendezvous`)                                                                          | `app/Model/Appointment.php`, `app/Controller/AppointmentController.php`, vues PHP `liste.php`, `detail.php`, `formulaire.php`                                                                                                    | **3929** |
| Consultations                                                                                         | `app/Model/Consultation.php`, `app/Controller/ConsultationController.php`, vues PHP `liste.php`, `detail.php`, `formulaire.php`                                                                                                  | **4190** |
| Prescriptions (plusieurs médicaments)                                                                | `app/Model/Prescription.php`, `app/Controller/PrescriptionController.php`, vues PHP `liste.php`, `detail.php`, `formulaire.php`                                                                                                  | **4190** |
| Vaccinations et rappels à venir                                                                      | `app/Model/Vaccination.php`, `app/Controller/VaccinationController.php`, vues PHP `liste.php`, `detail.php`, `formulaire.php`                                                                                                    | **3929** |
| Produits (stock et prix unitaire)                                                                     | Table `produits` ; `app/Model/Product.php`, `app/Controller/ProductController.php`, vues PHP `liste.php`, `detail.php`, `formulaire.php`                                                                                       | **3929** |
| Ventes (lignes, quantités, prix unitaire)                                                            | Tables `ventes` et `vente_lignes` ; `app/Model/Sale.php`, `app/Controller/SaleController.php`, vues PHP `liste.php`, `detail.php`, `formulaire.php`                                                                          | **4190** |
| Utilisateurs (rôles, statut)                                                                         | `app/Model/User.php`, `app/Controller/UserController.php`, vues PHP `liste.php`, `detail.php`, `formulaire.php`                                                                                                                  | **3929** |
| Profil et paramètres (changer mot de passe, vérifier l’ancien)                                     | `app/Controller/ProfileController.php`, `app/views/profil/` : `show.php`, `edit.php`, `change_password.php`                                                                                                                      | **3929** |
| Tableau de bord (comptages, revenus, stock faible, période)                                          | `app/Controller/DashboardController.php`, `app/views/dashboard.php`                                                                                                                                                                    | **4190** |
| Journal des actions (`historique`)                                                                  | Table `historique` ; `app/Utils/ActionJournal.php`, `app/Controller/TrashController.php`, vues PHP `journal.php`, `corbeille.php`                                                                                                | **4190** |

## Phase 6 – Validation du rendu et préparation de la démonstration (étapes 9 et 10)

### 3929

- [ ] Finaliser la charte : couleurs, boutons, champs, tableaux et messages dans `public/css/style.css`.
- [ ] Vérifier l'affichage mobile des écrans d'authentification, propriétaires, animaux, rendez-vous et profil.
- [ ] Préparer les maquettes dans `docs/maquettes/` et vérifier leur correspondance avec les vues.
- [ ] Préparer le scénario utilisateur : inscription, connexion, propriétaire, animal, retour à la liste et profil.

### 4190

- [ ] Vérifier les totaux du tableau de bord avec les listes et les requêtes SQL.
- [ ] Tester les refus 403, les données archivées et les actions interdites.
- [ ] Vérifier `schema.sql`, `seed.sql`, les migrations et les comptes de démonstration.
- [ ] Préparer le scénario gestionnaire/vétérinaire : consultation, prescription, produit et vente.

### Ensemble

- [ ] Faire un test complet sur une base SQLite recréée de zéro.
- [ ] Corriger les liens morts, les erreurs 404, les traces techniques et les messages incompréhensibles.
- [ ] Mettre à jour README, `SECURITY.md`, `avancement.md` et la section « Usage de l'IA ».
- [ ] Exécuter `composer check`, corriger les tests et PHPStan, puis préparer le dernier commit.

## Phase 7 – Détail des modules métier suivants

### Animaux — 3929

- [X] Modèle `Animal` : liste paginée, recherche, filtres espèce/race/propriétaire, détail et archivage.
- [X] Contrôleur et routes : liste, détail, création, modification et archivage.
- [X] Vues `liste`, `detail`, `formulaire` avec plusieurs propriétaires.
- [X] Actions `ajouterProprietaire()` et `retirerProprietaire()` avec contrôle des doublons.
- [X] Liens vers consultations, vaccinations et historique médical depuis la fiche.
- [X] Tests du modèle et du contrôleur ajoutés ; les autorisations utilisent le middleware existant.

### Vétérinaires et utilisateurs — 4190 puis 3929

- [ ] 4190 : modèle `User`/vétérinaire et recherche des utilisateurs ayant le rôle VETERINAIRE.
- [ ] 4190 : contrôleur et vues de consultation des vétérinaires et de leurs consultations.
- [ ] 3929 : écran d'administration des utilisateurs, rôles et statut du compte.
- [ ] 4190 : empêcher définitivement la modification de son propre rôle.
- [ ] Ensemble : tests de visibilité selon le rôle.

### Rendez-vous — 3929

- [X] Modèle `Appointment` : création, modification, recherche par date/vétérinaire/statut et annulation.
- [X] Contrôleur et vues `liste`, `detail`, `formulaire`.
- [X] Vérifier l'animal et le vétérinaire avant l'enregistrement ; le propriétaire est récupéré par la liaison de l'animal.
- [X] Gérer les statuts en attente, confirmé, honoré, non honoré et annulé.
- [X] Tests de validation et d'accès.

### Consultations et prescriptions — 4190

- [ ] Modèle `Consultation` : création, modification, détail et historique par animal/vétérinaire.
- [ ] Modèle `Prescription` : plusieurs médicaments, posologie et durée.
- [ ] Contrôleurs et vues des consultations et prescriptions.
- [ ] Vérifier les associations animal/vétérinaire/consultation côté serveur.
- [ ] Tester qu'un rôle non vétérinaire ne peut pas modifier une consultation.

### Vaccinations — 3929

- [X] Modèle `Vaccination` et recherche des rappels à venir.
- [X] Contrôleur et vues `liste`, `detail`, `formulaire`.
- [X] Vérifier l'animal, le vaccin et le vétérinaire avant insertion.
- [X] Afficher la date de rappel et l'historique depuis la fiche de l'animal.
- [X] Tests des dates et des droits ; module réservé au rôle `VETERINAIRE` côté serveur.

### Produits et ventes — 3929 puis 4190

- [X] 3929 : modèle, contrôleur et vues `Product` : liste, détail, création, modification, prix et stock faible.
- [X] 3929 : appliquer les droits de lecture/écriture ; module réservé au rôle `GESTIONNAIRE` côté serveur.
- [ ] 4190 : modèle, contrôleur et vues `Sale` avec plusieurs lignes et quantités.
- [ ] 4190 : copier le prix unitaire au moment de la vente et recalculer le total côté serveur.
- [ ] Ensemble : empêcher une suppression incohérente d'un produit référencé dans une vente.

### Profil et paramètres — 3929

- [ ] `ProfileController` et vues `show`, `edit`, `change_password`.
- [ ] Modifier nom, prénom, e-mail et téléphone sans accepter de champ rôle.
- [ ] Changer le mot de passe uniquement après vérification de l'ancien.
- [ ] Régénérer la session après changement sensible et tester les sessions expirées.

### Tableau de bord — 4190

- [ ] `DashboardController` et vue `dashboard.php`.
- [ ] Afficher propriétaires, animaux, consultations du jour, rendez-vous en attente, revenus, ventes récentes et stock faible.
- [ ] Ajouter le filtre de période et un graphique adapté.
- [ ] Vérifier les totaux avec les listes et documenter la requête SQL principale dans l'avancement.

### Journal et corbeille — 4190

- [ ] `ActionJournal` pour créations, modifications, archivages, restaurations et changements de rôle.
- [ ] `TrashController` et vues `journal.php`, `corbeille.php`.
- [ ] Réserver suppression définitive et restauration à l'administrateur.
- [ ] Conserver auteur, date, table concernée et identifiant de l'élément.
- [ ] Tester les dépendances avant suppression définitive.

### Règle commune à chaque module

- [ ] Lire l'`AGENTS.md` du dossier avant toute modification.
- [ ] Ajouter modèle, contrôleur, routes, vues, validation serveur et tests dans la même tâche.
- [ ] Utiliser des requêtes préparées et échapper toutes les valeurs dans les vues.
- [ ] Ajouter pagination, recherche et état vide lorsqu'il s'agit d'une liste.
- [ ] Appliquer les droits côté serveur, pas uniquement en masquant un bouton.
- [ ] Lancer `composer test` et `composer analyse` après chaque module.

## Dans quel ordre

1. 3929 termine l'écriture des propriétaires pendant que 4190 termine l'authentification, les rôles et les protections de routes.
2. Ensemble, valider le niveau 1, les décisions de périmètre et la base SQLite recréée.
3. 3929 réalise les animaux, rendez-vous, vaccinations et profil ; 4190 réalise vétérinaires, consultations, prescriptions, ventes et sécurité métier.
4. Ensemble, intégrer les messages, les listes, les retours visuels et les tests de parcours.
5. 4190 réalise le tableau de bord, le journal et la corbeille ; 3929 finalise l'interface et les maquettes.
6. Ensemble, exécuter la démonstration complète et renseigner le fichier d'avancement.
