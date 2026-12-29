# Loker Hunter

Loker Hunter adalah asisten penemuan dan analisis lowongan kerja pribadi:
mengumpulkan lowongan dari halaman karier perusahaan, menilai kecocokannya
dengan profil pemilik, menampilkannya di web, dan mengirim notifikasi email.
Requirement dan desain lengkap ada di `docs/srs.md` (v2.1) dan `docs/sdd.md`
(v0.14).

> [!NOTE]
> Repositori ini baru memuat fondasi aplikasi dan lingkungan dev: autentikasi
> Fortify, Inertia + React + TypeScript + MUI, HTTPS lokal Caddy, Mailpit,
> endpoint `/health`, serta tooling test/lint. Collector, pipeline lowongan, dan
> notifier belum diimplementasikan.

## Prasyarat

- WSL2 Ubuntu 24.04 (repo di filesystem Linux, misalnya `~/loker-hunter`).
- Docker Engine di WSL atau Docker Desktop dengan integrasi WSL.
- Git di WSL dan browser di Windows (VS Code Remote WSL opsional).
- PHP, Composer, Node, dan pnpm tidak dipasang di host; semuanya berjalan di
  container.

## Clone sampai aplikasi berjalan

1. Clone repo dan salin konfigurasi environment dev:

    ```bash
    git clone https://github.com/teggar4ar/loker-hunter.git ~/loker-hunter
    cd ~/loker-hunter
    cp .env.example .env
    chmod 600 .env
    ```

    `.env` sudah berisi default dev: `APP_URL=https://localhost`,
    `DB_HOST=db`, `MAIL_HOST=mailpit`, `SESSION_SECURE_COOKIE=true`.

2. Build image dev dan jalankan database:

    ```bash
    docker compose build
    docker compose up -d --wait db
    ```

3. Pasang dependency dan siapkan aplikasi di dalam container `web`. Script
   `composer setup` menjalankan `composer install`, `pnpm install`, membuat
   `APP_KEY`, migrasi database, dan build aset:

    ```bash
    docker compose run --rm --no-deps -T web composer setup
    ```

4. Jalankan seluruh stack dev:

    ```bash
    docker compose up -d
    ```

    Perintah ini menunggu `db` dan `web` sehat (lewat `/health`) sebelum
    menjalankan Caddy. Cek status container dengan `docker compose ps`.

5. Trust root CA Caddy dev (lihat bagian berikut), lalu buka
   `https://localhost` di browser. Halaman login ada di `https://localhost/login`.

    Saat start pertama tanpa akun, container `web` mencetak kode setup ke log.
    Ambil kode itu, lalu buka `https://localhost/setup` untuk membuat akun
    pertama:

    ```bash
    docker compose logs web | grep 'Kode setup'
    ```

    Bila perlu kode baru (misalnya kode lama hilang), jalankan
    `docker compose run --rm --no-deps -T web php artisan setup-code:issue`;
    kode lama akan dibatalkan. Perintah ini menolak bila akun sudah ada.

### HTTPS lokal dan trust root CA Caddy dev

Caddy dev memakai `tls internal` untuk `https://localhost`. Root CA dibuat sekali
di volume `caddy_data` dan perlu di-trust sekali di host.

1. Ekspor root CA Caddy dev ke repo (berkas ini gitignored):

    ```bash
    docker compose cp caddy:/data/caddy/pki/authorities/local/root.crt ./caddy-root.crt
    ```

2. Trust root CA di WSL Ubuntu:

    ```bash
    sudo cp caddy-root.crt /usr/local/share/ca-certificates/caddy-local-root.crt
    sudo update-ca-certificates
    ```

3. Trust root CA di Windows (CurrentUser Root, tanpa admin). Jalankan di
   PowerShell dengan path UNC repo WSL (ganti `<user>`):

    ```powershell
    certutil -user -addstore Root \\wsl.localhost\Ubuntu\home\<user>\loker-hunter\caddy-root.crt
    ```

4. Verifikasi dari WSL dan browser Windows:

    ```bash
    curl -I https://localhost
    curl -sS -D - -o /dev/null https://localhost/login | grep -i set-cookie
    ```

    Keluaran `set-cookie` sesi harus memuat `secure; httponly; samesite=lax`.
    Buka `https://localhost` di browser tanpa peringatan sertifikat. Chrome dan
    Edge memakai trust store Windows; Firefox memakai trust store sendiri bila
    tidak dikonfigurasi memakai Windows.

Bila volume `caddy_data` dihapus, root CA dibuat ulang. Ekspor dan trust ulang
root CA yang baru.

## Layanan dev

| Service               | Alamat                  | Kegunaan                                                        |
| --------------------- | ----------------------- | --------------------------------------------------------------- |
| `caddy`               | `https://localhost`     | Satu-satunya pintu masuk HTTPS lokal (port host 80/443)         |
| `web`                 | internal `web:9000`     | PHP-FPM + Laravel                                               |
| `vite`                | `http://localhost:5173` | Dev server aset frontend (port `127.0.0.1:5173`)                |
| `mailpit`             | `http://127.0.0.1:8025` | Kotak masuk email dev; aplikasi mengirim SMTP ke `mailpit:2525` |
| `db`                  | internal `db:3306`      | MySQL; port tidak dipublikasikan ke host                        |
| `worker`, `collector` | —                       | Worker antrean (`queue:work`)                                   |

