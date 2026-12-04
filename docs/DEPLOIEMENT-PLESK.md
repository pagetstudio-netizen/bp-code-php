# Héberger le site Laravel sur Plesk (Linux)

Le dépôt contient plusieurs outils Replit, mais **le site à héberger est
`laravel-app` : Laravel 12 / PHP avec PostgreSQL/Supabase**.
Node.js sert uniquement à compiler les fichiers CSS et JavaScript.

## 1. Application root et Document root

Le tableau suppose que **tout le dépôt GitHub** est déployé dans `httpdocs`.
Les chemins absolus sont des exemples : remplacer `votre-domaine.tld` et
vérifier le répertoire réel de votre abonnement.

| Réglage | Valeur |
| --- | --- |
| Cible de déploiement Git | `httpdocs` |
| Application root Laravel | **`httpdocs/laravel-app`** |
| Document root / racine du site | **`httpdocs/laravel-app/public`** |
| Application root absolu, exemple | `/var/www/vhosts/votre-domaine.tld/httpdocs/laravel-app` |
| Document root absolu, exemple | `/var/www/vhosts/votre-domaine.tld/httpdocs/laravel-app/public` |
| Point d’entrée | `index.php` dans le Document root |
| PHP | **8.3 recommandé**, 8.2 minimum |
| Gestionnaire PHP | **PHP-FPM servi par Apache** |
| Serveur Node permanent / port personnalisé | Aucun |
| HTTPS | Certificat valide et redirection HTTP → HTTPS |

Si Laravel Toolkit demande le chemin relatif **au Document root**, l’Application
root est `..`. Selon l’écran, Plesk affiche déjà le répertoire d’abonnement :
ne pas doubler `httpdocs`.

**Ne jamais exposer le dépôt ni `laravel-app` comme Document root** : les sources,
clés et fichiers de configuration ne doivent pas être publics. Ne pas configurer
une application Node.js ou `app.js` comme serveur du site.

### Apache et nginx

Dans **Paramètres Apache et nginx** :

- activer le **mode proxy nginx → Apache**, `mod_rewrite` et la lecture des `.htaccess` ;
- désactiver **Servir les fichiers statiques directement via nginx** et
  **Traitement intelligent des fichiers statiques** pour laisser Apache traiter
  les anciens chemins `/public/...` et `/static/...` ;
- ne pas activer de cache HTML nginx sur les pages de l’application.

L’entrée publique et les règles Apache sont fournies dans `laravel-app/public`.
Les fichiers actuels ont priorité sur leurs anciennes copies imbriquées.
Les PHP de démonstration et le routeur de développement sont bloqués par Apache.
Ce guide prévoit Apache, pas nginx seul.

### PHP, permissions et OPcache

Activer Ctype, cURL, DOM/XML, Fileinfo, GD, Mbstring, OpenSSL, PDO,
**pdo_pgsql**, Session, Tokenizer. JSON/Filter/Hash/PCRE sont intégrés aux PHP
récents ; ZIP/unzip facilite l’installation Composer.
Le PHP en ligne de commande doit être celui du site, par exemple
`/opt/plesk/php/8.3/bin/php`, pas un ancien PHP système.

PHP-FPM, le déploiement Git et les tâches planifiées doivent utiliser
**l’utilisateur de l’abonnement Plesk**. `storage`, `bootstrap/cache` et les
dossiers d’images téléversées doivent lui appartenir et être inscriptibles.
Ne pas utiliser `chmod 777`. Le script limite `.env` et les caches PHP privés à 600.

Conserver `opcache.validate_timestamps=1`, idéalement avec
`opcache.revalidate_freq=0`. Sinon, recharger/redémarrer le pool PHP-FPM du domaine
après chaque déploiement. Un redémarrage Node n’est pas nécessaire.

## 2. Configuration privée, une seule fois

