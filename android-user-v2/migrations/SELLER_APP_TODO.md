# Seller app & buyer API — shop policies & product trust badges

**Status:** Database only (`002`, `003`). Seller app UI and buyer API/Flutter wiring are **not** implemented yet.

**Buyer app today (hardcoded):**

- `Mubbi-User` → `lib/widgets/business_tabs.dart` — three static shop policy strings
- `Mubbi-User` → `lib/widgets/product_detail.dart` — always shows Fast delivery / Authentic / Verified

---

## Database (run on local + production)

| Migration | Purpose |
|-----------|---------|
| `001_tbl_business_follow.sql` | Follow shops (already in use) |
| `002_tbl_business_policy.sql` | `tbl_business_policy` — one row per policy line per business |
| `003_tbl_product_trust_flags.sql` | `tbl_product.flag_fast_delivery`, `flag_authentic`, `flag_verified` |

Run in order in phpMyAdmin or:

```bash
mysql -u USER -p DATABASE < migrations/002_tbl_business_policy.sql
mysql -u USER -p DATABASE < migrations/003_tbl_product_trust_flags.sql
```

---

## TODO — Seller app (Android / future)

### Shop policies

- [ ] **List policies** for the logged-in seller’s business (`tbl_business.business`).
- [ ] **Add policy** — `policy_text` (max 500 chars), `sort_order`, `is_active = 1`, `created` / `updated` = `UNIX_TIMESTAMP()`.
- [ ] **Edit policy** — update text, sort order, active flag, `updated`.
- [ ] **Delete or deactivate** — prefer `is_active = 0` so buyer history stays clean.
- [ ] **Reorder** — drag-and-drop or up/down buttons updating `sort_order`.
- [ ] Validate: at least 0 policies (empty state OK); cap e.g. 10 active policies per shop.

### Product trust toggles (per product)

On product create/edit screen, three switches bound to `tbl_product`:

| UI label | DB column | Buyer badge |
|----------|-----------|-------------|
| Fast delivery | `flag_fast_delivery` | Truck icon — “Fast delivery” |
| Authentic | `flag_authentic` | Shield — “Authentic” |
| Verified | `flag_verified` | Badge — “Verified” |

- [ ] Load current flags when editing product.
- [ ] Save with product update (same transaction as name/price/stock if possible).
- [ ] Default all flags to `0` for new products.

**Note:** `flag_verified` is **product-level** marketing badge, not the same as shop-level `bizVerified` on `tbl_business`.

---

## TODO — Buyer API (`android-user-v2`) — after seller app can write data

### `business-details.php` (type `details` and/or new type `policies`)

- [ ] Query active policies:

```sql
SELECT policy_text, sort_order FROM tbl_business_policy
WHERE business = ? AND is_active = 1
ORDER BY sort_order ASC, id ASC
```

- [ ] Return JSON e.g. `bizPolicies: ["Free returns…", "Same-day delivery…"]` on business detail payload.

### `product.php` (type `productDetails`)

- [ ] Include in `prdDetails`:

```json
"flagFastDelivery": true,
"flagAuthentic": false,
"flagVerified": true
```

Map from `flag_fast_delivery`, `flag_authentic`, `flag_verified` (cast to bool).

- [ ] Optionally include flags on list/home product objects if cards should show badges later.

---

## TODO — Buyer Flutter (`Mubbi-User`) — after API returns fields

### Models & parsers

- [ ] `Business` — add `List<String> policies` (default `[]`).
- [ ] `Product` — add `bool fastDelivery`, `authentic`, `productVerified` (or similar names).

### UI

- [ ] `business_tabs.dart` — `_AboutTab`: if `business.policies.isNotEmpty`, render those; else empty state or hide policy card.
- [ ] `product_detail.dart` — only render `_Trust` rows when the corresponding flag is true.

### Deploy

- [ ] Run migrations `002` + `003` on **mubbi.com.ng** before releasing API/Flutter changes.

---

## Suggested API field names (stable contract)

| Source | JSON key | Type |
|--------|----------|------|
| Business policies | `bizPolicies` | `string[]` |
| Product flags | `flagFastDelivery` | `bool` |
| Product flags | `flagAuthentic` | `bool` |
| Product flags | `flagVerified` | `bool` |

---

## Testing checklist (when wired end-to-end)

1. Seller adds 2 policies → buyer business About tab shows exactly those lines.
2. Seller disables a policy → it disappears on buyer app after refresh.
3. Seller enables only “Authentic” on a product → buyer product page shows one badge.
4. All flags off → no trust badge row (or hide section).
5. Large text preference — policy list still ellipsizes/wraps without overflow.
