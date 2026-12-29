# Design System: Loker Hunter

**Sumber:** tema default Material UI v9.6.0 (keputusan SDD E62, menggantikan E61) dengan satu kustomisasi tipografi: font **Poppins**. Bukan proyek Stitch. Dokumen ini mencatat tampilan visual yang berlaku; nilai warna, skala tipografi, radius, bayangan, dan gaya komponen mengikuti default Material UI tanpa `styleOverrides`.

Mode tampilan: **light-only** (tanpa skema warna gelap). Bahasa UI: **Bahasa Indonesia** (NFR-UX-07). Teks tombol mengikuti default Material UI (huruf kapital).

## 1. Visual Theme & Atmosphere

Material Design standar: permukaan putih, aksi utama biru Material UI (`#1976d2`), bayangan elevasi bawaan MUI pada permukaan mengambang, sudut membulat 4px, dan ritme jarak kelipatan 8px. Tidak ada kustomisasi komponen global, palet tambahan, maupun font khusus selain Poppins.

## 2. Color Palette & Roles

Warna mengikuti palet default Material UI (`createTheme()`); nilai persisnya milik MUI dan tidak disalin di sini agar tidak usang saat upgrade:

- `primary` — aksi utama dan tautan.
- `secondary`, `error`, `warning`, `info`, `success` — varian dan status semantik.
- `background.default`, `background.paper`, `text.primary`, `text.secondary`, `divider` — permukaan, teks, dan pemisah.

## 3. Typography Rules

Keluarga huruf tunggal: **Poppins** (self-host lewat `@fontsource/poppins`, bobot 400/500/700 subset latin, fallback `sans-serif`). Tanpa CDN dan tanpa perubahan CSP. Skala mengikuti tipografi default Material UI; `fontFamily` tema diisi `Poppins, sans-serif`.

Label form memakai floating label bawaan `TextField` outlined Material UI: teks label berada di dalam field dan mengecil ke garis atas saat fokus atau terisi; label di atas field tidak dipakai.

## 4. Component Stylings

Seluruh komponen memakai gaya default Material UI v9.6.0 tanpa `styleOverrides` global (misalnya Button, TextField, Select, Card, Dialog, Menu, Tabs, Alert, Chip, dan List), termasuk elevasi, radius, permukaan, serta cincin fokus bawaannya. Ikon memakai `@mui/icons-material` ukuran default.

## 5. Layout Principles

- **Grid jarak:** satuan dasar 8px (spacing default MUI).
- **Breakpoint:** standar MUI — xs 0, sm 600, md 900, lg 1200, xl 1536. Semua halaman responsif dari ponsel ke desktop.
- **Lebar konten:** halaman memakai kontainer standar MUI; halaman auth memakai kartu/form terpusat sempit; halaman kerja (daftar, pengaturan) memakai kontainer lebar dengan menu samping di desktop dan daftar bagian di ponsel (Pengaturan: satu layar per bagian di HP).
- **Navigasi aplikasi:** di desktop (`md+`) sidebar kiri permanen 240px berisi brand "Loker Hunter", empat tujuan (Daftar ke `/`, Profil, Sumber, Pengaturan ke `/settings`), lalu username dan tombol Keluar di bagian bawah; item aktif ditandai. Di HP top bar tipis berisi tombol hamburger dan brand; hamburger membuka drawer kiri berisi isi yang sama, dan drawer tertutup setelah navigasi. Profil dan Sumber tampil nonaktif berlabel "Segera" sampai halamannya tersedia. Dasbor tidak masuk navigasi. Semua halaman dalam shell rapi pada lebar 360–1440px tanpa scroll horizontal.
- **Aksesibilitas:** fokus keyboard mengikuti cincin fokus default Material UI; jangan hilangkan tanpa pengganti.
