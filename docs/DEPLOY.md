# Deployment (AWS EC2)

| | |
|---|---|
| Server | EC2 `inv_server`, Ubuntu, t3.micro, Asia Pacific (Sydney) |
| Elastic IP | `52.62.182.195` |
| Frontend | http://52.62.182.195:5173 |
| API (`INV_API_URL`) | `http://52.62.182.195:8000/api/integration/v1` |
| Code on server | `~/app` (clone of this repository) |
| Secrets | `~/app/.env` on the server only (never committed) |

Connect to the server (PowerShell):

```powershell
ssh -i $HOME\.ssh\inv_key.pem ubuntu@52.62.182.195
```

## Updating the application

```bash
# on your machine
git push

# on the server
cd ~/app
git pull
sudo docker compose up -d --build      # the api container runs migrations on start
sudo docker compose ps                  # all 4 services should be Up
```

Rules for the live database:

- Schema changes are new migrations with nullable columns or defaults.
- Back up before migrating:
  ```bash
  sudo docker compose exec -T db mysqldump -uapp_user -papp_password app_db > ~/backup-$(date +%F-%H%M).sql
  ```
- Never run the full `db:seed`. Only `MasterDataSeeder`, and only when needed (it is safe to re-run).

## Phase 2: connecting CRM, PROC and HR

1. Collect each system's URL and key (keys are shared privately): `CRM_API_URL` + `CRM_API_KEY`, `PROC_API_URL` + `PROC_API_KEY`, `HR_API_URL` + `HR_API_KEY`.
   URLs already end in `/api/integration/v1`, e.g. `http://13.211.38.234:8000/api/integration/v1`.
2. Set the URLs in `~/app/.env`, then store each key with the helper script (input is hidden):
   ```bash
   ~/set-key.sh PROC      # or CRM, HR
   ```
3. Set `INTEGRATION_ENABLED=true` in `~/app/.env` and apply it:
   ```bash
   sudo docker compose up -d
   ```
4. Check connectivity and keys:
   ```bash
   sudo docker compose exec -T api php artisan integration:health
   ```
5. Pull master data:
   ```bash
   sudo docker compose exec -T api php artisan integration:sync-masterdata
   ```
6. Open **Settings → Integrations** in the frontend (Admin) and confirm every system is green.
7. Run the group's end-to-end test.

INV's own key, to share privately with the group:

```bash
grep ^INTEGRATION_API_KEY ~/app/.env
```

## Troubleshooting

```bash
sudo docker compose ps
sudo docker compose logs --tail=50 api
sudo docker compose logs --tail=50 scheduler
sudo docker compose exec -T api php artisan integration:process-outbox   # send the outbox now
```
