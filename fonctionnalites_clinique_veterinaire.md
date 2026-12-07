# Application Clinique Vétérinaire --- Catalogue des fonctionnalités

## 1. Les 10 besoins fondamentaux

Les dix besoins fondamentaux décrivent les caractéristiques que doit
posséder l'application. Ils ne correspondent pas directement à dix
modules métier ni à dix tables SQLite.

### 1. Authentification

**Objectif :** identifier les personnes qui utilisent l'application et
sécuriser leur accès.

Fonctionnalités : 1. Inscrire un nouvel utilisateur. 2. Se connecter
avec une adresse e-mail et un mot de passe. 3. Se déconnecter. 4.
Vérifier l'adresse e-mail. 5. Demander la réinitialisation d'un mot de
passe oublié. 6. Réinitialiser le mot de passe. 7. Gérer les sessions
utilisateur. 8. Expirer automatiquement une session. 9. Limiter les
tentatives de connexion. 10. Stocker les mots de passe de manière
sécurisée (hachage, jamais en clair).

**Exemple :** un vétérinaire se connecte avec son compte pour accéder
aux dossiers médicaux des animaux.

**Données potentiellement concernées :** `users`, `roles`,
éventuellement `password_reset_tokens` et `email_verifications`.

### 2. Autorisation

**Objectif :** contrôler les fonctionnalités auxquelles chaque
utilisateur peut accéder.

Fonctionnalités : 1. Définir les rôles des utilisateurs. 2. Attribuer un
rôle à un utilisateur. 3. Protéger les pages selon le rôle. 4. Protéger
les actions selon le rôle. 5. Protéger les routes de l'API. 6. Autoriser
ou interdire la création de données. 7. Autoriser ou interdire la
modification de données. 8. Autoriser ou interdire la suppression de
données. 9. Vérifier qu'un utilisateur a le droit de consulter une
donnée. 10. Empêcher un utilisateur de modifier lui-même son rôle. 11.
Vérifier les autorisations côté serveur.

**Exemple de répartition possible :** - Utilisateur : enregistre les
propriétaires et les animaux. - Vétérinaire : gère les consultations et
les prescriptions. - Gestionnaire : consulte les statistiques et gère
les produits. - Administrateur : gère les comptes et les rôles.

Les rôles précis restent à décider par le binôme. Il faut éviter d'en
créer inutilement.

**Données potentiellement concernées :** `users`, `roles`.

### 3. Navigation

**Objectif :** permettre à l'utilisateur de se déplacer facilement dans
l'application.

Fonctionnalités : 1. Afficher un menu principal. 2. Afficher une page
d'accueil adaptée au rôle. 3. Afficher les liens vers les différents
modules. 4. Définir une route pour chaque écran. 5. Afficher un fil
d'Ariane pour indiquer le chemin parcouru. 6. Permettre de revenir à la
liste depuis une fiche détaillée. 7. Conserver les filtres et la
recherche lors d'un retour à une liste. 8. Permettre le rafraîchissement
d'une page sans perdre son contexte. 9. Afficher une page 404 lorsqu'une
adresse n'existe pas. 10. Empêcher les liens morts et les accès aux
pages interdites.

**Exemple de parcours :** Accueil → Animaux → Liste des animaux → Fiche
de l'animal → Historique médical.

**Données SQLite :** aucune table obligatoire. Les routes et le menu
relèvent principalement de l'application.

### 4. Liste

**Objectif :** permettre de consulter et retrouver facilement les
données enregistrées.

Fonctionnalités communes : 1. Afficher les données sous forme de tableau
ou de cartes. 2. Rechercher un élément par son nom ou son identifiant.
3. Trier les résultats par colonne. 4. Filtrer les résultats selon
plusieurs critères. 5. Paginer les résultats. 6. Afficher le nombre de
résultats. 7. Afficher un message lorsqu'aucun résultat n'est trouvé. 8.
Conserver les filtres lors du retour à une liste. 9. Effectuer la
recherche avec un délai pour éviter trop de requêtes. 10. Trier et
filtrer l'ensemble des résultats, pas uniquement la page affichée.

