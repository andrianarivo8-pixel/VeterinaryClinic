
# TODO - Clinique vétérinaire (FlightPHP + SQLite)

Binôme : 3929 (initialisation, pages, connexion) et 4190 (base de données, partie métier)

`[ ]` à faire, `[x]` fait

## Structure du projet

```
clinique/
├── public/index.php            # point d'entrée Flight
├── app/
│   ├── config/base.php        # connexion PDO
│   ├── config/routes.php      # toutes les routes
│   ├── controleurs/           # ControleurProprietaires.php, ...
│   ├── modeles/               # ModeleProprietaire.php, ...
│   ├── vues/                  # mise_en_page.php, proprietaires/liste.php, ...
│   └── intergiciels/          # IntergicielAuth.php, IntergicielRole.php
├── base/schema.sql, base/seed.sql, base/clinique.db
├── docs/maquettes/, docs/modele_donnees.png, docs/droits_roles.md
├── README.md, .gitignore, avancement.md  (le fichier d'avancement à rendre)
```

---

## Phase 1 – Mise en place (étapes 1 à 4 du suivi)

### Étape 1 – Organisation (3929)

- [X] Choisir le contexte : **Docteur Pet**, nom du projet
- [X] Créer le dépôt Git, ajouter 4190 comme collaborateur
- [X] `.gitignore` : `vendor/`, `base/clinique.db`(etu4190)
- [X] Écrire les règles de travail (branches, commits) dans `README.md`
- [X] Remplir l'identité du binôme dans `avancement.md`

### Étape 2 – Environnement (ensemble)

- [ ] Installer PHP et Composer, noter les versions
- [ ] Vérifier SQLite : `php -m | grep -i sqlite` (doit afficher `pdo_sqlite`)
- [ ] Vérifier `sqlite3 --version`
- [ ] Comparer les versions entre 3929 et 4190

### Étape 3 – Premier « Hello » Flight (3929)

