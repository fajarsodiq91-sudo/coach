# Deployment

Production: https://alfajarlogic.com/gym/

## Alur deploy

1. Push ke branch `main` di GitHub.
2. GitHub mengirim webhook (push event) ke `https://alfajarlogic.com/gym/deploy.php`.
3. `deploy.php` memverifikasi signature (HMAC SHA-256, secret di `config.php` → `DEPLOY_SECRET`),
   lalu menjalankan `git fetch` + `git reset --hard origin/main` di server.
4. `config.php` tidak pernah ikut ter-overwrite karena file itu di-gitignore (tidak dilacak git).

## File yang sengaja tidak masuk git

- `config.php` — kredensial DB, PIN aplikasi, dan `DEPLOY_SECRET` (lihat `config.example.php` sebagai template)
- `deploy.log` — log hasil tiap deploy, dibuat otomatis oleh `deploy.php`

## Debugging

- Cek GitHub → repo → Settings → Webhooks → klik webhook → tab "Recent Deliveries" untuk lihat response tiap percobaan.
- Atau SSH ke server: `cat /path/ke/gym/deploy.log` untuk lihat histori output `git fetch`/`git reset`.