**Listes nécessaires :**

  Module          Critères de recherche et filtres possibles
  --------------- --------------------------------------------
  Propriétaires   Nom, prénom, téléphone
  Animaux         Nom, espèce, race, propriétaire
  Utilisateurs    Nom, rôle, statut
  Rendez-vous     Date, vétérinaire, statut
  Consultations   Animal, vétérinaire, date
  Produits        Nom, catégorie, stock
  Commandes       Numéro, propriétaire, date, statut
  Paiements       Commande, date, mode de paiement

**Exemple :** rechercher tous les chiens appartenant à un propriétaire
particulier ou tous les rendez-vous prévus aujourd'hui.

**Données potentiellement concernées :** les tables métier contenant des
données consultables. La pagination, le tri et la recherche ne
nécessitent pas de tables supplémentaires.

### 5. Détail

**Objectif :** afficher les informations importantes d'un élément et les
données qui lui sont associées.

Fonctionnalités : 1. Afficher les informations principales. 2. Afficher
les informations liées. 3. Afficher l'historique. 4. Afficher les
actions possibles selon le rôle. 5. Permettre de revenir à la liste. 6.
Gérer les identifiants inexistants. 7. Empêcher l'affichage des données
non autorisées. 8. Permettre de partager ou retrouver une fiche grâce à
son adresse. 9. Charger les données liées efficacement.

**Exemples de fiches détaillées :** - Propriétaire : informations
personnelles, animaux associés, historique des commandes. - Animal :
informations générales, propriétaire, consultations, vaccinations,
traitements. - Consultation : animal concerné, vétérinaire, date,
symptômes, diagnostic, prescriptions. - Produit : référence, catégorie,
prix, stock disponible. - Commande : propriétaire, produits commandés,
quantités, total, paiements. - Utilisateur : informations personnelles,
rôle, statut du compte.

**Données potentiellement concernées :** les mêmes tables que les
listes, avec leurs relations.

### 6. Formulaire

**Objectif :** permettre de créer et modifier les informations de
manière fiable.

Fonctionnalités communes : 1. Ajouter un nouvel élément. 2. Modifier un
élément existant. 3. Définir les champs obligatoires. 4. Utiliser des
champs adaptés aux données (texte, nombre, date, liste déroulante). 5.
Définir des valeurs par défaut. 6. Vérifier les champs avant
l'enregistrement. 7. Afficher les erreurs à proximité des champs
concernés. 8. Conserver les valeurs saisies après une erreur. 9.
Permettre d'annuler une opération. 10. Empêcher les doubles soumissions.
11. Vérifier les données côté serveur avant l'enregistrement.

**Formulaires nécessaires :**

  -----------------------------------------------------------------------
  Module                              Informations à saisir
  ----------------------------------- -----------------------------------
  Utilisateur                         Nom, prénom, e-mail, mot de passe,
                                      rôle

  Propriétaire                        Nom, prénom, téléphone, adresse,
                                      e-mail

  Animal                              Nom, espèce, race, sexe, naissance,
                                      propriétaire

  Rendez-vous                         Animal, propriétaire, vétérinaire,
                                      date, motif

  Consultation                        Animal, vétérinaire, symptômes,
                                      diagnostic, observations

  Produit                             Nom, référence, catégorie, prix,
                                      quantité

  Commande                            Propriétaire, produits, quantités

  Paiement                            Commande, montant, date, mode de
                                      paiement

  Prescription                        Consultation, médicaments,
                                      posologie, durée
  -----------------------------------------------------------------------

**Exemple :** lors de l'enregistrement d'un animal, vérifier que son nom
et son espèce sont renseignés et que le propriétaire sélectionné existe.

### 7. Suppression

**Objectif :** permettre de supprimer des données sans provoquer
d'incohérences dans la base.