Dans le gestionnaire de fichiers Plesk, copier `laravel-app/.env.example` vers
**`laravel-app/.env`**, puis compléter **sur le serveur uniquement** :

```dotenv
APP_NAME="Mining Site"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://votre-domaine.tld
APP_KEY=
SESSION_SECRET=

DB_CONNECTION=pgsql
SUPABASE_DATABASE_URL=

CACHE_DRIVER=file
QUEUE_CONNECTION=sync
SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax
SESSION_DOMAIN=null

ADMIN_ROUTE=
ADMIN_LOGIN_EMAIL=
ADMIN_LOGIN_PHONE=
ADMIN_LOGIN_PIN=
ADMIN_LOGIN_PASSWORD=

PPAYPROS_BASE_URL=https://pay.ppaypros.com
PPAYPROS_TIMEOUT_SECONDS=20
PPAYPROS_AMOUNT_MINOR_UNITS_PER_FCFA=100
PPAYPROS_MCH_NO_BJ=
PPAYPROS_APP_ID_BJ=
PPAYPROS_PRIVATE_KEY_BJ=
PPAYPROS_MCH_NO_CI=
PPAYPROS_APP_ID_CI=
PPAYPROS_PRIVATE_KEY_CI=
PPAYPROS_MCH_NO_CM=
PPAYPROS_APP_ID_CM=
PPAYPROS_PRIVATE_KEY_CM=
PPAYPROS_MCH_NO_TG=
PPAYPROS_APP_ID_TG=
PPAYPROS_PRIVATE_KEY_TG=
```

Les lignes vides sont à compléter avec les **mêmes valeurs privées existantes**,
pas à utiliser telles quelles. La forme `PPAYPROS_BJ_MCH_NO` du modèle est aussi
acceptée ; ne pas renseigner deux variantes contradictoires.
Utiliser des guillemets pour les valeurs contenant espaces ou `#`. Une clé PEM
multi-ligne peut être conservée entre guillemets doubles avec ses lignes complètes.

- Conserver **la même URL Supabase**, les mêmes comptes, produits et historiques.
  Ne pas créer une base MySQL vide à la place. Vérifier l’accès réseau, SSL et
  IPv4/IPv6 depuis le serveur Plesk.
- Reprendre la même **APP_KEY** si elle existe. Si Replit utilise sa clé de
  secours, transférer **le même SESSION_SECRET** et laisser APP_KEY vide :
  l’application retrouvera la même clé. Ne pas changer cette valeur aux mises à jour.
- Seulement pour une installation entièrement neuve, sans clé ni données
  chiffrées à préserver : installer d’abord les dépendances Composer sans scripts,
  puis exécuter `php artisan key:generate --force` avec le PHP Plesk, une seule fois.
  Cette commande n’est jamais lancée automatiquement par le déploiement.
- Conserver la route et les quatre identifiants de connexion administrateur,
  ainsi que les clés de paiement des quatre pays. Aucun paiement n’est envoyé
  pendant le déploiement.
- Compléter SMTP si les e-mails sont utilisés.
- Ne pas transférer `REPLIT_DEV_DOMAIN`, `TEMP_CUSTOMER_RESET_PASSWORD`, les
  journaux ou les caches. Ne jamais publier les vraies valeurs dans GitHub.
  Les secrets Replit ne sont pas copiés automatiquement vers Plesk.

Les utilisateurs devront normalement se reconnecter après le changement de
domaine/hébergement : les anciens cookies et fichiers de session ne migrent pas.

Transférer aussi les **images et fichiers téléversés non suivis par Git** vers
le même emplacement (`storage/app/public` ou leur dossier sous `public`), sans
écraser les fichiers présents. Le script crée le lien `public/storage` mais ne
synchronise pas les fichiers de l’ancien hébergement. Sauvegarder ces fichiers
séparément du code.

## 3. Outils de compilation sur le serveur

Installer Composer 2 et Node.js **22.12+ recommandé** (20.19+ également accepté),
puis pnpm **10.26.1** pour l’utilisateur Plesk. Exemple pour Node 22 :

