# Changelog

All notable changes to VariaMedia will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added — V1.0.0-alpha.1 Plugin Generation (`feat/core-plugin-v1`)
- **Core (`includes/Core/`):** PSR-4 `Autoloader`, `Plugin` service container, `Settings` manager, `HposCompatibility` declaration (`custom_order_tables`), `ReentrancyGuard` (mitigates WC 11.1 issue `#68399`), and idempotent `Migration`.
- **Media Engine (`includes/Media/`):** `VideoValidator` (strict HTTPS allowlists for YouTube/Vimeo/direct MP4, Media Library MP4/WebM MIME check, zero raw iframe HTML, zero SSRF), `VideoProvider` (`youtube-nocookie.com` default), `MediaRepository` (`_variamedia_videos`, `_variamedia_media_order`, `_variamedia_schema_version`), `MediaManager` (reconciles native WC `_product_image_gallery` without duplicating image ownership), and `PayloadBuilder`.
- **Admin (`includes/Admin/`):** `VariationFields` (per-variation nonce, dual `edit_post` capability checks, parent-child ownership check, Media Library video/poster/VTT track pickers, external URL input, drag-and-drop + keyboard move ordering), `SettingsPage`, and `Diagnostics`.
- **Frontend (`includes/Frontend/`):** `VariationPayloadFilter` (`woocommerce_available_variation`), conditional `Assets` loader, and `[variamedia_gallery]` `Shortcode` fallback.
- **REST API (`includes/Api/`):** `RestController` exposing `variamedia/v1/products/{product_id}/variations/{variation_id}/media` with strict `permission_callback` and relationship validation.
- **Integrations (`includes/Integrations/`):** Split PHP `AdapterInterface` + `AdapterRegistry` with `ClassicGalleryAdapter`, `ElementorProAdapter`, `ElementorWidgetAdapter` + `VariaMediaGalleryWidget`, `BlockGalleryAdapter`, `JetProductGalleryAdapter`, `BlocksyAdapter`, and `DiviAdapter` (experimental adapters clearly labeled pending live source verification).
- **Frontend/Admin Assets (`assets/`):** Vanilla JS `media-engine.js` (click-to-load poster facade, `prefers-reduced-motion`, ARIA live announcements, race-condition sequence tokens, DOM-safe rendering, dynamic quick-view MutationObserver), JS adapters, `admin-variations.js`, `frontend.css`, and `admin.css`.
- **Templates & Lifecycle:** `templates/gallery.php`, `templates/video-facade.php`, and opt-in `uninstall.php`.
- **Tests:** Runnable Node.js unit tests (`tests/js/media-engine.test.mjs`) and PHPUnit stubs (`tests/unit/VideoValidatorTest.php`, `tests/unit/MediaManagerTest.php`).

### Phase 1: Foundation (Local Repository Complete; Remote GitHub Pending Access)
- Initialized repository directory structure (`includes/`, `assets/`, `templates/`, `languages/`, `docs/`, `tests/`).
- Added minimal non-executing `variamedia.php` bootstrap stub.
- Added configuration files: `.gitignore`, `.editorconfig`, `composer.json`, `package.json`, `phpunit.xml.dist`, `phpcs.xml.dist`.
- Added provisional `LICENSE` placeholder pending distribution decision.
- Added initial documentation: `README.md`, `PROJECT_PLAN.md`, `TECHNICAL_AUDIT.md`, `CONTRIBUTING.md`, `CHANGELOG.md`, and draft docs under `docs/`.

### Phase 2: Technical Audit (Web Verification Complete; Live Source Inspection Pending)
- Verified WooCommerce 11.1 native variation image gallery architecture (`_product_image_gallery`, `gallery_image_ids`, `WC_Product_Variation::get_gallery_image_ids()`, `woocommerce_available_variation`, removal of `wc_feature_woocommerce_additional_variation_images_enabled`).
- Documented WooCommerce 11.1 recursion issue (`#68399`) and experimental Product Gallery Videos (Beta) coexistence risk.
- Documented third-party integration findings for Elementor Pro, Elementor Free, JetProductGallery, Happy Addons, Hello Elementor, GeneratePress, Blocksy, Divi 4, and Divi 5.
- Classified 18 audit findings across Critical, High, Medium, and Low severities.
- Logged architecture decisions requiring approval before Phase 3/5 implementation.