Fonctionnalités : 1. Supprimer un élément. 2. Afficher une confirmation
avant suppression. 3. Effectuer une suppression logique (archivage). 4.
Effectuer une suppression définitive lorsque cela est autorisé. 5.
Consulter les éléments archivés. 6. Restaurer un élément depuis la
corbeille. 7. Contrôler les droits avant suppression. 8. Vérifier les
dépendances avant suppression. 9. Enregistrer l'auteur et la date de
certaines suppressions. 10. Empêcher la suppression accidentelle de
données importantes.

**Exemples :** - Archiver un propriétaire. - Archiver un animal. -
Annuler un rendez-vous. - Annuler une commande. - Empêcher la
suppression d'un produit encore référencé dans une commande. - Conserver
l'historique médical d'un animal même s'il n'est plus actif dans la
clinique.

**Données potentiellement concernées :** les tables métier et
éventuellement `audit_logs`.

### 8. Tableau de bord

**Objectif :** permettre au directeur ou au gestionnaire de comprendre
rapidement l'activité de la clinique.

Fonctionnalités : 1. Afficher le nombre total de propriétaires. 2.
Afficher le nombre total d'animaux enregistrés. 3. Afficher le nombre de
consultations du jour. 4. Afficher le nombre de rendez-vous du jour. 5.
Afficher le nombre de rendez-vous en attente. 6. Afficher le nombre de
consultations par période. 7. Afficher les revenus sur une période. 8.
Afficher les commandes récentes. 9. Afficher les produits dont le stock
est faible. 10. Afficher des graphiques sur l'activité de la clinique.
11. Choisir une période pour consulter les statistiques. 12. Fournir des
raccourcis vers les actions principales.

**Exemple :** le directeur consulte le nombre de propriétaires, le
nombre d'animaux suivis, les consultations du jour, les rendez-vous en
attente, les produits en stock faible et le chiffre d'affaires du mois.

Les chiffres sont calculés à partir des données existantes. Il n'est pas
nécessaire de créer une table `dashboard`.

### 9. Profil et paramètres

**Objectif :** permettre à chaque utilisateur de gérer ses informations
personnelles et ses préférences.

Fonctionnalités : 1. Consulter son profil. 2. Modifier son nom. 3.
Modifier son prénom. 4. Modifier son adresse e-mail. 5. Vérifier la
nouvelle adresse e-mail. 6. Modifier son numéro de téléphone. 7. Changer
son mot de passe. 8. Vérifier l'ancien mot de passe avant le changement.
9. Choisir la langue de l'application. 10. Configurer les préférences de
notification. 11. Consulter son rôle et ses permissions. 12. Conserver
les préférences après déconnexion.

**Exemple :** un vétérinaire modifie son numéro de téléphone et choisit
de recevoir les notifications concernant ses rendez-vous.

**Données potentiellement concernées :** `users`, `user_preferences`.

Le rôle d'un utilisateur ne doit pas être modifiable depuis son profil.

### 10. Retour utilisateur

**Objectif :** informer l'utilisateur du résultat de chacune de ses
actions.

Fonctionnalités : 1. Afficher un message de succès après une création.
2. Afficher un message de succès après une modification. 3. Afficher un
message après une suppression ou un archivage. 4. Afficher un message
d'erreur si une opération échoue. 5. Afficher les erreurs de validation
des formulaires. 6. Afficher un indicateur de chargement. 7. Afficher un
état vide lorsqu'une liste ne contient aucun élément. 8. Afficher une
confirmation avant une action importante. 9. Afficher des notifications
importantes. 10. Éviter les messages qui disparaissent trop rapidement.
11. Présenter les erreurs dans un langage compréhensible. 12. Utiliser
du texte ou des icônes en complément des couleurs pour signaler les
états.

**Exemples :** - « Animal enregistré avec succès. » - « Le numéro de
téléphone est obligatoire. » - « Aucun rendez-vous prévu pour cette
date. » - « Êtes-vous sûr de vouloir archiver cet animal ? » - «
Impossible d'enregistrer la commande. Veuillez réessayer. »

