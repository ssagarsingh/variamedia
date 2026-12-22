# Compatibility Matrix — VariaMedia

> **Rule:** Never mark an integration as **Supported** or **Passed** until its source code has been inspected and its automated/manual tests have actually executed. Record exact tested versions.

| Component | Expected Role | Tested Version | Source Inspected? | Tests Executed? | Status | Notes |
|---|---|---|---|---|---|---|
| **WordPress** | Core platform | — | No (Docs/Web only) | No | Pending | WC 11.1 targets WP 7.0+ |
| **WooCommerce** | Core + native variation gallery | — | No (Docs/Web only) | No | Pending | Target WC 11.1+; verify `#68399` & Video Beta flag |
| **WooCommerce Block Gallery** | FSE / block themes | — | No (Docs/Web only) | No | Pending | Added to scope per Audit `H-02` |
| **WooCommerce HPOS** | Order storage compat | — | No (Docs/Web only) | No | Pending | Declare `custom_order_tables` compat |
| **PHP** | Runtime | — | N/A | No | Pending | Target 7.4–8.3+ (WC plans 8.1+ in 11.6) |
| **Elementor Pro (`Product Images`)** | Theme Builder widget | — | No (Docs/Web only) | No | Pending | FlexSlider teardown/re-init risk |
| **Elementor Free** | Page builder | — | No (Docs/Web only) | No | Pending | No native dynamic product images widget |
| **VariaMedia Elementor Widget** | Fallback / Elementor Free | N/A (Planned) | N/A | No | Planned | Build after Elementor Pro adapter |
| **JetProductGallery** | 4 widgets (Slider, Grid, Modern, Anchor) | — | No (Docs/Web only) | No | Pending | Swiper + PhotoSwipe; native video coexistence |
| **Happy Addons (Free/Pro)** | Coexistence check only | — | No (Docs/Web only) | No | Pending | No dedicated single-product gallery widget |
| **Hello Elementor** | Blank canvas theme | — | No (Docs/Web only) | No | Pending | Verify Classic adapter compatibility |
| **GeneratePress (& GP Premium)** | Theme | — | No (Docs/Web only) | No | Pending | Candidate for Classic adapter |
| **Blocksy** | Theme (`Flexy` slider) | — | No (Docs/Web only) | No | Pending | Requires dedicated adapter |
| **Divi 4** | Builder (`.et_pb_wc_images`) | — | No (Docs/Web only) | No | Pending | FlexSlider wrapper |
| **Divi 5** | Builder (rebuilt modules) | — | No | No | High Risk / Pending | Live source inspection mandatory |
