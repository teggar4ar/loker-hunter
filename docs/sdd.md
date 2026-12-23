# Loker Hunter — Software Design Document (SDD)

> **Versi:** 0.10 (draft)
> **Tanggal:** 2026-12-23
> **Status:** Hasil sesi System Architecture & Engineering; keputusan arsitektur yang masih berlaku ada di Lampiran A (riwayat lengkap di `CHANGELOG.md`). v0.10 mengikuti `srs.md` v1.9: TOTP opsional tetapi aktif secara default saat `/setup` dengan jalur lewati langsung, aktivasi TOTP dari Pengaturan → Akun dengan sesi tertunda dan pembatalan sesi lain, `GET /setup` selalu form awal, `totp_last_used_step` diisi langkah kode yang diterima, dan pembatas aktivasi TOTP 5/15 menit per akun. v0.9 mengikuti `srs.md` v1.8: alur `/setup` tertunda yang hanya menyimpan data di sesi server sampai TOTP valid (tanpa kolom state baru), skema YAML daftar acuan (satu berkas per `list_kind`, batas 256 KB, parser aman, satu item salah menolak seluruh berkas, impor hanya menulis draf), dan pembatas tahap TOTP per akun (10 kode TOTP/kode pemulihan salah/60 menit lintas IP). v0.8 mengikuti `srs.md` v1.7: keluar `dikecualikan` per alasan, requeue `bukan_lowongan`, recompute profil dua arah, reservasi kuota lowongan baru, baseline/streak collector, status Tes sumber, cache robots, serta riwayat kuota/outbox yang tidak ikut cascade. v0.7 mengikuti `srs.md` v1.6: pembatas login 5 gagal/15 menit per IP (ditahan 429) dan 20 kegagalan akun dalam jendela tetap 60 menit dengan lock per akun tanpa sleep; pengaturan M Notifikasi/Operasional konkret (`SettingDefinitions`, cadangan 1 sampai plafon−1 dengan validasi silang, `ai_daily_cap`, kuota efektif minimal 1); `SoftNotFoundRecheckJob` independen dari jadwal crawl; kunci dedupe biaya `budget:{tanggal}:{warning|100}`; "teruji" hanya untuk LLM dan email maksimal "terisi" plus saran kirim email uji; kode setup diterbitkan entrypoint `web` (php-fpm) hanya bila belum ada baris `users`; healthcheck `web` lewat FastCGI `cgi-fcgi` dengan urutan `db → migrate → web`; perubahan penerima email hanya butuh konfirmasi password, rahasia terhapus hanya saat base URL/host/port berubah; hash kode setup SHA-256 dan kode pemulihan argon2id; DoD M1 diselaraskan dengan SRS; collector tanpa `APP_KEY` adalah desain target dengan fallback `APP_KEY` berbeda dari spike M2.
> **Dokumen acuan:** `srs.md` v1.9 (Software Requirements Specification) dan `CHANGELOG.md` (riwayat keputusan dan perubahan). SDD ini menjelaskan **bagaimana** requirement di SRS dipenuhi.
> **Lisensi proyek:** MIT.

**Cara membaca.** ID seperti `FR-AI-05`, `NFR-SEC-15`, `BR-19`, dan `AC-03` menunjuk requirement di SRS. Bila SDD dan SRS berbeda tentang **apa** yang harus dilakukan sistem, SRS yang berlaku. Bila berbeda tentang **bagaimana**, SDD yang berlaku. SRS tidak diulang di sini: tujuan, kebutuhan pengguna, aturan, angka default, dan kriteria penerimaan hanya ada di SRS. Bagian §10 memetakan setiap requirement ke komponen desain dan cara verifikasinya.

---

## 1. Introduction

### 1.1 Latar belakang dan konteks bisnis

Latar belakang masalah, tujuan produk, dan konteks bisnis (proyek pribadi satu pengguna, open source MIT, anggaran, netral bidang dan wilayah) ada di SRS §1.4 dan §2. Dokumen ini hanya menjelaskan rancangannya.

### 1.2 Dampak konteks pada desain

| Konteks (SRS) | Dampak pada desain |
|---|---|
| Biaya kecil, satu VPS (SRS §2.4: CN-02, CN-03) | Dua slot model, prefilter deterministik, kuota harian, lima container dengan batas memori |
| Dibuka untuk komunitas, netral bidang dan wilayah (CN-06) | Daftar acuan di database, diedit lewat web (§4.6); tidak ada bidang yang di-hardcode |
| Skor adalah indikator, bukan keputusan (CN-07) | Skor dihitung backend dari status requirement berkutipan; analisis append-only |
| Semua pengaturan non-infrastruktur lewat web (CN-09) | Modul pengaturan: default di kode, override di database, rahasia terenkripsi (§3.13, §4.3, §6.8) |

### 1.3 Tujuan desain

| # | Tujuan | Wujud dalam desain |
|---|---|---|
| T1 | Mengumpulkan lowongan dari halaman career yang beragam dengan sopan dan aman | Collector bertahap (feed → HTML statis → render), kepatuhan robots.txt, anti-SSRF, batas per domain (§3.9, §6.6) |
| T2 | Penilaian transparan dan bisa ditelusuri | Skor dihitung backend dari status requirement berkutipan; analisis append-only; snapshot profil (§3.7, §4) |
| T3 | Mengurangi halusinasi LLM | LLM tidak memberi skor; kutipan wajib dan diverifikasi; payload minim; keluaran divalidasi skema (§3.8, §6.7) |
| T4 | Notifikasi relevan, satu kali, tanpa banjir | Eligibility ketat, jendela kandidat berbasis waktu efektif, outbox berbasis tarik dengan `dedupe_key`, release gate (§2.7, §3.10) |
| T5 | Murah dan terkendali | Dua slot model, prefilter deterministik, kuota harian, batas biaya aktif hanya bila kedua slot berharga lengkap; mode token bila belum (§3.5, §3.8) |
| T6 | Aman untuk dijalankan di internet publik | Satu pintu masuk (Caddy), TOTP aktif secara default saat `/setup` tetapi dapat dilewati, aktivasi TOTP dari Pengaturan → Akun, sesi server-side, CSRF, rate limit memakai IP klien nyata dari trusted proxy (Caddy), data minim, rahasia terenkripsi (§6) |
| T7 | Netral bidang, wilayah, dan penyedia LLM | Daftar acuan di database; dua jenis endpoint LLM; profil LLM dan dua slot (§3.8, §4.6) |
| T8 | Kualitas AI terukur sebelum notifikasi menyala | Evaluasi dari web atau CLI, gate dua tahap otomatis dalam satu grup, satu evaluasi pada satu waktu lewat status `evaluation_runs`, runtime monitor (§3.14, §8.6) |
| T9 | Mudah dirawat satu orang | Satu aplikasi Laravel, satu image, antrean di database, tanpa komponen tambahan (§3.1) |
| T10 | Diatur tanpa menyentuh server | Semua pengaturan non-infrastruktur lewat web dengan default di kode (§3.13) |

### 1.4 Ruang lingkup desain

**Dicakup:** web app berautentikasi, pengumpulan lowongan, ekstraksi dan analisis AI, notifikasi email satu arah, pengelolaan profil/pengaturan/sumber (termasuk daftar acuan, profil LLM, dan email), evaluasi lewat web atau CLI, deploy ke satu VPS, backup.

**Tidak dicakup** (mengikuti SRS §1.4 dan §3.5.2): auto-apply, CV generator, multi-user, upload CV PDF, interaksi dua arah lewat kanal notifikasi, dashboard statistik, embedding, ekstraksi PDF, paket preset per negara/bidang, multi-bahasa antarmuka, unggah fixtures evaluasi lewat web, penyedia LLM cadangan otomatis, batch API, auto-stop per sumber, dedupe lanjutan, adapter khusus platform ATS.

### 1.5 Istilah desain

Istilah domain (sumber, lowongan, `first_seen`, gerbang, prefilter, slot, versi model, release gate, waktu efektif, daftar acuan, ID entri buram, dan lainnya) didefinisikan di SRS Lampiran A dan tidak diulang. Berikut istilah yang khusus untuk desain.

| Istilah | Arti |
|---|---|
| Inti penilaian | Namespace PHP murni `App\Core` yang berisi seluruh logika skor, gerbang, prefilter, confidence, dan eligibility |
| Outbox | Tabel transaksional untuk pesan notifikasi (email) yang akan/sudah dikirim |
| Pipeline berbasis tarik | Ekstraksi dan analisis dipilih dari database oleh `PipelineTick` menurut prioritas dan kuota, bukan lewat antrean per lowongan (§3.5) |
| Snapshot profil-LLM | Payload minim profil yang dikirim ke LLM, disimpan per versi profil (§4.3) |
| Pengaturan efektif | Nilai pengaturan setelah default di kode ditimpa override dari database; dibaca sebagai `SettingsSnapshot` per pekerjaan (§3.13) |
| Profil LLM | Satu set koneksi dan model LLM bernama; slot memilih satu profil aktif (§3.8, §4.3) |
| Pasangan profil | Profil slot `extraction` ditambah profil slot `analysis`; unit yang dievaluasi dan dicatat lulus (§3.14) |
| Kode setup | Kode sekali pakai di log untuk membuat akun pertama atau memulihkan akses (§6.2) |
| Sesi `/setup` tertunda | Payload di sesi server untuk jalur TOTP setelah `POST /setup` berisi `setup_code_id`, username, hash password, rahasia TOTP terenkripsi `APP_KEY`, dan 10 hash kode pemulihan; belum menulis `users` dan tidak menambah kolom state; jalur lewati langsung menulis akun tanpa payload tertunda (§6.2) |
| Data tertunda aktivasi TOTP | Payload di sesi server setelah password dikonfirmasi di Pengaturan → Akun berisi `user_id` dan rahasia TOTP baru terenkripsi `APP_KEY`; 10 kode pemulihan dibuat setelah kode valid; belum menulis `users` atau `recovery_codes` (§6.2) |
| Pembatas tahap TOTP | Pembatas per akun, lintas IP, hanya bila TOTP aktif: maksimal 10 kode TOTP/kode pemulihan salah dalam jendela tetap 60 menit; setelah itu tahap TOTP ditolak 429 sampai jendela berakhir (§6.2) |
| Pembatas aktivasi TOTP | Pembatas per akun untuk aktivasi dari Pengaturan: maksimal 5 kode TOTP salah dalam jendela tetap 15 menit; setelah itu konfirmasi aktivasi ditolak 429 sampai jendela berakhir (§6.2) |
| Mode token | Keadaan saat salah satu slot belum berharga lengkap: biaya slot itu tidak dihitung, ambang biaya nonaktif, kuota efektif = `operational.ai_daily_cap`, token tetap dicatat (§3.8) |
| `ReferenceConfig` | Nilai daftar acuan aktif yang diberikan ke `Prefilter`: bidang target, `related_codes`, versi daftar (§3.7, §4.6) |
| Status notifikasi lowongan | Nilai efektif turunan `ConfigurationStatus`: release gate lulus ∧ tidak ada pause kualitas ∧ profil lengkap ∧ kanal email terkonfigurasi ∧ kanal email tidak dijeda; jeda biaya bukan syarat (§2.8, §3.10, §3.13) |
| Validasi kutipan | Pencocokan substring persis kutipan di teks sumber setelah normalisasi di `CitationValidator`; algoritma lengkap di §3.7 (FR-AI-08) |
| Trusted proxy | Caddy di jaringan internal Docker; hanya header IP klien dari proxy ini yang dipercaya aplikasi untuk rate limit (§6.3, §7.4) |

### 1.6 Ringkasan keputusan arsitektur

| Topik | Keputusan |
|---|---|
| Gaya | **Modular monolith** Laravel: satu codebase, satu image, lima container |
| Bahasa/framework | PHP (versi stabil terbaru yang didukung Laravel), Laravel; front-end Inertia + React + TypeScript + Material UI |
| Basis data | MySQL 8.4 LTS, `utf8mb4`, waktu UTC |
| Integrasi antar proses | **Database** sebagai pusat: antrean bawaan Laravel di database, state pipeline, outbox, lock |
| Penilaian | Inti PHP murni, dipakai bersama oleh worker, web, dan CLI |
| LLM | Dua jenis endpoint (OpenAI-compatible, Anthropic-compatible), profil LLM dan dua slot, dipilih lewat pengaturan web |
| Pengaturan | Default di kode, override di database lewat web, rahasia terenkripsi dengan `APP_KEY`; hanya kredensial infrastruktur di environment |
| Notifikasi | Email lewat mailer Laravel; SMTP satu-satunya transport MVP; outbox berbasis tarik dengan `dedupe_key` |
| Evaluasi kualitas | Gate dua tahap otomatis dalam satu grup; satu evaluasi pada satu waktu melalui status run; hanya CLI yang menulis fixtures |
| Autentikasi dua faktor | TOTP (RFC 6238) tidak wajib tetapi aktif secara default saat `/setup` dan dapat dilewati sebelum rahasia dibuat; 10 kode pemulihan sekali pakai hanya bila TOTP aktif, anti-replay, rahasia TOTP terenkripsi `APP_KEY`; aktivasi TOTP dari Pengaturan → Akun dengan password saat ini, kode valid, 10 kode pemulihan sekali, dan pembatalan semua sesi lain; `user:reset` menghapus TOTP dan membuka pilihan TOTP atau lewati di `/setup` |
| Render halaman dinamis | Chrome headless dikendalikan dari PHP, di balik satu antarmuka; tanpa sandbox penuh jalur render dinonaktifkan |
| Deploy | Docker Compose di satu VPS, Caddy untuk HTTPS, image dari GHCR, tarik manual |
| Lisensi | MIT |

---

## 2. Functional design

### 2.1 Aktor

| Aktor | Peran |
|---|---|
| Pemilik | Satu-satunya pengguna. Mengelola profil, pengaturan, dan sumber lewat web; meninjau lowongan; menerima email notifikasi; menjalankan CLI di VPS bila perlu (pemulihan akses). |
| Sistem (scheduler + worker + collector) | Mengumpulkan, memproses, menilai, dan mengirim notifikasi sesuai jadwal. |
| Penyedia LLM | Layanan eksternal untuk ekstraksi dan analisis. |
| Penyedia email | Layanan SMTP pilihan pemilik; kanal notifikasi satu arah. |

### 2.2 Use case

| ID | Use case | Aktor | Ringkasan alur | Requirement |
|---|---|---|---|---|
| UC-01 | Masuk | Pemilik | Membuka halaman, mengisi password; bila TOTP aktif, lanjut kode TOTP atau kode pemulihan, bila belum aktif langsung masuk. Sesi 30 hari sliding; redirect `next` hanya path relatif; pembatas login per IP, per akun, dan tahap TOTP per akun hanya bila TOTP aktif. | FR-AUTH-01–13 |
| UC-02 | Mengelola profil | Pemilik | Mengisi 9 kelompok data lewat form; peringatan sebelum simpan bila profil jadi tidak lengkap; perubahan field inti memicu analisis ulang. | FR-PROFILE-01–13 |
| UC-03 | Mengatur notifikasi dan setelan operasional | Pemilik | Mengubah threshold, jam digest, plafon email, dan setelan operasional di halaman Pengaturan; tidak memicu analisis ulang. | FR-SETTINGS-01–05, 08–09, 14 |
| UC-04 | Mengelola sumber | Pemilik | Menambah, mengedit, menonaktifkan, menghapus sumber; ubah URL/host/selector mengembalikan status ke Belum dites. | FR-SOURCE-01–03, 14–16 |
| UC-05 | Menguji sumber | Pemilik | Menekan "Tes sumber"; job latar belakang di antrean collector; ditolak tanpa menunggu bila sumber sedang di-crawl; hasil pratinjau tanpa menyimpan lowongan; lolos → Aktif, tes ulang gagal pada sumber Aktif hanya peringatan. | FR-SOURCE-04–08, 12, FR-COLLECT-14 |
| UC-06 | Menjalankan sumber sekarang | Pemilik | Menjalankan pipeline penuh untuk satu sumber Aktif. | FR-SOURCE-17 |
| UC-07 | Menelusuri daftar lowongan | Pemilik | Tab Rekomendasi/Semua, filter, urutan skor, pagination 25. | FR-LIST-01–14 |
| UC-08 | Melihat detail lowongan | Pemilik | Skor, reasoning, persyaratan berkutipan, skill gap, deskripsi asli sebagai teks, dasar penilaian. | FR-DETAIL-01–12 |
| UC-09 | Mencoba ulang lowongan gagal | Pemilik | Tombol "Coba lagi" untuk `detail_gagal`/`analisis_gagal`, maksimal 3/hari, satu percobaan tambahan tanpa reset; auto-retry mengikuti perubahan versi per tahap. | FR-DETAIL-10, FR-COLLECT-15, FR-COLLECT-19 |
| UC-10 | Menandai "bukan lowongan" | Pemilik | Dari hasil Tes sumber atau halaman detail; URL masuk pengecualian sumber. | FR-COLLECT-04, FR-AI-18 |
| UC-11 | Mengumpulkan lowongan | Sistem | Terjadwal tiap 6 jam; menemukan link, mengambil detail, membaca JSON-LD `JobPosting`, menjaga status kedaluwarsa. | FR-COLLECT-01–13, 21 |
| UC-12 | Mengekstrak dan menilai | Sistem | Ekstraksi, prefilter, analisis, validasi, skor, confidence, penyimpanan. | FR-AI-01–22, 28 |
| UC-13 | Mengirim notifikasi | Sistem | Individual Sangat Cocok, digest Cocok, pesan operasional. | FR-NOTIF-01–18 |
| UC-14 | Memantau kualitas, biaya, penyedia | Sistem | Runtime monitor, ambang biaya, penanganan error penyedia. | FR-AI-26–27, FR-LLM-09, 14, NFR-COST-06 |
| UC-15 | Mengevaluasi dan memvalidasi versi | Pemilik (web atau CLI) | Tes koneksi per profil, jalankan evaluasi gate dua tahap otomatis dalam satu grup untuk pasangan profil, catat versi tervalidasi hanya bila grup lulus; nyalakan release gate. | FR-AI-23–25, 29, FR-LLM-13, 17, 18 |
| UC-16 | Mengganti model/penyedia | Pemilik (web) | Tambah profil kandidat, uji, evaluasi, lalu aktifkan; mengaktifkan pasangan yang belum lulus mematikan notifikasi sampai lulus. | FR-LLM-10–11 |
| UC-17 | Membuat akun pertama dan memulihkan akses | Pemilik | Membaca kode setup dari log (atau `user:reset`) lalu membuka `/setup`. Jalur default TOTP: mengirim kode + username + password di `POST /setup`, mencatat rahasia TOTP dan 10 kode pemulihan sekali, lalu mengonfirmasi TOTP di `POST /setup/totp`; satu transaksi mengaktifkan akun, menulis kode pemulihan, menghanguskan kode setup, dan menghapus data tertunda. Jalur lewati: `POST /setup` dengan `skip_totp=1` langsung menulis akun aktif tanpa TOTP dan tanpa kode pemulihan. `GET /setup` selalu form awal; `POST /setup` baru menimpa atau membuang payload tertunda. | FR-AUTH-02, 10–13 |
| UC-18 | Menyelesaikan setup awal | Pemilik | Mengikuti kartu Setup: profil LLM dan Tes koneksi, email dan email uji, profil, sumber pertama, evaluasi. | FR-SETTINGS-06, 12, FR-LLM-12–13, FR-NOTIF-18 |
| UC-19 | Mengelola daftar acuan | Pemilik | Mengedit draf daftar (termasuk `match_mode` kata kunci), melihat pratinjau dampak, menekan Terapkan (menulis `reference_list_versions`); impor/ekspor YAML satu `list_kind` per berkas dengan skema ketat (satu item salah menolak seluruh berkas; impor hanya menulis draf). | FR-SETTINGS-10–11 |
| UC-20 | Mengubah aturan penilaian lanjutan | Pemilik | Mengubah bobot atau batas di bagian Penilaian; skor dihitung ulang tanpa LLM; notifikasi mati sampai evaluasi lulus. | FR-SETTINGS-14, FR-AI-25 |
| UC-21 | Mengelola profil LLM dan email | Pemilik | Menambah profil, Tes koneksi per profil, aktifkan per slot (dengan peringatan); mengatur SMTP (satu-satunya transport MVP) dan mengirim email uji. | FR-LLM-02–13, FR-NOTIF-18, FR-SETTINGS-13 |
| UC-22 | Mengaktifkan TOTP dari Pengaturan | Pemilik | Bila TOTP belum aktif, membuka Pengaturan → Akun, memasukkan password saat ini, memindai QR/rahasia TOTP, lalu mengonfirmasi kode; satu transaksi mengaktifkan TOTP, menyimpan 10 kode pemulihan, menampilkan kode pemulihan sekali, dan membatalkan semua sesi lain. Bila TOTP sudah aktif, tidak ada tombol nonaktifkan/ganti. | FR-AUTH-11, 13 |

### 2.3 Peta halaman

| Halaman | Tujuan | Isi utama | Aksi |
|---|---|---|---|
| Login | Masuk | Form password; bila TOTP aktif, lalu kode TOTP atau kode pemulihan | Masuk |
| Buat akun | Membuat akun pertama atau memulihkan akses | Kode setup + username + password. Jalur default menampilkan rahasia TOTP (QR/teks), 10 kode pemulihan, dan form konfirmasi TOTP; jalur **Lewati verifikasi dua faktor** langsung membuat akun tanpa TOTP dan tanpa kode pemulihan. `GET /setup` selalu form awal dan tidak pernah menampilkan rahasia; `POST /setup` menimpa atau membuang payload tertunda | `POST /setup`, `POST /setup/totp` |
| Daftar lowongan (utama) | Menemukan lowongan relevan | Tab Rekomendasi/Semua; filter; badge; banner status | Buka detail, ubah filter/halaman |
| Detail lowongan | Memahami satu lowongan | Header, ringkasan kecocokan, reasoning, persyaratan, skill gap, deskripsi asli, dasar penilaian, state pipeline | Coba lagi, tandai bukan lowongan, buka URL asli |
| Profil | Mengisi data kandidat | 9 kelompok; status kelengkapan | Simpan (dengan peringatan bila jadi tidak lengkap) |
| Pengaturan | Mengatur seluruh sistem tanpa menyentuh server | Tujuh bagian: Notifikasi, Email, LLM, Daftar acuan, Penilaian, Operasional, Akun (§2.4) | Simpan per bagian, Tes koneksi, Kirim email uji, Jalankan evaluasi, Terapkan daftar acuan, Lanjutkan, Aktifkan TOTP |
| Sumber | Mengelola sumber | Daftar dengan status, jumlah, peringatan "crawl terpotong"; filter status | Tambah/ubah/hapus, Tes sumber, Jalankan sekarang |

Navigasi: bilah atas dengan Daftar, Profil, Sumber, Pengaturan, Keluar. Link di digest dan pesan operasional membuka halaman aplikasi; bila belum login, diarahkan ke Login lalu kembali (`FR-AUTH-04`, `FR-AUTH-07`). Email individual Sangat Cocok menautkan ke lowongan asli di situs sumber, bukan ke aplikasi (`FR-NOTIF-03`).

### 2.4 Perilaku halaman kunci

**Daftar lowongan.** Default: tab Rekomendasi, urut skor tertinggi, hanya lowongan aktif yang eligible dan bukan duplikat. Tab Semua menampilkan state pipeline sebagai badge berkelompok (Antre, Gagal ambil detail, Gagal analisis, Perlu analisis ulang, Tidak dapat dinilai, Ter-exclude) dan kondisi khusus (Level tidak diketahui, Jenis tidak diketahui, Profil versi lama, Prompt/model versi lama, Profil belum lengkap, Dianalisis terlambat, Skor dibatasi peran, dan lainnya). Lowongan yang belum pernah dibuka tampil sebagai **baru**; membuka detail menandainya **sudah dilihat** (`jobs_posting.viewed_at` diisi sekali; tautan email tidak mengisinya; `FR-LIST-14`). Filter baru/sudah dilihat memakai `viewed_at IS NULL`.

**Banner.** Di atas daftar, sistem menampilkan satu atau lebih banner: profil belum lengkap; notifikasi lowongan mati beserta alasannya (release gate belum lulus, pause kualitas, profil belum lengkap, kanal email belum terkonfigurasi, kanal email dijeda); bagian yang belum dikonfigurasi (profil LLM, email) beserta tautan ke bagiannya (`FR-SETTINGS-12`); jeda biaya (banner terpisah, tidak mematikan notifikasi); mode token (batas biaya nonaktif karena satu slot belum berharga lengkap, menyebut slotnya); LLM berhenti karena kunci/kredit ditolak; backlog guard; sumber bermasalah (`NFR-UX-06`, `FR-LLM-09`, `FR-LLM-14`, `FR-SETTINGS-08`).

**Detail lowongan.** Bagian Header, Ringkasan kecocokan, dan Reasoning selalu terlihat. Ringkasan menampilkan alasan `tidak_dapat_dinilai` bila ada; bagian Dasar penilaian menampilkan `tahap_gagal`, versi, serta dua tanggal acuan berlabel (`duration_reference_date` untuk durasi, `age_reference_date` untuk umur, `FR-AI-28`). Persyaratan terbuka default; Skill gap dan Deskripsi asli collapsible. Isi lowongan hanya tampil sebagai teks biasa (`NFR-SEC-16`).

**Login dan `/setup`.** Login memvalidasi password lebih dulu. Bila TOTP aktif, setelah password benar pemilik memasukkan kode TOTP 6 digit atau satu kode pemulihan (`FR-AUTH-13`); kode pemulihan yang dipakai langsung hangus; kode TOTP yang sudah diterima ditolak bila dipakai lagi (anti-replay). Bila TOTP belum aktif, password benar langsung membuat sesi tanpa langkah TOTP. Ada tiga pembatas login (`FR-AUTH-09`): (a) per IP 5 kegagalan/15 menit dengan jendela tetap, setelah itu semua percobaan dari IP itu ditolak 429 sampai jendela berakhir termasuk kredensial benar, dan percobaan selama ditahan tidak memperpanjang jendela; (b) per akun 20 kegagalan/60 menit dengan jendela tetap, setelah itu verifikasi berikutnya diserialkan lewat lock per akun tanpa sleep; (c) **pembatas tahap TOTP per akun** maksimal 10 kode TOTP atau kode pemulihan salah dalam jendela tetap 60 menit sejak kegagalan pertama, dari IP mana pun, hanya bila TOTP aktif—setelah ambang, `POST /login/totp` ditolak 429 sampai jendela berakhir termasuk untuk kode yang benar, dan kegagalan selama ditahan tidak memperpanjang jendela. Kegagalan password, kode pemulihan, dan username salah dihitung pada pembatas per IP dan per akun; kegagalan TOTP/kode pemulihan juga dihitung pada pembatas (c) bila TOTP aktif. Login lengkap (password dan, bila TOTP aktif, TOTP/kode pemulihan lolos) mereset hitungan dan jendela ketiga pembatas. `user:reset` mereset pembatas (c) dan pembatas aktivasi TOTP. Kegagalan `/setup` (termasuk `/setup/totp`) dan konfirmasi password tidak dihitung pada ketiga pembatas login; `/setup` dan `/setup/totp` memakai pembatasnya sendiri 5 kegagalan/15 menit per IP. **Alur `/setup`:** `GET /setup` selalu menampilkan form awal, tidak pernah form konfirmasi TOTP atau rahasia TOTP/kode pemulihan, dan hanya tersedia selama belum ada akun aktif atau pemulihan `user:reset` berlangsung. `POST /setup` selalu memvalidasi kode setup aktif dan username/password, lalu menimpa atau membuang payload `/setup` tertunda yang lama. Jalur default (tanpa `skip_totp`) hanya menyimpan data tertunda ke sesi server (`setup_code_id`, username, hash password argon2id, rahasia TOTP terenkripsi `APP_KEY`, dan 10 hash kode pemulihan argon2id), belum menulis `users`, lalu respons menampilkan rahasia TOTP (QR/teks), 10 kode pemulihan plain text sekali, dan form konfirmasi TOTP. Jalur `skip_totp=1` langsung membuat akun aktif (`login_enabled=true`, `totp_secret=NULL`, `totp_last_used_step=NULL`), tanpa rahasia TOTP atau kode pemulihan, menghanguskan kode setup (`used_at`), menghapus payload tertunda, dan mengarahkan ke `/login` tanpa membuat sesi. `POST /setup/totp` hanya menerima payload tertunda yang sah, memeriksa kode setup masih aktif, dan bila TOTP valid menjalankan satu transaksi: menulis/memperbarui `users` (`login_enabled=true`), mengisi `totp_last_used_step` dengan langkah waktu kode yang diterima, menulis 10 `recovery_codes`, mengisi `setup_codes.used_at`, lalu menghapus data tertunda dari sesi. TOTP salah tidak menulis apa pun dan tidak menghanguskan kode setup; bila kode setup sudah diganti atau dipakai, payload tertunda dihapus dan permintaan ditolak. `login_enabled` tetap salah sampai TOTP valid atau jalur lewati berhasil. Tidak ada `/setup/cancel`. **Aktivasi TOTP dari Pengaturan:** di bagian Akun, status TOTP ditampilkan. Bila belum aktif, tombol **Aktifkan TOTP** meminta password saat ini (kesalahan dihitung pada pembatas konfirmasi password); setelah password benar, `POST /settings/akun/totp` membuat rahasia TOTP baru, menyimpannya terenkripsi `APP_KEY` di payload sesi (`user_id`, rahasia), dan menampilkan QR/teks. `POST /settings/akun/totp/confirm` dengan kode valid menjalankan satu transaksi: menulis `users.totp_secret`, mengisi `totp_last_used_step` dengan langkah waktu kode yang diterima, membuat dan menulis 10 `recovery_codes`, membatalkan semua sesi lain (sesi saat ini tetap), menghapus payload tertunda, lalu menampilkan 10 kode pemulihan plain text sekali. Kode salah dihitung pada pembatas aktivasi TOTP per akun (5 kegagalan/15 menit, jendela tetap), tidak menulis apa pun, dan tidak membatalkan sesi lain; bila TOTP sudah aktif, tidak ada tombol nonaktifkan atau ganti dan pendaftaran ulang hanya lewat `user:reset` (`FR-AUTH-10`–`13`).

**Profil.** Form per kelompok. Setiap entri pengalaman/proyek punya ID buram yang stabil. Saat disimpan, backend menghitung hash profil-LLM; bila hash berubah, versi profil naik dan satu gelombang analisis ulang dijadwalkan lewat job idempoten dengan kunci debounce tetap (bukan per hash); saat profil lengkap kembali juga dijadwalkan satu gelombang dengan kunci yang sama dan hanya analisis yang versinya usang yang ditandai.

**Sumber.** Status Belum dites/Aktif/Bermasalah/Nonaktif. Tombol Tes sumber menampilkan status **antre/berjalan/selesai/gagal** dari `source_test_results.status` dengan polling; batas 180 detik dihitung dari `started_at`, bukan dari antre. Hasil terakhir (`passed`, `result`, `ran_at`) tidak ditimpa selama status `queued`/`running`; hasil baru ditulis saat selesai/gagal. Tombol Jalankan sekarang nonaktif bila terkunci; tombol Tes sumber juga ditolak bila sumber sedang di-crawl.

**Pengaturan.** Satu halaman dengan tujuh bagian (menu samping di desktop; di HP daftar bagian yang membuka satu layar per bagian). **Notifikasi**: threshold (default 65, rentang 65–100), jam digest (format `HH:MM` WIB, rentang 00:00–23:59, default 08:00), N digest (default 10, rentang 1–50), plafon email harian wajib (default 100, rentang 1–1000, tidak dapat dikosongkan), cadangan operasional (default 10, rentang 1 sampai plafon−1, harus < plafon; simpan ditolak bila cadangan ≥ plafon), batas email individual per run (default 10, rentang 1–10, hanya dapat diturunkan), status operasional turunan (bukan toggle), banner pause beserta tombol Lanjutkan. **Email**: SMTP satu-satunya transport MVP (host, port, kredensial), pengirim, penerima, Kirim email uji; validasi saat simpan hanya format dan aturan alamat, bukan kredensial SMTP, dan UI menampilkan petunjuk "disarankan kirim email uji". **LLM**: daftar profil, Tes koneksi per profil, pilihan profil aktif per slot, evaluasi gate dua tahap (progres, hasil agregat, pemakaian hold-out per `test_set_version` aktif, peringatan biaya bila harga belum lengkap, status fixtures `lengkap: 40+10+10`). **Daftar acuan**: tab bidang, wilayah, jurusan, sertifikasi, dan kata kunci Program Pelatihan (dengan `match_mode`); draf, pratinjau dampak, Terapkan; impor/ekspor YAML dengan skema ketat satu `list_kind` per berkas (versi 1, batas 256 KB, parser aman; satu item tidak valid menolak seluruh berkas dengan pesan baris/item; impor hanya menulis draf dan berlaku setelah Terapkan; §4.6). **Penilaian**: aturan lanjutan dengan peringatan bahwa mengubahnya mematikan notifikasi sampai evaluasi lulus. **Operasional**: frekuensi crawl (default 6 jam, rentang 1–24 jam), kuota AI harian `ai_daily_cap` (default 100, rentang 1–100), target dan cap biaya (rentang 0,01–1000,00 USD/bulan, target ≤ cap) beserta ambang peringatan (default 80% dari cap, rentang 1–99, harus <100); UI menampilkan peringatan bila kuota efektif hasil hitung 0 dan memakai kuota efektif minimal 1. **Akun**: username dan password; status TOTP (**TOTP aktif** atau **TOTP belum aktif**); tombol **Aktifkan TOTP** hanya bila belum aktif (password saat ini, kode valid, 10 kode pemulihan sekali, semua sesi lain dibatalkan); TOTP tetap berlaku saat password berubah; bila TOTP sudah aktif tidak ada tombol nonaktifkan/ganti dan pendaftaran ulang hanya lewat `user:reset` di server (`FR-AUTH-11`, `FR-AUTH-13`). Field rahasia tidak pernah menampilkan nilai, hanya status "terisi"; aksi yang mengganti tujuan koneksi meminta password dan mengosongkan rahasia lama; mengganti alamat penerima hanya meminta password dan rahasia tetap (`FR-SETTINGS-13`).

**Kartu Setup.** Di halaman utama selama belum semua hijau: lima langkah (profil LLM, email, profil, sumber pertama, evaluasi kualitas) dengan status belum/terisi/teruji dan tautan ke bagiannya; status "teruji" hanya untuk penyedia LLM (Tes koneksi menyimpan `last_test_ok`), sedangkan langkah email maksimal "terisi" dan menampilkan petunjuk "disarankan kirim email uji". Tidak ada wizard wajib; urutan bebas, dan kartu hilang setelah semuanya selesai (`FR-SETTINGS-12`).

### 2.5 Pipeline lowongan

State pipeline terpisah dari status lowongan (aktif/kedaluwarsa/tidak diketahui).

```mermaid
stateDiagram-v2
    [*] --> menunggu_detail: link ditemukan
    menunggu_detail --> detail_ok: fetch berhasil
    menunggu_detail --> detail_gagal: tiga percobaan gagal
    detail_gagal --> menunggu_detail: coba lagi
    detail_ok --> menunggu_ekstraksi
    menunggu_ekstraksi --> menunggu_analisis: teks cukup, lolos prefilter dan layak dinilai
    menunggu_ekstraksi --> dikecualikan: bukan lowongan atau prefilter atau gerbang
    menunggu_ekstraksi --> tidak_dapat_dinilai: teks_pendek atau tanpa_requirement atau requirement_kurang atau coverage_rendah
    menunggu_ekstraksi --> analisis_gagal: tiga run gagal validasi (tahap_gagal=ekstraksi)
    menunggu_analisis --> dianalisis: validasi berhasil
    menunggu_analisis --> dikecualikan: prefilter atau gerbang gagal
    menunggu_analisis --> tidak_dapat_dinilai: alasan tidak dapat dinilai berlaku
    menunggu_analisis --> analisis_gagal: tiga run gagal validasi (tahap_gagal=analisis)
    analisis_gagal --> menunggu_analisis: coba lagi atau versi analisis berubah
    analisis_gagal --> menunggu_ekstraksi: versi ekstraksi atau daftar acuan ekstraksi berubah
    analisis_gagal --> dikecualikan: prefilter atau gerbang gagal sebelum retry
    dianalisis --> perlu_analisis_ulang: profil atau prompt atau model berubah
    dianalisis --> dikecualikan: prefilter atau gerbang gagal saat recompute
    perlu_analisis_ulang --> menunggu_analisis
    perlu_analisis_ulang --> dikecualikan: prefilter atau gerbang gagal saat recompute
    dikecualikan --> menunggu_ekstraksi: pengecualian URL dihapus dan detail sudah ada tetapi ekstraksi valid tidak tersedia
    dikecualikan --> menunggu_detail: pengecualian URL dihapus dan detail belum ada
    dikecualikan --> menunggu_analisis: prefilter/gerbang lolos kembali dan belum ada analisis
    dikecualikan --> dianalisis: prefilter/gerbang lolos kembali dan analisis current cocok versi
    dikecualikan --> perlu_analisis_ulang: prefilter/gerbang lolos kembali tetapi analisis versi lama
    dikecualikan --> tidak_dapat_dinilai: prefilter/gerbang lolos kembali tetapi alasan tidak dapat dinilai berlaku
```

| State | Arti | Dipicu/diproses oleh |
|---|---|---|
| `menunggu_detail` | Link ditemukan, detail belum diambil | Collector (`FetchDetailJob`) |
| `detail_ok` | Detail berhasil; `first_seen` dicatat | Collector |
| `detail_gagal` | Tiga percobaan gagal; lowongan tetap disimpan | Collector; retry manual/pemulihan sumber |
| `menunggu_ekstraksi` | Menunggu ekstraksi AI (tanpa profil); teks <300 karakter langsung keluar ke `tidak_dapat_dinilai` tanpa LLM | Pipeline worker |
| `menunggu_analisis` | Menunggu analisis AI (dengan profil lengkap); prefilter/gerbang dicek lagi tepat sebelum analisis | Pipeline worker |
| `dianalisis` | Skor tersimpan | Pipeline worker |
| `tidak_dapat_dinilai` | Tanpa skor; satu alasan terstruktur dengan prioritas `teks_pendek` → `tanpa_requirement` → `requirement_kurang` → `coverage_rendah` | Inti penilaian sebelum/setelah ekstraksi |
| `analisis_gagal` | Tiga run gagal validasi; `tahap_gagal` (`ekstraksi`/`analisis`) menyimpan tahap; prefilter/gerbang dicek sebelum retry | Pipeline worker |
| `perlu_analisis_ulang` | Skor lama tampil dengan badge; dapat menjadi `dikecualikan` bila prefilter/gerbang gagal | Perubahan profil/prompt/model |
| `dikecualikan` | Bukan lowongan, atau prefilter/gerbang; `excluded_reason` (`bukan_lowongan`/`prefilter`/`gerbang`) menentukan jalur keluar. `bukan_lowongan` hanya keluar lewat penghapusan pengecualian URL; `prefilter`/`gerbang` keluar lewat `RecomputeEligibilityJob` dua arah | Inti penilaian atau ekstraksi; `RecomputeEligibilityJob` |

**Auto-retry dan recompute.** `tahap_gagal=ekstraksi` → `menunggu_ekstraksi` bila prompt/model ekstraksi atau versi/hash daftar acuan yang dipakai ekstraksi (bidang, wilayah, jurusan, sertifikasi; kata kunci Program Pelatihan tidak dihitung) berubah; `tahap_gagal=analisis` → `menunggu_analisis` bila prompt/model analisis atau `rules_hash` berubah, dan → `menunggu_ekstraksi` bila prompt/model ekstraksi atau daftar acuan ekstraksi berubah; bila perubahan mengenai kedua tahap, ekstraksi menang. `validation_failure_count` direset 0 hanya pada auto-retry karena perubahan versi, tidak pada retry manual. Retry manual maksimal 3 per hari per lowongan, tidak mereset hitungan, dan memberi satu percobaan tambahan; bila gagal lagi lowongan kembali ke `analisis_gagal` (`FR-COLLECT-15`, `FR-COLLECT-19`).

**Recompute luar hash dua arah.** `RecomputeEligibilityJob` (backend, tanpa LLM) memakai `excluded_reason` untuk keluar dari `dikecualikan` (`prefilter`/`gerbang` saja): tahun lahir/IPK/tahun lulus → recompute gerbang; preferensi/bidang target/tanggal pengalaman → recompute prefilter. Lowongan `dianalisis`, `menunggu_analisis`, dan `perlu_analisis_ulang` yang kini gagal menjadi `dikecualikan`; bila lolos kembali, state mengikuti kondisi: `tidak_dapat_dinilai` bila `not_assessable_reason` berlaku, `perlu_analisis_ulang` bila analisis versi lama, `dianalisis` bila analisis current cocok versi, atau `menunggu_analisis` bila belum ada analisis. `bukan_lowongan` tidak pernah keluar otomatis; menghapus pengecualian URL mengubah state job lama (termasuk job `kedaluwarsa`) ke `menunggu_ekstraksi` bila detail ada, atau `menunggu_detail` bila detail belum ada; bila ekstraksi valid dengan `content_hash` sama tersedia (bukan `bukan_lowongan`), job langsung ke `menunggu_analisis` tanpa panggilan LLM. Bila AI masih mengembalikan `bukan_lowongan`, job kembali `dikecualikan`. Semua pemilih pekerjaan collector/pipeline melewati `jobs.status = kedaluwarsa` walau `pipeline_state = menunggu_detail`.

### 2.6 Aturan penilaian

Aturan skor, cap peran, kategori, tidak dapat dinilai, gerbang, prefilter, confidence, dan durasi pengalaman didefinisikan di SRS (FR-AI-03–16, FR-AI-28, FR-PROFILE-10) dan tidak diulang. Seluruhnya dihitung oleh inti penilaian (§3.7); ekstraksi mengeluarkan `is_ambiguous`, `scope`, dan `gate_strictness`, sedangkan analisis hanya menilai status dan bukti tiap requirement (FR-AI-01, FR-AI-03). Requirement gerbang dievaluasi untuk eligibility tetapi dikeluarkan dari skor, coverage, dan syarat minimal 2 requirement; `nilai_peran` bukan requirement; soft skill digabung sebagai kategori `lainnya` berbobot 1 (3 bila wajib).

### 2.7 Aturan notifikasi

Syarat eligibility, kanal (individual/digest), jendela kandidat berbasis waktu efektif, batas 10 email individual per run, plafon harian wajib, status operasional turunan, serta kunci `dedupe_key` didefinisikan di SRS (FR-NOTIF-02–17, FR-SETTINGS-08/09, FR-AI-24). Diwujudkan oleh `NotificationRules` (§3.7), outbox berbasis tarik (§3.10), dan tabel `job_notification_state` (termasuk `eligible_at`, `candidate_window_started_at`) serta `profile_incomplete_intervals` (§4.3, §4.5).


### 2.8 Kondisi khusus dan mekanisme desainnya

Perilaku setiap kondisi didefinisikan di SRS; tabel ini hanya menunjuk mekanisme desainnya.

| Kondisi | Requirement (SRS) | Mekanisme desain |
|---|---|---|
| Profil tidak lengkap | FR-PROFILE-07, FR-COLLECT-17 | `PipelineTick` melewati analisis bila `profiles.is_complete` salah; interval dicatat di `profile_incomplete_intervals`. "Tidak ada preferensi" dihitung terisi per dimensi; dimensi kosong tetap membuat profil belum lengkap |
| Release gate belum lulus / ganti model | FR-AI-24, FR-LLM-10, FR-LLM-11 | Pasangan profil aktif (`version_hash` + `structured_mode` tiap slot) dan `rules_hash` dibandingkan dengan `validated_versions` saat start dan setiap kali profil aktif, `structured_mode`, atau aturan penilaian (tingkat S) berubah; hasilnya menjadi flag di `system_flags`. Mengubah `structured_mode` tidak mengubah `version_hash` tetapi menandai evaluasi usang dan mematikan notifikasi lowongan sampai evaluasi ulang lulus; mengedit profil produksi tidak membuat evaluasi usang (`FR-LLM-18`) |
| Status notifikasi lowongan | FR-SETTINGS-08, FR-NOTIF-10, FR-NOTIF-14 | `ConfigurationStatus` menurunkan nilai efektif = release gate lulus ∧ tidak ada pause kualitas ∧ profil lengkap ∧ kanal email terkonfigurasi ∧ kanal tidak dijeda; bukan toggle; jeda biaya tidak termasuk; banner menampilkan alasan bila mati |
| Kanal email dijeda / belum terkonfigurasi | FR-NOTIF-14, FR-NOTIF-18, FR-SETTINGS-09 | Flag kanal di `system_flags` dari pemetaan error SMTP; notifikasi lowongan efektif mati, analisis dan jendela kandidat tetap berjalan; pesan operasional hanya masuk banner web dan log; tombol Lanjutkan setelah email uji berhasil |
| Ambang peringatan (default 80% dari cap) / 100% cap | NFR-COST-06 | Reservasi anggaran di `LlmClient` sebelum panggilan hanya saat mode biaya aktif; status biaya di `system_flags`; jeda biaya tidak mematikan notifikasi lowongan dan banner biaya tampil terpisah (`FR-SETTINGS-08`) |
| Harga model belum lengkap | FR-LLM-09, NFR-COST-06/07 | **Mode token**: bila harga kedua slot tidak lengkap (salah satu slot belum berharga lengkap), slot tanpa harga tidak dihitung biayanya, ambang biaya dan pesan operasional biaya nonaktif, kuota efektif = `operational.ai_daily_cap`, token tetap dicatat, banner permanen menyebut slot yang belum berharga |
| Penyedia menolak (401/402/403) | FR-LLM-14 | Flag `llm_halted` (§3.8) |
| Penyedia gangguan | FR-AI-26 | Retry dan circuit breaker di `LlmClient`; `provider_failure_count` terpisah dari `validation_failure_count`. Gangguan >1 jam hanya menunda + satu pesan operasional per hari WIB (`FR-NOTIF-15`); tidak dengan sendirinya memberi badge "Dianalisis terlambat" |
| Runtime monitor melewati ambang | FR-AI-27 | `MonitorEvaluationJob` menulis pause kualitas ke `system_flags` |
| Sumber gagal berulang | FR-COLLECT-12, FR-SOURCE-05 | `failure_streak` dan `transient_streak` di `sources`. Tes ulang gagal pada sumber Aktif tetap Aktif, hasil disimpan sebagai peringatan, baseline dan hitungan tidak direset, crawl terjadwal tetap jalan; sumber Aktif hanya menjadi Bermasalah lewat aturan kegagalan collector |
| Penurunan drastis link | FR-COLLECT-11 | `crawl_runs.drastic_drop` menahan pembaruan kedaluwarsa |
| Backlog analisis | FR-COLLECT-18 | Pemeriksaan jumlah `menunggu_analisis` oleh `FetchDetailJob` dan `/sources/{id}/run`; flag backlog guard |
| Dianalisis terlambat | FR-COLLECT-18, FR-NOTIF-08/11 | Definisi tunggal: dianalisis >3×24 jam waktu efektif sejak `first_seen`; `window_closed_at` dan `EffectiveTime` (§4.5). Lowongan terlambat tetap di web dengan badge dan tidak dinotifikasi |
| Kandidat lewat jendela kandidat | FR-NOTIF-08 | `SendOutboxJob`/`BuildDigestJob` mencatat log terstruktur "kandidat kedaluwarsa tanpa terkirim" saat jendela kandidat berakhir; tidak ada state atau badge khusus di web |
| Analisis gagal | FR-COLLECT-15, FR-COLLECT-19 | `tahap_gagal` (`ekstraksi`/`analisis`); auto-retry per tahap saat versi berubah; `validation_failure_count` direset 0 hanya pada auto-retry karena perubahan versi; retry manual satu percobaan tambahan tanpa reset |
| Tes sumber saat crawl | FR-COLLECT-14 | `TestSourceJob` di antrean collector memakai satu dari 2 slot paralel, `render_lock`, jeda per-domain, dan `source_locks` yang sama; ditolak tanpa menunggu bila sumber sedang di-crawl; crawl terjadwal saat tes sumber yang sama berjalan ditunda ke siklus berikutnya dan bukan kegagalan |
| Render tidak tersedia (sandbox gagal) | NFR-SEC-16, FR-COLLECT-05 | Jalur render dinonaktifkan seluruhnya; hanya fetch statis. Penemuan statis yang memerlukan render menandai sumber `butuh_render` dan menggagalkan tes/crawl dengan alasan butuh render; teks statis <300 karakter: sumber bertanda `butuh_render` → sumber gagal, sumber lain → lowongan langsung `tidak_dapat_dinilai` alasan `teks_pendek` tanpa panggilan LLM |
| Belum dikonfigurasi | FR-SETTINGS-06, 12 | `ConfigurationStatus` menurunkan status per kelompok (LLM: kedua slot punya profil aktif, kunci terisi, dan `last_test_ok` profil lulus; email: field wajib lengkap dan valid tanpa uji kredensial SMTP; profil); `PipelineTick` melewati tahap yang kelompoknya belum siap; banner dan kartu Setup (langkah email maksimal "terisi" dengan petunjuk "disarankan kirim email uji", "teruji" hanya untuk LLM) |
| Aturan penilaian (S) berubah | FR-SETTINGS-14, FR-AI-25 | `RescoreJob` menghitung ulang tanpa LLM; `rules_hash` baru yang belum tervalidasi mematikan gate; kembali ke hash yang pernah tervalidasi menyalakannya lagi |
| Daftar acuan diterapkan | FR-SETTINGS-10, FR-AI-17, FR-AI-15 | Terapkan menulis `reference_list_versions` append-only dan memindahkan `applied_version`; `ApplyReferenceListJob` menjadwalkan ekstraksi ulang prioritas rendah untuk daftar yang dipakai ekstraksi (bidang, wilayah, jurusan, sertifikasi) + evaluasi ulang prefilter/gerbang; perubahan kata kunci Program Pelatihan hanya memicu penentuan ulang jenis + evaluasi ulang prefilter; versi daftar dicatat sebagai informasi, tidak menyentuh gate |
| Evaluasi berjalan | FR-LLM-17, FR-AI-29 | Satu evaluasi pada satu waktu: evaluasi kedua dari web/CLI ditolak selama ada baris `evaluation_runs` berstatus `queued`/`running` (tanpa tabel lock); profil kandidat dan bagian Penilaian ditolak untuk diedit; pengaturan dibekukan sebagai snapshot; run `running` yang melewati durasi maksimum (default 6 jam, tingkat T) ditandai `failed` dan dapat dibatalkan manual (§3.14) |

### 2.9 Pesan operasional

Daftar pesan operasional didefinisikan di SRS (FR-NOTIF-15). Status operasional adalah status turunan: aktif otomatis bila kanal email terkonfigurasi dan tidak dijeda, ditampilkan di UI, bukan toggle manual (FR-SETTINGS-09). Pesan masuk outbox dengan `kind` `operational` dan `dedupe_key` satu kali per jenis per hari WIB dengan entitasnya (tabel §3.10). Bila status operasional belum aktif, atau kanal email dijeda (kredensial atau akses ditolak, FR-NOTIF-14), pesan hanya masuk banner web dan log; banner menyebut bahwa kandidat dapat kedaluwarsa tanpa terkirim.


### 2.10 Kriteria selesai alur utama

Dirinci di SRS Lampiran B (`AC-01`–`AC-07`) dan dipetakan ke pengujian di §8.8.

---

## 3. Architecture design

### 3.1 Gaya dan prinsip

| Prinsip | Penerapan |
|---|---|
| **Modular monolith** | Satu aplikasi Laravel, satu image, banyak peran (web, worker, collector, CLI) lewat perintah berbeda. Tidak ada layanan mikro. |
| **Database sebagai pusat integrasi** | Web, worker, dan collector tidak saling memanggil. Mereka bertukar pekerjaan lewat tabel (antrean, state pipeline, outbox, lock). |
| **Inti deterministik dipisah dari I/O** | Skor, gerbang, prefilter, confidence, dan eligibility ada di `App\Core` tanpa database, jaringan, atau facade. Web, worker, dan CLI evaluasi memakai kode yang sama persis. |
| **LLM adalah komponen tidak tepercaya** | Keluaran divalidasi skema dan kutipan; LLM tidak memberi skor; isi lowongan tidak boleh mengubah aturan. |
| **Idempotensi** | Setiap pekerjaan memeriksa state sebelum bertindak, sehingga dijalankan ulang aman setelah crash atau restart. |
| **Gagal ke arah aman** | Ragu di prefilter = lolos; gerbang tak terverifikasi = lolos dengan confidence turun; notifikasi mati bila validasi tidak ada. |
| **Pengaturan, bukan hardcode** | Default di kode, override di database lewat web; rahasia terenkripsi di database; hanya kredensial infrastruktur di environment; bidang/wilayah/jurusan/sertifikasi di daftar acuan (database). |

### 3.2 Gambaran sistem

```mermaid
flowchart LR
    U["Pemilik (browser / HP)"] -->|"HTTPS 443"| C["Caddy: HTTPS + file statis"]
    C -->|"FastCGI"| W["web: PHP-FPM, Laravel, Inertia"]
    W --> DB[("MySQL 8.4")]
    WK["worker: antrean default + evaluation + scheduler"] --> DB
    CL["collector: antrean collector, 2 proses"] --> DB
    CL -->|"HTTP/HTTPS + Chrome headless"| S["Situs career"]
    WK -->|"HTTPS"| L["Penyedia LLM"]
    WK -->|"SMTP"| M["Penyedia email SMTP"]
    CLI["CLI sekali jalan: llm:check, notify:check, eval:run, user:reset, backup:run"] --> DB
    CLI --> L
    CLI -->|"S3 API"| B[("Penyimpanan S3-compatible")]
    M -. "email berisi link" .-> U
```

Lima container berjalan terus: **Caddy**, **web**, **worker**, **collector**, **MySQL**. CLI dan backup dijalankan sekali jalan dari image aplikasi yang sama.

### 3.3 Komponen dan modul

Pemetaan komponen konseptual ke modul aplikasi:

| Komponen konseptual | Modul / lokasi | Tanggung jawab |
|---|---|---|
| Web UI | `App\Http` (controller Inertia) + `resources/js` (React, TypeScript, MUI) | Halaman, form, validasi input, resource/DTO ke halaman |
| Auth | Autentikasi bawaan Laravel + kode setup (`setup-code:issue`, alur `/setup`, `user:reset`) + TOTP (RFC 6238) | Satu akun di database dibuat lewat kode setup; TOTP aktif secara default tetapi dapat dilewati sebelum rahasia dibuat, dan dapat diaktifkan dari Pengaturan → Akun (data tertunda hanya di sesi server, `users` ditulis dalam satu transaksi setelah TOTP valid atau langsung pada jalur lewati), sesi database, CSRF, tiga pembatas login (per IP dan per akun memakai IP klien nyata dari trusted proxy Caddy, ditambah pembatas tahap TOTP per akun lintas IP hanya bila TOTP aktif) dan pembatas aktivasi TOTP per akun, kode pemulihan sekali pakai hanya bila TOTP aktif, anti-replay |
| Source Registry | `App\Collection\Sources` | Model dan aturan sumber, status, pengecualian URL |
| Job Collector | `App\Collection` | Penemuan URL, filter URL, ambil detail, baca JSON-LD `JobPosting` (FR-COLLECT-21), normalizer dengan kata kunci Program Pelatihan dari payload job, kunci dan batas crawl, `TestSourceJob` (kunci & slot yang sama dengan crawl) |
| Source Monitor | `App\Collection\Monitor` | Penghitung kegagalan, baseline link, soft-404 (`SoftNotFoundRecheckJob`), kedaluwarsa, pengecekan ringan 14 hari (`LightRecheckJob`) |
| Job Normalizer | `App\Collection\Normalize` | Pembersihan teks, kanonikalisasi URL, hash konten, deteksi pemicu render, pembacaan JSON-LD `JobPosting` yang lolos pemeriksaan sebelum ekstraksi (`FR-COLLECT-21`) |
| Deduplication | `App\Collection\UrlCanonicalizer` (dedupe lanjutan ditunda) | Deduplikasi URL terkanonikalisasi |
| AI Extraction Service | `App\Extraction` | Prompt ekstraksi, panggilan slot `extraction`, simpan hasil termasuk `is_ambiguous`, `scope`, `gate_strictness`, `fields`, `level`, `published_at`, `salary_text` |
| Matching Engine | `App\Core` | Skor, gerbang, prefilter (`ReferenceConfig`), confidence, kategori, waktu efektif, eligibility (murni) |
| AI Analysis Service | `App\Analysis` | Prompt analisis, panggilan slot `analysis`, validasi kutipan, simpan hasil (hanya status + bukti per requirement) |
| LLM adapter | `App\Llm` | Antarmuka tunggal, dua adapter, normalisasi error, biaya/mode token, pencatatan |
| Evaluation Harness | `App\Evaluation` | Eval web dan `eval:run` (gate dua tahap otomatis dalam satu grup), penjagaan satu evaluasi pada satu waktu lewat status run, validasi fixtures (termasuk snapshot profil evaluasi), metrik agregat, catatan hasil |
| Version Registry | `App\Evaluation\VersionRegistry` | Catatan versi tervalidasi dan perbandingan dengan pasangan profil aktif (`version_hash` + `structured_mode` per slot) dan `rules_hash` |
| Runtime Monitor | `App\Monitoring` | Metrik jendela 50 lowongan, ambang, pause, flag sistem |
| Notification Service + Outbox | `App\Notification` | Eligibility kirim, outbox berbasis tarik (`SendOutboxJob`, `BuildDigestJob`), `dedupe_key`, log "kandidat kedaluwarsa tanpa terkirim", pengirim email (mailer) |
| Scheduler | `routes/console.php` (penjadwal Laravel) | Jadwal kerja berkala dalam WIB |
| Pengaturan | `App\Settings` | Definisi dan default di kode, override di database, versi append-only, rahasia terenkripsi, validasi, snapshot per pekerjaan (§3.13) |
| Daftar acuan | `App\Reference` | Draf, pratinjau dampak, Terapkan (`reference_list_versions`), `ReferenceConfig`, arsip, impor/ekspor YAML dengan validasi skema ketat (satu `list_kind` per berkas, batas 256 KB, parser aman, penolakan seluruh berkas bila satu item salah, tulis draf saja), kata kunci Program Pelatihan dengan `match_mode` (§4.6) |

### 3.4 Proses runtime

| Container | Perintah | Proses | Antrean | Peran | Batas memori awal | Restart |
|---|---|---|---|---|---|---|
| `caddy` | Caddy | 1 | — | HTTPS, file statis hasil build, meneruskan ke web | ±64 MB | `unless-stopped` |
| `web` | PHP-FPM | pool FPM | — | Melayani halaman Inertia dan form | ±384 MB | `unless-stopped` |
| `worker` | Supervisor | `queue:work --queue=default`, `queue:work --queue=evaluation`, dan `schedule:work` | `default`, `evaluation` | Ekstraksi, analisis, notifikasi, pemeriksaan harian, monitor, evaluasi, tes koneksi | ±512 MB | `unless-stopped` |
| `collector` | Supervisor | 2× `collector:work` (antrean `collector`) | `collector` | Crawl, tes sumber, ambil detail, render | ±1,2 GB | `unless-stopped` |
| `db` | MySQL | 1 | — | Penyimpanan, antrean, lock | ±768 MB | `unless-stopped` |

- Proses antrean dibatasi umurnya (restart berkala menurut waktu dan jumlah pekerjaan) agar memori PHP tidak membengkak.
- Penjadwal hanya berjalan di `worker` (satu instance). Setiap pekerjaan terjadwal bersifat idempoten.
- Antrean `evaluation` memakai satu proses, sehingga satu run evaluasi berjalan pada satu waktu dan tidak menghambat antrean `default` (§3.14). Evaluasi dari CLI memeriksa baris `evaluation_runs` berstatus `queued`/`running` yang sama sehingga tidak pernah berjalan bersamaan dengan evaluasi web.
- Semua container menunggu MySQL sehat sebelum start; `web`, `worker`, `collector`, dan `db` punya healthcheck.

### 3.5 Antrean dan penjadwal

**Antrean.** Antrean bawaan Laravel di database dengan tiga antrean bernama:

| Antrean | Dikerjakan oleh | Pekerjaan |
|---|---|---|
| `collector` | container `collector` | `CrawlSourceJob`, `FetchDetailJob`, `TestSourceJob`, `SoftNotFoundRecheckJob`, `LightRecheckJob` |

Koneksi antrean `collector` (driver database) memakai `retry_after = 15000` detik (4 jam 10 menit) dan `CrawlSourceJob::$timeout = 14700` detik (4 jam 5 menit), di atas anggaran internal 4 jam; `TestSourceJob` memakai batas 180 detik dari `started_at`. Koneksi ini tidak dipakai antrean `default`/`evaluation`, sehingga `retry_after` koneksi lain tetap normal.
| `default` | container `worker` | `PipelineTick`, `ReanalysisWaveJob`, `RecomputeEligibilityJob`, `SendOutboxJob`, `BuildDigestJob`, `DeadlineExpiryJob`, `MonitorEvaluationJob`, `PurgeRetentionJob`, `LockSweeperJob`, `DueWorkDispatcher`, `RescoreJob`, `ApplyReferenceListJob`, `TestLlmConnectionJob`, `SendTestEmailJob` |
| `evaluation` | container `worker` | `EvaluationRunJob`, `EvaluateCaseJob` (per kasus) |

**Pipeline berbasis tarik (pull).** Ekstraksi dan analisis tidak dimasukkan ke antrean per lowongan. `PipelineTick` (tiap menit dan setelah crawl selesai) memilih lowongan berikutnya dari database mengikuti prioritas dan kuota, mengklaimnya dengan penguncian baris (`FOR UPDATE SKIP LOCKED`), lalu memprosesnya. Pendekatan ini dipilih karena aturan prioritas di `FR-COLLECT-16` tidak bisa dinyatakan sebagai urutan antrean biasa:

1. Lowongan baru yang boleh dinotifikasi.
2. Re-analysis lowongan dalam jendela (sisa jendela terpendek dulu; yang sudah dinotifikasi paling akhir).
3. Backlog yang belum dianalisis.
4. Re-analysis di luar jendela.

Di dalam satu prioritas berlaku FIFO `first_seen`. Prioritas itu juga berlaku saat backfill besar: aktivasi sumber atau backfill hanya memakai sisa kuota harian setelah lowongan baru (prioritas 1, `FR-COLLECT-20`), sehingga backfill tidak menghabiskan kuota lowongan baru. Backlog guard (`FR-COLLECT-18`) diperiksa `DueWorkDispatcher`/worker sebelum pekerjaan collector dijadwalkan atau dijalankan, dan hasilnya dibawa dalam payload job (`backlog_guard`); collector tidak membaca `settings` atau `reference_items` (`FR-SETTINGS-13`). Nilai pengaturan dan kata kunci Program Pelatihan yang dibutuhkan collector juga diteruskan dalam payload job oleh dispatcher/web/worker. Indikator kapasitas (`FR-COLLECT-22`) dihitung `DueWorkDispatcher` dari laju lowongan baru harian (tanpa backfill) dan persentase "Dianalisis terlambat" (jendela 7 hari, minimal 20 sampel); peringatan tampil di web bila rata-rata lowongan baru melebihi kuota efektif 3 hari berturut-turut atau persentase melebihi 10% (model kapasitas SRS §3.2.8). Sebelum ekstraksi lowongan baru, tick memeriksa panjang teks bersih: bila <300 karakter, lowongan langsung `tidak_dapat_dinilai` dengan alasan `teks_pendek` tanpa panggilan LLM dan pipeline berhenti; alasan `tidak_dapat_dinilai` mengikuti prioritas tunggal `teks_pendek` → `tanpa_requirement` → `requirement_kurang` → `coverage_rendah` (`FR-AI-06`). Sebelum tiap panggilan LLM, tick memeriksa: kuota harian (hitung per lowongan unik per hari, reset 00:00 WIB; kuota efektif = `max(1, min(operational.ai_daily_cap, floor(target biaya bulanan ÷ biaya rata-rata per lowongan ÷ 30)))`; dalam mode token kuota efektif = `operational.ai_daily_cap` dan ambang biaya nonaktif, `FR-LLM-09`), batas permintaan per menit slot, status penyedia (circuit breaker, `llm_halted`), dan jeda biaya (hanya saat mode biaya aktif). Tick membaca `SettingsSnapshot` terbaru (kuota, biaya, profil aktif) di awal dan melewati tahap yang kelompok pengaturannya belum siap (§2.8, §3.13). Sebelum membebankan biaya ke kuota, tick menentukan `usage_kind`: `new` (bukan backfill, belum pernah dianalisis, masih dalam jendela kandidat), `reanalysis`, `backfill`, atau `backlog` (belum pernah dianalisis, di luar jendela); jenis itu disimpan di `ai_job_usage_days` hanya saat baris pemakaian pertama lowongan/hari dibuat. `reserve = max(1, ceil(20% × kuota_efektif))`; `new` boleh selama `total + 1 ≤ kuota_efektif`, sedangkan `reanalysis`/`backfill`/`backlog` hanya bila `total + 1 + reserve ≤ kuota_efektif`. Baris `ai_job_usage_days` yang sudah ada untuk lowongan/hari itu tidak dicek ulang; bila kuota efektif 1, hanya `new` yang berjalan (disengaja). Sebelum setiap analisis, termasuk retry `analisis_gagal`, tick menjalankan prefilter/gerbang; bila gagal, lowongan menjadi `dikecualikan` dengan `excluded_reason` (`prefilter`/`gerbang`). Saat prompt/model ekstraksi/analisis, `rules_hash`, atau daftar acuan berubah, tick mengembalikan lowongan `analisis_gagal` ke `menunggu_ekstraksi`/`menunggu_analisis` sesuai `tahap_gagal` dan mereset `validation_failure_count` hanya untuk auto-retry karena perubahan versi (§2.5).

**Jadwal** (dalam WIB; nilainya dari pengaturan Operasional/Notifikasi atau tetap di kode, `FR-SETTINGS-14`):

| Pekerjaan | Frekuensi | Catatan |
|---|---|---|
| Crawl semua sumber Aktif | default 6 jam (pengaturan Operasional, rentang 1–24 jam), dengan stagger per sumber | Maks 2 sumber paralel; dilewati bila sumber di-crawl manual <3 jam terakhir; crawl yang tiba saat tes sumber yang sama berjalan ditunda ke siklus berikutnya (bukan kegagalan, `FR-COLLECT-14`) |
| `PipelineTick` | tiap menit | Juga dipicu setelah crawl; menjalankan auto-retry `analisis_gagal` saat versi berubah; menyetel `window_closed_at` bila waktu efektif mencapai 3×24 jam; melewati `jobs.status = kedaluwarsa` |
| `DueWorkDispatcher` | tiap menit | Memeriksa pengaturan Operasional dan Notifikasi (frekuensi crawl, jam digest) dan memicu pekerjaan yang jatuh tempo, sehingga perubahan pengaturan berlaku tanpa restart; menghitung indikator kapasitas (`FR-COLLECT-22`); memeriksa backlog guard (`FR-COLLECT-18`) dan meneruskan nilai pengaturan serta daftar acuan yang dibutuhkan collector dalam payload job (collector tidak membaca `settings`/`reference_items`); mengirim `SoftNotFoundRecheckJob` untuk `jobs.status = tidak_diketahui` dengan `soft_not_found_recheck_at ≤ now` dan `LightRecheckJob` untuk lowongan aktif tanpa deadline dengan `COALESCE(light_checked_at, last_verified_at) ≤ now − 14 hari`, maks 20 per sumber per run |
| `SendOutboxJob` | tiap menit | Satu **run** notifikasi: menarik kandidat eligible skor tertinggi, maksimal 10 email individual per run (pengaturan tingkat M, default 10, rentang 1–10, hanya dapat diturunkan), membuat baris outbox individual (`dedupe_key`) lalu mengirim. Juga menandai baris `sending` >5 menit sebagai `unknown` dan mencatat kandidat yang melewati jendela kandidat di log terstruktur "kandidat kedaluwarsa tanpa terkirim" |
| `BuildDigestJob` | harian pada jam digest (pengaturan Notifikasi, default 08:00) | Menyusun satu digest dari sisa kandidat (Cocok + kelebihan Sangat Cocok), top N (default 10, rentang 1–50 pada pengaturan M); hanya pada jadwal digest dan bila masih dalam jendela kandidat |
| `DeadlineExpiryJob` | harian | Menandai lowongan melewati akhir hari WIB sebagai kedaluwarsa, tanpa crawl |
| `MonitorEvaluationJob` | tiap 15 menit | Mengevaluasi runtime monitor global dan menandai run evaluasi `running` yang melewati durasi maksimum (default 6 jam, tingkat T) sebagai `failed` |
| `SoftNotFoundRecheckJob` | tertarget per lowongan; jadwal di `jobs_posting.soft_not_found_recheck_at` (≤6 jam bila masih dalam jendela, atau 3 hari bila di luar), **independen dari jadwal crawl** (tidak menunggu frekuensi cek Operasional) | Saat dispatch, `DueWorkDispatcher` menggeser `soft_not_found_recheck_at` secara atomik `+1 jam` sebelum job dikirim agar tidak terkirim tiap menit; fetch langsung URL lowongan untuk semua jenis sumber termasuk sitemap/RSS; soft-404 kedua → kedaluwarsa, kondisi normal → aktif, dan kolom dikosongkan; fetch recheck gagal sementara → jadwalkan ulang +6 jam di dalam jendela atau +3 hari di luar tanpa mengubah status (`FR-SOURCE-19`, `FR-COLLECT-10`) |
| `LightRecheckJob` | tiap 14 hari per lowongan | Hanya lowongan aktif tanpa deadline dari sumber normal (bukan sitemap/RSS); maks 20 per sumber per run; fetch statis tanpa AI; `light_checked_at` diisi setiap percobaan dan `DueWorkDispatcher` memilih jatuh tempo dengan `COALESCE(light_checked_at, last_verified_at) ≤ now − 14 hari` (`FR-COLLECT-10`) |
| `LockSweeperJob` | tiap menit | Membersihkan lock crawl/render yang kedaluwarsa; menandai `source_test_results.status = running` yang melewati 180 detik + margin 30 detik sebagai `failed` dengan alasan `timeout` |
| `PurgeRetentionJob` | harian | Menghapus lowongan 6 bulan setelah kedaluwarsa beserta data turunannya; log >30 hari |
| Backup | harian (cron di host, di luar aplikasi) | Lihat §7.7 |

### 3.6 Alur pemrosesan

```mermaid
sequenceDiagram
    participant S as Scheduler
    participant K as Collector
    participant D as MySQL
    participant P as Pipeline worker
    participant L as Penyedia LLM
    participant C as App Core
    participant O as Outbox dan email
    S->>K: CrawlSourceJob per sumber
    K->>D: simpan lowongan menunggu_detail
    K->>D: detail ok dan first_seen
    K->>K: baca JSON-LD JobPosting dan verifikasi field (FR-COLLECT-21)
    S->>P: PipelineTick tiap menit
    P->>D: klaim lowongan berdasar prioritas dan kuota
    P->>P: teks <300 karakter → tidak_dapat_dinilai (teks_pendek), tanpa LLM
    P->>L: ekstraksi tanpa profil (field yang sudah diketahui dari JSON-LD tidak diminta ulang)
    L-->>P: requirement (+ is_ambiguous, scope, gate_strictness), fields, level, tanggal
    P->>C: validasi, prefilter dengan ReferenceConfig, coverage
    C-->>P: lanjut atau dikecualikan atau tidak dapat dinilai
    P->>L: analisis requirement dan profil minim
    L-->>P: status dan bukti per requirement
    P->>C: validasi kutipan, skor, confidence, gerbang
    C-->>P: hasil akhir
    P->>D: simpan analisis append-only + state kandidat (job_notification_state)
    O->>D: SendOutboxJob tarik kandidat teratas, tulis baris outbox (dedupe_key)
    O->>O: kirim email dan tandai sent
```

### 3.7 Inti penilaian (`App\Core`)

Namespace PHP murni tanpa Eloquent, HTTP, facade, atau waktu sistem (waktu dan konfigurasi dimasukkan sebagai parameter). Semua kelas berupa fungsi/objek nilai tidak berubah (immutable).

| Unit | Masukan → keluaran | Requirement |
|---|---|---|
| `Scoring` | requirement non-gerbang + status + nilai peran + bobot → skor mentah, skor akhir (cap), kategori | FR-AI-03–05, 09 |
| `Coverage` | requirement non-gerbang ekstraksi → coverage, alasan tunggal `tidak_dapat_dinilai` (prioritas `teks_pendek` → `tanpa_requirement` → `requirement_kurang` → `coverage_rendah`) | FR-AI-06 |
| `Gates` | persyaratan gerbang (`gate_strictness` tegas/lunak) + fakta profil + `age_reference_date`/`duration_reference_date` → memenuhi / tidak memenuhi / tidak dapat diverifikasi | FR-AI-11–14, 28 |
| `Prefilter` | fakta lowongan + preferensi + `ReferenceConfig` (bidang target, `related_codes`, versi daftar) + total pengalaman → lolos / dikecualikan (+ alasan) | FR-AI-15 |
| `Confidence` | coverage, ambigu inti, kelengkapan field, penurun → Tinggi/Sedang/Rendah | FR-AI-16 |
| `ExperienceMath` | entri pengalaman → total dan durasi spesifik (overlap digabung) | FR-PROFILE-10, FR-AI-07 |
| `CitationValidator` | kutipan + teks sumber → valid/tidak | FR-AI-08. Algoritma: normalisasi Unicode NFKC kedua teks dan buang karakter zero-width; lipat tanda kutip tipografis ke tanda kutip standar; seragamkan tanda pisah dan garis hubung; ringkas spasi dan baris baru; bandingkan tanpa membedakan huruf besar-kecil sebagai **substring persis tanpa pencocokan fuzzy**. Valid bila kutipan muncul di teks sumber dengan panjang minimal 10 karakter setelah normalisasi; kutipan gerbang yang persis sama dengan teks requirement dikecualikan dari panjang minimum; elipsis tidak didukung (kutipan harus bersambung). Tidak cocok = tidak valid |
| `EffectiveTime` | `first_seen`, sekarang, daftar interval jeda → waktu efektif | FR-NOTIF-11 |
| `NotificationRules` | fakta lowongan + analisis + konteks sistem → eligible/alasan; batas pengiriman = jendela kandidat (3×24 jam waktu efektif); ambang `max(threshold, 80)` bila `job_type` atau `level` tidak diketahui (diterapkan sekali) | FR-NOTIF-02, 07, 08, 11, 12 |
| `ReasoningTemplates` | angka/durasi → kalimat berbasis template; alasan email = kalimat pertama `reasoning` dipotong backend maks 200 karakter | FR-AI-20, 28 |

Setiap aturan yang bisa dikalibrasi diterima dari objek `CoreConfig` (bobot, ambang, kategori, cap, N digest), bukan dari global. `CoreConfig` dibangun dari `SettingsSnapshot` (nilai tingkat M dan S) dan konstanta tingkat T (§3.13); `ReferenceConfig` (daftar acuan aktif: `target_fields`, `related_codes`, versi daftar) diberikan terpisah ke `Prefilter`/`Gates` sehingga relasi bidang tidak di-hardcode dan analisis lama dapat direproduksi (`FR-AI-15`). Requirement gerbang tidak masuk `Scoring` maupun `Coverage`; `nilai_peran` bukan requirement; soft skill digabung sebagai kategori `lainnya` berbobot 1 (3 bila wajib).

### 3.8 Adapter LLM (`App\Llm`)

```
LlmClient::complete(LlmRequest): LlmResponse

LlmRequest  = { slot, systemPrompt, cacheablePrefix, userContent, jsonSchema, params }
LlmResponse = { json | text, usage{input, output, cached}, finishReason }
```

- **Dua adapter**: `OpenAiCompatibleAdapter` dan `AnthropicAdapter`, dipilih lewat `api_style` profil (`FR-LLM-01`). Sisa sistem tidak tahu jenis endpoint.
- **Profil dan dua slot**: profil LLM (`llm_profiles`) memuat jenis endpoint, label penyedia, base URL, model ID, parameter, `structured_mode`, `prompt_cache`, dan harga opsional; kuncinya ada di `secrets`. Slot `extraction` dan `analysis` masing-masing memilih satu profil aktif (`llm_slot_assignments`), dan profil bebas dipakai di slot mana pun (`FR-LLM-02`). `LlmProfileResolver` memuat profil slot dan mendekripsi kuncinya lewat `SecretReader` hanya di proses `worker` dan perintah CLI (bukan web, §3.13); `LlmClient` hanya melihat objek profil yang sudah di-resolve. `version_hash` tidak memuat `structured_mode`; `structured_mode` disimpan per slot pada `evaluation_runs` dan `validated_versions`, dibandingkan `GateEvaluator`, dan masuk `candidate_key`. Mengubah `structured_mode` menandai evaluasi usang dan mematikan notifikasi lowongan sampai evaluasi ulang lulus (`FR-LLM-10`). Mengedit profil produksi tidak membuat evaluasi usang karena label fixtures dibuat terhadap snapshot profil evaluasi sendiri (`FR-LLM-18`).
- **Alamat tujuan**: base URL wajib `https`; alamat privat, loopback, dan link-local diperiksa pada setiap koneksi (dengan IP pinning) dan ditolak kecuali `ALLOW_LOCAL_ENDPOINTS` aktif (`FR-LLM-04`, `NFR-SEC-18`).
- **Normalisasi error** menjadi: `ProviderTransient` (timeout/5xx/429), `ProviderAuth` (401/402/403), `InvalidRequest` (400), dan `InvalidOutput` (gagal skema/kutipan; diputuskan oleh pemanggil).
- **Kebijakan kegagalan**: `ProviderTransient` → retry 3× dengan backoff 1s/5s/15s dan menghormati `retry_after`; bila tetap gagal, pekerjaan kembali ke antrean +15 menit. Circuit breaker (5 gagal berturut-turut atau ≥50% dari 20 panggilan) menjeda AI 15 menit. 429 akibat batas internal sendiri tidak dihitung. `ProviderAuth` → set `llm_halted` tanpa retry (`FR-LLM-14`). Keduanya bukan attempt validasi (`FR-AI-26`).
- **Biaya**: penghitungan biaya dan batas biaya aktif hanya bila kedua slot punya harga lengkap. Bila salah satu slot belum lengkap (**mode token**): slot tanpa harga tidak dihitung biayanya, ambang biaya dan pesan operasional biaya nonaktif, kuota efektif harian = `operational.ai_daily_cap`, token tetap dicatat, dan banner permanen menyebut slot yang belum berharga. Reservasi anggaran dilakukan sebelum panggilan hanya saat mode biaya aktif (`FR-LLM-09`, `NFR-COST-06`).
- **Pencatatan**: hanya metadata (`FR-LLM-15`).
- **Cache prompt**: profil diletakkan sebagai awalan; adapter menandainya bila jenis endpoint mendukung (`FR-LLM-07`).
- **Keluaran terstruktur**: `structured_mode` `auto` memakai mekanisme bawaan jenis endpoint bila ada, selain itu meminta JSON lewat instruksi; backend selalu memvalidasi skema sendiri (`FR-LLM-06`).
- **Tes koneksi**: `TestLlmConnectionJob` (tombol di web; satu panggilan kecil per profil yang diuji) dan `llm:check` (tanpa argumen menguji setiap profil yang dipakai slot aktif sekali; profil yang sama di kedua slot cukup satu panggilan; `--slot`/`--profile` mempersempit target) menguji keluaran terstruktur dan laporan token; hasil dan waktu tes disimpan per profil di `llm_profiles` (`last_test_ok`, `last_test_at`) dan menjadi bagian dari `ConfigurationStatus`. `last_test_ok` kembali "belum diuji" bila model, endpoint, atau kunci profil berubah (`FR-LLM-13`).

### 3.9 Collector dan render

Urutan penemuan URL (`FR-COLLECT-01`): feed sitemap/RSS → heuristik link pada HTML statis (dengan CSS selector bila diisi) → render.

| Antarmuka internal | Implementasi | Catatan |
|---|---|---|
| `PageFetcher` | Klien HTTP dengan pemeriksaan alamat (anti-SSRF) di tiap lompatan | Batas ukuran respons, timeout 20 detik, satu retry jaringan |
| `PageRenderer` | Chrome headless dikendalikan dari PHP (misalnya Symfony Panther) | **Hanya dipakai bila sandbox penuh tersedia; tanpa sandbox penuh jalur render dinonaktifkan seluruhnya** (tidak pernah render tanpa sandbox). Satu render global; gambar/font/media diblokir; browser di-restart per sumber; tanpa unduhan; sandbox aktif; batas 180 detik per halaman; akses ke jaringan internal dicegah aturan egress container (§7.4) |
| `RobotsPolicy` | Cache 24 jam untuk rules dan 404; 5xx/timeout = `fetch_error` dengan cache 1 jam; 404 = boleh; 5xx/timeout = tidak boleh dan dihitung error sementara collector, bukan kegagalan robots permanen | Berlaku juga untuk render. Cache memakai tabel `robots_cache` (bukan tabel `cache` umum) yang boleh dibaca/ditulis pengguna DB collector |

**Kesopanan.** Maksimal 2 sumber paralel; jeda minimal 1,5 detik per domain (dicatat sebagai cap waktu per domain di database); agen pengguna jujur.

**Lock dan paralelisme.** Collector menjalankan dua proses. Lock per sumber adalah baris `source_locks` yang kedaluwarsa 10 menit dan **diperbarui di setiap langkah** (fetch paling lama 20 detik, render paling lama 180 detik), bukan oleh timer terpisah. Render global dijaga baris `render_lock` yang sama sifatnya. Lock yang tertinggal dibersihkan saat start dan oleh `LockSweeperJob`.

**Langkah satu crawl.** Ambil robots → ambil listing (maks 20 halaman) → filter murah (host, pagination, non-HTML, tracking) → hitung perbandingan dengan baseline → simpan link baru (`menunggu_detail`) → ambil detail (maks 100 baru, 3 percobaan) → baca JSON-LD `JobPosting` dan verifikasi field (`FR-COLLECT-21`) → perbarui status kedaluwarsa (absence hanya bila crawl lengkap dan tanpa penurunan drastis) → catat `crawl_runs` (termasuk penanda "terpotong").

**Data terstruktur JSON-LD.** Setelah detail diambil, `JsonLdJobPosting` di `App\Collection\Normalize` membaca `JobPosting` schema.org dari halaman dan memverifikasi field yang terisi: teks dibersihkan seperti teks lowongan lain, `published_at` tidak di masa depan dan `deadline` tidak lebih dari 2 tahun ke depan (`tingkat T`), serta nama perusahaan dicocokkan tanpa membedakan huruf besar-kecil dengan `sources.company_name` setelah normalisasi spasi. Field valid (`deadline`, `published_at`, lokasi, judul, perusahaan) disimpan di `jobs_posting.structured_data` dan menang atas keluaran LLM; field yang gagal verifikasi diabaikan dan diisi ekstraksi AI. Requirement, level, jenis, dan bidang tetap dari ekstraksi AI; wilayah tetap dipetakan dari ekstraksi ke daftar acuan wilayah (`FR-JOB-09`). Kelima field itu dilewatkan ke LLM sebagai "sudah diketahui" atau tidak diminta ulang. `content_hash` mencakup teks bersih dan JSON-LD terverifikasi sehingga perubahan data terstruktur memicu ekstraksi ulang.

**Akses pengaturan dan payload job.** Collector tidak membaca `settings` atau `reference_items` (`FR-SETTINGS-13`, `NFR-SEC-18`). `DueWorkDispatcher`/worker memeriksa backlog guard (`FR-COLLECT-18`) sebelum pekerjaan collector dijadwalkan atau dijalankan, lalu meneruskan hasilnya (`backlog_guard`), nilai pengaturan yang dibutuhkan (batas crawl/render, render aktif), dan kata kunci Program Pelatihan dalam payload job. Job dengan payload wajib yang hilang ditolak sebelum collector berjalan dan dibuat ulang oleh dispatcher pada tick berikutnya; itu bukan kegagalan sumber.

**Kapan render dipakai.** Setelah fetch statis, halaman dirender bila teks <300 karakter, judul tidak ditemukan, atau teks tidak memuat salah satu kata kunci pemicu render. Daftar pemicu render adalah daftar tetap di kode (tingkat T, dapat diperluas lewat kode; dicocokkan tanpa membedakan huruf besar-kecil): `deskripsi`, `kualifikasi`, `persyaratan`, `tanggung jawab`, `requirements`, `qualifications`, `responsibilities`, `job description`. **Tanpa sandbox penuh, render tidak pernah dijalankan** (`NFR-SEC-16`): bila sandbox penuh tidak tersedia di produksi, jalur render dinonaktifkan seluruhnya dan hanya fetch statis yang dipakai. Pada mode itu, penemuan statis yang memerlukan render menandai sumber `butuh_render` (tanda "butuh render") dan menggagalkan tes/crawl dengan alasan butuh render; bila teks statis sebuah lowongan <300 karakter: (a) bila sumber bertanda `butuh_render`, sumber digagalkan dengan alasan butuh render, (b) selain itu lowongan langsung `tidak_dapat_dinilai` dengan alasan `teks_pendek` tanpa panggilan LLM (`FR-COLLECT-05`, `FR-AI-06`).

**Kriteria memori M2.** Puncak memori collector harus ≤1,0 GB saat satu render dan satu crawl berjalan bersamaan (`NFR-OPS-05`). Cadangan pertama bila gagal adalah satu proses collector aktif selama render; opsi berikutnya layanan render terpisah atau render dinonaktifkan (`§7.3`, `§7.9`, `§8.7`).

**Status saat detail baru berhasil di-fetch.** Status lowongan ditetapkan berurutan: (1) deadline diketahui dan tanggal deadline < hari ini WIB → `kedaluwarsa`; (2) selain itu soft-404 pertama → `tidak diketahui`; (3) selain itu → `aktif`. Deadline hari ini tetap `aktif` sampai 23:59 WIB; lowongan tetap disimpan (`FR-JOB-10`, `FR-JOB-11`, `FR-JOB-07`).

**404/410 dan status kedaluwarsa.** `FetchDetailJob` yang menerima 404/410 pada percobaan langsung menandai `jobs_posting.status = kedaluwarsa` dan berhenti; tidak masuk `detail_gagal` dan tidak dianalisis AI. `pipeline_state` tidak diubah, tetapi **semua pemilih pekerjaan** collector/pipeline melewati `jobs.status = kedaluwarsa` (walau `pipeline_state = menunggu_detail`). Job yang sudah `kedaluwarsa` tetap diubah state-nya saat pengecualian URL dihapus, lalu tetap dilewati pemilih sampai statusnya berubah.

**Baseline dan anggaran crawl.** `crawl_runs.links_found` adalah jumlah link unik yang lolos filter murah. `sources.baseline_link_count` NULL sampai crawl lengkap pertama; crawl lengkap tanpa drop memperbarui baseline; drop (≥50% dan minimal 3 link hilang) menahan update kedaluwarsa, mempertahankan baseline, dan tetap menyimpan lowongan baru; crawl terpotong/error tidak mengubah baseline. `sources.baseline_reset_pending` diisi saat Tes lulus; crawl lengkap berikutnya memasang baseline dan melewati cek drop. **Anggaran total 4 jam:** `CrawlSourceJob` memeriksa waktu sejak job mulai sebelum setiap fetch listing/detail; bila tercapai, berhenti, set `crawl_runs.truncated = true` dan `complete = false`, sisa link tetap `menunggu_detail`, absence expiry tidak dijalankan, dan sumber menampilkan "crawl terpotong". Soft-404 yang dicurigai dijadwalkan ulang tertarget lewat `SoftNotFoundRecheckJob` (fetch langsung URL lowongan) untuk **semua jenis sumber termasuk sitemap/RSS**, **independen dari jadwal crawl** (tidak menunggu frekuensi cek Operasional): jadwal disimpan di `jobs_posting.soft_not_found_recheck_at`; soft-404 pertama mengisi `now + 6 jam` bila masih dalam jendela kandidat, atau `now + 3 hari` bila sudah di luar (bukan `min(..., window_end)`); saat dispatch, `DueWorkDispatcher` menggeser kolom itu secara atomik `+1 jam` agar tidak terkirim tiap menit. Soft-404 kedua berturut-turut → kedaluwarsa, kondisi normal → aktif, dan kolom dikosongkan. Bila fetch recheck gagal sementara, jadwal diulang `+6 jam` di dalam jendela atau `+3 hari` di luar tanpa mengubah status. Pengecekan ringan 14 hari (`LightRecheckJob`) hanya untuk lowongan aktif dari sumber normal (bukan sitemap/RSS) yang tidak punya deadline, maks 20 per sumber per run, fetch statis tanpa AI; `jobs_posting.light_checked_at` diisi tiap percobaan dan jatuh tempo dipilih dengan `COALESCE(light_checked_at, last_verified_at) ≤ now − 14 hari` (`FR-SOURCE-19`, `FR-COLLECT-10`).

**Tes sumber dan konkurensi.** `TestSourceJob` berjalan di antrean collector, memakai satu dari 2 slot paralel sumber, mematuhi `render_lock` global dan jeda per-domain, serta mengambil `source_locks` yang sama untuk sumber yang diuji. Bila sumber yang sama sedang di-crawl, tes ditolak dengan pesan "sumber sedang di-crawl; coba lagi setelah selesai" tanpa menunggu antrean; bila crawl terjadwal tiba saat tes sumber yang sama berjalan, crawl ditunda ke siklus berikutnya dan tidak dihitung sebagai kegagalan. Kriteria hasil: 0 kandidat → gagal dengan alasan "tidak ada lowongan terbaca"; 1–2 kandidat → semua sampel harus lulus; ≥3 kandidat → minimal 2 dari 3 sampel lulus. Tes ulang yang gagal pada sumber **Aktif** tidak menurunkan status: tetap Aktif, hasil disimpan dan ditampilkan sebagai peringatan, baseline dan hitungan tidak direset, crawl terjadwal tetap berjalan; sumber Aktif hanya menjadi Bermasalah lewat aturan kegagalan collector (`FR-COLLECT-12`). Sumber baru yang gagal tes pertama → Bermasalah (`FR-COLLECT-14`, `FR-SOURCE-05`, `FR-SOURCE-08`).

**Status tes dan batas waktu.** Saat tes diminta, baris `source_test_results` (satu per sumber) diupsert dengan `status = queued`, `queued_at = now`; `passed`, `result`, dan `ran_at` terakhir **tidak ditimpa**. Saat job mulai, `status = running`, `started_at = now`; saat selesai/gagal, `status = done`/`failed`, `finished_at`, `ran_at`, `passed`, dan `result` ditulis. `TestSourceJob::$timeout = 180` detik dan pemeriksaan deadline internal dihitung sejak `started_at` (bukan sejak antre); lewat batas dicatat `failed` dengan alasan `timeout`. UI menampilkan status "antre" selama `queued`, "berjalan" selama `running`, lalu hasil terakhir; `LockSweeperJob` menandai `running` yang melewati 180 detik + margin 30 detik sebagai `failed` alasan `timeout`. Permintaan tes yang ditolak karena sumber sedang di-crawl tidak membuat/menimpa baris hasil.

**Siklus, baseline, dan aktivasi sumber.** Satu siklus crawl sukses = listing berhasil diambil, bukan penurunan drastis, dan bukan 0 link (crawl terpotong yang berhasil mengambil listing dan memenuhi syarat itu tetap sukses). Siklus sukses mereset `failure_streak` dan `transient_streak`. Hard failure menambah `failure_streak` dan mereset `transient_streak`; error sementara menambah `transient_streak`, dan 4 siklus sementara berturut-turut dihitung satu kegagalan (`failure_streak++`, `transient_streak = 0`); `failure_streak ≥ 2` → Bermasalah. Tes ulang gagal pada sumber Aktif tidak mengubah streak, baseline, atau status; tes lulus mereset streak, menyetel `baseline_reset_pending`, mereset `detail_attempts = 0` untuk job `detail_gagal`, dan memindahkan job `detail_gagal` ke `menunggu_detail`.

`sources.ever_activated_at` awalnya NULL. Transisi pertama ke `aktif` mengirim `CrawlSourceJob` dengan mode `backfill` dan menandai lowongan yang ditemukan `is_backfill = true`; `ever_activated_at` diisi setelah crawl listing pertama sukses, bukan saat aktivasi. Bila run backfill gagal sebelum listing sukses, run berikutnya tetap backfill; setelah terisi, run berikutnya normal. Mengedit URL/host/selector mengembalikan status ke `belum_dites` dan mengosongkan `ever_activated_at`, sehingga aktivasi berikutnya memicu backfill lagi.

Render dibungkus antarmuka `PageRenderer` agar dapat diganti (misalnya layanan Playwright terpisah) tanpa mengubah sisa kode.

### 3.10 Notifikasi dan outbox

Kanal adalah email lewat mailer Laravel; SMTP adalah **satu-satunya transport MVP** dan diuji sebagai transport acuan. Penyedia SMTP diganti lewat bagian Email di Pengaturan tanpa mengubah kode (`FR-NOTIF-01`, `FR-NOTIF-18`).

1. **Outbox berbasis tarik.** Transaksi analisis hanya menyimpan analisis, menandai `is_current`, dan memperbarui state kandidat di `job_notification_state` (`candidate_window_started_at`, `eligible_at`, `last_category`); transaksi itu **tidak** menulis baris outbox. Kandidat notifikasi hanya lowongan dengan `first_seen ≥ profiles.ever_complete_at` (yang `first_seen` sebelum `ever_complete_at` bukan kandidat). `SendOutboxJob` dan `BuildDigestJob` menarik kandidat dari database hanya bila status efektif `job_notifications` benar: release gate lulus, tidak ada pause kualitas, profil lengkap, kanal email terkonfigurasi dan tidak dijeda (`FR-SETTINGS-08`). Jeda kanal email menghentikan penarikan/pengiriman tanpa menghentikan analisis; kandidat dan jendela kandidatnya tetap berjalan sehingga dapat kedaluwarsa tanpa terkirim, dan banner menyebut alasan jeda. Jeda biaya tidak mengubah status ini.
2. **Run dan batas per run.** **Run** = satu eksekusi `SendOutboxJob` (tiap menit): ia memilih kandidat eligible dengan skor tertinggi, membuat baris outbox individual (`dedupe_key` `job:{id}:individual:first` atau `job:{id}:individual:upgrade`), lalu mengirim; batas email individual per run adalah pengaturan tingkat M, default 10, rentang 1–10, hanya dapat diturunkan dari default. Kelebihan kandidat Sangat Cocok masuk digest berikutnya dan tetap kandidat sampai jendela kandidat habis; batas per run dan plafon harian berlaku bersamaan (`FR-NOTIF-09`).
3. **Transaksional dan pemetaan error SMTP.** `SendOutboxJob` mengklaim baris `pending` (`pending` → `sending`), mengirim lewat mailer, lalu menandai `sent` hanya setelah penyedia menerima pesan (jawaban sukses pengiriman). `sent` berarti diterima penyedia, bukan sampai di kotak masuk; tidak ada webhook atau laporan bounce masuk. Timeout, koneksi gagal, atau balasan sementara 4xx (421, 450, 451, 452) → retry maksimal 5× dengan backoff, lalu ditunda ke siklus berikutnya selama masih kandidat. Autentikasi gagal atau akses ditolak (530, 534, 535, 538) → jeda kanal + alert di banner web dan log tanpa retry. Penolakan permanen 5xx lain (550, 551, 552, 553, 554, dan kode 5xx di luar daftar autentikasi) → tandai gagal + alert tanpa jeda kanal. Saat kanal dijeda, banner web menyebut bahwa kandidat dapat kedaluwarsa tanpa terkirim (`FR-NOTIF-14`).
4. **At-most-once.** Baris `sending` >5 menit ditandai `unknown`, tidak di-retry otomatis, dan alert dikirim.
5. **Digest.** `BuildDigestJob` pada jam digest menyusun satu email digest dari sisa kandidat: kategori Cocok dan kelebihan pesan individual Sangat Cocok, top N dengan default 10 (dapat diubah di web rentang 1–50), "dan X lainnya", baris agregat "tidak dapat dinilai"; satu baris outbox per digest (`FR-NOTIF-06`). Digest hanya dibuat pada jadwal digest dan bila masih dalam jendela kandidat.
6. **Kunci dedupe.** Anti-duplikat memakai kolom unik non-null `dedupe_key` di `notification_outbox`: `job:{id}:individual:first`, `job:{id}:individual:upgrade` (tanpa kategori), `digest:{tanggal_WIB}`, dan `operational:{kunci}` dengan `kunci` salah satu dari `source_failure:{source_id}:{tanggal}`, `profile_incomplete:{tanggal}`, `budget:{tanggal}:{warning|100}`, `runtime_monitor:{tanggal}`, `llm_outage:{tanggal}`, `llm_halted:{tanggal}` (satu kali per jenis per hari WIB; `warning` untuk ambang peringatan yang dapat diubah, `100` untuk cap). `window_id` hanya informasional. Karena `dedupe_key` selalu terisi, UNIQUE MySQL benar-benar mencegah duplikat (MySQL tidak mencegah duplikat pada kolom NULL) (`FR-NOTIF-14`, `FR-NOTIF-15`).
7. **Jendela kandidat dan kandidat kedaluwarsa.** Kandidat eligible boleh dikirim selama masih dalam jendela kandidat (3×24 jam waktu efektif sejak `first_seen`, `FR-NOTIF-11`). Individual dikirim secepatnya saat eligible selama batas per run dan plafon harian mengizinkan; digest hanya pada jadwal digest dan bila masih dalam jendela kandidat. Kandidat yang tidak terkirim sampai jendela kandidat berakhir dicatat di log terstruktur sebagai "kandidat kedaluwarsa tanpa terkirim" dan tidak lagi menjadi kandidat; tidak ada state atau badge khusus di web (`FR-NOTIF-08`). Lowongan yang dianalisis >3×24 jam waktu efektif sejak `first_seen` (definisi tunggal "Dianalisis terlambat") tidak dinotifikasi.
8. **Cek saat kirim.** Eligibility, threshold, kedaluwarsa, dan versi profil dicek ulang tepat sebelum kirim (`FR-NOTIF-08`, `FR-NOTIF-12`). Bila `job_type` atau `level` `tidak_diketahui`, ambang notifikasi = `max(threshold pengguna, batas Sangat Cocok = 80)` diterapkan sekali meskipun keduanya tidak diketahui; skor tidak diubah. Badge "Level tidak diketahui" dan "Jenis tidak diketahui" mengikuti kondisi masing-masing (`FR-NOTIF-02`, `FR-NOTIF-05`).
9. **Plafon harian wajib.** `notify.daily_cap` wajib diisi, default 100, rentang 1–1000, tidak dapat dikosongkan; `notify.operational_reserve` default 10, rentang 1 sampai (`daily_cap` − 1), harus lebih kecil dari plafon; simpan ditolak dengan pesan jelas bila cadangan ≥ plafon (mis. plafon diturunkan ke 5 sementara cadangan masih 10). `SendOutboxJob` menghitung email berstatus `sent` pada hari WIB berjalan dan menahan kiriman individual setelah `daily_cap − operational_reserve`; sisanya tetap kandidat dan masuk digest berikutnya. Digest dan pesan operasional memakai cadangan. Tidak ada deteksi kuota dari penyedia (`FR-NOTIF-17`).
10. **Isi dan tautan.** Subject dari template tetap, dengan karakter kontrol dan baris baru dari teks lowongan dibuang; isi plain text tanpa bagian HTML; sistem tidak meminta pelacakan open/click. Email individual memuat satu tautan: URL lowongan asli (`jobs_posting.url`, yang sudah lolos filter host collector), tanpa tautan ke aplikasi. Digest dan pesan operasional memuat tautan ke aplikasi (`APP_URL`) tanpa token (`FR-NOTIF-03`, `05`, `13`, `FR-AUTH-04`).
11. **Uji kanal.** Tombol Kirim email uji dan `notify:check` memakai mailer yang sama lewat `SendTestEmailJob` dan tidak menyentuh outbox.
12. **Status operasional dan kunci harian.** `notifications.operational` adalah status turunan (aktif otomatis bila kanal email terkonfigurasi dan tidak dijeda; ditampilkan di UI, bukan toggle manual). Setiap pesan operasional memakai `dedupe_key` satu kali per jenis per hari WIB dengan entitasnya (`FR-NOTIF-15`):

| Jenis pesan | Kunci (`operational:{kunci}`) |
|---|---|
| Sumber bermasalah | `source_failure:{source_id}:{tanggal}` |
| Profil dijeda >24 jam | `profile_incomplete:{tanggal}` |
| Ambang biaya (warning/100%) | `budget:{tanggal}:{warning\|100}` |
| Runtime monitor | `runtime_monitor:{tanggal}` |
| AI tidak tersedia >1 jam | `llm_outage:{tanggal}` |
| Kunci/kredit LLM ditolak | `llm_halted:{tanggal}` |

Kondisi yang berlanjut ke hari berikutnya mengirim satu pesan lagi pada hari itu. Bila status operasional belum aktif atau kanal email dijeda, pesan hanya masuk banner web dan log; banner menyebut bahwa kandidat dapat kedaluwarsa tanpa terkirim (`FR-NOTIF-14`, `FR-NOTIF-15`, `FR-SETTINGS-09`).

### 3.11 Keputusan teknologi

| Aspek | Pilihan | Alasan | Alternatif yang tidak dipilih |
|---|---|---|---|
| Framework | Laravel (PHP) | Auth, sesi, CSRF, rate limit, antrean, penjadwal, migrasi, CLI, dan validasi sudah tersedia | Node/TypeScript (membutuhkan banyak rakitan sendiri) |
| Front-end | Inertia + React + TypeScript + Material UI | Pilihan pemilik; satu proyek tanpa API terpisah | Livewire (lebih ringan, tetapi tidak dipilih) |
| Basis data | MySQL 8.4 LTS | Pilihan pemilik; transaksi InnoDB dan penguncian baris cukup untuk antrean, outbox, dan lock | PostgreSQL, SQLite |
| Antrean | Bawaan Laravel di database | Tanpa komponen tambahan; volume kecil; pekerjaan tahan restart | Redis dan broker lain |
| Render | Chrome headless dari PHP | Satu bahasa, satu image; jalur render hanya cadangan dan dinonaktifkan bila sandbox penuh tidak tersedia | Playwright terpisah (tetap opsi) |
| HTTPS | Caddy | Sertifikat otomatis; Tailscale hanya menutup port publik | Nginx + certbot |
| Distribusi | Docker Compose, GHCR, tarik manual | Sederhana; pemilik mengendalikan kapan versi diganti | Deploy otomatis (ditunda) |
| Tes | Pest, Larastan, Pint, Vitest | Standar ekosistem Laravel dan React | — |
| Enkripsi backup | age | Sederhana; kunci publik di environment, privat di password manager | — |
| Email | Mailer Laravel; SMTP satu-satunya transport MVP | Netral penyedia; penyedia diganti lewat pengaturan (`FR-NOTIF-01`, `18`); transport lain ditunda | API vendor tertentu atau bot chat (digantikan oleh preferensi pemilik, E31) |
| Pengaturan | Default di kode, override di database, enkripsi aplikasi (`APP_KEY`) | Tanpa edit berkas dan restart; satu sumber kebenaran | Berkas config yang diedit manual (digantikan, E32) |
| Lisensi | MIT | Pilihan pemilik | Apache-2.0, AGPL-3.0 |

### 3.12 Aspek lintas komponen

- **Waktu**: semua waktu disimpan UTC; penjadwal, batas hari kedaluwarsa, reset kuota, dan tampilan memakai WIB.
- **Pengaturan**: divalidasi saat simpan; aplikasi start dalam keadaan belum dikonfigurasi dan memberi banner, tidak pernah menolak start karena pengaturan (`FR-LLM-12`, `FR-SETTINGS-06`).
- **Pencatatan**: JSON ke stdout dengan request/job ID; tanpa isi profil, deskripsi, permintaan, atau jawaban LLM; rotasi oleh Docker; retensi 30 hari (`NFR-SEC-10`).
- **Penanganan error**: pekerjaan yang gagal mencatat alasan terstruktur dan menjadwalkan percobaan berikutnya sesuai kebijakan komponennya; error tak terduga masuk `failed_jobs` dan log.
- **Bahasa antarmuka**: Bahasa Indonesia, ditulis langsung di komponen (multi-bahasa ditunda; `NFR-UX-07`).

### 3.13 Pengaturan (`App\Settings`)

Satu pintu untuk semua pengaturan non-infrastruktur: default di kode, override di database, diedit lewat halaman Pengaturan (`FR-SETTINGS-06`, `14`, `15`). Hanya kredensial infrastruktur yang tetap di environment (§6.8).

| Unit | Tanggung jawab |
|---|---|
| `SettingDefinitions` (kode) | Daftar kunci pengaturan tingkat M, S, dan D: tipe, default, rentang, bagian halaman, penanda rahasia, aturan antarnilai (mis. cap peran harus lebih kecil dari batas kategori, `FR-AI-05`). Kunci Notifikasi dan Operasional yang konkret ada di tabel bawah. Parameter tingkat T tidak ada di sini; ia konstanta di kode |
| `SettingsStore` | Membaca override dari `settings`; menyimpan perubahan satu bagian dalam satu transaksi bersama baris `setting_versions` (append-only); `DELETE /settings/{bagian}/{key}` menghapus override dan menulis baris `setting_versions` baru (`FR-SETTINGS-15`) |
| `SettingsValidator` | Validasi per bagian saat simpan: tipe, rentang, relasi antarnilai (termasuk `notify.operational_reserve` rentang 1 sampai `notify.daily_cap` − 1 dan harus < `notify.daily_cap`; simpan ditolak dengan pesan jelas bila cadangan ≥ plafon, mis. plafon diturunkan ke 5 sementara cadangan masih 10; plafon harian tidak boleh kosong; default 100, rentang 1–1000; `operational.budget_target_usd` ≤ `operational.budget_cap_usd`; `operational.budget_warning_pct` harus < 100; `notify.digest_hour` format `HH:MM` WIB 00:00–23:59; `notify.individual_per_run` rentang 1–10 hanya dapat diturunkan dari default), format email, aturan alamat (https, alamat privat, port SMTP), serta pemicu konfirmasi password termasuk perubahan port SMTP. Gagal berarti penyimpanan ditolak dan pengaturan aktif tidak berubah (`FR-LLM-12`, `FR-NOTIF-17`, `FR-SETTINGS-13`) |
| `SecretWriter` / `SecretReader` | `SecretWriter` (`put`, `forget`, `exists`) dipakai web dan worker; `SecretReader` (`reveal`) hanya terdaftar di proses worker dan perintah CLI, tidak pernah di web (§6.8) |
| `SensitiveChangeGuard` | Mewajibkan password saat ini untuk mengubah base URL LLM, host/port SMTP, kunci atau kredensial, dan alamat penerima notifikasi; mengganti base URL LLM atau host/port SMTP (bukan alamat penerima) menghapus rahasia lama sehingga wajib diinput ulang (kunci lama tidak ikut ke tujuan baru); perubahan alamat penerima tidak menghapus rahasia (`FR-SETTINGS-13`) |
| `SettingsSnapshot` | Objek tidak berubah berisi nilai efektif (default ditimpa override). Dibuat satu kali di awal tiap pekerjaan dan request dan dipakai sampai selesai, sehingga satu pekerjaan konsisten. Membawa `snapshot_hash` dan `rules_hash` (hash nilai tingkat S + versi kode aturan). `CoreConfig` untuk `App\Core` dibangun dari snapshot ini |
| `ConfigurationStatus` | Menurunkan status per kelompok: LLM (kedua slot punya profil aktif dengan kunci terisi dan `last_test_ok` per profil yang diuji benar), email (field wajib lengkap dan valid; validasi saat simpan hanya format dan aturan alamat, bukan kredensial SMTP), profil (`is_complete`), status turunan `notifications.operational` (aktif otomatis bila email terkonfigurasi dan kanal tidak dijeda; ditampilkan di UI, bukan toggle manual; `FR-SETTINGS-09`), dan status efektif `job_notifications` = release gate lulus ∧ tidak ada pause kualitas ∧ profil lengkap ∧ kanal email terkonfigurasi ∧ kanal tidak dijeda (jeda biaya bukan syarat; `FR-SETTINGS-08`, `FR-NOTIF-10`). Kartu Setup: langkah LLM berstatus "teruji" hanya bila `last_test_ok` benar; langkah email maksimal "terisi" dan menampilkan petunjuk "disarankan kirim email uji"; bukan flag baru (`FR-SETTINGS-12`). Dipakai banner, kartu Setup, dan `PipelineTick` |
| `GateEvaluator` | Membandingkan `version_hash` + `structured_mode` tiap slot profil aktif dan `rules_hash` dengan `validated_versions`; perubahan `structured_mode` (walau `version_hash` tetap) atau atribut versi membuat evaluasi usang dan mematikan notifikasi lowongan sampai evaluasi ulang lulus; menulis flag gate ke `system_flags` (§2.8) |

**Kunci pengaturan Notifikasi dan Operasional** (`SettingDefinitions`, tingkat M; semua nilai non-rahasia disimpan di `settings` hanya bila berbeda dari default):

| Kunci | Tipe | Default | Rentang | Aturan / relasi |
|---|---|---|---|---|
| `notify.threshold` | integer persen | 65 | 65–100 | `FR-SETTINGS-03` |
| `notify.digest_hour` | string `HH:MM` WIB | `08:00` | 00:00–23:59 | `FR-SETTINGS-04` |
| `notify.digest_top_n` | integer | 10 | 1–50 | `FR-NOTIF-06` |
| `notify.daily_cap` | integer | 100 | 1–1000 | wajib, tidak dapat dikosongkan; `FR-NOTIF-17` |
| `notify.operational_reserve` | integer | 10 | 1 sampai (`notify.daily_cap` − 1) | harus < `notify.daily_cap`; simpan ditolak dengan pesan jelas bila cadangan ≥ plafon (mis. cap diturunkan ke 5 sementara reserve masih 10); `FR-NOTIF-17` |
| `notify.individual_per_run` | integer | 10 | 1–10 | hanya dapat diturunkan dari default; `FR-NOTIF-09` |
| `operational.crawl_frequency_hours` | integer jam | 6 | 1–24 | berlaku tanpa restart; `FR-COLLECT-08` |
| `operational.ai_daily_cap` | integer | 100 | 1–100 | kuota efektif = `max(1, min(ai_daily_cap, floor(target ÷ biaya rata-rata ÷ 30)))`; mode token memakai nilai ini; `FR-COLLECT-16` |
| `operational.budget_target_usd` | desimal USD/bulan | 10.00 | 0.01–1000.00 | harus ≤ `operational.budget_cap_usd`; `NFR-COST-04` |
| `operational.budget_cap_usd` | desimal USD/bulan | 15.00 | 0.01–1000.00 | harus ≥ `operational.budget_target_usd`; `NFR-COST-04` |
| `operational.budget_warning_pct` | integer persen | 80 | 1–99 | harus < 100; ambang peringatan dihitung dari cap; 100% cap tetap batas keras; `NFR-COST-06` |

Harga model dan parameter pemanggilan per profil LLM disimpan di `llm_profiles`, bukan di kunci `settings`. Status turunan (`job_notifications`, `notifications.operational`, status kanal) tidak memiliki kunci pengaturan.

**Rahasia TOTP di luar pengaturan.** Rahasia TOTP bukan pengaturan tingkat M/S/D: saat pendaftaran TOTP (di `/setup` atau aktivasi dari Pengaturan → Akun), ia disimpan terenkripsi dengan `APP_KEY` di payload sesi tertunda; setelah kode valid, ia ditulis terenkripsi `APP_KEY` di `users.totp_secret` (§4.3). Rahasia tidak pernah dikirim ke browser setelah respons `POST /setup` sekali atau tampilan QR aktivasi, dan tidak pernah masuk log; ia tidak memakai `SecretReader` karena verifikasi terjadi di proses web saat login. Kode pemulihan hanya disimpan hash argon2id-nya (di sesi tertunda jalur `/setup` lalu di `recovery_codes`; pada aktivasi dari Pengaturan hash dibuat setelah kode valid); kode setup disimpan hash SHA-256-nya di `setup_codes` (`FR-AUTH-10`, `FR-AUTH-11`, `FR-AUTH-13`, `NFR-SEC-08`). Jalur lewati `/setup` tidak membuat rahasia TOTP atau kode pemulihan.

**Efek perubahan menurut tingkat** (`FR-SETTINGS-14`):

| Tingkat | Contoh | Efek |
|---|---|---|
| M (operasional) | frekuensi crawl (default 6 jam, rentang 1–24 jam), kuota AI harian `ai_daily_cap` (default 100, rentang 1–100), target dan cap biaya (rentang 0,01–1000,00 USD/bulan, target ≤ cap), ambang peringatan biaya (default 80% dari cap, rentang 1–99, harus <100), threshold (65–100), jam digest (`HH:MM` WIB, 00:00–23:59), N digest (default 10, rentang 1–50), batas email individual per run (default 10, rentang 1–10, hanya dapat diturunkan), plafon email harian wajib (default 100, rentang 1–1000, tidak dapat dikosongkan), cadangan operasional (default 10, rentang 1 sampai plafon−1, harus < plafon; simpan ditolak bila cadangan ≥ plafon), parameter profil LLM | Versi pengaturan baru; berlaku pada pekerjaan berikutnya (snapshot baru, paling lambat sekitar satu menit); tidak menyentuh release gate |
| S (penilaian lanjutan) | bobot, batas kategori, cap peran, ambang coverage dan confidence, angka prefilter, batas item atomik | Versi baru dengan `rules_hash` baru; `RescoreJob` menghitung ulang skor dari rincian tersimpan tanpa LLM; `GateEvaluator` mematikan notifikasi lowongan bila belum ada versi tervalidasi dengan hash itu, dan menyalakannya lagi bila nilai dikembalikan persis ke hash yang pernah tervalidasi (`FR-SETTINGS-15`) |
| D (daftar acuan, kata kunci) | bidang, wilayah, jurusan, sertifikasi, kata kunci Program Pelatihan (`match_mode` tersimpan) | Hanya lewat Terapkan (§4.6): satu transaksi menulis item, menambahkan baris append-only `reference_list_versions` (versi, snapshot, hash), memindahkan `reference_state.applied_version`/`applied_hash`, lalu `ApplyReferenceListJob` dijadwalkan. Perubahan daftar yang dipakai ekstraksi (bidang, wilayah, jurusan, sertifikasi) memicu ekstraksi ulang prioritas terendah dan auto-retry `analisis_gagal` tahap `ekstraksi`; perubahan kata kunci Program Pelatihan hanya penentuan ulang jenis oleh backend tanpa LLM + prefilter. Tidak menyentuh gate dan tidak mematikan notifikasi lowongan; versi daftar dicatat sebagai informasi (`FR-AI-17`, `FR-JOB-05`) |
| T (tetap di kode) | keamanan, kesopanan crawl, retensi, target evaluasi, ambang monitor, rubrik, daftar pemicu render, durasi maksimum run evaluasi (default 6 jam), margin dan ambang indikator kapasitas, **reservasi kuota lowongan baru 20% (minimal 1 slot), anggaran crawl 4 jam, timeout tes sumber 180 detik, margin `LockSweeperJob` 30 detik, `collector.retry_after` 15000 detik, timeout `CrawlSourceJob` 14700 detik, TTL robots 24 jam/1 jam untuk 5xx-timeout** | Tidak ada di web; berubah lewat deploy |

**Aturan lain.** Penjadwal berjalan tiap menit dan `DueWorkDispatcher` memeriksa pengaturan Operasional dan Notifikasi untuk menentukan pekerjaan yang jatuh tempo (crawl per sumber, digest), sehingga mengubah frekuensi atau jam tidak perlu restart. Setiap simpan atau reset menulis versi baru; tidak ada tampilan riwayat di web. Selama evaluasi berjalan, bagian Penilaian dan profil kandidat ditolak diedit (§3.14). Aplikasi start dalam keadaan belum dikonfigurasi dan tidak pernah menolak start karena pengaturan.

### 3.14 Evaluasi dari web (`App\Evaluation`)

Evaluasi kualitas dapat dijalankan dari bagian LLM atau lewat CLI; keduanya memakai kode yang sama (`FR-LLM-17`, `FR-AI-29`).

1. **Pratinjau dan konfirmasi.** Pemilik memilih pasangan profil (default: pasangan aktif). `EvaluationPlanner` menghitung perkiraan jumlah panggilan (kasus × tahap × 2 run, ditambah uji injeksi dan stabilitas) dan biaya (bila harga tersedia; bila belum lengkap, tampil peringatan biaya/mode token dan perkiraan token), lalu meminta konfirmasi. Fixtures di `/data/eval` diperiksa lebih dulu oleh `FixtureStatus`: **40 lowongan nyata (20 kalibrasi + 20 hold-out) + 10 kasus gerbang sintetis + 10 cadangan**, komposisi minimal 5 kasus "Tidak diketahui" dan 4 lowongan Program Pelatihan dengan 3 nama berbeda + 1 hard negative, semua label lengkap, serta **snapshot profil evaluasi** lengkap menurut `FR-PROFILE-06` (tidak terhubung ke profil produksi). Bila belum memenuhi, tombol nonaktif dengan alasan (`FR-LLM-18`).
2. **Satu evaluasi pada satu waktu dan pembekuan.** Evaluasi web dan CLI sama-sama memeriksa baris `evaluation_runs` berstatus `queued`/`running`; bila ada, permintaan kedua ditolak (CLI menolak bila evaluasi web `queued`/`running` dan sebaliknya). Saat dikonfirmasi, baris `evaluation_runs` (`queued`) menyimpan `SettingsSnapshot`, pasangan profil, `version_hash` + `structured_mode` tiap slot, hash prompt, `test_set_version`, dan `candidate_key`. Selama ada run `queued`/`running`, penyuntingan profil kandidat dan bagian Penilaian ditolak (`FR-AI-29`, `FR-LLM-17`). Run `running` yang melebihi durasi maksimum (default 6 jam, tingkat T) ditandai `failed` oleh `MonitorEvaluationJob` dan dapat dibatalkan manual.
3. **Gate dua tahap otomatis dalam satu grup.** Satu aksi evaluasi gate menjalankan dua run berurutan otomatis dalam satu `gate_group_id` (`pass_no` 1 lalu 2) pada `candidate_key` yang sama tanpa perubahan di antaranya. Bila run pertama gagal, run kedua ditandai `skipped` dan grup gagal. Hanya grup yang lulus yang menulis `validated_versions` (hash prompt, `version_hash` + `structured_mode` tiap slot, `rules_version`, `rules_hash`, `test_set_version`, metrik, timestamp). `eval:run` di CLI tanpa flag berperilaku sama dengan gate web (dua run berurutan termasuk uji injeksi dan stabilitas); tidak ada mode tambahan (`FR-AI-24`, `FR-LLM-17`).
4. **Eksekusi.** `EvaluationRunJob` di antrean `evaluation` menjalankan Tes koneksi (`llm:check`) per profil yang diuji lebih dulu, lalu menjadwalkan `EvaluateCaseJob` per kasus (idempoten per run, kasus, dan nomor run). Setiap job memeriksa status `cancelled` sebelum bekerja, sehingga pembatalan efektif dalam hitungan detik. Satu proses `evaluation` berarti satu run pada satu waktu; laju mengikuti `requests_per_minute` profil. Panggilan bertujuan `eval` dicatat di `llm_calls` (termasuk `profile_id` dan `evaluation_run_id`) tetapi tidak dibatasi hard stop biaya operasional (`NFR-COST-05`).
5. **Hasil.** Agregat dihitung (recall, precision, interval Wilson), disimpan lengkap di database, dan ditampilkan hanya sebagai agregat untuk hold-out; tampilan per kasus hold-out tidak tersedia di aplikasi. `fixtures_hash` (mencakup snapshot profil evaluasi) dan `test_set_version` dicatat pada run evaluasi dan `validated_versions`. Versi live terakhir di `validated_versions` tetap berlaku sampai evaluasi berikutnya dengan set uji baru (`FR-AI-24`, `FR-AI-29`).
6. **Snapshot profil evaluasi dan identitas kandidat.** Setiap fixtures membawa snapshot profil evaluasi sendiri (payload minim + data gerbang) dan label dibuat terhadap snapshot itu, sehingga mengedit profil produksi tidak membuat evaluasi usang. `candidate_key` = hash(`version_hash` tiap slot + `structured_mode` tiap slot + hash prompt + `rules_hash`); dipakai untuk mengikat pasangan run gate dan membandingkan dengan versi live. Aturan hold-out: per kasus hanya boleh dibuka sekali per perubahan besar prompt/model dan dicatat manual oleh pemilik di luar aplikasi; tidak ada penghitung, penggantian dari cadangan, atau peringatan kandidat di aplikasi (`FR-AI-23`, `FR-LLM-18`).
7. **Fixtures dan CLI.** Fixtures di `/data/eval` diisi dan diedit manual oleh pemilik; aplikasi (web, worker, CLI) hanya membacanya, tanpa rute unggah atau tulis fixtures. `--debug-dump` hanya di CLI dan tidak punya rute web (`FR-AI-29`, `FR-LLM-18`, `FR-LLM-15`).
8. **Lanjutkan.** Tombol **Lanjutkan** pada pause kualitas (`POST /settings/notifikasi/resume`) memeriksa grup dua run yang lulus di `evaluation_runs` sebelum menghapus flag pause; pause kanal email diperiksa lewat email uji berhasil (`FR-AI-24`, `FR-AI-27`).

---

## 4. Data design

### 4.1 Prinsip

| Prinsip | Penerapan |
|---|---|
| Satu basis data | MySQL 8.4, `utf8mb4`, mesin InnoDB; pengguna aplikasi berhak minimal, pengguna migrasi/backup terpisah |
| Waktu | Semua kolom waktu disimpan UTC (`DATETIME(3)`), ditampilkan WIB |
| Kunci | PK bilangan bulat otomatis; ID entri profil memakai kolom `opaque_id` terpisah (stabil, tidak mengungkap isi) |
| URL unik | Kolom `url_hash` (SHA-256) untuk batasan unik, karena batas panjang indeks pada URL panjang |
| Append-only | Ekstraksi dan analisis tidak ditimpa; yang terbaru ditandai `is_current` |
| Snapshot | Payload profil-LLM disimpan per versi profil agar analisis lama bisa direproduksi |
| Retensi | Lowongan dipurge 6 bulan setelah kedaluwarsa lewat relasi berantai; snapshot profil milik profil sehingga tidak ikut terhapus |
| Rahasia | Kunci LLM dan kredensial SMTP disimpan terenkripsi (kunci aplikasi `APP_KEY`) di tabel `secrets`; tidak pernah dikirim ke browser |
| Versi pengaturan | Setiap simpan pengaturan menulis baris `setting_versions` append-only |
| Perubahan skema | Hanya lewat migrasi Laravel yang kecil; database dicadangkan sebelum migrasi (DDL MySQL tidak dapat dibatalkan otomatis) |

### 4.2 Diagram hubungan entitas

```mermaid
erDiagram
    SOURCES ||--o{ JOBS : memiliki
    SOURCES ||--o{ SOURCE_URL_EXCLUSIONS : memiliki
    SOURCES ||--o{ CRAWL_RUNS : mencatat
    USERS ||--o{ RECOVERY_CODES : memiliki
    SOURCES ||--o| SOURCE_TEST_RESULTS : hasil_terakhir
    JOBS ||--o{ EXTRACTIONS : memiliki
    EXTRACTIONS ||--o{ REQUIREMENTS : berisi
    JOBS ||--o{ ANALYSES : memiliki
    ANALYSES ||--o{ ANALYSIS_REQUIREMENT_RESULTS : berisi
    REQUIREMENTS ||--o{ ANALYSIS_REQUIREMENT_RESULTS : dinilai
    PROFILES ||--o{ PROFILE_VERSIONS : snapshot
    PROFILE_VERSIONS ||--o{ ANALYSES : dipakai
    PROFILES ||--o{ PROFILE_ENTRIES : memiliki
    JOBS ||--o{ NOTIFICATION_OUTBOX : riwayat
    JOBS ||--o{ AI_JOB_USAGE_DAYS : kuota_historis
    JOBS ||--o{ LLM_CALLS : memicu
    EVALUATION_RUNS ||--o{ EVALUATION_CASE_RESULTS : berisi
    VALIDATED_VERSIONS ||--o{ EVALUATION_RUNS : dibuktikan_oleh
    LLM_PROFILES ||--o{ LLM_SLOT_ASSIGNMENTS : dipilih
    LLM_PROFILES ||--o{ EVALUATION_RUNS : dievaluasi
    REFERENCE_STATE ||--o{ REFERENCE_ITEMS : memuat
    REFERENCE_STATE ||--o{ REFERENCE_LIST_VERSIONS : menunjuk
```

### 4.3 Tabel utama

Tipe ditulis ringkas. **PK** kunci utama, **FK** kunci asing, **UQ** unik, **IX** indeks.

#### Akun dan pengaturan

| Tabel | Kolom penting | Catatan |
|---|---|---|
| `users` | `id`, `username` UQ, `password_hash`, `login_enabled`, `totp_secret` (terenkripsi `APP_KEY`) NULL, `totp_last_used_step` NULL, `created_at` | Hanya satu baris; ditulis/diperbarui hanya dalam satu transaksi `POST /setup` jalur lewati, `POST /setup/totp` setelah TOTP valid, atau `POST /settings/akun/totp/confirm`; `POST /setup` jalur default tidak pernah menulis tabel ini (`FR-AUTH-10`, `FR-AUTH-11`, `FR-AUTH-13`). `totp_secret NULL` berarti TOTP belum aktif dan login hanya dengan password; `totp_secret` terenkripsi dengan `APP_KEY`, write-only setelah aktivasi, tidak pernah ke browser atau log. `totp_last_used_step` menyimpan langkah waktu kode TOTP yang diterima untuk anti-replay, diisi saat `POST /setup/totp` atau konfirmasi aktivasi dari Pengaturan, dan NULL bila TOTP belum aktif. Mengubah username/password atau `user:reset` menghapus semua baris `sessions`; `user:reset` juga menghapus `totp_secret`, `totp_last_used_step`, dan semua `recovery_codes`, menetapkan `login_enabled` salah, dan mereset pembatas tahap TOTP serta aktivasi TOTP sampai jalur lewati atau `POST /setup/totp` valid (`FR-AUTH-11`, `12`, `13`). Tidak ada kolom state baru; data `/setup` tertunda dan data aktivasi TOTP hanya di sesi server |
| `recovery_codes` | `id`, `user_id` FK, `code_hash` (argon2id), `used_at` NULL | 10 baris hanya untuk akun dengan TOTP aktif. Pada `/setup`, baris ditulis dalam transaksi yang sama dengan `POST /setup/totp` dari hash argon2id yang sebelumnya disimpan di sesi `/setup` tertunda. Pada aktivasi dari Pengaturan, 10 kode dibuat setelah kode TOTP valid lalu hash argon2id ditulis dalam transaksi `POST /settings/akun/totp/confirm`. Hanya hash argon2id yang disimpan (kode pemulihan pendek yang dapat diketik, berentropi rendah), sekali pakai (`used_at` terisi saat dipakai), hangus setelah dipakai; akun yang melewati TOTP tidak memiliki baris ini; dihapus oleh `user:reset` (`FR-AUTH-13`, `FR-AUTH-10`, `FR-AUTH-11`) |
| `sessions` | `id`, `user_id`, `payload`, `last_activity` | Driver database Laravel (`FR-AUTH-05`). Sebelum login, sesi juga menyimpan payload `/setup` tertunda di `payload` untuk jalur TOTP: `setup_code_id`, username, hash password argon2id, rahasia TOTP terenkripsi `APP_KEY`, dan 10 hash kode pemulihan argon2id—tanpa plaintext password/TOTP/kode pemulihan; cookie hanya membawa ID sesi. Sesi juga menyimpan payload aktivasi TOTP dari Pengaturan: `user_id` dan rahasia TOTP baru terenkripsi `APP_KEY`; seluruh sesi lain dihapus setelah aktivasi berhasil, sesi saat ini tetap. Jalur lewati `/setup` tidak membuat payload tertunda |
| `settings` | `key` PK, `value` JSON, `updated_at` | Hanya nilai yang berbeda dari default (override tingkat M dan S); kunci tak dikenal ditolak (`FR-SETTINGS-02`, `06`). Daftar kunci Notifikasi/Operasional ada di §3.13. Reset ke default lewat `DELETE /settings/{bagian}/{key}` menghapus override dan menulis versi baru (`FR-SETTINGS-15`) |
| `system_flags` | `key` PK, `state`, `reason`, `resume_condition`, `since`, `meta` JSON | Pause kualitas, `llm_halted`, kanal email dijeda, status biaya (hanya saat mode biaya aktif), backlog guard, status circuit breaker, status belum dikonfigurasi. Status `notifications.operational` tidak disimpan di sini karena merupakan status turunan (`FR-SETTINGS-09`). Status evaluasi berjalan dibaca dari tabel `evaluation_runs`, bukan di sini |

#### Pengaturan, rahasia, dan profil LLM

| Tabel | Kolom penting | Catatan |
|---|---|---|
| `setting_versions` | `id`, `snapshot` JSON, `snapshot_hash`, `rules_hash`, `created_at` | Append-only: satu baris tiap simpan pengaturan (nilai efektif non-rahasia). `rules_hash` = hash nilai tingkat S + versi kode aturan; dipakai `analyses` (`config_hash` menyimpan nilai `rules_hash` versi yang dipakai saat analisis; `rules_version` menunjuk baris versi) dan `validated_versions` (`FR-SETTINGS-15`, `NFR-AI-04`). Tidak ada tampilan riwayat di web |
| `secrets` | `key` PK (mis. `llm:{profile_id}:api_key`, `smtp:password`), `ciphertext`, `updated_at` | Dienkripsi dengan `APP_KEY`; write-only dari web (`put`/`forget`/`exists`); hanya `worker` yang mendekripsi; pengguna database collector tidak punya hak apa pun pada tabel ini |
| `llm_profiles` | `id`, `name` UQ, `api_style`, `provider_label`, `base_url`, `model_id`, `temperature`, `max_output_tokens`, `timeout`, `requests_per_minute`, `structured_mode`, `prompt_cache`, `price` JSON NULL, `version_hash`, `key_filled` BOOL, `last_test_at`, `last_test_ok` | `version_hash` = hash atribut penentu versi (`api_style`, `provider_label`, `model_id`, suhu, batas panjang jawaban; `FR-LLM-10`) dan **tidak** memuat `structured_mode`; mengubah atribut versi atau `structured_mode` menandai evaluasi usang dan mematikan notifikasi lowongan sampai evaluasi ulang lulus. `structured_mode` disimpan per slot pada run evaluasi dan versi tervalidasi. Kunci ada di `secrets`. `last_test_ok`/`last_test_at` disimpan per profil dan kembali "belum diuji" bila model, endpoint (`base_url`), atau kunci berubah (`FR-LLM-13`) |
| `llm_slot_assignments` | `slot` PK (`extraction`/`analysis`), `profile_id` FK | Satu profil aktif per slot (`FR-LLM-02`, `11`) |
| `setup_codes` | `id`, `code_hash` (SHA-256), `purpose` (`create_account`/`reset`), `created_at`, `used_at` NULL | Hanya hash SHA-256 (kode acak 128 bit, jadi SHA-256 cukup). Diterbitkan oleh entrypoint container `web` (hanya saat perintah yang dijalankan php-fpm) lewat `setup-code:issue` bila belum ada baris `users` sama sekali, atau oleh `user:reset`; worker, collector, dan perintah CLI lain tidak pernah menerbitkan kode. Saat pemulihan baris `users` ada dengan `login_enabled` salah, sehingga start ulang `web` tidak mengganti kode dari `user:reset`. Kode lama tidak berlaku ketika kode baru terbit (baris lama diisi `used_at`), sehingga payload `/setup` tertunda yang menunjuk kode lama dibatalkan/dihapus saat `POST /setup` atau `POST /setup/totp` diperiksa; hangus saat akun aktif, yaitu saat jalur lewati `POST /setup` berhasil atau saat kode TOTP pertama yang valid pada `POST /setup/totp` (`used_at` terisi). Tidak ada `/setup/cancel`; `POST /setup` baru menimpa atau membuang payload tertunda (`FR-AUTH-10`, `12`, `13`) |

#### Daftar acuan

| Tabel | Kolom penting | Catatan |
|---|---|---|
| `reference_items` | `id`, `list_kind` (`bidang`/`wilayah`/`jurusan`/`sertifikasi`/`kata_kunci_program_pelatihan`), `code`, `label`, `aliases` JSON, `related_codes` JSON NULL, `match_mode` (`phrase_ci`/`abbrev_upper`, hanya untuk kata kunci Program Pelatihan), `is_archived`, `is_example`, `sort_order` | UQ(`list_kind`,`code`). `code` stabil walau label diganti. Yang dipakai profil atau lowongan tidak dapat dihapus, hanya diarsipkan. UI menawarkan `match_mode` dengan inferensi awal (token tunggal pendek berhuruf kapital → `abbrev_upper`, selain itu `phrase_ci`); backend selalu memakai mode tersimpan (`FR-JOB-05`) |
| `reference_state` | `list_kind` PK, `applied_version`, `applied_hash`, `applied_at` | Menunjuk versi aktif di `reference_list_versions`; `applied_hash` = hash snapshot versi aktif; dicatat di ekstraksi dan analisis bersama versi sebagai informasi |
| `reference_list_versions` | `id`, `list_kind`, `version`, `snapshot` JSON, `hash`, `created_at` | Append-only; ditulis saat Terapkan (satu baris per Terapkan). UQ(`list_kind`,`version`). Menjaga reproduksibilitas daftar acuan |
| `reference_drafts` | `list_kind` PK, `payload` JSON, `updated_at` | Draf yang belum berlaku; dasar pratinjau dampak. `payload` berisi daftar item kanonik untuk satu `list_kind`. Impor YAML yang lolos validasi ketat menulis ke sini dalam satu transaksi (hanya `list_kind` berkas), tanpa menyentuh `reference_items`/`reference_state`/`reference_list_versions` sampai Terapkan; impor gagal tidak mengubah draf |

#### Profil

| Tabel | Kolom penting | Catatan |
|---|---|---|
| `profiles` | `id`, `birth_year` NULL, `domicile`, `target_positions` JSON, `target_fields` JSON, `preferences` JSON, `certifications_none` BOOL, `current_version`, `profile_hash`, `is_complete`, `ever_complete_at` NULL | Satu baris. `target_fields` (bidang target, boleh kosong) dan `preferences` tidak masuk hash (`FR-PROFILE-09`) |
| `profile_entries` | `id`, `profile_id` FK, `opaque_id` UQ, `kind` (`experience`/`project`/`education`/`certification`/`skill_hard`/`skill_soft`), `data` JSON, `sort_order` | `opaque_id` tidak berubah saat diurutkan atau diedit (`FR-PROFILE-12`). Jurusan memakai nilai dari daftar acuan atau teks "Lainnya" |
| `profile_versions` | `id`, `profile_id` FK, `version`, `payload` JSON, `payload_hash`, `created_at` | **Snapshot payload minim** yang dikirim ke LLM (`FR-PROFILE-09`, `NFR-SEC-07`). Dibuat hanya saat hash berubah |
| `profile_incomplete_intervals` | `id`, `started_at`, `ended_at` NULL | Interval profil tidak lengkap; dasar waktu efektif (`FR-NOTIF-11`) |

#### Sumber dan crawl

| Tabel | Kolom penting | Catatan |
|---|---|---|
| `sources` | `id`, `company_name`, `career_url`, `extra_hosts` JSON, `link_selector` NULL, `status` (`belum_dites`/`aktif`/`bermasalah`/`nonaktif`), `status_reason`, `butuh_render` BOOL, `render_reason` NULL, `last_checked_at`, `last_complete_crawl_at`, `baseline_link_count` NULL, `baseline_reset_pending` BOOL default false, `failure_streak`, `transient_streak`, `last_manual_run_at`, `ever_activated_at` DATETIME NULL | Perubahan URL/host/selector mengembalikan status ke `belum_dites` dan mengosongkan `ever_activated_at` (`FR-SOURCE-15`). `baseline_link_count` NULL sampai crawl lengkap pertama; `baseline_reset_pending` diisi saat Tes lulus; `ever_activated_at` diisi setelah crawl listing pertama sukses; aktivasi berikutnya normal. `butuh_render` menandai sumber yang penemuan/tampilannya memerlukan render saat jalur render dinonaktifkan (`FR-COLLECT-05`, `FR-SOURCE-02`). Hapus sumber: baris `source_url_exclusions`, `crawl_runs`, `source_locks`, `source_test_results`, dan `jobs_posting` miliknya ikut cascade; lihat §4.8 |
| `source_url_exclusions` | `id`, `source_id` FK cascade, `url_hash`, `url`, `reason` (`path`/`manual`/`ai`), UQ(`source_id`,`url_hash`) | `FR-COLLECT-04`. Menghapus baris mengembalikan job `dikecualikan` beralasan `bukan_lowongan` untuk URL itu ke antrean (lihat §2.5); job `kedaluwarsa` ikut diubah state tetapi tetap dilewati pemilih |
| `source_test_results` | `source_id` PK/FK, `status` (`queued`/`running`/`done`/`failed`), `queued_at`, `started_at`, `finished_at`, `result` JSON, `ran_at`, `passed` | Hasil terakhir Tes sumber (`FR-COLLECT-14`). Saat diminta, `status = queued`; `passed`/`result`/`ran_at` terakhir tidak ditimpa sampai selesai/gagal; `started_at` dipakai batas 180 detik; timeout → `failed` alasan `timeout`. Pada sumber berstatus `aktif`, `passed=false` dari tes ulang disimpan dan ditampilkan sebagai peringatan tanpa menurunkan status, baseline, atau hitungan (`FR-SOURCE-05`). Hapus sumber: cascade |
| `crawl_runs` | `id`, `source_id` FK cascade, `started_at`, `finished_at`, `pages_fetched`, `links_found` (link unik yang lolos filter murah), `new_jobs`, `truncated` BOOL, `complete` BOOL, `drastic_drop` BOOL, `error` | Dasar peringatan "crawl terpotong" (cap halaman atau anggaran 4 jam) dan syarat absence; `truncated=true` atau `complete=false` tidak mengubah baseline dan tidak menjalankan absence expiry |
| `source_locks` | `source_id` PK, `holder`, `heartbeat_at`, `expires_at` | Lock per sumber; diperbarui tiap langkah (§3.9); cascade saat sumber dihapus |
| `render_lock` | `slot` PK, `holder`, `heartbeat_at`, `expires_at` | Satu render global |
| `domain_throttle` | `host` PK, `next_allowed_at` | Jeda minimal 1,5 detik per domain; tidak dihapus saat sumber dihapus |
| `robots_cache` | `host` PK, `outcome` (`allow_all`/`rules`/`disallow_all`/`fetch_error`), `body` TEXT NULL, `fetched_at`, `expires_at` | Cache khusus `RobotsPolicy`; `allow_all`/`rules`/`disallow_all` TTL 24 jam, `fetch_error` (5xx/timeout) TTL 1 jam dan dihitung error sementara; pengguna DB collector boleh SELECT/INSERT/UPDATE/DELETE hanya pada tabel ini, bukan tabel `cache` umum; baris kedaluwarsa dihapus saat akses |

#### Lowongan dan hasil pemrosesan

| Tabel | Kolom penting | Catatan |
|---|---|---|
| `jobs_posting` (model `Job`) | `id`, `source_id` FK, `url`, `url_hash` UQ(`source_id`,`url_hash`), `company`, `title`, `job_type`, `level` (`entry`/`junior`/`mid`/`senior`/`tidak_diketahui`), `location_text`, `regions` JSON, `work_arrangement`, `fields` JSON (array kode bidang, `FR-JOB-17`), `description` (teks halaman bersih dari collector), `structured_data` JSON NULL (hanya field JSON-LD `JobPosting` yang lolos verifikasi: deadline, `published_at`, lokasi, judul, perusahaan), `qualifications` JSON (array `persyaratan[].teks`), `salary_text`, `published_at`, `deadline`, `first_seen_listing`, `first_seen`, `last_verified_at`, `career_page_url`, `status` (`aktif`/`kedaluwarsa`/`tidak_diketahui`), `unknown_reason`, `content_hash`, `pipeline_state`, `tahap_gagal` (FR-COLLECT-15), `excluded_reason` NULL (`bukan_lowongan`/`prefilter`/`gerbang`), `excluded_detail` JSON NULL, `not_assessable_reason` NULL, `detail_attempts`, `manual_retry_date` DATE NULL, `manual_retry_count` TINYINT default 0, `validation_failure_count`, `provider_failure_count`, `next_attempt_at`, `window_closed_at`, `is_backfill`, `is_multi_position`, `dedup_key`, `duplicate_of`, `viewed_at` DATETIME NULL, `soft_not_found_recheck_at` DATETIME NULL, `light_checked_at` DATETIME NULL | Kolom hasil ekstraksi adalah salinan nilai dari ekstraksi terbaru untuk kecepatan daftar. `fields` menyimpan array kode bidang (bukan satu nilai); `level` memakai enum resmi `FR-JOB-02`; `qualifications` diturunkan dari `persyaratan[].teks`; `description` berasal dari teks bersih collector (`FR-JOB-01`). `structured_data` menyimpan field JSON-LD terverifikasi yang menang atas keluaran LLM untuk deadline, `published_at`, lokasi, judul, dan perusahaan; kelima field itu dilewatkan ke LLM sebagai "sudah diketahui" atau tidak diminta ulang, dan wilayah tetap dari ekstraksi (`FR-COLLECT-21`). `content_hash` mencakup teks bersih dan JSON-LD terverifikasi sehingga perubahan data terstruktur memicu ekstraksi ulang; `extractions` tetap append-only dan terhubung lewat `content_hash` yang sama. `not_assessable_reason` menyimpan satu alasan `tidak_dapat_dinilai` dengan prioritas `teks_pendek` → `tanpa_requirement` → `requirement_kurang` → `coverage_rendah`; untuk `teks_pendek` diisi sebelum ekstraksi tanpa panggilan LLM (`FR-AI-02`, `FR-AI-06`). `excluded_reason` hanya terisi saat `pipeline_state = dikecualikan`; `bukan_lowongan` hanya keluar lewat penghapusan pengecualian URL, `prefilter`/`gerbang` lewat recompute dua arah. `detail_attempts = 2` memberi satu percobaan tambahan saat retry manual `detail_gagal`. `manual_retry_date` + `manual_retry_count` menghitung retry manual 3/hari per lowongan (WIB, dipakai bersama untuk `detail_gagal`/`analisis_gagal`); `validation_failure_count` tidak direset pada retry manual. `viewed_at` diisi saat GET detail (bukan tautan email); NULL = baru. `soft_not_found_recheck_at` menyimpan jadwal recheck soft-404; `light_checked_at` diisi tiap percobaan `LightRecheckJob`. `dedup_key` dan `duplicate_of` disiapkan, belum dipakai. IX: (`pipeline_state`, `status`), (`first_seen`), (`deadline`), (`status`, `soft_not_found_recheck_at`) |
| `extractions` | `id`, `job_id` FK, `content_hash`, `prompt_version`, `model_version`, `reference_versions` JSON (versi + hash tiap daftar), `result` JSON, `coverage`, `not_assessable_reason` NULL, `is_current`, `created_at` | Append-only; ekstraksi ulang saat prompt/model ekstraksi atau daftar acuan yang dipakai ekstraksi (bidang, wilayah, jurusan, sertifikasi) berubah (dibandingkan lewat `reference_versions`); perubahan kata kunci Program Pelatihan tidak memicu ekstraksi ulang (`FR-AI-17`, `FR-JOB-05`) |
| `requirements` | `id`, `extraction_id` FK, `requirement_ref`, `text`, `category`, `importance`, `scope` (`umum`/`spesifik`), `is_ambiguous`, `gate_type` NULL, `gate_value` JSON NULL, `gate_strictness` NULL (`tegas`/`lunak`), `job_quote` | Rincian per requirement (`FR-AI-03`); `is_ambiguous`, `scope`, dan `gate_strictness` dikeluarkan tahap ekstraksi; `nilai_peran` bukan requirement; soft skill digabung sebagai kategori `lainnya` berbobot 1 (3 bila wajib). Tabel terpisah agar evaluasi dan audit dapat menghitung per requirement |
| `analyses` | `id`, `job_id` FK, `extraction_id` FK, `profile_version_id` FK, `prompt_version`, `model_version`, `structured_mode` JSON (per slot), `rules_version`, `config_hash`, `reference_versions` JSON (versi + hash daftar), `duration_reference_date`, `age_reference_date`, `role_value`, `raw_score`, `final_score`, `category`, `confidence`, `gate_status`, `not_assessable_reason` NULL, `reasoning`, `skill_gap` JSON, `is_current`, `analyzed_at` | Append-only; hanya satu `is_current` per lowongan (`FR-AI-02`, `NFR-AI-04`). `duration_reference_date` = tanggal analisis (dasar durasi pengalaman); `age_reference_date` = `published_at` bila ada, selain itu tanggal analisis (dasar umur; `FR-AI-28`). `not_assessable_reason` mengikuti prioritas tunggal `FR-AI-06`. `config_hash` = `setting_versions.rules_hash` yang berlaku saat analisis (bukan `snapshot_hash`). |
| `analysis_requirement_results` | `id`, `analysis_id` FK, `requirement_id` FK, `status` (1/0,5/0), `profile_evidence_ids` JSON, `profile_quote`, `merged_from` JSON NULL | Evidence memakai ID entri buram. Tahap analisis hanya mengeluarkan status dan bukti per requirement (tanpa `is_ambiguous`); requirement gerbang dievaluasi untuk eligibility tetapi dikeluarkan dari skor, coverage, dan syarat minimal 2 requirement (`FR-AI-03`, `FR-AI-06`) |
| `ai_job_usage_days` | `usage_date`, `job_id` (integer historis, tanpa FK), `usage_kind` (`new`/`backfill`/`reanalysis`/`backlog`), UQ(`usage_date`,`job_id`) | Menghitung kuota per lowongan unik per hari (`NFR-COST-05`); baris tidak ikut cascade saat job/sumber dihapus agar hitungan hari berjalan tetap utuh; dihapus eksplisit oleh `PurgeRetentionJob` setelah 6 bulan dari `usage_date`. `usage_kind` diisi saat baris pertama lowongan/hari dibuat; baris yang sudah ada tidak dicek ulang |
| `llm_calls` | `id`, `slot`, `profile_id`, `purpose` (`extraction`/`analysis`/`check`/`eval`), `job_id` NULL (integer historis, tanpa FK), `evaluation_run_id` NULL, `model_version`, `input_tokens`, `output_tokens`, `cached_tokens`, `latency_ms`, `status`, `error_class`, `cost_usd` NULL, `created_at` | Hanya metadata; tanpa isi (`FR-LLM-15`). `evaluation_run_id` terisi untuk panggilan milik evaluasi; `profile_id` menunjuk profil yang dipakai. `job_id` dipertahankan sebagai riwayat saat job/sumber dihapus. Dasar pengukuran biaya dan token |

#### Notifikasi

| Tabel | Kolom penting | Catatan |
|---|---|---|
| `notification_outbox` | `id`, `kind` (`individual`/`digest`/`operational`), `job_id` NULL (integer historis, tanpa FK), `dedupe_key` UQ (non-null), `window_id` NULL (informasional), `status` (`pending`/`sending`/`sent`/`failed`/`unknown`), `payload` (subject, isi teks, tautan), `provider_message_id` NULL, `attempts`, `next_attempt_at`, `error`, `created_at`, `sent_at` | UQ(`dedupe_key`) (`FR-NOTIF-14`). Nilai `dedupe_key`: `job:{id}:individual:first`, `job:{id}:individual:upgrade` (tanpa kategori), `digest:{tanggal_WIB}`, dan `operational:{kunci}` dengan kunci satu kali per jenis per hari WIB (`FR-NOTIF-15`). `dedupe_key` selalu terisi sehingga UNIQUE MySQL benar-benar mencegah duplikat; `window_id` hanya informasional. Tidak ada `part_no` karena digest dikirim sebagai satu email. Jumlah email per hari (plafon wajib, `FR-NOTIF-17`) dihitung dari `sent_at` pada hari WIB. Hapus sumber: outbox individual `pending` milik lowongan sumber dihapus eksplisit; outbox `sent`/`failed`/`unknown` dan `pending` digest/operasional dipertahankan; `PurgeRetentionJob` menghapus outbox non-pending setelah 6 bulan dari `created_at` |
| `job_notification_state` | `job_id` PK/FK, `last_category`, `notified_at`, `eligible_at`, `candidate_window_started_at` | State kandidat notifikasi berbasis tarik; anti-duplikat dan kenaikan kategori (`FR-NOTIF-07`). Jendela kandidat = 3×24 jam waktu efektif sejak `first_seen`; kandidat yang tidak terkirim sampai jendela kandidat berakhir dicatat di log terstruktur "kandidat kedaluwarsa tanpa terkirim" (`FR-NOTIF-08`, `FR-NOTIF-11`) |

#### Evaluasi dan versi

| Tabel | Kolom penting | Catatan |
|---|---|---|
| `validated_versions` | `id`, `prompt_hash`, `extraction_model_version`, `analysis_model_version`, `extraction_version_hash`, `analysis_version_hash`, `extraction_structured_mode`, `analysis_structured_mode`, `rules_version`, `rules_hash`, `reference_list_version` (informasi, bukan syarat kecocokan), `test_set_version`, `fixtures_hash`, `metrics` JSON, `validated_at`, `is_live` | Catatan versi yang lulus release gate (`FR-AI-24`, `FR-LLM-10`); ditulis hanya bila grup dua tahap lulus. `fixtures_hash` mencakup snapshot profil evaluasi. Dibandingkan dengan pasangan profil aktif (`version_hash` + `structured_mode` tiap slot) dan `rules_hash` saat start dan setiap kali profil aktif, `structured_mode`, atau aturan penilaian berubah (`GateEvaluator`, §3.13). Versi live terakhir tetap berlaku sampai evaluasi berikutnya dengan set uji baru |
| `evaluation_runs` | `id`, `kind` (`gate`/`calibration`/`injection`/`stability`/`check`), `gate_group_id` NULL, `pass_no` NULL (1/2), `extraction_profile_id`, `analysis_profile_id`, `extraction_version_hash`, `analysis_version_hash`, `extraction_structured_mode`, `analysis_structured_mode`, `candidate_key`, `candidate_version` JSON, `test_set_version`, `fixtures_hash` NULL, `config_snapshot` JSON, `status` (`queued`/`running`/`cancelled`/`done`/`skipped`/`failed`), `progress`, `estimated_calls`, `estimated_cost`, `confirmed_at`, `started_at`, `finished_at`, `aggregate_metrics` JSON, `passed` | Hold-out hanya tampil agregat (`FR-AI-29`). Satu aksi evaluasi gate menjalankan dua run berurutan otomatis dalam satu `gate_group_id` (`pass_no` 1 lalu 2); bila run 1 gagal, run 2 `skipped` dan grup gagal. `fixtures_hash` dicatat pada run evaluasi. Satu evaluasi pada satu waktu: evaluasi kedua ditolak selama ada baris `queued`/`running`; run `running` yang melewati durasi maksimum (default 6 jam, tingkat T) ditandai `failed` dan dapat dibatalkan manual. `candidate_key` = hash(`version_hash` tiap slot + `structured_mode` tiap slot + hash prompt + `rules_hash`) |
| `evaluation_case_results` | `id`, `run_id` FK, `case_ref`, `set` (`calibration`/`holdout`/`synthetic`/`reserve`), `expected`, `predicted`, `details` JSON | Disimpan lengkap di database; tampilan per kasus hold-out tidak tersedia di aplikasi (hanya agregat) |

#### Tabel bawaan Laravel

`jobs`, `failed_jobs`, `job_batches` (antrean), `cache`, `cache_locks`, `migrations`.

### 4.4 Enumerasi

| Enumerasi | Nilai |
|---|---|
| `jobs.status` | `aktif`, `kedaluwarsa`, `tidak_diketahui` |
| `jobs.pipeline_state` | `menunggu_detail`, `detail_ok`, `detail_gagal`, `menunggu_ekstraksi`, `menunggu_analisis`, `dianalisis`, `tidak_dapat_dinilai`, `analisis_gagal`, `perlu_analisis_ulang`, `dikecualikan` |
| `jobs.tahap_gagal` | `ekstraksi`, `analisis` (FR-COLLECT-15) |
| `jobs.excluded_reason` | `bukan_lowongan`, `prefilter`, `gerbang` (hanya saat `dikecualikan`; `bukan_lowongan` hanya keluar lewat hapus pengecualian URL) |
| `ai_job_usage_days.usage_kind` | `new`, `backfill`, `reanalysis`, `backlog` (reservasi hanya untuk non-`new`) |
| `source_test_results.status` | `queued`, `running`, `done`, `failed` |
| `robots_cache.outcome` | `allow_all`, `rules`, `disallow_all`, `fetch_error` (TTL `fetch_error` 1 jam; dihitung error sementara) |
| `jobs.job_type` | `internship`, `program_pelatihan`, `fresh_graduate`, `junior_entry_level`, `lainnya`, `tidak_diketahui` |
| `jobs.level` | `entry`, `junior`, `mid`, `senior`, `tidak_diketahui` (label UI: Entry, Junior, Mid, Senior, Tidak diketahui; `FR-JOB-02`) |
| `sources.status` | `belum_dites`, `aktif`, `bermasalah`, `nonaktif` |
| `confidence` | `tinggi`, `sedang`, `rendah` |
| `category` | `sangat_cocok`, `cocok`, `cukup_cocok`, `kurang_cocok` |
| `not_assessable_reason` | `teks_pendek`, `tanpa_requirement`, `requirement_kurang`, `coverage_rendah` (urutan = prioritas pemilihan satu alasan; `FR-AI-06`) |
| `requirements.scope` | `umum`, `spesifik` |
| `requirements.gate_strictness` | `tegas`, `lunak` |
| `notification_outbox.kind` | `individual`, `digest`, `operational` |
| `notification_outbox.status` | `pending`, `sending`, `sent`, `failed`, `unknown` |
| `reference_items.list_kind` | `bidang`, `wilayah`, `jurusan`, `sertifikasi`, `kata_kunci_program_pelatihan` |
| `reference_items.match_mode` | `phrase_ci`, `abbrev_upper` (hanya kata kunci Program Pelatihan; `FR-JOB-05`) |
| `llm_profiles.api_style` | `openai`, `anthropic` |
| `llm_slot_assignments.slot` | `extraction`, `analysis` |
| `setup_codes.purpose` | `create_account`, `reset` |
| `evaluation_runs.kind` | `gate`, `calibration`, `injection`, `stability`, `check` |
| `evaluation_runs.status` | `queued`, `running`, `cancelled`, `done`, `skipped`, `failed` |
| `evaluation_case_results.set` | `calibration`, `holdout`, `synthetic`, `reserve` |

### 4.5 Waktu efektif dan jendela kandidat

Interval jeda profil disimpan sekali dan global di `profile_incomplete_intervals`. Waktu efektif lowongan dihitung oleh `EffectiveTime` dari `first_seen`, waktu sekarang, dan interval tersebut. Kolom `window_closed_at` diisi oleh `PipelineTick` saat waktu efektif ≥ 3×24 jam, sehingga kueri kandidat cukup menyaring kolom itu tanpa menghitung ulang tiap baris. Lowongan dengan `first_seen` < `profiles.ever_complete_at` tidak menjadi kandidat notifikasi. Lowongan dengan `first_seen` di dalam sebuah interval jeda ditandai tidak menjadi kandidat (`FR-NOTIF-08`).

Definisi tunggal **"Dianalisis terlambat"** memakai ambang yang sama: dianalisis >3×24 jam waktu efektif sejak `first_seen`. Gangguan penyedia LLM hanya menunda dan mengirim satu pesan operasional per hari WIB (`FR-NOTIF-15`); ia tidak dengan sendirinya memberi badge tersebut. Kandidat eligible boleh dikirim hanya selama `window_closed_at` belum lewat (jendela kandidat 3×24 jam waktu efektif). Bila kandidat belum terkirim sampai jendela kandidat berakhir, `SendOutboxJob`/`BuildDigestJob` mencatat log terstruktur "kandidat kedaluwarsa tanpa terkirim" dan kandidat tidak lagi menjadi kandidat. Lowongan yang melewati ambang "Dianalisis terlambat" tidak dinotifikasi (`FR-AI-26`, `FR-COLLECT-18`, `FR-NOTIF-08`). Jeda kanal email, pause kualitas, dan jeda biaya tidak memotong jendela kandidat; selama kanal dijeda kandidat tetap memakai jendelanya dan dapat kedaluwarsa tanpa terkirim (`FR-SETTINGS-08`, `FR-NOTIF-14`).

### 4.6 Pengaturan, default, dan daftar acuan

Tidak ada lagi berkas config yang diedit pemilik. Default berada di kode; hanya nilai yang diubah yang disimpan di database (`FR-SETTINGS-06`).

| Lokasi | Isi | Catatan |
|---|---|---|
| Kode: `App\Settings\SettingDefinitions` | Kunci, tipe, default, rentang, tingkat (M/S/D), bagian halaman, penanda rahasia, aturan antarnilai; kunci Notifikasi dan Operasional yang konkret ada di tabel §3.13 | Mengubah default berarti deploy versi baru. Tingkat M mencakup frekuensi crawl (1–24 jam), kuota AI harian `ai_daily_cap` (1–100), target dan cap biaya (0,01–1000,00; target ≤ cap), ambang peringatan (1–99, default 80% dari cap), threshold (65–100), jam digest (`HH:MM` WIB 00:00–23:59), N digest (default 10, rentang 1–50), batas email individual per run (default 10, rentang 1–10, hanya dapat diturunkan), plafon email harian **wajib** (default 100, rentang 1–1000, tidak dapat dikosongkan), cadangan operasional (default 10, rentang 1 sampai plafon−1, harus < plafon), dan parameter profil LLM (`FR-SETTINGS-14`, `FR-NOTIF-17`, `FR-NOTIF-09`, `FR-COLLECT-08`, `FR-COLLECT-16`, `NFR-COST-04`, `NFR-COST-06`). Tingkat S, D, T sesuai `FR-SETTINGS-14` |
| Kode: konstanta dan `config/` Laravel (tingkat T) | Parameter keamanan (termasuk pembatas login 5 gagal/15 menit per IP, 20 kegagalan/60 menit per akun, pembatas tahap TOTP 10 kode salah/60 menit per akun lintas IP, pembatas `/setup` dan `/setup/totp` 5 gagal/15 menit per IP, lock per akun 5 detik), kesopanan crawl, retensi, retry dan circuit breaker, TTL lock crawl/render, durasi maksimum run evaluasi (default 6 jam), batas respons, target evaluasi, time-box, ambang runtime monitor, jumlah kasus injeksi, rubrik, skema, batas crawl, aturan kedaluwarsa, jendela kandidat, backlog guard, batas retry manual, daftar pemicu render, margin dan ambang indikator kapasitas | Tidak tampil di web (`FR-SETTINGS-14`) |
| Database: `settings`, `setting_versions` | Override nilai tingkat M dan S, versi append-only | §4.3. Reset satu kunci ke default lewat `DELETE /settings/{bagian}/{key}` menghapus override dan menulis versi baru (`FR-SETTINGS-15`) |
| Database: `secrets`, `llm_profiles`, `llm_slot_assignments` | Rahasia terenkripsi; profil LLM dan penetapan slot | §4.3 |
| Database: `reference_items`, `reference_state`, `reference_list_versions`, `reference_drafts` | Daftar acuan, kata kunci Program Pelatihan, versi daftar append-only | Draf, pratinjau, Terapkan |
| Kode: `resources/reference-presets/*.yaml` | Preset awal (IT/SI, Jabodetabek, kata kunci Program Pelatihan) berlabel "contoh"; dimuat saat seeding pertama dan menjadi format impor/ekspor | Bukan sumber kebenaran sesudah seeding |
| Environment | Kredensial infrastruktur: database (tiga pengguna), `APP_KEY`, domain dan `APP_URL`, kredensial S3, kunci publik age, `ALLOW_LOCAL_ENDPOINTS` | §6.8, §7.6 |

Item daftar acuan punya `code` stabil (tidak berubah walau label diganti), `is_archived` (arsip, bukan hapus), alias, dan relasi bidang terkait. Kata kunci Program Pelatihan menyimpan `match_mode` (`phrase_ci`/`abbrev_upper`) dengan inferensi awal di UI; backend selalu memakai mode tersimpan (`FR-JOB-05`).

**Skema YAML daftar acuan (versi 1).** Satu berkas hanya untuk satu `list_kind` (`bidang`, `wilayah`, `jurusan`, `sertifikasi`, atau `kata_kunci_program_pelatihan`). Dokumen YAML harus berupa satu mapping dengan tepat kunci `version`, `list_kind`, dan `items`; kunci asing di tingkat atas maupun item ditolak. `version` wajib bilangan bulat bernilai `1`; `list_kind` wajib string yang cocok dengan salah satu nilai di atas; `items` wajib daftar objek (boleh kosong). Setiap item hanya boleh memakai field berikut:

| Field | Tipe | Wajib | Default | Aturan |
|---|---|---|---|---|
| `code` | string tidak kosong | semua `list_kind` | — | Unik dalam satu berkas; kode stabil |
| `label` | string tidak kosong | semua `list_kind` | — | — |
| `aliases` | daftar string | opsional | `[]` | — |
| `related_codes` | daftar string | opsional | `[]` | Hanya boleh ada untuk `bidang`; setiap kode harus ada di `items` berkas yang sama; tanpa duplikat |
| `match_mode` | enum `phrase_ci`/`abbrev_upper` | wajib untuk `kata_kunci_program_pelatihan` | — | Tidak boleh ada untuk `list_kind` lain |
| `is_archived` | boolean | opsional | `false` | — |
| `is_example` | boolean | opsional | `false` | — |
| `sort_order` | bilangan bulat | opsional | `0` | — |

Field wajib per `list_kind`:

| `list_kind` | Wajib per item | Opsional (default) |
|---|---|---|
| `bidang` | `code`, `label` | `aliases`, `related_codes`, `is_archived`, `is_example`, `sort_order` |
| `wilayah` | `code`, `label` | `aliases`, `is_archived`, `is_example`, `sort_order` |
| `jurusan` | `code`, `label` | `aliases`, `is_archived`, `is_example`, `sort_order` |
| `sertifikasi` | `code`, `label` | `aliases`, `is_archived`, `is_example`, `sort_order` |
| `kata_kunci_program_pelatihan` | `code`, `label`, `match_mode` | `aliases`, `is_archived`, `is_example`, `sort_order` |

**Validasi dan impor YAML.** Ukuran berkas maksimal 256 KB (262.144 byte), diperiksa sebelum parsing; berkas lebih besar ditolak. Parser YAML aman hanya menghasilkan skalar, daftar, dan mapping: mode objek dan tag kustom tidak diaktifkan, tag seperti `!php/object`/`!ruby/object` ditolak, dokumen ganda ditolak, dan anchor/alias ekspansif ditolak untuk mencegah pembentukan objek atau ekspansi berlebihan. Validasi skema bersifat seluruh-berkas: satu item tidak valid (tipe salah, `code` kosong/duplikat, `match_mode` salah, `related_codes` menunjuk kode yang tidak ada, field wajib hilang, atau kunci asing) menolak **seluruh** berkas tanpa mengubah draf. Pesan error menyebut baris untuk kesalahan sintaks/parser/ukuran atau nomor item 1-based bersama `code` (bila ada) dan nama field untuk kesalahan validasi; nomor baris disertakan bila tersedia dari parser. Impor yang lolos menulis hanya ke `reference_drafts` untuk `list_kind` berkas itu dalam satu transaksi; `reference_items`, `reference_state`, dan `reference_list_versions` baru berubah setelah **Terapkan**. Ekspor memakai skema yang sama (satu `list_kind`, field kanonik). Berkas preset `resources/reference-presets/*.yaml` memakai skema dan validator yang sama; preset tidak valid menggagalkan seeding dengan pesan jelas (`FR-SETTINGS-11`).

Perubahan hanya berlaku lewat Terapkan: dalam satu transaksi item ditulis, satu baris `reference_list_versions` (`list_kind`, versi baru, `snapshot` JSON, `hash`) ditambahkan secara append-only, dan `reference_state.applied_version`/`applied_hash` dipindahkan ke versi itu; setelah commit `ApplyReferenceListJob` dijadwalkan. Ekstraksi dan analisis mencatat versi + hash daftar; prefilter menerima `ReferenceConfig` (`target_fields` dari profil, `related_codes` dari daftar bidang versi aktif, versi daftar) sehingga relasi bidang tidak di-hardcode dan analisis lama dapat direproduksi (`FR-SETTINGS-10`, `FR-AI-15`). Menerapkan perubahan daftar yang dipakai ekstraksi (bidang, wilayah, jurusan, sertifikasi) memicu satu gelombang ekstraksi ulang prioritas terendah dan evaluasi ulang prefilter/gerbang; perubahan daftar ini juga menjadi pemicu auto-retry `analisis_gagal` tahap `ekstraksi` (`FR-COLLECT-15`). Perubahan kata kunci Program Pelatihan hanya memicu penentuan ulang jenis oleh backend tanpa LLM dan evaluasi ulang prefilter, tanpa ekstraksi ulang (`FR-AI-17`, `FR-JOB-05`). Menerapkan daftar tidak mematikan notifikasi lowongan; versi daftar dicatat sebagai informasi, bukan syarat kecocokan release gate. Impor YAML menulis ke draf dan baru berlaku setelah Terapkan (`FR-SETTINGS-11`).

### 4.7 Berkas dan volume

| Lokasi | Isi | Catatan |
|---|---|---|
| Volume data uji (`/data/eval`) | 40 lowongan nyata berlabel (20 kalibrasi + 20 hold-out), 10 kasus gerbang sintetis, 10 sampel cadangan berlabel; setiap fixtures membawa snapshot profil evaluasi sendiri; komposisi minimal 5 kasus "Tidak diketahui" dan 4 lowongan Program Pelatihan dengan 3 nama berbeda + 1 hard negative | **Tidak masuk repo** (`FR-AI-23`); ikut backup terenkripsi; diisi dan diedit manual oleh pemilik. Aplikasi (worker, web, CLI) bersifat read-only dan tidak punya rute unggah atau tulis fixtures (`FR-AI-29`, `FR-LLM-18`). Backup membaca volume ini |
| Volume log | Log JSON | Rotasi oleh Docker |
| Volume MySQL | Data basis data | Tidak dipublikasikan ke host |
| `--debug-dump` | Berkas lokal sementara | Hanya saat dijalankan manual lewat CLI (`FR-LLM-15`) |

### 4.8 Integritas dan transaksi

| Kebutuhan | Mekanisme |
|---|---|
| Hasil analisis dan state kandidat konsisten | Satu transaksi menyimpan analisis, menandai `is_current`, dan memperbarui `job_notification_state` (`candidate_window_started_at`, `eligible_at`, `last_category`). Transaksi ini **tidak** menulis baris outbox; `SendOutboxJob`/`BuildDigestJob` menarik kandidat dari database (`FR-NOTIF-09`, `FR-NOTIF-14`) |
| Tidak ada notifikasi ganda | UQ(`dedupe_key`) non-null di outbox + `job_notification_state` + pengecekan ulang saat kirim |
| Klaim pekerjaan pipeline | `FOR UPDATE SKIP LOCKED` pada pemilihan lowongan |
| Lock crawl/render | Baris dengan `expires_at`, diperbarui tiap langkah; `TestSourceJob` memakai `source_locks`, `render_lock`, dan slot paralel yang sama |
| Satu evaluasi pada satu waktu | Diperiksa dari baris `evaluation_runs` berstatus `queued`/`running`: web dan CLI menolak evaluasi kedua selama ada run aktif; `MonitorEvaluationJob` menandai run `running` yang melewati durasi maksimum (default 6 jam, tingkat T) sebagai `failed` (`FR-AI-29`, `FR-LLM-17`) |
| Kuota harian | UQ(`usage_date`,`job_id`) menjamin satu hitungan per lowongan per hari; `usage_kind` disimpan saat baris pertama dibuat; baris yang sudah ada tidak dicek ulang |
| Reservasi kuota | `new_job_reserve = max(1, ceil(20% × kuota_efektif))`; `new` boleh selama total + 1 ≤ kuota; `backfill`/`reanalysis`/`backlog` hanya bila total + 1 + reserve ≤ kuota |
| Recompute profil | `RecomputeEligibilityJob` di antrean `default` (tanpa LLM) dijalankan setelah commit untuk perubahan luar hash; dua arah `dikecualikan` ↔ state aktif sesuai `excluded_reason`; `bukan_lowongan` tidak ikut |
| Gelombang re-analysis | Satu job idempoten dengan kunci debounce tetap (10 menit) dan `ShouldBeUniqueUntilProcessing`; job membaca profil terbaru dan menandai hanya analisis yang versinya usang; aman untuk A→B→A, satu gelombang untuk completeness kembali |
| Snapshot profil evaluasi | Setiap fixtures membawa snapshot profil evaluasi sendiri (payload minim + data gerbang) dan tidak terhubung ke profil produksi; mengedit profil produksi tidak membuat evaluasi usang (`FR-AI-23`, `FR-LLM-18`) |
| Hapus sumber | Satu transaksi: cascade `sources` → `jobs_posting`, `source_url_exclusions`, `crawl_runs`, `source_locks`, `source_test_results`; cascade `jobs_posting` → `extractions`, `requirements`, `analyses`, `analysis_requirement_results`, `job_notification_state`; hapus eksplisit outbox individual `pending`; pertahankan `ai_job_usage_days`, `llm_calls`, dan outbox non-pending dengan `job_id` historis tanpa FK. Hapus ditolak bila `source_locks` aktif |
| Purge | `PurgeRetentionJob` menghapus lowongan 6 bulan setelah kedaluwarsa beserta ekstraksi/requirement/analisis/hasil/state notifikasi; outbox non-pending dihapus eksplisit 6 bulan setelah `created_at`; `ai_job_usage_days` dihapus 6 bulan setelah `usage_date`; log >30 hari |
| Tes sumber | Upsert `source_test_results` status `queued`/`running` lalu `done`/`failed`; `passed`/`result`/`ran_at` terakhir tidak ditimpa sampai selesai; 180 detik dari `started_at`; `LockSweeperJob` menandai `running` >180+30 detik `failed` |
| Riwayat tidak ikut cascade | `ai_job_usage_days.job_id`, `notification_outbox.job_id`, `llm_calls.job_id` adalah integer historis tanpa FK; penghapusan job/sumber tidak menghapus baris ini (kecuali outbox individual pending) |
| Rahasia tidak bocor | Kolom `secrets.ciphertext` dienkripsi; DTO dan log tidak pernah memuat nilai; web hanya `put`/`forget`/`exists`; `SecretReader` hanya di worker dan CLI |
| Versi pengaturan | Simpan/reset pengaturan = satu transaksi (nilai + baris `setting_versions`) |
| Alur `/setup` | `GET /setup` selalu form awal; `POST /setup` selalu memvalidasi kode setup aktif dan menimpa atau membuang payload `/setup` tertunda sebelumnya. Jalur default menyimpan payload tertunda ke sesi server (tidak menulis `users`, `recovery_codes`, atau `setup_codes`; tidak ada kolom state baru). `POST /setup` dengan `skip_totp=1` menjalankan satu transaksi: menulis `users` (`login_enabled=true`, `totp_secret=NULL`, `totp_last_used_step=NULL`), mengisi `setup_codes.used_at`, menghapus payload tertunda, tanpa membuat TOTP atau kode pemulihan; tidak membuat sesi. `POST /setup/totp` hanya menerima payload tertunda sah dan memeriksa `setup_code_id` masih aktif; bila kode setup sudah diganti/dipakai, payload tertunda dihapus dan permintaan ditolak. Bila TOTP valid, satu transaksi menulis/memperbarui `users` (`login_enabled=true`, `totp_secret`), mengisi `totp_last_used_step` dengan langkah waktu kode yang diterima, menulis 10 `recovery_codes`, mengisi `setup_codes.used_at`, lalu menghapus payload tertunda dari sesi. TOTP salah tidak menulis apa pun dan tidak menghanguskan kode setup (`FR-AUTH-10`, `FR-AUTH-12`, `FR-AUTH-13`) |
| Aktivasi TOTP dari Pengaturan | `POST /settings/akun/totp` memvalidasi password saat ini lalu menyimpan `user_id` dan rahasia TOTP baru terenkripsi `APP_KEY` di sesi (tidak menulis `users`/`recovery_codes`, tidak ada kolom state baru). `POST /settings/akun/totp/confirm` memvalidasi kode terhadap payload tertunda; bila valid, satu transaksi menulis `users.totp_secret`, mengisi `totp_last_used_step` dengan langkah waktu kode yang diterima, membuat/menulis 10 `recovery_codes`, membatalkan semua sesi lain (sesi saat ini tetap), menghapus payload tertunda, lalu mengembalikan 10 kode pemulihan plain text sekali. Kode salah tidak menulis apa pun dan tidak membatalkan sesi; dihitung pada pembatas aktivasi TOTP per akun. Bila TOTP sudah aktif, permintaan ditolak (`FR-AUTH-11`, `FR-AUTH-13`) |
| Impor YAML daftar acuan | Validasi ukuran (256 KB), parsing aman, dan skema seluruh-berkas dilakukan sebelum menulis; satu error menolak seluruh berkas tanpa mengubah draf. Impor sukses menulis `reference_drafts` untuk satu `list_kind` dalam satu transaksi tanpa menyentuh `reference_items`/`reference_state`/`reference_list_versions` (`FR-SETTINGS-11`) |
| Terapkan daftar acuan | Satu transaksi menulis item, menambahkan baris `reference_list_versions` (append-only, snapshot + hash), dan memindahkan `reference_state.applied_version`/`applied_hash`; job ekstraksi ulang dibuat setelah commit (`FR-SETTINGS-10`) |
| Fixtures hanya baca | Fixtures diisi dan diedit manual oleh pemilik di folder server; aplikasi (web, worker, CLI) tidak pernah menulis fixtures; `fixtures_hash` dicatat pada run evaluasi dan `validated_versions` (`FR-AI-29`, `FR-LLM-18`) |

---

## 5. Interface design

Bagian ini menjelaskan semua titik temu sistem: antarmuka web (UI), antarmuka ke layanan luar, perintah CLI, dan antarmuka antar-modul. Detail protokol layanan luar ditandai **"verifikasi saat implementasi"** bila bergantung pada dokumentasi penyedia yang bisa berubah.

### 5.1 Ikhtisar

| Jenis | Antarmuka | Protokol | Arah |
|---|---|---|---|
| Pengguna → sistem | Halaman web (Inertia) | HTTPS, HTML + JSON (Inertia) | Masuk |
| Sistem → situs karier | Ambil halaman, sitemap, RSS, robots.txt; render browser | HTTPS (GET) | Keluar |
| Sistem → penyedia LLM | Dua gaya endpoint (OpenAI-compatible, Anthropic-compatible) | HTTPS + JSON | Keluar |
| Sistem → penyedia email | Mailer Laravel; SMTP satu-satunya transport MVP | SMTP dengan TLS | Keluar (satu arah) |
| Sistem → penyimpanan backup | API S3-compatible | HTTPS | Keluar |
| Pemilik → sistem | Perintah CLI | `docker compose run` | Masuk |
| Modul ↔ modul | Antarmuka PHP (`PageFetcher`, `PageRenderer`, `RobotsPolicy`, `LlmClient`, `ReferenceConfig`, `FixtureStatus`, notifier) dan kontrak job | In-process / antrean database | Internal |
| Operator → GHCR / GitHub | Build dan tarik image | HTTPS | Keluar |
| Caddy → ACME | Sertifikat otomatis | HTTPS | Keluar |

Tidak ada API publik untuk pihak ketiga, tidak ada webhook masuk (notifikasi email satu arah, `FR-NOTIF-01`), dan tidak ada balasan email yang diproses.

### 5.2 Antarmuka web (rute Inertia)

Semua rute di bawah **wajib login** kecuali yang tertulis lain (`FR-AUTH-03`; pengecualiannya `/login`, `/health`, dan `/setup` yang hanya aktif selama belum ada akun atau saat pemulihan). Rute yang mengubah state memakai metode POST/PUT/PATCH/DELETE dan token CSRF (`FR-AUTH-06`). Rate limit memakai IP klien nyata dari trusted proxy Caddy; header IP dari klien luar diabaikan (§6.3). Pada pengiriman form yang gagal validasi, server menjawab dengan kembali ke halaman dan pesan error per field (perilaku bawaan Inertia).

| Metode | Path | Halaman / aksi | Catatan | Requirement |
|---|---|---|---|---|
| GET | `/login` | Form login langkah 1 (password) | Tanpa login; menerima `next` (path relatif saja) | FR-AUTH-01, 07 |
| POST | `/login` | Proses password | Rate limit 5 gagal/15 menit per IP: setelah itu IP ditahan dan semua percobaan dari IP itu ditolak 429 (termasuk kredensial benar) sampai jendela tetap 15 menit sejak kegagalan pertama berakhir; percobaan selama ditahan tidak memperpanjang jendela. Semua kegagalan yang sampai ke `POST /login` (password, TOTP, kode pemulihan bila TOTP aktif, username salah) dihitung pada batas akun: jendela tetap 60 menit sejak kegagalan pertama (bukan bergulir); setelah 20 kegagalan, verifikasi berikutnya diserialkan per akun lewat lock (satu request menunggu paling lama 5 detik, request lain saat lock dipegang langsung 429, tanpa sleep); login lengkap mereset hitungan dan jendela ketiga pembatas; kegagalan `/setup` (termasuk `/setup/totp`) dan konfirmasi password tidak dihitung. Bila password benar dan TOTP aktif lanjut ke langkah TOTP; bila TOTP belum aktif langsung membuat sesi; jawaban tidak membedakan akun salah dan password salah | FR-AUTH-09, 13 |
| POST | `/login/totp` | Verifikasi kode TOTP atau kode pemulihan | Hanya setelah password benar untuk akun dengan TOTP aktif; tanpa sesi tantangan TOTP yang sah ditolak. Rate limit per IP dan batas akun yang sama dengan `POST /login`, ditambah pembatas tahap TOTP per akun: maksimal 10 kode TOTP/kode pemulihan salah dalam jendela tetap 60 menit sejak kegagalan pertama, lintas IP; setelah ambang, endpoint ditolak 429 sampai jendela berakhir termasuk untuk kode benar dan kegagalan selama ditahan tidak memperpanjang jendela. Kegagalan TOTP/kode pemulihan dihitung pada ketiga pembatas; login lengkap mereset hitungan dan jendela ketiganya; kode TOTP bekas ditolak (anti-replay); kode pemulihan hangus setelah dipakai; sesi dibuat setelah lolos | FR-AUTH-01, 09, 13 |
| POST | `/logout` | Keluar | Menghapus sesi | NFR-SEC-02 |
| GET | `/setup` | Layar buat akun | **Tanpa login**; hanya ada selama belum ada akun atau selama pemulihan `user:reset` berjalan; selain itu 404. **Selalu menampilkan form awal**, tidak pernah form konfirmasi TOTP atau rahasia TOTP/kode pemulihan; payload `/setup` tertunda di sesi tidak mengubah tampilan ini | FR-AUTH-03, 10, 12, 13 |
| POST | `/setup` | Buat akun (atau pulihkan) dengan kode setup | **Tanpa login**; rate limit 5 gagal/15 menit per IP (pembatas `/setup`); tidak dihitung pada ketiga pembatas login; perbandingan hash berwaktu konstan; memvalidasi kode setup aktif dan username/password, lalu menimpa atau membuang payload `/setup` tertunda yang lama. Tanpa `skip_totp`: hanya menyimpan data tertunda di sesi server (`setup_code_id`, username, hash password argon2id, rahasia TOTP terenkripsi `APP_KEY`, 10 hash kode pemulihan argon2id) tanpa menulis `users`; respons menampilkan rahasia TOTP (QR/teks), 10 kode pemulihan plain text sekali, dan form kode TOTP; akun belum aktif dan kode setup belum hangus. Dengan `skip_totp=1`: satu transaksi menulis `users` (`login_enabled=true`, `totp_secret=NULL`, `totp_last_used_step=NULL`), menghanguskan kode setup (`used_at`), menghapus payload tertunda, tanpa membuat TOTP atau kode pemulihan, lalu redirect ke `/login` tanpa sesi; kode setup yang sudah diganti/dipakai menolak permintaan | FR-AUTH-10, 12, 13 |
| POST | `/setup/totp` | Konfirmasi pendaftaran TOTP | **Tanpa login**; hanya menerima payload `/setup` tertunda yang sah; memakai pembatas `/setup` (5 gagal/15 menit per IP); memeriksa kode setup masih aktif; TOTP valid menjalankan satu transaksi yang menulis/memperbarui `users` (`login_enabled=true`, `totp_secret`), mengisi `totp_last_used_step` dengan langkah waktu kode yang diterima, menulis 10 `recovery_codes`, mengisi `setup_codes.used_at`, dan menghapus payload tertunda dari sesi; TOTP salah tidak menulis apa pun dan tidak menghanguskan kode setup; kode setup sudah diganti/dipakai menghapus payload tertunda dan menolak permintaan | FR-AUTH-10, 13 |
| GET | `/` | Daftar lowongan | Query: `tab`, `page`, filter (termasuk filter level opsional dengan opsi "Tidak diketahui"), `sort` | FR-LIST-01–14 |
| GET | `/jobs/{id}` | Detail lowongan | Mengisi `viewed_at` (menandai "sudah dilihat"); menampilkan `tahap_gagal`, alasan `tidak_dapat_dinilai`, dua tanggal acuan berlabel (`duration_reference_date`, `age_reference_date`) | FR-DETAIL-01–12, FR-LIST-14 |
| POST | `/jobs/{id}/retry` | Coba lagi | Maks 3/hari per lowongan (hitungan bersama, WIB); hanya `detail_gagal`/`analisis_gagal`; satu percobaan tambahan tanpa mereset `validation_failure_count`; prefilter/gerbang dicek sebelum analisis | FR-DETAIL-10, FR-COLLECT-19 |
| POST | `/jobs/{id}/not-a-job` | Tandai "bukan lowongan" dari detail | Menambah pengecualian URL (`reason=manual`) dan menandai job `dikecualikan` (`excluded_reason=bukan_lowongan`) | FR-COLLECT-04, FR-AI-18 |
| GET | `/profile` | Halaman profil | | FR-PROFILE-01–13 |
| PUT | `/profile` | Simpan profil | Peringatan sebelum simpan bila jadi tidak lengkap; hash profil-LLM dihitung di server | FR-PROFILE-06–08 |
| POST / PUT / DELETE | `/profile/entries[/{id}]` | Tambah, ubah, hapus entri pengalaman/proyek | ID buram stabil | FR-PROFILE-02, 12 |
| GET | `/settings` | Pengaturan (mengarah ke bagian pertama) | | FR-SETTINGS-02, 16 |
| GET | `/settings/{bagian}` | Satu bagian pengaturan | `bagian` ∈ notifikasi, email, llm, daftar-acuan, penilaian, operasional, akun; field rahasia hanya berupa `terisi` | FR-SETTINGS-02, 13, 16 |
| PUT | `/settings/{bagian}` | Simpan bagian (notifikasi, email, penilaian, operasional) | Divalidasi di server (rentang, relasi antarnilai, aturan alamat, plafon harian wajib 1–1000 dan cadangan 1 sampai plafon−1; simpan ditolak bila cadangan ≥ plafon; `budget_target_usd` ≤ `budget_cap_usd`; `budget_warning_pct` 1–99; `individual_per_run` 1–10 hanya dapat diturunkan; `digest_hour` format `HH:MM` WIB); konfirmasi password bila tujuan koneksi atau penerima berubah; hapus rahasia hanya bila base URL LLM atau host/port SMTP berubah; bagian penilaian ditolak saat evaluasi berjalan | FR-SETTINGS-03–05, 13–14, FR-LLM-12, FR-NOTIF-18 |
| DELETE | `/settings/{bagian}/{key}` | Kembalikan satu pengaturan ke default | Menghapus override dan menulis baris `setting_versions` baru; tidak ada tampilan riwayat | FR-SETTINGS-15 |
| POST | `/settings/notifikasi/resume` | Tombol Lanjutkan (pause kualitas atau kanal) | Memeriksa syarat resume (grup dua run evaluasi lulus, atau email uji berhasil) | FR-AI-24, 27 |
| POST | `/settings/email/test` | Kirim email uji | Membuat `SendTestEmailJob`; hasil lewat polling; diagnostik dan disarankan setelah email terisi, bukan syarat kanal aktif/terkonfigurasi | FR-NOTIF-18 |
| GET | `/settings/email/test-status` | Polling hasil email uji | JSON ringan | FR-NOTIF-18 |
| POST / PUT / DELETE | `/settings/llm/profiles[/{id}]` | Tambah, ubah, hapus profil LLM | Hanya profil tidak aktif yang dapat dihapus; tujuan berubah → password + kunci diinput ulang; profil kandidat dikunci saat evaluasi; perubahan model/endpoint/kunci mereset `last_test_ok` ke "belum diuji" | FR-LLM-02–04, 12, FR-SETTINGS-13, FR-LLM-13 |
| POST | `/settings/llm/profiles/{id}/test` | Tes koneksi | Membuat `TestLlmConnectionJob`; satu panggilan kecil untuk profil yang diuji, menyimpan `last_test_ok` + `last_test_at` | FR-LLM-13 |
| GET | `/settings/llm/profiles/{id}/test-status` | Polling hasil Tes koneksi | JSON ringan | FR-LLM-13 |
| PUT | `/settings/llm/slots` | Aktifkan profil per slot | Peringatan bila pasangan (`version_hash` + `structured_mode` tiap slot) belum lulus evaluasi; notifikasi lowongan mati sampai evaluasi ulang lulus | FR-LLM-11, FR-LLM-10 |
| POST | `/settings/llm/evaluations` | Mulai evaluasi untuk pasangan profil | Dua langkah: pratinjau perkiraan panggilan dan biaya (termasuk peringatan biaya bila harga belum lengkap), lalu konfirmasi; ditawarkan bila fixtures lengkap dan tidak ada evaluasi berstatus `queued`/`running` (web/CLI) | FR-LLM-17, 18, FR-AI-29 |
| GET | `/settings/llm/evaluations/{id}` | Progres dan hasil agregat | Menampilkan status grup dua tahap (termasuk tahap yang `skipped`), hold-out hanya agregat, `fixtures_hash`, dan status run; polling | FR-LLM-17, FR-AI-29, FR-AI-23 |
| POST | `/settings/llm/evaluations/{id}/cancel` | Batalkan evaluasi | Membatalkan run `queued`/`running` secara manual; run yang melewati batas durasi sudah dianggap `failed` | FR-LLM-17, FR-LLM-18 |
| PUT | `/settings/daftar-acuan/{kind}/draft` | Simpan draf daftar | Belum berlaku; kata kunci Program Pelatihan menyimpan `match_mode` | FR-SETTINGS-10, FR-JOB-05 |
| GET | `/settings/daftar-acuan/{kind}/preview` | Pratinjau dampak | Jumlah lowongan yang diekstrak ulang dan perkiraan biaya | FR-SETTINGS-10 |
| POST | `/settings/daftar-acuan/{kind}/apply` | Terapkan | Satu transaksi: tulis item, tambah baris `reference_list_versions` append-only, pindahkan `applied_version`/`applied_hash`; menjadwalkan `ApplyReferenceListJob`; tidak mematikan notifikasi lowongan | FR-SETTINGS-10, FR-AI-17 |
| POST / GET | `/settings/daftar-acuan/import`, `/settings/daftar-acuan/{kind}/export` | Impor dan ekspor YAML | Satu `list_kind` per berkas, skema versi 1 (kunci atas `version`/`list_kind`/`items`; field item ketat, `match_mode` wajib untuk kata kunci, `related_codes` hanya `bidang` dan harus menunjuk kode di berkas yang sama); batas 256 KB, parser YAML aman tanpa objek/tag kustom/dokumen ganda/anchor ekspansif; satu item tidak valid menolak seluruh berkas dengan pesan baris/item dan field; impor yang lolos menulis hanya `reference_drafts` untuk `list_kind` itu (belum berlaku sebelum Terapkan); ekspor memakai skema yang sama | FR-SETTINGS-11 |
| PUT | `/settings/akun` | Ubah username dan password | Memerlukan password saat ini; semua sesi dihapus; TOTP tetap berlaku; status TOTP ditampilkan di bagian Akun | FR-AUTH-11, 13 |
| POST | `/settings/akun/totp` | Mulai aktivasi TOTP | Hanya bila TOTP belum aktif; memerlukan password saat ini (salah dihitung pada pembatas konfirmasi password); setelah benar membuat rahasia TOTP baru terenkripsi `APP_KEY` di payload sesi (`user_id`, rahasia) lalu menampilkan QR/teks; bila TOTP sudah aktif ditolak | FR-AUTH-11, 13 |
| POST | `/settings/akun/totp/confirm` | Konfirmasi aktivasi TOTP | Hanya menerima payload aktivasi tertunda yang sah; kode valid menjalankan satu transaksi: menulis `users.totp_secret`, mengisi `totp_last_used_step` dengan langkah waktu kode yang diterima, menulis 10 `recovery_codes`, membatalkan semua sesi lain (sesi saat ini tetap), menghapus payload tertunda, dan menampilkan 10 kode pemulihan plain text sekali. Kode salah tidak menulis apa pun, tidak membatalkan sesi, dan dihitung pada pembatas aktivasi TOTP per akun (5 gagal/15 menit, jendela tetap); setelah ambang ditolak 429 | FR-AUTH-11, 13 |
| GET | `/sources` | Daftar sumber | Filter status | FR-SOURCE-02, 09 |
| POST | `/sources` | Tambah sumber | Status awal Belum dites | FR-SOURCE-01, 04 |
| PUT | `/sources/{id}` | Ubah sumber | Ubah URL/host/selector → Belum dites | FR-SOURCE-14–15 |
| DELETE | `/sources/{id}` | Hapus sumber | Konfirmasi di UI; ditolak bila sumber sedang di-crawl; cascade satu transaksi (§4.8); outbox individual pending dihapus, riwayat kuota/outbox non-pending dipertahankan | FR-SOURCE-16 |
| POST | `/sources/{id}/status` | Aktifkan / nonaktifkan | Aktivasi pertama memicu backfill tanpa notifikasi; `ever_activated_at` diisi setelah crawl listing pertama sukses; edit URL/host/selector mengulang backfill | FR-SOURCE-03, 10, FR-COLLECT-13 |
| POST | `/sources/{id}/test` | Mulai Tes sumber | Upsert `source_test_results` status `queued`; membuat job `TestSourceJob` di antrean collector; jawaban cepat berisi ID tes, atau penolakan "sumber sedang di-crawl; coba lagi setelah selesai" tanpa menunggu antrean; `passed`/`result`/`ran_at` terakhir dipertahankan | FR-SOURCE-05, 07, FR-COLLECT-14 |
| GET | `/sources/{id}/test-status` | Polling hasil tes | JSON ringan berisi `status` (`queued`/`running`/`done`/`failed`) dan hasil terakhir; "antre" tidak dihitung timeout; 180 detik dihitung dari `started_at` | FR-SOURCE-12, FR-COLLECT-14 |
| POST | `/sources/{id}/run` | Jalankan sekarang | Hanya sumber Aktif; dibatasi backlog guard | FR-SOURCE-17, FR-COLLECT-18 |
| DELETE | `/sources/{id}/exclusions/{eid}` | Batalkan pengecualian URL | Mengembalikan job `dikecualikan` beralasan `bukan_lowongan` ke antrean; job `kedaluwarsa` ikut diubah state tetapi tetap dilewati pemilih | FR-COLLECT-04 |
| POST | `/sources/{id}/not-a-job` | Tandai "bukan lowongan" dari hasil Tes sumber | Payload `url`; menambah pengecualian `reason=manual`; bila job ada, tandai `dikecualikan` beralasan `bukan_lowongan`; tidak fetch/AI | FR-COLLECT-04, FR-AI-18 |
| GET | `/health` | Pemeriksaan kesehatan | **Tanpa login dan di luar middleware sesi** sehingga tidak menulis ke tabel `sessions`; hanya `ok`/`gagal`, tanpa data; dipakai healthcheck container `web` lewat FastCGI (§7.3) dan publik lewat Caddy | NFR-OPS-09 |

**Daftar acuan.** Dikelola lewat bagian Daftar acuan (`FR-SETTINGS-10`, `11`); hanya paket preset per negara/bidang yang ditunda.

**Kontrak data ke halaman.** Controller tidak pernah mengirim model Eloquent utuh. Setiap halaman memakai resource/DTO dengan daftar field eksplisit, sehingga kolom internal (hash, kunci, payload mentah) tidak bocor ke browser (`NFR-SEC-17`). Field rahasia dikirim sebagai penanda `terisi`; nilainya tidak pernah meninggalkan server. Isi lowongan dan hasil LLM dikirim sebagai teks dan dirender sebagai teks biasa; `dangerouslySetInnerHTML` dilarang untuk konten lowongan (`NFR-SEC-16`).

**Status latar belakang.** Halaman tidak memakai WebSocket. Tes sumber memakai polling `test-status` (interval beberapa detik, berhenti saat `done`/`failed`; timeout 180 detik dihitung dari `started_at`, sedangkan `queued` hanya menampilkan "antre"). Tes koneksi LLM, email uji, dan evaluasi memakai pola polling yang sama (evaluasi berhenti saat selesai atau dibatalkan). Status lain (banner, state pipeline) segar saat halaman dimuat ulang.

**Parameter daftar.** `tab=rekomendasi|semua`; `page` (25/halaman, `NFR-UX-05`); filter sesuai `FR-LIST-04–06` termasuk filter level opsional (opsi "Tidak diketahui"); urutan default skor tertinggi lalu `first_seen`. Seluruh filter dan urutan dilakukan di server (query berindeks).

### 5.3 Antarmuka ke situs karier (keluar)

| Aspek | Aturan | Requirement |
|---|---|---|
| Metode | Hanya GET; tanpa login, tanpa melewati proteksi akses | NFR-COMP-01 |
| robots.txt | Diambil dan dicache 24 jam per host di `robots_cache`; 404 = boleh (`allow_all`), 5xx/timeout = tidak boleh (`fetch_error`, cache 1 jam) dan dihitung error sementara; berlaku juga untuk render; collector DB hanya punya akses ke `robots_cache` | NFR-COMP-02, 03 |
| Agen pengguna | Jujur, menyebut nama proyek | NFR-COMP-02 |
| Kesopanan | Maks 2 sumber paralel; jeda ≥1,5 detik per domain | FR-COLLECT-08 |
| Batas | Timeout 20 dtk (fetch) / 180 dtk (render); batas ukuran respons; satu retry jaringan; anggaran crawl 4 jam; timeout `TestSourceJob` 180 dtk dari `started_at` | FR-COLLECT-05–07, FR-SOURCE-12 |
| Anti-SSRF | Skema `http/https` saja; alamat tujuan diperiksa **di setiap lompatan redirect**; nama host di-resolve lalu IP yang ditolak (loopback, privat, link-local, metadata cloud) diblokir. Untuk browser, lapisan utama adalah blokir egress jaringan container collector; pemeriksaan aplikasi di `PageFetcher` tetap berlaku | NFR-SEC-15 |
| Egress jaringan collector | Koneksi keluar container collector ke alamat privat, loopback, link-local, metadata cloud, atau jaringan internal ditolak di tingkat host/Docker, kecuali `db:3306`; berlaku untuk proses PHP dan Chrome | NFR-SEC-15 |
| Data terstruktur | JSON-LD `JobPosting` dibaca dan diverifikasi sebelum ekstraksi AI; menang untuk deadline, `published_at`, lokasi, judul, dan perusahaan; input tidak tepercaya; nilai tidak valid diabaikan | FR-COLLECT-21 |
| Keluaran | Teks bersih + hash konten (mencakup JSON-LD terverifikasi), bukan HTML mentah | FR-COLLECT-05 |

### 5.4 Antarmuka ke penyedia LLM (keluar)

Adapter `App\Llm` menyembunyikan dua gaya endpoint dari sisa sistem (§3.8). **Detail di tabel ini adalah rancangan; verifikasi terhadap dokumentasi penyedia saat implementasi M3, dan `llm:check` menguji kemampuan yang dibutuhkan** (`FR-LLM-13`).

| Aspek | OpenAI-compatible | Anthropic-compatible |
|---|---|---|
| Endpoint | `POST {base_url}/chat/completions` | `POST {base_url}/v1/messages` |
| Autentikasi | Header `Authorization: Bearer <key>` | Header kunci API + header versi API |
| Keluaran terstruktur | Mode skema JSON (`response_format`) bila `structured_mode` mengizinkan; selain itu JSON diminta lewat instruksi | Pemanggilan alat (tool use) dengan skema masukan = skema keluaran; selain itu lewat instruksi |
| Penghitungan token | Dibaca dari bidang `usage` (token masukan, keluaran, dan bila ada token cache) | Dibaca dari bidang `usage` (termasuk token cache baca/tulis bila ada) |
| Cache prompt | Otomatis di sisi penyedia bila ada; awalan stabil (profil) | Penanda cache eksplisit pada blok awalan bila `prompt_cache=auto` |
| Persyaratan wajib | Keluaran terstruktur **dan** laporan token | Sama |

Aturan umum:

- Base URL wajib `https` (alamat privat/loopback hanya bila `ALLOW_LOCAL_ENDPOINTS` aktif); kunci dari penyimpanan terenkripsi profil aktif (`FR-LLM-03–05`).
- Harga model opsional per profil, tetapi **penghitungan biaya dan batas biaya aktif hanya bila kedua slot punya harga lengkap**. Bila salah satu slot belum lengkap (mode token): slot tanpa harga tidak dihitung biayanya, token tetap dicatat, ambang biaya nonaktif, kuota efektif = `operational.ai_daily_cap`, dan banner permanen menyebut slot yang belum berharga (`FR-LLM-09`, `NFR-COST-06`).
- `structured_mode` (`auto`/`native`/`prompt_only`) diuji `llm:check`/Tes koneksi per profil; mengubahnya tidak mengubah `version_hash` tetapi menandai evaluasi usang dan mematikan notifikasi lowongan sampai evaluasi ulang lulus (`FR-LLM-06`, `FR-LLM-10`).
- Pemetaan error di §5.9. Isi permintaan/jawaban tidak dicatat (`FR-LLM-15`).
- Hasil selalu divalidasi ulang oleh backend terhadap skema §5.7, apa pun mode yang dipakai (`FR-LLM-06`).

### 5.5 Antarmuka ke penyedia email (keluar)

Pengiriman memakai mailer Laravel; **SMTP adalah satu-satunya transport email di MVP** dan diuji sebagai transport acuan; transport lain ditunda. Penyedia dipilih pemilik lewat bagian Email (`FR-NOTIF-01`, `FR-NOTIF-18`). Spesifikasi tidak terikat satu vendor.

| Aspek | Rancangan | Requirement |
|---|---|---|
| Transport | Host, port (25, 465, 587, atau 2525), enkripsi TLS, nama pengguna dan kata sandi dari pengaturan Email; kredensial di `secrets`; alamat pengirim dan penerima dari pengaturan (bukan data profil) | FR-NOTIF-18, FR-SETTINGS-13, NFR-SEC-05 |
| Format | **Plain text** tanpa bagian HTML; subject dari template tetap (karakter kontrol dan baris baru dari teks lowongan dibuang); sistem tidak meminta pelacakan open/click | FR-NOTIF-05, 13, BR-18 |
| Panjang | Individual: satu email per lowongan. Digest: satu email (top N default 10, rentang 1–50, "dan X lainnya"), tanpa pemecahan | FR-NOTIF-06 |
| Isi | Posisi, perusahaan, lokasi, sistem kerja, jenis lowongan, skor, ringkasan singkat (satu kalimat dari kalimat pertama `reasoning`, maks 200 karakter, diturunkan backend), confidence singkat, deadline, label "Level tidak diketahui"/"Jenis tidak diketahui" bila berlaku; tanpa URL dari LLM | FR-NOTIF-05, FR-AI-20, BR-18 |
| Tautan | Individual: satu tautan ke URL lowongan asli yang tersimpan. Digest dan operasional: tautan ke aplikasi (`APP_URL`) tanpa token | FR-NOTIF-03, 13, FR-AUTH-04 |
| Retry | Timeout, koneksi gagal, atau balasan sementara 4xx (421, 450, 451, 452) → retry hingga 5× dengan backoff lalu ditunda selama masih kandidat; autentikasi gagal/akses ditolak (530, 534, 535, 538) → jeda kanal + alert banner web dan log tanpa retry; penolakan permanen 5xx lain (550, 551, 552, 553, 554, dan 5xx lain di luar daftar autentikasi) → tandai gagal + alert tanpa jeda kanal | FR-NOTIF-14 |
| Run & jendela | Satu run = satu eksekusi `SendOutboxJob` (tiap menit): batas email individual per run adalah pengaturan tingkat M (default 10, rentang 1–10, hanya dapat diturunkan), skor tertinggi dulu; pengiriman hanya selama jendela kandidat (3×24 jam waktu efektif) belum berakhir; kandidat yang tidak terkirim sampai jendela kandidat berakhir dicatat di log terstruktur "kandidat kedaluwarsa tanpa terkirim" | FR-NOTIF-08, 09, 11 |
| Dedupe | UQ non-null `dedupe_key`: `job:{id}:individual:first`, `job:{id}:individual:upgrade`, `digest:{tanggal_WIB}`, dan `operational:{kunci}` (satu kali per jenis per hari WIB dengan entitasnya, `FR-NOTIF-15`; kunci `budget:{tanggal}:{warning\|100}`); `window_id` informasional | FR-NOTIF-14, 15 |
| Plafon | `notify.daily_cap` **wajib** (default 100, rentang 1–1000, tidak dapat dikosongkan) dan cadangan operasional `notify.operational_reserve` (default 10, rentang 1 sampai plafon−1, harus < plafon; simpan ditolak bila cadangan ≥ plafon); dihitung per hari WIB; digest dan pesan operasional memakai cadangan | FR-NOTIF-17 |
| Status notifikasi lowongan | Turunan: efektif = release gate lulus ∧ tidak ada pause kualitas ∧ profil lengkap ∧ kanal email terkonfigurasi ∧ kanal email tidak dijeda; jeda biaya bukan syarat; banner menampilkan status dan alasan bila mati (`FR-SETTINGS-08`, `FR-NOTIF-10`) | FR-SETTINGS-08, FR-NOTIF-10, FR-NOTIF-14 |
| Status operasional | Turunan: aktif otomatis bila kanal email terkonfigurasi dan tidak dijeda; ditampilkan di UI, bukan toggle manual; saat belum aktif atau kanal dijeda, pesan operasional hanya banner web dan log | FR-SETTINGS-09 |
| Kanal dijeda | Autentikasi gagal atau akses ditolak (530, 534, 535, 538) → jeda kanal + alert banner/log tanpa retry; notifikasi lowongan efektif mati, analisis dan jendela kandidat tetap berjalan; kandidat dapat kedaluwarsa tanpa terkirim; Lanjutkan setelah email uji berhasil | FR-NOTIF-14, FR-SETTINGS-08, FR-AI-27 |
| Arah | Satu arah. Tidak ada webhook, balasan yang diproses, atau laporan bounce masuk; `sent` berarti diterima penyedia; `sending` >5 menit → `unknown` + alert | FR-NOTIF-01, 14 |
| Alamat tujuan | Host SMTP diperiksa dengan aturan alamat yang sama dengan LLM (§6.8); `ALLOW_LOCAL_ENDPOINTS` mengizinkan relay lokal | NFR-SEC-15, 18 |

Tautan ke aplikasi di digest dan pesan operasional memuat `APP_URL` (dari environment); membuka tautan tanpa sesi diarahkan ke Login lalu kembali ke tujuan (`FR-AUTH-04`).

### 5.6 Antarmuka lain (keluar)

| Layanan | Kegunaan | Catatan |
|---|---|---|
| Penyimpanan S3-compatible | Unggah backup terenkripsi | Kunci akses di environment; kredensial hanya untuk tulis/daftar/hapus pada bucket backup (`NFR-OPS-08`) |
| GHCR | Tarik image app dan Caddy | Token baca hanya bila repositori privat; image publik tidak butuh |
| GitHub Actions | CI: tes, build, push image | Rahasia CI terpisah dari rahasia produksi |
| ACME (Let's Encrypt) | Sertifikat HTTPS otomatis oleh Caddy | Butuh domain yang mengarah ke VPS; **domain diurus pemilik** |

### 5.7 Skema keluaran LLM

Skema dituliskan di berkas prompt (bagian kode) dan divalidasi di backend. Nama field bersifat rancangan; yang mengikat adalah isinya. Seluruh teks bebas dari LLM diperlakukan sebagai plain text dan URL di dalamnya dibuang (`BR-18`).

**Ekstraksi (slot `extraction`)** — tidak menerima profil (`NFR-SEC-07`):

| Field | Isi | Catatan |
|---|---|---|
| `bukan_lowongan` | boolean | Bila benar, lowongan ditandai dan masuk pengecualian (FR-AI-18) |
| `judul`, `perusahaan`, `lokasi_teks`, `sistem_kerja`, `tipe_kerja` | teks/enum, boleh `tidak_diketahui` | Nilai tidak ada → `tidak_diketahui`, bukan dikarang. Nilai JSON-LD valid menang atas keluaran LLM (`FR-COLLECT-21`). `tipe_kerja` memakai enum FR-JOB-02 (termasuk `program_pelatihan`); prompt memuat definisi dan contoh jangkar (MT, MDP, ODP, GTP) serta hard negative ("Sales Trainee") |
| `fields` | satu atau lebih kode dari daftar acuan bidang (array; `FR-JOB-17`) | Netral bidang; nilai "Tidak jelas" selalu tersedia |
| `wilayah` | kode dari daftar acuan wilayah, bila ada | FR-SETTINGS-10 |
| `level` | enum `entry`/`junior`/`mid`/`senior`/`tidak_diketahui` | Label UI: Entry, Junior, Mid, Senior, Tidak diketahui (`FR-JOB-02`) |
| `deadline` | tanggal atau kosong | Untuk kedaluwarsa (FR-COLLECT-10); JSON-LD valid menang atas LLM (`FR-COLLECT-21`) |
| `published_at` | tanggal publikasi atau kosong | Menjadi `jobs_posting.published_at`; dasar `age_reference_date` (`FR-AI-28`); JSON-LD valid menang atas LLM (`FR-COLLECT-21`) |
| `salary_text` | teks rentang gaji atau kosong | `FR-JOB-01` |
| `persyaratan[]` | daftar objek: `id`, `teks`, `jenis` (gerbang / skill / pengalaman / lainnya), `wajib`, `is_ambiguous`, `scope` (`umum`/`spesifik`), dan field gerbang (batas umur, jenjang, jurusan, IPK, tahun lulus, status studi, sertifikasi) beserta `gate_strictness` (`tegas`/`lunak`) bila relevan | Satu baris per persyaratan (E24). `is_ambiguous`, `scope`, dan `gate_strictness` **hanya** dikeluarkan tahap ekstraksi karena coverage dihitung sebelum analisis (`FR-AI-03`). `qualifications` di `jobs_posting` diambil dari array `persyaratan[].teks` |

**Prioritas JSON-LD terverifikasi.** Bila JSON-LD `JobPosting` lolos verifikasi (`FR-COLLECT-21`), nilai valid untuk `judul`, `perusahaan`, `lokasi_teks`, `deadline`, dan `published_at` menang atas keluaran LLM; kelima field itu dikirim ke prompt sebagai "sudah diketahui" atau tidak diminta ulang sehingga token keluaran berkurang. LLM tetap menghasilkan requirement, `level`, `tipe_kerja`, dan `fields`; `wilayah` tetap dipetakan dari ekstraksi ke daftar acuan wilayah (`FR-JOB-09`). Backend menggabungkan keduanya dengan prioritas JSON-LD; nilai JSON-LD yang gagal verifikasi diabaikan dan field diisi ekstraksi AI.

**Analisis (slot `analysis`)** — menerima profil minim dan hasil ekstraksi:

| Field | Isi | Catatan |
|---|---|---|
| `persyaratan_hasil[]` | per persyaratan: `id`, `status` (terpenuhi / sebagian / tidak / tidak_ditemukan), `bukti_ids[]` (ID entri profil), `kutipan` | Hanya status dan bukti per requirement; **tanpa** `is_ambiguous` (sudah dari ekstraksi). Kutipan gerbang wajib valid 100% (NFR-AI-05) |
| `nilai_peran` | salah satu dari 1, 0,5, 0 (nilai lain ditolak validasi) | Masuk rumus skor: `25×peran + 75×Σwᵢsᵢ/Σwᵢ`; **bukan** requirement |
| `reasoning` | teks pendek | Wajib ada (NFR-AI-05). Alasan email = kalimat pertama `reasoning` dipotong backend maksimal 200 karakter (`FR-AI-20`) |
| `skill_gap[]` | daftar skill yang belum dimiliki | Untuk halaman detail |

Backend menentukan jenis dari kata kunci judul (kata kunci Program Pelatihan dari daftar acuan dengan `match_mode` tersimpan — `phrase_ci` atau `abbrev_upper`; yang cocok menang atas `tipe_kerja` dari LLM) dan menghitung sisanya: requirement gerbang dievaluasi untuk eligibility tetapi dikeluarkan dari skor, coverage, dan syarat minimal 2 requirement; soft skill digabung sebagai kategori `lainnya` berbobot 1 (3 bila wajib); `tidak_dapat_dinilai` memakai satu alasan dengan prioritas `teks_pendek` → `tanpa_requirement` → `requirement_kurang` → `coverage_rendah` — `teks_pendek` (teks bersih <300 karakter) diperiksa **sebelum ekstraksi** tanpa panggilan LLM dan pipeline berhenti; skor akhir, cap peran, kategori, confidence, gerbang keras, umur (`age_reference_date`), durasi/total pengalaman (`duration_reference_date`) (`BR-02`, `BR-25`, `FR-AI-03–06`, `FR-AI-28`). Hasil yang gagal skema atau validasi kutipan dihitung sebagai kegagalan validasi per tahap; setelah 3 run gagal, lowongan menjadi `analisis_gagal` dengan `tahap_gagal` `ekstraksi` atau `analisis` (`FR-COLLECT-15`).

### 5.8 Antarmuka CLI

Semua perintah dijalankan lewat `docker compose run --rm <service> php artisan <perintah>` (atau `exec` pada container yang sedang jalan). Perintah berjalan di image app yang sama dengan web.

| Perintah | Fungsi | Dipakai oleh |
|---|---|---|
| `llm:check [--slot=…] [--profile=…]` | Uji koneksi, kunci, model, dukungan keluaran terstruktur, laporan token; satu panggilan kecil per profil yang diuji. Tanpa argumen menguji setiap profil yang dipakai slot aktif sekali (profil yang sama di kedua slot cukup sekali); `--slot`/`--profile` mempersempit target; hasil + waktu tes disimpan per profil | FR-LLM-13, UC-21 |
| `notify:check` | Kirim satu email uji ke alamat penerima dan laporkan hasilnya | FR-NOTIF-18 |
| `eval:run [--extraction=…] [--analysis=…] [--debug-dump]` | Jalankan evaluasi untuk pasangan profil (default: pasangan aktif); tanpa flag berperilaku sama dengan gate web: dua run berurutan otomatis dalam satu grup termasuk uji injeksi dan stabilitas, tidak ada mode tambahan. `eval:run` menolak bila ada evaluasi web berstatus `queued`/`running` (aturan satu evaluasi pada satu waktu yang sama dengan web). `--debug-dump` hanya untuk kasus kalibrasi dan hanya ada di CLI | FR-AI-23–25, 29, FR-LLM-17 |
| `source:test <id>` | Tes sumber dari terminal tanpa menyimpan lowongan; job di antrean collector dengan aturan kunci dan paralelisme yang sama; ditolak bila sumber sedang di-crawl | FR-SOURCE-05, 07, FR-COLLECT-14 |
| `crawl:run [<id>]` | Jalankan crawl untuk satu sumber atau semua sumber Aktif | FR-SOURCE-17 |
| `queue:work` / `schedule:work` / `collector:work` | Proses antrean dan penjadwal (dijalankan Supervisor di container) | §3.4 |
| `backup:run` | Dump → enkripsi age → unggah ke S3; dipanggil cron host | NFR-OPS-08 |
| `setup-code:issue` | Menerbitkan kode setup sekali pakai bila belum ada baris `users` sama sekali; mencetak kode ke stdout dan menyimpan hash SHA-256; kode lama ditandai `used_at` sehingga tidak berlaku dan payload `/setup` tertunda yang menunjuk kode lama dibatalkan saat diperiksa; dijalankan otomatis oleh entrypoint container `web` hanya bila perintah yang dijalankan php-fpm, dan dapat dijalankan manual sebagai jaring pengaman; worker, collector, dan perintah CLI lain tidak memanggilnya | FR-AUTH-10, NFR-SEC-10 |
| `user:reset` | Menghapus semua sesi, menonaktifkan login (`login_enabled` salah), menghapus rahasia TOTP, `totp_last_used_step`, dan kode pemulihan, mereset pembatas tahap TOTP dan aktivasi TOTP, dan menerbitkan kode setup baru ke keluaran perintah (kode lama hangus). `user:reset` memakai alur `/setup` yang sama: `POST /setup` default hanya menyimpan data tertunda, sedangkan jalur `skip_totp=1` atau `POST /setup/totp` valid menulis/memperbarui akun dalam satu transaksi; setelah reset pemilik boleh memilih TOTP atau lewati. Login aktif kembali setelah jalur lewati berhasil atau `POST /setup/totp` valid dengan username/password baru dan TOTP terdaftar ulang | FR-AUTH-12, 13 |

Kode keluar: 0 sukses, bukan 0 gagal; keluaran manusiawi ke stdout, tanpa rahasia. `eval:run` mencatat hasil dan versi tervalidasi ke database (§4.3 `evaluation_runs`, `validated_versions`; `fixtures_hash` dicatat pada run dan `validated_versions`); aplikasi hanya membaca fixtures. Evaluasi juga dapat dijalankan dari web (§3.14); CLI memakai aturan satu evaluasi pada satu waktu yang sama, dan tetap menjadi satu-satunya jalur untuk `--debug-dump`.

### 5.9 Pemetaan error penyedia dan layanan

| Kondisi | Kelas internal | Tindakan | Requirement |
|---|---|---|---|
| LLM timeout, 5xx, 429 | `ProviderTransient` | Retry 3× (1s/5s/15s), lalu antre ulang +15 menit; circuit breaker 15 menit; bukan attempt validasi | FR-AI-26 |
| LLM 401/402/403 | `ProviderAuth` | Set `llm_halted`, tanpa retry; banner + satu pesan operasional | FR-LLM-14 |
| LLM 400 | `InvalidRequest` | Dicatat sebagai kesalahan konfigurasi; tidak di-retry | FR-LLM-12 |
| Keluaran gagal skema/kutipan | `InvalidOutput` | Dihitung kegagalan validasi tahap berjalan; setelah 3 run → `analisis_gagal` dengan `tahap_gagal` `ekstraksi` atau `analisis` | FR-COLLECT-15 |
| Email: timeout, koneksi gagal, balasan sementara 4xx (421, 450, 451, 452) | — | Retry hingga 5× dengan backoff; lalu ditunda ke siklus berikutnya selama masih kandidat | FR-NOTIF-14 |
| Email: autentikasi gagal atau akses ditolak (530, 534, 535, 538) | — | Kanal dijeda + alert di banner web dan log tanpa retry (kanal itu sendiri tidak dapat dipakai) | FR-NOTIF-14, 15 |
| Email: penolakan permanen 5xx lain (550, 551, 552, 553, 554, dan kode 5xx di luar daftar autentikasi) | — | Pesan ditandai gagal + alert tanpa jeda kanal | FR-NOTIF-14 |
| Render: sandbox penuh tidak tersedia di produksi | — | Jalur render dinonaktifkan seluruhnya; hanya fetch statis. Sumber yang memerlukan render ditandai `butuh_render` dan gagal dengan alasan butuh render; teks statis <300 karakter dari sumber lain → `tidak_dapat_dinilai` alasan `teks_pendek` tanpa LLM | NFR-SEC-16, FR-COLLECT-05, FR-AI-06 |
| Situs karier 403 / 4xx lain di luar aturan | — | Hitung kegagalan sumber; 2 kegagalan berturut-turut → Bermasalah. 429/408/timeout/error jaringan = error sementara, 4 siklus sementara berturut-turut dihitung 1 kegagalan; siklus sukses = listing berhasil, bukan penurunan drastis, dan bukan 0 link, lalu mereset hitungan | FR-COLLECT-12 |
| Situs karier timeout / 5xx | — | Error sementara; 4 siklus sementara berturut-turut dihitung 1 kegagalan; 2 kegagalan berturut-turut → Bermasalah | FR-COLLECT-12 |
| robots.txt 5xx/timeout | — | Cache `fetch_error` 1 jam; dianggap tidak boleh dan dihitung error sementara collector, bukan kegagalan robots permanen | NFR-COMP-03 |

### 5.10 Kontrak internal

| Antarmuka | Penanda tangan | Dipakai oleh | Catatan |
|---|---|---|---|
| `PageFetcher::fetch(url, opts): FetchResult` | URL, opsi (timeout, batas ukuran) → status, teks, header, URL akhir | `Collection` | Pemeriksaan anti-SSRF di tiap lompatan |
| `PageRenderer::render(url, opts): RenderResult` | Sama, dengan browser | `Collection` | Hanya tersedia bila sandbox penuh aktif; tanpa itu jalur render dinonaktifkan. Bisa diganti implementasi lain tanpa ubah pemanggil |
| `RobotsPolicy::allows(url): RobotDecision` | | `PageFetcher`, `PageRenderer` | Cache di `robots_cache`: rules/404 24 jam; 5xx/timeout `fetch_error` 1 jam dan dihitung error sementara collector |
| `LlmClient::complete(LlmRequest): LlmResponse` | Lihat §3.8 | `Extraction`, `Analysis` | Dua adapter; mencatat `profile_id`/`evaluation_run_id` |
| `Notifier::send(Message): SendResult` | Pesan plain text (subject, isi, satu tautan) | `Notification` | Implementasi email (mailer Laravel; SMTP satu-satunya transport MVP) |
| `NotificationRules::eligible(job, now): Decision` | Termasuk jendela kandidat (3×24 jam waktu efektif), syarat `first_seen ≥ profiles.ever_complete_at`, dan ambang `max(threshold, 80)` bila `job_type` atau `level` `tidak_diketahui` (diterapkan sekali) | `Notification`, `Analysis` | Murni, di `App\Core` |
| `RecomputeEligibilityJob` | ID lowongan + jenis perubahan (`gate`/`prefilter`) → state baru; tanpa LLM | `Profile`, `Core` | Dijalankan setelah commit; dua arah `dikecualikan` ↔ state aktif; `bukan_lowongan` tidak ikut |
| `source_test_results.status` | `queued`/`running` → `done`/`failed`; hasil terakhir tidak ditimpa sampai selesai | `Collection\Sources`, `Web` | Batas 180 detik dari `started_at`; `LockSweeperJob` menandai timeout |
| `ReferenceConfig` | `target_fields` (profil) + `related_codes` + versi/hash daftar bidang aktif | `Core\Prefilter`, `Core\Gates`, `Reference` | Relasi bidang tidak di-hardcode; hasil dapat direproduksi (`FR-AI-15`, `FR-SETTINGS-10`) |
| `FixtureStatus::inspect(path): FixtureReport` | Memeriksa 40+10+10 fixtures, snapshot profil evaluasi lengkap menurut `FR-PROFILE-06`, komposisi minimal, dan kelengkapan label | `Evaluation`, `Web` | Read-only; dipakai pratinjau evaluasi dan UI (`FR-LLM-18`) |
| Status `evaluation_runs` (`queued`/`running`) | Satu evaluasi pada satu waktu | `Evaluation` (web dan CLI), `MonitorEvaluationJob` | Evaluasi kedua ditolak selama ada run `queued`/`running`; run `running` > durasi maksimum (default 6 jam, tingkat T) ditandai `failed` |
| Kontrak job | Setiap job menerima ID (bukan objek), idempoten, tahan eksekusi ganda | Antrean | Kunci unik di tabel hasil mencegah dobel |
| `SecretWriter::put/forget/exists`, `SecretReader::reveal` | Kunci pengaturan, nilai | `Settings`, `Llm`, `Notification` | `reveal` hanya terdaftar di proses worker dan perintah CLI, tidak pernah di web (§6.8) |
| `SettingsSnapshot::forJob()` | — → nilai efektif tidak berubah | Web dan worker (bukan collector) | Satu snapshot per pekerjaan dan request (§3.13); nilai yang dibutuhkan collector diteruskan lewat payload job (`FR-COLLECT-18`) |
| `JsonLdJobPosting::parse(html, source): StructuredData` | HTML halaman + nama perusahaan sumber → field terverifikasi (`deadline`, `published_at`, lokasi, judul, perusahaan) | `Collection\Normalize`, `Extraction` | Membersihkan teks, memeriksa tanggal, mencocokkan perusahaan; nilai gagal diabaikan dan jatuh ke LLM (`FR-COLLECT-21`) |
| Payload job collector | `backlog_guard`, batas crawl/render, render aktif, kata kunci Program Pelatihan, nilai pengaturan lain yang dibutuhkan | `DueWorkDispatcher`, `Collection`, `Collection\Sources` | Collector tidak membaca `settings`/`reference_items`; payload wajib yang hilang → job ditolak sebelum jalan dan dibuat ulang dispatcher pada tick berikutnya (`FR-COLLECT-18`, `FR-SETTINGS-13`) |

---

## 6. Security design

### 6.1 Konteks dan model ancaman

Sistem dipakai satu orang, tetapi **terbuka ke internet** (HTTPS publik, `NFR-OPS-02`) dan **membaca konten dari pihak luar** (situs karier, teks lowongan). Itu menentukan ancaman utama.

| Aset | Mengapa penting |
|---|---|
| Data profil (pendidikan, pengalaman, preferensi, tahun lahir, domisili) | Data pribadi pemilik |
| Kunci API LLM, kredensial SMTP, kredensial S3, kunci backup, `APP_KEY` | Penyalahgunaan = biaya atau kebocoran; `APP_KEY` membuka semua rahasia di database |
| Pengaturan (tujuan koneksi, aturan penilaian) | Penyerang yang mengubahnya dapat mengalihkan data dan rahasia atau merusak kualitas penilaian |
| Akses ke akun web | Menampilkan profil dan mengubah konfigurasi |
| Server (VPS) dan jaringan internalnya | Titik masuk ke semua aset di atas |
| Integritas hasil penilaian | Pemilik bergantung padanya untuk memutuskan melamar |

| Ancaman | Contoh | Pengendali utama |
|---|---|---|
| Tebak password / pengambilalihan sesi | Brute force login; pencurian cookie | Rate limit, hash kuat, TOTP default aktif tetapi dapat dilewati, cookie aman, HTTPS (§6.2) |
| Akun tanpa TOTP | Password lemah atau dipakai ulang; penyerang menebak password tanpa faktor kedua | Hanya dilindungi password dan rate limit; sarankan password unik dari password manager dan Tailscale; TOTP dapat diaktifkan dari Pengaturan → Akun (§6.2, §6.9) |
| Tebak atau curi kode TOTP / kode pemulihan | Kode ditebak, kode TOTP diterima dipakai ulang, kode pemulihan dicuri | TOTP aktif secara default tetapi dapat dilewati; bila aktif, kode pemulihan hash sekali pakai, anti-replay, pembatas tahap TOTP per akun, rate limit yang sama dengan login; aktivasi dari Pengaturan memakai pembatas aktivasi 5/15 menit (§6.2) |
| Pemalsuan header IP klien | Klien luar mengirim `X-Forwarded-For` palsu untuk melewati rate limit | Hanya header IP dari Caddy sebagai trusted proxy di jaringan internal Docker; port web tidak dipublikasikan (§6.3, §7.4) |
| CSRF / open redirect | Form palsu; `next` ke situs lain | Token CSRF, cek Origin, `next` hanya path relatif (§6.3) |
| XSS lewat konten lowongan | Lowongan berisi skrip atau HTML | Render teks biasa, CSP, DTO (§6.3, §6.5) |
| SSRF | URL sumber atau redirect mengarah ke jaringan internal / metadata cloud | Pemeriksaan alamat per lompatan + resolusi DNS (§6.6) |
| Prompt injection | Teks lowongan memerintah model | Kontrol §6.7 |
| Kebocoran data ke penyedia LLM | Profil lengkap terkirim | Payload minim (§6.4) |
| Kebocoran rahasia | Kunci di repo, image, atau log; rahasia TOTP atau kode pemulihan bocor | §6.8, §6.2 |
| Akun web dibobol lalu tujuan koneksi diganti | Base URL LLM atau host SMTP diarahkan ke server penyerang atau alamat internal | TOTP default aktif (dapat dilewati), konfirmasi password, input ulang rahasia, aturan alamat + `ALLOW_LOCAL_ENDPOINTS` (§6.2, §6.8) |
| Pengambilalihan akun saat setup | Pihak lain membuat akun lebih dulu di server baru | Kode setup di log; `GET /setup` selalu form awal; TOTP aktif secara default, tetapi jalur lewati yang disengaja langsung mengaktifkan akun tanpa TOTP; pendaftaran TOTP dari Pengaturan butuh password + kode valid (§6.2) |
| Rahasia terbaca dari database | Dump atau akses ke tabel `secrets` atau `users.totp_secret` | Enkripsi `APP_KEY`, write-only, pengguna database collector terbatas (§6.8) |
| Eksploitasi browser headless | Halaman jahat menyerang Chrome di collector | Sandbox, tanpa unduhan, batas waktu (§6.6) |
| Akses langsung ke database | Port MySQL terbuka | Hanya jaringan internal Docker (§7.4) |
| Rantai pasok | Paket berbahaya, image diubah | §6.10 |
| Kehilangan data | Disk rusak, salah migrasi | Backup terenkripsi (§7.7) |

**Di luar cakupan MVP:** serangan fisik ke VPS, kompromi akun penyedia cloud/GitHub pemilik (hanya disarankan memakai 2FA), serangan DDoS volumetrik.

### 6.2 Autentikasi

| Aspek | Rancangan | Requirement |
|---|---|---|
| Akun | Satu akun di tabel `users`; tidak ada pendaftaran, reset lewat email, atau peran. Dibuat sekali lewat alur `/setup` dengan kode setup. `POST /setup` jalur default hanya menyimpan data tertunda di sesi server; `POST /setup` dengan `skip_totp=1` langsung menulis akun aktif tanpa TOTP; `POST /setup/totp` dengan kode TOTP valid menulis akun dalam satu transaksi dan mengaktifkannya. `GET /setup` selalu form awal. | FR-AUTH-01, 02, 10, 13 |
| Kode setup | Entrypoint container `web` menjalankan `php artisan setup-code:issue` sebelum PHP-FPM mulai, hanya bila perintah yang dijalankan adalah php-fpm dan belum ada baris `users` sama sekali. Perintah membuat kode acak 128 bit, mencetaknya sekali ke log container (`docker compose logs web`), dan hanya menyimpan hash SHA-256-nya di `setup_codes` (SHA-256 cukup karena kodenya acak 128 bit). Worker, collector, dan perintah CLI lain tidak pernah menerbitkan kode. Selama belum ada baris `users`, setiap start ulang container `web` menerbitkan kode baru dan membatalkan yang lama (`used_at`). Saat pemulihan (`user:reset`), baris `users` sudah ada dengan `login_enabled` salah sehingga start ulang `web` tidak mengganti kode; hanya `user:reset` yang mencetak kode baru. Perintah artisan yang sama dapat dijalankan manual sebagai jaring pengaman. `/setup` dan `/setup/totp` aktif hanya selama belum ada akun (atau selama pemulihan berlangsung), dibatasi lajunya 5 gagal per 15 menit per IP, dan membandingkan hash dengan waktu konstan. `GET /setup` selalu menampilkan form awal dan tidak pernah menampilkan rahasia TOTP atau kode pemulihan. `POST /setup` selalu memvalidasi kode setup aktif dan username/password, lalu menimpa atau membuang payload `/setup` tertunda yang lama. Bila kode setup sudah diganti atau dipakai, payload tertunda yang menunjuk kode lama dibatalkan dan permintaan ditolak. Kode hangus saat akun aktif, yaitu saat jalur lewati `POST /setup` berhasil atau saat kode TOTP pertama yang valid pada `POST /setup/totp` (`used_at` terisi). Tidak ada `/setup/cancel`. Ini satu-satunya rahasia yang boleh tercetak di log sampai akun aktif | FR-AUTH-10, 12, 13, NFR-SEC-10 |
| Password | Hash argon2id di `users.password_hash`; minimal 12 karakter; tidak pernah plaintext atau di log. Pada jalur TOTP `/setup`, hash password argon2id hanya disimpan di payload sesi server; jalur lewati menulis hash langsung ke `users` | FR-AUTH-08, NFR-SEC-01, NFR-SEC-08 |
| TOTP | RFC 6238, SHA-1, 6 digit, periode 30 detik, toleransi ±1 langkah (tingkat T). Tidak wajib, tetapi aktif secara default saat `/setup` dan dapat dilewati sebelum rahasia dibuat; akun yang dilewati tidak memiliki `totp_secret` atau kode pemulihan dan login hanya dengan password. Bila aktif, setelah password benar login meminta kode TOTP atau satu kode pemulihan. Jalur TOTP `/setup`: `POST /setup` menyimpan rahasia TOTP terenkripsi `APP_KEY` dan 10 hash kode pemulihan di sesi server lalu menampilkan rahasia TOTP (QR/teks), 10 kode pemulihan plain text sekali, dan form konfirmasi TOTP; `POST /setup/totp` dengan kode valid menulis akun, `totp_last_used_step` berisi langkah waktu kode yang diterima, 10 `recovery_codes`, dan `setup_codes.used_at` dalam satu transaksi, lalu menghapus payload tertunda. `GET /setup` tidak pernah menampilkan rahasia. Setelah aktif, rahasia TOTP disimpan terenkripsi `APP_KEY` di `users.totp_secret` (bukan di `secrets`), tidak pernah dikirim ke browser setelah tampilan QR atau masuk log. Anti-replay: `users.totp_last_used_step` menyimpan langkah waktu kode yang diterima; kode dengan langkah ≤ nilai itu ditolak. Kode pemulihan: 10 baris `recovery_codes` berisi hash argon2id (kode pendek yang dapat diketik, entropi rendah), sekali pakai (`used_at`), hangus setelah dipakai | FR-AUTH-01, 10, 13, NFR-SEC-08 |
| Aktivasi TOTP dari Pengaturan | Di **Pengaturan → Akun**, status TOTP ditampilkan. Bila TOTP belum aktif, tombol **Aktifkan TOTP** meminta password saat ini; kesalahan password dihitung pada pembatas konfirmasi password. Setelah password benar, `POST /settings/akun/totp` membuat rahasia TOTP baru, menyimpannya terenkripsi `APP_KEY` di payload sesi (`user_id`, rahasia; tanpa kolom state baru), dan menampilkan QR/teks. `POST /settings/akun/totp/confirm` menerima payload tertunda yang sah; kode valid menjalankan satu transaksi: menulis `users.totp_secret`, mengisi `totp_last_used_step` dengan langkah waktu kode yang diterima, membuat dan menulis 10 `recovery_codes`, membatalkan semua sesi lain (sesi saat ini tetap), menghapus payload tertunda, lalu menampilkan 10 kode pemulihan plain text sekali. Kode salah tidak menulis apa pun, tidak membatalkan sesi lain, dan dihitung pada pembatas aktivasi TOTP per akun (5 kegagalan/15 menit, jendela tetap; setelah ambang ditolak 429 sampai jendela berakhir, termasuk untuk kode benar). Bila TOTP sudah aktif, tidak ada tombol nonaktifkan atau ganti dan permintaan ditolak; pendaftaran ulang hanya lewat `user:reset` (`FR-AUTH-11`, `FR-AUTH-13`) |
| Sesi | Disimpan di database; berlaku 30 hari sliding (43.200 menit); logout menghapus sesi; sesi autentikasi baru dibuat setelah password dan, bila TOTP aktif, TOTP atau kode pemulihan lolos. Sebelum login, sesi yang sama dapat menyimpan payload `/setup` tertunda atau payload aktivasi TOTP di `sessions.payload` (tanpa plaintext password/TOTP/kode pemulihan); cookie hanya membawa ID sesi. Pada aktivasi TOTP dari Pengaturan, sesi saat ini dipertahankan dan semua sesi lain dihapus | FR-AUTH-05, NFR-SEC-02 |
| Perubahan kredensial | Mengubah username atau password di bagian Akun (butuh password saat ini) menghapus semua sesi; TOTP dan kode pemulihan tetap berlaku. | FR-AUTH-11, NFR-SEC-02 |
| Cookie | `HttpOnly`, `Secure`, `SameSite=Lax`; nama dan nilai tidak memuat data pengguna | FR-AUTH-05 |
| Rate limit login | **Per IP:** maksimal 5 percobaan gagal per 15 menit; setelah itu IP ditahan dan semua percobaan dari IP itu ditolak 429, termasuk percobaan dengan kredensial benar, sampai jendela tetap 15 menit sejak kegagalan pertama berakhir; percobaan selama ditahan tidak memperpanjang jendela. **Per akun:** semua kegagalan yang sampai ke `POST /login` (password, TOTP, kode pemulihan bila TOTP aktif, username salah) dihitung; username salah sengaja ikut dihitung karena hanya ada satu akun sehingga hitungannya praktis global. Jendela akun tetap 60 menit sejak kegagalan pertama, bukan bergulir. Setelah 20 kegagalan dalam jendela itu, verifikasi berikutnya diserialkan per akun lewat lock atomik (mis. `cache_locks`): satu request menunggu paling lama 5 detik, request lain yang datang saat lock sedang dipegang langsung dijawab 429; tidak ada sleep di dalam request. Login lengkap (password dan, bila TOTP aktif, TOTP/kode pemulihan lolos) mereset hitungan dan jendela ketiga pembatas. Kegagalan `/setup` (termasuk `/setup/totp`) dan konfirmasi password tidak dihitung. Jawaban sama untuk akun salah, password salah, TOTP salah, atau kode pemulihan salah. IP yang dipakai adalah IP klien nyata dari trusted proxy (§6.3) | FR-AUTH-09, 13, NFR-SEC-04 |
| Pembatas tahap TOTP | Hanya bila TOTP aktif. Pembatas per akun, lintas IP: maksimal 10 kode TOTP atau kode pemulihan salah dalam jendela tetap 60 menit sejak kegagalan pertama; setelah ambang, `POST /login/totp` ditolak 429 sampai jendela berakhir termasuk untuk kode yang benar, dan kegagalan selama ditahan tidak memperpanjang jendela. Login lengkap mereset hitungan dan jendela pembatas ini; `user:reset` mereset pembatas ini. Kegagalan `/setup` dan `/setup/totp` tidak dihitung. Pembatas ini melengkapi pembatas per IP dan per akun di atas, bukan menggantikannya. Tanpa TOTP, pembatas ini tidak dihitung | FR-AUTH-09, 13, NFR-SEC-04 |
| Pembatas aktivasi TOTP | Pembatas per akun untuk `POST /settings/akun/totp/confirm`: maksimal 5 kode TOTP salah dalam jendela tetap 15 menit sejak kegagalan pertama; setelah ambang, konfirmasi ditolak 429 sampai jendela berakhir termasuk untuk kode yang benar, dan kegagalan selama ditahan tidak memperpanjang jendela. Aktivasi yang berhasil dan `user:reset` mereset pembatas ini. Kesalahan password dihitung pada pembatas konfirmasi password, bukan di sini. Kegagalan `/setup` dan `/setup/totp` tidak dihitung | FR-AUTH-09, 13, NFR-SEC-04 |
| Konfirmasi password | Aksi sensitif (mengganti tujuan koneksi, penerima notifikasi, mengubah password, dan memulai aktivasi TOTP) meminta password saat ini; kesalahan dihitung pada pembatas terpisah (5 per 15 menit per IP). Kesalahan kode TOTP saat aktivasi tidak dihitung di sini | FR-SETTINGS-13 |
| Notifikasi dan link | Tautan ke aplikasi di digest dan pesan operasional tidak mengandung token; membuka link tetap butuh login. Email individual tidak menautkan ke aplikasi | FR-AUTH-04 |
| Opsi tambahan | Akses lewat Tailscale dapat menutup port publik (opsional); sarankan untuk akun tanpa TOTP | NFR-OPS-02 |

**Cara memulihkan akses.** Pemilik menjalankan `user:reset` di server: perintah menghapus semua sesi (termasuk payload `/setup` dan aktivasi TOTP tertunda), menonaktifkan login (`users.login_enabled` salah) agar password lama tidak berlaku, menghapus `users.totp_secret`, `users.totp_last_used_step`, dan semua `recovery_codes`, mereset pembatas tahap TOTP dan aktivasi TOTP, dan menerbitkan kode setup baru ke keluaran perintah (kode lama ditandai `used_at`). Pemilik membuka `/setup`, memasukkan kode, menetapkan username dan password baru, lalu memilih TOTP atau lewati. Jalur TOTP menyimpan data hanya di sesi server dan `POST /setup/totp` yang valid menulis akun dalam satu transaksi, menghanguskan kode setup, dan mengaktifkan login. Jalur lewati langsung menulis akun dalam satu transaksi tanpa TOTP dan tanpa kode pemulihan, menghanguskan kode setup, lalu mengarahkan ke `/login`. Tidak ada jalur pemulihan lewat web tanpa akses server (`FR-AUTH-12`, `13`).

### 6.3 Otorisasi dan perlindungan permintaan

- **Semua rute di belakang autentikasi** kecuali `/login`, `/health`, dan `/setup` (hanya selama belum ada akun atau saat pemulihan; `FR-AUTH-03`, `10`). Tidak ada peran; satu akun berarti satu tingkat akses. `/health` hanya mengembalikan status, tanpa data apa pun, dan berada di luar middleware sesi sehingga healthcheck tidak menulis ke tabel `sessions`.
- **Default tertutup.** Rute baru berada di grup middleware autentikasi; tes otomatis memeriksa bahwa semua rute terdaftar selain pengecualian di atas menolak permintaan tanpa sesi (§8.5).
- **IP klien dan trusted proxy.** Aplikasi berada di belakang Caddy di jaringan internal Docker. Hanya header IP klien dari proxy internal (Caddy) yang dipercaya; konfigurasi `TrustProxies` Laravel dibatasi ke alamat/jaringan internal Caddy, bukan `*`. Header `X-Forwarded-For`/`X-Real-IP` yang dikirim langsung oleh klien luar diabaikan, dan port web tidak dipublikasikan ke host (§7.4). IP klien nyata hasil trusted proxy dipakai untuk rate limit login dan `/setup`/`/setup/totp`; pembatas tahap TOTP per akun hanya berlaku bila TOTP aktif dan berlaku lintas IP, sedangkan pembatas aktivasi TOTP per akun tidak bergantung pada header IP (`FR-AUTH-09`, `NFR-SEC-04`).
- **Alur `/setup`.** `GET /setup` dan `POST /setup` serta `POST /setup/totp` berada di luar middleware autentikasi tetapi hanya mengizinkan akses selama belum ada akun aktif atau pemulihan `user:reset` berjalan. `GET /setup` selalu menampilkan form awal. `POST /setup` selalu memvalidasi kode setup aktif dan menimpa atau membuang payload `/setup` tertunda sebelumnya; jalur `skip_totp=1` langsung menulis akun dan tidak membuat payload tertunda, sedangkan jalur default hanya menyimpan payload tertunda. `POST /setup/totp` menolak permintaan tanpa payload tertunda yang sah atau bila kode setup sudah diganti/dipakai (payload dihapus). Tidak ada `/setup/cancel`. Payload tertunda tidak pernah membuka rute terautentikasi (`FR-AUTH-03`, `FR-AUTH-10`, `12`).
- **CSRF.** Semua permintaan yang mengubah state memakai token CSRF dan pemeriksaan Origin/Referer (`FR-AUTH-06`, `NFR-SEC-11`).
- **Redirect.** `next` hanya diterima bila berupa path relatif satu-origin; selain itu diabaikan (`FR-AUTH-07`, `NFR-SEC-12`).
- **Header keamanan** (diset oleh Caddy dan/atau Laravel):
  - `Strict-Transport-Security` (HSTS) setelah HTTPS stabil;
  - `Content-Security-Policy` ketat: skrip hanya dari origin sendiri dengan nonce, tanpa `unsafe-inline` untuk skrip, `frame-ancestors 'none'`;
  - `X-Content-Type-Options: nosniff`, `Referrer-Policy: no-referrer` atau `same-origin`, dan pembatasan fitur browser lewat `Permissions-Policy`.
- **Validasi input** di server untuk semua form (jenis, panjang, rentang); input tidak dipercaya meski datang dari pemilik.
- **Kebocoran data ke browser.** Controller memakai resource/DTO dengan field eksplisit; model Eloquent utuh tidak pernah dikirim ke halaman (`NFR-SEC-17`).

### 6.4 Perlindungan data

| Hal | Rancangan | Requirement |
|---|---|---|
| Data yang tidak dikumpulkan | Nama lengkap, alamat rumah, nomor telepon, dan sejenisnya tidak pernah diinput | NFR-SEC-05 |
| Data seperlunya | Tahun lahir dan wilayah domisili saja; dipakai backend, **tidak** dikirim ke LLM. Alamat penerima email adalah pengaturan bagian Email, bukan data profil, dan tidak dikirim ke LLM | NFR-SEC-05, NFR-SEC-06, NFR-SEC-07, BR-02 |
| Payload LLM | Ekstraksi tidak menerima profil. Analisis hanya menerima field minim (skill, ringkasan pengalaman/proyek berID buram, pendidikan, sertifikasi) | NFR-SEC-07, BR-25 |
| Di perjalanan | HTTPS di semua sambungan keluar dan masuk; Caddy mengatur sertifikat | NFR-SEC-03, FR-LLM-04 |
| Diam (at rest) | Backup dienkripsi age sebelum keluar dari VPS; database tidak berada di port publik. Rahasia aplikasi dienkripsi dengan `APP_KEY` di tabel `secrets` (§6.8). Enkripsi disk VPS bergantung pada penyedia (disarankan, bukan syarat) | NFR-OPS-08 |
| Log | JSON tanpa isi profil, deskripsi lowongan, permintaan/jawaban LLM; hanya token, biaya, dan metadata; tanpa rahasia, data tertunda `/setup`, dan data tertunda aktivasi TOTP (rahasia TOTP, kode pemulihan, password di-redact); satu-satunya pengecualian: kode setup boleh tercetak sampai dipakai mengaktifkan akun; retensi 30 hari | NFR-SEC-10, FR-LLM-15 |
| Retensi | Lowongan kedaluwarsa dipurge 6 bulan kemudian beserta ekstraksi, requirement, analisis, rincian, dan state notifikasinya; `ai_job_usage_days`, `llm_calls`, dan outbox non-pending dipertahankan lalu dipurge eksplisit setelah 6 bulan; outbox individual pending dihapus saat sumber dihapus; snapshot profil per versi tidak dipurge | NFR-SEC-14 |
| Penyedia LLM | Pemilik wajib memilih penyedia yang tidak memakai data untuk pelatihan; ini tanggung jawab pemilik dan dijelaskan di dokumentasi | NFR-SEC-13 |
| Penyedia email | Isi email (judul lowongan, perusahaan, skor) tersimpan di penyedia sesuai kebijakannya; isi dijaga minim (plain text, tanpa token, tanpa pelacakan yang diminta sistem; pengaturan pelacakan di sisi penyedia adalah prasyarat pemilik) | NFR-SEC-13, AS-09 |

### 6.5 Konten tidak tepercaya di antarmuka

Isi lowongan berasal dari internet dan **dianggap berbahaya** (`NFR-SEC-16`):

1. Disimpan sebagai teks bersih (bukan HTML mentah) pada tahap pengambilan.
2. Dikirim ke browser sebagai string dan dirender React sebagai teks biasa; `dangerouslySetInnerHTML` dilarang untuk konten lowongan dan dicek oleh aturan lint (§8.4).
3. Link di hasil LLM dibuang; satu-satunya link yang bisa diklik ke luar adalah URL lowongan asli yang tersimpan, dibuka dengan `rel="noopener noreferrer"`.
4. CSP membatasi dampak bila ada celah di poin 1–3.
5. Email berupa plain text tanpa bagian HTML dan subject dari template tetap (karakter kontrol dan baris baru dibuang), jadi tidak ada markup atau header yang bisa disuntikkan (`FR-NOTIF-05`, `FR-NOTIF-13`).

### 6.6 Keamanan collector

| Kontrol | Rancangan | Requirement |
|---|---|---|
| **Anti-SSRF** | Hanya `http/https`. Nama host di-resolve dan **setiap alamat IP hasilnya diperiksa**; loopback, privat, link-local, metadata cloud, dan alamat khusus lain ditolak. Pemeriksaan diulang **di setiap lompatan redirect** pada `PageFetcher`. Untuk browser, isolasi jaringan internal berasal dari aturan egress container collector (baris berikut), bukan pemeriksaan IP per sub-resource di aplikasi. Dipakai juga untuk Tes sumber | NFR-SEC-15 |
| Egress jaringan collector | Koneksi keluar dari container collector ke alamat privat, loopback, link-local, metadata cloud, atau jaringan internal lain ditolak di tingkat host/Docker (iptables/firewall atau forward proxy yang menegakkan alamat), kecuali `db:3306`; berlaku untuk proses PHP dan Chrome; diuji dari dalam container | NFR-SEC-15 |
| Pengikatan IP | Setelah resolusi, sambungan memakai IP yang sudah diperiksa (mencegah DNS rebinding) | NFR-SEC-15 |
| Tujuan koneksi dari pengaturan | Alamat LLM (https) dan host SMTP diperiksa pada setiap koneksi (resolusi DNS dan IP pinning); alamat privat, loopback, link-local, dan metadata cloud ditolak kecuali `ALLOW_LOCAL_ENDPOINTS`; port SMTP hanya 25, 465, 587, 2525 | NFR-SEC-15, 18 |
| Batas respons | Batas ukuran, jumlah redirect, dan waktu per permintaan | FR-COLLECT-05–07 |
| Robots dan kepatuhan | robots.txt dihormati, tanpa melewati autentikasi atau proteksi akses; cache di `robots_cache` (24 jam/1 jam untuk `fetch_error`) | NFR-COMP-01–03 |
| Browser headless | **Tanpa sandbox penuh, render tidak pernah dijalankan**; bila sandbox penuh tidak tersedia di produksi, jalur render dinonaktifkan seluruhnya dan hanya fetch statis yang dipakai. Saat render aktif: sandbox aktif; satu render global; browser di-restart per sumber; gambar/font/media diblokir; **unduhan dimatikan**; batas 180 detik; akses ke jaringan internal dicegah aturan egress container collector (baris Egress jaringan collector), bukan pemeriksaan IP per sub-resource di aplikasi | NFR-SEC-16, NFR-OPS-05 |
| Isolasi | Collector berjalan di container terpisah dengan batas memori; memakai pengguna database terpisah yang tidak dapat membaca tabel rahasia, pengaturan, daftar acuan (`reference_items`), profil, dan notifikasi, dan **tanpa** `APP_KEY`; ia punya akses SELECT/INSERT/UPDATE/DELETE hanya ke `robots_cache`, bukan tabel `cache` umum; nilai pengaturan dan daftar acuan yang dibutuhkan datang lewat payload job (`FR-COLLECT-18`). Kriteria memori M2 dan cadangannya di §3.9, §7.3, §7.9, §8.7 | §6.8, NFR-OPS-05 |
| Hasil | Hanya teks bersih dan hash yang disimpan; skrip dan HTML mentah dibuang | FR-COLLECT-05 |

**Catatan sandbox.** Menjalankan Chrome di dalam container sering membutuhkan pengaturan tambahan agar sandbox tetap aktif. Kemampuan ini diverifikasi di M2. Sistem **tidak pernah** merender halaman tanpa sandbox penuh: bila sandbox penuh tidak dapat diaktifkan di produksi, jalur render dinonaktifkan seluruhnya dan hanya fetch statis yang dipakai; risiko dicatat, sumber yang memerlukan render ditandai `butuh_render` dan gagal dengan alasan butuh render, dan teks statis <300 karakter dari sumber lain langsung `tidak_dapat_dinilai` dengan alasan `teks_pendek` tanpa panggilan LLM (`FR-COLLECT-05`, `FR-AI-06`). TBD-05 ditutup di SRS v1.3; layanan render terpisah tetap opsi pengganti bila pemilik mengaktifkan render lagi.

### 6.7 Keamanan LLM dan prompt injection

| Kontrol | Rancangan | Requirement |
|---|---|---|
| Teks lowongan = data | Dipisah dari instruksi dengan pembatas jelas; instruksi di dalam teks tidak boleh mengubah perilaku | NFR-SEC-09, FR-AI-22 |
| Tanpa kemampuan berbahaya | Model tidak diberi alat (tool) yang bisa bertindak, tidak bisa memicu pengiriman atau perubahan data; keluarannya hanya JSON yang divalidasi | FR-LLM-06 |
| Validasi keluaran | Skema ketat; kutipan gerbang divalidasi 100% terhadap teks sumber; nilai di luar rentang ditolak | NFR-AI-05 |
| Backend memutuskan | Skor akhir, gerbang, kategori, umur, dan eligibility dihitung backend; LLM hanya menilai per persyaratan | BR-02, BR-25 |
| URL dibuang | URL dari keluaran LLM tidak pernah ditampilkan atau dikirim | BR-18 |
| Canary | Token canary di prompt; kemunculannya di keluaran = indikasi injeksi, hasil ditolak dan dicatat | NFR-SEC-09 |
| Uji khusus | Set 20 kasus injeksi dijalankan 3× per versi prompt/model | §8.6 |
| Kunci | Kunci terenkripsi di database, hanya didekripsi di proses worker saat dipakai; tidak ditampilkan, tidak dicatat | FR-LLM-03, 15 |
| Penghentian cepat | 401/402/403 menghentikan semua panggilan LLM | FR-LLM-14 |

### 6.8 Rahasia dan pengaturan

- **Environment hanya untuk kredensial infrastruktur** (`FR-SETTINGS-06`, `NFR-SEC-08`): tiga kredensial database (aplikasi, collector, migrasi/backup), `APP_KEY`, domain dan `APP_URL`, kredensial S3, kunci publik age, dan `ALLOW_LOCAL_ENDPOINTS`. Berkas `.env` berada di luar repositori, izin `600`, **tidak di dalam image**.
- **Rahasia aplikasi di database** (kunci API LLM, kredensial SMTP): tabel `secrets`, dienkripsi dengan `APP_KEY` (enkripsi bawaan Laravel). Write-only: antarmuka `SecretWriter` (`put`, `forget`, `exists`) terdaftar di web dan worker, sedangkan `SecretReader` (`reveal`) hanya didaftarkan di proses `worker` dan perintah CLI (bukan web); DTO ke halaman hanya memuat `terisi`. Rahasia tidak masuk log, DTO, atau pesan error.
- **Fixtures evaluasi** (`/data/eval`): diisi dan diedit manual oleh pemilik; aplikasi (worker, web, CLI) memasang volume read-only dan tidak punya rute atau perintah tulis fixtures. Tidak ada rute unggah lewat web (`FR-AI-29`, `FR-LLM-18`).
- **Data tertunda TOTP**: pada jalur TOTP `/setup`, sebelum `POST /setup/totp` valid, username, hash password argon2id, rahasia TOTP terenkripsi `APP_KEY`, dan 10 hash kode pemulihan argon2id hanya berada di payload sesi server (`sessions.payload`), tanpa plaintext password/TOTP/kode pemulihan; rahasia TOTP plain text dan kode pemulihan plain text hanya muncul di respons `POST /setup` sekali dan tidak pernah ditampilkan ulang oleh `GET /setup` atau masuk log. Jalur lewati `/setup` tidak membuat data tertunda dan langsung menulis akun tanpa TOTP atau kode pemulihan. Pada aktivasi TOTP dari Pengaturan, `user_id` dan rahasia TOTP baru terenkripsi `APP_KEY` hanya berada di payload sesi sampai `POST /settings/akun/totp/confirm` valid; 10 kode pemulihan dibuat setelah kode valid. `POST /setup/totp` atau `POST /settings/akun/totp/confirm` yang valid menulis akun/TOTP, `recovery_codes` (hash argon2id), dan `setup_codes.used_at` (untuk `/setup`) dalam satu transaksi lalu menghapus payload tertunda (`FR-AUTH-10`, `11`, `13`, `NFR-SEC-08`).
- **Batas pemisahan itu**: web memegang `APP_KEY` untuk mengenkripsi, jadi pemisahan web-worker adalah disiplin kode (diuji, §8.5), bukan pemisahan kriptografis; web yang dikompromikan penuh dapat mendekripsi. Penguatan opsional pasca-MVP: enkripsi asimetris (web hanya memegang kunci publik, worker kunci privat). Desain target adalah collector tanpa `APP_KEY`; bila spike M2 menunjukkan Laravel mensyaratkannya saat boot, fallback-nya adalah `APP_KEY` berbeda yang tidak dapat mendekripsi rahasia (§9.3). Collector tidak memegang `APP_KEY` dan tidak punya hak baca ke `secrets`, sehingga komponen paling berisiko (Chrome, teks tidak tepercaya) tidak dapat mencapai rahasia.
- **Pengaman perubahan tujuan** (`FR-SETTINGS-13`): `SensitiveChangeGuard` mewajibkan password saat ini untuk mengubah base URL LLM, host/port SMTP, kunci atau kredensial, dan alamat penerima notifikasi; hanya mengganti base URL LLM atau host/port SMTP (bukan alamat penerima) yang menghapus rahasia lama sehingga harus diinput ulang (kunci lama tidak ikut ke tujuan baru). Validasi saat simpan email hanya memeriksa format dan aturan alamat, bukan kredensial SMTP; kelulusan email uji bersifat diagnostik dan bukan syarat kanal email terkonfigurasi/aktif (`FR-SETTINGS-06`, `FR-NOTIF-18`).
- **Aturan alamat** (`NFR-SEC-15`, `NFR-SEC-18`): base URL LLM wajib `https`; host LLM dan SMTP di-resolve dan setiap IP diperiksa (privat, loopback, link-local, metadata cloud ditolak) saat simpan dan pada setiap koneksi dengan IP pinning, kecuali `ALLOW_LOCAL_ENDPOINTS` aktif (default mati, hanya environment). Port SMTP dibatasi 25, 465, 587, 2525. Untuk collector, blokir egress jaringan container (§7.4) menjadi lapisan utama di samping pemeriksaan aplikasi `PageFetcher`.
- **Tiga pengguna database**: aplikasi (hak minimal untuk web dan worker); collector (hanya tabel yang dibutuhkan crawl: sumber, lowongan, `crawl_runs`, lock, `domain_throttle`, pengecualian URL, hasil tes, antrean `collector`, baca `system_flags`, dan SELECT/INSERT/UPDATE/DELETE **hanya** pada `robots_cache`; **tidak punya SELECT pada `settings` dan `reference_items`** dan tidak punya akses ke tabel `cache` umum; tanpa akses ke `secrets`, `llm_*`, `users`, `sessions`, `profile*`, `notification_*`, `reference_*`; nilai pengaturan dan daftar acuan yang dibutuhkan diterima lewat payload job, `FR-COLLECT-18`); dan migrasi/backup (hanya satu kali jalan).
- **Pengaturan non-rahasia** disimpan di `settings` dan divalidasi saat simpan (rentang, relasi antarnilai, aturan alamat). Tidak ada edit berkas. Status `job_notifications` dan `notifications.operational` diturunkan dari release gate, pause kualitas, kelengkapan profil, konfigurasi email, dan status jeda kanal; keduanya bukan toggle dan tidak disimpan di `settings`/`secrets` (`FR-SETTINGS-08`, `FR-SETTINGS-09`, `FR-NOTIF-10`).
- CI memakai rahasia GitHub Actions yang terpisah dari produksi; image yang di-push tidak berisi rahasia (diperiksa di CI, §8.4).
- **Rotasi dan pemulihan**: prosedur di §7.8. Kunci privat age dan `APP_KEY` disimpan di password manager, **tidak** di VPS bersama backup; bila `APP_KEY` hilang, rahasia di database harus diinput ulang (`AS-10`).

### 6.9 Kepatuhan dan privasi

| Topik | Sikap | Requirement |
|---|---|---|
| Pengumpulan data situs | Menghormati robots.txt dan ketentuan akses; tidak melewati login/proteksi; jeda dan batas kesopanan | NFR-COMP-01–03 |
| Data pribadi | Hanya data pemilik sendiri, diminimalkan; tidak ada data pihak ketiga kecuali teks lowongan publik | NFR-SEC-05, 06 |
| Perlindungan Data Pribadi (UU PDP) | Sistem dipakai pemilik atas datanya sendiri sehingga kewajiban pengendali data pihak ketiga tidak muncul; meski begitu desain mengikuti semangatnya: minimisasi, retensi terbatas, enkripsi backup, tidak ada penjualan atau pembagian data. Pengguna lain yang menjalankan salinan sendiri bertanggung jawab atas datanya sendiri. **Ini bukan nasihat hukum** | NFR-SEC-05–07, 13, 14 |
| Penyedia LLM | Kebijakan pelatihan dan retensi data adalah tanggung jawab pemilik; dokumentasi menjelaskan cara memeriksanya | NFR-SEC-13 |
| Penyedia email | Kebijakan penyimpanan isi pesan adalah tanggung jawab pemilik; isi email dijaga minim | NFR-SEC-13 |
| Lisensi | MIT; dependensi dibatasi lisensi yang kompatibel | NFR-OPS-04 |

### 6.10 Rantai pasok

- Dependensi dikunci (`composer.lock`, `pnpm-lock.yaml`); hanya paket berlisensi kompatibel MIT (tanpa MUI X Pro/Premium).
- CI menjalankan audit dependensi (Composer dan pnpm) dan gagal pada kerentanan tinggi yang punya perbaikan.
- Image dasar dipatok ke versi tertentu dan diperbarui berkala; image dibangun di CI dan didorong ke GHCR dengan tag versi, bukan hanya `latest`.
- VPS menarik image **secara manual** (tanpa deploy otomatis), sehingga pemilik mengendalikan kapan versi diganti.

### 6.11 Matriks kontrol

| Kontrol | Mencegah | Bagian | Requirement |
|---|---|---|---|
| Rate limit + hash + cookie aman | Brute force, pencurian sesi, pengambilalihan akun | §6.2 | FR-AUTH-05, 08, 09, NFR-SEC-01, 02, 04 |
| Pembatas tahap TOTP per akun lintas IP (10 kode salah/60 menit) | Brute force kode TOTP/kode pemulihan dengan mengganti IP, hanya bila TOTP aktif | §6.2 | FR-AUTH-09, 13, NFR-SEC-04 |
| Pembatas aktivasi TOTP per akun (5 kode salah/15 menit) | Brute force kode TOTP saat aktivasi dari Pengaturan | §6.2 | FR-AUTH-09, 13, NFR-SEC-04 |
| TOTP aktif default tetapi dapat dilewati; aktivasi dari Pengaturan butuh password + kode valid; anti-replay; kode pemulihan hash sekali pakai | Replay kode TOTP, pemakaian ulang kode pemulihan, pengambilalihan saat setup | §6.2, §4.3, §4.8 | FR-AUTH-10, 11, 13 |
| Trusted proxy (Caddy internal) untuk IP klien | Pemalsuan header IP untuk melewati rate limit | §6.3, §7.4 | FR-AUTH-09, NFR-SEC-04 |
| Semua rute di belakang auth | Akses tanpa login | §6.3 | FR-AUTH-03, NFR-COMP-01 |
| CSRF, Origin, redirect relatif | CSRF, open redirect | §6.3 | FR-AUTH-06, 07, NFR-SEC-11, 12 |
| CSP + render teks + DTO | XSS, kebocoran field | §6.3, 6.5 | NFR-SEC-16, 17 |
| Anti-SSRF per lompatan + IP pinning | SSRF, DNS rebinding | §6.6 | NFR-SEC-15 |
| Egress jaringan collector + payload job tanpa `settings`/`reference_items` | SSRF lewat Chrome, kebocoran rahasia/pengaturan ke collector | §6.6, §6.8, §7.4 | NFR-SEC-15, NFR-SEC-18, FR-COLLECT-18 |
| Sandbox browser, tanpa unduhan; tanpa sandbox penuh jalur render dinonaktifkan | Eksploitasi browser | §6.6 | NFR-SEC-16, NFR-OPS-05 |
| Kriteria memori M2 collector (≤1,0 GB saat satu render + satu crawl) | OOM collector saat render dan crawl bersamaan | §3.9, §7.3, §7.9, §8.7 | NFR-OPS-05 |
| Payload minim | Kebocoran data ke LLM | §6.4 | NFR-SEC-07, BR-25 |
| Validasi keluaran, canary, backend memutuskan | Prompt injection | §6.7 | NFR-SEC-09, FR-AI-22, NFR-AI-05 |
| Satu evaluasi pada satu waktu lewat status `evaluation_runs`; fixtures hanya dibaca aplikasi | Evaluasi ganda, manipulasi fixtures | §3.14, §4.7, §6.8 | FR-AI-29, FR-LLM-17, FR-LLM-18 |
| Rahasia terenkripsi dan write-only; kredensial infrastruktur di environment per container | Kebocoran kunci, termasuk rahasia TOTP | §6.8, §6.2 | NFR-SEC-08, FR-LLM-03, FR-AUTH-13, FR-SETTINGS-13 |
| Konfirmasi password, input ulang rahasia, aturan alamat, `ALLOW_LOCAL_ENDPOINTS` | Akun bobol mengalihkan koneksi | §6.8 | NFR-SEC-18, FR-SETTINGS-13 |
| Kode setup, `GET /setup` selalu form awal, jalur lewati langsung tanpa TOTP, jalur TOTP lewat sesi tertunda (tanpa tulis `users` sebelum TOTP valid, rahasia tidak ditampilkan ulang), transaksi aktivasi tunggal | Pengambilalihan saat setup, data akun setengah jadi | §6.2, §4.8, §5.2 | FR-AUTH-10, 12, 13 |
| Impor YAML daftar acuan: parser aman, batas 256 KB, skema ketat seluruh berkas, tulis draf saja | Kode berbahaya/objek YAML, data tidak valid masuk daftar aktif | §4.6, §5.2 | FR-SETTINGS-11 |
| Pengguna database collector terbatas, tanpa `APP_KEY` | Pencurian rahasia lewat collector | §6.6, §6.8 | NFR-SEC-18 |
| Log tanpa isi sensitif | Kebocoran lewat log | §6.4 | NFR-SEC-10, FR-LLM-15 |
| Retensi + purge | Data tersimpan terlalu lama | §6.4 | NFR-SEC-14 |
| Backup terenkripsi | Kehilangan/kebocoran backup | §7.7 | NFR-OPS-08 |
| Database hanya jaringan internal | Akses langsung ke DB | §7.4 | NFR-SEC-08 |
| Audit dependensi, kunci versi | Rantai pasok | §6.10 | NFR-OPS-04 |

---

## 7. Infrastructure design

### 7.1 Lingkungan

| Lingkungan | Tujuan | Cara | Catatan |
|---|---|---|---|
| **Lokal (dev)** | Pengembangan | Docker Compose yang sama dengan produksi (override untuk dev: sumber di-mount, Vite dev server) | `NFR-OPS-01`: Compose yang sama sejak M1 |
| **CI** | Tes dan build | GitHub Actions: MySQL 8.4 container, Pest, Larastan, Pint, tsc, ESLint, Vitest, build, cek anggaran bundle, audit dependensi | Tanpa rahasia produksi |
| **Produksi** | Pemakaian nyata | Satu VPS (2 core, 4 GB RAM, swap 1–2 GB), Docker Compose | `NFR-OPS-05`; ketersediaan usaha terbaik (`NFR-OPS-09`) |

Tidak ada lingkungan staging terpisah di MVP. Risiko perubahan ditekan oleh CI, migrasi kecil, dan backup sebelum migrasi.

### 7.2 Topologi

```mermaid
flowchart LR
  user([Pemilik: browser / HP]) -->|HTTPS 443| caddy
  mail([Penyedia email SMTP])
  llm([Penyedia LLM])
  career([Situs karier])
  s3([Penyimpanan S3])
  ghcr([GHCR])

  subgraph vps[VPS: jaringan internal Docker]
    caddy[caddy<br/>80/443] --> web[web<br/>PHP-FPM + Laravel]
    web --> db[(db<br/>MySQL 8.4)]
    worker[worker<br/>queue + scheduler] --> db
    collector[collector<br/>2x collector:work + Chrome] --> db
    cron[cron host] -. docker compose run .-> backup[backup one-off]
    backup --> db
  end

  worker -->|HTTPS| llm
  worker -->|SMTP| mail
  collector -->|HTTPS| career
  backup -->|HTTPS, terenkripsi| s3
  ghcr -. tarik manual .-> vps
```

Hanya `caddy` yang membuka port ke luar (80 dan 443). `db` tidak punya port yang dipublikasikan.

### 7.3 Spesifikasi container

| Container | Image | Port | Volume | Variabel penting | Memori awal | Healthcheck |
|---|---|---|---|---|---|---|
| `caddy` | Image Caddy + aset hasil build (JS/CSS disalin ke dalam image) | 80, 443 (host) | Data/sertifikat Caddy | Domain, alamat web | ±64 MB | Respons HTTP |
| `web` | Image app (dengan `libfcgi-bin`/`cgi-fcgi`) | 9000 (internal, FastCGI) | — | `APP_*`, `APP_KEY`, DB app | ±384 MB | FastCGI `GET /health` ke `127.0.0.1:9000` lewat skrip `cgi-fcgi`; lulus hanya bila `Status: 200` dan body sehat |
| `worker` | Image app | — | Fixtures evaluasi (`/data/eval`, **baca-saja**) | DB app, `APP_KEY`, `ALLOW_LOCAL_ENDPOINTS` (rahasia didekripsi dari database) | ±512 MB | Pemeriksaan proses + antrean |
| `collector` | Image app + Chrome | — | — | DB collector (pengguna terbatas), tanpa `APP_KEY` | ±1,2 GB | Pemeriksaan proses |
| `db` | `mysql:8.4` | 3306 (internal) | Data MySQL | Kata sandi root/pengguna | ±768 MB | `mysqladmin ping` |
| `backup` (sekali jalan) | Image app | — | Fixtures evaluasi (baca) | DB migrasi/backup, S3, kunci publik age | — | — |

Batas `mem_limit` pada contoh Compose sama dengan kolom memori awal dan berjumlah ±2,9 GB dari 4 GB, sisanya untuk sistem operasi dan swap. Semua container memakai `restart: unless-stopped` (kecuali one-off). Urutan `depends_on`: `web` menunggu `db` sehat; `caddy` menunggu `web` sehat; `worker` dan `collector` menunggu `db` sehat. Container `web` tidak memasang volume fixtures dan tidak punya rute tulis fixtures.

**Healthcheck `web`.** Image app memasang `libfcgi-bin` dan skrip kecil yang memanggil `cgi-fcgi` ke `127.0.0.1:9000` dengan `SCRIPT_FILENAME` menunjuk `public/index.php` aplikasi, `SCRIPT_NAME=/index.php`, `REQUEST_METHOD=GET`, dan `REQUEST_URI=/health`. Karena `cgi-fcgi` tetap keluar dengan kode 0 walaupun respons HTTP 500, skrip memeriksa keluaran secara eksplisit: lulus hanya bila memuat `Status: 200` dan body sehat (`ok`); selain itu keluar bukan 0. `/health` berada di luar middleware sesi sehingga healthcheck tidak menulis ke tabel `sessions` (§5.2, §6.3). Healthcheck `db` memakai `mysqladmin ping`.

**Kriteria memori collector (M2).** Puncak memori collector harus ≤1,0 GB saat satu render dan satu crawl berjalan bersamaan (`NFR-OPS-05`). `mem_limit: 1200m` tetap menjadi ruang kepala container (termasuk Chrome); bila pengukuran melewati 1,0 GB, cadangan pertama adalah menjalankan **satu proses collector** selama render (proses kedua tidak aktif), lalu opsi berikutnya layanan render terpisah atau render dinonaktifkan. Contoh Compose tetap menjalankan collector dengan dua proses; pengurangan ke satu proses saat render diatur di `collector.conf` tanpa mengubah `mem_limit`.

**Contoh Compose (ilustrasi; versi sebenarnya ada di repositori):**

```yaml
services:
  caddy:
    image: ghcr.io/<owner>/loker-hunter-caddy:${TAG}
    ports: ["80:80", "443:443"]
    volumes: [caddy_data:/data]
    depends_on: { web: { condition: service_healthy } }
    mem_limit: 64m
    restart: unless-stopped
  web:
    image: ghcr.io/<owner>/loker-hunter-app:${TAG}
    env_file: .env          # .env di luar repo, izin 600
    depends_on: { db: { condition: service_healthy } }
    healthcheck:
      test: ["CMD", "/usr/local/bin/healthcheck-web.sh"]
      interval: 30s
      timeout: 10s
      retries: 3
      start_period: 20s
    mem_limit: 384m
    restart: unless-stopped
  worker:
    image: ghcr.io/<owner>/loker-hunter-app:${TAG}
    command: ["supervisord", "-c", "/etc/supervisor/worker.conf"]   # default + evaluation + schedule
    env_file: .env
    volumes: ["/srv/loker-hunter/eval:/data/eval:ro"]              # fixtures read-only; diisi manual pemilik
    depends_on: { db: { condition: service_healthy } }
    mem_limit: 512m
    restart: unless-stopped
  collector:
    image: ghcr.io/<owner>/loker-hunter-app:${TAG}
    command: ["supervisord", "-c", "/etc/supervisor/collector.conf"]
    env_file: .env.collector   # pengguna DB collector, tanpa APP_KEY
    depends_on: { db: { condition: service_healthy } }
    mem_limit: 1200m
    restart: unless-stopped
  db:
    image: mysql:8.4
    volumes: [db_data:/var/lib/mysql]
    healthcheck:
      test: ["CMD", "mysqladmin", "ping", "-h", "127.0.0.1"]
      interval: 10s
      timeout: 5s
      retries: 5
    mem_limit: 768m
    restart: unless-stopped
```

### 7.4 Jaringan

- Satu jaringan internal Docker; hanya `caddy` yang memetakan port ke host.
- Caddy adalah satu-satunya pintu masuk dan meneruskan header IP klien ke web; aplikasi hanya mempercayai header IP dari Caddy di jaringan internal Docker (trusted proxy) dan mengabaikan header IP yang dikirim langsung oleh klien luar. Port web tidak dipublikasikan.
- Egress dari `worker`: SMTP pada port 25/465/587/2525 ke host yang diisi pemilik; tidak ada ingress tambahan.
- Egress `collector`: koneksi keluar dari container collector ke alamat privat, loopback, link-local, metadata cloud, atau jaringan internal lain ditolak di tingkat host/Docker (iptables/firewall atau forward proxy yang menegakkan alamat), kecuali `db:3306`; aturan ini berlaku untuk proses PHP dan Chrome. Pemeriksaan anti-SSRF `PageFetcher` tetap menjadi lapisan aplikasi (`NFR-SEC-15`).
- MySQL hanya bisa dijangkau container lain di jaringan itu (keputusan arsitektur E1).
- Firewall host: hanya 80, 443, dan SSH; SSH memakai kunci, tanpa login password. Opsi **Tailscale**: port publik bisa ditutup dan akses lewat jaringan pribadi (`NFR-OPS-02`).
- Domain dan DNS **diurus pemilik** (A/AAAA ke IP VPS); Caddy menerbitkan sertifikat otomatis setelah domain mengarah ke VPS. Sampai domain siap, aplikasi bisa dicoba lewat Tailscale atau tunnel lokal.

### 7.5 CI/CD

```mermaid
flowchart LR
  push[Push / PR] --> ci[GitHub Actions: tes + lint + audit + cek bundle]
  ci -->|lulus, branch utama / tag| build[Build image app + Caddy]
  build --> ghcr[(GHCR)]
  ghcr -. manual .-> vps[VPS: docker compose pull + up]
```

1. Setiap push/PR menjalankan Pest (dengan MySQL asli), Larastan, Pint, `tsc`, ESLint, Vitest, audit dependensi, dan cek anggaran bundle ±300 KB gz untuk halaman daftar (`NFR-UX-09`).
2. Pada branch utama atau tag, CI membangun dua image (app, Caddy dengan aset) dan mendorongnya ke GHCR dengan tag versi.
3. **Deploy manual:** pemilik menjalankan `docker compose pull` dan `up -d` di VPS. Tidak ada deploy otomatis di MVP.

### 7.6 Environment dan pengaturan di VPS

- `.env` (dan `.env.collector`) di luar repositori, izin `600`; contoh tanpa nilai ada di `.env.example`. Isinya hanya kredensial infrastruktur (§6.8): `.env` untuk web dan worker (database aplikasi, `APP_KEY`, `APP_URL`, `ALLOW_LOCAL_ENDPOINTS`) dan `.env.collector` hanya untuk pengguna database collector.
- **Tidak ada berkas config yang diedit di VPS dan tidak ada volume config.** Kunci LLM, kredensial email, daftar acuan, aturan penilaian, dan setelan operasional diatur di halaman Pengaturan; perubahannya berlaku dalam hitungan menit tanpa restart (`FR-SETTINGS-15`). Default berada di image; mengubah default berarti membangun versi baru.
- Setelah mengubah environment (jarang: mengganti `APP_URL` atau kredensial database), container terkait di-restart.
- Folder fixtures evaluasi (`/data/eval`) diisi dan diedit manual oleh pemilik; aplikasi (worker, web, CLI) dan backup membacanya read-only (§4.7, §6.8).
- Pengaturan ikut backup lewat dump database; `.env` dan `APP_KEY` tidak ikut backup (disimpan di password manager).

### 7.7 Backup dan pemulihan

| Aspek | Rancangan | Requirement |
|---|---|---|
| Frekuensi | Harian oleh cron host yang menjalankan container one-off `backup:run` | NFR-OPS-08 |
| Isi | Dump database (rahasia dalam bentuk terenkripsi `APP_KEY`), volume fixtures evaluasi | NFR-OPS-08 |
| Proses | Dump → kompres → enkripsi age (kunci publik) → unggah S3-compatible | NFR-OPS-08 |
| Retensi | 7 harian + 4 mingguan | NFR-OPS-08 |
| Kunci | Kunci privat age dan `APP_KEY` di password manager, bukan di VPS atau bersama backup; kehilangan `APP_KEY` berarti rahasia di database tidak terbaca dan harus diinput ulang (`AS-10`) | NFR-OPS-08 |
| Sasaran | RPO ±24 jam; RTO beberapa jam (usaha terbaik) | NFR-OPS-09 |
| Uji restore | Di akhir M1, lalu bulanan; hasilnya dicatat | NFR-OPS-08 |
| Sebelum migrasi | Backup manual karena DDL MySQL tidak transaksional | §4.8 |

**Prosedur pulih:** siapkan VPS dan Docker → tarik image → ambil backup terbaru → dekripsi dengan kunci privat → muat dump ke MySQL baru → pulihkan `.env` (termasuk `APP_KEY` yang sama) dari password manager → `up -d` → periksa `/health` dan login.

### 7.8 Observabilitas dan operasi

- **Log**: JSON ke stdout dengan ID request/job; rotasi oleh Docker; retensi 30 hari; tanpa isi sensitif, data tertunda `/setup`, dan data tertunda aktivasi TOTP (rahasia TOTP, kode pemulihan, password di-redact; `NFR-SEC-10`).
- **Kesehatan**: healthcheck container, `/health` (di luar middleware sesi; healthcheck `web` lewat FastCGI `cgi-fcgi` yang memeriksa `Status: 200` dan body sehat), dan `restart: unless-stopped`. Tidak ada layanan pemantau eksternal di MVP; pesan operasional email dan banner web menjadi sinyal utama (`FR-NOTIF-15`, `NFR-OPS-06`).
- **Metrik kualitas dan biaya**: tabel `llm_calls`, `ai_job_usage_days`, `evaluation_runs`, dan runtime monitor (§3.5).

| Prosedur | Langkah ringkas |
|---|---|
| **Instalasi pertama** | Siapkan `.env` → `docker compose up -d db` → `docker compose run --rm web php artisan migrate --force` (perintah migrate bukan php-fpm, jadi entrypoint tidak menerbitkan kode) → `docker compose up -d` → baca kode setup dari `docker compose logs web`. Entrypoint `web` menjalankan `setup-code:issue` hanya saat perintahnya php-fpm dan belum ada baris `users`; bila perlu, jalankan manual sebagai jaring pengaman: `docker compose exec web php artisan setup-code:issue` |
| **Deploy versi baru** | Backup (bila ada migrasi) → `docker compose pull` → `docker compose run --rm web php artisan migrate --force` → `docker compose up -d` → cek `/health` |
| **Rollback** | `docker compose up -d` dengan tag sebelumnya; bila ada migrasi destruktif, pulihkan backup (karena itu migrasi dibuat kecil dan kompatibel mundur bila bisa) |
| **Rotasi kunci LLM / kredensial email** | Isi ulang kunci di bagian LLM atau Email (tanpa restart; password diminta bila tujuan berubah) → Tes koneksi atau Kirim email uji; cabut kunci lama di penyedia |
| **Ganti model/penyedia** | Tambah profil kandidat di bagian LLM → Tes koneksi (per profil) → Jalankan evaluasi gate dari web atau CLI (dua run otomatis dalam satu grup, satu evaluasi pada satu waktu) → Aktifkan; mengubah atribut versi, `structured_mode`, prompt, `rules_hash`, atau set uji membuat evaluasi usang, notifikasi lowongan mati sampai evaluasi ulang lulus; mengedit profil produksi tidak membuat evaluasi usang (`FR-LLM-10`, `FR-LLM-11`, `FR-LLM-17`, `FR-LLM-18`) |
| **Ganti password** | Bagian Akun (butuh password saat ini; semua sesi terhapus); bila lupa: `user:reset` lalu kode setup di `/setup` (data tertunda hanya di sesi server sampai konfirmasi TOTP valid) |
| **Ubah pengaturan atau daftar acuan** | Edit di bagian yang sesuai di halaman Pengaturan; daftar acuan lewat Terapkan (impor YAML yang gagal menolak seluruh berkas tanpa mengubah draf); tanpa restart |
| **Restore** | Lihat §7.7 |

### 7.9 Kapasitas dan batas

| Sumber daya | Anggaran | Pengaman |
|---|---|---|
| RAM | MySQL ±768 MB, collector ±1,2 GB, web ±384 MB, worker ±512 MB, Caddy ±64 MB, swap 1–2 GB | `mem_limit` per container, restart proses berkala, satu render global. **Kriteria M2:** puncak memori collector ≤1,0 GB saat satu render dan satu crawl berjalan bersamaan (diukur dengan render + crawl nyata); bila gagal, cadangan pertama satu proses collector aktif selama render, opsi berikutnya layanan render terpisah atau render dinonaktifkan (`NFR-OPS-05`, §7.3, §8.7) |
| CPU | 2 core | Maks 2 sumber paralel; render satu per waktu |
| Disk | Database + volume + log + image | Rotasi log, purge retensi, pembersihan image lama; peringatan bila disk hampir penuh dicatat sebagai pekerjaan M8 |
| Jaringan keluar | Beberapa ratus halaman per siklus 6 jam | Jeda per domain, batas per run (`FR-COLLECT-07`) |
| Biaya LLM | Target ≤US$10/bulan, plafon US$15 | `NFR-COST-06`, `FR-LLM-09` |

### 7.10 Penguatan bertahap

Beberapa pengerasan dikerjakan bertahap agar M1–M7 tidak melebar; semuanya terjadwal di M8 (hardening) atau sebelumnya bila risikonya mendesak:

- Pemantauan disk/uptime dan peringatan dini.
- Pemeriksaan ulang header keamanan dan CSP di lingkungan produksi.
- Tinjauan hak tiga pengguna database (aplikasi, collector, migrasi/backup) dan pembatasan SSH.
- Latihan pemulihan menyeluruh (bukan hanya uji restore).
- Pertimbangan layanan render terpisah bila sandbox Chrome tidak memuaskan.

---

## 8. Testing strategy

### 8.1 Tujuan dan prinsip

1. **Aturan penilaian diuji paling teliti**, karena di situlah kesalahan paling mahal (lowongan salah dinotifikasi, atau lowongan bagus terlewat). Aturan itu ada di `App\Core` yang murni, sehingga mudah diuji cepat tanpa database, jaringan, atau LLM.
2. **Tes yang menyentuh database memakai MySQL asli** (container), bukan SQLite atau tiruan, karena penguncian baris, `SKIP LOCKED`, dan kolom hash MySQL memengaruhi perilaku.
3. **LLM tidak dipanggil di tes otomatis biasa.** Tes memakai adapter palsu (fake) dengan jawaban tetap. Kualitas LLM yang sebenarnya diukur terpisah lewat evaluasi (§8.6).
4. **Tes keamanan adalah bagian dari tes biasa**, bukan tahap terpisah di akhir.
5. Setiap requirement punya cara verifikasi yang tercatat di matriks §10.

### 8.2 Piramida tes dan alat

| Lapisan | Cakupan | Alat | Dijalankan |
|---|---|---|---|
| Analisis statis | Tipe dan gaya | Larastan (ketat), Pint, `tsc`, ESLint | Setiap push |
| Unit | `App\Core`: skor, gerbang, prefilter, confidence, waktu efektif, validasi kutipan, aturan notifikasi; kanonikalisasi URL; pembersih teks | Pest | Setiap push |
| Integrasi (DB) | Migrasi, antrean, `SKIP LOCKED`, lock + heartbeat, outbox, kunci unik, retensi/purge, snapshot profil | Pest + MySQL 8.4 container | Setiap push |
| Fitur (HTTP) | Rute Inertia, validasi, auth, CSRF, rate limit, DTO | Pest (feature test) | Setiap push |
| Adapter | `OpenAiCompatibleAdapter`, `AnthropicAdapter`, email (server SMTP tiruan), S3 terhadap server tiruan | Pest + HTTP fake | Setiap push |
| Pengaturan | Default, override, versi append-only, enkripsi dan write-only, validasi per bagian, efek tingkat M/S/D/T | Pest | Setiap push |
| Front-end | Logika kunci (filter, badge, form profil, status polling) | Vitest + Testing Library | Setiap push |
| Keamanan | SSRF, rate limit, CSRF, redirect, akses tanpa login, injeksi | Pest (lihat §8.5) | Setiap push |
| Evaluasi AI | Recall/precision, false exclusion, kutipan, injeksi, stabilitas | Evaluasi dari web atau `eval:run` di VPS | Sebelum rilis versi prompt/model (§8.6) |
| Bundel | Ukuran JS awal halaman daftar | Skrip di CI | Setiap push ke branch utama |
| Pemulihan | Restore backup | Prosedur manual | Akhir M1, lalu bulanan |
| Manual / eksplorasi | Tampilan di HP, alur login dan notifikasi nyata | Pemilik | Tiap akhir milestone |

### 8.3 Tes unit dan integrasi: fokus

| Area | Contoh kasus wajib |
|---|---|
| Rumus skor | `25×peran + 75×Σwᵢsᵢ/Σwᵢ`; cap peran 49/79; batas kategori 80/65/50; requirement ambigu keluar dari penyebut (`BR-12`); field unknown menurunkan confidence, bukan skor (`BR-01`). Requirement gerbang dievaluasi untuk eligibility tetapi dikeluarkan dari skor, coverage, dan syarat minimal 2 requirement; `nilai_peran` bukan requirement; soft skill digabung sebagai kategori `lainnya` berbobot 1 (3 bila wajib); `is_ambiguous`/`scope`/`gate_strictness` berasal dari ekstraksi dan tidak diminta ulang dari analisis (`FR-AI-03`, `FR-AI-05`, `FR-AI-06`) |
| Gerbang keras | Umur, jenjang, jurusan (daftar tertutup), IPK, tahun lulus, status studi, sertifikasi spesifik; "Lainnya" tidak memenuhi gerbang jurusan (`FR-PROFILE-13`); `gate_strictness=tegas` → exclude, `lunak` → requirement nilai tambah; umur dihitung terhadap `age_reference_date`; tahun lahir kosong → "tidak dapat dicek" (bukan exclude) dan menurunkan confidence sekali |
| Tidak dapat dinilai | Satu alasan tersimpan dengan prioritas `teks_pendek` → `tanpa_requirement` → `requirement_kurang` → `coverage_rendah`; teks bersih <300 karakter diperiksa sebelum ekstraksi tanpa panggilan LLM dan pipeline berhenti; coverage hanya menghitung requirement non-gerbang; alasan tampil di detail dan tidak mengubah keanggotaan daftar (`FR-AI-02`, `FR-AI-06`) |
| Waktu efektif & tanggal acuan | Jeda global (profil tidak lengkap) memotong jendela kandidat 3×24 jam per lowongan; lowongan yang pertama terlihat saat jeda tidak dinotifikasi; `window_closed_at`; definisi tunggal "Dianalisis terlambat" (>3×24 jam waktu efektif sejak `first_seen`), gangguan LLM tidak memberinya badge; `duration_reference_date` = tanggal analisis, `age_reference_date` = `published_at` bila ada selain itu tanggal analisis; kandidat tanpa terkirim sampai jendela kandidat berakhir dicatat di log "kandidat kedaluwarsa tanpa terkirim" (`FR-AI-28`, `FR-COLLECT-18`, `FR-NOTIF-08/11`) |
| Notifikasi | Eligibility; threshold dicek saat kirim; `first_seen ≥ ever_complete_at` dan `first_seen` sebelum/saat interval jeda bukan kandidat; ambang `max(threshold, 80)` bila `job_type` atau `level` `tidak_diketahui`, diterapkan sekali meski keduanya tidak diketahui; naik-turun threshold tidak mengirim ulang; transaksi analisis tidak menulis outbox (outbox berbasis tarik); `SendOutboxJob` memakai batas email individual per run 1–10 (default 10, hanya dapat diturunkan), skor tertinggi dulu, kelebihan ke digest; `dedupe_key` unik non-null untuk individual first/upgrade, digest, operasional (satu kali per jenis per hari WIB; kunci `budget:{tanggal}:{warning\|100}`); `window_id` informasional; baris `sending` >5 menit → `unknown`; jeda biaya tidak menghentikan notifikasi (`BR-26`); kandidat lewat jendela kandidat → log "kandidat kedaluwarsa tanpa terkirim" tanpa badge di web; banner kanal dijeda menyebut kandidat dapat kedaluwarsa; status operasional turunan |
| Email | Email individual hanya memuat URL lowongan asli (tanpa tautan ke aplikasi); digest dan operasional memuat `APP_URL`; plafon harian wajib default 100 (rentang 1–1000, tidak dapat dikosongkan) + cadangan operasional default 10 (rentang 1 sampai plafon−1, harus < plafon; simpan ditolak bila cadangan ≥ plafon): kelebihan masuk digest dan cadangan tersedia untuk pesan operasional; N digest default 10 rentang 1–50; subject bersih dari baris baru; pemetaan error SMTP: 421/450/451/452 + timeout/koneksi sementara → retry 5× lalu tunda, 530/534/535/538 → jeda kanal + alert banner/log tanpa retry, 550–554 dan 5xx lain → gagal + alert tanpa jeda kanal; alasan email dari kalimat pertama `reasoning` maks 200 karakter; label "Level tidak diketahui"/"Jenis tidak diketahui"; validasi email saat simpan hanya format/aturan alamat, bukan kredensial SMTP; langkah email di kartu Setup maksimal "terisi" dengan petunjuk "disarankan kirim email uji" |
| Jenis & level lowongan | Kata kunci Program Pelatihan dengan `match_mode`: `phrase_ci` frasa panjang tanpa membedakan huruf besar-kecil, `abbrev_upper` hanya kata utuh kapital; inferensi awal UI (token tunggal pendek kapital → `abbrev_upper`, selain itu `phrase_ci`); backend memakai mode tersimpan; "Sales Trainee" hard negative; Program Pelatihan menang atas Fresh Graduate; enum level resmi + label "Tidak diketahui" seragam (`FR-JOB-02`, `FR-JOB-05`, `FR-JOB-06`) |
| Daftar acuan | Arsip (tidak hapus), Terapkan transaksional menulis baris append-only `reference_list_versions` (snapshot + hash) dan memindahkan `applied_version`/`applied_hash`; pratinjau jumlah ekstraksi ulang; Terapkan tidak mematikan notifikasi lowongan; perubahan daftar ekstraksi (bidang, wilayah, jurusan, sertifikasi) memicu ekstraksi ulang + auto-retry tahap `ekstraksi`; perubahan kata kunci hanya penentuan ulang jenis + prefilter; `ReferenceConfig` diberikan ke prefilter; impor/ekspor/preset YAML memakai skema versi 1 satu `list_kind` per berkas (kunci atas `version`/`list_kind`/`items`; `code` tidak kosong dan unik, `label` tidak kosong; `match_mode` wajib untuk `kata_kunci_program_pelatihan`; `related_codes` hanya untuk `bidang` dan harus menunjuk kode di berkas yang sama; kunci asing ditolak; default `aliases []`, `is_archived false`, `is_example false`, `sort_order 0`); batas 256 KB diperiksa sebelum parsing; parser YAML aman menolak tag objek/kustom, dokumen ganda, dan anchor/alias ekspansif; satu item tidak valid menolak seluruh berkas dengan pesan baris/item dan nama field tanpa mengubah draf; impor yang lolos hanya menulis draf (belum berlaku sebelum Terapkan); ekspor memakai skema yang sama (`FR-SETTINGS-10`, `FR-SETTINGS-11`, `FR-AI-15`) |
| Pipeline | Urutan prioritas `PipelineTick`; kuota harian per lowongan unik; kuota efektif = `max(1, min(operational.ai_daily_cap, floor(target ÷ biaya rata-rata ÷ 30)))`, peringatan UI bila hasil hitung 0 dan kuota efektif minimal 1; reservasi 20% (min 1) untuk lowongan baru: `new` boleh selama total + 1 ≤ kuota, non-`new` hanya bila total + 1 + reserve ≤ kuota; `usage_kind` (`new`/`backfill`/`reanalysis`/`backlog`) disimpan saat baris pertama dibuat; backlog guard 2×/4×; retry manual 3/hari bersama, satu percobaan tambahan tanpa reset `validation_failure_count`; prefilter/gerbang dicek sebelum setiap analisis termasuk retry `analisis_gagal` dan menjadi `dikecualikan` bila gagal; auto-retry `analisis_gagal` menurut `tahap_gagal` (perubahan versi yang relevan), reset `validation_failure_count` hanya pada auto-retry karena perubahan versi, perubahan kedua tahap → ekstraksi menang; kegagalan ekstraksi 3× → `analisis_gagal` dengan `tahap_gagal=ekstraksi`; recompute luar hash dua arah `dianalisis`/`menunggu_analisis`/`perlu_analisis_ulang` ↔ `dikecualikan` dengan prioritas `not_assessable_reason` dan `perlu_analisis_ulang`; `bukan_lowongan` tidak ikut; gelombang re-analysis idempoten satu kunci debounce tetap; baris `ai_job_usage_days` yang sudah ada tidak dicek ulang; kuota efektif 1 → hanya `new` (`FR-COLLECT-15`, `FR-COLLECT-16`, `FR-COLLECT-19`, `FR-COLLECT-20`) |
| Tes & sumber | Kriteria tes: 0 kandidat → gagal "tidak ada lowongan terbaca", 1–2 kandidat semua sampel lulus, ≥3 kandidat minimal 2 dari 3 lulus; `TestSourceJob` memakai slot paralel, `render_lock`, jeda per-domain, `source_locks` yang sama; ditolak tanpa menunggu bila sumber sedang di-crawl; crawl terjadwal saat tes sumber sama berjalan ditunda ke siklus berikutnya (bukan kegagalan); tes ulang gagal sumber Aktif → tetap Aktif, hasil jadi peringatan, baseline/hitungan tidak direset; sumber baru gagal → Bermasalah; `source_test_results.status` `queued`/`running`/`done`/`failed` dengan `passed`/`ran_at` terakhir tidak ditimpa; 180 detik dari `started_at`; `LockSweeperJob` timeout 180+30 detik; tes lulus mereset streak, baseline pending, `detail_attempts`, dan pindah `detail_gagal` ke `menunggu_detail`; baseline: crawl lengkap tanpa drop memperbarui `baseline_link_count`, drop ≥50% + minimal 3 link hilang menahan update/expiry, crawl terpotong/error tidak mengubah; aktivasi pertama `ever_activated_at` NULL → backfill sampai listing pertama sukses (`FR-COLLECT-14`, `FR-SOURCE-05`, `FR-COLLECT-12`, `FR-COLLECT-13`) |
| Kedaluwarsa & status detail | Urutan status saat detail baru berhasil di-fetch: deadline diketahui dan < hari ini WIB → `kedaluwarsa`; selain itu soft-404 pertama → `tidak diketahui`; selain itu `aktif`; deadline hari ini tetap `aktif` sampai 23:59 WIB; deadline akhir hari WIB; soft-404 kedua → kedaluwarsa, normal → aktif; 404/410 langsung → `kedaluwarsa` dan bukan `detail_gagal`; semua pemilih melewati `status = kedaluwarsa`; `SoftNotFoundRecheckJob` fetch langsung URL lowongan untuk semua jenis sumber termasuk sitemap/RSS, jadwal `soft_not_found_recheck_at` `now + 6 jam` di dalam jendela atau `now + 3 hari` di luar, digeser atomik +1 jam saat dispatch, gagal sementara dijadwalkan ulang +6 jam/+3 hari, **independen dari jadwal crawl**; `LightRecheckJob` 14 hari sejak `last_verified_at`/percobaan terakhir (`light_checked_at`), hanya sumber normal (bukan sitemap/RSS) lowongan aktif tanpa deadline, maks 20/sumber/run; 3 crawl absen; absensi hanya pada crawl lengkap dan tanpa penurunan drastis (`FR-JOB-10`, `FR-SOURCE-19`, `FR-COLLECT-10/11`) |
| Render & sandbox | Tidak pernah merender tanpa sandbox penuh; bila sandbox penuh tidak tersedia di produksi, jalur render dinonaktifkan seluruhnya dan hanya fetch statis; pemicu render = teks <300 karakter, judul tidak ditemukan, atau tidak memuat salah satu kata kunci tetap di kode (dicocokkan case-insensitive); sumber yang memerlukan render ditandai `butuh_render` dan gagal dengan alasan butuh render; teks statis <300 karakter dari sumber lain → `tidak_dapat_dinilai` alasan `teks_pendek` tanpa LLM (`FR-COLLECT-05`, `NFR-SEC-16`) |
| Validasi kutipan | Spasi ganda dan baris baru di teks sumber atau kutipan tetap cocok; tanda kutip tipografis cocok dengan tanda kutip standar; tanda pisah/garis hubung setara cocok; zero-width di teks sumber diabaikan setelah normalisasi; kutipan terpotong atau diparafrasekan ditolak; elipsis ditolak; kutipan <10 karakter ditolak kecuali kutipan gerbang persis sama dengan teks requirement; perbandingan tidak membedakan huruf besar-kecil; tidak ada pencocokan fuzzy (`FR-AI-08`) |
| JSON-LD `JobPosting` | Field valid (deadline, `published_at`, lokasi, judul, perusahaan) dipakai dan menang atas keluaran LLM; HTML/skrip di JSON-LD dibersihkan seperti teks lowongan; `published_at` di masa depan dan deadline >2 tahun ke depan ditolak; nama perusahaan tidak cocok setelah normalisasi spasi ditolak dan field jatuh ke LLM; wilayah tetap dari ekstraksi LLM; perubahan JSON-LD terverifikasi mengubah `content_hash` dan memicu ekstraksi ulang (`FR-COLLECT-21`) |
| Payload job collector | Job collector membawa `backlog_guard`, batas crawl/render, status render, nilai pengaturan lain yang dibutuhkan, dan kata kunci Program Pelatihan; collector tidak membaca `settings`/`reference_items`; payload wajib yang hilang → job ditolak sebelum collector berjalan dan dibuat ulang dispatcher pada tick berikutnya (bukan kegagalan sumber) (`FR-COLLECT-18`, `FR-SETTINGS-13`) |
| Lock | Lock crawl/render kedaluwarsa 10 menit, diperbarui tiap langkah; render global; lock tertinggal dibersihkan; tidak ada tabel lock evaluasi: satu evaluasi pada satu waktu diperiksa dari baris `evaluation_runs` `queued`/`running`, run `running` > durasi maksimum (default 6 jam, T) → `failed` (`FR-AI-29`, `FR-LLM-17`); fixtures evaluasi hanya dibaca aplikasi (tidak ada audit mutasi atau akses tulis di CLI/web, `FR-LLM-18`) |
| LLM | Normalisasi error (`ProviderTransient`/`ProviderAuth`/…), retry 3×, circuit breaker, `llm_halted`; mode token: biaya dan batas biaya aktif hanya bila kedua slot berharga lengkap, bila satu slot belum → slot itu tanpa biaya, ambang nonaktif, kuota efektif = `operational.ai_daily_cap`, token tetap dicatat, banner permanen menyebut slot; `version_hash` tidak memuat `structured_mode`, mengubah `structured_mode` menandai evaluasi usang dan mematikan notifikasi lowongan; `llm:check` satu panggilan per profil yang diuji (tanpa argumen = tiap profil yang dipakai slot aktif sekali); `last_test_ok` kembali "belum diuji" bila model/endpoint/kunci berubah; "teruji" hanya untuk LLM (`FR-LLM-09`, `FR-LLM-10`, `FR-LLM-13`) |
| Evaluasi & gate | Satu aksi gate = dua run berurutan otomatis dalam satu `gate_group_id` (`pass_no` 1 lalu 2); run kedua `skipped` dan grup gagal bila run pertama gagal; hanya grup lulus menulis `validated_versions` (termasuk `version_hash` + `structured_mode` tiap slot + `fixtures_hash`); `candidate_key` = `version_hash` tiap slot + `structured_mode` tiap slot + hash prompt + `rules_hash`; hold-out hanya agregat; tampilan per kasus hold-out tidak tersedia di aplikasi; aturan hold-out sekali per perubahan besar prompt/model, dicatat manual oleh pemilik; fixtures membawa snapshot profil evaluasi sendiri, mengedit profil produksi tidak membuat evaluasi usang; satu evaluasi pada satu waktu selama ada run `queued`/`running`, run `running` melewati batas durasi → `failed` dan dapat dibatalkan manual; validasi `FixtureStatus` 40 nyata (20+20) + 10 sintetis + 10 cadangan, min 5 "Tidak diketahui", 4 Program Pelatihan (3 nama + 1 hard negative), label lengkap + snapshot profil evaluasi lengkap; `eval:run` tanpa flag sama dengan gate web termasuk injeksi/stabilitas; aplikasi hanya membaca fixtures (`FR-AI-23–24`, `FR-AI-29`, `FR-LLM-17/18`) |
| Pengaturan | Simpan ditolak pada nilai salah dan pengaturan aktif tidak berubah (`FR-LLM-12`, `AC-06`); rentang dan relasi `SettingDefinitions` (§3.13): cadangan operasional 1 sampai plafon−1 dan simpan ditolak bila cadangan ≥ plafon (mis. plafon diturunkan ke 5 sementara cadangan 10), `individual_per_run` 1–10 hanya dapat diturunkan, `digest_hour` `HH:MM` WIB 00:00–23:59, `budget_target_usd` ≤ `budget_cap_usd`, `budget_warning_pct` 1–99; `DELETE /settings/{bagian}/{key}` mengembalikan default dan menulis versi baru; aplikasi start dalam keadaan belum dikonfigurasi; tingkat S menaikkan `rules_hash` dan mematikan gate, tingkat M dan D tidak; kembali ke `rules_hash` tervalidasi menyalakan gate lagi; rahasia write-only; plafon harian wajib (tidak dapat dikosongkan) dan cadangan < plafon; status operasional turunan (bukan toggle); "Tidak ada preferensi" dihitung terisi per dimensi, dimensi kosong tetap membuat profil belum lengkap; langkah email kartu Setup maksimal "terisi" dengan petunjuk "disarankan kirim email uji", "teruji" hanya LLM (`FR-PROFILE-05`, `FR-PROFILE-06`, `FR-SETTINGS-09`, `FR-SETTINGS-12`, `FR-SETTINGS-15`, `FR-NOTIF-17`, `NFR-COST-06`) |
| Autentikasi dua faktor | TOTP aktif secara default saat `/setup` tetapi dapat dilewati sebelum rahasia dibuat; akun yang dilewati tidak punya TOTP/kode pemulihan dan login password saja; bila TOTP aktif, kode TOTP valid (RFC 6238, ±1 langkah) setelah password benar, kode dengan langkah ≤ `totp_last_used_step` ditolak, kode pemulihan hanya cocok dengan hash tersimpan dan hangus setelah dipakai (`used_at`). `GET /setup` selalu form awal dan tidak pernah menampilkan rahasia; `POST /setup` default menyimpan data tertunda di sesi server dan menampilkan rahasia TOTP serta 10 kode pemulihan sekali, lalu `POST /setup/totp` valid menulis/memperbarui `users`, 10 `recovery_codes`, `setup_codes.used_at`, dan mengisi `totp_last_used_step` dengan langkah kode yang diterima dalam satu transaksi; TOTP salah tidak menulis apa pun dan tidak menghanguskan kode setup; kode setup diganti/dipakai membatalkan data tertunda; `POST /setup` dengan `skip_totp=1` langsung menulis akun (`login_enabled=true`, `totp_secret=NULL`, `totp_last_used_step=NULL`), menghanguskan kode setup, tanpa rahasia TOTP atau kode pemulihan, dan tanpa sesi. Aktivasi dari Pengaturan: password saat ini, QR/rahasia di sesi tertunda, kode valid menulis `totp_secret`, mengisi `totp_last_used_step`, menulis 10 `recovery_codes`, membatalkan semua sesi lain (sesi saat ini tetap), menampilkan 10 kode pemulihan sekali; kode salah dihitung pada pembatas aktivasi 5/15 menit per akun; TOTP aktif tidak dapat dinonaktifkan/diganti dari web. `user:reset` menghapus `totp_secret`, `totp_last_used_step`, dan `recovery_codes`, mereset pembatas tahap TOTP dan aktivasi TOTP, mempertahankan `login_enabled` salah sampai jalur lewati atau `POST /setup/totp` valid; kegagalan TOTP/kode pemulihan dihitung pada ketiga pembatas login, termasuk pembatas tahap TOTP per akun yang hanya berlaku bila TOTP aktif (10 kode salah/60 menit jendela tetap lintas IP, 429 termasuk untuk kode benar setelah ambang, tidak memperpanjang jendela; login lengkap mereset ketiganya); kegagalan `/setup` dan `/setup/totp` tidak dihitung pada pembatas login tetapi memakai pembatas `/setup` 5 gagal/15 menit per IP (`FR-AUTH-09`, `FR-AUTH-10`, `FR-AUTH-11`, `FR-AUTH-12`, `FR-AUTH-13`) |
| Data | Retensi 6 bulan menghapus data turunan lowongan, tetapi `ai_job_usage_days`, `llm_calls`, dan outbox non-pending dipertahankan lalu dipurge eksplisit setelah 6 bulan; hapus sumber menghapus job dan data turunannya, menghapus outbox individual pending, tetapi mempertahankan hitungan kuota/riwayat dengan `job_id` historis tanpa FK; snapshot profil tidak dipurge; analisis append-only (`is_current`); `jobs_posting.fields` JSON, `level` enum, `qualifications` array, `description` teks bersih; dua tanggal acuan tersimpan; `reference_list_versions` append-only; `llm_calls` memuat `profile_id` dan `evaluation_run_id`; `validated_versions.fixtures_hash` |

### 8.4 Gerbang CI (harus hijau sebelum image dibangun)

1. Pint, Larastan (ketat), `tsc`, ESLint.
2. Pest (unit + integrasi + fitur + keamanan) dengan MySQL 8.4.
3. Vitest.
4. **Aturan lint** yang melarang `dangerouslySetInnerHTML` pada komponen konten lowongan (`NFR-SEC-16`).
5. Cek anggaran bundel: JS awal halaman daftar ≈300 KB gz (`NFR-UX-09`).
6. Audit dependensi (Composer, pnpm); gagal pada kerentanan tinggi yang punya perbaikan.
7. Pemeriksaan bahwa image tidak mengandung `.env` atau rahasia.
8. Build image app dan Caddy (hanya branch utama/tag).

### 8.5 Tes keamanan

| Tes | Yang diperiksa | Requirement |
|---|---|---|
| Akses tanpa login | Setiap rute terdaftar, selain `/login`, `/health`, dan `/setup` (hanya selama belum ada akun atau pemulihan), menolak permintaan tanpa sesi (dihasilkan otomatis dari daftar rute) | FR-AUTH-03 |
| Rate limit | 5 percobaan gagal dalam 15 menit dari satu IP → IP ditahan; percobaan berikutnya dari IP itu, termasuk dengan kredensial benar, ditolak 429 sampai jendela tetap 15 menit sejak kegagalan pertama berakhir; percobaan selama ditahan tidak memperpanjang jendela; kegagalan password, kode pemulihan, dan username salah dihitung pada pembatas akun, sedangkan kegagalan TOTP hanya dihitung bila TOTP aktif; jawaban tidak membedakan akun salah, password salah, TOTP salah, atau kode pemulihan salah; login lengkap (password dan, bila TOTP aktif, TOTP/kode pemulihan lolos) mereset hitungan dan jendela ketiga pembatas; kegagalan `/setup` (termasuk `/setup/totp`) dan konfirmasi password tidak dihitung | FR-AUTH-09, 13 |
| Batas akun | 20 kegagalan yang sampai ke `POST /login` (password, TOTP, kode pemulihan bila TOTP aktif, username salah) dalam jendela tetap 60 menit sejak kegagalan pertama → verifikasi berikutnya diserialkan per akun lewat lock: satu request menunggu paling lama 5 detik, request lain yang datang saat lock dipegang langsung 429; tidak ada sleep di dalam request; kegagalan selama jendela tidak memperpanjang jendela (bukan bergulir); login lengkap mereset hitungan dan jendela; kegagalan `/setup` dan `/setup/totp` tidak dihitung | FR-AUTH-09, 13 |
| Pembatas tahap TOTP | Hanya bila TOTP aktif: 10 kode TOTP atau kode pemulihan salah untuk satu akun dalam jendela tetap 60 menit sejak kegagalan pertama, dicoba dari IP berbeda-beda → `POST /login/totp` ditolak 429 sampai jendela berakhir, termasuk untuk kode yang benar; percobaan selama ditahan tidak memperpanjang jendela; login lengkap mereset hitungan dan jendela ketiga pembatas; `user:reset` mereset pembatas tahap TOTP; kegagalan `/setup`/`/setup/totp` tidak dihitung. Tanpa TOTP, pembatas ini tidak dihitung dan login password benar langsung membuat sesi | FR-AUTH-09, 13, NFR-SEC-04 |
| Pembatas aktivasi TOTP | 5 kode TOTP salah untuk `POST /settings/akun/totp/confirm` dalam jendela tetap 15 menit sejak kegagalan pertama → konfirmasi ditolak 429 sampai jendela berakhir, termasuk untuk kode benar; kegagalan selama ditahan tidak memperpanjang jendela; aktivasi berhasil dan `user:reset` mereset pembatas; kesalahan password dihitung pada pembatas konfirmasi password, bukan di sini | FR-AUTH-09, 13, NFR-SEC-04 |
| Trusted proxy | Permintaan login dari luar dengan header `X-Forwarded-For`/`X-Real-IP` palsu yang berbeda-beda tetap dihitung pada IP klien nyata dan IP itu ditolak setelah 5 kegagalan; header IP hanya dipercaya dari Caddy di jaringan internal Docker | FR-AUTH-09, NFR-SEC-04 |
| TOTP | Akun dengan TOTP aktif: login dengan password benar tanpa kode TOTP atau dengan kode salah ditolak; kode TOTP yang sudah diterima ditolak bila dipakai lagi; kode pemulihan bekerja sekali lalu hangus; 5 kegagalan TOTP/kode pemulihan dari satu IP dalam 15 menit menolak IP itu dengan 429; kegagalan dihitung pada pembatas akun dan pembatas tahap TOTP per akun (10 kode salah/60 menit lintas IP, 429 termasuk untuk kode benar setelah ambang); rahasia TOTP dan kode pemulihan tidak muncul di `GET /setup`, respons halaman lain, log, payload sesi dalam bentuk plaintext, atau pesan error; `POST /setup/totp` valid mengisi `totp_last_used_step` dengan langkah kode yang diterima; `user:reset` menghapus rahasia TOTP dan kode pemulihan serta mereset pembatas tahap TOTP | FR-AUTH-10, FR-AUTH-13, NFR-SEC-08, 10 |
| Tanpa TOTP | Akun yang melewati TOTP saat `/setup` login dengan password benar tanpa langkah TOTP; `totp_secret` dan `totp_last_used_step` NULL; tidak ada baris `recovery_codes`; `POST /login/totp` tanpa sesi tantangan TOTP yang sah ditolak; pembatas tahap TOTP tidak dihitung; login sukses mereset pembatas IP dan akun | FR-AUTH-01, 10, 13 |
| Aktivasi TOTP dari Pengaturan | Password saat ini salah ditolak dan dihitung pada pembatas konfirmasi password; password benar menampilkan QR/rahasia dan menyimpan payload tertunda di sesi; kode TOTP salah tidak menulis `users`/`recovery_codes`, tidak membatalkan sesi, dan dihitung pada pembatas aktivasi 5/15 menit per akun; kode valid dalam satu transaksi menulis `totp_secret`, mengisi `totp_last_used_step` dengan langkah kode diterima, menulis 10 `recovery_codes`, membatalkan semua sesi lain (sesi saat ini tetap), dan menampilkan 10 kode pemulihan plain text sekali; bila TOTP sudah aktif, aktivasi ditolak dan tidak ada tombol nonaktifkan/ganti | FR-AUTH-11, 13, NFR-SEC-08 |
| Skip `/setup` | `POST /setup` dengan `skip_totp=1` dalam satu transaksi menulis `users` (`login_enabled=true`, `totp_secret=NULL`, `totp_last_used_step=NULL`), menghanguskan kode setup, menghapus payload tertunda, tanpa membuat rahasia TOTP atau kode pemulihan, lalu redirect ke `/login` tanpa sesi otomatis; `GET /setup` tetap form awal; `POST /setup` berikutnya menimpa atau membuang payload tertunda | FR-AUTH-10, 12, 13 |
| CSRF | Permintaan ubah-state tanpa token ditolak | FR-AUTH-06 |
| Redirect | `next` absolut atau protokol-relatif (`//host`) ditolak | FR-AUTH-07 |
| Sesi | Logout dan perubahan kredensial mengakhiri sesi; aktivasi TOTP dari Pengaturan mengakhiri semua sesi lain dan mempertahankan sesi saat ini | NFR-SEC-02 |
| SSRF | Loopback, IP privat, link-local, metadata cloud, IPv6 setara; redirect ke alamat internal; hostname yang di-resolve ke IP internal; Tes sumber memakai aturan yang sama; blokir egress browser: koneksi dari dalam container collector (termasuk Chrome) ke alamat internal/privat/link-local/metadata gagal, hanya `db:3306` yang diizinkan; tetap gagal bila pemeriksaan aplikasi dilewati | NFR-SEC-15 |
| DTO | Respons halaman tidak memuat kolom internal (hash, payload mentah, kunci, rahasia TOTP) | NFR-SEC-17 |
| XSS | Lowongan berisi `<script>` dan HTML tampil sebagai teks | NFR-SEC-16 |
| Log | Tes memeriksa bahwa log tidak memuat isi profil/deskripsi/prompt, rahasia TOTP, kode pemulihan, password, data tertunda `/setup`, atau data tertunda aktivasi TOTP; hanya kode setup yang boleh tercetak sampai akun aktif | NFR-SEC-10 |
| Rahasia | Pemindaian image dan repositori mencari rahasia | NFR-SEC-08 |
| Akun pertama | `/setup` hanya ada selama belum ada akun atau pemulihan; kode salah ditolak dan dibatasi 5 gagal/15 menit per IP; `GET /setup` selalu form awal; `POST /setup` jalur default tidak menulis `users`, hanya menyimpan `setup_code_id`, username, hash password, rahasia TOTP terenkripsi `APP_KEY`, dan 10 hash kode pemulihan di sesi server; respons `POST /setup` menampilkan rahasia TOTP, 10 kode pemulihan plain text sekali, dan form konfirmasi TOTP; `POST /setup` dengan `skip_totp=1` langsung menulis akun aktif tanpa TOTP atau kode pemulihan; `POST /setup/totp` tanpa payload tertunda sah ditolak; TOTP salah tidak menulis apa pun dan tidak menghanguskan kode setup; TOTP valid menjalankan satu transaksi yang menulis/memperbarui `users` (`login_enabled=true`), mengisi `totp_last_used_step` dengan langkah kode yang diterima, menulis 10 `recovery_codes`, dan `setup_codes.used_at`, lalu menghapus data tertunda; kode setup yang diganti/dipakai membatalkan data tertunda dan permintaan ditolak; start ulang `web` tanpa `users` mengganti kode lama; `user:reset` menghapus semua sesi, menonaktifkan login, menghapus TOTP dan kode pemulihan, mereset pembatas tahap TOTP dan aktivasi TOTP, mempertahankan `login_enabled` salah sampai jalur lewati atau `POST /setup/totp` valid, dan login aktif kembali setelah itu | FR-AUTH-10, 12, 13 |
| Pemicu kode setup | Kode setup hanya diterbitkan entrypoint container `web` saat perintah yang dijalankan php-fpm bila belum ada baris `users` sama sekali; worker, collector, dan perintah CLI lain tidak menerbitkan kode; start ulang `web` tanpa baris `users` mengganti kode lama (`used_at`) sehingga sesi `/setup` tertunda yang menunjuk kode lama dibatalkan; start ulang `web` saat pemulihan (baris `users` ada dengan `login_enabled` salah) tidak mengganti kode dari `user:reset`; `setup-code:issue` manual berperilaku sama dan menolak bila baris `users` sudah ada | FR-AUTH-10, 12 |
| Rahasia write-only | Respons halaman, log, dan pesan error tidak memuat nilai rahasia, hanya `terisi`; kode web tidak memanggil `reveal` | NFR-SEC-08, 17 |
| Ganti tujuan koneksi | Mengubah alamat penerima tanpa password ditolak; dengan password berhasil dan rahasia SMTP tetap (tidak dihapus); mengganti base URL LLM atau host/port SMTP tanpa password ditolak; dengan password rahasia lama terhapus sehingga wajib diinput ulang; konfirmasi password tidak dihitung pada pembatas login akun | FR-SETTINGS-13 |
| Validasi pengaturan Notifikasi/Operasional | Cadangan operasional ≥ plafon ditolak saat simpan dengan pesan jelas (mis. plafon diturunkan ke 5 sementara cadangan 10) dan pengaturan aktif tidak berubah; `digest_hour` di luar `HH:MM` 00:00–23:59 ditolak; `individual_per_run` di luar 1–10 atau di atas default 10 ditolak; `budget_target_usd` > `budget_cap_usd` dan `budget_warning_pct` ≥ 100 ditolak; kuota efektif hasil hitung 0 menjadi 1 dan memunculkan peringatan UI; kunci dedupe `budget:{tanggal}:{warning\|100}` tidak melahirkan pesan ganda saat ambang diubah | FR-NOTIF-09, 15, 17, FR-COLLECT-16, FR-SETTINGS-14, NFR-COST-04, 06 |
| Impor YAML daftar acuan | Berkas >256 KB ditolak sebelum parsing; tag objek/kustom (`!php/object`, `!ruby/object`), dokumen ganda, dan anchor/alias ekspansif ditolak; skema ketat: kunci atas/field asing, field wajib hilang, `code` kosong/duplikat, `label` kosong, `match_mode` hilang/salah untuk kata kunci atau hadir di kind lain, `related_codes` di kind selain `bidang` atau menunjuk kode yang tidak ada di berkas, tipe salah ditolak; satu item salah menolak **seluruh** berkas dengan pesan baris/item dan field tanpa mengubah draf; impor sukses hanya menulis `reference_drafts` dan tidak mengubah `reference_items`/`reference_state`/`reference_list_versions` sampai Terapkan; ekspor memakai skema dan field kanonik yang sama; preset tidak valid menggagalkan seeding | FR-SETTINGS-11 |
| SSRF LLM dan SMTP | Alamat privat, loopback, link-local, dan port di luar daftar ditolak saat simpan dan saat koneksi; `ALLOW_LOCAL_ENDPOINTS` mengubahnya | NFR-SEC-18 |
| Pengguna database collector | Pengguna collector tidak dapat `SELECT` dari `secrets`, `settings`, `llm_profiles`, `users`, `profiles`, `notification_outbox`, `reference_items`, `reference_state`, `reference_list_versions`, `reference_drafts`, atau tabel `cache` umum; ia dapat `SELECT/INSERT/UPDATE/DELETE` hanya pada `robots_cache`; collector tidak memegang `APP_KEY` | NFR-SEC-18 |
| Fixtures evaluasi | Web dan CLI tidak punya rute atau perintah tulis fixtures; aplikasi hanya membaca `/data/eval`; `FixtureStatus` memeriksa snapshot profil evaluasi lengkap menurut `FR-PROFILE-06` | FR-AI-29, FR-LLM-18 |
| Satu evaluasi | Evaluasi web dan CLI memeriksa baris `evaluation_runs` `queued`/`running`; permintaan kedua ditolak; run `running` melewati durasi maksimum (default 6 jam, T) ditandai `failed` dan dapat dibatalkan manual | FR-LLM-17, FR-AI-29 |

### 8.6 Evaluasi kualitas AI

Evaluasi dijalankan dari web atau lewat CLI `eval:run` memakai fixtures di folder server di luar repositori (§3.14) (`FR-AI-23–25`, `FR-AI-29`).

| Hal | Rancangan |
|---|---|
| Set uji | 40 lowongan nyata (20 kalibrasi + 20 hold-out), 10 kasus gerbang sintetis, 10 sampel cadangan berlabel; minimal 5 kasus level/kategori "Tidak diketahui"; minimal 4 lowongan Program Pelatihan dengan 3 nama berbeda dan 1 hard negative; setiap fixtures membawa snapshot profil evaluasi sendiri (tidak terhubung ke profil produksi) (`FR-AI-23`, `FR-LLM-18`) |
| Menjalankan | Dari web (antrean `evaluation`, per kasus, progres, batal, konfirmasi perkiraan biaya beserta peringatan biaya/mode token, pengaturan dibekukan, satu evaluasi pada satu waktu) atau CLI dengan kode dan perilaku gate yang sama; `--debug-dump` hanya CLI; run `running` > durasi maksimum (default 6 jam, T) dianggap `failed` (§3.14) |
| Label | Tiga tingkat (sangat layak / layak / tidak layak), dibuat **sebelum** melihat keluaran |
| Metrik | Recall dan precision rekomendasi (target ≥90% / ≥80%), precision notifikasi ≥90%, false exclusion ≤5%, kutipan gerbang 100% valid, salah mengecualikan oleh gerbang = 0, "terpenuhi palsu" dihitung terpisah |
| Ketidakpastian | Interval kepercayaan Wilson dilaporkan; dengan sampel kecil, angka dibaca sebagai indikasi, bukan bukti |
| Hold-out | Hanya metrik agregat; tampilan per kasus hold-out tidak tersedia di aplikasi; aturan membuka hold-out per kasus hanya sekali per perubahan besar prompt/model dan dicatat manual oleh pemilik di luar aplikasi; tidak ada penghitung, penggantian dari cadangan, atau peringatan kandidat di aplikasi (`FR-AI-23`, `FR-AI-29`) |
| Release gate | Satu aksi gate = dua run berurutan otomatis dalam satu `gate_group_id` (`pass_no` 1 lalu 2); run kedua `skipped` dan grup gagal bila run pertama gagal; hanya grup lulus yang menulis versi tervalidasi (hash prompt + `version_hash` + `structured_mode` tiap slot + versi aturan + `test_set_version` + `fixtures_hash` + metrik + waktu); `eval:run` tanpa flag berperilaku sama termasuk uji injeksi dan stabilitas; versi live tetap berlaku sampai evaluasi berikutnya dengan set baru; mengedit profil produksi tidak membuat evaluasi usang |
| Uji injeksi | ≥20 kasus × 3 run + canary; kegagalan safety menjeda semua notifikasi (`FR-AI-24`) |
| Stabilitas | Dua run pada input sama; perbedaan di luar toleransi dicatat |
| Biaya uji | Dicatat; tidak diblokir hard stop operasional |
| Time-box | Fase perbaikan M5 maksimal 3 minggu; bila belum lulus, notifikasi tetap mati dan pemilik memutuskan langkah berikutnya |

Setiap evaluasi diawali `llm:check` untuk tiap profil yang diuji; hasil dan waktu tes disimpan per profil (`FR-AI-29`, `FR-LLM-13`).

### 8.7 Tes non-fungsional

| Aspek | Cara | Requirement |
|---|---|---|
| Kinerja halaman daftar | Ukur waktu buka dengan data MVP (±2 detik) dan cek anggaran bundel; halaman daftar memakai query berindeks dan pagination server | NFR-UX-08, NFR-UX-09, NFR-UX-05 |
| Responsif | Pemeriksaan manual di HP dan lebar layar kecil pada tiap halaman | NFR-UX-01 |
| Memori | Kriteria M2: ukur puncak memori collector saat satu render dan satu crawl berjalan bersamaan dengan render + crawl nyata; lulus bila ≤1,0 GB. Bila melewati batas, terapkan cadangan pertama (satu proses collector aktif selama render), lalu opsi layanan render terpisah atau render dinonaktifkan; pantau juga container selama satu siklus crawl penuh dan satu run evaluasi bersamaan dengan pipeline normal tanpa OOM (`NFR-OPS-05`) |
| Ketahanan | Matikan container di tengah pekerjaan: lowongan tidak hilang, outbox tidak dobel kirim, lock tertinggal dibersihkan | NFR-OPS-03, FR-NOTIF-14 |
| Biaya | Ukur biaya ekstraksi (M3) dan analisis (M4) terhadap target ≤US$0,005 per lowongan | NFR-COST-04, 08 |
| Pemulihan | Restore backup ke instans bersih, periksa login dan jumlah data | NFR-OPS-08 |
| Healthcheck `web` dan `/health` | `/health` di luar middleware sesi tidak menulis baris `sessions`; skrip FastCGI `cgi-fcgi` lulus hanya bila `Status: 200` dan body sehat, dan gagal pada respons 500 walaupun `cgi-fcgi` keluar 0; Compose: `caddy` menunggu `web` sehat, `web`/`worker`/`collector` menunggu `db` sehat | NFR-OPS-09 |

### 8.8 Kriteria penerimaan (AC)

| AC (isi: SRS Lampiran B) | Alur | Diverifikasi oleh | Milestone |
|---|---|---|---|
| AC-01 | Login dengan password; bila TOTP aktif lanjut kode TOTP/kode pemulihan, bila belum aktif langsung masuk; sesi; tiga pembatas login (per IP dengan IP klien nyata sehingga header IP palsu diabaikan, per akun 20/60 menit, pembatas tahap TOTP per akun 10 kode salah/60 menit lintas IP hanya bila TOTP aktif yang menolak 429 termasuk kode benar dan mereset ketiganya saat login lengkap); pembatas aktivasi TOTP per akun 5/15 menit; `user:reset` mereset pembatas tahap TOTP dan aktivasi TOTP; CSRF; `next`; akun pertama lewat `/setup`: `GET /setup` selalu form awal, jalur default menyimpan data tertunda di sesi tanpa tulis `users` sebelum TOTP valid, rahasia TOTP dan 10 kode pemulihan tampil sekali, `POST /setup` menimpa atau membuang payload tertunda, `POST /setup/totp` valid menulis akun, kode pemulihan, `setup_codes.used_at`, dan mengisi `totp_last_used_step` dengan langkah kode diterima; jalur `skip_totp=1` langsung membuat akun aktif tanpa TOTP atau kode pemulihan; aktivasi dari Pengaturan → Akun dengan password saat ini, kode valid, 10 kode pemulihan sekali, semua sesi lain dibatalkan; pemulihan yang mereset TOTP dan mempertahankan `login_enabled` salah sampai jalur lewati atau TOTP valid | Tes fitur + keamanan (§8.5) | M1 |
| AC-02 | Tambah sumber → Tes → Aktif; SSRF ditolak; kriteria 0/1–2/≥3 kandidat teruji; tes ulang sumber Aktif gagal jadi peringatan | Tes fitur + integrasi collector dengan server tiruan; uji manual pada satu situs nyata | M2 |
| AC-03 | Lowongan tampil di daftar dan detail sebagai teks | Tes fitur + XSS + manual | M4 |
| AC-04 | Profil tidak lengkap menjeda analisis dan notifikasi; "Tidak ada preferensi" dihitung terisi | Tes integrasi waktu efektif + manual | M4 |
| AC-05 | Notifikasi Sangat Cocok terkirim sekali; plafon wajib dan cadangan operasional; kandidat lewat jendela kandidat dicatat di log "kandidat kedaluwarsa tanpa terkirim"; kanal dijeda mematikan status notifikasi lowongan dengan alasan kanal dijeda, analisis dan jendela kandidat tetap berjalan, banner menyebut kandidat dapat kedaluwarsa; jeda biaya tidak mematikan notifikasi | Tes integrasi outbox + uji nyata di M7 | M7 |
| AC-06 | Profil LLM valid saat simpan, Tes koneksi per profil, 401 menghentikan panggilan, aplikasi start tanpa profil | Tes unit/integrasi dengan adapter palsu + `llm:check` nyata | M3 |
| AC-07 | Pengaturan lewat web: daftar acuan (Terapkan), impor/ekspor YAML daftar acuan dengan skema ketat satu `list_kind` per berkas (satu item salah menolak seluruh berkas dengan pesan baris/item, impor hanya menulis draf sampai Terapkan), reset kunci, penilaian lanjutan terikat gate, ganti tujuan koneksi, alamat internal ditolak, evaluasi dari web/CLI dengan satu evaluasi pada satu waktu, snapshot profil evaluasi di fixtures | Tes fitur + integrasi + keamanan (§8.5) | M1–M6 |

### 8.9 Definisi selesai per milestone

| Milestone | Selesai bila |
|---|---|
| M1 | AC-01 (termasuk TOTP aktif default yang dapat dilewati lewat `/setup`, jalur lewati langsung tanpa TOTP/kode pemulihan, `GET /setup` selalu form awal, jalur TOTP lewat payload tertunda dan kode pemulihan, `totp_last_used_step` diisi langkah kode diterima, anti-replay, tiga pembatas login dengan IP klien nyata di belakang Caddy termasuk pembatas tahap TOTP per akun lintas IP hanya bila TOTP aktif, pembatas aktivasi TOTP per akun, aktivasi TOTP dari Pengaturan → Akun dengan password saat ini, 10 kode pemulihan sekali, dan pembatalan sesi lain, serta pemulihan yang mereset TOTP); profil 9 kelompok; kerangka pengaturan (default di kode, override di database, rahasia terenkripsi, versi append-only) dengan bagian Akun, Operasional, dan Daftar acuan termasuk impor/ekspor YAML skema ketat yang hanya menulis draf; kartu Setup; source registry; UI responsif berbahasa Indonesia; CI hijau; deploy VPS berjalan lewat Compose dengan HTTPS; backup harian jalan dan **uji restore berhasil**; bundel dalam anggaran |
| M2 | AC-02; sandbox Chrome penuh terverifikasi (memori, tanpa unduhan); bila sandbox penuh tidak tersedia, jalur render dinonaktifkan seluruhnya dan hanya fetch statis yang dipakai; tes SSRF hijau; tes egress jaringan dari dalam container collector (termasuk Chrome) lolos: alamat internal/privat/link-local/metadata gagal, hanya `db:3306` yang diizinkan; pengguna database collector terbukti tidak dapat membaca `secrets` dan `settings`/`reference_items`; collector berjalan tanpa `APP_KEY` (desain target; fallback hasil spike M2: `APP_KEY` berbeda yang tidak dapat mendekripsi rahasia, §9.3); tes JSON-LD dan payload job collector hijau; tes lifecycle collector baru hijau (requeue `bukan_lowongan`, 404/410, status/antre timeout 180 detik, anggaran 4 jam, baseline/streak, aktivasi/backfill, cache robots `fetch_error` 1 jam, cascade riwayat kuota/outbox, reservasi `usage_kind`, recompute dua arah); kriteria memori M2 lulus: puncak memori collector ≤1,0 GB saat satu render dan satu crawl berjalan bersamaan (bila gagal, terapkan cadangan: satu proses collector aktif selama render) |
| M3 | AC-06 (profil LLM, Tes koneksi per profil, validasi saat simpan, mode token); biaya/token ekstraksi terukur; adapter dua gaya endpoint lulus tes kontrak |
| M4 | AC-03, AC-04; biaya analisis terukur; bagian Penilaian lanjutan menghitung ulang tanpa LLM dan mengikat gate; auto-retry `analisis_gagal` per `tahap_gagal` teruji; semua tes `App\Core` hijau |
| M5 | Release gate lulus (dua run otomatis dalam satu grup, dapat dijalankan dari web atau CLI dengan aturan satu evaluasi pada satu waktu), versi tervalidasi tercatat (termasuk `version_hash` + `structured_mode` tiap slot + `fixtures_hash`), fixtures 40+10+10 tervalidasi dengan snapshot profil evaluasi dan hanya dibaca aplikasi; uji injeksi dan stabilitas lulus; atau keputusan pemilik setelah time-box |
| M6 | Dry-run notifikasi: tidak ada dobel kirim (`dedupe_key` unik non-null satu kali per jenis per hari WIB); outbox berbasis tarik; jendela kandidat berbasis waktu efektif benar; kandidat lewat jendela kandidat dicatat di log "kandidat kedaluwarsa tanpa terkirim"; email plain text tanpa HTML; tautan individual ke lowongan asli; pemetaan kode SMTP teruji; plafon wajib default 100 dan cadangan operasional bekerja; Kirim email uji berhasil |
| M7 | AC-05; notifikasi menyala; runtime monitor global aktif |
| M8 | Hardening §7.10 selesai; uji restore bulanan terjadwal |

---

## 9. Constraints

### 9.1 Teknis

| Batasan | Dampak pada desain | Sumber |
|---|---|---|
| VPS tunggal 2 core, 4 GB RAM, swap 1–2 GB | Lima container dengan batas memori; satu render global; maks 2 sumber paralel; antrean di database tanpa Redis | NFR-OPS-05 |
| Tanpa jaminan uptime (satu VPS) | Ketersediaan usaha terbaik; pekerjaan tahan restart dan idempoten | NFR-OPS-09 |
| Render dinamis dari PHP | Kemampuan Chrome headless dalam container diverifikasi di M2; tanpa sandbox penuh jalur render dinonaktifkan dan hanya fetch statis; antarmuka `PageRenderer` memungkinkan penggantian | E17, E45 |
| MySQL: DDL tidak transaksional | Migrasi kecil; backup sebelum migrasi | E3, §4.8 |
| Penyedia LLM harus punya keluaran terstruktur dan laporan token | `llm:check` menolak yang tidak mendukung | FR-LLM-05 |
| Hanya dua gaya endpoint LLM | OpenAI-compatible dan Anthropic-compatible | FR-LLM-01 |
| Notifikasi email satu arah | Tanpa webhook masuk atau balasan yang diproses; notifikasi hanya keluar | FR-NOTIF-01 |
| Rahasia di database | Dienkripsi dengan `APP_KEY`; kehilangan `APP_KEY` berarti rahasia diinput ulang | NFR-SEC-18, NFR-OPS-08 |
| Dependensi berlisensi kompatibel MIT | Tanpa MUI X Pro/Premium | NFR-OPS-04 |
| Anggaran bundel ±300 KB gz | Pembatasan pustaka front-end; Inertia SSR dimatikan | NFR-UX-08, 09 |
| Satu pengguna | Tanpa peran, tanpa multi-tenant, tanpa antrean prioritas antar pengguna | FR-AUTH-01 |

### 9.2 Bisnis, regulasi, anggaran, dan jadwal

Batasan bisnis, kepatuhan dan privasi, anggaran, serta fase rilis didefinisikan di SRS (§2.4 Constraints, NFR-COMP, NFR-SEC-13/14, NFR-COST, §3.5, §4.2) dan tidak diulang. Sikap desain terhadap UU PDP ada di §6.9. Pengaman biaya diwujudkan di §3.5 (kuota harian, `PipelineTick`) dan §3.8 (reservasi anggaran). Definisi selesai teknis per milestone ada di §8.9.

### 9.3 Asumsi dan risiko teknis terbuka

Butir terbuka yang menyangkut keputusan pemilik (jumlah website awal, angka default parameter LLM per slot, estimasi durasi milestone) ada di SRS Lampiran C (TBD-01, TBD-03, TBD-06). TBD-02 (tes ulang sumber Aktif), TBD-04 (biaya satu slot berharga), dan TBD-05 (sandbox) ditutup di SRS v1.3.

| Hal | Status |
|---|---|
| Pengukuran kapasitas pipeline (spike pertama, sebelum M2) | Dijalankan sebelum M2 untuk mengisi TBD-01: ambil 20–30 lowongan nyata dari 3–5 situs career, ukur laju lowongan baru per sumber per hari dan rasio prefilter/dikecualikan; hasilnya dimasukkan ke model kapasitas SRS §3.2.8 |
| Pengukuran memori collector (spike pertama M2) | Lulus bila puncak memori ≤1,0 GB saat satu render dan satu crawl berjalan bersamaan, diukur dengan render + crawl nyata (NFR-OPS-05); bila gagal, cadangan pertama adalah satu proses collector aktif selama render, lalu opsi layanan render terpisah atau render dinonaktifkan; `mem_limit` 1,2 GB tetap ruang kepala container, kriteria lulus tetap 1,0 GB |
| Chrome headless dari PHP di container | Diverifikasi di M2 |
| Sandbox Chrome penuh di container | Diverifikasi di M2; bila sandbox penuh tidak tersedia, jalur render dinonaktifkan seluruhnya dan hanya fetch statis yang dipakai, risiko dicatat (SRS TBD-05 ditutup; §6.6) |
| Collector berjalan tanpa `APP_KEY` | Desain target; diverifikasi di M2. Bila Laravel mensyaratkannya saat boot, fallback-nya adalah `APP_KEY` berbeda yang tidak dapat mendekripsi rahasia (bukan kontradiksi) |
| Detail protokol penyedia LLM dan SMTP | Diverifikasi terhadap dokumentasi saat implementasi (M3, M6) |
| Kontrol Chrome vs egress collector (checklist spike M2) | Verifikasi apakah Chrome bisa dikendalikan dari PHP lewat pipe/CDP (`--remote-debugging-pipe`) tanpa membuka loopback TCP; bila perlu port kontrol loopback, catat pengecualian sempit yang tidak membuka jaringan internal. Desain egress §6.6/§7.4 tidak diubah sampai hasil spike |
| Domain dan DNS | Disiapkan pemilik (SRS DP-04); HTTPS otomatis aktif setelah domain mengarah ke VPS |

---

## 10. Traceability matrix

### 10.1 Cara membaca

Setiap requirement di SRS dipetakan ke **komponen desain**, **bagian SDD** tempat desainnya dijelaskan, dan **cara verifikasi**. Rentang seperti `FR-AUTH-01–09` berarti semua ID dalam rentang itu. Verifikasi: **U** = unit, **I** = integrasi (DB), **F** = fitur (HTTP), **S** = keamanan, **E** = evaluasi AI, **M** = manual/uji nyata, **A** = analisis statis/CI.

### 10.2 Requirement fungsional

| Requirement | Komponen desain | Bagian SDD | Verifikasi |
|---|---|---|---|
| FR-AUTH-01–13 | Autentikasi Laravel (password; TOTP/kode pemulihan hanya bila TOTP aktif), kode setup aktif default yang dapat dilewati (`setup-code:issue`, alur `/setup`, `user:reset`), aktivasi TOTP dari Pengaturan → Akun (password saat ini, sesi tertunda, pembatalan sesi lain), sesi DB (termasuk payload `/setup` dan aktivasi TOTP tertunda), middleware, trusted proxy untuk IP klien, tiga pembatas login (per IP, per akun, tahap TOTP per akun lintas IP hanya bila TOTP aktif) dan pembatas aktivasi TOTP per akun | §2.2 UC-01, UC-17, UC-22, §4.3, §4.6, §4.8, §5.2, §5.8, §6.2, §6.3, §6.8, §7.3, §7.8 | F, S (AC-01) |
| FR-LIST-01–14 | Controller daftar, query berindeks (`viewed_at` NULL = baru), `App\Core` (eligibility), DTO, filter level opsional, badge "Jenis tidak diketahui" | §2.3–2.4, §5.2, §4.3 | F, U, M (AC-03) |
| FR-DETAIL-01–12 | Controller detail (`viewed_at`), `App\Analysis`, DTO, render teks; `tahap_gagal`, alasan `tidak_dapat_dinilai`, dua tanggal acuan berlabel, retry manual (`manual_retry_date`/`manual_retry_count`, `detail_attempts`) | §2.4, §5.2, §6.5 | F, S, M (AC-03) |
| FR-JOB-01–17 | Tabel `jobs_posting` (`structured_data` JSON-LD, `fields` JSON, `level` enum, `qualifications`, `description`, `published_at`, `salary_text`, `excluded_reason`/`excluded_detail`, `soft_not_found_recheck_at`, `light_checked_at`), `extractions`, `requirements`, `Collection\Normalize` (kata kunci + `match_mode`), daftar acuan di database | §4.3, §4.4, §4.6, §3.9, §5.7 | I, U |
| FR-PROFILE-01–13 | Controller profil, `profiles`, `profile_entries`, `profile_versions`, hash profil-LLM, `App\Core`, "Tidak ada preferensi", `RecomputeEligibilityJob` dua arah, `ReanalysisWaveJob` idempoten | §2.4, §2.5, §4.3, §5.2 | F, U, I (AC-04) |
| FR-SETTINGS-01–16 | `App\Settings`, `SettingDefinitions` (kunci Notifikasi/Operasional konkret), `App\Reference`, `settings`, `setting_versions`, `reference_list_versions`, `secrets`, rute reset, `ReferenceConfig`, impor/ekspor YAML skema ketat satu `list_kind` per berkas (256 KB, parser aman, satu item salah menolak seluruh berkas, tulis draf saja), halaman Pengaturan; collector tidak membaca `settings`/`reference_items` dan menerima nilai yang dibutuhkan lewat payload job | §2.4, §3.13, §4.3, §4.6, §4.8, §5.2 | F, I, S (AC-07) |
| FR-SOURCE-01–19 | `App\Collection\Sources`, `sources` (`butuh_render`, `ever_activated_at`, baseline), `source_test_results` (status/timeout), `source_url_exclusions`; `TestSourceJob` di antrean collector; `SoftNotFoundRecheckJob`, `LightRecheckJob`; Source Monitor; `robots_cache` | §2.2 UC-04–06, §3.5, §3.9, §4.3, §5.2 | F, I, M (AC-02) |
| FR-AI-01–17 | `App\Extraction`, `App\Analysis`, `App\Core` (prefilter + `ReferenceConfig`, skor, gerbang, coverage, confidence, cap, prioritas `tidak_dapat_dinilai`), `RecomputeEligibilityJob`, `ReanalysisWaveJob` idempoten | §2.6, §3.6, §3.7, §5.7 | U, E |
| FR-AI-18 | Ekstraksi `bukan_lowongan`, pengecualian URL | §5.7, §4.3 | I, F |
| FR-AI-19 | `PipelineTick` + status profil | §3.5, §2.8 | I (AC-04) |
| FR-AI-20 | Prompt ringkas Bahasa Indonesia; alasan email diturunkan backend dari kalimat pertama `reasoning` maks 200 karakter | §5.7, §3.10 | E, M |
| FR-AI-21 | Slot `extraction`/`analysis`, profil LLM, `LlmClient`, pengaturan | §3.8, §5.4 | U, I |
| FR-AI-22 | Pembatas data di prompt, canary, validasi | §6.7 | E, S |
| FR-AI-23–25, 29 | `App\Evaluation` (web dan CLI, dua tahap dalam satu grup, satu evaluasi pada satu waktu lewat status run), `FixtureStatus` (snapshot profil evaluasi), `validated_versions` (`fixtures_hash`), `evaluation_runs` (`fixtures_hash`, `test_set_version`), `eval:run` | §3.14, §5.8, §8.6, §4.3, §4.7 | E, M, I |
| FR-AI-26 | `LlmClient` (retry, circuit breaker), `PipelineTick`, definisi tunggal "Dianalisis terlambat" (`EffectiveTime`) | §3.8, §5.9, §3.10 | U, I |
| FR-AI-27 | `App\Monitoring`, `MonitorEvaluationJob`, `system_flags` | §3.5, §2.8 | U, I |
| FR-AI-28 | Dua tanggal acuan (`duration_reference_date`, `age_reference_date`) tersimpan di analisis; `App\Core` | §4.3, §3.7, §5.7 | U |
| FR-NOTIF-01–18 | `App\Notification`, outbox berbasis tarik, `dedupe_key` (satu kali per jenis per hari WIB untuk operasional), `SendOutboxJob`, `BuildDigestJob`, `job_notification_state`, `first_seen ≥ profiles.ever_complete_at`, mailer email SMTP | §2.7, §3.10, §5.5, §4.3 | U, I, M (AC-05) |
| FR-COLLECT-01–22 | `App\Collection`, `CrawlSourceJob` (anggaran 4 jam, baseline, backfill), `FetchDetailJob` (404/410, status kedaluwarsa), `SoftNotFoundRecheckJob`, `LightRecheckJob`, `TestSourceJob` (180 detik dari `started_at`, status antre), `JsonLdJobPosting` (JSON-LD + `structured_data`), payload job collector (`backlog_guard`, batas, kata kunci), lock, `PipelineTick` (reservasi 20%, `usage_kind`, prefilter/gerbang sebelum analisis), `DueWorkDispatcher` (backlog guard, indikator kapasitas, recheck), `RecomputeEligibilityJob`, `robots_cache`, status detail, `tahap_gagal`, `excluded_reason`; egress jaringan collector (§7.4); model kapasitas SRS §3.2.8 | §2.5, §3.5, §3.9, §3.6, §4.3, §5.3, §6.6 | I, U, M (AC-02) |
| FR-LLM-01–18 | `App\Llm`, `llm_profiles` (`last_test_ok` per profil, `structured_mode`), `llm_slot_assignments`, `secrets`, antrean `evaluation`, penjagaan satu evaluasi pada satu waktu lewat status run, `llm:check`, `llm_calls` (`profile_id`, `evaluation_run_id`), mode token | §3.8, §3.14, §5.4, §5.8, §5.9 | U, I, M (AC-06, AC-07) |
| AC-01–07 | Seluruh alur utama | §2.10, §8.8 | F, I, M |

### 10.3 Requirement non-fungsional

| Requirement | Komponen desain | Bagian SDD | Verifikasi |
|---|---|---|---|
| NFR-SEC-01 | Hash kredensial di database, kode setup | §6.2 | F |
| NFR-SEC-02 | Sesi DB, logout, ganti password mengakhiri sesi | §6.2 | F, S |
| NFR-SEC-03 | Caddy (HTTPS otomatis), HSTS | §6.3, §7.2–7.4 | M |
| NFR-SEC-04 | Tiga pembatas login (password, TOTP, kode pemulihan, username salah): per IP 5 gagal/15 menit memakai IP klien nyata dari trusted proxy (header IP dari luar diabaikan), per akun 20 kegagalan/60 menit diserialkan lewat lock per akun, dan pembatas tahap TOTP per akun 10 kode salah/60 menit lintas IP yang menolak 429 termasuk kode benar hanya bila TOTP aktif; ditambah pembatas aktivasi TOTP per akun 5 kode salah/15 menit | §6.2, §6.3, §7.4 | F, S |
| NFR-SEC-05, 06 | Data minimal pada form profil; alamat penerima email di pengaturan Email (web), bukan data profil | §6.4, §4.3, §5.2 | F |
| NFR-SEC-07 | Payload LLM minim | §6.4, §5.7 | U, E |
| NFR-SEC-08 | Rahasia terenkripsi dan write-only di database (termasuk rahasia TOTP setelah aktivasi); data `/setup` tertunda hanya di sesi server (rahasia TOTP terenkripsi `APP_KEY`, password dan kode pemulihan hanya hash) sampai `POST /setup/totp` valid; data aktivasi TOTP tertunda hanya di sesi server sampai kode valid; jalur lewati `/setup` tidak membuat data tertunda; kredensial infrastruktur di environment per container | §6.8, §6.2, §4.3, §7.6 | A, S |
| NFR-SEC-09 | Kontrol prompt injection | §6.7 | E, S |
| NFR-SEC-10 | Log JSON tanpa isi sensitif; rahasia TOTP, kode pemulihan, data tertunda `/setup`, dan data tertunda aktivasi TOTP di-redact; hanya kode setup boleh tercetak sampai dipakai mengaktifkan akun | §3.12, §6.4, §7.8 | S |
| NFR-SEC-11, 12 | CSRF, redirect relatif | §6.3 | F, S |
| NFR-SEC-13 | Kebijakan penyedia LLM (tanggung jawab pemilik) | §6.4, §6.9 | M (dokumentasi) |
| NFR-SEC-14 | `PurgeRetentionJob`, cascade data turunan lowongan; pengecualian riwayat kuota/outbox/llm_calls dengan purge eksplisit | §3.5, §4.8, §6.4, §6.8 | I |
| NFR-SEC-15 | Anti-SSRF di `PageFetcher` + egress jaringan container collector (PHP dan Chrome, kecuali `db:3306`) | §5.3, §6.6, §7.4 | S (AC-02) |
| NFR-SEC-16 | Render teks, CSP, sandbox browser; tanpa sandbox penuh jalur render dinonaktifkan | §6.5, §6.6 | S, A |
| NFR-SEC-17 | Resource/DTO ke halaman | §5.2, §6.3 | F, S |
| NFR-SEC-18 | Pengaman rahasia, aturan alamat LLM/SMTP, egress jaringan collector, pengguna database collector terbatas (tanpa `settings`/`reference_items`; nilai lewat payload job) | §3.13, §6.6, §6.8, §7.4 | S, I |
| NFR-COMP-01–03 | `RobotsPolicy`, kesopanan, tanpa melewati autentikasi | §5.3, §6.6, §6.9 | I, M |
| NFR-AI-01–05 | Rincian per requirement, snapshot profil, `validated_versions`, validasi kutipan | §3.7, §4.3, §5.7, §8.6 | U, E |
| NFR-COST-01–08 | Prefilter, cache, kuota, reservasi anggaran, mode token (harga belum lengkap), `llm_calls`, `ai_job_usage_days` | §3.5, §3.8, §5.9, §9.2 | U, I, E |
| NFR-UX-01–09 | React + MUI responsif, pagination server, banner, anggaran bundel | §2.3–2.4, §5.2, §8.4, §8.7 | F, M, A |
| NFR-OPS-01–03 | Docker Compose, Caddy, Tailscale opsional, isolasi per sumber | §7.1–7.4, §3.9 | M, I |
| NFR-OPS-04 | Lisensi MIT, dependensi kompatibel | §6.9, §6.10 | A |
| NFR-OPS-05 | Batas memori container, satu render global; kriteria memori M2 (puncak collector ≤1,0 GB saat satu render + satu crawl bersamaan) dan cadangan satu proses collector saat render | §3.4, §7.3, §7.9, §8.7 | M |
| NFR-OPS-06, 07 | Runtime monitor global; status operasional turunan (bukan toggle); kunci dedupe pesan operasional satu kali per jenis per hari WIB | §2.8–2.9, §3.5, §3.10 | U, I |
| NFR-OPS-08 | Backup harian terenkripsi, uji restore, `APP_KEY` di password manager | §7.7 | M |
| NFR-OPS-09 | Healthcheck (termasuk healthcheck `web` lewat FastCGI `cgi-fcgi` yang memeriksa `Status: 200` dan body sehat) dan `/health` tanpa login di luar middleware sesi (juga pengecualian FR-AUTH-03), restart, log dengan ID; urutan `depends_on` Compose | §5.2, §6.3, §7.3, §7.8 | F, M |

### 10.4 Aturan bisnis

| Requirement | Komponen desain | Bagian SDD | Verifikasi |
|---|---|---|---|
| BR-01, BR-02, BR-10, BR-12, BR-24 | `App\Core` (confidence, umur, gerbang, penyebut, cap peran) | §2.6, §3.7 | U, E |
| BR-03, BR-06, BR-13, BR-14, BR-19 | `NotificationRules`, outbox, versi profil | §2.7, §3.10 | U, I |
| BR-04, BR-08, BR-22 | Scheduler hanya sumber Aktif; Tes sumber tanpa simpan/LLM; status `tidak_diketahui` | §3.5, §3.9, §5.2 | I, F |
| BR-05, BR-09, BR-25 | Hash profil-LLM, payload minim, profil tidak lengkap | §4.3, §2.8, §5.7 | U, I |
| BR-07 | Kedaluwarsa (deadline, 404/410, soft-404, absensi) | §3.5, §3.9 | I |
| BR-11 | Prefilter di `App\Core` | §3.7 | U, E |
| BR-15, BR-16, BR-17, BR-21 | Evaluasi, release gate, pause kualitas, tingkat pengaturan M/S/D/T | §8.6, §2.8 | E |
| BR-18 | Plain text, URL LLM dibuang, tanpa link preview | §5.5, §6.5, §6.7 | U, S |
| BR-20 | Runtime monitor global | §2.8, §3.5 | I |
| BR-23 | Duplikat URL (`duplicate_of`) | §3.3, §4.3 | I |
| BR-26 | Jeda biaya hanya menghentikan panggilan LLM | §2.8, §3.10 | I |
| BR-27, BR-28, BR-29 | `SecretWriter`/`SecretReader`, `SensitiveChangeGuard`, `GateEvaluator` (tingkat S), tingkat T di kode | §3.13, §6.8 | I, S |

### 10.5 Catatan cakupan

- **NFR-TECH-01** dipenuhi oleh §3.11, model LLM dipatok dengan ID tetap per profil (§3.8, §4.3), evaluasi dari web atau CLI (§3.14, §5.8), dan Lampiran A (E1–E60).
- Item **Ditunda** (SRS §3.5.2) tetap tercantum di matriks (mis. `FR-SOURCE-18`, `FR-LLM-16`; paket preset dari `FR-SETTINGS-11` tetap ditunda) dengan catatan "ditunda"; desainnya hanya menyiapkan titik ganti (antarmuka dan config).

---

## Lampiran A. Keputusan arsitektur

Keputusan arsitektur yang masih berlaku. Riwayat lengkap (termasuk keputusan yang digantikan) ada di `CHANGELOG.md`.

| ID | Topik | Keputusan | Bagian SDD |
|---|---|---|---|
| E1 | Jumlah container | Lima: Caddy, web, collector, worker, MySQL | §3.4, §7.3 |
| E3 | Database | MySQL di container sendiri | §3.11, §4 |
| E4 | CI/CD | GitHub Actions → GHCR; deploy manual; dua image | §7.5 |
| E5 | HTTPS | Caddy | §7.2–7.4 |
| E6 | Inti penilaian | `App\Core` murni di dalam monolit | §3.7 |
| E7 | MySQL | MySQL resmi 8.4 LTS | §4.1 |
| E8 | Antar-proses | Antrean database + scheduler | §3.5 |
| E9 | Framework | Laravel | §3.11 |
| E10 | Akses data | Eloquent + query builder; migrasi kecil | §4.1, §4.8 |
| E12 | CLI evaluasi | Di VPS lewat `docker compose run`; fixtures di volume; hasil di DB | §5.8, §8.6 |
| E13 | Backup | Cron host → container sekali jalan → age → S3 | §7.7 |
| E14 | Pilihan konvensional | Disetujui | §3.12 |
| E15 | Lisensi | MIT | §1, §6.9 |
| E16 | Front-end | Inertia + React + TypeScript + Material UI | §3.11 |
| E17 | Bahasa collector | Seluruhnya PHP; Chrome dari PHP di balik `PageRenderer` | §3.9 |
| E19 | Container web | Caddy + PHP-FPM | §7.3 |
| E20 | Konvensi Laravel | Antrean DB tiga nama (`collector`, `default`, `evaluation`), koneksi `collector` dengan `retry_after` 15000 detik, `CrawlSourceJob::$timeout` 14700 detik, `TestSourceJob::$timeout` 180 detik, `ReanalysisWaveJob` `ShouldBeUniqueUntilProcessing` dengan kunci debounce tetap, scheduler di worker, Eloquent/query builder, dsb. | §3.5, §3.12, §4.1 |
| E21 | Aset front-end | Disalin ke image Caddy dan disajikan Caddy | §7.3 |
| E22 | Anggaran bundel | ±300 KB gz JS awal halaman daftar, dicek di CI | §8.4 |
| E23 | Aturan front-end | DTO ke halaman, tanpa `dangerouslySetInnerHTML`, polling, SSR mati, Vitest | §5.2, §6.5 |
| E24 | Prinsip data | Satu baris per persyaratan; analisis append-only; snapshot profil; purge 6 bulan | §4.1 |
| E25 | Modul dan CLI | Tata letak modul + daftar perintah | §3.3, §5.8 |
| E26 | Memori container | MySQL ±768 MB, collector ±1,2 GB, web ±384 MB, worker ±512 MB (sejak E33), Caddy ±64 MB, swap | §7.9 |
| E27 | Banyak proses per container | Supervisor dengan restart berkala | §3.4 |
| E28 | Paralelisme collector | Dua proses; lock di DB dengan heartbeat per langkah | §3.9 |
| E30 | Konvensi lanjutan | Disetujui | §3.12 |
| E31 | Kanal notifikasi | Email lewat mailer Laravel; SMTP satu-satunya transport MVP; alasan: preferensi pemilik. Trade-off diterima: push kurang instan, risiko spam, penyedia email sebagai dependensi | §3.10, §5.5 |
| E32 | Pengaturan | Default di kode, override di database lewat web, versi append-only, empat tingkat M/S/D/T; hanya kredensial infrastruktur di environment; daftar acuan berversi, reset, mode token, plafon wajib | §3.13, §4.3, §4.6 |
| E33 | Evaluasi dari web | Antrean `evaluation` (satu proses), per kasus, pengaturan dibekukan, konfirmasi perkiraan biaya; `--debug-dump` tetap CLI; worker ±512 MB; label fixtures dibuat terhadap snapshot profil evaluasi sendiri | §3.14, §8.6 |
| E34 | Akun | Dibuat lewat kode setup di log; kode diterbitkan entrypoint container `web` lewat `setup-code:issue` hanya saat perintahnya php-fpm dan belum ada baris `users`, atau oleh `user:reset`; kode diterbitkan baru membatalkan kode lama (`used_at`); `user:reset` untuk pemulihan; pembuatan akun memakai alur `/setup`: `GET /setup` selalu form awal; `POST /setup` jalur default menyimpan payload tertunda di sesi server (E58), jalur `skip_totp=1` langsung menulis akun aktif tanpa TOTP/kode pemulihan; `users` tidak ditulis sebelum TOTP valid pada jalur default; TOTP dapat diaktifkan dari Pengaturan → Akun dengan password saat ini, kode valid, 10 kode pemulihan sekali, dan pembatalan semua sesi lain (E50); password disimpan hash argon2id di database; konfirmasi password untuk aksi sensitif | §6.2, §5.2, §5.8 |
| E35 | Pengaman rahasia dan tujuan koneksi | Enkripsi `APP_KEY`, write-only, input ulang rahasia saat tujuan diganti, `ALLOW_LOCAL_ENDPOINTS` (LLM dan SMTP), tiga pengguna database, collector tanpa `APP_KEY` | §6.6, §6.8 |
| E36 | Tautan email | Individual ke URL lowongan asli yang tersimpan; digest dan operasional ke `APP_URL` | §3.10, §5.5 |
| E37 | Jenis lowongan | "Management Trainee" menjadi Program Pelatihan; kata kunci di daftar acuan (database); prioritas atas Fresh Graduate | §4.4, §5.7 |
| E38 | Gate dua tahap dan satu evaluasi pada satu waktu | Satu aksi gate = dua run berurutan otomatis dalam satu `gate_group_id` (`pass_no` 1–2); run kedua `skipped` dan grup gagal bila run pertama gagal; hanya grup lulus menulis `validated_versions` (termasuk `fixtures_hash`). Satu evaluasi pada satu waktu: evaluasi kedua dari web/CLI ditolak selama ada baris `evaluation_runs` `queued`/`running` (tanpa tabel lock/heartbeat/TTL); run `running` yang melewati durasi maksimum (default 6 jam, tingkat T) otomatis dianggap `failed` dan dapat dibatalkan manual; `eval:run` tanpa flag berparitas dengan gate web | §3.14, §4.3, §4.8, §5.2, §5.8 |
| E39 | Identitas kandidat dan fixtures | `version_hash` tanpa `structured_mode`; `structured_mode` per slot disimpan di run dan versi tervalidasi, dibandingkan `GateEvaluator`, masuk `candidate_key` (bersama `version_hash` tiap slot, hash prompt, `rules_hash`). Hold-out hanya agregat; per kasus hanya boleh dibuka sekali per perubahan besar prompt/model dan dicatat manual oleh pemilik; tidak ada mekanisme penghitungan otomatis, penggantian dari cadangan, atau peringatan kandidat. Fixtures 40+10+10 dengan komposisi dan label lengkap (`FixtureStatus`); setiap fixtures membawa snapshot profil evaluasi sendiri (payload minim + data gerbang), tidak terhubung ke profil produksi; aplikasi hanya membaca fixtures; `fixtures_hash` dicatat pada run evaluasi dan `validated_versions` | §3.14, §4.3, §4.7, §4.8, §6.8 |
| E40 | Outbox berbasis tarik | Transaksi analisis hanya menyimpan hasil dan state kandidat (`job_notification_state`); `SendOutboxJob` menarik kandidat teratas dan membuat outbox individual; `BuildDigestJob` menyusun digest dari sisa kandidat. Satu run = satu eksekusi `SendOutboxJob` (maks 10 individual, skor tertinggi dulu). Kandidat eligible hanya dikirim selama jendela kandidat (3×24 jam waktu efektif); tidak ada batas pengiriman 24 jam atau state terlewat; kandidat yang tidak terkirim sampai jendela kandidat berakhir dicatat di log terstruktur "kandidat kedaluwarsa tanpa terkirim". `dedupe_key` unik non-null (`job:{id}:individual:first`, `job:{id}:individual:upgrade`, `digest:{tanggal_WIB}`, `operational:{kunci}` dengan kunci satu kali per jenis per hari WIB); `window_id` informasional; N digest default 10 (rentang 1–50) | §3.10, §4.3, §4.8, §5.5 |
| E41 | Email dan notifikasi | SMTP satu-satunya transport MVP; pemetaan kode SMTP (421/450/451/452 + timeout/koneksi → retry 5× lalu tunda; 530/534/535/538 → jeda kanal + banner/log; 550–554 dan 5xx lain → gagal + alert tanpa jeda kanal). `notify.daily_cap` wajib default 100 (rentang 1–1000, tidak dapat dikosongkan), cadangan operasional default 10 (rentang 1 sampai plafon−1, harus < plafon; simpan ditolak bila cadangan ≥ plafon); status `notifications.operational` turunan, bukan toggle; pesan operasional memakai kunci dedupe satu kali per jenis per hari WIB dengan entitasnya (`budget:{tanggal}:{warning\|100}`); ambang `max(threshold, 80)` bila `job_type` atau `level` `tidak_diketahui` (diterapkan sekali); badge "Level tidak diketahui"/"Jenis tidak diketahui"; alasan email dari kalimat pertama `reasoning` maks 200 karakter; definisi tunggal "Dianalisis terlambat"; validasi email saat simpan hanya format/aturan alamat, bukan kredensial SMTP; langkah email kartu Setup maksimal "terisi" dengan petunjuk "disarankan kirim email uji"; banner kanal dijeda menyebut kandidat dapat kedaluwarsa selama jeda | §3.10, §5.5, §4.3, §2.8 |
| E42 | Daftar acuan dan prefilter | Terapkan menulis item + baris append-only `reference_list_versions` (snapshot + hash) dan memindahkan `reference_state.applied_version`/`applied_hash`; ekstraksi/analisis mencatat versi + hash; `match_mode` kata kunci Program Pelatihan dengan inferensi awal UI, backend memakai mode tersimpan; `ReferenceConfig` (`target_fields`, `related_codes`, versi) diberikan ke prefilter; impor/ekspor YAML memakai skema ketat satu `list_kind` per berkas dan impor hanya menulis draf (E59); perubahan daftar ekstraksi memicu ekstraksi ulang + auto-retry tahap `ekstraksi`, kata kunci hanya penentuan ulang jenis + prefilter; tidak mematikan notifikasi lowongan | §3.7, §3.13, §4.3, §4.6, §4.8, §5.2, §5.7, §5.10 |
| E43 | Data lowongan dan analisis | `jobs_posting.fields` JSON array, `level` enum resmi, `qualifications` array `persyaratan[].teks`, `description` teks bersih collector, `published_at`, `salary_text`, `tahap_gagal`; `analyses` menyimpan `duration_reference_date` (tanggal analisis) dan `age_reference_date` (`published_at` bila ada, selain itu tanggal analisis); `not_assessable_reason` tunggal dengan prioritas `teks_pendek` → `tanpa_requirement` → `requirement_kurang` → `coverage_rendah` (`teks_pendek` diperiksa sebelum ekstraksi tanpa LLM); auto-retry `analisis_gagal` per tahap, reset `validation_failure_count` hanya pada auto-retry perubahan versi; retry manual satu percobaan tambahan tanpa reset | §4.3, §4.4, §2.5, §5.7 |
| E44 | Pemisahan ekstraksi dan analisis | `is_ambiguous`, `scope` (`umum`/`spesifik`), `gate_strictness` (`tegas`/`lunak`) dikeluarkan tahap ekstraksi; analisis hanya status + bukti per requirement. Requirement gerbang dievaluasi untuk eligibility tetapi dikeluarkan dari skor, coverage, dan syarat minimal 2 requirement; `nilai_peran` bukan requirement; soft skill = kategori `lainnya` berbobot 1 (3 bila wajib) | §2.6, §3.7, §4.3, §5.7, §8.3 |
| E45 | Collector, render, status, dan Tes sumber | Tidak pernah render tanpa sandbox penuh; bila tidak tersedia di produksi, jalur render dinonaktifkan seluruhnya dan hanya fetch statis; sumber `butuh_render` gagal dengan alasan butuh render; teks statis <300 karakter dari sumber lain → `tidak_dapat_dinilai` alasan `teks_pendek` tanpa LLM; pemicu render = daftar tetap di kode (case-insensitive). Urutan status detail baru: deadline < hari ini WIB → `kedaluwarsa`, soft-404 pertama → `tidak diketahui`, selain itu `aktif` (deadline hari ini tetap `aktif` sampai 23:59 WIB); 404/410 langsung → `kedaluwarsa` dan bukan `detail_gagal`; semua pemilih melewati `kedaluwarsa`. `SoftNotFoundRecheckJob` fetch langsung URL untuk semua jenis sumber, jadwal di `soft_not_found_recheck_at` (`now + 6 jam` di dalam jendela, `now + 3 hari` di luar; digeser atomik +1 jam saat dispatch; gagal sementara dijadwalkan ulang +6 jam/+3 hari), `LightRecheckJob` 14 hari sejak `last_verified_at`/`light_checked_at` hanya sumber normal tanpa deadline (maks 20/sumber/run). `TestSourceJob` di antrean collector dengan `source_locks`/`render_lock`/slot paralel yang sama, ditolak tanpa menunggu bila sumber sedang di-crawl, crawl terjadwal saat tes ditunda ke siklus berikutnya; kriteria 0/1–2/≥3 kandidat; status `source_test_results.status` `queued`/`running`/`done`/`failed`, 180 detik dari `started_at`, `LockSweeperJob` timeout 180+30 detik; tes ulang gagal sumber Aktif jadi peringatan tanpa reset baseline/hitungan, sumber baru gagal → Bermasalah; tes lulus reset streak/baseline pending/`detail_attempts` dan pindah `detail_gagal` → `menunggu_detail`; baseline diisi crawl lengkap pertama, update hanya tanpa drop, drop ≥50% + ≥3 link hilang menahan update/expiry, crawl terpotong/error tidak mengubah; `ever_activated_at` diisi listing pertama sukses, sebelum itu backfill; anggaran crawl 4 jam → `truncated`; robots `fetch_error` cache 1 jam | §2.5, §3.5, §3.9, §4.3, §5.3, §5.10 |
| E46 | Pengaturan, LLM, dan operasional | Reset `DELETE /settings/{bagian}/{key}` menghapus override dan menulis versi baru; mode token (harga kedua slot tidak lengkap): tanpa biaya untuk slot itu, ambang biaya nonaktif, kuota efektif = `operational.ai_daily_cap`, token tetap dicatat, banner permanen menyebut slot; Tes koneksi/`llm:check` satu panggilan kecil per profil yang diuji, `last_test_ok` per profil dan kembali "belum diuji" bila model/endpoint/kunci berubah; `llm_calls` menambah `profile_id` dan `evaluation_run_id`; "Tidak ada preferensi" dihitung terisi per dimensi; `settings` hanya tingkat M/S; port SMTP masuk pemicu konfirmasi password; perubahan alamat penerima hanya butuh konfirmasi password tanpa menghapus rahasia; `SecretReader` hanya worker + CLI; `new_job_reserve` 20%, `usage_kind`, `robots_cache`, `retry_after` 15000, timeout 14700/180 detik, margin 30 detik adalah konstanta tingkat T | §3.8, §3.13, §4.3, §5.2, §5.5, §5.8, §5.9, §6.8 |

| E47 | Model kapasitas dan indikator | Model kapasitas SRS §3.2.8 (margin sehat 20% tetap di kode); kuota efektif = `max(1, min(operational.ai_daily_cap, floor(target biaya bulanan ÷ biaya rata-rata per lowongan ÷ 30)))`, peringatan UI bila hasil hitung 0; reservasi `new_job_reserve = max(1, ceil(20% × kuota_efektif))`, `new` boleh selama total + 1 ≤ kuota, non-`new` hanya bila total + 1 + reserve ≤ kuota; `usage_kind` (`new`/`backfill`/`reanalysis`/`backlog`) disimpan di `ai_job_usage_days`; kuota efektif 1 → hanya `new`; indikator kapasitas (`FR-COLLECT-22`) dihitung `DueWorkDispatcher`: rata-rata lowongan baru harian (tanpa backfill) > kuota efektif 3 hari berturut-turut, atau "Dianalisis terlambat" >10% dalam jendela 7 hari dengan minimal 20 sampel; TBD-01 diisi spike pengukuran | §3.5, §9.3, §10 |
| E48 | Hold-out dan snapshot profil evaluasi | Hold-out perubahan besar prompt/model; setiap fixtures membawa snapshot profil evaluasi sendiri (payload minim + data gerbang); `validated_versions` mencatat `fixtures_hash`; mengedit profil produksi tidak membuat evaluasi usang; evaluasi usang hanya karena perubahan pasangan profil LLM, prompt, `rules_hash`, atau `test_set_version`; tidak ada mekanisme penghitungan hold-out, flag pembuka hold-out, atau pencatatan mutasi fixtures | §3.14, §4.3, §4.7, §8.6, §10 |
| E49 | Pesan operasional harian | Satu pesan per jenis per hari WIB dengan entitas (`source_failure:{source_id}:{tanggal}`, `profile_incomplete:{tanggal}`, `budget:{tanggal}:{warning\|100}`, `runtime_monitor:{tanggal}`, `llm_outage:{tanggal}`, `llm_halted:{tanggal}`); tidak ada episode; log terstruktur "kandidat kedaluwarsa tanpa terkirim"; banner kanal dijeda menyebut kandidat dapat kedaluwarsa | §2.8, §2.9, §3.10, §4.3, §4.5, §5.5 |
| E50 | Verifikasi dua faktor (TOTP) | TOTP (RFC 6238, SHA-1, 6 digit, periode 30 detik, toleransi ±1 langkah; tingkat T) tidak wajib, tetapi aktif secara default saat `/setup` dan dapat dilewati sebelum rahasia dibuat; akun yang dilewati tidak punya TOTP/kode pemulihan dan login password saja; bila aktif, login meminta TOTP atau kode pemulihan setelah password benar. TOTP dapat diaktifkan dari Pengaturan → Akun dengan password saat ini, rahasia TOTP baru di sesi tertunda, kode valid, 10 kode pemulihan sekali, dan pembatalan semua sesi lain; bila sudah aktif tidak dapat dinonaktifkan/diganti dari web. 10 kode pemulihan sekali pakai hanya ada bila TOTP aktif, ditampilkan sekali, dan hanya disimpan hash argon2id-nya; rahasia TOTP terenkripsi `APP_KEY` di sesi tertunda lalu `users.totp_secret`; anti-replay lewat `users.totp_last_used_step` yang diisi langkah waktu kode yang diterima; kegagalan TOTP/kode pemulihan dihitung pada ketiga pembatas login termasuk pembatas tahap TOTP per akun yang hanya berlaku bila TOTP aktif, serta pembatas aktivasi TOTP per akun 5/15 menit (E60); `user:reset` menghapus TOTP dan kode pemulihan serta membuka pilihan TOTP atau lewati di `/setup` | §2.2, §2.3, §2.4, §4.3, §5.2, §5.8, §6.2, §8.3, §8.5 |
| E51 | Identitas IP klien di belakang proxy | Aplikasi hanya mempercayai header IP klien dari Caddy sebagai trusted proxy di jaringan internal Docker (`TrustProxies` dibatasi ke alamat/jaringan internal, bukan `*`); header `X-Forwarded-For`/`X-Real-IP` dari klien luar diabaikan; port web tidak dipublikasikan; rate limit login (`/login`, `/login/totp`) dan `/setup`/`/setup/totp` memakai IP klien nyata; pembatas tahap TOTP per akun berlaku lintas IP dan tidak bergantung pada header IP | §6.3, §7.4, §8.5 |
| E52 | Data terstruktur JSON-LD `JobPosting` | Dibaca sebelum ekstraksi AI dan diverifikasi: teks dibersihkan, `published_at` tidak di masa depan, deadline tidak >2 tahun ke depan (tingkat T), nama perusahaan cocok tanpa membedakan huruf besar-kecil dengan `sources.company_name` setelah normalisasi spasi; field valid (deadline, `published_at`, lokasi, judul, perusahaan) menang atas LLM dan dilewatkan sebagai "sudah diketahui" atau tidak diminta ulang; requirement, level, jenis, bidang tetap dari LLM; wilayah tetap dari ekstraksi; nilai gagal diabaikan dan jatuh ke LLM; `structured_data` disimpan di `jobs_posting`; `content_hash` mencakup JSON-LD terverifikasi sehingga perubahannya memicu ekstraksi ulang | §3.6, §3.9, §4.3, §5.3, §5.7, §6.6, §8.3 |
| E53 | Akses collector ke pengaturan dan payload job | Collector tidak membaca `secrets`, `settings`, atau `reference_items` (pengguna database collector tidak punya SELECT ke `settings` dan `reference_items`); pengguna collector hanya punya SELECT/INSERT/UPDATE/DELETE pada `robots_cache` (bukan tabel `cache` umum); `DueWorkDispatcher`/worker memeriksa backlog guard sebelum pekerjaan collector dijadwalkan atau dijalankan dan meneruskan `backlog_guard`, batas crawl/render, status render, nilai pengaturan yang dibutuhkan, dan kata kunci Program Pelatihan dalam payload job; job dengan payload wajib hilang ditolak sebelum collector berjalan dan dibuat ulang dispatcher pada tick berikutnya (bukan kegagalan sumber); `SettingsSnapshot::forJob()` hanya untuk web dan worker | §3.5, §3.9, §5.10, §6.8, §8.3, §8.5 |
| E54 | Egress jaringan collector | Koneksi keluar container collector ke alamat privat, loopback, link-local, metadata cloud, atau jaringan internal lain ditolak di tingkat host/Docker (iptables/firewall atau forward proxy yang menegakkan alamat), kecuali `db:3306`; berlaku untuk proses PHP dan Chrome; diuji dari dalam container. Pemeriksaan anti-SSRF `PageFetcher` tetap lapisan aplikasi; klaim pemeriksaan IP per sub-resource browser dihapus karena isolasi browser berasal dari aturan egress jaringan. **Kontrol Chrome tanpa loopback tidak diubah sampai spike M2** (checklist §9.3: pipe/CDP atau pengecualian sempit) | §5.3, §6.6, §7.4, §8.5, §9.3 |
| E55 | Kriteria memori collector M2 | Puncak memori collector ≤1,0 GB saat satu render dan satu crawl berjalan bersamaan, diukur dengan render + crawl nyata (`mem_limit` 1,2 GB tetap ruang kepala container); cadangan pertama bila gagal adalah satu proses collector aktif selama render, lalu layanan render terpisah atau render dinonaktifkan; pengukuran menjadi spike pertama M2 | §3.9, §6.6, §7.3, §7.9, §8.7, §8.9, §9.3 |
| E56 | Status notifikasi lowongan efektif | `job_notifications` efektif = release gate lulus (termasuk versi model/prompt tervalidasi) ∧ tidak ada pause kualitas ∧ profil lengkap ∧ kanal email terkonfigurasi ∧ kanal email tidak dijeda; jeda biaya bukan syarat; jeda kanal menghentikan notifikasi lowongan tanpa menghentikan analisis dan jendela kandidat sehingga kandidat dapat kedaluwarsa tanpa terkirim; banner menampilkan status dan alasan bila mati; `notifications.operational` tetap status turunan terpisah; status bukan toggle dan tidak disimpan di `settings`/`secrets` | §2.4, §2.8, §2.9, §3.10, §3.13, §4.5, §5.5, §6.8 |
| E57 | Validasi kutipan | `CitationValidator` menormalisasi kedua teks dengan Unicode NFKC dan membuang karakter zero-width, melipat tanda kutip tipografis ke tanda kutip standar, menyeragamkan tanda pisah dan garis hubung, meringkas spasi dan baris baru, lalu membandingkan tanpa membedakan huruf besar-kecil sebagai substring persis tanpa pencocokan fuzzy; valid bila kutipan muncul di teks sumber dengan panjang minimal 10 karakter setelah normalisasi; kutipan gerbang yang persis sama dengan teks requirement dikecualikan dari panjang minimum; elipsis tidak didukung (kutipan harus bersambung); tidak cocok = tidak valid | §3.7, §8.3 |
| E58 | Alur `/setup` | `GET /setup` selalu menampilkan form awal dan tidak pernah menampilkan rahasia TOTP atau kode pemulihan. `POST /setup` selalu memvalidasi kode setup aktif dan username/password, lalu menimpa atau membuang payload tertunda sebelumnya. Jalur default menyimpan payload tertunda di sesi server (`setup_code_id`, username, hash password argon2id, rahasia TOTP terenkripsi `APP_KEY`, 10 hash kode pemulihan argon2id), belum menulis `users`, lalu respons menampilkan rahasia TOTP (QR/teks), 10 kode pemulihan plain text sekali, dan form konfirmasi TOTP. Jalur `skip_totp=1` langsung membuat akun aktif (`login_enabled=true`, `totp_secret=NULL`, `totp_last_used_step=NULL`), tanpa TOTP atau kode pemulihan, menghanguskan kode setup, menghapus payload tertunda, dan mengarahkan ke `/login` tanpa sesi. `POST /setup/totp` hanya menerima payload tertunda sah, memakai pembatas `/setup` (5 gagal/15 menit per IP), dan memeriksa kode setup masih aktif; TOTP valid menjalankan satu transaksi yang menulis/memperbarui `users` (`login_enabled=true`), mengisi `totp_last_used_step` dengan langkah waktu kode yang diterima, menulis 10 `recovery_codes`, mengisi `setup_codes.used_at`, lalu menghapus payload tertunda. TOTP salah tidak menulis apa pun dan tidak menghanguskan kode setup; kode setup yang diganti atau dipakai membatalkan payload tertunda dan menolak permintaan. Tidak ada `/setup/cancel`; `user:reset` memakai alur yang sama dan mempertahankan `login_enabled` salah sampai jalur lewati atau `POST /setup/totp` valid | §2.2, §2.3, §2.4, §4.3, §4.8, §5.2, §5.8, §6.2, §6.3, §6.8, §8.3, §8.5 |
| E59 | Skema dan impor YAML daftar acuan | Satu berkas hanya untuk satu `list_kind` (`bidang`, `wilayah`, `jurusan`, `sertifikasi`, `kata_kunci_program_pelatihan`); kunci tingkat atas tepat `version` (bilangan bulat 1), `list_kind`, dan `items` (daftar objek, boleh kosong); item wajib `code` (string tidak kosong, unik dalam berkas) dan `label` (string tidak kosong); `match_mode` (`phrase_ci`/`abbrev_upper`) wajib untuk `kata_kunci_program_pelatihan` dan terlarang di kind lain; `related_codes` hanya untuk `bidang` dan harus menunjuk `code` di berkas yang sama; field opsional default `aliases []`, `is_archived false`, `is_example false`, `sort_order 0`; kunci asing ditolak. Ukuran maksimal 256 KB (262.144 byte) diperiksa sebelum parsing; parser YAML aman tanpa objek/tag kustom, dokumen ganda, atau anchor/alias ekspansif. Validasi seluruh-berkas: satu item tidak valid menolak seluruh berkas dengan pesan yang menyebut baris/item dan field tanpa mengubah draf. Impor yang lolos hanya menulis `reference_drafts` untuk `list_kind` itu dalam satu transaksi; `reference_items`/`reference_state`/`reference_list_versions` baru berubah setelah Terapkan; ekspor dan preset memakai skema/validator yang sama | §2.4, §3.3, §3.13, §4.3, §4.6, §4.8, §5.2, §8.3, §8.5 |
| E60 | Pembatas tahap TOTP dan aktivasi TOTP per akun | **Pembatas tahap TOTP** hanya berlaku bila TOTP aktif dan aditif terhadap pembatas per IP dan per akun: maksimal 10 kode TOTP atau kode pemulihan salah per akun dalam jendela tetap 60 menit sejak kegagalan pertama, dari IP mana pun; setelah ambang, `POST /login/totp` ditolak 429 sampai jendela berakhir termasuk untuk kode benar; percobaan selama ditahan tidak memperpanjang jendela. **Pembatas aktivasi TOTP** per akun: maksimal 5 kode TOTP salah saat `POST /settings/akun/totp/confirm` dalam jendela tetap 15 menit sejak kegagalan pertama; setelah ambang, konfirmasi ditolak 429 sampai jendela berakhir termasuk untuk kode benar; percobaan selama ditahan tidak memperpanjang jendela. Login lengkap mereset hitungan dan jendela ketiga pembatas login; aktivasi TOTP berhasil dan `user:reset` mereset pembatas aktivasi; `user:reset` mereset pembatas tahap TOTP. Kegagalan `/setup` (termasuk `/setup/totp`) tidak dihitung pada pembatas ini dan memakai pembatas `/setup` 5 gagal/15 menit per IP; kesalahan password saat aktivasi dihitung pada pembatas konfirmasi password | §2.4, §4.6, §5.2, §5.8, §6.2, §6.11, §8.3, §8.5, §10.2 |
