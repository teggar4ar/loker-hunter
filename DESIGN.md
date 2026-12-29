# Design System: Loker Hunter

**Sumber:** tema default Material UI v9.6.0 (keputusan SDD E62, menggantikan E61) dengan satu kustomisasi tipografi: font **Poppins**. Bukan proyek Stitch. Dokumen ini mencatat tampilan visual yang berlaku; nilai warna, skala tipografi, radius, bayangan, dan gaya komponen mengikuti default Material UI tanpa `styleOverrides`.

Mode tampilan: **light-only** (tanpa skema warna gelap). Bahasa UI: **Bahasa Indonesia** (NFR-UX-07). Teks tombol mengikuti default Material UI (huruf kapital).

## 1. Visual Theme & Atmosphere

Material Design standar: permukaan putih, aksi utama biru Material UI (`#1976d2`), bayangan elevasi bawaan MUI pada permukaan mengambang, sudut membulat 4px, dan ritme jarak kelipatan 8px. Tidak ada kustomisasi komponen global, palet tambahan, maupun font khusus selain Poppins.

## 2. Color Palette & Roles

Nilai mengikuti palet default Material UI (`createTheme()`):

| Peran                | Nilai light         | Hex / CSS             |
| -------------------- | ------------------- | --------------------- |
| `primary.main`       | blue 700            | `#1976d2`             |
| `primary.dark`       | blue 800            | `#1565c0`             |
| `primary.light`      | blue 400            | `#42a5f5`             |
| `secondary.main`     | purple 500          | `#9c27b0`             |
| `error.main`         | red 700             | `#d32f2f`             |
| `warning.main`       | orange 800          | `#ed6c02`             |
| `info.main`          | lightBlue 700       | `#0288d1`             |
| `success.main`       | green 800           | `#2e7d32`             |
| `background.default` | —                   | `#ffffff`             |
| `background.paper`   | —                   | `#ffffff`             |
| `text.primary`       | rgba(0, 0, 0, 0.87) | `rgba(0, 0, 0, 0.87)` |
| `text.secondary`     | rgba(0, 0, 0, 0.6)  | `rgba(0, 0, 0, 0.6)`  |
| `divider`            | rgba(0, 0, 0, 0.12) | `rgba(0, 0, 0, 0.12)` |

## 3. Typography Rules

Keluarga huruf tunggal: **Poppins** (self-host lewat `@fontsource/poppins`, bobot 400/500/600/700, fallback `sans-serif`). Tanpa CDN dan tanpa perubahan CSP. Skala mengikuti tipografi default Material UI; `fontFamily` tema diisi `Poppins, sans-serif`.

Label form memakai floating label bawaan `TextField` outlined Material UI: teks label berada di dalam field dan mengecil ke garis atas saat fokus atau terisi; label di atas field tidak dipakai.

## 4. Component Stylings

Seluruh komponen memakai gaya default Material UI v9.6.0 tanpa `styleOverrides` global:

- **Button / IconButton:** varian default MUI (`contained`, `outlined`, `text`; warna `primary`, `secondary`, `inherit`, semantik), radius dan elevasi default, teks kapital default.
- **TextField / Input:** outlined standar MUI dengan `notchedOutline` dan floating label; tinggi, padding, border, dan cincin fokus mengikuti default MUI. Ukuran `small`/`medium` memakai varian bawaan.
- **Select / Checkbox / Switch / Radio / ToggleButton:** gaya default MUI.
- **Card / Paper / Accordion / Dialog / Menu / Popover / Drawer / AppBar:** elevasi, radius, dan permukaan default MUI.
- **Chip / Alert / LinearProgress / List / Tabs / Pagination / Link / Stepper:** gaya default MUI.
- **Ikon:** `@mui/icons-material` ukuran default.

## 5. Layout Principles

- **Grid jarak:** satuan dasar 8px (spacing default MUI).
- **Breakpoint:** standar MUI — xs 0, sm 600, md 900, lg 1200, xl 1536. Semua halaman responsif dari ponsel ke desktop.
- **Lebar konten:** halaman memakai kontainer standar MUI; halaman auth memakai kartu/form terpusat sempit; halaman kerja (daftar, pengaturan) memakai kontainer lebar dengan menu samping di desktop dan daftar bagian di ponsel (Pengaturan: satu layar per bagian di HP).
- **Navigasi aplikasi:** di desktop (`md+`) sidebar kiri permanen 240px berisi brand "Loker Hunter", empat tujuan (Daftar ke `/`, Profil, Sumber, Pengaturan ke `/settings`), lalu username dan tombol Keluar di bagian bawah; item aktif ditandai. Di HP top bar tipis berisi tombol hamburger dan brand; hamburger membuka drawer kiri berisi isi yang sama, dan drawer tertutup setelah navigasi. Profil dan Sumber tampil nonaktif berlabel "Segera" sampai halamannya tersedia. Dasbor tidak masuk navigasi. Semua halaman dalam shell rapi pada lebar 360–1440px tanpa scroll horizontal.
- **Aksesibilitas:** fokus keyboard mengikuti cincin fokus default Material UI; jangan hilangkan tanpa pengganti.