Endpoint pemeriksaan kesehatan publik: `curl https://localhost/health`
mengembalikan `ok` saat database terjangkau atau `gagal` saat tidak.

## Menjalankan script

Jalankan script dari root repo lewat container `web`:

| Perintah                                                     | Kegunaan                                                           |
| ------------------------------------------------------------ | ------------------------------------------------------------------ |
| `docker compose run --rm --no-deps -T web composer test`     | Gate backend: Pint, PHPStan level max, Pest                        |
| `docker compose run --rm --no-deps -T web composer lint`     | Cek format PHP (Pint)                                              |
| `docker compose run --rm --no-deps -T web composer fix`      | Rapikan format PHP                                                 |
| `docker compose run --rm --no-deps -T web composer dev`      | Jalankan server dev, queue, log, dan Vite                          |
| `docker compose run --rm --no-deps -T web pnpm dev`          | Jalankan dev server Vite (`vp dev`, biasanya lewat service `vite`) |
| `docker compose run --rm --no-deps -T web pnpm lint`         | Cek ESLint + Prettier                                              |
| `docker compose run --rm --no-deps -T web pnpm fix`          | Rapikan ESLint + Prettier                                          |
| `docker compose run --rm --no-deps -T web pnpm typecheck`    | Cek tipe TypeScript (`tsc --noEmit`)                               |
| `docker compose run --rm --no-deps -T web pnpm test`         | Jalankan Vitest                                                    |
| `docker compose run --rm --no-deps -T web pnpm build`        | Build aset produksi                                                |
| `docker compose run --rm --no-deps -T web composer ci:check` | Gate lengkap: lint, typecheck, test, build frontend + gate backend |

Tes Pest terfokus, misalnya:

```bash
docker compose run --rm --no-deps -T web php artisan test tests/Feature/HealthTest.php
```

## Menghentikan dan mereset

```bash
docker compose down
```

`docker compose down -v` juga menghapus volume `db_data` dan `caddy_data`.
Setelah itu siapkan ulang database dan stack:

```bash
docker compose up -d --wait db
docker compose run --rm --no-deps -T web php artisan migrate --force
docker compose up -d
```

Root CA Caddy dibuat ulang, jadi ekspor dan trust ulang `caddy-root.crt` yang
baru.

## Deploy produksi

Produksi hanya memakai `compose.yaml`; `compose.override.yaml` tidak boleh ikut
termuat karena berisi bind mount source, Vite, Mailpit, dan Caddy dev. Jalankan
semua perintah produksi dengan `-f compose.yaml`.

### Prasyarat

- VPS dengan Docker Engine dan Compose (2 core, 4 GB RAM, swap 1–2 GB).
- Domain dengan A/AAAA mengarah ke IP VPS. Caddy menerbitkan sertifikat HTTPS
  otomatis setelah DNS mengarah ke VPS.
- Firewall host hanya membuka port 80, 443, dan SSH (SSH memakai kunci, tanpa
  login password). MySQL dan FastCGI hanya ada di jaringan internal Docker.
- `.env` produksi di root direktori deploy, sejajar `compose.yaml`, dengan izin
  `600`. Berkas ini tidak di-commit dan tidak masuk image. Mulai dari
  `.env.example`, lalu sesuaikan minimal:

    ```dotenv
    APP_NAME=Loker Hunter
    APP_ENV=production
    APP_DEBUG=false
    APP_URL=https://<domain>
    APP_DOMAIN=<domain>
    APP_KEY=base64:...
    DB_PASSWORD=<kata-sandi-kuat>
    DB_ROOT_PASSWORD=<kata-sandi-root-kuat>
    TAG=<versi-rilis>
    ```

    `APP_KEY` dibuat sekali dengan `echo "base64:$(openssl rand -base64 32)"`
    dan disimpan di password manager; kehilangan kunci ini membuat rahasia di
    database tidak terbaca.

    `APP_NAME` ikut dikompilasi ke aset frontend saat build; image GHCR
    dikompilasi dengan `Loker Hunter`. Bila `APP_NAME` diubah, bangun ulang
    image dari sumber dengan `docker compose -f compose.yaml build`.
    `TAG` memilih tag image GHCR: rilis memakai versi `X.Y.Z` dari tag Git
    `vX.Y.Z` (misalnya `TAG=0.1.0`); push ke `master` menghasilkan
    `sha-<short>` dan bukan rilis. Image tersedia di
    `ghcr.io/teggar4ar/loker-hunter-app` dan
    `ghcr.io/teggar4ar/loker-hunter-caddy` (publik, tanpa token baca). Deploy
    tetap manual: image ditarik dan dinyalakan oleh pemilik, tanpa deploy
    otomatis.

    Ganti juga nilai dev lain dari `.env.example` (misalnya `LOG_LEVEL` dan
    pengaturan email).

    ```bash
    chmod 600 .env
    ```

