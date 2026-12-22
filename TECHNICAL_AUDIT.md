# Technical Audit — VariaMedia (Phase 2)

**Audit Date:** 2026-12-22
**Audit Scope:** WooCommerce 11.1 native variation galleries & experimental product videos, third-party themes/page builders, architecture, security, performance, accessibility, and WordPress.org compliance.
**Verification Method:** Official WooCommerce developer documentation, WooCommerce GitHub issue references, vendor documentation, and technical web verification.

> **Important Honesty Note:** Local WordPress, WooCommerce 11.1, Elementor Pro, JetProductGallery, Happy Addons, Hello Elementor, GeneratePress, Blocksy, and Divi 4/5 installations are **not present in this workspace**. Findings sourced from official documentation/web research are marked **Verified (Docs/Web)**. Exact PHP/JS internals that must be checked against installed plugin/theme source files before coding adapters are explicitly marked **Pending Local Source Inspection**.

---

## 1. Verified Technical Assumptions

### 1.1 WooCommerce 11.1 System Requirements — Verified (Docs/Web)
- **Release Date:** September 1, 2026.
- **WordPress Minimum:** WordPress **7.0+**.
- **PHP Minimum:** PHP **7.4+** (PHP 8.3+ recommended). Note: WooCommerce plans to drop PHP 7.4 and 8.0 after WC 11.5 (moving to PHP 8.1+ in WC 11.6).
- **Database Update:** Required when upgrading to WooCommerce 11.1.
- **Sources:** WooCommerce 11.1 release notes and developer docs (`developer.woocommerce.com`, `woocommerce.com`).

### 1.2 Native Variation Image Galleries (WooCommerce 11.1) — Verified (Docs/Web)
- Variation image galleries are now a **permanent, enabled-by-default core feature** in WooCommerce 11.1 (previously the standalone *WooCommerce Additional Variation Images* extension / experimental flag).
- **Storage Meta Key:** `_product_image_gallery` stored directly on the `product_variation` post record (matching parent products).
- **Legacy Meta & Migration:** The standalone *Additional Variation Images* plugin is automatically deactivated on upgrade to 11.1. An Action Scheduler job (`woocommerce-db-updates` group) idempotently copies `_wc_additional_variation_images` to `_product_image_gallery` in batches of up to 250 variations (without overwriting non-empty `_product_image_gallery`). The legacy meta is preserved but **no longer synced** afterward.
- **Removed Feature Flag:** `wc_feature_woocommerce_additional_variation_images_enabled` was **completely removed** in 11.1 (no longer exists under *WooCommerce → Settings → Advanced → Features*).
- **PHP CRUD API:**
  - `WC_Product_Variation::get_gallery_image_ids()`
  - `WC_Product_Variation::set_gallery_image_ids()`
- **REST API (`wc/v3`):**
  - Endpoint: `/wp-json/wc/v3/products/<product_id>/variations` (and single variation endpoints).
  - Readable/writable property: `gallery_image_ids` (array of integer attachment IDs only; the main featured image remains separate under `image`).
- **Rendering Helper:** `wc_get_product_gallery_html()` renders product gallery markup delegating to `single-product/product-image.php`. Standard hooks include `woocommerce_single_product_image_thumbnail_html` and `woocommerce_product_thumbnails`.
- **Frontend Variation Payload (`woocommerce_available_variation`):**
  - Exposes `gallery_image_ids`, `gallery_images_html`, `image`, and `image_id` alongside standard variation fields.

### 1.3 Frontend Variation Events & AJAX Threshold — Verified (Docs/Web)
- Core script `add-to-cart-variation.js` dispatches jQuery events on `form.variations_form`, including `found_variation`, `show_variation`, `reset_data`, `reset_image`, `hide_variation`, and `woocommerce_variation_has_changed`. *(Exact firing order across all edge cases must be re-verified in local `add-to-cart-variation.js`.)*
- Core script `single-product.js` manages FlexSlider (`wc-product-gallery-slider`), zoom (`wc-product-gallery-zoom`), and PhotoSwipe lightbox (`wc-product-gallery-lightbox`) when theme support flags are active.
- **AJAX Variation Threshold:** Default `woocommerce_ajax_variation_threshold` is **30**. Above 30 variations, WooCommerce stops embedding full `data-product_variations` JSON inline and fetches variation data dynamically via AJAX.

