# INV – Integration API (Inventory, Member 3)

Base URL: `http://<INV host>:8000/api/integration/v1`  (ito ang `INV_API_URL` ng ibang system)

- **Security:** header na `X-API-KEY: <INTEGRATION_API_KEY ng INV>`. Walang key o mali ang key → `401`.
  Ang key ay ibinibigay sa pribadong mensahe, hindi sa docs.
- **Format ng sagot (B5):**
  - ok: `{"success": true, "message": "...", "data": ...}`
  - error: `{"success": false, "message": "...", "errors": {...}}` (401 / 404 / 422)
- **Petsa:** ISO 8601 na may `+08:00`. **Pera:** string na 2 decimals. **Quantity:** integer.
- **Listahan (GET):** `?updated_since=<ISO date>` at `?per_page=` (default 100, max 500), `?page=`.
  Sagot: `"data": {"items": [...], "meta": {"current_page":1,"last_page":1,"per_page":100,"total":9}}`
- **Ang code lang ang ipinapasa** (sku, warehouse_code, branch_code, movement_number), hindi kailanman ang database id.

| Method & path | Key? | Para kanino |
|---|---|---|
| `GET /health` | wala | lahat |
| `GET /products` | oo | CRM, PROC (F2) |
| `GET /warehouses` | oo | CRM, PROC (F2) |
| `GET /stock` | oo | CRM, PROC (F2) |
| `POST /stock-movements` | oo | CRM (F3), PROC (F5) |

---

## GET /health

```bash
curl http://localhost:8000/api/integration/v1/health
```

```json
{"success":true,"system":"INV","version":"v1","time":"2026-11-26T10:15:00+08:00"}
```

## GET /products

```bash
curl -H "X-API-KEY: $INV_API_KEY" "http://localhost:8000/api/integration/v1/products?per_page=2&updated_since=2026-11-23T00:00:00%2B08:00"
```

```json
{
  "success": true,
  "message": "OK",
  "data": {
    "items": [
      {"sku":"SKU-0001","name":"Rice 5kg","category":"Grocery","unit":"bag","price":"320.00","cost":"270.00",
       "reorder_level":10,"reorder_quantity":50,"preferred_supplier_code":"SUP-0001","status":"Active",
       "updated_at":"2026-11-23T09:00:00+08:00"}
    ],
    "meta": {"current_page":1,"last_page":8,"per_page":2,"total":15}
  }
}
```

> Tip: sa `updated_since`, gawing `%2B08:00` ang `+08:00` sa URL (kasi ang `+` ay nagiging space).

## GET /warehouses

```bash
curl -H "X-API-KEY: $INV_API_KEY" http://localhost:8000/api/integration/v1/warehouses
```

```json
{"success":true,"message":"OK","data":{"items":[
  {"warehouse_code":"WH-001","name":"Main Warehouse","branch_code":"BR-001","is_default":true,"status":"Active","updated_at":"2026-11-23T09:00:00+08:00"}
],"meta":{"current_page":1,"last_page":1,"per_page":100,"total":3}}}
```

## GET /stock

Filter: `?sku=`, `?branch_code=`, `?warehouse_code=` (puwedeng pagsamahin).

```bash
curl -H "X-API-KEY: $INV_API_KEY" "http://localhost:8000/api/integration/v1/stock?sku=SKU-0001&branch_code=BR-001"
```

```json
{"success":true,"message":"OK","data":{"items":[
  {"sku":"SKU-0001","warehouse_code":"WH-001","branch_code":"BR-001","quantity":120,"updated_at":"2026-11-23T10:15:00+08:00"}
],"meta":{"current_page":1,"last_page":1,"per_page":100,"total":1}}}
```

## POST /stock-movements

| movement_type | Galing |
|---|---|
| `SALE_OUT` (bawas), `SALE_RETURN` (dagdag) | CRM lang |
| `PURCHASE_IN` (dagdag), `SUPPLIER_RETURN_OUT` (bawas) | PROC lang |

Kapag `null` ang `warehouse_code`, ang **default warehouse ng `branch_code`** ang gagamitin.

