-- Archive logique des fiches animales.
ALTER TABLE animaux ADD COLUMN archive INTEGER NOT NULL DEFAULT 0;
