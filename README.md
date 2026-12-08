# VeterinaryClinic

app for veterinary using flight php and sqlite

##### **COmmandes pour initialiser phpFLight:**

```
# 1. Create the FlightPHP skeleton in a temporary folder one level up
composer create-project flightphp/skeleton ../temp-flight

# 2. Remove the skeleton's default README so it doesn't overwrite yours
rm -f ../temp-flight/README.md

# 3. Copy all files (including hidden ones) into your VeterinaryClinic folder
cp -rn ../temp-flight/. .

# 4. Delete the temporary folder
rm -rf ../temp-flight
```

```
##SI existant:
composer install
```

#### **Verify it worked**

1. Run ls -la in your terminal. You should now see app/, public/, vendor/, composer.json, your original README.md, and your .git folder.
2. Start the server to test your VeterinaryClinic app:

```
php -S localhost:8000 -t public/
```



## Entrer les tables et les données :

```
sqlite3 database/clinique.db < database/schema.sql
sqlite3 database/clinique.db < database/seed.sql
```

## Compte de test

| Rôle          | Email                     | Mot de passe    |
| -------------- | ------------------------- | --------------- |
| Vétérinaire  | jean.veto@clinique.mg     | `Vet123!`     |
| Utilisateur    | marie.employe@clinique.mg | `Employe123!` |
| Gestionnaire   | paul.gestion@clinique.mg  | `Gestion123!` |
| Administrateur | luc.admin@clinique.mg     | `Admin123!`   |