```bash
export PATH="/opt/plesk/node/22/bin:$HOME/.local/bin:$PATH"
npm install --global --prefix "$HOME/.local" pnpm@10.26.1
```

Cela concerne le **serveur Plesk**, pas Replit. Corepack peut aussi fournir pnpm.
L’extension Composer fournit généralement `/usr/lib/plesk-9.0/composer.phar` :
adapter ce chemin si nécessaire. L’accès shell doit permettre Bash et `flock` ;
un shell chroot trop restreint doit être adapté par l’hébergeur.

Ne pas lancer `npm install` dans le seul dossier Laravel : les dépendances
utilisent le catalogue pnpm du workspace. Les assets compilés et dépendances
restent hors Git et sont reconstruits sur Plesk depuis les lockfiles.

## 4. GitHub → Pull → Deploy now

1. Pousser **tout le dépôt**, pas seulement `laravel-app`, sur GitHub.
   Conserver les lockfiles, `pnpm-workspace.yaml`, `package.json`, les `.htaccess`
   et les scripts. Ne pas ajouter `.env`, `vendor`, `node_modules`, `public/hot`,
   les caches, les sauvegardes ou un export SQL.
2. Dans **Plesk → Git**, connecter le dépôt, choisir la branche et la cible
   **`httpdocs`**, puis le mode de déploiement manuel.
3. Activer les **actions supplémentaires de déploiement** :

```bash
cd /var/www/vhosts/votre-domaine.tld/httpdocs
export PATH="$HOME/.local/bin:$PATH"
PHP_BIN=/opt/plesk/php/8.3/bin/php \
NODE_BIN_DIR=/opt/plesk/node/22/bin \
COMPOSER_BIN=/usr/lib/plesk-9.0/composer.phar \
bash scripts/deploy-plesk.sh
```

4. Adapter le domaine, les chemins et versions avant de sauvegarder.
5. Après chaque push : **Pull Updates**, puis **Deploy now** et attendre
   « Déploiement terminé ». Redémarrer PHP-FPM si OPcache l’exige.

Le script verrouille les déploiements concurrents, compile les assets, installe
les dépendances PHP de production, vérifie la configuration et l’accès PostgreSQL
en lecture seule, puis prépare stockage et caches sous une brève maintenance.
Il contrôle les tables principales avant de rouvrir le site.
**Par défaut, aucune migration ni aucun seeder, reset ou crédit de revenus n’est exécuté.**

Une erreur de cache entraîne le nettoyage des caches partiels puis la réouverture.
Une erreur de migration explicitement autorisée ou un schéma principal absent
laisse volontairement le site en maintenance pour intervention. Une maintenance
préexistante n’est pas écrasée. Corriger la cause avant `artisan up`.
Le déploiement met le code à jour en place, sans retour automatique à l’ancienne
version : une courte indisponibilité est possible. Disposer d’une sauvegarde.

**Ne pas utiliser** `scripts/post-merge.sh`, `start-replit.sh` ou
`build-replit.sh` comme action Plesk : le premier contient des migrations propres
au développement.

### Migrations uniquement sur décision explicite

Pour transférer ce site sur sa base actuelle, ne pas activer cette option.
Si une future mise à jour nécessite une migration, examiner d’abord son statut
et son contenu, sauvegarder la base puis autoriser explicitement :

```bash
PHP_BIN=/opt/plesk/php/8.3/bin/php NODE_BIN_DIR=/opt/plesk/node/22/bin RUN_MIGRATIONS=1 bash scripts/deploy-plesk.sh
```

Conserver l’historique `migrations` de la base ; ne pas rejouer les conversions
monétaires déjà appliquées. Ne jamais utiliser `migrate:fresh` ni `db:wipe`.
Une base neuve nécessiterait un travail distinct sur les données initiales.

## 5. Tâche planifiée obligatoire

