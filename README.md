# 💬 MessengerApp WebSocket

Application de messagerie instantanée en temps réel construite avec **Laravel 12**, **Laravel Reverb (WebSocket)**, **Inertia.js**, **Vue 3**, **Pinia**, **PrimeVue 4** et **Tailwind CSS v4**.

---

## ✨ Fonctionnalités principales

- **Authentification** : inscription/connexion classique (email + mot de passe) et **Google OAuth 2.0** (`Laravel Socialite` — voir [AUTH_GOOGLE.md](AUTH_GOOGLE.md)).
- **Messagerie temps réel (WebSocket)** : conversations privées (1-à-1) et groupes, indicateur de saisie (*typing*), accusés de lecture, réactions emoji, réponses, édition et suppression de messages.
- **Médias & fichiers** : envoi d'images, vidéos, audios, stickers et fichiers (jusqu'à 500 Mo) stockés sur **Supabase Storage**.
- **Présence & notifications** : statut en ligne/hors ligne/occupé/absent en direct (`presence` channel) et notifications persistées + temps réel (`NewMessageNotification`).
- **Appels audio & vidéo P2P** : appels en **WebRTC** avec signalisation via Laravel Reverb (`CallInitiated`).
- **Paramètres utilisateur** : gestion du profil, avatar (stockage local `public`), mot de passe, thème (`dark`/`light`/`system`) et préférences.

---

## 🛠️ Stack technique

| Couche | Technologies |
| :--- | :--- |
| **Backend** | PHP `^8.2`, Laravel `^12.0`, Laravel Reverb `^1.10`, Inertia Laravel `^3.1`, Laravel Sanctum `^4.3`, Laravel Socialite `^5.29`, Tighten Ziggy `^2.6` |
| **Frontend** | Vue `^3.5`, Inertia Vue 3 `^3.3`, Pinia `^3.0`, PrimeVue `^4.5` (Aura + PrimeIcons), Tailwind CSS `^4.3`, Laravel Echo `^2.3`, Pusher JS `^8.5`, SimplePeer / WebRTC, Vite `^7.0` |
| **Base de données** | SQLite, MySQL / MariaDB ou PostgreSQL (ex. Supabase) |
| **Stockage** | Supabase Storage (médias de messages) + disque `public` Laravel (avatars) |
| **Production (Docker)** | PHP 8.2-FPM + Nginx (reverse proxy HTTP + WebSocket) + Reverb (`start.sh`) |

---

## 📋 Prérequis

Avant de démarrer, assurez-vous d'avoir installé :

- **PHP >= 8.2** avec les extensions : `pdo`, `pdo_mysql` / `pdo_pgsql` / `pdo_sqlite` (selon votre BDD), `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `zip`, `pcntl` (recommandée pour Reverb et les queues)
- **Composer 2**
- **Node.js >= 20** et **npm**
- **Une base de données** : MySQL/MariaDB, PostgreSQL (local ou Supabase) ou SQLite
- **Un projet Supabase** avec un bucket Storage (nécessaire pour l'upload d'images, vidéos, audios et fichiers dans les conversations)
- *(Optionnel)* Des identifiants **Google Cloud OAuth 2.0** pour la connexion via Google

---

## ⚙️ Configuration du fichier `.env`

> **Important :** ce dépôt ne contient pas de fichier `.env.example`, et `.env` est ignoré par Git (`.gitignore`).  
> Créez un fichier `.env` à la racine du projet (ou ouvrez le fichier `.env` existant s'il est vide) et collez-y la configuration ci-dessous en l'adaptant à votre environnement.

### Modèle complet `.env` (Développement local)

```env
# ─── Application ──────────────────────────────────────────────────
APP_NAME=Messenger
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000

APP_LOCALE=fr
APP_FALLBACK_LOCALE=fr
APP_FAKER_LOCALE=fr_FR

APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12

