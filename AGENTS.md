<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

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
- Follow existing application Enum naming conventions.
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

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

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

=== laravel/v13 rules ===

# Laravel 13

- Use `search-docs` for version-specific Laravel documentation and code examples before changes that depend on Laravel APIs or behavior.
- This project uses the streamlined Laravel 11+ structure: register middleware, exceptions, and routing in `bootstrap/app.php` and service providers in `bootstrap/providers.php`. There is no `app/Http/Kernel.php` or `app/Console/Kernel.php`, and commands in `app/Console/Commands/` auto-register.

## Database

- When modifying a column, the migration must include all of the attributes that were previously defined on the column. Otherwise, they will be dropped and lost.

- Laravel allows limiting eagerly loaded records natively, without external packages: `$query->latest()->limit(10);`.

### Models

- Casts can and likely should be set in a `casts()` method on a model rather than the `$casts` property. Follow existing conventions from other models.

=== livewire/core rules ===

# Livewire

- Livewire allows you to build dynamic, reactive interfaces in PHP without writing JavaScript.
- You can use Alpine.js for client-side interactions instead of JavaScript frameworks.
- Keep state server-side so the UI reflects it. Validate and authorize in actions as you would in HTTP requests.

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

=== pestphp/pest-plugin-agent/core rules ===

## Pest Agent Plugin

`vendor/bin/pest --agent="<code>"` runs a one-off Pest assertion without creating a test file — the fastest way to verify that a change actually works (a route response, a model relationship, a rendered page, a form submission, mail firing, a screenshot, JavaScript errors, and so on).

### ALWAYS load the skill first

Whenever the user asks you to check, verify, confirm, or "make sure" something **works** — and it can be exercised on a route, page, form, model, job, mail, notification, or screenshot — you **MUST** load the **`pest-plugin-agent` skill before doing anything else**. Do not reach for a shell command, a throwaway test file, or manual reasoning first. This includes prompts like "verify the login form works", "did my change break X", "screenshot the homepage", "check this route returns 200", "make sure the mail fires", "is the form working", or any behavioral check after a Blade, Livewire, CSS, or JS change. Load the skill, then follow it exactly.

### NEVER fight shell escaping — use SINGLE outer quotes

Inline the snippet, but wrap it in **single** quotes, not double. Single quotes tell the shell to interpret nothing, so `$variables`, `\App\Models\User`, backticks, and `!` all pass through to PHP literally — **there is nothing to escape.** Use double quotes for PHP string literals inside:

```bash
vendor/bin/pest --agent='$user = \App\Models\User::factory()->create(); visit("/login")->type("email", $user->email)->press("Log in")->assertPathIs("/dashboard");'
```

Double outer quotes are the trap the shell springs on you — `--agent="…$user…"` makes the shell interpolate `$user` to nothing. Never do that, and never hand-escape `\$`.

The one thing single quotes can't contain is a literal single quote (an apostrophe in the PHP). Only then, fall back to a file: **Write** the snippet to a `.php` file (plain body statements — no `<?php`, no `use`, fully qualified class names) and run `vendor/bin/pest --agent="$(cat /path/to/snippet.php)"`. `"$(cat …)"` passes the contents verbatim without re-parsing. The plugin resolves the test suite's `uses`/namespace itself, so the file's location does not matter (a scratch/temp path is fine — it need not live under `tests/`).

### Browser checks require the browser plugin — ask before installing

Whenever the request can only be answered in a real browser — "does login work", "is the page responsive", "screenshot the homepage", "check the mobile layout", "does the button click through", "are there JS/console errors", or any visual/interaction check — the `visit()` browser API is needed. It comes from a **separate** package, `pestphp/pest-plugin-browser`, which is powered by Playwright.

If `visit()` is undefined (or the package is not installed), **do not install it silently — ask the user for permission first**, since it pulls in Node/Playwright dependencies and downloads browser binaries. Explain that the browser check needs it and confirm before running these commands:

