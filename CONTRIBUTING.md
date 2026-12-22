# Contributing to VariaMedia

## Branching & Git Workflow

- `main` — Stable, release-ready code only. No direct commits for feature work.
- `develop` — Integration branch for ongoing development.
- Feature branches — Branch from `develop` using `feat/<short-name>`, `fix/<short-name>`, `docs/<short-name>`, or `chore/<short-name>`.
- Use pull requests for significant changes with review before merging into `develop` or `main`.
- Keep commits small, focused, and descriptive (Conventional Commits recommended, e.g. `docs: complete phase 2 technical audit`).

## Security Hygiene

- Never commit credentials, API keys, private tokens, `.env` files, or production customer data.
- Run security and coding standard checks before opening a pull request.
- Every write operation must enforce nonce verification, capability checks, relationship validation, sanitization, and context-appropriate escaping.

## Coding Standards

- **PHP:** WordPress Coding Standards (`phpcs.xml.dist`), strict types on new files (`declare( strict_types=1 );`), minimum PHP 7.4 compatibility checked with `PHPCompatibilityWP`.
- **Naming / Prefixes:** PSR-4 namespace `VariaMedia\`, global function/hook/option/meta prefix `variamedia_` (4+ characters per WordPress.org guidelines).
- **JavaScript / CSS:** Tab indentation per `.editorconfig`, no `eval()`, no unsafe HTML injection, zero unnecessary third-party runtime dependencies.
- **Documentation:** Update `TECHNICAL_AUDIT.md`, `docs/COMPATIBILITY.md`, and `CHANGELOG.md` whenever behavior or verified versions change.

## Testing Expectations

- Never mark a test or integration as passed unless it was actually executed against real code.
- Record exact tested versions of WordPress, WooCommerce, PHP, themes, and page builders in `docs/COMPATIBILITY.md`.
- Maintain strict separation between verified facts and pending local source checks.
