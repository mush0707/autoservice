# autoservice — Ավտոսերվիս

The car service's system: **one repository** (D-PX-973) holding the Laravel application, its front (Inertia + Vue 3 +
TypeScript on Tabler's CSS, inside `resources/js/`) and the program's hub (`program/`). Local only: branch `main`, no
remote, nothing pushed.

## The stack

| Part | What |
|---|---|
| Server | Laravel 13 on the PHP 8.3 platform (`composer.json` `config.platform.php` 8.3.0; the machine runs 8.5) |
| Database | PostgreSQL 17 — locally the container `tb-pg-test` of trennity-blocks (`bin/test-db`): `autoservice_dev`, `autoservice_test` |
| Pages | Inertia 3 (`inertiajs/inertia-laravel`, `@inertiajs/vue3`): a controller answers `Inertia::render('<Page>')`; no JSON API, no separate front |
| Front | Vue 3, TypeScript, Vite 7 (`laravel-vite-plugin`), Pinia (theme, toasts), vue-i18n (HY default, EN) |
| Look | `@tabler/core` (CSS only, no Bootstrap JS), `@tabler/icons-vue`; our rules on top (`resources/css/app.css`) |
| Tests | PHPUnit feature tests on PostgreSQL; Vitest + @vue/test-utils + happy-dom |

## Run it

Needs PHP ≥ 8.3 with `pdo_pgsql`, Composer, Node 20+ and Docker.

```sh
bin/test-db start                  # the container tb-pg-test (127.0.0.1:55432) + the databases autoservice_dev, autoservice_test
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed         # the access tables and the account sos.harutyunyan@hotmail.com / password
npm install && npm run build       # or `npm run dev` beside the server for hot reload
php artisan serve                  # http://127.0.0.1:8000 → the login → the shell → /ui (the kit)
```

The container keeps its data in memory: after it stops, run `bin/test-db start && php artisan migrate --seed` again.

## Test it

```sh
bin/test-db start && php artisan test    # PHP feature + unit tests on autoservice_test
npm test                                 # Vitest: the kit's logic and components, the shell, the login, /ui
npm run build                            # vue-tsc + vite build, must stay clean
```

## Where things are

```
app/Http/Controllers/        Auth/LoginController (the session login), PageController (the pages)
app/Http/Middleware/         HandleInertiaRequests (shared props), RequirePermission (`permission:<key>`), EnsureActive, SetLocale
app/Access/AccessSync.php    config/permissions.php → the permissions table, all given to the role admin
config/permissions.php       every permission key a route names
routes/web.php               every page; the login is the only route without a permission
resources/views/app.blade.php  the one HTML page Inertia mounts into
resources/js/app.ts          createInertiaApp: the pages, the default layout, Pinia, i18n
resources/js/Pages/          the Inertia pages (Auth/Login, Home, Section, UiKit)
resources/js/Layouts/        the shell: AppLayout (Tabler's vertical sidebar), PageHeader, AccountMenu, nav.ts
resources/js/ui/             the UI kit (thin components over Tabler's markup, listed in ui/index.ts; their logic in ui/logic/);
                             it carries the behaviours law: v-press, the overlay stack, TFilterBar + useListQuery, the guard
resources/js/i18n/           HY and EN
resources/css/app.css        our rules over Tabler (PX-20, -22, -23, -24, G-UX-01, -09, -16, -19)
resources/css/motion.css     the motion tokens and every transition class (program/design/behaviours.md § 0)
program/                     the program's hub: tasks, backlog, review, versions, design/behaviours.md (program/README.md)
```

## Access

Login by e-mail + password only (D-PX-967) on Laravel's session (the `web` guard). Tables `users`, `roles`,
`permissions`, `role_permission`, `user_role` (`trennity/analysis/autoservice-warehouse/db.md` § 1, without
`personal_access_tokens`: no tokens, D-PX-973). One role, `admin`, holds every permission of `config/permissions.php`.
The seeded account **sos.harutyunyan@hotmail.com / `password`** — change it before a real server.

Carried over from `/home/mush/projects/trennity-blocks` (TR-694's access at `c666dd4`, TR-699's kit and shell at
`1fce88c`) by TR-700; trennity-blocks itself is untouched.
