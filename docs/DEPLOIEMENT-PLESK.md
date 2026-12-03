# Déploiement du site Laravel sur Plesk

Ce dépôt contient plusieurs outils Replit, mais **le site à héberger est
`laravel-app` : Laravel 12 / PHP, avec PostgreSQL/Supabase**.
Ne pas lancer le serveur de développement Replit sur Plesk et ne pas activer
l'application Node.js comme serveur du site. Node sert seulement à compiler les
fichiers CSS et JavaScript.

## 1. Chemins à saisir

Configuration recommandée : le dépôt GitHub complet est déployé dans `httpdocs`.

| Réglage | Valeur |
| --- | --- |
| Répertoire de déploiement Git | `httpdocs` |
| Application root Laravel | `httpdocs/laravel-app` |
| Document root / racine du site | **`httpdocs/laravel-app/public`** |
| Fichier d'entrée PHP | `index.php` dans le Document root |
| Version PHP | PHP 8.3 recommandé, PHP 8.2 minimum |
| Gestionnaire PHP | PHP-FPM servi par Apache |
| Serveur Node.js | Aucun : ne pas démarrer le site en Node.js |
| Port applicatif personnalisé | Aucun |

Si Laravel Toolkit demande le chemin relatif **au Document root** plutôt qu'au
répertoire de l'abonnement, l'Application root est `..`.

**Exemple de chemins absolus uniquement** : remplacer `exemple.com` par le vrai
domaine et vérifier le répertoire de l'abonnement dans le gestionnaire de fichiers.

```text
Dépôt Git :       /var/www/vhosts/exemple.com/httpdocs
Application :     /var/www/vhosts/exemple.com/httpdocs/laravel-app
Document root :   /var/www/vhosts/exemple.com/httpdocs/laravel-app/public
Artisan :         /var/www/vhosts/exemple.com/httpdocs/laravel-app/artisan
Configuration :   /var/www/vhosts/exemple.com/httpdocs/laravel-app/.env
```

Ne jamais exposer `httpdocs` ou `httpdocs/laravel-app` comme Document root : les
sources, fichiers de configuration et dépendances ne doivent pas être publics.
Si le dépôt est déployé ailleurs, adapter les trois chemins ensemble.

## 2. Préparer Plesk une seule fois

1. Activer HTTPS avec un certificat valide et la redirection HTTP → HTTPS.
   Choisir une seule adresse canonique, avec ou sans `www`.
2. Sélectionner PHP 8.3 et **FPM servi par Apache** dans les paramètres PHP.
   Activer au minimum `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `curl`, `fileinfo`,
   `tokenizer`, `xml`, `dom`, `ctype`, `filter`, `session`, `zip` et `gd`
   (captcha/images). Composer vérifiera aussi les exigences du fichier verrouillé.
3. Laisser le **mode proxy nginx activé**. Désactiver « Traitement intelligent des
   fichiers statiques » et « Servir les fichiers statiques directement avec nginx »
   pour laisser Apache appliquer les anciennes URL `/public/...` via `.htaccess`.
   Ne pas activer un cache HTML nginx pour les pages de connexion, d'inscription,
   d'administration ou de portefeuille.
4. Autoriser l'accès shell Bash de l'utilisateur de l'abonnement pour les actions
   de déploiement. Installer Composer 2 et Node.js 22.12+ (22 LTS recommandé).
   Installer pnpm **10.26.1** pour cet utilisateur, ou rendre Corepack disponible.
   Node 20.19+ est aussi accepté par Vite. Le dépôt verrouille la version pnpm.
5. PHP-FPM et les actions Git doivent utiliser le même utilisateur d'abonnement.
   `storage`, `bootstrap/cache` et les répertoires d'images utilisés par
   l'administration doivent lui appartenir et être accessibles en écriture.
   Ne pas utiliser `chmod 777`. Conserver les fichiers d'images téléversés lors des
   mises à jour et les sauvegarder séparément du code.
6. Connecter GitHub depuis l'extension Git et choisir la branche à déployer.
   Le répertoire Git de Plesk peut être distinct : c'est la **cible de déploiement**
   du contenu qui doit être `httpdocs`.

Les chemins des exécutables dépendent de la version installée sur le serveur.
Exemples courants à vérifier dans Plesk :

```text
PHP :       /opt/plesk/php/8.3/bin/php
Node :      /opt/plesk/node/22/bin
Composer :  /usr/lib/plesk-9.0/composer.phar
```

## 3. Configuration privée et base de données

Dans le gestionnaire de fichiers Plesk, copier `laravel-app/.env.example` vers
`laravel-app/.env`, puis remplir les valeurs **sur le serveur uniquement**.
Limiter les permissions de `.env` à l'utilisateur de l'abonnement, par exemple
`600` si PHP-FPM utilise le même utilisateur.

Les valeurs ci-dessous sont un modèle, pas les identifiants réels :

```dotenv
APP_NAME="Votre site"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://votre-domaine.fr
APP_KEY=

