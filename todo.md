TODO - Clinique vétérinaire (FlightPHP + SQLite)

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

- Un animal peut avoir plusieurs propriétaires (un couple par exemple), donc table de liaison `animal_proprietaire`
- Suppression logique (colonne `archive`) pour propriétaires, animaux et produits, on garde toujours l'historique médical
- Les statuts sont juste une colonne `statut`, pas de table à part

### Tables à créer (`database/schema.sql`)

- [X] `roles(id, nom)` : 4 lignes (utilisateur, veterinaire, gestionnaire, administrateur).
- [X] `utilisateurs(id, nom, prenom, email UNIQUE, mot_de_passe, telephone, role_id, actif)`
- [X] `proprietaires(id, nom, prenom, telephone, adresse, email)`
- [X] `especes(id, nom)` · `races(id, nom, espece_id)`
- [X] `animaux(id, nom, race_id, sexe, date_naissance)`
- [ ] **`animal_proprietaire(animal_id, proprietaire_id, principal)`** – clé primaire `(animal_id, proprietaire_id)`
- [ ] `rendez_vous(id, animal_id, proprietaire_id, veterinaire_id (→ utilisateurs), date_heure, motif, statut)`
- [ ] `consultations(id, animal_id, veterinaire_id (→ utilisateurs), rendez_vous_id NULL, date, motif, symptomes, diagnostic, observations, poids)`
- [ ] `prescriptions(id, consultation_id, recommandations)` · `lignes_prescription(id, prescription_id, medicament, dose, frequence, duree)`
- [ ] `vaccins(id, nom)` · `vaccinations(id, animal_id, vaccin_id, veterinaire_id (→ utilisateurs), date_administration, date_rappel)`
- [ ] `categories(id, nom, archive)` · `produits(id, nom, reference UNIQUE, categorie_id, prix, stock, seuil_alerte, archive)`
- [ ] `commandes(id, proprietaire_id, date, statut)` · `lignes_commande(id, commande_id, produit_id, quantite, prix_unitaire)`
- [ ] `paiements(id, commande_id, montant, date, mode)`
- [ ] `journal_actions(id, utilisateur_id, action, table_cible, cible_id, date)`

Exemple pour la liaison animal ↔ propriétaires :

```sql
CREATE TABLE animal_proprietaire (
  animal_id INTEGER NOT NULL REFERENCES animaux(id),
  proprietaire_id INTEGER NOT NULL REFERENCES proprietaires(id),
  principal INTEGER NOT NULL DEFAULT 0,
  PRIMARY KEY (animal_id, proprietaire_id)
);
```

### Commandes de la base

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
- [ ] Écrire `database/schema.sql` avec types, clés, contraintes, index (4190)
- [ ] Écrire `database/seed.sql` : 5 propriétaires, 8 animaux (dont 1 avec 2 propriétaires), 4 rôles, 2 vétérinaires (compte avec le rôle vétérinaire), produits… (4190)
- [ ] Configurer la connexion PDO dans `app/Utils/DatabaseFactory.php` avec `ERRMODE_EXCEPTION` + clés étrangères (4190)
- [ ] Mots de passe du seed hachés (`password_hash`) – générer via un petit script `database/generer_hash.php` (4190)

---

## Phase 3 – Première entité de bout en bout : propriétaires (étape 6)

Dans le fichier de suivi on parle de « clients », ici c'est les propriétaires.

### 3929 – Lecture

- [X] `app/Model/Proprietaire.php` : `tous($page, $recherche)`, `trouver($id)`, `compter()`
- [X] `app/Controller/ProprietaireController.php` : `lister()`, `afficher($id)`
- [X] Vue `app/views/proprietaires/liste.php` (tableau, recherche nom/prénom/téléphone, tri)
- [X] **Pagination** (`LIMIT/OFFSET`, nombre de résultats)
- [X] Vue `app/views/proprietaires/detail.php` (infos + animaux associés)
- [X] **Page 404** `app/views/erreurs/404.php` pour identifiant inexistant (`$app->halt()` / retour 404)
- [X] Mise en page commune `app/views/layout.php` (menu, fil d’Ariane)

### 4190 – Écriture

- [ ] Méthodes du modèle `app/Model/Proprietaire.php` : `creer($donnees)`, `modifier($id, $donnees)`, `archiver($id)`
- [ ] Contrôleur `app/Controller/ProprietaireController.php` : `formulaireCreation()`, `enregistrer()`, `formulaireModification($id)`, `mettreAJour($id)`, `archiver($id)`
- [ ] Vue `app/views/proprietaires/formulaire.php` (création + modification, erreurs près des champs, valeurs conservées)
- [ ] **Validation côté serveur** : `app/Utils/Validator.php` (obligatoire, e-mail valide, téléphone)
- [ ] **Suppression avec confirmation** : page `app/views/proprietaires/confirmer_archivage.php`
- [ ] Empêcher la double soumission (jeton de formulaire)

### Ensemble

- [ ] Expliquer nos choix techniques dans `avancement.md` (organisation, erreurs, validation)
- [ ] Remplir le tableau d’étape 6 (qui a fait quoi, dates)