Ce besoin concerne principalement l'interface. Une table `notifications`
peut être utile pour les notifications persistantes, mais les messages
temporaires ne nécessitent pas de table.

------------------------------------------------------------------------

## 2. Les fonctionnalités métier propres à la clinique

Les dix besoins précédents définissent comment l'application doit
fonctionner. Les modules suivants définissent ce que la clinique doit
gérer.

### Module 1 --- Gestion des propriétaires

-   Enregistrer un propriétaire.
-   Consulter les propriétaires.
-   Rechercher un propriétaire.
-   Modifier les informations d'un propriétaire.
-   Archiver un propriétaire.
-   Consulter ses animaux.
-   Consulter son historique d'activité.

### Module 2 --- Gestion des animaux

-   Enregistrer un animal.
-   Associer un animal à un propriétaire.
-   Consulter les animaux.
-   Rechercher un animal.
-   Modifier ses informations.
-   Archiver un animal.
-   Consulter sa fiche.
-   Consulter son historique médical.

### Module 3 --- Gestion des vétérinaires et du personnel

-   Enregistrer un vétérinaire.
-   Consulter les vétérinaires.
-   Modifier les informations professionnelles.
-   Consulter les disponibilités.
-   Associer un vétérinaire à une consultation.
-   Consulter les consultations effectuées par un vétérinaire.

**Point à décider :** un vétérinaire est-il un utilisateur avec un rôle
particulier ou possède-t-il une fiche professionnelle distincte ?

### Module 4 --- Gestion des rendez-vous

-   Créer un rendez-vous.
-   Associer un propriétaire.
-   Associer un animal.
-   Assigner un vétérinaire.
-   Définir la date et l'heure.
-   Modifier un rendez-vous.
-   Annuler un rendez-vous.
-   Confirmer un rendez-vous.
-   Consulter les rendez-vous du jour.
-   Consulter les rendez-vous à venir.
-   Marquer un rendez-vous comme honoré ou non honoré.

### Module 5 --- Gestion des consultations

-   Enregistrer une consultation.
-   Associer un animal.
-   Associer un vétérinaire.
-   Enregistrer la date.
-   Enregistrer le motif.
-   Enregistrer les symptômes.
-   Enregistrer le diagnostic.
-   Enregistrer les observations.
-   Enregistrer le poids de l'animal.
-   Consulter les anciennes consultations.
-   Modifier les informations d'une consultation.

### Module 6 --- Gestion des traitements et prescriptions

-   Enregistrer un traitement.
-   Associer un traitement à une consultation.
-   Créer une prescription.
-   Ajouter plusieurs médicaments à une prescription.
-   Définir la dose.
-   Définir la fréquence.
-   Définir la durée.
-   Enregistrer les recommandations.
-   Consulter les prescriptions précédentes.

### Module 7 --- Gestion des vaccinations

-   Enregistrer une vaccination.
-   Associer un vaccin à un animal.
-   Enregistrer la date d'administration.
-   Enregistrer le vétérinaire responsable.
-   Enregistrer la date du prochain rappel.
-   Consulter l'historique des vaccinations.
-   Identifier les rappels à venir.

### Module 8 --- Gestion des catégories et produits

-   Ajouter une catégorie.
-   Modifier une catégorie.
-   Archiver une catégorie.
-   Ajouter un produit.
-   Consulter les produits.
-   Rechercher un produit.
-   Modifier un produit.
-   Consulter son prix.
-   Consulter sa quantité en stock.
-   Identifier les produits en rupture ou en stock faible.

**Exemples de catégories :** médicaments, vaccins, nourriture,
accessoires et produits d'hygiène.

### Module 9 --- Gestion des commandes et ventes

-   Créer une commande.
-   Associer une commande à un propriétaire.
-   Ajouter plusieurs produits.
-   Définir les quantités.
-   Calculer le montant total.
-   Modifier une commande.
-   Consulter les commandes.
-   Consulter le détail d'une commande.
-   Annuler une commande.
-   Enregistrer un paiement.
-   Consulter l'historique des paiements.

