# Projet : [SoloInvoice]

## Description
SoloInvoice est une application web de facturation pensée pour les travailleurs autonomes. Elle permet de gérer ses clients et ses projets, de suivre son temps, puis de générer des factures en PDF et de les envoyer par courriel. Les clients peuvent payer en ligne avec Stripe, les factures en retard sont relancées automatiquement, et un tableau de bord présente les revenus sous forme de graphiques.

## Fonctionnalites clés
- Gestion de clients, de projets et de suivi du temps
- Génération de factures en PDF (package barryvdh/laravel-dompdf) et envoi par courriel
- Paiement en ligne avec Stripe en mode test (Laravel Cashier)
- Relances automatiques des factures en retard (Laravel Queues + Scheduler)

## Apprentissage : nouvelles notions
Je connais seulement les notions du projet Idea. Tout ce qui est nouveau ici (Stripe et Cashier, webhooks, files d'attente et jobs, planificateur, génération de PDF, envoi de mails) se fait **ensemble, pas à pas** :
- Avant d'utiliser une notion nouvelle, l'expliquer simplement (à quoi elle sert, comment elle s'intègre à Laravel), avec un exemple concret.
- Avancer par petites étapes et me montrer chaque étape, plutôt que de tout générer d'un coup.
- Quand on arrive sur une partie déjà préparée à l'installation (ex. `config/cashier.php`, clés `STRIPE_*` et `CASHIER_*` du `.env`, `QUEUE_CONNECTION=database`, table `jobs`), me montrer ce qui a été fait et pourquoi.

## Base de données
MySQL 8.4 dans Docker : conteneur `soloinvoice-mysql`, port **3307** (le 3306 est pris par `mysql_db`), base et utilisateur `soloinvoice`, données dans le volume `soloinvoice-mysql-data`. Docker Desktop doit être lancé.

## Stack
- Socle habituel (voir `~/.claude/CLAUDE.md`).
- `barryvdh/laravel-dompdf` : PDF des factures.
- `laravel/cashier` (Stripe, mode test) : config publiée (`config/cashier.php`), devise `cad` / `fr_CA`. Clés `STRIPE_*` dans `.env`. Le modèle `Billable` et les migrations Cashier ne sont pas encore en place : décider d'abord qui paie (le client d'une facture ?).
- Files d'attente : `QUEUE_CONNECTION=database`. Relances : planificateur (`routes/console.php`).
- Tests : `phpunit.xml` utilise SQLite en mémoire, l'application utilise MySQL.

## Commandes
- Tests navigateur : `php artisan test --compact tests/Browser`
- Un seul fichier de test : `php artisan test --compact tests/Browser/MonTest.php`
- Analyse statique : `composer analyse` (Larastan niveau 10, dossier `app/`)
- Refactoring : `vendor/bin/rector process`
- Formatage : `vendor/bin/pint --format agent`

## Architecture et conventions
- **Contrôleurs minces** : ils reçoivent la requête, vérifient les droits, appellent une Action, renvoient une réponse. Rien d'autre.
- **Logique métier dans `app/Actions/`** : une classe par action (`CreateX`, `UpdateX`) avec une méthode `handle()`. Une Action ne connaît pas HTTP (pas de requête, pas de redirection).
- **Validation dans un FormRequest** (sauf pour un cas très court).
- **Autorisation** : une Policy par modèle + `Gate::authorize(...)` en première ligne de chaque méthode du contrôleur qui touche à un élément existant.
- **Utilisateur connecté** : `#[CurrentUser] User $user` en paramètre, plutôt que `Auth::user()` (qui peut être `null` pour Larastan).
- **Routes** : une variable dans l'URL (`/ideas/{idea}`) seulement pour désigner un élément existant parmi plusieurs. Jamais d'id d'utilisateur dans l'URL pour « mon compte » : on prend l'utilisateur connecté.
- **Créer via la relation** (`$user->ideas()->create(...)`) pour que la clé étrangère soit remplie automatiquement.
- **Transaction** (`DB::transaction`) dès qu'on écrit dans plusieurs tables à la fois. Supprimer un ancien fichier seulement après la transaction réussie.
- Chaque fichier PHP commence par `declare(strict_types=1);`, chaque méthode a des types de paramètres et de retour.
- Pas de `@phpstan-ignore` ni de baseline : on corrige la vraie cause. Pour lire un tableau `mixed` de façon typée : `Arr::string()`, `Arr::array()`, `data_get()`.
- Un fichier de classe et sa classe portent **le même nom** (sinon l'autoloader ne la trouve pas).

## Front-end : découpage en composants Blade (comme dans Idea)
Modèle de référence : `C:\Users\steph\Herd\idea\resources\views\components\`. Composants **anonymes** (un fichier Blade avec `@props`, pas de classe PHP), rangés dans `resources/views/components/` par dossier :
- **`layout/`** : `layout.blade.php` (squelette HTML, `@vite`, `<x-layout.nav />`, `<main>{{ $slot }}</main>`, message flash `@session('success')` avec Alpine) et `nav.blade.php`. Chaque page commence par `<x-layout>`.
- **`form/`** : un composant par rôle.
  - `form.blade.php` : le cadre d'un formulaire de page (props `title`, `description`, puis `{{ $slot }}`). Utilisé `<x-form title="…" description="…">` autour du `<form>`.
  - `field.blade.php` : **un champ** = label + input (ou `textarea` si `type="textarea"`) + erreur. Props `label`, `name`, `type`, `value` ; valeur `old($name, $value)` ; `{{ $attributes }}` transmet `required`, `placeholder`, `autofocus`…
  - `error.blade.php` : le message `@error($name)` d'un champ. Utilisé seul pour les champs spéciaux (boutons de choix, fichier, listes Alpine).
- **Composants d'interface réutilisables** à la racine : `card.blade.php` (prop `is` pour choisir la balise, `$attributes->class(...)`), `modal.blade.php` (Alpine, ouverte par l'événement `open-modal`, fermée par `close-modal`, Échap ou clic extérieur ; s'ouvre seule s'il y a des erreurs), `status-label.blade.php` (badge coloré selon un statut, avec `match`).
- **Icônes** : Blade Heroicons (`<x-heroicon-o-nom />`, liste sur heroicons.com) ; un composant `icons/` seulement pour une icône qui n'existe pas dans Heroicons.
- **Mode sombre** : classe `dark` sur `<html>` (script anti-flash dans le layout + `<x-theme-toggle />`), couleurs redéfinies sous `.dark` dans `app.css` ; utiliser les couleurs nommées du thème pour que tout bascule seul, `dark:` seulement pour un cas particulier.
- **Un dossier par modèle** pour ses composants propres, ex. `invoice/modal-form.blade.php` : **un seul formulaire pour créer et modifier** (prop `invoice` par défaut `new Invoice()`, puis `$invoice->exists` pour choisir titre, route, `@method('PATCH')` et texte du bouton).
- **Pages** dans un dossier par ressource (`client/index.blade.php`, `client/show.blade.php`, `auth/login.blade.php`…) : elles assemblent les composants, sans HTML de formulaire répété à la main.
- **Classes CSS** dans `resources/css/components/` (`btn.css`, `form.css`), importées dans `app.css` avec `layer(components)` : `btn`, `btn-outlined`, `input`, `textarea`, `label`, `error`… Couleurs du thème dans `@theme` (`--color-background`, `--color-primary`…).
- Dès qu'un morceau d'interface se répète, en faire un composant. Ce découpage pourra évoluer plus tard ; pour l'instant, on suit Idea.

## Sécurité
- `{{ }}` partout dans Blade. `{!! !!}` seulement pour du HTML qu'on a nettoyé soi-même.
- Markdown affiché avec `{!! !!}` : toujours `->markdown(['html_input' => 'escape', 'allow_unsafe_links' => false])`, sinon faille XSS (`<img onerror>`, liens `javascript:`).
- Un changement d'email prévient **l'ancienne** adresse (notification).
- Tout ce qui est vérifié dans le navigateur (HTML5 `required`, `type="email"`…) doit aussi être validé côté serveur.

## Tests
La règle des cas d'échec est dans `~/.claude/CLAUDE.md`. Dans ce projet :
- Chaque fonctionnalité visible par l'utilisateur a un test dans `tests/Browser/`.
- « Rien n'a été enregistré » se vérifie en base, ex. : `expect($user->items()->count())->toBe(0)`. [Adapter au modèle principal du projet.]
- Ce que le navigateur bloque lui-même (ex. : `type="email"`) se teste par une requête directe (`$this->patch(...)`) pour prouver que le serveur refuse aussi.
- Mails et notifications : `Notification::fake()` / `Mail::fake()`, puis vérifier le destinataire et le contenu.
- Pour du HTML exact, `$this->get(...)->assertSee('<strong>x</strong>', false)`.

## Pièges connus
- **Playwright fixé à 1.65.1** (`--save-exact`) : la 1.66.0 casse tous les tests navigateur sous Windows (« Playwright is not installed » / « process … has stopped unexpectedly » : le serveur Playwright s'arrête dès son démarrage). Ne pas mettre à jour sans relancer `php artisan test --compact tests/Browser`.
- Images envoyées par les utilisateurs : `php artisan storage:link`, sinon elles ne s'affichent pas (le serveur ne sert que le dossier `public/`).
- `php artisan test` sans chemin ne lance PAS les tests navigateur si `phpunit.xml` ne déclare que `tests/Unit` et `tests/Feature`.
- Un test hors des dossiers listés dans `tests/Pest.php` n'a pas l'application Laravel (« A facade root has not been set »).
- Tests navigateur : le tout premier test d'une série peut dépasser le délai de 5 s (démarrage du navigateur). Relancer avant de chercher un bug.
- Tests navigateur : un `<input type="file">` vide arrive comme un `UploadedFile` vide (nom vide, 0 octet). Le retirer dans `prepareForValidation()` pour que `nullable` s'applique.
- Formulaires HTML : seulement `GET` et `POST`. Pour modifier ou supprimer : `@method('PATCH')` / `@method('DELETE')`, et `enctype="multipart/form-data"` s'il y a un fichier.
- Alpine : `:name` / `:value` (avec deux-points) pour une valeur calculée ; `x-model` seulement sur une variable. Donner `[]` par défaut aux listes (`@js($model->links ?? [])`), sinon `push()` plante sur `null`.
- `pluck()` extrait **une** colonne ; pour garder plusieurs colonnes de chaque élément : `->map->only([...])`.
- En Markdown, un seul retour à la ligne ne crée pas de paragraphe : il faut une ligne vide.
- Deux classes `Password` : la règle de validation est `Illuminate\Validation\Rules\Password`, pas la façade.
- `Rule::unique('users', ...)` : le premier argument est le nom de la **table** (au pluriel).
- Taille des fichiers envoyés : la limite de PHP (`upload_max_filesize`, `post_max_size` dans Herd) passe avant la règle `max:` de Laravel.
- Une modif front qui n'apparaît pas : `npm run dev` doit tourner (ou `npm run build`).
- VS Code (Intelephense) affiche « Undefined method actingAs » dans les tests Pest : fausse alerte, `$this` est le TestCase de Laravel.


<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== herd rules ===

# Laravel Herd

- The application is served by Laravel Herd at `https?://[kebab-case-project-dir].test`. Use the `get-absolute-url` tool to generate valid URLs. Never run commands to serve the site. It is always available.
- Use the `herd` CLI to manage services, PHP versions, and sites (e.g. `herd sites`, `herd services:start <service>`, `herd php:list`). Run `herd list` to discover all available commands.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