```bash
curl -X POST http://localhost:8000/api/integration/v1/stock-movements \
  -H "X-API-KEY: $INV_API_KEY" -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"movement_type":"SALE_OUT","source_system":"CRM","reference_number":"TXN-20261123-000045",
       "branch_code":"BR-001","warehouse_code":null,"performed_by":"EMP-0003",
       "items":[{"sku":"SKU-0001","quantity":2}],"remarks":"Sale"}'
```

**201 – bago:**
```json
{"success":true,"message":"Stock movement posted","data":{"movement_number":"SM-20261123-0007","status":"posted"}}
```

**200 – inulit ang parehong `source_system` + `reference_number`** (walang doble, ibinabalik ang dating numero):
```json
{"success":true,"message":"Already received (no duplicate)","data":{"movement_number":"SM-20261123-0007","status":"posted"}}
```

**422 – kulang ang stock** (all-or-nothing: walang nabago kahit sa ibang items):
```json
{"success":false,"message":"Insufficient stock","errors":{"items.0.quantity":["Only 1 left for SKU-0001 in WH-001"]}}
```

**Iba pang 422:**

| Kaso | Halimbawang `errors` |
|---|---|
| Hindi kilalang sku | `{"items.0.sku":["Unknown sku SKU-9999"]}` |
| Hindi kilalang branch | `{"branch_code":["Unknown branch_code BR-999"]}` |
| Hindi kilalang warehouse | `{"warehouse_code":["Unknown warehouse_code WH-999"]}` |
| Warehouse na hindi sa branch na iyon | `{"warehouse_code":["WH-002 does not belong to BR-001"]}` |
| quantity na hindi integer ≥ 1 | `{"items.0.quantity":["The items.0.quantity field must be at least 1."]}` |
| Hindi bagay ang type sa source (hal. CRM + PURCHASE_IN) | `{"movement_type":["PURCHASE_IN is not allowed for source_system CRM"]}` |

---

## Ang tinatawag ng INV (palabas, dumadaan sa outbox)

### F4 – POST {PROC}/purchase-requests

Kapag ang stock ng isang SKU sa isang warehouse ay **≤ reorder_level** pagkatapos ng bawas, at wala pang `Open` na alert:
gagawa ang INV ng `low_stock_alerts` row (`LSA-YYYYMMDD-0001`) at maglalagay sa outbox ng:

```json
{"source_system":"INV","reference_number":"LSA-20261123-0001","branch_code":"BR-001",
 "requested_by":"EMP-0007","needed_by":"2026-11-26",
 "items":[{"sku":"SKU-0050","quantity":50,"reason":"Below reorder level"}]}
```

- `quantity` = `reorder_quantity` ng product
- `needed_by` = ngayon + `lead_time_days` ng preferred supplier (o + 7 araw kung wala)
- `requested_by` = Active na empleyado sa DEP-005 (Warehouse) ng branch, o `null`
- Inaasahang sagot ng PROC: `{"success":true,"data":{"pr_number":"PR-20261123-0003","status":"Pending"}}` → ise-save ang `pr_number` sa alert.
- Kapag tumaas ulit ang stock sa itaas ng `reorder_level`, magiging `Closed` ang alert.

### Outbox at retry (B7)

- `php artisan integration:process-outbox` (bawat minuto sa scheduler). Walang ipinapadala kapag `INTEGRATION_ENABLED=false`.
- Kapag nag-fail: `attempts + 1`, susubukan ulit pagkatapos ng 1, 2, 4, 8 minuto; pagdating ng 5 attempts → `failed`.
- `422` na sagot → `failed` agad. May **Retry** button sa *Settings · Integrations* (Admin).

### Mga kopya na kinukuha ng INV (Yugto 2)

`php artisan integration:sync-masterdata` (bawat 15 minuto), gamit ang `updated_since`, lahat ng page:

| Galing | Endpoint | Saan napupunta |
|---|---|---|
| HR | `GET /employees`, `/branches`, `/departments` | `employees`, `branches`, `departments`; ina-update ang `users` (can_login; buburahin ang tokens kapag false) |
| PROC | `GET /suppliers`, `/supplier-products` | `suppliers`, `supplier_products`; ina-update ang `products.preferred_supplier_code` |