DB_CONNECTION=pgsql
SUPABASE_DATABASE_URL=

SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax
SESSION_DOMAIN=null

CACHE_DRIVER=file
QUEUE_CONNECTION=sync
```

### Important : conserver la clé de chiffrement

Pour déplacer **cette installation existante**, transférer de façon privée la
même `APP_KEY`, ou le même `SESSION_SECRET` si l'installation utilise déjà ce
secours Replit. Avec le même `SESSION_SECRET`, `APP_KEY` peut rester vide :
Laravel dérive déjà une clé stable. Ne pas générer une nouvelle clé à chaque
déploiement : cela invaliderait des données chiffrées et des sessions.

Pour une installation vraiment neuve uniquement, une clé peut être créée une
seule fois avec le PHP Plesk :

```bash
cd httpdocs/laravel-app
/opt/plesk/php/8.3/bin/php artisan key:generate --force
```

### Valeurs à transférer sans les publier

- `SUPABASE_DATABASE_URL` : conserver la base PostgreSQL/Supabase actuelle.
  Ne pas créer automatiquement une base MySQL vide à sa place. Vérifier que le
  serveur Plesk peut joindre l'hôte PostgreSQL (réseau, IPv4/IPv6, SSL).
- `ADMIN_ROUTE`, `ADMIN_LOGIN_EMAIL`, `ADMIN_LOGIN_PHONE`, `ADMIN_LOGIN_PIN`,
  `ADMIN_LOGIN_PASSWORD` : conserver la configuration administrative privée.
- Pour chacun de `BJ`, `TG`, `CI`, `CM` :
  `PPAYPROS_MCH_NO_PAYS`, `PPAYPROS_APP_ID_PAYS`, `PPAYPROS_PRIVATE_KEY_PAYS`,
  en remplaçant `PAYS` par le code. Exemple de nom : `PPAYPROS_APP_ID_CI`.
  Les variantes `PPAYPROS_CI_APP_ID` du modèle sont également reconnues.
  Ne pas renseigner les deux variantes avec des valeurs différentes.
- Éventuels paramètres SMTP et autres services utilisés par votre installation.

Ne pas transférer `TEMP_CUSTOMER_RESET_PASSWORD`. Ne pas mettre de vraies clés
dans GitHub, dans les actions Git, dans le guide ou dans une capture d'écran.
Les secrets Replit ne sont pas transférés automatiquement à Plesk.

En changeant d'hébergement, les sessions enregistrées dans les anciens fichiers
ne sont pas copiées : les utilisateurs devront normalement se reconnecter.

## 4. Commande « Actions supplémentaires de déploiement »

Dans **Git → Paramètres → Actions supplémentaires de déploiement**, placer :

```bash
PHP_BIN=/opt/plesk/php/8.3/bin/php NODE_BIN_DIR=/opt/plesk/node/22/bin bash scripts/deploy-plesk.sh
```

Cette commande suppose que Plesk l'exécute dans la cible Git `httpdocs`, comme
prévu pour les actions de déploiement. Si nécessaire, utiliser d'abord `cd` vers
le chemin absolu réel de la cible. Si Composer n'est pas détecté automatiquement,
ajouter `COMPOSER_BIN=/chemin/vers/composer.phar` devant `bash`.

Le script :

1. Refuse un `.env` manquant ou une version PHP incompatible.
2. Empêche deux déploiements simultanés.
3. Installe les dépendances PHP de production depuis `composer.lock`.
4. Vérifie la configuration HTTPS et la connexion PostgreSQL, sans afficher les
   identifiants et sans supprimer de données.
5. Installe les outils frontend verrouillés du paquet Laravel et compile Vite.
   **Les fichiers compilés ne sont pas dans Git : ils sont générés sur Plesk
   à chaque déploiement**, ce qui nécessite les outils Node/pnpm ci-dessus.
6. Place le site brièvement en maintenance pendant la reconstruction des caches.
7. Prépare le lien de stockage, les caches de configuration/routes/vues et signale
   le redémarrage aux éventuels workers de file.
8. Remet le site en ligne.

Pour une mise à jour normale : **push GitHub → Pull Updates → Deploy now**.
Un redémarrage de Node.js n'est pas nécessaire. Si OPcache ne vérifie pas les
modifications des fichiers, recharger/redémarrer **PHP-FPM du domaine** depuis
Plesk ou demander à l'hébergeur de le faire. Le script n'exécute pas de commande
administrateur `systemctl`.

Le déploiement Git direct met les fichiers à jour sur place : ce n'est pas une
procédure atomique « zéro interruption ». Faire les mises à jour sensibles
pendant une période calme et disposer d'une sauvegarde du code, des images
téléversées et de la base.

## 5. Migrations : uniquement après sauvegarde et vérification

Le script normal **n'exécute aucune migration**, ne crée aucun administrateur et
ne lance aucun seeder. Il ne remet aucun solde à zéro.

Si le code inclut de nouvelles migrations encore absentes de la base, examiner
d'abord leur statut, puis sauvegarder la base. Après cette vérification, activer
les migrations explicitement pour ce déploiement :

```bash
PHP_BIN=/opt/plesk/php/8.3/bin/php NODE_BIN_DIR=/opt/plesk/node/22/bin RUN_MIGRATIONS=1 bash scripts/deploy-plesk.sh
```

La base existante doit conserver son historique `migrations`. Ne pas rejouer les
anciennes migrations de conversion monétaire sur une base déjà convertie.
Ne jamais lancer `migrate:fresh`, `db:wipe` ni un reset de données en production.
Si une migration échoue, le script laisse volontairement le site en maintenance :
consulter l'erreur et rétablir un état cohérent avant de lancer `artisan up`.
Il vérifie aussi la présence des tables principales et maintient le site fermé
si la base sélectionnée est vide ou n'a pas le schéma minimal de l'application.

Sur une base complètement neuve, les migrations et les données initiales
(paramètres, pays, catalogue et administrateur) doivent être préparées
explicitement. Un simple déploiement du code ne les copie pas depuis Replit.

## 6. Tâche planifiée obligatoire

Les crédits de revenus et le suivi des dépôts nécessitent le planificateur
Laravel. Ajouter **une seule** tâche planifiée pour l'utilisateur de l'abonnement,
chaque minute (`* * * * *`), en adaptant le domaine et le chemin PHP :

```bash
cd /var/www/vhosts/exemple.com/httpdocs/laravel-app && /opt/plesk/php/8.3/bin/php artisan schedule:run >> storage/logs/scheduler.log 2>&1
```

Dans une tâche Plesk exécutée en environnement shell restreint/chroot, le chemin
visible peut être `/httpdocs/laravel-app` plutôt que `/var/www/vhosts/...` :
vérifier avec « Exécuter maintenant ». Il est aussi possible de choisir le type
« Exécuter un script PHP », de sélectionner `httpdocs/laravel-app/artisan` et de
passer `schedule:run` comme argument, avec la même version PHP.

Un seul hébergement doit exécuter le planificateur sur la même base : à la
bascule, désactiver celui de l'ancien hébergement. Ne pas lancer en parallèle un
autre `schedule:work`. Prévoir la rotation du journal du planificateur.

## 7. Contrôles après le premier déploiement

- `/login` et `/register` s'ouvrent en HTTPS ; les formulaires expirés reviennent
  vers une page fraîche au lieu de laisser une page d'erreur 419.
- Le CSS, les images, `/public/site/css/common.css` et `/static/layui.js`
  répondent correctement.
- Le catalogue et les comptes attendus proviennent de la bonne base.
- La connexion client, la déconnexion et la connexion administrateur fonctionnent.
- Les dossiers de téléversement d'images sont accessibles en écriture au bon utilisateur.
- La tâche planifiée s'exécute une seule fois par minute.
- Les notifications du fournisseur peuvent joindre, sans authentification
  supplémentaire Plesk, les routes HTTPS :
  `/api/ppaypros/payment-callback` et `/api/ppaypros/payout-callback`.
  Les signatures restent contrôlées par l'application. Les nouvelles opérations
  transmettent ces adresses depuis le domaine courant ; surveiller les opérations
  déjà en attente au moment de la bascule, qui peuvent encore cibler l'ancien domaine.
- Ne pas publier `/laravel-app/.env`, `vendor`, les sauvegardes ou les journaux.

Le build peut être vérifié localement avec `bash scripts/build-plesk.sh`.
Le serveur Plesk lui-même doit encore être configuré et contrôlé sur votre domaine :
ce guide et ces scripts ne se connectent pas à votre hébergement.

Références officielles :
[Laravel Toolkit](https://docs.plesk.com/en-US/obsidian/administrator-guide/website-management/laravel-toolkit.80010/),
[Git et actions de déploiement](https://docs.plesk.com/en-US/obsidian/customer-guide/git-support/using-a-local-repository.75825/).
