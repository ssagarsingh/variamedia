# Security Architecture — VariaMedia (DRAFT — Pending Approval)

## 1. Core Security Principles

Security is enforced from Phase 3 onward — never deferred to release hardening.

1. **Zero trust on client input:** Every server write verifies nonce, capabilities, relationships, types, and schemas.
2. **Allowlist over denylist:** Video formats, MIME types, URL schemes, and external hostnames use explicit allowlists.
3. **SSRF-free by design:** VariaMedia performs **no** automatic server-side HTTP fetches to user-supplied URLs (no scraping oEmbed/thumbnails on save).
4. **No raw HTML storage:** External embeds are stored strictly as provider slug + validated video ID/canonical URL. Embed markup is built server-side or via safe DOM APIs.
5. **Least privilege & privacy:** `youtube-nocookie.com` embeds and click-to-load poster facades prevent unsolicited third-party network calls before user consent/interaction.

## 2. Control Matrix

| Surface | Mandatory Controls |
|---|---|
| **Admin Save / Variation Meta** | `wp_verify_nonce()` / WC nonce, `current_user_can( 'edit_post', $parent_id )`, `current_user_can( 'edit_post', $variation_id )`, assert `$variation->get_parent_id() === $parent_id`, sanitize & validate every field |
| **Media Library Videos** | `attachment` post type check, `current_user_can( 'read_post', $attachment_id )` / edit permission on save, `wp_check_filetype_and_ext()` verifying real file & MIME in `['video/mp4', 'video/webm']`, graceful handling of deleted attachments |
| **External Video URLs** | HTTPS-only by default; explicit host allowlist: `youtube.com`, `www.youtube.com`, `m.youtube.com`, `youtu.be`, `www.youtube-nocookie.com`, `vimeo.com`, `player.vimeo.com`; direct MP4 must pass strict URL + `.mp4` path check; reject `javascript:`, `data:`, `blob:`, `file:`, arbitrary domains, private/internal IPs |
| **AJAX / REST Endpoints** | Explicit `permission_callback` (never `__return_true` for writes), nonce/auth check, typed parameter validation/sanitization, structured `WP_Error` responses, no private data leakage |
| **Database Queries** | WordPress/WooCommerce CRUD APIs (`WC_Product_Variation`, `get_post_meta`, `update_post_meta`); `$wpdb->prepare()` mandatory if custom SQL is ever needed; versioned meta schema; never touch order tables (HPOS-safe) |
| **Frontend Rendering & JS** | Context-aware PHP escaping (`esc_html`, `esc_attr`, `esc_url`, `wp_kses`), DOM-safe JS (`document.createElement`, `textContent`, vetted attributes), zero `eval()`, zero `new Function()`, zero unsafe `innerHTML` injection |
| **Dependencies** | Minimal runtime dependencies, pinned versions, no unnecessary third-party CDNs, Composer & npm vulnerability audits prior to release |

## 3. Release Security Gate

No release may ship with any open Critical or High security finding. Before every release:
1. Run PHPCS (`WordPress` + `PHPCompatibilityWP`).
2. Audit all AJAX/REST permission callbacks and write handlers.
3. Run automated tests against malicious inputs (`javascript:`, `data:`, iframe HTML, SSRF internal URLs, spoofed MIME types, unauthorized variation IDs).
4. Audit Composer and npm dependency advisories.

## 4. Vulnerability Reporting

*(To be updated with the official security contact email/policy prior to public or beta release.)*
