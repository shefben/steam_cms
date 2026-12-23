# Repository Guidelines

## Project Structure & Module Organization
- `api/` — HTTP endpoints (e.g., `test_porkbun.php`, `dns_add.php`).
- `includes/` — shared PHP libraries (e.g., `porkbun_client.php`).
- `admin/`, `ajax/` — UI/admin and XHR handlers (reserved/empty in this snapshot).
- `tests/` — lightweight integration scripts and request fixtures.
- `config.php` — local app config. Do not commit secrets here.
- Note: A related app exists at `../claude/` that integrates multiple DNS providers via `getDNSProvider()`.

## Build, Test, and Development Commands
- Run local server: `php -S localhost:8080 -t .`
- Lint PHP: `php -l includes/porkbun_client.php api/test_porkbun.php api/dns_add.php`
- Test Porkbun connectivity: `curl http://localhost:8080/api/test_porkbun.php`
- Add/Update DNS record:
  `curl -X POST http://localhost:8080/api/dns_add.php -d 'domain=example.com&type=A&content=1.2.3.4&subdomain=www'`

## Coding Style & Naming Conventions
- PHP 8+, 4‑space indentation, no tabs.
- Keep functions small, with clear error messages. Throw on HTTP/JSON errors.
- Files in `api/` use lowercase with underscores (e.g., `dns_add.php`).
- Prefer dependency-free code; if adding packages, document them.

## Testing Guidelines
- No formal test runner is included. Add reproducible curl scripts and sample payloads under `tests/`.
- Name fixtures clearly (e.g., `tests/dns_add_www.sh`, `tests/ping.json`).
- Validate: HTTP 200, JSON parses, and `status === "SUCCESS"` for Porkbun responses.

## Commit & Pull Request Guidelines
- Write concise commits: imperative mood, scope, and rationale.
  Example: `feat(api): add idempotent Porkbun DNS upsert endpoint`
- PRs should include:
  - Summary of changes and rationale
  - Affected paths (e.g., `api/`, `includes/`)
  - Test evidence (curl output or screenshots)

## Security & Configuration
- Secrets: Use environment variables (e.g., `PORKBUN_API_KEY`, `PORKBUN_SECRET_KEY`).
- `porkbun_api_keys.txt` is for local dev only. Do not commit real keys.
- Minimum TTL for Porkbun is 600; enforce in provider logic.
- Choose DNS provider in `../claude/config.php` via `dns_provider` (`he` or `porkbun`).