---

## Phase 4 – Authentification et rôles (étape 7)

### 3929

- [ ] `app/Controller/AuthController.php` : `formulaireInscription()`, `inscrire()`, `formulaireConnexion()`, `connecter()`, `deconnecter()`
- [ ] Vues `app/views/auth/inscription.php`, `app/views/auth/connexion.php`
- [ ] `password_hash()` / `password_verify()`, session démarrée dans `app/config/bootstrap.php`
- [ ] Expiration de session + limitation des tentatives de connexion

### 4190

- [ ] `app/Middleware/AuthMiddleware.php` : refuse si non connecté
- [ ] `app/Middleware/RoleMiddleware.php` : `exiger('gestionnaire')` sur chaque route
- [ ] Empêcher un utilisateur de changer son propre rôle
- [ ] Page `app/views/erreurs/403.php`
- [ ] **Test de sécurité** : changer l’identifiant dans l’adresse, accéder à une route administrateur en visiteur → noter le résultat dans `avancement.md`

---

## Phase 5 – Maquettes et retours visuels (étape 8)

- [ ] Croquis des écrans principaux dans `docs/maquettes/` (ensemble)
- [ ] Couleurs, police, composants : `public/css/style.css` + décisions dans `avancement.md` (3929)
- [ ] Messages flash succès / erreur : `app/Utils/FlashMessages.php` (4190)
- [ ] État « liste vide » : `app/views/composants/liste_vide.php` (3929)
- [ ] Indicateur de chargement / retour après action (4190)

---

## Phase 7 – Modules métier suivants

Pour chaque module, reprendre la même organisation que pour les propriétaires : `app/Model/`, `app/Controller/`, vues PHP `liste / detail / formulaire`, archivage ou annulation, droits par rôle.

| Module                                                                                                | Fichiers principaux                                                                                                                                                                                                                        | Qui            |
| ----------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | -------------- |
| Animaux (plusieurs propriétaires, fiche, historique médical)                                        | `app/Model/Animal.php`, `app/Controller/AnimalController.php`, `app/views/animaux/liste.php`, `app/views/animaux/detail.php`, `app/views/animaux/formulaire.php`, méthodes `ajouterProprietaire()`, `retirerProprietaire()` | **3929** |
| Liste des vétérinaires et leurs consultations (filtre sur `utilisateurs` par rôle vétérinaire) | `app/Model/User.php`, méthodes `veterinaires()`, `app/Controller/VeterinarianController.php`, vues PHP `liste.php` / `detail.php`                                                                                               | **4190** |
| Rendez-vous (créer, confirmer, annuler, honoré / non honoré, du jour)                              | `app/Model/Appointment.php`, `app/Controller/AppointmentController.php`, vues PHP `liste.php`, `detail.php`, `formulaire.php`                                                                                                    | **3929** |
| Consultations                                                                                         | `app/Model/Consultation.php`, `app/Controller/ConsultationController.php`, vues PHP `liste.php`, `detail.php`, `formulaire.php`                                                                                                  | **4190** |
| Prescriptions (plusieurs médicaments)                                                                | `app/Model/Prescription.php`, `app/Controller/PrescriptionController.php`, vues PHP `liste.php`, `detail.php`, `formulaire.php`                                                                                                  | **4190** |
| Vaccinations et rappels à venir                                                                      | `app/Model/Vaccination.php`, `app/Controller/VaccinationController.php`, vues PHP `liste.php`, `detail.php`, `formulaire.php`                                                                                                    | **3929** |
| Catégories et produits (stock faible)                                                                | `app/Model/Product.php`, `app/Controller/ProductController.php`, vues PHP `liste.php`, `detail.php`, `formulaire.php`                                                                                                            | **3929** |
| Commandes et paiements (lignes, total, paiement partiel)                                              | `app/Model/Order.php`, `app/Controller/OrderController.php`, `app/Model/Payment.php`, vues PHP `liste.php`, `detail.php`, `formulaire.php`                                                                                     | **4190** |
| Utilisateurs (rôles, statut)                                                                         | `app/Model/User.php`, `app/Controller/UserController.php`, vues PHP `liste.php`, `detail.php`, `formulaire.php`                                                                                                                  | **3929** |
| Profil et paramètres (changer mot de passe, vérifier l’ancien)                                     | `app/Controller/ProfileController.php`, `app/views/profil/` : `show.php`, `edit.php`, `change_password.php`                                                                                                                      | **3929** |
| Tableau de bord (comptages, revenus, stock faible, période)                                          | `app/Controller/DashboardController.php`, `app/views/dashboard.php`                                                                                                                                                                    | **4190** |
| Journal des actions et corbeille (restaurer)                                                          | `app/Utils/ActionJournal.php`, `app/Controller/TrashController.php`, vues PHP `journal.php`, `corbeille.php`                                                                                                                       | **4190** |

---

## Dans quel ordre

1. 3929 fait la phase 1 pendant que 4190 fait la base (phase 2)
2. Ensuite les phases 3, 4, 5 puis 6 (rendu de la séance)
3. Après : animaux, rendez-vous, consultations, produits, commandes, tableau de bord
