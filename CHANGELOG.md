# Changelog

All notable changes to VariaMedia will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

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
