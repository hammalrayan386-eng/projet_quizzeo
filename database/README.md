# Base de donnees Quizzeo

Importez `schema.sql` dans MySQL ou MariaDB, par exemple depuis phpMyAdmin ou avec :

```sh
mysql -u root -p < database/schema.sql
```

La commande se lance depuis le dossier Quizzeo. Le script cree la base `quizzeo`, les roles `admin` et `eleve`, ainsi que les tables des utilisateurs, quiz, questions, choix et resultats.

## Creer un administrateur

Pour configurer le compte local `admin` avec le mot de passe demande `admin123`, demarrez MySQL et importez le schema, puis lancez depuis Quizzeo :

```sh
/opt/lampp/bin/php scripts/create-admin.php --local
```

Ce mot de passe est faible et connu : utilisez-le uniquement en local, jamais sur un site public. Le script modifie le mot de passe de tout compte administrateur existant avec le pseudo `admin`.

Pour creer un autre compte administrateur avec un mot de passe choisi, lancez :

```sh
/opt/lampp/bin/php scripts/create-admin.php
```

Saisissez le pseudo, l'adresse e-mail et le mot de passe. Le mot de passe est masque et enregistre sous forme de hachage. Aucun compte administrateur n'est cree automatiquement. Pour la connexion MySQL, les variables facultatives sont `QUIZZEO_DB_HOST`, `QUIZZEO_DB_NAME`, `QUIZZEO_DB_USER` et `QUIZZEO_DB_PASSWORD` ; par defaut : `127.0.0.1`, `quizzeo`, `root` et mot de passe vide. Configurez les memes variables pour le serveur PHP et le script.

Le serveur PHP doit disposer des extensions `pdo_mysql` et `mbstring`. Pour utiliser le PHP de XAMPP depuis le dossier parent de Quizzeo :

```sh
/opt/lampp/bin/php -S localhost:8001 -t .
```

Un pseudo seul ouvre une session eleve temporaire, sans creer de compte. Un pseudo et un mot de passe sont verifies dans la table des administrateurs. Les quiz de depart restent dans les fichiers PHP et JSON ; les quiz crees, les durees et les resultats sont stockes dans MySQL. Pour une base deja existante, importez `upgrade_quiz_management.sql`. La suppression efface les resultats du quiz ; les quiz de depart sont masques sans modifier leurs fichiers sources.

Le classement est calcule par quiz et par pseudo : la moyenne est le pourcentage moyen de bonnes reponses et la reussite est le pourcentage d'essais avec un score parfait. Les pseudos eleves ne sont pas authentifies et le chronometre fonctionne dans le navigateur : ce classement convient a un usage convivial, pas a une evaluation securisee.