- [X] `composer require flightphp/core`
- [X] Créer `public/index.php` avec une route `/` qui affiche « Bonjour »
- [X] Lancer : `php -S localhost:8000 -t public`
- [X] Choisir **minimal ou squelette** (barrer l'autre dans `avancement.md`)
- [ ] Écrire en 3 lignes le trajet d'une requête (navigateur → route → réponse)

### Étape 4 – Cahier des charges et recherche

- [ ] Lire le cahier des charges et le catalogue des fonctionnalités (ensemble)
- [ ] Définir les rôles et le tableau des droits dans `docs/droits_roles.md` (4190)
  - 4 rôles avec compte (ceux du fichier de fonctionnalités) :
    - **Utilisateur** : enregistre les propriétaires et les animaux
    - **Vétérinaire** : gère les consultations et les prescriptions
    - **Gestionnaire** : consulte les statistiques et gère les produits
    - **Administrateur** : gère les comptes et les rôles
  - **Visiteur** : pas de compte (accès seulement à la connexion)
  - Tableau des droits : colonnes Visiteur, Utilisateur, Vétérinaire, Gestionnaire, Administrateur (une colonne Vétérinaire ajoutée au modèle du fichier d'avancement)
- [ ] Remplir les pistes de recherche (sessions, hachage, PDO préparé, pagination) (4190)

---

## Phase 2 – Base de données SQLite (étape 5) – **4190**

### Choix pour la base (à écrire dans `avancement.md`)

- Un animal peut avoir plusieurs propriétaires (un couple par exemple), donc table de liaison `animal_proprietaire`
- Suppression logique (colonne `archive`) pour propriétaires, animaux et produits, on garde toujours l'historique médical
- Les statuts sont juste une colonne `statut`, pas de table à part

### Tables à créer (`base/schema.sql`)

- [ ] `roles(id, nom)` : 4 lignes (utilisateur, veterinaire, gestionnaire, administrateur). Pas de table `veterinaires` : un vétérinaire est un compte avec le rôle vétérinaire
- [ ] `utilisateurs(id, nom, prenom, email UNIQUE, mot_de_passe, telephone, specialite NULL, role_id, actif)` (`specialite` rempli seulement pour les vétérinaires)
- [ ] `proprietaires(id, nom, prenom, telephone, adresse, email, archive)`
- [ ] `especes(id, nom)` · `races(id, nom, espece_id)`
- [ ] `animaux(id, nom, espece_id, race_id, sexe, date_naissance, archive)`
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
sqlite3 base/clinique.db < base/schema.sql
sqlite3 base/clinique.db < base/seed.sql

# Vérifier
sqlite3 base/clinique.db ".tables"
sqlite3 base/clinique.db ".schema animaux"
sqlite3 base/clinique.db "SELECT * FROM proprietaires LIMIT 5;"

# Recréer la base de zéro (après modification du schéma)
rm base/clinique.db
sqlite3 base/clinique.db < base/schema.sql && sqlite3 base/clinique.db < base/seed.sql

# Contrôler les clés étrangères
sqlite3 base/clinique.db "PRAGMA foreign_key_check;"
```

> `PRAGMA foreign_keys = ON;` à exécuter **à chaque connexion** (en tête de `schema.sql` et dans `base.php`).

### Tâches

- [ ] Dessiner le modèle → `docs/modele_donnees.png` (4190)
- [ ] Écrire `base/schema.sql` avec types, clés, contraintes, index (4190)
- [ ] Écrire `base/seed.sql` : 5 propriétaires, 8 animaux (dont 1 avec 2 propriétaires), 4 rôles, 2 vétérinaires (compte avec le rôle vétérinaire), produits… (4190)
- [ ] Créer `app/config/base.php` : connexion PDO + `ERRMODE_EXCEPTION` + clés étrangères (4190)
- [ ] Mots de passe du seed hachés (`password_hash`) – générer via un petit script `base/generer_hash.php` (4190)

---

## Phase 3 – Première entité de bout en bout : propriétaires (étape 6)

Dans le fichier de suivi on parle de « clients », ici c'est les propriétaires.

### 3929 – Lecture

- [ ] `app/modeles/ModeleProprietaire.php` : `tous($page, $recherche)`, `trouver($id)`, `compter()`
- [ ] `app/controleurs/ControleurProprietaires.php` : `lister()`, `afficher($id)`
- [ ] Vue `vues/proprietaires/liste.php` (tableau, recherche nom/prénom/téléphone, tri)
- [ ] **Pagination** (`LIMIT/OFFSET`, nombre de résultats)
- [ ] Vue `vues/proprietaires/detail.php` (infos + animaux associés)
- [ ] **Page 404** `vues/erreurs/404.php` pour identifiant inexistant (`Flight::notFound()`)
- [ ] Mise en page commune `vues/mise_en_page.php` (menu, fil d'Ariane)

### 4190 – Écriture

- [ ] Méthodes du modèle : `creer($donnees)`, `modifier($id, $donnees)`, `archiver($id)`
- [ ] Contrôleur : `formulaireCreation()`, `enregistrer()`, `formulaireModification($id)`, `mettreAJour($id)`, `archiver($id)`
- [ ] Vue `vues/proprietaires/formulaire.php` (création + modification, erreurs près des champs, valeurs conservées)
- [ ] **Validation côté serveur** : `app/services/Validateur.php` (obligatoire, e-mail valide, téléphone)
- [ ] **Suppression avec confirmation** : page `vues/proprietaires/confirmer_archivage.php`
- [ ] Empêcher la double soumission (jeton de formulaire)

### Ensemble

- [ ] Expliquer nos choix techniques dans `avancement.md` (organisation, erreurs, validation)
- [ ] Remplir le tableau d'étape 6 (qui a fait quoi, dates)

---

## Phase 4 – Authentification et rôles (étape 7)

### 3929

- [ ] `ControleurAuth.php` : `formulaireInscription()`, `inscrire()`, `formulaireConnexion()`, `connecter()`, `deconnecter()`
- [ ] Vues `vues/auth/inscription.php`, `vues/auth/connexion.php`
- [ ] `password_hash()` / `password_verify()`, session démarrée dans `index.php`
- [ ] Expiration de session + limitation des tentatives de connexion

### 4190

- [ ] `app/intergiciels/IntergicielAuth.php` : refuse si non connecté
- [ ] `app/intergiciels/IntergicielRole.php` : `exiger('gestionnaire')` sur chaque route
- [ ] Empêcher un utilisateur de changer son propre rôle
- [ ] Page `vues/erreurs/403.php`
- [ ] **Test de sécurité** : changer l'identifiant dans l'adresse, accéder à une route admin en visiteur → noter le résultat dans `avancement.md`

---

## Phase 5 – Maquettes et retours visuels (étape 8)

- [ ] Croquis des écrans principaux dans `docs/maquettes/` (ensemble)
- [ ] Couleurs, police, composants : `public/css/style.css` + décisions dans `avancement.md` (3929)
- [ ] Messages flash succès / erreur : `app/services/Messages.php` (4190)
- [ ] État « liste vide » : `vues/composants/liste_vide.php` (3929)
- [ ] Indicateur de chargement / retour après action (4190)

---

## Phase 6 – Jalon de fin de séance (étape 9)

- [ ] `README.md` : installation (`composer install`), création de la base, lancement (3929)
- [ ] Base créée par script, liste des propriétaires affichée depuis la base (4190)
- [ ] Historique de commits lisible, adresse du dernier commit dans `avancement.md` (ensemble)
- [ ] Remplir le journal de séance et la répartition globale (ensemble)

---

## Phase 7 – Modules métier suivants

Pour chaque module on refait la même chose que pour les propriétaires : `Modele…`, `Controleur…`, vues `liste / detail / formulaire`, archivage ou annulation, droits par rôle.

| Module                                                                                                | Fichiers principaux                                                                                             | Qui            |
| ----------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------- | -------------- |
| Animaux (plusieurs propriétaires, fiche, historique médical)                                        | `ModeleAnimal.php`, `ControleurAnimaux.php`, méthodes `ajouterProprietaire()`, `retirerProprietaire()` | **3929** |
| Liste des vétérinaires et leurs consultations (filtre sur `utilisateurs` par rôle vétérinaire) | `ModeleUtilisateur.php` : `veterinaires()`, `ControleurVeterinaires.php`                                  | **4190** |
| Rendez-vous (créer, confirmer, annuler, honoré / non honoré, du jour)                              | `ModeleRendezVous.php`, `ControleurRendezVous.php`                                                          | **3929** |
| Consultations                                                                                         | `ModeleConsultation.php`, `ControleurConsultations.php`                                                     | **4190** |
| Prescriptions (plusieurs médicaments)                                                                | `ModelePrescription.php`, `ControleurPrescriptions.php`                                                     | **4190** |
| Vaccinations et rappels à venir                                                                      | `ModeleVaccination.php`, `ControleurVaccinations.php`                                                       | **3929** |
| Catégories et produits (stock faible)                                                                | `ModeleProduit.php`, `ControleurProduits.php`                                                               | **3929** |
| Commandes et paiements (lignes, total, paiement partiel)                                              | `ModeleCommande.php`, `ControleurCommandes.php`, `ModelePaiement.php`                                     | **4190** |
| Utilisateurs (rôles, statut)                                                                         | `ControleurUtilisateurs.php`                                                                                  | **3929** |
| Profil et paramètres (changer mot de passe, vérifier l'ancien)                                      | `ControleurProfil.php`, `vues/profil/`                                                                      | **3929** |
| Tableau de bord (comptages, revenus, stock faible, période)                                          | `ControleurTableauBord.php`, `vues/tableau_bord.php`                                                        | **4190** |
| Journal des actions et corbeille (restaurer)                                                          | `ServiceJournal.php`, `ControleurCorbeille.php`                                                             | **4190** |

---

## Dans quel ordre

1. 3929 fait la phase 1 pendant que 4190 fait la base (phase 2)
2. Ensuite les phases 3, 4, 5 puis 6 (rendu de la séance)
3. Après : animaux, rendez-vous, consultations, produits, commandes, tableau de bord
