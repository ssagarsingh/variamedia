# Testing Strategy & Acceptance Matrix — VariaMedia (DRAFT)

## 1. Test Layers

- **PHP Unit Tests (`tests/unit/`):** URL/provider allowlist parser, MIME validator, `MediaManager` reconciliation logic, re-entrancy guards, sanitization helpers.
- **WordPress / WooCommerce Integration Tests (`tests/integration/`):** Variation meta CRUD, authorization/nonce rejection, parent-variation ownership checks, `woocommerce_available_variation` payload, WC REST API `gallery_image_ids` reconciliation, HPOS declaration, uninstall retention/purge.
- **JavaScript Unit Tests:** Variation event handling, rapid-switch race-condition guards, video facade lifecycle, adapter detect/render/reset/destroy contracts.
- **Playwright E2E Tests (`tests/e2e/`):** Desktop, tablet, and mobile viewports across Chromium, Firefox, and WebKit/Safari where available.

## 2. Mandatory Acceptance Scenarios (Combined Phase 8 + Phase 2 Audit)

- [ ] >30 variations with AJAX variation loading (`woocommerce_ajax_variation_threshold`)
- [ ] Rapid switching while video is actively playing (zero stale audio/video)
- [ ] Image-only, video-only, mixed gallery, and empty variations
- [ ] Product default gallery restoration (`reset_data`)
- [ ] Preselected variations via URL query string
- [ ] Dropdown selection & swatch plugins
- [ ] Quick-view popups & multiple gallery instances on one page
- [ ] Mobile interaction (iOS Safari / Android Chrome, `playsinline`)
- [ ] Zoom, lightbox, swipe gestures, and video stop on lightbox close
- [ ] Keyboard navigation, ARIA live announcements, focus trap/restore, screen reader checks
- [ ] `prefers-reduced-motion: reduce` disables muted autoplay
- [ ] RTL layouts
- [ ] WC 11.1 recursion guard (`#68399` scenario)
- [ ] WC 11.1 *Product gallery videos (Beta)* enabled vs. disabled
- [ ] WooCommerce `wc/v3` REST API edits to `gallery_image_ids` reconcile cleanly with VariaMedia order
- [ ] Privacy check: zero external requests to YouTube/Vimeo before user clicks play
- [ ] Malicious URL/MIME/auth/XSS/CSRF/SSRF security suite
- [ ] Deleted video/poster attachment graceful fallback
- [ ] Optimization plugins (deferred/delayed JS execution)
- [ ] Fresh install, upgrade, deactivation/reactivation, and opt-in uninstall purge

## 3. Current Execution Status

**Not yet executed.** Local environment currently lacks PHP, Composer, and a WordPress/WooCommerce 11.1 runtime. Only Node.js `v24.21.0` and npm `11.19.0` are currently available in this workspace.
