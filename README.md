# VariaMedia – Variation Gallery and Video for WooCommerce

**Status:** V1.0.0-alpha.1 Generated (`develop` branch) — **JS verified; PHP/WordPress live runtime tests pending**

VariaMedia is a lightweight, secure, modular WordPress plugin that extends **WooCommerce 11.1+ native variation galleries** with video support (self-hosted MP4/WebM, YouTube, Vimeo, and validated direct MP4 URLs) and verified compatibility adapters across popular WordPress themes and page builders.

> **Core Principle:** VariaMedia does **not** create a duplicate image-management system. WooCommerce's native `_product_image_gallery` and `WC_Product_Variation::get_gallery_image_ids()` remain the single source of truth for variation images. VariaMedia stores only video metadata, unified media ordering manifests, and plugin-specific settings.

## Target Requirements (Pending Approval)

- **WordPress:** 7.0+ *(WooCommerce 11.1 floor; confirm if older WP support is needed)*
- **WooCommerce:** 11.1+ *(native variation galleries; confirm fallback policy for WooCommerce <11.1)*
- **PHP:** 7.4+ (PHP 8.3+ recommended; note WooCommerce plans PHP 8.1+ floor in WC 11.6)
- **Node.js (development):** 20+

## Project Structure

```text
variamedia/
├── variamedia.php          # Plugin bootstrap stub (no feature logic yet)
├── README.md
├── PROJECT_PLAN.md         # Product requirements & phased roadmap
├── TECHNICAL_AUDIT.md      # Independent Phase 2 technical audit
├── CHANGELOG.md
├── CONTRIBUTING.md
├── LICENSE                 # Pending distribution/licensing decision
├── .gitignore
├── .editorconfig
├── composer.json
├── package.json
├── phpunit.xml.dist
├── phpcs.xml.dist
├── includes/
│   ├── Admin/              # Product/variation admin UI & save handlers
│   ├── Media/              # Independent media engine & video providers
│   ├── Frontend/           # Asset loader, payload builder, accessibility
│   ├── Integrations/       # Theme & page-builder adapters (PHP side)
│   ├── Api/                # REST/AJAX handlers (if approved)
│   └── Core/               # Plugin bootstrap, settings, HPOS, migrations
├── assets/
│   ├── src/                # JS/CSS source (media engine & adapter modules)
│   ├── css/                # Built stylesheets
│   ├── js/                 # Built scripts
│   └── images/
├── templates/              # Overridable template parts
├── languages/              # i18n (.pot / translations)
├── docs/
│   ├── ARCHITECTURE.md     # Proposed PHP + JS split adapter design
│   ├── SECURITY.md         # Security model, URL/MIME policies, reporting
│   ├── COMPATIBILITY.md    # Live compatibility matrix (source-verified vs pending)
│   └── TESTING.md          # Test strategy & acceptance matrix
└── tests/
    ├── unit/
    ├── integration/
    └── e2e/
```

## Installation (Development)

Full plugin functionality is gated behind approval of [TECHNICAL_AUDIT.md](TECHNICAL_AUDIT.md) and [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md). No installable release exists yet.

## Documentation Index

- [TECHNICAL_AUDIT.md](TECHNICAL_AUDIT.md) — Verified WooCommerce 11.1 APIs, third-party integration audit, risks, and approval decisions.
- [PROJECT_PLAN.md](PROJECT_PLAN.md) — Complete requirements and Phases 1–10 roadmap.
- [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) — Proposed core media engine and PHP/JS adapter architecture.
- [docs/SECURITY.md](docs/SECURITY.md) — Security architecture, threat mitigations, and verification gates.
- [docs/COMPATIBILITY.md](docs/COMPATIBILITY.md) — Integration compatibility matrix with verification status.
- [docs/TESTING.md](docs/TESTING.md) — Planned automated & manual QA strategy.
- [CONTRIBUTING.md](CONTRIBUTING.md) — Git workflow, branching, coding standards, and commit conventions.
- [CHANGELOG.md](CHANGELOG.md) — Release and milestone history.

## License

Pending distribution decision — see [LICENSE](LICENSE).
