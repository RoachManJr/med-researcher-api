# Ancient Mediterranean Archaeological Researchers API

A REST API built with **Slim 4 + MySQL (PDO)**. It covers researchers of the ancient Mediterranean, the sites they excavated, their publications and the institutions they worked at.

- `/researchers` is the only top-level collection.
- **Sites, publications and institutions** are *shared* rows. You reach them through a researcher (`/researchers/{id}/sites`), and join tables link them to researchers, with details such as role and years.
- **Reads are public.** Writes (POST / PUT / DELETE) need a **JWT**.
- Full CRUD, filtering, search, sorting, pagination, and JSON error responses with field-level validation messages.

The full spec is in [`openapi.yaml`](openapi.yaml). Paste it into <https://editor.swagger.io> to browse it and try requests.

---

## Requirements

- PHP 8.1+ with `pdo_mysql`
- Composer
- MySQL 8 or MariaDB 10.5+ (XAMPP / WAMP / MAMP are fine)

## Setup

```bash
# 1. Install dependencies
composer install

# 2. Create the database (drops and recreates `med_researchers`) and load the seed data
mysql -u root -p < database/schema.sql
mysql -u root -p < database/seed.sql
#   (or import both files in phpMyAdmin, schema first)

# 3. Configure
cp .env.example .env
#   - set DB_USER / DB_PASS
#   - set JWT_SECRET to 32+ random characters:
php -r "echo bin2hex(random_bytes(32));"

# 4. Run
composer start          # = php -S localhost:8080 -t public
```

Open <http://localhost:8080/> and you should see the API info.

**Running under Apache (XAMPP/WAMP)?** Put the project in `htdocs`, then set `APP_BASE_PATH` in `.env` to the URL path of `public`, e.g. `/med-researchers-api/public`. `public/.htaccess` already routes every request to `index.php` (needs `mod_rewrite`).

## Deploying to Railway

The repo is ready for Railway. The included `Dockerfile` builds PHP 8.3 + Apache, serves `public/`, and listens on Railway's `$PORT`. On first boot it **creates and seeds the tables automatically** (`database/setup.php`), so you don't need a MySQL client.

1. **Push to GitHub.** `.gitignore` keeps `vendor/` and `.env` out of the repo.
   ```bash
   git init && git add . && git commit -m "Researchers API"
   git branch -M main
   git remote add origin https://github.com/<you>/med-researchers-api.git
   git push -u origin main
   ```