### 1.4 WooCommerce 11.1 Experimental Product Gallery Videos — Verified (Docs/Web, Partially Confirmed)
- WooCommerce 11.1 introduced **experimental/beta** internal storage and initial support for product gallery videos behind **WooCommerce → Settings → Advanced → Features → Product gallery videos (Beta)** (disabled by default).
- Initial scope is limited to **locally uploaded videos** (e.g., MP4), not external embeds (YouTube/Vimeo).

### 1.5 HPOS Compatibility API — Verified (Docs/Web)
- Plugins must declare compatibility inside `before_woocommerce_init`:
  ```php
  if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
      \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
  }
  ```
- VariaMedia deals with products/variations/attachments, not orders directly, so zero direct order table queries are expected.

### 1.6 Core Block Product Gallery — Verified (Docs/Web)
- WooCommerce 11.1 integrates native variation gallery swaps into the block-based **Product Gallery block** (with inner Viewer and Thumbnails blocks), including built-in hover zoom (~30%) and click lightbox.

---

## 2. Incorrect, Incomplete, or Unsupported Assumptions

| ID | Original Assumption | Audit Finding | Severity |
|---|---|---|---|
| A-01 | `VMW_Gallery_Adapter_Interface` with `detect($container)`, `render($media)`, `reset()`, `destroy()` as a **PHP** interface | **Architecture Mismatch:** `detect(container)`, `render(media)`, `reset()`, and `destroy()` are **frontend JavaScript runtime** operations on live DOM containers. PHP cannot detect DOM containers or destroy JS players. Must split into separate PHP Adapter Interface (server-side detection/enqueue/payload/fallback) and JS Adapter Contract (DOM lifecycle). | **Critical** |
| A-02 | Happy Addons needs a dedicated single-product gallery adapter | **Unsupported:** Happy Addons (Free & Pro) does **not** ship a dedicated Single Product Images / Gallery widget. Its `Single Product` Pro widget is a card widget (Classic, Standard, Landscape skins), not a multi-image detail-page gallery. Requires placement/coexistence checks only — not a full gallery adapter. | **Medium** |
| A-03 | Elementor Free provides a native single-product gallery widget | **Incorrect:** Elementor Free has **no** native dynamic WooCommerce Single Product Images widget or Single Product Theme Builder. Free users rely on their active theme's WooCommerce template, third-party add-ons, or a VariaMedia Elementor widget. | **Medium** |
| A-04 | All themes/builders share FlexSlider-like gallery behavior | **Incorrect:** Blocksy uses its own custom **Flexy** slider (`.ct-product-gallery-container`, `flexy.js`), JetProductGallery uses **Swiper + PhotoSwipe** across 4 layouts, and WooCommerce Block Themes use the native **Product Gallery block**. | **High** |
| A-05 | Calling WooCommerce variation APIs inside gallery template hooks is safe | **Critical Core Hazard (WC Issue #68399):** In WC 11.1.0, `WC_Product_Variable::get_available_variation()` unconditionally invokes `wc_get_product_gallery_html()` for variations with gallery IDs. Calling `get_available_variations()` from inside `product-image.php` or gallery hooks causes **infinite recursion (HTTP 500)**. | **Critical** |
| A-06 | `wc_feature_woocommerce_additional_variation_images_enabled` can be checked to detect native variation galleries | **Outdated:** This flag was removed in WC 11.1. Check WooCommerce version / `method_exists( $variation, 'get_gallery_image_ids' )` instead (never the removed flag). | **High** |
| A-07 | 3-letter prefix `vmw_` / `VMW_` | **WP.org Risk:** WordPress.org Plugin Review recommends unique prefixes of **4+ characters** to prevent collisions. Recommend `variamedia_` for globals/hooks/options/meta and `VariaMedia\` PSR-4 namespace. | **Medium** |
| A-08 | WooCommerce 11.1 native video APIs/meta keys can be extended directly today | **Unverified:** Exact internal meta key, REST schema, and variation-level scope of WC 11.1's *Product gallery videos (Beta)* were **not confirmed** from public source during this web-only audit. Do **not** couple V1.0 storage to an unverified beta schema. | **High** |
| A-09 | Drag-and-drop ordering of images + videos can live only in WooCommerce's `_product_image_gallery` | **Impossible without an ordering manifest:** `_product_image_gallery` accepts only integer image attachment IDs. To interleave videos and images in custom order while keeping WC as image source of truth, VariaMedia needs its own reconciliation manifest (e.g., `_variamedia_media_order`). | **High** |

---

## 3. Third-Party Integration Audit Matrix

| Integration | Gallery Engine / Markup | Video Support (Native) | Audit Status | Required Action Before Coding |
|---|---|---|---|---|
| **WooCommerce Classic** | `single-product/product-image.php`, `.woocommerce-product-gallery`, FlexSlider, Zoom, PhotoSwipe | Beta flag (local MP4 only; experimental) | Verified (Docs/Web); **Pending Local Source Inspection** | Inspect WC 11.1 `add-to-cart-variation.js`, `single-product.js`, `class-wc-product-variable.php`, and `product-image.php` line-by-line |
| **WooCommerce Block Gallery** | Product Gallery block (Viewer + Thumbnails), hover zoom (~30%), click lightbox | Same WC Beta context | Verified (Docs/Web); **Pending Local Source Inspection** | Inspect block Interactivity API store/actions & variation swap handler (**missing from original plan**) |
| **Elementor Pro (`Product Images`)** | Theme Builder widget outputting `.woocommerce-product-gallery` + Elementor wrappers; FlexSlider/lightbox | None native in widget | Verified (Docs/Web); **Pending Local Source Inspection** | Inspect widget PHP render, editor preview mode, FlexSlider teardown/re-init, and orphaned `.flex-viewport` / `.flex-control-nav` behavior |
| **Elementor Free** | No dynamic single-product gallery widget | N/A | Verified (Docs/Web) | No separate adapter needed; VariaMedia Elementor widget provides gallery support if Elementor Free is used |
| **JetProductGallery** | **4 widgets:** Gallery Slider, Gallery Grid, Gallery Modern, Gallery Anchor Navigation; **Swiper + PhotoSwipe** | Built-in YouTube / Vimeo / MP4 support | Verified (Docs/Web); **Pending Local Source Inspection** | Inspect each of the 4 widget layouts, Swiper init instances (`.swiper`), PhotoSwipe bindings, and native video conflict handling |
| **Happy Addons (Free/Pro)** | No single-product gallery widget (has Product Grid/Carousel & `Single Product` card widget) | N/A | Verified (Docs/Web) | Scope down to placement/coexistence check (quick-view/card conflict tests only) |
| **Hello Elementor** | Blank canvas; inherits WooCommerce classic template unless overridden by builder | None | Verified (Docs/Web); **Pending Local Source Inspection** | Verify CSS resets/gallery support flags with Classic adapter |
| **GeneratePress (& GP Premium)** | Standard `.woocommerce-product-gallery` / FlexSlider with lightweight wrapper & Customizer image controls | None | Verified (Docs/Web); **Pending Local Source Inspection** | Verify whether Classic adapter works unchanged or needs minor wrapper/CSS hook |
| **Blocksy** | Custom `.ct-product-gallery-container` + **Flexy** slider (`flexy.js`, `.flexy-view`, `.flexy-pills`, `blocksy:flexy:arrows`) | None native | Verified (Docs/Web); **Pending Local Source Inspection** | Dedicated adapter required; inspect Blocksy `flexy.js` API, event hooks, and variation swapping logic |
| **Divi 4** | Legacy PHP module `.et_pb_wc_images` wrapping `product-image.php` + FlexSlider | None | Verified (Docs/Web); **Pending Local Source Inspection** | Inspect module render hooks & JS initialization |
| **Divi 5** | Rebuilt modern module architecture (new Woo Product Gallery module / dynamic content) | Unknown — uninspected | **High Risk — Pending Local Source Inspection** | Do **not** assume Divi 4 selector/JS parity; inspect live Divi 5 source before scoping adapter |

---

## 4. Missing Requirements Identified

1. **WooCommerce Block Gallery (`Product Gallery` block)** — Increasingly the default for FSE / block themes; absent from the original Phase 7 roadmap.
2. **Exact WooCommerce 11.1+ Experimental Video Coexistence Policy** — If a store enables WC 11.1's *Product gallery videos (Beta)*, VariaMedia must avoid duplicate admin UI controls, duplicate frontend video players, or meta collisions.
3. **Unified Media Ordering & Reconciliation** — Explicit spec for keeping `_product_image_gallery` authoritative while interleaving videos via a VariaMedia manifest (including handling edits made via WooCommerce REST API, CSV import, or quick edit).
4. **REST API (`wc/v3`) Exposure for Video Data** — Headless/ERP stores may expect video metadata in `wc/v3` variation responses or custom schema fields.
5. **Accessibility Requirements (WCAG 2.2 AA target)** — ARIA live announcements on variation switch, keyboard navigation for video poster/play/pause/lightbox, focus trapping and restoration on lightbox close, `prefers-reduced-motion` honoring (suppress muted autoplay), and optional `<track>` captions/subtitles for self-hosted videos.
6. **SEO & Structured Data Preservation** — Ensure video overlays/posters never break WooCommerce's product `schema.org` JSON-LD `image` output or OpenGraph `og:image`.
7. **Performance & Optimization Plugin Compatibility** — Handle `Delay JavaScript Execution` (WP Rocket, LiteSpeed Cache, Autoptimize), lazy-loading exclusions for active LCP image, CLS prevention via explicit aspect ratios, and avoiding rendering `gallery_images_html` unnecessarily when >30 variations use AJAX.
8. **Multilingual & Multisite Support** — Document WPML/Polylang media synchronization considerations and WordPress Multisite per-site options/capabilities.
9. **Variation Image Fallback Rules** — Define exact precedence when: (a) variation has featured image + gallery + videos, (b) variation has videos only (no featured image / no WC gallery), (c) variation has no media at all (inherit parent product gallery vs. keep featured image), (d) partial selection cleared (`reset_data`).
10. **Data Retention, Migration & Uninstall Spec** — Schema version option (`variamedia_db_version`), idempotent migration framework, keep data on deactivation, opt-in full purge on uninstall (setting defaults to `false`).
11. **WordPress.org Compliance Check** — 4+ char unique prefix (`variamedia_`), GPL-compatible license if hosted on WP.org, no remote phone-home/tracking without explicit opt-in, no bundled minified libraries without unminified source, proper privacy notice if YouTube/Vimeo embeds contact external servers (recommend `youtube-nocookie.com` + click-to-load facade!).
12. **WP Swatch & Quick-View Plugin Interaction** — Popular swatch plugins and AJAX quick-view modals inject dynamic `form.variations_form` instances *after* `DOMContentLoaded`; needs delegated event binding or `MutationObserver` with clean destroy hooks.

---

## 5. Classified Findings (Critical / High / Medium / Low)

### Critical
- **C-01: WC 11.1 Infinite Recursion Hazard (`#68399`)** — Calling `get_available_variations()` inside `product-image.php` or `wc_get_product_gallery_html()` hooks triggers HTTP 500 recursion. *Mitigation:* Never call it inside gallery hooks; implement explicit static re-entrancy guards in VariaMedia filters.
- **C-02: PHP vs. JS Adapter Interface Mismatch** — Original `VMW_Gallery_Adapter_Interface` conflates PHP and JS lifecycles. *Mitigation:* Split cleanly into `PHP AdapterInterface` and `JS GalleryAdapter` contract (see `docs/ARCHITECTURE.md`).
- **C-03: Authorization & Variation Ownership Validation** — Editing a variation without verifying capabilities on **both** parent and variation, or failing to verify `$variation->get_parent_id() === $parent_id`, risks IDOR/cross-product tampering. *Mitigation:* Enforce nonce + `current_user_can( 'edit_post', $variation_id )` + `current_user_can( 'edit_post', $parent_id )` + strict parent check on every save/AJAX/REST write.
- **C-04: External Video Injection / XSS / SSRF** — Storing raw `<iframe>` HTML, allowing `javascript:`/`data:` URLs, or server-side URL fetching introduces severe vulnerabilities. *Mitigation:* Strict HTTPS allowlist (`youtube.com`, `youtu.be`, `youtube-nocookie.com`, `vimeo.com`, `player.vimeo.com`, validated direct `.mp4`), store structured provider + ID/URL only (never raw HTML), build embed URLs server-side, zero server-side HTTP fetches.

### High
- **H-01: WC 11.1 Experimental Product Video Beta Unverified Internals** — Must inspect actual WC 11.1 source before finalizing coexistence behavior.
- **H-02: Missing WooCommerce Block Gallery Coverage** — Block themes require dedicated investigation and roadmap slot.
- **H-03: Interleaved Image/Video Ordering Architecture** — Must reconcile `_variamedia_media_order` with WooCommerce's `_product_image_gallery` without duplicating image ownership.
- **H-04: Local Source Code Inspection Pending for All Integrations** — Web audit cannot substitute for reading live PHP/JS source of WC 11.1, Elementor Pro, JetProductGallery, Blocksy, GeneratePress, Hello Elementor, Divi 4, and Divi 5.
- **H-05: Large Variation Sets (>30) & AJAX Loading** — Must not depend solely on inline `data-product_variations`.
- **H-06: Minimum Version Policy (WC 11.1 / WP 7.0 / PHP 7.4)** — Must decide whether to support WC <11.1 or target WC 11.1+ strictly.
- **H-07: Self-Hosted Upload Validation & Deleted Attachments** — Validate real MIME via `wp_check_filetype_and_ext()`, restrict to MP4/WebM, check attachment permissions, gracefully skip deleted/inaccessible attachment IDs.
- **H-08: Divi 5 Architecture Uncertainty** — High breaking-change risk relative to Divi 4; scope separately after live inspection.

### Medium
- **M-01: Happy Addons Misclassification** — No dedicated single-product gallery widget exists; narrow scope to coexistence/placement testing.
- **M-02: Elementor Free Misclassification** — No dynamic Single Product Images widget exists natively.
- **M-03: Global Prefix Collision Risk (`vmw_`)** — Switch to `variamedia_` / `VariaMedia\`.
- **M-04: Accessibility Gaps (WCAG 2.2 AA)** — Live regions, keyboard traps, `prefers-reduced-motion`, `<track>` captions.
- **M-05: Performance / Optimization Plugin Conflicts** — Delay JS, LCP eager loading, CLS prevention.
- **M-06: External Video Privacy / GDPR** — Click-to-load poster facade + `youtube-nocookie.com` prevents third-party cookies/requests until user clicks play.
- **M-07: Duplicate Init / Race Conditions on Rapid Switching** — Use per-request/selection monotonic token or `AbortController` + explicit cleanup/destroy hooks.

### Low
- **L-01: Multilingual Media Mapping (WPML/Polylang)** — Document considerations and test later.
- **L-02: SEO / OpenGraph Preservation** — Ensure video items never override primary `og:image` or product schema image URLs.
- **L-03: Admin Bulk Actions / Import-Export** — Out of scope for V1.0; keep schema CSV/REST-friendly for future Pro.
- **L-04: Local Dev Environment Gaps** — Workspace currently lacks `php`, `composer`, WordPress/WooCommerce runtime, and GitHub CLI sandbox access (`gh`).

---

## 6. Architecture Recommendations

1. **Dual-Layer Adapter Contract:** Separate PHP (`VariaMedia\Integrations\AdapterInterface`) from JS (`GalleryAdapter` module interface). See [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md).
2. **Independent Media Engine:** Store images solely in WooCommerce (`_thumbnail_id` + `_product_image_gallery`). Store VariaMedia videos in structured, versioned variation meta (`_variamedia_videos`) and optional ordering manifest (`_variamedia_media_order`). Reconcile dynamically against live `WC_Product_Variation::get_gallery_image_ids()`.
3. **Click-to-Load Facade Pattern:** Render poster image (`<img>` with explicit width/height/aspect ratio) first; lazily construct the `<video>` or `<iframe>` ONLY on user play click (or muted autoplay if explicitly enabled and `prefers-reduced-motion` is not set). Zero third-party network calls before interaction.
4. **Re-entrancy Guarded Payload Hook:** Guard `woocommerce_available_variation` filter against recursion (`#68399`), keep payloads compact (structured descriptors, not duplicated bulky HTML across 100 variations), and handle AJAX-fetched variations seamlessly.
5. **Safe Fallback Engine:** Never leave a gallery blank or broken; preserve original DOM on adapter failure and provide optional admin diagnostic mode (`WP_DEBUG` / admin-only notice).
6. **Minimal Dependencies:** Vanilla ES modules / lightweight build for frontend (no jQuery plugin bloat beyond listening to WooCommerce's jQuery `form.variations_form` events).

---

## 7. Security Recommendations Summary

Full details in [docs/SECURITY.md](docs/SECURITY.md). Key requirements:
- Mandatory nonce + dual capability check (`edit_post` on parent & variation) + parent-child ID assertion on every write.
- Strict allowlist URL parser for YouTube (`youtube.com`, `youtu.be`, `youtube-nocookie.com`), Vimeo (`vimeo.com`, `player.vimeo.com`), and HTTPS direct MP4.
- Zero raw iframe HTML storage; zero server-side HTTP fetching (SSRF-free by design).
- MIME + extension validation (`video/mp4`, `video/webm`) for Media Library attachments.
- DOM-safe JS rendering (`createElement` / `textContent` / vetted attributes; no `innerHTML` with untrusted payloads, no `eval()`).
- Mandatory security gate prior to every release (PHPCS, static analysis, auth/URL/XSS/CSRF tests, dependency audit).

---

## 8. Additional Acceptance Tests Recommended

In addition to the Phase 8 test list:
1. WooCommerce 11.1 recursion test (theme hooking `product-image.php` calling `get_available_variations()` — verify no HTTP 500).
2. Reconcile test: add/remove variation images via WooCommerce REST API (`wc/v3` `gallery_image_ids`) and verify VariaMedia preserves valid videos & order without losing or duplicating images.
3. WC 11.1 *Product gallery videos (Beta)* enabled vs. disabled test (verify no duplicate UI/player).
4. Block Theme (FSE) `Product Gallery` block variation switch test.
5. Privacy/network test: verify zero requests to `youtube.com` / `vimeo.com` before user clicks play.
6. Malicious payload test: `javascript:`, `data:`, arbitrary iframe strings, SSRF internal IPs (`http://127.0.0.1/`), mismatched MIME uploads, and unauthorized variation ID tampering.
7. `prefers-reduced-motion: reduce` disables muted autoplay.
8. Optimization plugin test (deferred/delayed JS execution).
9. Deleted video/poster attachment graceful fallback test.
10. Fresh upgrade test simulating legacy `_wc_additional_variation_images` migration completion alongside VariaMedia.

---

## 9. Development Risks

- **High:** Building adapters before inspecting actual installed source files of WC 11.1, Elementor Pro, JetProductGallery, Blocksy, and Divi 5 will create brittle, assumption-driven code.
- **High:** WooCommerce 11.1 experimental Product Video Beta may evolve into core storage in future WC 11.x releases — isolating VariaMedia behind a clean storage repository (`MediaRepository`) protects against future migration pain.
- **Medium:** Rapid WC core releases (e.g., WC 11.6 dropping PHP 7.4/8.0) require forward-compatible CI testing across PHP 7.4, 8.1, 8.2, 8.3+.
- **Medium:** Page-builder CSS/JS updates (especially Divi 5 & Elementor Pro) require strict version-pinned compatibility records.

---

## 10. Decisions Requiring Approval (Gate Before Phase 3 / Phase 5)

Please confirm your decision on each item below before implementation begins:

1. **GitHub Remote Access:** Confirm how to create and push to the private `variamedia` GitHub repository (outside sandbox via `gh repo create variamedia --private` or by granting/connecting GitHub access).
2. **Distribution & License:** Free WordPress.org (`GPL-2.0-or-later`), commercial/Pro-only, or Freemium (GPL core + Pro add-on)? This determines `LICENSE` and `composer.json`.
3. **Minimum Supported Versions:** Require **WooCommerce 11.1+ / WordPress 7.0+ / PHP 7.4+** strictly, or include legacy compatibility for WC 9.x/10.x (and PHP 8.1+ floor ahead of WC 11.6)?
4. **Naming & Prefix Standardization:** Approve replacing `vmw_` / `VMW_` with `variamedia_` (globals/hooks/meta/options) and `VariaMedia\` (PSR-4 namespace)?
5. **Architecture Approval:** Approve the split **PHP + JS Adapter Architecture** and **unified ordering manifest (`_variamedia_media_order`)** keeping `_product_image_gallery` as the authoritative image store?
6. **WooCommerce Block Gallery Scope:** Add WooCommerce `Product Gallery` block to Phase 7 roadmap (recommended priority right after Classic + Elementor Pro)?
7. **Happy Addons & Elementor Free Scope:** Approve narrowing Happy Addons to coexistence/placement testing (no standalone gallery adapter) and documenting Elementor Free as supported via theme templates or VariaMedia's Elementor widget?
8. **Fallback Behavior for Empty Variations:** When a variation has no featured image, no WC gallery images, and no videos, should it (a) inherit the parent product gallery, or (b) leave the gallery unchanged?
9. **Local Test Environment Provisioning:** Confirm availability of a local WordPress + WooCommerce 11.1 (+ target themes/builders) test stack and PHP/Composer binaries so we can complete **live source code inspection** of Classic, Elementor Pro, JetProductGallery, Blocksy, GeneratePress, Hello Elementor, and Divi 4/5 before coding each adapter.
10. **External Video Policy:** Approve **click-to-load poster facade** + **`youtube-nocookie.com`** privacy-enhanced embeds + **no server-side URL fetching** (SSRF-free) as mandatory V1.0 defaults?