**Point à décider :** les consultations et les autres prestations
vétérinaires sont-elles facturées dans le même système que les produits
?

### Module 10 --- Gestion des stocks et fournisseurs

-   Enregistrer un fournisseur.
-   Modifier les informations d'un fournisseur.
-   Enregistrer une entrée de stock.
-   Enregistrer une sortie de stock.
-   Consulter les mouvements de stock.
-   Consulter les quantités disponibles.
-   Définir un seuil d'alerte.
-   Signaler les produits en stock faible.
-   Enregistrer un approvisionnement.

### Module 11 --- Gestion des factures et paiements

-   Générer une facture à partir d'une commande.
-   Consulter les factures.
-   Associer une facture à un propriétaire.
-   Enregistrer un paiement.
-   Gérer les paiements partiels.
-   Consulter les paiements effectués.
-   Identifier les factures non payées.
-   Consulter le montant restant à payer.

### Module 12 --- Historique et traçabilité

-   Consulter l'historique médical d'un animal.
-   Consulter les anciennes consultations.
-   Consulter les traitements précédents.
-   Consulter les vaccinations précédentes.
-   Enregistrer les actions importantes des utilisateurs.
-   Identifier l'auteur d'une modification.
-   Consulter la date d'une modification.
-   Consulter les suppressions et restaurations.

------------------------------------------------------------------------

## 3. Tables SQLite candidates

Cette liste est une proposition d'entités à discuter. Toutes les tables
ne sont pas obligatoires : leur nécessité dépend des fonctionnalités
retenues.

### A. Utilisateurs et sécurité

  Table                     Rôle
  ------------------------- ------------------------------------
  `users`                   Comptes des utilisateurs
  `roles`                   Rôles disponibles
  `user_preferences`        Préférences personnelles
  `password_reset_tokens`   Réinitialisation des mots de passe
  `email_verifications`     Vérification des adresses e-mail
  `audit_logs`              Journal des actions

### B. Propriétaires et animaux

  Table                Rôle
  -------------------- --------------------------------
  `owners`             Propriétaires des animaux
  `animals`            Informations sur les animaux
  `species`            Espèces animales
  `breeds`             Races animales
  `animal_documents`   Documents associés aux animaux

### C. Personnel et rendez-vous

  Table                    Rôle
  ------------------------ ------------------------------------------------
  `veterinarians`          Informations professionnelles des vétérinaires
  `appointments`           Rendez-vous
  `appointment_statuses`   Statuts des rendez-vous

### D. Dossiers médicaux

  Table                  Rôle
  ---------------------- ---------------------------
  `consultations`        Consultations médicales
  `diagnoses`            Diagnostics
  `treatments`           Traitements
  `prescriptions`        Prescriptions
  `prescription_lines`   Médicaments et posologies
  `vaccines`             Catalogue des vaccins
  `vaccinations`         Vaccinations administrées
  `medical_documents`    Documents médicaux

### E. Produits et stocks

  Table               Rôle
  ------------------- --------------------------------
  `categories`        Catégories de produits
  `products`          Produits
  `suppliers`         Fournisseurs
  `stock_movements`   Mouvements de stock
  `purchases`         Approvisionnements
  `purchase_lines`    Détails des approvisionnements

### F. Commandes et paiements

  Table           Rôle
  --------------- -----------------------
  `orders`        Commandes
  `order_lines`   Détails des commandes
  `payments`      Paiements
  `invoices`      Factures

### G. Notifications

  -----------------------------------------------------------------------
  Table                               Rôle
  ----------------------------------- -----------------------------------
  `notifications`                     Notifications persistantes
                                      destinées aux utilisateurs

  -----------------------------------------------------------------------

**Remarque :** certaines tables peuvent être remplacées par de simples
colonnes. Par exemple, `appointment_statuses` peut être remplacée par
une colonne `status` dans `appointments`. Le tableau de bord, les
listes, la navigation et les messages temporaires ne nécessitent pas
automatiquement des tables dédiées.

