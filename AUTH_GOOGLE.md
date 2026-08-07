# Authentification Google (OAuth 2.0)

Connexion et inscription via Google pour l'application Messenger, implémentée avec **Laravel Socialite**.

## Fonctionnement

1. L'utilisateur clique sur **"Se connecter avec Google"** (page Login ou Register).
2. Redirection vers le formulaire de consentement Google (`/auth/google`).
3. Google renvoie l'utilisateur sur `/auth/google/callback` avec ses informations.
4. Le serveur :
   - **Crée** un compte si l'email n'existe pas (username auto-généré, `password = null`, email vérifié).
   - **Lie** le compte existant si l'email existe déjà (ajoute `google_id`, aucun doublon).
   - Connecte l'utilisateur et le renvoie vers la liste des conversations.

## Fichiers concernés

| Fichier | Rôle |
|---|---|
| `app/Http/Controllers/GoogleAuthController.php` | Logique OAuth (redirect + callback) |
| `routes/web.php` | Routes `GET /auth/google` et `GET /auth/google/callback` (guest) |
| `config/services.php` | Bloc `google` (Client ID / Secret / Redirect) |
| `database/migrations/2026_08_07_153711_add_google_columns_to_users_table.php` | Colonne `google_id` + `password` nullable |
| `app/Models/User.php` | `google_id` ajouté à `$fillable` |
| `resources/js/Pages/Auth/Login.vue` / `Register.vue` | Bouton Google |
| `.env` | Clés Google |

## Configuration

### 1. Obtenir les clés Google Cloud

1. Aller sur [Google Cloud Console](https://console.cloud.google.com).
2. Créer un projet (ou en sélectionner un).
3. Menu **APIs & Services → OAuth consent screen** :
   - Choisir **External** (ou Internal si domaine Google Workspace).
   - Renseigner : nom de l'app, email de support, email de contact.
   - Ajouter le scope `.../auth/userinfo.email` et `.../auth/userinfo.profile` (par défaut dans "Email address"/"Basic profile").
   - Ajouter tes comptes de test (tant que l'app est en mode "Testing", seuls les emails listés peuvent se connecter).
4. Menu **APIs & Services → Credentials → Create credentials → OAuth client ID** :
   - Type : **Web application**.
   - **Authorized redirect URIs** : `http://localhost/auth/google/callback` (ou URL de production) — c'est la valeur de `GOOGLE_REDIRECT_URI` (config/services.php).
   - Valider : tu obtiens un **Client ID** et un **Client Secret**.

> En mode "Testing", les clés fonctionnent uniquement pour les comptes de test ajoutés.
> Publie l'application ("Publish app") pour une utilisation publique.

### 2. Renseigner le `.env`

```
GOOGLE_CLIENT_ID=xxxxx.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=GOCSPX-xxxxxxxx
GOOGLE_REDIRECT_URI=http://localhost/auth/google/callback
```

Le redirect URI du `.env` **doit correspondre exactement** à l'URI enregistrée dans la console Google (même protocole, domaine et port).

### 3. Lancer les migrations

```
php artisan migrate
```

(La migration ajoute `google_id` et rend `password` nullable — déjà exécutée lors de l'implémentation.)

### 4. Tester

```
php artisan serve
```

Ouvrir `http://localhost/login` et cliquer sur "Se connecter avec Google".

## Gestion des comptes

- **Nouvel email** → création d'un compte : `name` depuis Google, `username` auto-généré (slug du nom + suffixe `-1`, `-2`… en cas de collision), `avatar` = photo Google, `email_verified_at` = maintenant.
- **Email existant** → le compte est **lié** à Google (`google_id` renseigné) et l'utilisateur est connecté. Il peut continuer à se connecter par mot de passe.
- Les comptes créés via Google ont `password = null` : ils ne peuvent pas se connecter par mot de passe tant qu'ils n'en définissent pas un (page Paramètres).

## Erreurs courantes

| Symptôme | Cause | Correctif |
|---|---|---|
| `The redirect uri in the request, <url>, does not match` | Redirect URI non autorisé dans la console Google | Ajouter l'URI exacte dans Credentials → OAuth client ID |
| `Invalid client credentials` / `Client ID not found` | Mauvaises clés dans `.env` | Vérifier Client ID/Secret, puis `php artisan config:clear` |
| `Access blocked: This app's request is invalid` | App pas publiée ou compte non autorisé | Ajouter le compte en test, ou publier l'app |
| Échec de connexion | Clés vides dans `.env` | Renseigner les clés |

## Sécurité

- Ne jamais committer le `.env` (il est dans `.gitignore`).
- En production : HTTPS obligatoire, rediriger vers l'URI de prod, passer l'écran de consentement en mode "In Production".