Sous le même utilisateur d’abonnement, créer **une seule** tâche « Exécuter une
commande », chaque minute :

```cron
* * * * * cd /var/www/vhosts/votre-domaine.tld/httpdocs/laravel-app && /opt/plesk/php/8.3/bin/php artisan schedule:run --no-interaction >> storage/logs/scheduler.log 2>&1
```

Si la fréquence est dans des champs séparés, saisir les cinq étoiles là et
copier seulement la commande. En chroot, le chemin visible peut commencer
par `/httpdocs` : vérifier avec « Exécuter maintenant ». Le type « Exécuter un
script PHP » peut aussi lancer `httpdocs/laravel-app/artisan` avec `schedule:run`
comme argument et la bonne version PHP. Prévoir la rotation du journal.

Cette tâche traite les revenus quotidiens et dépôts périmés.
**Arrêter le planificateur de l’ancien hébergement après bascule** si la même
base est partagée. Ne pas faire tourner Replit et Plesk comme deux planificateurs
de production. Aucun worker permanent n’est requis avec `QUEUE_CONNECTION=sync`.

## 6. Contrôles après bascule

- `/login`, `/register`, les styles/images et les sessions fonctionnent en HTTPS ;
- `/public/site/css/common.css`, `/static/layui.js` et
  `/static/jquery-3.5.1.min.js` ne renvoient pas 404 ;
- clients, catalogue, historiques et panneau administrateur viennent de la
  bonne base ; les dossiers de téléversement sont inscriptibles ;
- un formulaire expiré revient vers une page fraîche, et la déconnexion fonctionne ;
- le planificateur ne tourne qu’une fois sur l’hébergement actif ;
- les routes `/api/ppaypros/payment-callback` et `/api/ppaypros/payout-callback`
  sont joignables sur le nouveau domaine sans protection d’accès Plesk ;
  l’application vérifie toujours leurs signatures. Adapter les éventuelles URL
  fixes chez le prestataire et surveiller les opérations encore en attente qui
  peuvent cibler l’ancien domaine. Ne pas utiliser une URL d’aperçu Replit.

Vérification locale : `bash scripts/build-plesk.sh`, puis
`php laravel-app/deploy/verify-build.php`.
Le contrôle de configuration seul est disponible avec
`php laravel-app/deploy/check-plesk.php --config-only` ; sans ce drapeau, il
contrôle aussi l’accès PostgreSQL en lecture seule.
Les essais financiers réels nécessitent une autorisation séparée.

### Limite existante avant ouverture publique

Le code de vérification à l’inscription est **simulé dans le navigateur** et
n’est pas vérifié comme un vrai code SMS côté serveur. Le transfert sur Plesk
ne le transforme pas en contrôle de possession du numéro : ce point est à
sécuriser séparément avant de le présenter comme une sécurité réelle.

### Dépannage

- 404 généralisées : Document root, Apache/mod_rewrite et `.htaccess`.
- Styles en 404 : désactiver les deux traitements de fichiers statiques nginx.
- 500 : contrôler les erreurs du déploiement, PHP/Composer et permissions.
- Session/419 : HTTPS, clé inchangée, `.env`, permissions sessions et config
  reconstruite ; les cookies de l’ancien domaine ne migrent pas.
- Base inaccessible : pdo_pgsql, URL existante, réseau/SSL ; ne pas migrer pour
  corriger un problème de réseau.
- Ancien code : bonne branche Git, déploiement réussi, puis OPcache/PHP-FPM.

Le serveur Plesk lui-même reste à configurer et contrôler sur votre domaine :
ces scripts ne se connectent pas à votre hébergement depuis Replit.

Documentation officielle :
- https://docs.plesk.com/en-US/obsidian/administrator-guide/website-management/laravel-toolkit.80010/
- https://docs.plesk.com/en-US/obsidian/customer-guide/git-support/using-a-local-repository.75825/