2. **Create the project.** On [railway.com](https://railway.com): **New Project → Deploy from GitHub repo**, then pick the repo. Railway finds `railway.json` and the `Dockerfile` by itself. The first deploy will fail to connect to a database. That's expected, because the database doesn't exist yet.
3. **Add MySQL.** In the same project: **+ Create → Database → MySQL**. Leave the service name as `MySQL`.
4. **Set the app's variables.** Open the app service → **Variables** → **Raw Editor**, and paste:
   ```
   DB_HOST=${{MySQL.MYSQLHOST}}
   DB_PORT=${{MySQL.MYSQLPORT}}
   DB_NAME=${{MySQL.MYSQLDATABASE}}
   DB_USER=${{MySQL.MYSQLUSER}}
   DB_PASS=${{MySQL.MYSQLPASSWORD}}
   JWT_SECRET=<paste 64 random hex chars>
   APP_DEBUG=false
   ```
   Generate the secret with `php -r "echo bin2hex(random_bytes(32));"`. If you renamed the database service, replace `MySQL` in those references with its name (it's case-sensitive).
5. **Deploy.** Saving the variables triggers a redeploy. The deploy logs should show:
   ```
   [setup] Ran schema.sql
   [setup] Ran seed.sql
   [setup] Database `railway` is ready.
   ```
   Later deploys print `Tables already exist ... nothing to do`, so your data is never wiped.
6. **Get a public URL.** App service → **Settings → Networking → Generate Domain**. Then try `https://<your-app>.up.railway.app/researchers`.

**Updating:** push to `main` and Railway redeploys automatically.

**Starting the data over:** in the MySQL service's **Data** tab, drop all the tables, then redeploy the app. It re-seeds itself. To stop it seeding automatically, set `DB_AUTO_SETUP=false`.

**Troubleshooting**
- *"Database not reachable yet" in the logs.* Check the app's Variables tab: each `DB_*` value should resolve to a real value, not the literal `${{...}}` text.
- *500 errors.* Temporarily set `APP_DEBUG=true` to see the real error message, then set it back to `false`.

## Authentication

A demo account is seeded: **`demo@example.com` / `Password123!`**.

```bash
# Register (optional)
curl -X POST localhost:8080/account -H "Content-Type: application/json" \
  -d '{"first_name":"Lucas","last_name":"T","email":"lucas@example.com","password":"supersecret"}'

# Log in, then get a token (valid for JWT_TTL_MINUTES, default 60)
curl -X POST localhost:8080/token -H "Content-Type: application/json" \
  -d '{"email":"demo@example.com","password":"Password123!"}'

# Use it on writes
curl -X POST localhost:8080/researchers \
  -H "Content-Type: application/json" -H "Authorization: Bearer <token>" \
  -d '{"first_name":"Luigi","last_name":"Pernier","nationality":"Italian","specialization":"Minoan archaeology"}'
```

## Endpoints

| Method | Path | Auth | Description |
|---|---|---|---|
| GET | `/` | – | API info |
| POST | `/account` | – | Register a user |
| POST | `/token` | – | Log in, get a JWT |
| GET | `/researchers` | – | List researchers (filters, sorting, pagination) |
| POST | `/researchers` | JWT | Create a researcher |
| GET | `/researchers/{id}` | – | Get one researcher |
| PUT | `/researchers/{id}` | JWT | Update the fields sent |
| DELETE | `/researchers/{id}` | JWT | Delete a researcher and their links (shared rows are kept) |
| GET | `/researchers/{id}/{resource}` | – | List linked sites / publications / institutions |
| POST | `/researchers/{id}/{resource}` | JWT | Link an existing row, or create one and link it |
| GET | `/researchers/{id}/{resource}/{itemId}` | – | Get one linked row with its link details |
| PUT | `/researchers/{id}/{resource}/{itemId}` | JWT | Update link fields and/or the shared row |
| DELETE | `/researchers/{id}/{resource}/{itemId}` | JWT | Unlink (the shared row stays) |

`{resource}` is `sites`, `publications` or `institutions`.

### Listing researchers

| Param | Example | Notes |
|---|---|---|
| `name` | `?name=evans` | Partial match on the full name |
| `specialization` | `?specialization=minoan` | Partial match |
| `nationality` | `?nationality=British` | Exact match |
| `active_in` | `?active_in=1900` | Active in that year |
| `sort_by` | `?sort_by=birth_year` | `researcher_id, first_name, last_name, nationality, specialization, birth_year, death_year, active_from, active_to` (default `last_name`) |
| `order` | `?order=desc` | `asc` (default) or `desc` |
| `page`, `page_size` | `?page=2&page_size=5` | Defaults 1 / 10, max page size 100 |

The response looks like `{ "meta": { page, page_size, total, total_pages }, "data": [ ... ] }`. Each researcher includes `_links` to its nested resources.

### Nested resources: how writes work

| Request | Body | Effect |
|---|---|---|
| `POST /researchers/14/sites` | `{"site_id": 1, "role": "Visitor", "start_year": 1901}` | **Links** existing Knossos to researcher 14 |
| `POST /researchers/14/sites` | `{"name": "Phaistos", "region": "Crete", "role": "Excavation director"}` | **Creates** Phaistos, then links it |
| `PUT /researchers/14/sites/1` | `{"role": "Collaborator"}` | Changes only researcher 14's link |
| `PUT /researchers/14/sites/1` | `{"period": "Bronze Age"}` | Changes the shared site, for **everyone** linked to it |
| `DELETE /researchers/14/sites/1` | – | Removes the link; Knossos still exists |

Link fields per resource:

- **sites:** `role`, `start_year`, `end_year`
- **publications:** `author_order` (use it for co-authors, e.g. Ventris & Chadwick)
- **institutions:** `position`, `start_year`, `end_year`

Site and institution names are unique. Creating a duplicate returns `409` and tells you to link the existing row by its id.

## Errors

Every error uses the same shape:

```json
{
  "error": {
    "status": 422,
    "title": "422 Unprocessable Entity",
    "message": "Validation failed.",
    "errors": {
      "birth_year": ["Must be an integer."],
      "death_year": ["Must be greater than or equal to birth_year."],
      "foo": ["Unknown field."]
    }
  }
}
```

| Status | When |
|---|---|
| 400 | The body isn't a JSON object (bad syntax, an array, or a missing `Content-Type: application/json`) |
| 401 | Missing, invalid or expired token, or a wrong email/password |
| 404 | Unknown route, researcher not found, or the item isn't linked to that researcher |
| 409 | Email already registered, link already exists, or duplicate site/institution name |
| 422 | Validation failed (`errors` lists messages per field) |
| 500 | Unexpected error (details shown only when `APP_DEBUG=true`) |

## Project structure

```
config/
  container.php        PHP-DI definitions: settings, PDO, JwtService
  routes.php           All routes
database/
  schema.sql           Tables, join tables, foreign keys
  seed.sql             13 researchers, 12 sites, 16 publications, 12 institutions + demo user
  setup.php            Creates + seeds the tables if missing (runs on Docker/Railway boot)
docker/apache.conf     Apache vhost: serves public/, listens on $PORT
Dockerfile, .dockerignore, railway.json   Railway deployment
public/
  index.php            Front controller: bootstraps Slim, middleware and error handler
src/
  Controllers/
    BaseController.php            json() and body() helpers
    ResearchersController.php     /researchers CRUD + listing
    NestedResourceController.php  Shared link/unlink/update logic for nested resources
    Researcher{Sites,Publications,Institutions}Controller.php
    AccountController.php         /account and /token
  Models/
    ResearcherModel.php           Researcher SQL + field rules
    LinkedResourceModel.php       Generic SQL for shared rows + join tables
    {Site,Publication,Institution}Model.php   Table names + field rules only
    UserModel.php
  Middleware/JwtAuthMiddleware.php   Lets GET through, requires a JWT for writes
  Helpers/InputValidator.php         Field spec -> Valitron rules
  Helpers/Paginator.php, JwtService.php
  Exceptions/                        422 and 409 exceptions
  Handlers/JsonErrorRenderer.php     Consistent JSON errors
openapi.yaml
```

**Adding a new nested resource** (e.g. `artifacts`): create the table and join table, add a model extending `LinkedResourceModel` with its constants, add a small controller like `ResearcherSitesController`, and add it to the `$nested` array in `config/routes.php`.

## About the seed data

The researchers and their sites, publications and institutions are real. Dates for careers, excavation seasons and affiliations are approximate, and the coordinates are approximate too (especially the shipwrecks). Treat them as sample data and check them before using them in academic work.
