# Architecture — VariaMedia (DRAFT — Pending Phase 2 Approval)

> This document reflects the **proposed** architecture addressing Phase 2 Audit findings (`C-01`, `C-02`, `H-03`). Do not implement until approved.

## 1. Guiding Principle: Single Source of Truth

- **Images:** Managed exclusively by WooCommerce core (`_thumbnail_id`, `_product_image_gallery`, `WC_Product_Variation::get_gallery_image_ids()`).
- **Videos & Ordering:** Managed by VariaMedia in structured, versioned variation postmeta:
  - `_variamedia_videos` — versioned array of validated video descriptors (UUID, provider, attachment ID or sanitized canonical URL/ID, poster attachment ID, caption/track ID, flags).
  - `_variamedia_media_order` — optional ordered manifest referencing `image:<attachment_id>` and `video:<uuid>` items.
- **Reconciliation Rule:** Whenever media is read, `MediaManager` fetches live image IDs from WooCommerce and reconciles them against `_variamedia_media_order`:
  - Deleted/removed WC images are skipped automatically.
  - Newly added WC images (e.g., via WC Admin, CSV, or `wc/v3` REST API) are appended in WC's order so no image is ever silently hidden.
  - Deleted video/poster attachments are skipped gracefully without fatals.

## 2. High-Level Flow

```text
WooCommerce Core (Native Images + Variations)
        │
        ▼
  MediaRepository  ◄─── VariaMedia Meta (_variamedia_videos, _variamedia_media_order)
        │
        ▼
   MediaManager (validation, ordering, fallback rules, provider resolution)
        │
        ▼
  PayloadBuilder (re-entrancy guarded; compact structured JSON)
        │
        ▼  (inline data-product_variations OR wc_ajax=get_variation)
  Frontend Media Engine (ES module; listens to WC variation events)
        │
        ├──► VideoFacade (poster first, click-to-load, stop on switch/close)
        └──► Active JS GalleryAdapter (Classic | Elementor Pro | Block | Jet | Blocksy | Divi)
                   └──► Safe Fallback (preserve original DOM if detect/render fails)
```

## 3. Split PHP + JS Adapter Contract (Addresses Audit `C-02`)

### 3.1 PHP Adapter Interface (`VariaMedia\Integrations\AdapterInterface`)
Responsible strictly for server-side concerns:
- `get_id(): string` — unique adapter slug (e.g., `classic`, `elementor-pro`, `blocksy`).
- `is_applicable(): bool` — checks whether the integration is active/relevant on the current request.
- `enqueue_assets(): void` — conditionally enqueues only the required JS/CSS for this adapter.
- `get_config(): array` — returns selectors/options needed by the matching JS adapter.

### 3.2 JS Adapter Interface (Frontend ES Module)
Responsible strictly for live DOM lifecycle:
- `id: string`
- `detect(container: HTMLElement): boolean` — returns `true` only if this container matches the adapter's verified gallery markup.
- `render(container: HTMLElement, media: MediaItem[], context: RenderContext): Promise<void>` — renders gallery safely, avoiding duplicate initialization.
- `reset(container: HTMLElement): Promise<void>` — restores original product gallery cleanly.
- `destroy(container: HTMLElement): void` — unbinds listeners, destroys slider instances, stops/cleans up active video players.

## 4. Re-Entrancy Protection (Addresses Audit `C-01` / WC Issue `#68399`)

- All VariaMedia hooks attached to `woocommerce_available_variation`, `wc_get_product_gallery_html`, or `single-product/product-image.php` MUST:
  1. Never call `WC_Product_Variable::get_available_variations()`.
  2. Guard entry with a per-variation/per-hook static recursion guard so third-party template hooks cannot trigger infinite loops.

## 5. Safe Fallback Rules

- Unknown gallery containers are left untouched.
- If an adapter's `render()` throws or detects incompatible markup, catch cleanly, restore original DOM snapshot, log diagnostic info when `WP_DEBUG` / admin diagnostics are enabled, and avoid breaking checkout or variation price/add-to-cart controls.
- Administrators can place the VariaMedia Elementor widget (or planned shortcode) as an explicit fallback template override.
