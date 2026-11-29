# BAHAGI A – ANG INV SYSTEM (Inventory, Member 3)

## A1. Ang sitwasyon

- Ikaw ang may-ari ng mga ito:
  - **products** (SKU-0001)
  - **warehouses** (WH-001)
  - ang **stock** bawat warehouse
  - **stock movements** (SM-)
  - **low-stock alerts** (LSA-)
- Ang INV ang "official na bilang" ng stock. Sa Phase 2, magiging kopya na lang ng products mo ang products sa CRM at PROC.
- Hindi pa alam kung gaano na kalayo ang system. Aalamin muna ito ni Claude sa unang sagot (framework, database, Docker).
- Target na stack: Laravel 12 API + React (Vite) frontend + MySQL, naka-Docker. Gamitin ang Docker files sa `CRM-docker-template.zip` galing kay Ralph.
- Mga module:
  - Products
  - Warehouses
  - Stock levels
  - Stock movements (history)
  - Adjustments at transfers
  - Low-stock alerts
  - Integrations page
- Mga role: **Admin**, **Manager** at **Inventory Clerk**.
- Mga kopya (read-only):
  - Galing HR: employees, branches, departments.
  - Galing PROC: suppliers at supplier products.

## A2. Mga patakaran sa kaligtasan

- Gumamit ng Git mula ngayon. Mag-commit pagkatapos ng bawat hakbang na gumagana. Huwag i-commit ang `.env`.
- Ang ID ng database ay hindi kailanman ipinapasa sa ibang system. Code lang (B4).
- **Hindi kailanman direktang ine-edit ang stock.** Laging may stock movement:
  - bawat pagbabago ng `stocks.quantity` ay may kasamang `stock_movements` row;
  - ginagawa ang dalawa sa iisang transaction.
  Dahil dito, laging tugma ang history at ang bilang.
- Ang mga kopya (employees, branches, departments, suppliers, supplier products) ay hindi puwedeng i-edit sa INV.
- **Kapag LIVE na sa AWS:**
  - Lahat ng database change ay bagong migration at nullable (o may default).
  - Huwag patakbuhin ang buong `db:seed`.
  - Mag-backup muna gamit ang `mysqldump` bago mag-migrate.

## A3. Mga table

Lahat ng `*_number` at `*_code` ay unique. Ang mga numero ay `PREFIX-YYYYMMDD-0001`, at nagsisimula ulit sa 0001 bawat araw. Gumawa ng numero sa loob ng database transaction para walang doble.

**Sariling data (ikaw ang may-ari):**

| Table | Mga column |
|---|---|
| products | sku, name, category, unit, price, cost, reorder_level, reorder_quantity, preferred_supplier_code nullable, status (Active/Inactive), timestamps |
| warehouses | warehouse_code, name, branch_code, is_default (isa lang na default bawat branch), status, timestamps |
| stocks | sku, warehouse_code, quantity (integer, hindi puwedeng negative), timestamps. Unique: (sku, warehouse_code) |
| stock_movements | movement_number, movement_type, source_system, reference_number, branch_code, warehouse_code, performed_by nullable, remarks nullable, status (posted), timestamps. Unique: (source_system, reference_number) |
| stock_movement_items | stock_movement_id, sku, quantity (laging positibo; ang movement_type ang nagsasabi kung dagdag o bawas), quantity_before, quantity_after |
| low_stock_alerts | alert_number, sku, warehouse_code, branch_code, quantity_at_alert, reorder_level, status (Open / Closed), pr_number nullable (sagot ng PROC), closed_at nullable, timestamps |

**Mga movement type:**
- **Galing sa API:**
  - `SALE_OUT` at `SALE_RETURN` (CRM lang)
  - `PURCHASE_IN` at `SUPPLIER_RETURN_OUT` (PROC lang)
- **Sa loob lang ng INV:** `OPENING_BALANCE`, `ADJUSTMENT_IN`, `ADJUSTMENT_OUT`, `TRANSFER_OUT` at `TRANSFER_IN`. Gamitin ang `source_system = INV`, at ang sariling numero bilang `reference_number`.

**Mga kopya:**

| Table | Mga column |
|---|---|
| employees | employee_no, first_name, last_name, email, branch_code, department_code, position, employment_status, can_login, source_updated_at |
| branches | branch_code, name, city, status, source_updated_at |
| departments | department_code, name, status, source_updated_at |
| suppliers | supplier_code, name, contact_person, email, phone, status, source_updated_at |
| supplier_products | supplier_code, sku, unit_cost, lead_time_days, is_preferred, source_updated_at. Unique: (supplier_code, sku) |

**Sa users at integration:**
- Sa `users`, idagdag ang `employee_no` (unique, nullable), `employment_status` (nullable) at `can_login` (boolean, default true).
- Gumawa rin ng `integration_logs` at `integration_outbox` (B7).

