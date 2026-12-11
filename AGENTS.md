# Listing Cards: notes for coding agents

Read `../../AGENTS.md` (the workshop's rules) first. Design: `docs/superpowers/specs/2026-12-11-listing-cards-design.md`. Plan: `docs/superpowers/plans/2026-12-11-listing-cards.md`.

## Run the tests

```powershell
composer install
vendor\bin\pest                      # unit tests, no database, no network
```

Kit tests (`tests/Kit`) run inside balafama's code against their own database, `listing_cards_test`, never balafama's. Use the test settings file the plan's Task 5 describes; Teme's `TestDatabaseGuard` also refuses any database whose name doesn't end in `_test`, and a cached configuration. Never run `php artisan test` in balafama without that settings file, and never turn the config cache on.

Write the failing test first, watch it fail for the right reason, then write the code. Tests never reach the network: unit tests use `tests/Support/FakeHttp.php`, kit tests use the kit's `outbound()`.

## Rules this package keeps

- Code only against `teme/contracts`. The one class that touches Laravel's query builder is `src/Store/Db.php`, on this plugin's own tables only.
- `render()` never calls the network or queues work: it draws from stored rows.
- The article stores only the pasted link, never store data.
- A Teme bug or gap goes to temecms/teme and `FINDINGS.md`, never around it.
