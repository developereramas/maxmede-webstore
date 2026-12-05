# Deploy VPS (Docker + traefik)

Dipakai di VPS Hostinger: folder `/docker/maxmede`, kontainer `maxmede-app` (PHP 8.4-FPM + nginx + scheduler).

- `maxmede.com` / `www` → webstore React (`frontend/dist` di-mount ke `/var/www/frontend`)
- `admin.maxmede.com` → Laravel (`backend` di-mount ke `/var/www/backend`)
- HTTPS otomatis oleh traefik (Let's Encrypt), lihat label di `docker-compose.yml`
- Database: MariaDB di host (`127.0.0.1:3306`), `.env` produksi memakai `DB_TIMEZONE=+07:00`

Build frontend untuk produksi:

```bash
VITE_BASE_PATH=/ VITE_API_URL=https://admin.maxmede.com/api/v1 npm run build
```

Setelah memperbarui kode backend:

```bash
docker exec -u www-data maxmede-app sh -c "php artisan migrate --force && php artisan config:cache && php artisan route:cache && php artisan view:cache"
```