**Sample data (MasterDataSeeder):**
- Gamitin ang mga CSV na ito mula sa Bahagi C: `products.csv`, `warehouses.csv`, `initial_stock.csv`, `branches.csv`, `departments.csv`, `employees.csv`, `suppliers.csv` at `supplier_products.csv`.
- Ang `initial_stock.csv` ay ipinapasok bilang `OPENING_BALANCE` movement. Ang reference ay `OPEN-<sku>-<warehouse_code>`, kaya hindi ito madodoble kapag inulit ang seeder.
- Gumawa ng user account para sa EMP-0001 (Admin), EMP-0002 (Manager) at EMP-0007 (Inventory Clerk), na may default na password para sa local.

## A4. Mga feature

**Pagproseso ng stock movement (ang puso ng INV)**

Isang function/service ang ginagamit ng API at ng sariling screens, ang `StockMovementService::post(...)`. Sa iisang database transaction:
1. Kung `null` ang `warehouse_code`, gamitin ang default warehouse ng `branch_code`.
2. I-lock ang mga `stocks` row (`lockForUpdate()`) para hindi magulo kapag sabay-sabay ang benta.
3. Para sa `*_OUT`: kapag kulang ang stock ng **kahit isang** item, walang babaguhin at 422 ang sagot (format sa B9). All-or-nothing.
4. I-update ang `stocks`, at isulat ang `stock_movements` at `stock_movement_items` (may `quantity_before` at `quantity_after`).
5. Gawin ang low-stock check (sa ibaba).

**F4 – Low-stock → PROC**
- Pagkatapos ng bawat bawas, sa **parehong transaction**: kapag ang stock ng SKU sa warehouse na iyon ay **≤ reorder_level**, at wala pang `Open` na alert para sa SKU + warehouse na iyon:
  - gumawa ng `low_stock_alerts` row;
  - tawagin ang `Outbox::push('PROC','POST','/purchase-requests', ...)`:
    ```json
    {"source_system":"INV","reference_number":"LSA-20261123-0001","branch_code":"BR-001",
     "requested_by":"EMP-0007","needed_by":"2026-11-26",
     "items":[{"sku":"SKU-0050","quantity":50,"reason":"Below reorder level"}]}
    ```
- Paano kunin ang mga value:
  - `quantity` = `reorder_quantity` ng product.
  - `needed_by` = ngayon + `lead_time_days` ng preferred supplier (galing sa kopya ng supplier_products). Kung wala, ngayon + 7 araw.
  - `requested_by` = isang Active na empleyado sa DEP-005 (Warehouse) ng branch na iyon. Kung wala, `null`.
- Kapag 2xx ang sagot ng PROC, i-save ang `pr_number` sa alert.
- Kapag tumaas ulit ang stock sa itaas ng `reorder_level` (hal. dahil sa `PURCHASE_IN`), gawing `Closed` ang alert. Sa susunod na pagbaba, gagawa ulit ng bagong alert.

**Mga screen**
- **Products:** listahan at edit, kasama ang `reorder_level` at `reorder_quantity`. Ang `preferred_supplier_code` ay galing sa kopya ng supplier_products.
- **Warehouses:** listahan at edit.
- **Stock:** bawat SKU, bawat warehouse.
- **Movement history:** may filter na movement_type, source_system, reference_number at petsa.
- **Adjustment at transfer:** may form, at dumadaan sa parehong service.
- **Low-stock alerts:** may `pr_number` at status.

**Pag-login at HR status (F1)**
- Sa login, tanggihan ang user kung `can_login = false`.
- Kapag na-sync at naging false ang `can_login`, burahin ang mga Sanctum token ng user na iyon.
- Huwag gumawa ng bagong user nang awtomatiko.

**Integrations page (Settings, Admin lang)**
- Health ng bawat system (green/red).
- Outbox na may filter na status at "Retry" button.
- Ang huling 100 na integration logs.

**Tests (PHPUnit / Pest)**
- API key (401) at `/health`.
- `SALE_OUT`:
  - binabawasan ang stock;
  - 422 kapag kulang, at walang nabago kahit sa ibang items;
  - 200 at walang doble kapag inulit.
- `warehouse_code = null` → ginagamit ang default warehouse ng branch.
- Mali ang movement type para sa source (hal. CRM na nagpadala ng `PURCHASE_IN`) → 422.
- Low-stock:
  - isang alert lang at isang outbox row, kahit ilang beses bumaba;
  - na-close ang alert pagkatapos ng `PURCHASE_IN`.
- `ProcessOutbox` gamit ang `Http::fake()`: 2xx → sent; 500 → retry; 422 → failed agad.
- `GET /products`: format ng listahan at `updated_since`.

