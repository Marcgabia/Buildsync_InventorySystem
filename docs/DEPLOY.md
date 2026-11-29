# Deploy ng INV sa AWS EC2

| | |
|---|---|
| Server | EC2 `inv_server`, Ubuntu, t3.micro, Asia Pacific (Sydney) |
| Elastic IP | `52.62.182.195` |
| Frontend | http://52.62.182.195:5173 |
| API (`INV_API_URL`) | `http://52.62.182.195:8000/api/integration/v1` |
| Code sa server | `~/app` (git clone ng repo) |
| Sikreto | `~/app/.env` sa server lang (HUWAG i-commit) |

Pag-login sa server (PowerShell sa laptop):

```powershell
ssh -i $HOME\.ssh\inv_key.pem ubuntu@52.62.182.195
```

## Pag-update ng code

```bash
# sa laptop
git push

# sa server
cd ~/app
git pull
sudo docker compose up -d --build      # kusang nagma-migrate ang api
sudo docker compose ps                  # dapat 4 na Up
```

Kapag LIVE na (A2): bagong migration lang na nullable o may default, at mag-backup muna:

```bash
sudo docker compose exec -T db mysqldump -uapp_user -papp_password app_db > ~/backup-$(date +%F-%H%M).sql
```

**Huwag patakbuhin ang buong `db:seed`.** Ang `MasterDataSeeder` lang, at kung kailangan lang (ligtas itong ulitin, walang doble).

## Yugto 2: pagkonekta sa CRM, PROC at HR

1. Kunin sa bawat kagrupo (key sa pribadong mensahe): `CRM_API_URL` + `CRM_API_KEY`, `PROC_API_URL` + `PROC_API_KEY`, `HR_API_URL` + `HR_API_KEY`.
   Ang URL ay may `/api/integration/v1` na, hal. `http://13.250.10.20:8000/api/integration/v1`.
2. Sa server, i-edit ang `.env`:
   ```bash
   cd ~/app && nano .env
   ```
   Ilagay ang mga URL at key, tapos gawing `INTEGRATION_ENABLED=true`. I-save (Ctrl+O, Enter, Ctrl+X).
3. I-apply (binabasa lang ng containers ang `.env` kapag ginawa ulit):
   ```bash
   sudo docker compose up -d
   ```
4. Suriin ang koneksyon at mga key:
   ```bash
   sudo docker compose exec -T api php artisan integration:health
   ```
   Dapat `OK` ang Health at API key ng bawat system.
5. Kunin ang mga kopya (employees, branches, departments, suppliers, supplier products):
   ```bash
   sudo docker compose exec -T api php artisan integration:sync-masterdata
   ```
6. Tingnan ang **Settings → Integrations** sa frontend (Admin): dapat green ang bawat system.
7. End-to-end test (B10). Bahagi ng INV: A8 sa `docs/team/BAHAGI-A-INV.md`.

Ang sariling `INTEGRATION_API_KEY` ng INV (ibibigay sa grupo nang pribado):

```bash
grep ^INTEGRATION_API_KEY ~/app/.env
```

## Kapag may problema

```bash
sudo docker compose ps
sudo docker compose logs --tail=50 api
sudo docker compose logs --tail=50 scheduler
sudo docker compose exec -T api php artisan integration:process-outbox   # ipadala agad ang outbox
```