```bash
composer require pestphp/pest-plugin-browser --dev   # the browser plugin (needs Node.js)
npm install playwright@latest                         # Playwright driver
npx playwright install                                # download the browser binaries
```

Once the user approves and it's installed, add `tests/Browser/Screenshots` to `.gitignore` so captured screenshots aren't committed. Browser assertions then run through the same `vendor/bin/pest --agent='…'` flow:

```bash
vendor/bin/pest --agent='visit("/login")->type("email", "test@example.com")->type("password", "password")->press("Log in")->assertPathIs("/dashboard");'
vendor/bin/pest --agent='visit("/")->on()->mobile()->screenshot(fullPage: false, filename: "home-mobile");'
```

For full usage — backend examples, browser testing, screenshots, responsive checks, combining frontend and backend assertions, RefreshDatabase guidance, and pitfalls — load the **`pest-plugin-agent` skill**.

=== spatie/boost-spatie-guidelines/core rules ===

# Project Coding Guidelines

- This codebase follows Spatie's Laravel & PHP guidelines.
- Always activate the `spatie-laravel-php-standards` skill whenever writing, editing, reviewing, or formatting Laravel or PHP code.

</laravel-boost-guidelines>

## Project Learnings

### Scramble: declare `#[SchemaVariant]` on JsonResources with conditional fields

`Dedoc\Scramble\Attributes\SchemaVariant` is a repeatable class attribute for `JsonResource` classes. Without it, Scramble treats the resource as "anonymous" and caches ONE OpenAPI schema component per resource class name, shared across every call site — so a `whenLoaded('relation')` field loaded at any one call site leaks into the documented schema for every other call site, even ones that never load it.

Fix: declare named variants keyed by which relations are statically known to be loaded (via `->load()`/`->with()`, not `->loadCount()`) at each call site:

```php
#[SchemaVariant(name: 'ActResource', whenLoaded: [], default: true)]
#[SchemaVariant(name: 'ActResourceWithAuth', whenLoaded: ['user'])]
class Act extends JsonResource
```

Scramble then matches each call site to the best-fitting variant and produces a distinct, correctly-scoped schema per variant.

**Naming collision risk**: OpenAPI schema names are deduplicated by `class_basename()` (`Components::uniqueSchemaName()`). A `SchemaVariant` name must not collide with another schema's short name in the same app (e.g. a Model referenced via `@response ModelName` PHPDoc) or one will silently overwrite the other in the generated spec.

See `app/Http/Resources/Act.php` for a live example.

### Completed plans are recorded in `plans_completed/`

When an implementation plan is completed, write it up as a markdown file in `plans_completed/` at the repo root, named with a timestamp and a short kebab-case summary: `plans_completed/YYYY-MM-DD-HHMM-short-summary.md`. Include the context (why), what changed, files touched, how it was verified, and any follow-ups.

Skip the file when the plan is completely contained in one Linear ticket. Instead, add a closing comment to that ticket covering what changed, files touched, verification and follow-ups. A `plans_completed/` record is only needed when a plan spans several tickets or has no ticket.

### Run PHPStan before pushing

CI's lint job runs `./vendor/bin/phpstan analyse` (Larastan plus `pest-plugin-phpstan`, level 3, `app/` and `tests/`) and fails the pipeline on any error, even when every test passes. The local pre-commit hook only runs Pint and Prettier, so run `./vendor/bin/phpstan analyse` before every push and fix errors at their source rather than ignoring or baselining them. Common traps: Eloquent relations without generic return types (`/** @return HasMany<Act, $this> */`) stop Larastan from resolving the related model's scopes, e.g. `$user->acts()->withEngagementCounts()`; and models without `/** @use HasFactory<ActFactory> */` (with `@extends Factory<Act>` on the factory) make `Act::factory()->create()` return a bare `Model` in tests.

### Run tests through Herd's Xdebug so the Tia Engine works

