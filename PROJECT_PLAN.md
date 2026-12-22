# Project Plan — VariaMedia (Variation Gallery and Video for WooCommerce)

**Version:** 0.2 (Draft updated with Phase 2 Audit findings — **Pending Approval**)
**Last Updated:** 2026-12-22

## 1. Product Vision & Principles

Build **VariaMedia**, a lightweight, secure, modular, production-ready WordPress plugin that extends **WooCommerce 11.1+ native variation galleries** with video support and verified compatibility across popular themes and page builders.

### Non-Negotiable Principles
1. **Extend, don't duplicate:** WooCommerce's native `_product_image_gallery` / `WC_Product_Variation::get_gallery_image_ids()` remains the single source of truth for variation images.
2. **Independent media engine:** Themes and page builders are handled exclusively via isolated adapters.
3. **Security from day one:** Nonces, dual capability checks, strict URL allowlists, MIME checks, zero raw iframe storage, zero SSRF.
4. **Evidence-based compatibility:** Never ship or advertise an adapter without inspecting actual source code and passing documented tests.
5. **Minimal footprint:** Conditional asset loading, click-to-load video facades, zero unnecessary third-party dependencies.
6. **Clean V1.0 scope:** Keep future Pro extensibility (hooks/repository boundaries) without building Pro features prematurely.

---

## 2. Core Functional Requirements (V1.0)

- **Admin Media Management**
  - Variation-specific video fields inside WooCommerce variation panels (using native variation image gallery alongside it).
  - Video sources: WordPress Media Library (MP4, WebM), YouTube, Vimeo, validated HTTPS direct MP4 URLs.
  - Custom poster image selection per video.
  - Drag-and-drop unified ordering across variation images & videos (persisted via `_variamedia_media_order` manifest while keeping `_product_image_gallery` authoritative for images).
  - Input validation, clear inline errors, save/reload integrity.
- **Frontend Media Engine**
  - Reliable variation switching (`found_variation`, `reset_data`, AJAX-loaded variations for >30 variations, preselected URL variations).
  - Poster-first, click-to-load video playback (privacy-enhanced `youtube-nocookie.com`).
  - Muted-only optional autoplay (respecting `prefers-reduced-motion`).
  - Immediate playback stop on variation switch, reset, or lightbox close.
  - Explicit aspect-ratio containers to prevent CLS; mobile playback support (`playsinline`).
  - WCAG 2.2 AA accessibility (ARIA live updates, keyboard controls, focus management, `<track>` captions).
- **Adapter & Fallback System**
  - Split PHP + JS adapter architecture (updated per Phase 2 Audit `A-01`).
  - Automatic detection of actual gallery markup on page (not theme-only detection).
  - Conditional adapter asset loading.
  - Safe fallback leaving unknown/failed galleries intact; optional VariaMedia Elementor widget & shortcode fallback.
- **Data Integrity & Lifecycle**
  - HPOS compatibility declared via `FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true )`.
  - Safe re-entrancy guards (mitigates WC 11.1 Issue `#68399`).
  - Keep data on deactivation; opt-in purge on uninstall.
  - Compatibility/coexistence awareness for WC 11.1 *Product gallery videos (Beta)*.

---

## 3. Phased Roadmap

