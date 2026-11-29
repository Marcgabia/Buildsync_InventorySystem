# INV Integration API

Base URL: `http://<INV host>:8000/api/integration/v1` (this is the `INV_API_URL` used by the other systems)

- **Authentication:** header `X-API-KEY: <INV's INTEGRATION_API_KEY>`. A missing or wrong key returns `401`.
  The key is shared privately, never in documentation or code.
- **Response format:**
  - success: `{"success": true, "message": "...", "data": ...}`
  - error: `{"success": false, "message": "...", "errors": {...}}` (401 / 404 / 422)
- **Dates:** ISO 8601 with `+08:00`. **Money:** string with 2 decimals. **Quantity:** integer.
- **Lists (GET):** support `?updated_since=<ISO date>`, `?per_page=` (default 100, max 500) and `?page=`.
  Shape: `"data": {"items": [...], "meta": {"current_page":1,"last_page":1,"per_page":100,"total":9}}`
- **Business codes only** (sku, warehouse_code, branch_code, movement_number) are exchanged, never database ids.

| Method & path | Key | Used by |
|---|---|---|
| `GET /health` | no | everyone |
| `GET /products` | yes | CRM, PROC (F2) |
| `GET /warehouses` | yes | CRM, PROC (F2) |
| `GET /stock` | yes | CRM, PROC (F2) |
| `POST /stock-movements` | yes | CRM (F3), PROC (F5) |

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

> Encode `+08:00` as `%2B08:00` in query strings; a raw `+` is read as a space.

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

Filters: `?sku=`, `?branch_code=`, `?warehouse_code=` (can be combined).

```bash
curl -H "X-API-KEY: $INV_API_KEY" "http://localhost:8000/api/integration/v1/stock?sku=SKU-0001&branch_code=BR-001"
```

```json
{"success":true,"message":"OK","data":{"items":[
  {"sku":"SKU-0001","warehouse_code":"WH-001","branch_code":"BR-001","quantity":120,"updated_at":"2026-11-23T10:15:00+08:00"}
],"meta":{"current_page":1,"last_page":1,"per_page":100,"total":1}}}
```

## POST /stock-movements

| movement_type | Allowed source |
|---|---|
| `SALE_OUT` (decrease), `SALE_RETURN` (increase) | CRM only |
| `PURCHASE_IN` (increase), `SUPPLIER_RETURN_OUT` (decrease) | PROC only |

When `warehouse_code` is `null`, INV uses the **default warehouse of `branch_code`**.

```bash
curl -X POST http://localhost:8000/api/integration/v1/stock-movements \
  -H "X-API-KEY: $INV_API_KEY" -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"movement_type":"SALE_OUT","source_system":"CRM","reference_number":"TXN-20261123-000045",
       "branch_code":"BR-001","warehouse_code":null,"performed_by":"EMP-0003",
       "items":[{"sku":"SKU-0001","quantity":2}],"remarks":"Sale"}'
```

**201 – created:**
```json
{"success":true,"message":"Stock movement posted","data":{"movement_number":"SM-20261123-0007","status":"posted"}}
```

**200 – repeated `source_system` + `reference_number`** (no duplicate; the original movement number is returned):
```json
{"success":true,"message":"Already received (no duplicate)","data":{"movement_number":"SM-20261123-0007","status":"posted"}}
```

**422 – insufficient stock** (all-or-nothing: no item is changed):
```json
{"success":false,"message":"Insufficient stock","errors":{"items.0.quantity":["Only 1 left for SKU-0001 in WH-001"]}}
```

**Other 422 responses:**

| Case | `errors` |
|---|---|
| Unknown sku | `{"items.0.sku":["Unknown sku SKU-9999"]}` |
| Unknown branch | `{"branch_code":["Unknown branch_code BR-999"]}` |
| Unknown warehouse | `{"warehouse_code":["Unknown warehouse_code WH-999"]}` |
| Warehouse not in that branch | `{"warehouse_code":["WH-002 does not belong to BR-001"]}` |
| Quantity not an integer ≥ 1 | `{"items.0.quantity":["The items.0.quantity field must be at least 1."]}` |
| Type not allowed for the source (e.g. CRM + PURCHASE_IN) | `{"movement_type":["PURCHASE_IN is not allowed for source_system CRM"]}` |

---

## Outgoing calls (sent through the outbox)

### F4 – POST {PROC}/purchase-requests

When stock of a SKU in a warehouse drops to **≤ reorder_level** after a decrease and there is no open alert yet,
INV creates a `low_stock_alerts` row (`LSA-YYYYMMDD-0001`) and queues:

```json
{"source_system":"INV","reference_number":"LSA-20261123-0001","branch_code":"BR-001",
 "requested_by":"EMP-0007","needed_by":"2026-11-26",
 "items":[{"sku":"SKU-0050","quantity":50,"reason":"Below reorder level"}]}
```

- `quantity` = the product's `reorder_quantity`
- `needed_by` = today + `lead_time_days` of the preferred supplier (today + 7 days if unknown)
- `requested_by` = an active employee of DEP-005 (Warehouse) in that branch, or `null`
- Expected PROC response: `{"success":true,"data":{"pr_number":"PR-20261123-0003","status":"Pending"}}`; the `pr_number` is stored on the alert.
- When stock rises above `reorder_level` again, the alert is closed.

### Outbox and retries

- `php artisan integration:process-outbox` runs every minute from the scheduler. Nothing is sent while `INTEGRATION_ENABLED=false`.
- On failure: `attempts + 1`, retried after 1, 2, 4 and 8 minutes; after 5 attempts the row is `failed`.
- A `422` response fails immediately. Failed rows can be retried from **Settings → Integrations** (Admin).

### Master data pulled by INV

`php artisan integration:sync-masterdata` (every 15 minutes) uses `updated_since` and reads every page:

| Owner | Endpoints | Stored in |
|---|---|---|
| HR | `GET /employees`, `/branches`, `/departments` | `employees`, `branches`, `departments`; updates `users.can_login` and revokes tokens when false |
| PROC | `GET /suppliers`, `/supplier-products` | `suppliers`, `supplier_products`; updates `products.preferred_supplier_code` |
