# Design System: Loker Hunter

**Sumber:** tema `shared-theme` dari template getting-started Material UI v9.6.0 (keputusan SDD E61, issue #19). Bukan proyek Stitch. Dokumen ini mencatat tampilan visual tema yang berlaku sejak #19.

Mode tampilan: **light-only** (skema gelap tersedia di tema, belum ditampilkan). Bahasa UI: **Bahasa Indonesia**. Teks tidak pernah huruf kapital paksa (`textTransform: none`).

## 1. Visual Theme & Atmosphere

Bersih, tenang, dan utilitarian — bukan dekoratif. Permukaan datar dengan garis tepi tipis lebih diutamakan daripada bayangan; bayangan hanya muncul pada lapisan mengambang (menu, popover). Warna aksi utama adalah arang gelap (bukan biru), sementara biru jenuh dipakai sebagai warna brand sekunder, status fokus, dan aksen. Sudut membulat lembut (radius 8px) di semua kontrol. Transisi cepat 100ms ease-in; efek ripple dimatikan di seluruh tombol. Ikon kecil dan konsisten (16px). Kepadatan nyaman: padding longgar di kartu (16px) dan jarak antarkontrol kelipatan 8px, tetapi tabel, daftar, dan menu tetap ringkas.

## 2. Color Palette & Roles

Nilai warna utama didefinisikan sebagai palet HSL bertingkat 50–900 di tema; nilai hex di bawah adalah hasil konversi. Sebagian literal warna template `shared-theme` (misalnya latar `#fcfcfc`/`hsl(0, 0%, 99%)`) dipertahankan apa adanya agar kustomisasi komponen persis template.

### Brand — "Loker Blue" (hue 210)

| Token     | Hex       | Peran                                                                       |
| --------- | --------- | --------------------------------------------------------------------------- |
| brand 50  | `#e5f2ff` | Teks di atas primary gelap (dark contrast), latar tombol outlined secondary |
| brand 100 | `#d6ebff` | Hover halus outlined secondary, latar info ringan                           |
| brand 200 | `#99ccff` | `primary.light`, garis tepi outlined secondary                              |
| brand 300 | `#4da6ff` | `info.main`, hover checkbox, teks tersorot toggle                           |
| brand 400 | `#027af2` | **`primary.main`** — aksen utama, border fokus input                        |
| brand 500 | `#026bd4` | Cincin fokus (50% alpha), isian checkbox tercentang, teks tab terpilih      |
| brand 600 | `#1c8cfd` | Hover checkbox tercentang, `info.dark`                                      |
| brand 700 | `#0059b3` | `primary.dark`, hover tombol contained secondary, teks link/aksi sekunder   |
| brand 800 | `#002952` | Latar gelap brand                                                           |
| brand 900 | `#00366b` | Latar gelap brand paling pekat                                              |

### Netral — "Slate Ink" (hue 220)

| Token    | Hex       | Peran                                                             |
| -------- | --------- | ----------------------------------------------------------------- |
| gray 50  | `#f5f6fa` | **`background.paper`**, latar kartu, hover tombol outlined        |
| gray 100 | `#ebeef4` | Hover tombol/ikon/tab, latar chip default                         |
| gray 200 | `#dadee7` | Garis tepi tombol outlined, garis tepi select, track progress     |
| gray 300 | `#c2c9d6` | **`divider`** (alpha 40%), hover select/ikon                      |
| gray 400 | `#94a0b8` | Border input saat hover, teks sekunder mode gelap                 |
| gray 500 | `#566481` | Teks placeholder, label chip default, ikon adornment              |
| gray 600 | `#47536b` | **`text.secondary`**, teks tombol text                            |
| gray 700 | `#333c4d` | Awal gradien tombol primary, hover tombol primary                 |
| gray 800 | `#0b0e14` | **`text.primary`**, akhir gradien tombol primary                  |
| gray 900 | `#05070a` | Latar tombol primary, isian pagination terpilih, latar mode gelap |

Latar aplikasi: `#fcfcfc` (hsl 0 0% 99%). Teks utama: `#0b0e14`. Teks sekunder: `#47536b`.

Token mode gelap (sudah ada di tema, tidak ditampilkan): latar `#05070a`, permukaan `#0c1017`, teks utama `#ffffff`, teks sekunder `#94a0b8`.

### Semantik

| Peran          | Nilai light | Hex       |
| -------------- | ----------- | --------- |
| `warning.main` | orange 400  | `#c2940a` |
| `error.main`   | red 400     | `#c20a0a` |
| `success.main` | green 400   | `#52bc52` |

Palet pendukung: **amber** (orange 50–900: `#fffbf0`, `#fdf1ce`, `#fce49c`, `#f6ce55`, `#c2940a`, `#aa8109`, `#7a5d06`, `#634b03`, `#503c02`, `#3b2d02`) untuk alert dan peringatan; **forest green** (green 50–900: `#f6fef6`, `#e4fbe4`, `#c5f7c5`, `#a1e8a1`, `#52bc52`, `#1f7a1f`, `#136c13`, `#0a470a`, `#042f04`, `#021d02`) untuk sukses; **signal red** (red 50–900: `#fff0f0`, `#fdcece`, `#fc9c9c`, `#f65555`, `#c20a0a`, `#910808`, `#7a0606`, `#590303`, `#3c0202`, `#1e0101`) untuk gagal.

## 3. Typography Rules

Keluarga huruf tunggal: **Inter** (self-host, fallback `sans-serif`). Basis 16px (rem).

| Gaya      | Ukuran | Berat | Tinggi baris | Catatan                                                                |
| --------- | ------ | ----- | ------------ | ---------------------------------------------------------------------- |
| h1        | 48px   | 600   | 1.2          | Jarak huruf −0.5px                                                     |
| h2        | 36px   | 600   | 1.2          |                                                                        |
| h3        | 30px   | 400   | 1.2          |                                                                        |
| h4        | 24px   | 600   | 1.5          |                                                                        |
| h5        | 20px   | 600   |              |                                                                        |
| h6        | 18px   | 600   |              |                                                                        |
| subtitle1 | 18px   | 400   |              |                                                                        |
| subtitle2 | 14px   | 500   |              |                                                                        |
| body1     | 14px   | 400   |              | Teks isi utama                                                         |
| body2     | 14px   | 400   |              | Label item daftar memakai berat 500                                    |
| caption   | 12px   | 400   |              | Label mengambang saat mengecil, teks chip, subjudul daftar (berat 500) |

Hierarki dibangun dari ukuran dan berat (600 untuk judul, 500 untuk label/tautan/aksi, 400 untuk isi). Tidak ada huruf kapital paksa. Label form memakai floating label Material UI: teks label berada di dalam field dan mengecil ke garis atas saat fokus atau terisi; label di atas field tidak lagi dipakai. Label chip dan teks tombol mengikuti ukuran isi, bukan judul.

## 4. Component Stylings

### Buttons

- **Bentuk:** sudut membulat lembut 8px; huruf normal (tanpa kapital semua); tanpa ripple; tanpa bayangan luar; fokus memakai garis luarnya sendiri — cincin biru brand 3px (`#027af2` 50% alpha), jarak 2px dari tepi.
- **Ukuran:** small tinggi 36px (8×12 padding), medium tinggi 40px.
- **Primary contained:** gradien arang vertikal dari `#333c4d` ke `#0b0e14`, garis tepi `#333c4d`, kilau dalam 1px di atas (`#47536b`) dan dasar gelap 1px, teks putih. Hover: gradien hilang, isian datar `#333c4d`. Tekan: `#0b0e14`.
- **Secondary contained:** gradien biru brand dari `#027af2` (80%) ke `#026bd4`, garis tepi `#026bd4`, teks putih, kilau dalam biru muda. Hover/tekan: `#0059b3`.
- **Outlined:** latar `#f5f6fa` 30%, garis tepi 1px `#dadee7`, teks utama. Hover: latar `#ebeef4`, garis tepi `#c2c9d6`. Tekan: `#dadee7`.
- **Outlined secondary:** latar `#e5f2ff`, garis tepi `#99ccff`, teks `#0059b3`. Hover: latar `#d6ebff`, garis tepi `#027af2`.
- **Text:** teks `#47536b`; hover latar `#ebeef4`; tekan `#dadee7`. Text secondary: teks `#0059b3`, hover `#d6ebff` 50%.
- **IconButton:** persegi 36px (small) atau 40px (medium), radius 8px, gaya sama dengan tombol outlined; ikon 16px.

### Inputs & Forms

- **Input outlined:** struktur outlined standar Material UI dengan floating label: `notchedOutline` aktif, garis tepi berada di takik (bukan border di root), label mengambang mengecil dan naik ke garis atas saat fokus atau terisi. Tinggi 36px (small) / 40px (medium), padding 8×12, radius 8px. Garis tepi 1px `divider` (`#c2c9d6` 40%); latar `#fcfcfc`. Hover: garis tepi `#94a0b8`. Fokus: garis tepi `#027af2` plus cincin luar biru 3px (`#026bd4` 50%). Error memakai warna `error.main`. Placeholder `#566481` dengan opasitas 70%. Adornment `#566481`.
- **Label form:** floating label Material UI di dalam field; label di atas field tidak lagi dipakai.
- **Select:** radius 8px, garis tepi `#dadee7`, latar `#f5f6fa`, kilau dalam putih di atas dan abu di bawah; hover garis tepi `#c2c9d6`; ikon buka-tutup chevron. Garis bawah default dihapus.
- **Checkbox:** kotak 16px, radius 5px, garis tepi `#c2c9d6` 80%, latar `#ebeef4` 40%, margin 10px. Tercentang: isian `#026bd4`, centang putih; hover `#1c8cfd`. Fokus: cincin brand 3px.
- **Toggle button:** radius 10px, padding 12×16, berat 500; yang terpilih berwarna `#026bd4`.

### Cards & Containers

- **Kartu:** radius 8px, padding 16px, jarak antar-bagian 16px, **tanpa bayangan**, latar `#f5f6fa`, garis tepi 1px `divider`. Varian outlined: latar putih `#ffffff`. Transisi 100ms ease. Kartu daftar/panel datar dan tenang; bayangan hanya untuk lapisan mengambang.
- **Paper:** elevasi 0 secara default.
- **Accordion:** datar, garis tepi `divider`, header radius 8px, hover `#f5f6fa`, konten berjarak bawah 20px.
- **Dialog:** radius 10px, garis tepi 1px `divider`.
- **Menu/Popover:** radius 8px, margin atas 4px, garis tepi 1px `divider`, latar putih, tanpa gambar latar. Satu-satunya bayangan sistem: dua lapis tint tinta lembut — `hsla(220, 30%, 5%, 0.07) 0 4px 16px` dan `hsla(220, 25%, 10%, 0.07) 0 8px 16px -5px`.
- **Drawer:** latar `#fcfcfc`.

### Data Display & Feedback

- **Chip/badge:** bentuk pil (radius 999px), garis tepi 1px, tinggi maksimal 20px untuk ukuran small, label caption 12px berat 600. Default: latar `#ebeef4`, garis tepi `#dadee7`, teks dan ikon `#566481`. Sukses: latar `#f6fef6`, garis tepi `#c5f7c5`, teks `#1f7a1f`. Gagal: latar `#fff0f0`, garis tepi `#fdcece`, teks `#910808`.
- **Alert:** radius 10px, latar amber `#fdf1ce`, garis tepi `#f6ce55` 50%, ikon `#aa8109`, teks utama. (Template memakai warna amber untuk semua alert.)
- **Progress linear:** tinggi 8px, radius 8px, track `#dadee7`.
- **Daftar:** padding 8px, ikon 16px `text.secondary`, teks berat 500, butir radius 8px, padding 2×8. Butir terpilih: latar `gray 200` 30% alpha, opasitas penuh, ikon jadi teks utama. Menu item: padding 6×8, radius 8px.
- **Tabs:** tanpa kapital, radius 8px, padding 6×8, jarak bawah 8px, warna teks sekunder; terpilih `#05070a`; hover latar `#ebeef4` dengan garis tepi `#dadee7`; indikator `#0b0e14`.
- **Pagination:** halaman terpilih berlatar `#05070a`, teks putih; tombol aksi 36×36px.
- **Link:** tanpa garis bawah permanen; garis 1px `text.secondary` 30% alpha di bawah teks yang menyusut saat hover; berat 500; cincin fokus biru brand 3px (`#026bd4` 50% alpha) offset 4px.
- **Steps:** titik 12px bulat dengan garis tepi `#94a0b8`; aktif biru brand; selesai hijau sukses; penghubung garis 1px `divider`.
- **Ikon:** default ukuran small, 16px (1rem).

## 5. Layout Principles

- **Grid jarak:** satuan dasar 8px; jarak yang dipakai 8, 16, 24, 32. Padding kartu 16px, jarak antarbagian kartu 16px, jarak antarkontrol 8px, padding daftar 8px.
- **Breakpoint:** standar MUI — xs 0, sm 600, md 900, lg 1200, xl 1536. Semua halaman responsif dari ponsel ke desktop.
- **Lebar konten:** halaman memakai kontainer dengan lebar maksimum terpusat (Container standar MUI); halaman auth memakai kartu/form terpusat sempit; halaman kerja (daftar, pengaturan) memakai kontainer lebar dengan menu samping di desktop dan daftar bagian di ponsel (Pengaturan: satu layar per bagian di HP).
- **Navigasi aplikasi:** di desktop (`md+`) sidebar kiri permanen 240px berisi brand "Loker Hunter", empat tujuan (Daftar ke `/`, Profil, Sumber, Pengaturan ke `/settings`), lalu username dan tombol Keluar di bagian bawah; item aktif ditandai. Di HP top bar tipis berisi tombol hamburger dan brand; hamburger membuka drawer kiri berisi isi yang sama, dan drawer tertutup setelah navigasi. Profil dan Sumber tampil nonaktif berlabel "Segera" sampai halamannya tersedia. Dasbor tidak masuk navigasi. Semua halaman dalam shell rapi pada lebar 360–1440px tanpa scroll horizontal.
- **Kedalaman:** hampir seluruh UI datar — pemisah adalah garis tepi 1px `divider` dan perubahan latar (`#fcfcfc` → `#f5f6fa`). Satu token bayangan lembut hanya untuk menu/popover.
- **Prioritas visual:** aksi utama selalu arang gelap solid; biru brand menandai fokus, tautan, aksi sekunder, dan status aktif. Warna semantik hanya untuk status (sukses/hijau, gagal/merah, peringatan/amber).
- **Aksesibilitas:** cincin fokus 3px 50% alpha: `#027af2` offset 2px pada tombol (`MuiButtonBase`), `#026bd4` offset 2px pada checkbox, `#026bd4` offset 4px pada link, dan `#026bd4` tanpa offset pada input; jangan hilangkan tanpa pengganti.