| Phase | Name | Status | Gate / Deliverable |
|---|---|---|---|
| **Phase 1** | GitHub Repository & Project Foundation | Local Complete; Remote GitHub Pending Access | Repo skeleton, `main`/`develop` branches, docs, configs |
| **Phase 2** | Complete Technical Audit | Web Audit Complete; Live Source Inspection Pending | `TECHNICAL_AUDIT.md`, updated `PROJECT_PLAN.md`, **User Approval Gate** |
| **Phase 3** | Architecture & Core Design | Pending Approval | Finalized `docs/ARCHITECTURE.md`, core contracts, `MediaRepository`, storage schema |
| **Phase 4** | Security Implementation | Ongoing (embedded in Phases 3–9) | Final `docs/SECURITY.md`, validators, auth guards, audit verification |
| **Phase 5** | First Working Prototype | Pending | Admin video fields + Classic WooCommerce gallery adapter working end-to-end |
| **Phase 6** | Frontend Media Engine | Pending | Shared JS engine, click-to-load player, AJAX >30 variations, performance & a11y |
| **Phase 7** | Third-Party Integrations | Pending | Independent inspected adapters (see revised order below) |
| **Phase 8** | Automated Testing & QA | Pending | PHPUnit, WP/WC integration tests, JS unit tests, Playwright E2E matrix |
| **Phase 9** | Docs & Release Preparation | Pending | Beta → Stable release, WP.org checks, i18n, upgrade/uninstall tests |
| **Phase 10** | GitHub Maintenance & Tracking | Ongoing | Issues, milestones, PRs, updated docs & `CHANGELOG.md` |

### Revised Phase 7 Integration Order *(Updated per Phase 2 Audit)*
1. **Elementor Pro (`Product Images`)** — after live source inspection.
2. **VariaMedia Elementor Widget** — serves Elementor Free users and fallback scenarios.
3. **WooCommerce Block Gallery (`Product Gallery` block)** — *added per Audit `H-02`*.
4. **JetProductGallery** — inspect and test all 4 layouts (Slider, Grid, Modern, Anchor Navigation) individually.
5. **Blocksy (`Flexy` gallery)** — dedicated adapter after inspecting `flexy.js`.
6. **GeneratePress & Hello Elementor** — verify Classic adapter parity and theme-specific CSS/wrappers.
7. **Happy Addons** — coexistence & placement check only *(revised per Audit `M-01`)*.
8. **Divi 4** — inspect `.et_pb_wc_images` module.
9. **Divi 5** — separate investigation & adapter after inspecting new module architecture *(Audit `H-08`)*.

---

## 4. Proposed GitHub Milestones & Initial Issues

*(To be created once remote GitHub access is connected.)*

- **Milestone 1: Phase 1–2 Foundation & Audit**
  - Create private repo `variamedia` (`main` + `develop`)
  - Finalize licensing, version floor, and prefix decisions
  - Complete live source inspection of WC 11.1 + target themes/builders
- **Milestone 2: Phase 3–4 Core Architecture & Security**
  - Implement core bootstrap, HPOS declaration, `MediaRepository`, URL/MIME validators
  - Define PHP `AdapterInterface` and JS `GalleryAdapter` contract
- **Milestone 3: Phase 5–6 Prototype & Media Engine**
  - Variation admin UI (video upload/URL, poster, drag-drop order)
  - Classic WooCommerce gallery adapter & acceptance tests
  - Shared frontend media engine (AJAX >30 variations, click-to-load, a11y)
- **Milestone 4: Phase 7 Third-Party Adapters**
  - Individual issue per adapter (Elementor Pro, VariaMedia Widget, WC Block Gallery, JetProductGallery x4, Blocksy, GeneratePress/Hello, Happy Addons check, Divi 4, Divi 5)
- **Milestone 5: Phase 8–9 QA & V1.0 Release**
  - PHPUnit, JS unit tests, Playwright cross-browser/device matrix
  - Security gate & WordPress.org compliance review
  - Beta release (`v1.0.0-beta.1`) → Stable release (`v1.0.0`)

---

## 5. V1.0 Scope Boundaries (Avoid Over-Engineering)

**In V1.0:**
- Variation video support (MP4/WebM Media Library, YouTube, Vimeo, HTTPS direct MP4 URL)
- Poster image + unified ordering with native WC variation images
- Classic gallery + prioritized verified adapters
- Security, accessibility, performance, HPOS, i18n

**Deferred / Future Pro Candidates:**
- Bulk CSV/spreadsheet video importer & bulk editor
- Analytics / video play tracking
- Advanced interactive hotspots / 360° spin viewers
- Additional video providers (Wistia, Bunny Stream, HLS/DASH adaptive streaming)
- Custom player skin builder & global gallery templates
