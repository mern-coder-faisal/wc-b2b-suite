# WooCommerce B2B Suite

A comprehensive, object-oriented WordPress plugin that adds a full B2B/B2C dual-mode experience to any WooCommerce store.

---

## Features

| Feature | Details |
|---|---|
| **Role-Based Access** | Guests and B2C users see enquiry buttons; approved B2B members see prices and can purchase |
| **Pricing Tiers** | Per-product Tier 1 / Tier 2 wholesale prices stored as post meta |
| **B2B Registration** | Custom form shortcode with pending → approved workflow |
| **B2B Login UI** | Dedicated modern login shortcode for wholesale customers |
| **Admin Approvals** | One-click approval (Tier 1 or Tier 2) or rejection panel under WooCommerce menu |
| **Design Controls** | Plugin settings include color palette and border radius controls |
| **Modern B2B Dashboard** | Approved users get a responsive dashboard with profile editing and recent order insights |
| **Product Meta Display** | SKU (Product Code), Size/Spec, Packing Qty, MOQ, Stock Status on every product |
| **WhatsApp Enquiry** | Auto-filled message: "Hi, I want to order {MOQ} of {Name} (Code: {SKU})" |
| **Email Enquiry** | Pre-filled subject + body sent to configurable enquiry address |
| **Frequently Bought Together** | Related product grid on single product pages (B2B only) |
| **Quick Reorder** | One-click reorder from My Account dashboard and orders table |
| **Popular Products Widget** | `[wc_b2b_popular_products]` shortcode with Quick Add for B2B |
| **Catalog Mode** | Cart fragments, cookies, and Add-to-Cart buttons disabled for guests |
| **Elementor Widget** | Drag-and-drop B2B Product Grid widget with Quick Add and tier pricing |
| **HPOS Compatible** | Declares WooCommerce High-Performance Order Storage compatibility |

---

## Installation

1. Upload the `wc-b2b-suite/` folder to `/wp-content/plugins/`.
2. Activate through **Plugins → Installed Plugins**.
3. Go to **WooCommerce → B2B Suite** to configure WhatsApp number and enquiry email.

---

## User Roles

| Role slug | Description |
|---|---|
| `b2b_pending` | Newly registered B2B user — prices hidden until approved |
| `b2b_tier1` | Approved B2B — Tier 1 wholesale pricing |
| `b2b_tier2` | Approved B2B — Tier 2 wholesale pricing (deeper discount) |

---

## Shortcodes

| Shortcode | Description |
|---|---|
| `[wc_b2b_register_form]` | Renders the B2B registration application form |
| `[wc_b2b_login_form]` | Renders the modern B2B login form |
| `[wc_b2b_popular_products limit="6" title="Popular Products"]` | Product grid sorted by popularity |

---

## Product Custom Fields

Set these on each product under **Product Data → General**:

| Meta Key | Label | Description |
|---|---|---|
| `_b2b_price_tier1` | Wholesale Price (Tier 1) | Leave blank to fall back to regular price |
| `_b2b_price_tier2` | Wholesale Price (Tier 2) | Leave blank to fall back to regular price |
| `_b2b_size_spec` | Size / Spec | Displayed in the product meta table |
| `_b2b_packing_qty` | Packing Qty | Units per carton / packaging unit |
| `_b2b_moq` | MOQ | Minimum Order Quantity |

---

## Hooks & Filters

### Actions

| Hook | Parameters | Description |
|---|---|---|
| `wc_b2b_user_registered` | `$user_id` | Fires after a new B2B user registers |
| `wc_b2b_user_approved` | `$user_id` | Fires after an admin approves a B2B account |

### Filters

All standard WooCommerce price filters are respected. The plugin hooks into:

- `woocommerce_get_price_html` — replaces price for non-B2B users
- `woocommerce_is_purchasable` — blocks purchasing for non-B2B users
- `woocommerce_product_get_price` — injects tier pricing for B2B users
- `woocommerce_add_to_cart_fragments` — returns empty array for guests (catalog mode)

---

## Admin Flow

1. B2B applicant fills in `[wc_b2b_register_form]`.
2. Account is created with `b2b_pending` role.
3. Admin receives email notification with an approve link.
4. Admin visits **WooCommerce → B2B Approvals** and clicks **Approve (Tier 1)** or **Approve (Tier 2)**.
5. User role is updated; user receives approval email with login link.

Approved users can update their business profile from **My Account → Dashboard** and view recent order details in a modern responsive panel.

---

## Elementor Widget

The **B2B Product Grid** widget appears under the *WooCommerce Elements* category in Elementor.

Controls:
- **Products per page** — how many products to render
- **Order by** — date, popularity, rating, price, title, or random
- **Category slug** — filter by a WooCommerce category
- **Columns** — 2 / 3 / 4 / 5 columns
- **Show SKU** — toggle
- **Show Stock Status** — toggle

B2B users see prices + Quick Add (with MOQ input). Guests see enquiry buttons.

---

## Theming / UI Design Controls

Set colors from **WooCommerce → B2B Suite**. The plugin will inject CSS variables automatically.

You can still override manually in your theme's `style.css` if needed:

```css
:root {
    --b2b-primary:        #2563eb;  /* Add to Cart / Quick Add button colour */
    --b2b-whatsapp:       #25d366;  /* WhatsApp button colour */
    --b2b-email:          #6b7280;  /* Email button colour */
    --b2b-radius:         6px;      /* Border radius for buttons & cards */
}
```

---

## Requirements

- WordPress 6.0+
- WooCommerce 7.0+
- PHP 8.0+
- Elementor 3.x (optional — for the product grid widget)

---

## Changelog

### 1.0.0
- Initial release.