# ─── Logs ─────────────────────────────────────────────────────────
LOG_CHANNEL=stack
LOG_STACK=single
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=debug

# ─── Base de données ──────────────────────────────────────────────
# Option 1 : MySQL / MariaDB (par défaut recommandé en local)
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=messengerapp_websocket
DB_USERNAME=root
DB_PASSWORD=

# Option 2 : PostgreSQL / Supabase (décommenter et commenter l'option MySQL)
# DB_CONNECTION=pgsql
# DB_HOST=votre-host.pooler.supabase.com
# DB_PORT=5432
# DB_DATABASE=postgres
# DB_USERNAME=postgres.votre_ref
# DB_PASSWORD=votre_mot_de_passe_db
# DB_SSLMODE=require

# Option 3 : SQLite (sans serveur BDD externe)
# DB_CONNECTION=sqlite
# DB_DATABASE=/chemin/absolu/vers/database/database.sqlite

# ─── Supabase Storage (Envoi de fichiers / médias) ────────────────
SUPABASE_URL=https://votre-projet.supabase.co
SUPABASE_KEY=votre_cle_anon_supabase
SUPABASE_SECRET=votre_cle_service_role_supabase
SUPABASE_BUCKET=messenger-files

# ─── Google OAuth 2.0 (Optionnel — Laravel Socialite) ──────────────
GOOGLE_CLIENT_ID=votre_client_id.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=GOCSPX-votre_client_secret
GOOGLE_REDIRECT_URI=http://localhost:8000/auth/google/callback

# ─── Sessions / Broadcast / Fichiers / Queues / Cache ─────────────
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null

BROADCAST_CONNECTION=reverb
FILESYSTEM_DISK=local
QUEUE_CONNECTION=database
CACHE_STORE=database

# ─── Mail ─────────────────────────────────────────────────────────
MAIL_MAILER=log
MAIL_HOST=127.0.0.1
MAIL_PORT=2525
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS="hello@example.com"
MAIL_FROM_NAME="${APP_NAME}"

# ─── Reverb WebSocket (Backend) ────────────────────────────────────
REVERB_APP_ID=100001
REVERB_APP_KEY=votre_reverb_app_key
REVERB_APP_SECRET=votre_reverb_app_secret
REVERB_HOST=localhost
REVERB_PORT=8080
REVERB_SCHEME=http

# ─── Reverb Redis Scaling (Optionnel : multi-instances) ───────────
REVERB_SCALING_ENABLED=false
REVERB_SCALING_CHANNEL=reverb
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

# ─── Vite (Frontend) ──────────────────────────────────────────────
VITE_APP_NAME="${APP_NAME}"
VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"

# ─── WebRTC STUN / TURN (Optionnel pour appels audio/vidéo) ────────
# VITE_STUN_SERVER=stun:stun.l.google.com:19302
# VITE_TURN_SERVER=
# VITE_TURN_USERNAME=
# VITE_TURN_CREDENTIAL=
```

### Explication des sections importantes du `.env`

1. **`APP_KEY` et `APP_URL`** :
   - Laissez `APP_KEY=` vide au départ : la commande `php artisan key:generate` la remplira automatiquement.
   - Si vous utilisez `php artisan serve`, le serveur tourne sur `http://localhost:8000` : gardez `APP_URL=http://localhost:8000`.
2. **`DB_*` (Base de données)** :
   - Créez la base de données (ex. `CREATE DATABASE messengerapp_websocket;` en MySQL) avant de lancer les migrations.
   - Si vous choisissez `sqlite`, créez un fichier vide `database/database.sqlite` (ou laissez Laravel le créer lors du `migrate`).
3. **`REVERB_*` et `VITE_REVERB_*`** :
   - `REVERB_APP_ID`, `REVERB_APP_KEY` et `REVERB_APP_SECRET` peuvent être générés automatiquement avec `php artisan reverb:install` ou définis manuellement avec des chaînes aléatoires.
   - Les variables `VITE_*` sont injectées côté navigateur (`resources/js/bootstrap.js`). Après toute modification d'une variable `VITE_*`, redémarrez `npm run dev` (ou relancez `npm run build`).
