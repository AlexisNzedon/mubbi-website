# Mubbi database v2

Restructures for **fewer queries**, **freeform product specs**, and **business locations** instead of shops.

## What changes

| Before | After |
|--------|--------|
| `tbl_shop` (SHP-…) per pickup point | `tbl_business_location` (LOC-…) — state + LGA + optional town/address |
| `tbl_product_shop` links product → shop | `tbl_product.business` — product belongs to one business |
| Category JSON `inputs` forms | `tbl_product_spec` — seller types label + value |
| Images in `tbl_product_details` keys 0–5 | `tbl_product_image` |
| Cart/order `shop` column | `business` + optional `location` (LOC-…) |

**Legacy tables are not dropped.** Old APIs can keep reading `tbl_shop` until you switch code.

## Location model (recommended)

Nigeria-style addressing already used in the app:

| Field | Required | Example |
|-------|----------|---------|
| `state` | Yes | Anambra |
| `lga` | Yes | Awka South (city / local area) |
| `town` | No | Awka |
| `address` | No | Shop 3D Dave Child Plaza… |

**Seller UX:** “Where do you sell?” → add one or more **State + LGA** rows (optional town/street). Mark one as **primary** for the storefront header.

**Payment / delivery:** `pay_on_delivery`, `free_shipping`, `payment_method` live on **`tbl_business`**, not per location.

## Entity diagram

```
tbl_business
  ├── tbl_business_location (many: state, lga, town, address)
  ├── tbl_business_policy (optional)
  └── tbl_product (business column)

tbl_product
  ├── tbl_product_image
  └── tbl_product_spec
```

## Run order

```bash
mysql -u USER -p wajuc_mubbi < migrations/001_tbl_business_follow.sql
mysql -u USER -p wajuc_mubbi < migrations/002_tbl_business_policy.sql
mysql -u USER -p wajuc_mubbi < migrations/003_tbl_product_trust_flags.sql
mysql -u USER -p wajuc_mubbi < migrations/004_schema_v2_core.sql
mysql -u USER -p wajuc_mubbi < migrations/005_migrate_data_v2.sql
mysql -u USER -p wajuc_mubbi < migrations/008_migrate_shops_to_locations.sql
mysql -u USER -p wajuc_mubbi < migrations/006_schema_v2_indexes_views.sql
mysql -u USER -p wajuc_mubbi < migrations/007_verify_v2_migration.sql
```

**Backup first.** Skip lines in `004` that error with “duplicate column” if you already ran an older draft.

## Data preservation

- Every `tbl_shop` row → `tbl_business_location` with `legacy_shop = SHP-…`
- Duplicate state+lga+town for same business → one kept active, extras soft-disabled (`status = 0`)
- `tbl_product.business` filled from `tbl_product_shop`
- `tbl_cart` / `tbl_order` get `business` + `location` from shop mapping

## API / app changes (next)

**Stop using**

- `tbl_shop` for new writes
- `tbl_product_shop` for new products (set `tbl_product.business` only)

**Use instead**

- `v_business_with_locations` or `SELECT * FROM tbl_business_location WHERE business = ? AND status = 1`
- `v_product_card` for listings (`cover_image`, `business_state`, `business_lga`)
- Related products: `WHERE business = ?` instead of “all shops under business”

**Files to update:** `home.php`, `business-details.php`, `follow.php`, `cart.php`, `order.php`, `product.php`, `search.php`, `category-list.php`, `android-marketer/product-management.php`, seller Flutter app.

## Seller flows (target)

**Create business**

1. Name, logo, description, phones, email.
2. Add locations: State + LGA (+ optional town, address).
3. Payment: pay on delivery / free shipping / payment method (once per business).

**Create product**

1. Category, name, price, stock, description, images.
2. Spec rows: Label + Value.
3. No shop picker — product is under the logged-in user’s business.

## Refreshing `wajuc_mubbi.sql`

After production migration, export a new dump from phpMyAdmin. Do not hand-edit the large INSERT file.