------------------------------------------------------------------------

## 4. Relations principales à étudier

  Relation                                                Cardinalité
  ------------------------------------------------------- -------------
  Un rôle possède plusieurs utilisateurs                  1 --- N
  Un propriétaire possède plusieurs animaux               1 --- N
  Une espèce possède plusieurs animaux                    1 --- N
  Une race appartient à une espèce                        1 --- N
  Un animal possède plusieurs consultations               1 --- N
  Un vétérinaire effectue plusieurs consultations         1 --- N
  Un animal possède plusieurs rendez-vous                 1 --- N
  Une consultation peut avoir plusieurs prescriptions     1 --- N
  Une prescription contient plusieurs lignes              1 --- N
  Un produit appartient à une catégorie                   1 --- N
  Un propriétaire possède plusieurs commandes             1 --- N
  Une commande contient plusieurs lignes                  1 --- N
  Un produit apparaît dans plusieurs lignes de commande   1 --- N
  Une commande peut avoir plusieurs paiements             1 --- N

Une prescription peut contenir plusieurs médicaments et un même
médicament peut apparaître dans plusieurs prescriptions. La table
intermédiaire `prescription_lines` permet de représenter cette relation
plusieurs-à-plusieurs.

------------------------------------------------------------------------

## 5. Questions à discuter avec le binôme

### Propriétaires et animaux

-   [ ] Un propriétaire peut-il posséder plusieurs animaux ?
-   [ ] Un animal peut-il avoir plusieurs propriétaires ?
-   [ ] Un animal peut-il changer de propriétaire ?
-   [ ] Peut-on archiver un animal sans supprimer son historique médical
    ?

### Personnel et sécurité

-   [ ] Un vétérinaire est-il un utilisateur avec un rôle particulier ?
-   [ ] Quels sont les droits exacts de chaque rôle ?
-   [ ] Un utilisateur peut-il consulter les dossiers de tous les
    animaux ?

### Activité médicale

-   [ ] Une consultation doit-elle obligatoirement être liée à un
    rendez-vous ?
-   [ ] Une consultation peut-elle contenir plusieurs diagnostics ?
-   [ ] Une prescription peut-elle contenir plusieurs médicaments ?
-   [ ] Faut-il gérer les rappels de vaccination ?

### Ventes et stocks

-   [ ] Les commandes concernent-elles uniquement les produits ?
-   [ ] Les consultations sont-elles également facturées ?
-   [ ] Peut-on effectuer plusieurs paiements pour une commande ?
-   [ ] Faut-il gérer les fournisseurs et les approvisionnements ?

### Gestion générale

-   [ ] Faut-il une corbeille pour restaurer les données ?
-   [ ] Quelles actions doivent être conservées dans l'historique ?
-   [ ] Quelles statistiques le directeur veut-il voir ?

------------------------------------------------------------------------

## 6. Ordre de travail recommandé

1.  **Choisir les fonctionnalités :** décider ce qui sera réellement
    développé et ce qui sera laissé de côté.
2.  **Identifier les entités :** extraire les objets métier comme
    propriétaire, animal, consultation, produit et commande.
3.  **Définir les attributs :** déterminer les informations à
    enregistrer pour chaque entité.
4.  **Définir les relations :** déterminer les clés primaires, les clés
    étrangères et les cardinalités.
5.  **Concevoir le modèle relationnel :** dessiner le MCD/MLD et
    vérifier les éventuelles redondances.
6.  **Créer les tables SQLite :** définir les types, contraintes, index
    et relations.

**Conseil :** commencez par décider du périmètre fonctionnel. Le cahier
des charges impose déjà les utilisateurs, les clients, les produits et
les commandes, avec trois niveaux de réalisation. L'adaptation
vétérinaire ajoute principalement les animaux, les rendez-vous et le
suivi médical.

Le nombre de tables ne doit pas être un objectif en soi : chacune doit
répondre à un besoin réel de la clinique.
