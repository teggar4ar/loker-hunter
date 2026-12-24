# Loker Hunter

## HTTPS lokal dan trust root CA Caddy dev

Caddy dev memakai `tls internal` untuk `https://localhost`. Root CA dibuat sekali
di volume `caddy_data` dan perlu di-trust sekali di host.

1. Jalankan stack dev sampai container `caddy` berjalan:

    ```bash
    docker compose up -d
    ```

2. Ekspor root CA Caddy dev ke repo (berkas ini gitignored):

    ```bash
    docker compose cp caddy:/data/caddy/pki/authorities/local/root.crt ./caddy-root.crt
    ```

3. Trust root CA di WSL Ubuntu:

    ```bash
    sudo cp caddy-root.crt /usr/local/share/ca-certificates/caddy-local-root.crt
    sudo update-ca-certificates
    ```

4. Trust root CA di Windows (CurrentUser Root, tanpa admin). Jalankan di
   PowerShell dengan path UNC repo WSL (ganti `<user>`):

    ```powershell
    certutil -user -addstore Root \\wsl.localhost\Ubuntu\home\<user>\loker-hunter\caddy-root.crt
    ```

5. Verifikasi dari WSL dan browser Windows:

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