4. **`SUPABASE_*` (Upload de médias dans les messages)** :
   - `MessageController` envoie les pièces jointes (`image`, `video`, `audio`, `file`) vers Supabase Storage via l'API REST.
   - Dans votre tableau de bord Supabase (**Project Settings → API** et **Storage**) :
     - `SUPABASE_URL` : URL du projet Supabase.
     - `SUPABASE_KEY` : clé publique `anon`.
     - `SUPABASE_SECRET` : clé **`service_role`** (utilisée côté serveur pour l'upload).
     - `SUPABASE_BUCKET` : nom du bucket (ex. `messenger-files`), configuré en **Public bucket** pour que les URLs générées (`/storage/v1/object/public/...`) soient accessibles dans le chat.
5. **`QUEUE_CONNECTION`** :
   - La notification `NewMessageNotification` implémente `ShouldQueue` et `ShouldBroadcast`.
   - Avec `QUEUE_CONNECTION=database`, un worker de queue (`php artisan queue:listen`) **doit tourner** pour envoyer les notifications.
   - Pour tester sans lancer de worker, vous pouvez mettre `QUEUE_CONNECTION=sync`.
6. **`GOOGLE_*` (Authentification Google)** :
   - Consultez [AUTH_GOOGLE.md](AUTH_GOOGLE.md) pour créer les identifiants OAuth 2.0 dans Google Cloud Console.
   - `GOOGLE_REDIRECT_URI` doit correspondre **exactement** à l'URI de redirection autorisée dans Google Cloud Console (ex. `http://localhost:8000/auth/google/callback` avec `php artisan serve`).

---

## 🚀 Installation et démarrage du projet (Local)

### 1. Installer les dépendances

```bash
composer install
npm install
```

### 2. Configurer `.env` et générer la clé d'application

Remplissez le fichier `.env` (voir section précédente), puis exécutez :

```bash
php artisan key:generate
```

### 3. Créer le lien symbolique de stockage (pour les avatars)

```bash
php artisan storage:link
```

### 4. Exécuter les migrations (et optionnellement le seeder)

```bash
php artisan migrate
```

*(Optionnel)* Pour créer un utilisateur de test (`test@example.com`) :

```bash
php artisan db:seed
```

### 5. Générer les routes Ziggy (si nécessaire)

```bash
php artisan ziggy:generate
```

### 6. Démarrer tous les services en développement

L'application nécessite **Laravel**, **Vite**, **le worker de queue** et **le serveur WebSocket Reverb** en parallèle.

> **Note :** le script `composer run dev` lance `php artisan serve`, `queue:listen`, `pail` et `npm run dev`, mais **ne démarre pas Reverb**. Il faut donc lancer Reverb en plus.

**Méthode rapide (2 terminaux) :**

```bash
# Terminal 1 : Laravel + Queue + Logs + Vite
composer run dev
```

```bash
# Terminal 2 : Serveur WebSocket Reverb
php artisan reverb:start
```

*(Astuce : utilisez `php artisan reverb:start --debug` pour voir les connexions et événements WebSocket dans le terminal.)*

**Méthode manuelle (4 terminaux séparés) :**

```bash
# Terminal 1 : Serveur HTTP Laravel
php artisan serve

# Terminal 2 : Serveur WebSocket Reverb
php artisan reverb:start

# Terminal 3 : Worker de queues (notifications)
php artisan queue:listen --tries=1 --timeout=0

# Terminal 4 : Compilateur Vite (HMR)
npm run dev
```

Ouvrez ensuite votre navigateur sur **`http://localhost:8000`**.

---

## 🧪 Tests et qualité du code

```bash
# Lancer la suite de tests PHPUnit
composer run test

# Formater le code PHP avec Laravel Pint
./vendor/bin/pint
```

---

## 🐳 Déploiement en production (Docker / Render)

Le projet inclut [Dockerfile](Dockerfile), [start.sh](start.sh) et [nginx.conf.template](nginx.conf.template) pour un déploiement tout-en-un (Nginx + PHP-FPM + Reverb sur un seul port `$PORT`).

### Fonctionnement

- **Build Docker** : installe PHP/Composer/Node, exécute `php artisan ziggy:generate` et `npm run build` avec les variables `VITE_*` passées en `ARG`.
- **Démarrage (`start.sh`)** :
  1. Exécute `php artisan migrate --force`.
  2. Injecte `$PORT` dans Nginx (proxy `/app/` vers Reverb sur `127.0.0.1:6001` et le trafic HTTP vers PHP-FPM sur `127.0.0.1:9000`).
  3. Lance `php artisan reverb:start --host=0.0.0.0 --port=6001`, `php-fpm` et `nginx`.

### Variables d'environnement spécifiques à la production

- **Build Args Docker (`VITE_*`)** :
  - `VITE_APP_NAME=Messenger`
  - `VITE_REVERB_APP_KEY=<votre_cle>`
  - `VITE_REVERB_HOST=<votre-domaine.onrender.com>`
  - `VITE_REVERB_PORT=443`
  - `VITE_REVERB_SCHEME=https`
- **Variables Runtime** :
  - `APP_ENV=production` *(force le schéma HTTPS via `AppServiceProvider`)*
  - `APP_DEBUG=false`
  - `APP_URL=https://<votre-domaine>`
  - `REVERB_HOST=<votre-domaine>`
  - `REVERB_PORT=443`
  - `REVERB_SCHEME=https`
  - `REVERB_SERVER_HOST=127.0.0.1`
  - `REVERB_SERVER_PORT=6001`
  - `REVERB_SERVER_SCHEME=http` *(permet à PHP de contacter Reverb en interne dans le conteneur)*
  - `QUEUE_CONNECTION=sync` *(recommandé si aucun worker `queue:work` séparé n'est lancé dans `start.sh`)*
  - `GOOGLE_REDIRECT_URI=https://<votre-domaine>/auth/google/callback`

---

## 🛠️ Dépannage rapide

| Problème | Cause fréquente | Solution |
| :--- | :--- | :--- |
| Les messages n'arrivent pas en direct | Reverb non démarré ou désalignement `REVERB_*` / `VITE_REVERB_*` | Vérifier `php artisan reverb:start`, aligner les clés/ports dans `.env` et relancer `npm run dev` |
| Pas de notifications temps réel | `QUEUE_CONNECTION=database` sans worker actif | Lancer `php artisan queue:listen` ou passer à `QUEUE_CONNECTION=sync` |
| Erreur lors de l'envoi d'image/vidéo/fichier | Configuration Supabase manquante ou incorrecte | Vérifier `SUPABASE_URL`, `SUPABASE_SECRET` (`service_role`) et l'existence du bucket public `SUPABASE_BUCKET` |
| Avatar uploadé non affiché | Lien symbolique `public/storage` manquant | Exécuter `php artisan storage:link` |
| Erreur Google OAuth (`redirect_uri_mismatch`) | URL différente entre `.env` et Google Cloud Console | Aligner `GOOGLE_REDIRECT_URI` (ex. `http://localhost:8000/auth/google/callback`) et vider le cache (`php artisan config:clear`) |
| Modifications `.env` non prises en compte | Cache de configuration Laravel ou Vite | Exécuter `php artisan config:clear` et redémarrer Vite / Reverb |

---

## 📚 Documentation complémentaire

- [Guide.md](Guide.md) — Architecture détaillée du système WebSocket (Reverb, canaux, événements, WebRTC)
- [AUTH_GOOGLE.md](AUTH_GOOGLE.md) — Guide complet pour configurer l'authentification Google OAuth 2.0