### Deploy pertama

Dari root direktori deploy:

1. Tarik image app dan Caddy dari GHCR:

    ```bash
    docker compose -f compose.yaml pull
    ```

    Alternatif tanpa GHCR: set `TAG=local` sekali di shell
    (`export TAG=local`) atau ubah `TAG` di `.env`, lalu jalankan
    `docker compose -f compose.yaml build` dan langkah berikutnya di shell
    yang sama.

2. Nyalakan database dan tunggu sehat:

    ```bash
    docker compose -f compose.yaml up -d --wait db
    ```

3. Jalankan migrasi:

    ```bash
    docker compose -f compose.yaml run --rm web php artisan migrate --force
    ```

4. Nyalakan seluruh layanan:

    ```bash
    docker compose -f compose.yaml up -d --wait
    ```

5. Cek container dan endpoint kesehatan publik:

    ```bash
    docker compose -f compose.yaml ps
    curl https://<domain>/health
    ```

    `caddy`, `web`, dan `db` sehat; `worker` dan `collector` berjalan. `curl`
    mengembalikan `ok` bila database terjangkau, atau `gagal` bila tidak.

    Saat start pertama tanpa akun, `web` mencetak kode setup ke log:

    ```bash
    docker compose -f compose.yaml logs web | grep 'Kode setup'
    ```

    Buka `https://<domain>/setup` untuk membuat akun pertama memakai kode
    tersebut. Bila perlu kode manual selama belum ada akun, jalankan
    `docker compose -f compose.yaml run --rm web php artisan setup-code:issue`.

### Deploy versi baru

1. Backup database bila rilis membawa migrasi.
2. Ubah `TAG` di `.env` ke versi rilis baru, lalu tarik image GHCR:
   `docker compose -f compose.yaml pull` (atau bangun dari sumber: set
   `export TAG=local` lalu `docker compose -f compose.yaml build`).
3. Jalankan migrasi:
   `docker compose -f compose.yaml run --rm web php artisan migrate --force`.
4. Nyalakan ulang layanan: `docker compose -f compose.yaml up -d --wait`.
5. Cek `curl https://<domain>/health` mengembalikan `ok`.

## Troubleshooting

- **Port 80/443 sudah dipakai** — Caddy gagal start bila port host 80 atau 443
  dipakai layanan lain (misalnya Apache di WSL). Cek dengan `ss -ltn`, lalu
  hentikan layanan yang bentrok. Bila perlu memetakan port lain, timpa daftar
  port Caddy dengan `!override` di `compose.override.yaml` (port Compose
  digabung, bukan diganti); jangan mengubah `compose.yaml` produksi.
- **`Unable to locate file in Vite manifest` / aset tidak muncul** — pastikan
  container `vite` berjalan dan `public/hot` ada; alternatifnya jalankan
  `pnpm build` di container `web`.
- **Browser masih menolak `https://localhost`** — root CA belum di-trust di
  host yang dipakai browser, atau volume `caddy_data` sudah dibuat ulang;
  ekspor dan trust ulang `caddy-root.crt`.
- **Deploy produksi memuat layanan dev** — `compose.override.yaml` otomatis
  dimuat bila `-f compose.yaml` tidak dipakai. Selalu jalankan perintah
  produksi dengan `-f compose.yaml`.
- **Caddy produksi gagal start atau port 80/443 bentrok** — pastikan stack dev
  atau layanan lain tidak memakai port yang sama, lalu cek
  `docker compose -f compose.yaml logs caddy`.
- **Sertifikat HTTPS belum terbit** — pastikan DNS domain mengarah ke VPS dan
  port 80/443 terbuka dari internet, lalu cek log `caddy`.
- **Healthcheck produksi gagal** — cek `docker compose -f compose.yaml ps` dan
  log `web`/`db`; `curl https://<domain>/health` mengembalikan `gagal` bila
  database belum siap atau kredensial di `.env` salah. `.env` tidak ikut image;
  setelah mengubahnya, jalankan `docker compose -f compose.yaml up -d` (dan
  `docker compose -f compose.yaml build` bila `APP_NAME` berubah).
- **Subnet Docker bentrok di VPS** — Compose memakai subnet default
  `172.28.0.0/24` dengan Caddy di `172.28.0.10`. Bila bentrok dengan jaringan
  host/VPN, ubah subnet dan `ipv4_address` Caddy di `compose.yaml`, lalu set
  `TRUSTED_PROXIES` di `.env` ke alamat Caddy yang baru.

## Dokumen

- `docs/srs.md` — requirement resmi (apa yang harus dilakukan sistem).
- `docs/sdd.md` — desain teknis dan keputusan arsitektur (bagaimana).
- `docs/CHANGELOG.md` — riwayat perubahan dokumen dan keputusan.
- `AGENTS.md` — panduan singkat struktur repo, perintah, dan konvensi editing.