**docs/INTEGRATION.md**: listahan ng endpoints mo, may sample na request at response.

## A5. Mga endpoint na ibibigay ng INV (/api/integration/v1)

| Method & path | Laman |
|---|---|
| GET /health | `{"success":true,"system":"INV","version":"v1","time":"..."}` (walang key) |
| GET /products | Listahan (B5 format, may `updated_since` at `per_page`). Fields sa B9 |
| GET /warehouses | Listahan: warehouse_code, name, branch_code, is_default (boolean), status, updated_at |
| GET /stock | Puwedeng i-filter ng `?sku=`, `?branch_code=` at `?warehouse_code=`. Bawat item: sku, warehouse_code, branch_code, quantity, updated_at |
| POST /stock-movements | Body at sagot sa B9. **201** `{"movement_number":"SM-...","status":"posted"}` kapag bago. **200** kapag inulit ang parehong source_system + reference_number (ibalik ang dating movement_number). 422 kapag: kulang ang stock, hindi kilala ang sku, branch_code o warehouse_code, hindi integer na ≥ 1 ang quantity, o hindi bagay ang movement_type sa source_system |

## A6. Mga kopya na kukunin ng INV (Yugto 2, gamit ang integration:sync-masterdata)

- **Galing HR:**
  - `GET /employees`, `GET /branches` at `GET /departments`, i-upsert gamit ang code.
  - I-update ang `users` na may parehong `employee_no`. Kapag naging false ang `can_login`, burahin ang tokens.
- **Galing PROC:**
  - `GET /suppliers` at `GET /supplier-products`.
  - Pagkatapos, i-update ang `products.preferred_supplier_code` ayon sa `is_preferred = true`. Ito lang ang field ng products na galing sa iba.
- Gamitin ang `updated_since` = ang pinakabagong `source_updated_at` na hawak mo na. Basahin ang lahat ng page.

## A7. Pagkakasunod-sunod ng gagawin (isa-isa)

1. Kunin kay Ralph ang `CRM-docker-template.zip`. Kung hindi Laravel ang system mo, ilipat muna ang logic at database design sa Laravel 12.
2. Siguraduhing naka-Git ang project. Ilagay ang Docker files at patakbuhin sa local (`docker compose up -d --build`). Dapat 4 na service ang `Up`.
3. Idagdag ang mga variable sa B6 sa `.env` at `.env.example` (`SYSTEM_CODE=INV`), at gawin ang `config/integration.php`.
4. Migrations ng `integration_logs` at `integration_outbox`.
5. Middleware, response helper at ang `/health` route. I-test gamit ang curl.
6. Migrations ng sariling tables at mga kopya (A3), tapos ang MasterDataSeeder at mga CSV (kasama ang `OPENING_BALANCE`).
7. Ang `StockMovementService` at ang mga screen (products, warehouses, stock, history, adjustment at transfer).
8. Endpoints: `/products`, `/warehouses`, `/stock` at `/stock-movements`. I-test gamit ang Postman na may `X-API-KEY`:
   - `SALE_OUT` na sobra sa stock → 422;
   - pag-ulit ng parehong POST → 200 at walang doble.
9. IntegrationClient, Outbox, ProcessOutbox at ang scheduler service.
10. F4: low-stock alert → purchase request papunta sa outbox. I-check na `pending` ito kapag `INTEGRATION_ENABLED=false`.
11. Login check gamit ang `can_login`.
12. Integrations page sa Settings.
13. Tests at `docs/INTEGRATION.md`.
14. Deploy sa AWS EC2 na may Elastic IP:
    - Ilagay ang `PUBLIC_HOST=<Elastic IP>` sa `~/app/.env` bago mag-build.
    - Buksan ang port 5173 at 8000 sa security group.
    - Sa unang deploy, patakbuhin ang `php artisan db:seed --class=MasterDataSeeder`.
    - Kung maliit ang server (t2/t3.micro), maglagay muna ng 2 GB swap.
    - Ibigay sa grupo ang `INV_API_URL`. Ang key ay ibigay sa pribadong mensahe.

## A8. Sa end-to-end test (B10), ito ang bahagi mo

- **Hakbang 2:** mag-add ng SKU-0050, stock 12 sa WH-001, reorder level 10.
- **Hakbang 3:** benta ng 3 galing CRM → 9.
- **Hakbang 4:** 9 ≤ 10 → may alert at PR papunta sa PROC.
- **Hakbang 5:** `PURCHASE_IN` 20 → 29, at na-close ang alert.
- **Hakbang 7:** `SALE_RETURN` 3 → 32.
- **Hakbang 10:** habang naka-stop ang INV, naiipon sa outbox ng CRM ang benta. Pagbalik mo, dapat dumating ito nang isang beses lang.