`tests/Pest.php` enables Pest's Tia Engine with `pest()->tia()->locally()`: unchanged tests are replayed from cache and only tests affected by your edits re-run (a no-change run replays all tests in well under a second). Tracking which tests a PHP change affects needs a coverage driver, which Herd only loads on demand — so run tests with `composer test` or `herd coverage vendor/bin/pest --compact` (add a path or `--filter` as usual). Call `vendor/bin/pest` directly: `php artisan test` runs Pest in a child process that does not inherit Herd's Xdebug, so TIA can only replay there and falls back to the full suite whenever it needs to record. Use `--no-tia` to force a full run, and `--tia --fresh` to re-record the graph after large refactors. CI runs `./vendor/bin/pest --ci`, which always executes the full suite — never add TIA to CI.

### Browser checks with `pest --agent`

`pestphp/pest-plugin-browser` and Playwright are installed, so `--agent` probes may call `visit()`. Each machine needs the browser binary once: `npm install && npx playwright install chromium` (Pest uses Chromium by default). Prefer `@data-test` selectors for buttons (e.g. `click("@login-button")`): text selectors match the first element on the page, and `press("Log in")` hits the header's "Log in" link rather than the login form's submit button. Screenshots land in `tests/Browser/Screenshots` (git-ignored). CI does not install a browser, so any permanent browser test added under `tests/Browser` will also need a Playwright install step in `.github/workflows/tests.yml`.

### Public pages are stateless for cookieless guests (edge-cached by Cloudflare)

The public route group in `routes/web.php` (`/`, `/acts`, act pages, `/terms`, `/policy`, `/about`) drops the web group's `StartSession`, `ShareErrorsFromSession` and `PreventRequestForgery` and uses `SkipSessionForCookielessGuests` + `SetPageCacheHeaders` instead. A GET from a visitor with no session or `remember_*` cookie gets no session, no cookies and no CSRF token, and is sent as `public, max-age=0, s-maxage=300` so Cloudflare can cache one copy for every guest; everyone else gets the normal session and a `private` response. Consequences when editing these pages: anything rendered **for guests** must not need a session — no forms, no Livewire components, no `session()`/flash data, no `Cookie::queue()` (a cookie on the response makes it private and uncacheable). Member-only UI inside `@auth` is fine. Test guest behaviour with a plain `$this->get()` and member/session behaviour with `actingAs()` or `withCookie(config('session.cookie'), …)`.

The Cloudflare Cache Rule for these pages ("Cache guest pages", zone `actkind.online`) **must set an explicit Edge TTL** ("Ignore cache-control header and use this TTL", 5 minutes) plus a Status code TTL of "no cache" for 400–599. Laravel Cloud sits behind its own Cloudflare layer, which adds a `__cf_bm` bot cookie to every response. Our zone sees it as an origin `Set-Cookie`, and an "Eligible for cache" rule that only respects origin cache-control then reports `cf-cache-status: BYPASS` and never caches. With an explicit Edge TTL, Cloudflare strips that `Set-Cookie` and caches. The rule's expression excludes requests with the `actkind-session` or `remember_web_` cookie, so members are never served a cached page. Use a request-phase **Cache Rule**, not a Cache Response Rule. Check with `curl -sI https://actkind.online/acts` twice: expect `MISS` then `HIT`.

### Production deploys only on a published GitHub release

`.github/workflows/main_pipeline.yml` runs lint and tests on every push to `main`, but only deploys to production (the Laravel Cloud `main` environment) when a **GitHub release is published** targeting `main`. Pre-releases don't deploy. Merging the stack to `main` therefore does not ship it: publish a release (for example, `gh release create vYYYY.MM.DD --target main --generate-notes`) once staging testing is done. Cloud's own push-to-deploy is turned off for the `main` environment, so the release workflow's deploy hook is the only path to production. Staging (`develop`) still deploys from PRs that target `main` (`develop_pipeline.yml`).
