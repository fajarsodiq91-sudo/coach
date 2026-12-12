# Deployment

Production: https://alfajarlogic.com/gym/
Server: Hostinger shared hosting (u627878615), path `/home/u627878615/domains/alfajarlogic.com/public_html/public/gym`

## Alur deploy

1. Push ke branch `main` di GitHub.
2. GitHub Actions (`.github/workflows/deploy.yml`) otomatis jalan: SSH ke server
   (pakai key di secret `SSH_PRIVATE_KEY`), lalu `git fetch` + `git reset --hard origin/main`
   di folder `gym`.
3. `config.php` tidak pernah ikut ter-overwrite karena file itu di-gitignore (tidak dilacak git).

> Catatan: pendekatan awal pakai webhook PHP (`deploy.php`) yang menjalankan `git pull`
> lewat `shell_exec`. Ternyata hosting ini men-disable `shell_exec`/`exec`/`proc_open`
> (kebijakan keamanan shared hosting), jadi pendekatan itu tidak bisa jalan dan diganti
> dengan GitHub Actions + SSH di atas.

## File yang sengaja tidak masuk git

- `config.php` — kredensial DB & PIN aplikasi (lihat `config.example.php` sebagai template)

## Debugging

- Cek GitHub → repo → Actions tab → klik run terakhir untuk lihat log SSH & output git
  (fetch/reset) lengkap, termasuk kalau ada error koneksi SSH.
