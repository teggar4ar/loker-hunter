# Loker Hunter — Software Requirements Specification (SRS)

> **Versi:** 1.9 (draft)
> **Tanggal:** 2026-12-23
> **Status:** Dokumen requirement resmi proyek, sumber kebenaran tunggal untuk "apa" yang harus dilakukan sistem. Rincian desain ada di `sdd.md` v0.10.
> **Dokumen pasangan:** `sdd.md` v0.10 (Software Design Document) menjelaskan **bagaimana** requirement di dokumen ini dipenuhi. `CHANGELOG.md` memuat riwayat keputusan dan perubahan.
> **Lisensi proyek:** MIT.

## Daftar isi

1. Introduction
2. Overall Description
3. System Features and Requirements
4. Other Requirements
5. Lampiran (A Glosarium · B Kriteria penerimaan dan skenario · C Daftar TBD)

---

## 1. Introduction

### 1.1 Purpose

Dokumen ini menetapkan **apa** yang harus dilakukan dan dipenuhi oleh Loker Hunter: kebutuhan pengguna, requirement fungsional dan non-fungsional, aturan bisnis, nilai default parameter, dan kriteria penerimaan. SRS adalah sumber kebenaran tunggal untuk pertanyaan "apa yang harus dilakukan sistem". Pertanyaan "bagaimana sistem membangunnya" dijawab di `sdd.md`.

### 1.2 Intended Audience

| Pembaca | Kebutuhan terhadap SRS |
|---|---|
| Pemilik proyek (satu-satunya pengguna dan administrator) | Menyetujui perilaku sistem, nilai default, dan prioritas |
| Pengembang | Memahami apa yang harus dibangun; setiap requirement punya ID untuk ditautkan ke desain dan tes |
| Penguji (pemilik atau kontributor) | Menurunkan kasus uji dari requirement dan kriteria penerimaan (Lampiran B) |
| Kontributor open source | Memahami batas dan tujuan proyek sebelum mengusulkan perubahan |

### 1.3 Intended Use

- Dasar implementasi dan uji penerimaan per milestone (§3.5).
- Dasar kontrol perubahan: perubahan perilaku sistem dilakukan dengan mengubah SRS lebih dulu, lalu SDD.
- Cara membaca: cari ID requirement di SRS untuk melihat **apa**, lalu cari ID yang sama di SDD §10 untuk melihat komponen desain dan cara verifikasinya.

### 1.4 Product Scope

**Loker Hunter** adalah *personal job discovery and intelligence assistant*. Sistem mengumpulkan lowongan dari halaman career perusahaan yang didaftarkan pemilik, menganalisis kecocokannya dengan profil pemilik memakai pipeline hybrid (aturan deterministik di backend dan LLM yang dibatasi serta divalidasi), menampilkannya di **web app**, dan mengirim **notifikasi email** satu arah untuk lowongan yang relevan.

**Tujuan produk**

1. Mengurangi pekerjaan memantau banyak halaman career yang formatnya berbeda-beda.
2. Memberi penilaian kecocokan yang transparan dan dapat ditelusuri, bukan keputusan (NFR-AI-03).
3. Menjaga biaya tetap kecil dan terkendali (NFR-COST).
4. Dapat dipakai komunitas: netral bidang pekerjaan dan wilayah (FR-JOB-17, FR-SETTINGS-10).

**Konteks bisnis.** Proyek pribadi, satu pengguna, tidak komersial, dirilis sebagai open source berlisensi MIT. Pengguna lain menjalankan salinan sendiri.

**Termasuk (MVP)**

- Web app single-user dengan verifikasi dua faktor (TOTP) yang aktif secara default saat `/setup` dan dapat dilewati.
- Pengumpulan lowongan dari halaman career yang didaftarkan manual.
- Ekstraksi, matching, dan analisis AI dengan penjelasan wajib.
- Notifikasi email satu arah lewat penyedia email (SMTP) pilihan pemilik.
- Pengelolaan profil, sumber, dan seluruh pengaturan (akun, notifikasi, email, penyedia LLM, daftar acuan, aturan penilaian, setelan operasional) lewat web dengan nilai default; hanya kredensial infrastruktur yang tetap di environment (FR-SETTINGS-06).
- Validasi pipeline (evaluasi kualitas) lewat web atau CLI sebelum notifikasi lowongan diaktifkan.
- Netral bidang dan wilayah lewat daftar acuan yang dapat diedit di web dan berversi (preset contoh: IT/SI dan Jabodetabek).
- Penyedia LLM fleksibel: dua jenis endpoint dan dua slot model (§3.1.11).

**Tidak termasuk**

- Auto-apply, CV generator, application tracker, AI career coaching.
- Job portal atau marketplace, pengelolaan akun perusahaan.
- Multi-user dan registrasi pengguna.
- Upload CV PDF; ekstraksi lowongan dari PDF (link PDF diabaikan dan dilaporkan di Tes sumber).
- Interaksi dua arah lewat kanal notifikasi (membalas email, command, callback) dan kanal notifikasi selain email (chat, push).
- Dashboard statistik dan halaman biaya/token.
- Embedding atau semantic matching.
- Tombol "Abaikan lowongan" dan "Skor ini keliru".
- Situs dengan infinite scroll tanpa henti (hanya didukung sebatas render dan beberapa kali scroll).
- Paket preset per negara/bidang, multi-bahasa antarmuka, zona waktu selain WIB, dan unggah fixtures evaluasi lewat web.
- Fitur yang ditunda sampai setelah M7 (§3.5.2).

**Kriteria sukses MVP.** Kualitas AI memenuhi target evaluasi di FR-AI-23 (BR-15) dan tujuh kriteria penerimaan AC-01–AC-07 (Lampiran B) teramati berjalan di lingkungan VPS.

### 1.5 Definitions and Acronyms

Istilah domain ada di **Lampiran A**. Istilah desain (mis. inti penilaian, outbox) ada di SDD §1.5 dan tidak diulang di sini.

| Akronim | Arti |
|---|---|
| SRS / SDD | Software Requirements Specification / Software Design Document |
| FR / NFR / BR / AC | Functional Requirement / Non-Functional Requirement / Business Rule / Acceptance Criteria |
| LLM | Large Language Model |
| WIB | Waktu Indonesia Barat (UTC+7); zona waktu penjadwalan dan tampilan |
| SSRF / CSRF / XSS | Server-Side Request Forgery / Cross-Site Request Forgery / Cross-Site Scripting |
| EARS | Easy Approach to Requirements Syntax (pola kalimat requirement) |
| BDD | Behavior-Driven Development (skenario Diberikan–Ketika–Maka) |
| FMEA / RPN | Failure Modes and Effects Analysis / Risk Priority Number |
| MVP | Cakupan sampai notifikasi email menyala (milestone M7) |

### 1.6 Referensi dan pembagian peran dokumen

**Referensi:** `sdd.md` v0.10; `CHANGELOG.md` (riwayat perubahan); panduan struktur SRS dari Perforce (*How to Write a Software Requirements Specification (SRS) Document*).

**Pembagian kepemilikan** agar tidak ada duplikasi antara SRS dan SDD:

| Topik | Pemilik | Dokumen lain |
|---|---|---|
| Tujuan, ruang lingkup, kebutuhan pengguna, requirement, aturan bisnis, nilai default, kriteria penerimaan, fase rilis | **SRS** | SDD hanya merujuk ID |
| Arsitektur, proses runtime, antrean, modul, pilihan teknologi (E1–E60) | **SDD** §3, Lampiran A | SRS merujuk (NFR-TECH-01) |
| Use case, peta halaman, perilaku halaman, transisi state pipeline | **SDD** §2 | SRS hanya menyebut nama state dan aturannya |
| Desain data (tabel, enumerasi, transaksi) | **SDD** §4 | SRS §4.1 memuat persyaratan data saja |
| Rute web, protokol layanan luar, skema keluaran LLM, perintah CLI | **SDD** §5 | SRS §3.3 memuat aturan antarmuka saja |
| Model ancaman dan kontrol keamanan | **SDD** §6 | SRS memuat NFR-SEC |
| Infrastruktur, CI/CD, prosedur operasi dan pulih | **SDD** §7 | SRS memuat NFR-OPS |
| Strategi tes dan matriks keterlacakan requirement → komponen → verifikasi | **SDD** §8, §10 | SRS menyediakan kriteria penerimaan |

**Aturan bila berbeda.** Tentang **apa** yang harus dilakukan sistem, SRS berlaku. Tentang **bagaimana**, SDD berlaku.

**Peta kanonik.** Satu aturan didefinisikan di ID kanonik; bagian lain hanya merujuk ID itu.

| Topik | ID kanonik |
|---|---|
| Rumus skor, cap peran, batas kategori | FR-AI-04, FR-AI-05 |
| Requirement gerbang, evaluasi eligibility vs skor/coverage | FR-AI-06, FR-AI-12, FR-AI-14 |
| Prioritas alasan `tidak_dapat_dinilai` | FR-AI-06 |
| Kesetaraan bukti dan validasi kutipan | FR-AI-08 |
| Confidence dan penurunnya | FR-AI-16 |
| Prefilter dan konfigurasi daftar acuan aktif | FR-AI-15 (konfigurasi: FR-SETTINGS-10) |
| Durasi/total pengalaman dan dua tanggal acuan | FR-PROFILE-10, FR-AI-28 |
| Auto-retry `analisis_gagal` dan state pipeline | FR-COLLECT-15 |
| Retry manual | FR-COLLECT-19 |
| Prioritas antrean dan batas AI harian | FR-COLLECT-16 |
| Backfill dan kuota lowongan baru | FR-COLLECT-13, FR-COLLECT-20 |
| Model kapasitas dan indikator kapasitas | FR-COLLECT-16, FR-COLLECT-20, FR-COLLECT-22 |
| Soft-404: deteksi vs recheck/kedaluwarsa | deteksi FR-SOURCE-19; jadwal dan status FR-COLLECT-10 |
| Sandbox render dan tanda "butuh render" | NFR-SEC-16 |
| Pemicu render dan teks bersih | FR-COLLECT-05 |
| Kualitas, set uji, hold-out, dan release gate | FR-AI-23, FR-AI-24, FR-AI-29 |
| Snapshot profil evaluasi dan aturan hold-out | FR-AI-23, FR-LLM-18 |
| Kunci dedupe pesan operasional dan ulang harian | FR-NOTIF-15 |
| Evaluasi dari web/CLI dan dua run gate | FR-LLM-17 (dua run: FR-AI-24) |
| Syarat notifikasi, jendela kandidat, dan status kirim | FR-NOTIF-07, FR-NOTIF-08, FR-NOTIF-11 |
| Batas per run dan plafon harian | FR-NOTIF-09, FR-NOTIF-17 |
| Identitas unik pesan dan pemetaan error SMTP | FR-NOTIF-14 |
| Status turunan notifikasi | FR-SETTINGS-08, FR-SETTINGS-09 |
| Tingkat pengaturan M/S/D/T dan efeknya | FR-SETTINGS-14, FR-AI-25 |
| Daftar acuan dan kata kunci Program Pelatihan | FR-SETTINGS-10, FR-JOB-05 |
| Jenis dan level lowongan | FR-JOB-02, FR-JOB-05 |
| Hak akses dan sesi | FR-AUTH-03, FR-AUTH-05, FR-AUTH-09 |
| Alur `/setup` tertunda dan pendaftaran TOTP | FR-AUTH-10, FR-AUTH-12, FR-AUTH-13 |
| Pembatas tahap TOTP | FR-AUTH-09, FR-AUTH-13 |
| Skema YAML daftar acuan | FR-SETTINGS-11 |
| Verifikasi dua faktor (TOTP) dan kode pemulihan | FR-AUTH-13 |
| Anti-SSRF tingkat aplikasi dan aturan alamat | NFR-SEC-15 (alamat LLM/SMTP: NFR-SEC-18) |
| Data terstruktur JSON-LD dan prioritas field | FR-COLLECT-21 |
| Akses pengumpul ke pengaturan dan payload job | FR-SETTINGS-13, FR-COLLECT-18 |

**Konvensi penulisan**

- Requirement memakai bahasa terkendali: **harus** (wajib), **boleh** (opsional), **tidak boleh** (larangan). Requirement bersyarat memakai pola EARS: *"Bila [kondisi], sistem harus [respons]."*
- Kolom **Prio**: **MVP** (dibutuhkan sampai notifikasi email live di M7) atau **Ditunda** (setelah M7; §3.5.2).
- Kolom **Cfg** (tingkat pengaturan, FR-SETTINGS-14): **M** = setelan operasional (bebas diedit di web; tidak memengaruhi release gate); **S** = penilaian lanjutan (diedit di web dengan peringatan; terikat release gate); **D** = daftar acuan dan kata kunci (diedit di web; memicu ekstraksi ulang atau penentuan ulang, tidak mematikan notifikasi); **T** = tetap di kode (tidak tampil di web; mengubahnya berarti mengubah kode dan men-deploy versi baru); **—** = tidak ada angka yang dapat disetel.
- **Nilai default berada di teks requirement itu sendiri** dan tidak diulang di tabel lain. Aturan umum perubahan pengaturan: FR-AI-25.
- Tanda **[TBD-xx]** menunjuk butir di Lampiran C.

---

## 2. Overall Description

### 2.1 Perspektif produk

Loker Hunter adalah aplikasi mandiri, satu pengguna, yang berinteraksi dengan empat pihak luar. Arsitektur internal ada di SDD §3.2.

```mermaid
flowchart LR
    P["Pemilik<br/>(browser / HP / CLI)"] <--> LH["Loker Hunter"]
    LH -->|"GET halaman career"| SK["Situs career perusahaan"]
    LH -->|"ekstraksi dan analisis"| LLM["Penyedia LLM"]
    LH -->|"email notifikasi satu arah"| EM["Penyedia email (SMTP)"]
    LH -->|"backup terenkripsi"| S3["Penyimpanan S3-compatible"]
    EM -. "email berisi link ke detail lowongan" .-> P
```

### 2.2 User Needs

**Aktor.** Hanya ada satu pengguna manusia: **Pemilik** (pengguna sekaligus administrator). Aktor sistem: **Sistem** (penjadwal, pengumpul, pemroses). Pihak luar: situs career, penyedia LLM, penyedia email.

Pemilik adalah pencari kerja yang memantau banyak perusahaan, membuka link dari email notifikasi di HP, dan ingin memutuskan sendiri lowongan mana yang dilamar. Masalah yang diselesaikan: lowongan terlambat terlihat, informasi tidak lengkap, dan penilaian kecocokan memakan waktu.

**User story dan keterkaitannya ke requirement**

| ID | Sebagai pemilik, saya ingin … | Requirement |
|---|---|---|
| US-01 | masuk dengan aman dari HP maupun laptop | FR-AUTH-01–09, 13, NFR-SEC-01–04, NFR-UX-01 |
| US-02 | mengisi profil sekali dan tahu kapan profil cukup lengkap | FR-PROFILE-01–13 |
| US-03 | mendaftarkan halaman career dan mengujinya sebelum diaktifkan | FR-SOURCE-01–19, FR-COLLECT-14 |
| US-04 | lowongan terkumpul otomatis dan statusnya (aktif/kedaluwarsa) terjaga | FR-COLLECT-01–13, FR-JOB-01–17 |
| US-05 | melihat lowongan paling cocok lebih dulu dan menyaringnya | FR-LIST-01–14 |
| US-06 | memahami alasan sebuah skor dan melihat teks asli lowongan | FR-DETAIL-01–12, FR-AI-02–10, NFR-AI-01–05 |
| US-07 | menerima satu email untuk lowongan Sangat Cocok | FR-NOTIF-02, 03, 05, 07, 08 |
| US-08 | menerima ringkasan harian lowongan Cocok | FR-NOTIF-04, 06, FR-SETTINGS-04 |
| US-09 | mengatur threshold dan jam digest tanpa memicu analisis ulang | FR-SETTINGS-01–05 |
| US-10 | percaya bahwa kualitas AI sudah terukur sebelum notifikasi menyala | FR-AI-23–25, 27, 29 |
| US-11 | biaya LLM tetap terkendali | NFR-COST-01–08, FR-COLLECT-16, FR-LLM-09 |
| US-12 | mengganti model atau penyedia LLM dengan aman | FR-LLM-01–18 |
| US-13 | data pribadi saya diminimalkan dan aman | NFR-SEC-05–17 |
| US-14 | tahu bila ada yang bermasalah (sumber, biaya, AI, kanal email) | FR-NOTIF-15, NFR-UX-06, FR-SETTINGS-08, 09 |
| US-15 | mengatur semua preferensi dan koneksi dari halaman web tanpa menyentuh server | FR-SETTINGS-02, 10–16, FR-LLM-02, 11, 17, FR-AUTH-10–12 |

### 2.3 Assumptions and Dependencies

**Asumsi**

| ID | Asumsi |
|---|---|
| AS-01 | Satu pengguna sama dengan pemilik sama dengan administrator; tidak ada peran lain. |
| AS-02 | Pemilik menyediakan VPS, domain dan DNS, akun penyedia email (SMTP), akun penyedia LLM, dan penyimpanan S3-compatible; pengaturan penyedia email dan LLM diisi pemilik lewat halaman Pengaturan. |
| AS-03 | Penyedia LLM yang dipilih mendukung keluaran terstruktur dan laporan jumlah token (FR-LLM-05). |
| AS-04 | Halaman career yang didaftarkan dapat diakses publik tanpa login dan mengizinkan pengambilan menurut robots.txt; yang tidak, menjadi Bermasalah (FR-SOURCE-11). |
| AS-05 | Pemilik memilih penyedia LLM yang tidak memakai data untuk pelatihan (NFR-SEC-13). |
| AS-06 | Kualitas penilaian bergantung pada kelengkapan profil dan pada set uji berlabel yang dibuat pemilik (FR-AI-23). |
| AS-07 | Antarmuka berbahasa Indonesia dan waktu WIB (NFR-UX-07). |
| AS-08 | Daftar acuan (bidang, wilayah, jurusan, sertifikasi) dan kata kunci Program Pelatihan dikelola lewat halaman web Pengaturan dengan nilai default dari kode (FR-SETTINGS-10, 11). |
| AS-09 | Pemilik menyiapkan pengiriman email yang andal di sisi penyedia: verifikasi domain pengirim, SPF/DKIM/DMARC, dan pengaturan pelacakan open/click yang dinonaktifkan. Ini prasyarat pemilik yang dijelaskan di dokumentasi deployment, bukan requirement sistem (FR-NOTIF-13, 18). |
| AS-10 | Pemilik menyimpan kunci aplikasi dan kunci privat enkripsi backup di password manager di luar VPS; tanpa kunci aplikasi, rahasia di database (termasuk rahasia TOTP) tidak dapat dipulihkan dari backup dan harus diinput ulang (NFR-OPS-08, FR-AUTH-13). |

**Ketergantungan eksternal**

| ID | Ketergantungan | Dampak bila tidak tersedia |
|---|---|---|
| DP-01 | Penyedia LLM | Analisis tertunda; lowongan tidak menjadi `analisis_gagal` karena gangguan (FR-AI-26); penolakan kunci/kredit menghentikan panggilan (FR-LLM-14) |
| DP-02 | Penyedia email (SMTP) | Notifikasi tertunda atau dijeda (FR-NOTIF-14) |
| DP-03 | Situs career | Sumber menjadi Bermasalah setelah kegagalan berulang (FR-COLLECT-12) |
| DP-04 | Domain dan DNS milik pemilik | HTTPS publik belum aktif (NFR-SEC-03) |
| DP-05 | Penyimpanan S3-compatible | Backup off-site tidak berjalan (NFR-OPS-08) |

Asumsi teknis dan risiko implementasi (mis. kemampuan peramban headless di container) dicatat di SDD §9.1 dan §9.3.

### 2.4 Constraints

| ID | Batasan | Sumber requirement |
|---|---|---|
| CN-01 | Lisensi proyek MIT; dependensi berlisensi kompatibel | NFR-OPS-04 |
| CN-02 | Biaya LLM: target US$10/bulan, cap awal US$15/bulan | NFR-COST-04, 06, 08 |
| CN-03 | Satu VPS (2 core, 4 GB RAM, swap 1–2 GB) | NFR-OPS-05 |
| CN-04 | Notifikasi hanya satu arah lewat email; tidak terikat satu vendor email | FR-NOTIF-01, 18 |
| CN-05 | Dua jenis endpoint LLM: OpenAI-compatible dan Anthropic-compatible | FR-LLM-01 |
| CN-06 | Netral bidang dan wilayah; tidak ada bidang yang di-hardcode | FR-JOB-17, FR-AI-15, FR-SETTINGS-10 |
| CN-07 | Keputusan akhir ada pada manusia; skor hanya indikator | NFR-AI-03, FR-AI-10 |
| CN-08 | Teknologi mengikuti keputusan arsitektur di SDD | NFR-TECH-01 |
| CN-09 | Semua pengaturan non-infrastruktur diatur lewat web; hanya kredensial infrastruktur yang tetap di environment | FR-SETTINGS-06, 14 |

---

## 3. System Features and Requirements

### 3.1 Functional Requirements

#### 3.1.1 Autentikasi (AUTH)

| ID | Requirement | Prio | Cfg |
|---|---|---|---|
| FR-AUTH-01 | Sistem harus menyediakan halaman login untuk satu akun tunggal: password; bila TOTP aktif, login dilanjutkan dengan kode TOTP atau kode pemulihan (FR-AUTH-13). Bila TOTP belum aktif, login selesai setelah password benar tanpa langkah TOTP. | MVP | — |
| FR-AUTH-02 | Akun tunggal harus dibuat sekali lewat layar pembuatan akun yang dilindungi kode setup sekali pakai (FR-AUTH-10). Pendaftaran TOTP aktif secara default dan dapat dilewati sebelum rahasia TOTP dibuat; jalur TOTP menampilkan rahasia TOTP dan 10 kode pemulihan sekali, sedangkan jalur lewati langsung membuat akun aktif tanpa TOTP dan tanpa kode pemulihan. TOTP dapat diaktifkan kemudian dari Pengaturan → Akun (FR-AUTH-11, FR-AUTH-13). Kredensial disimpan di database, bukan di environment. Sistem tidak boleh menyediakan registrasi lain. | MVP | — |
| FR-AUTH-03 | Semua halaman selain halaman dan langkah login (password, lalu TOTP atau kode pemulihan bila TOTP aktif; FR-AUTH-13) harus memerlukan sesi terautentikasi. Pengecualian hanya dua: pemeriksaan kesehatan (NFR-OPS-09) yang hanya mengembalikan status ok/gagal tanpa data apa pun, dan layar pembuatan akun yang hanya aktif selama belum ada akun atau selama pemulihan akses berlangsung (FR-AUTH-10, 12). | MVP | — |
| FR-AUTH-04 | Link ke aplikasi di notifikasi email (digest dan pesan operasional) harus mengarah ke halaman web yang tetap meminta login dan tidak boleh membawa token atau data sensitif. Email individual Sangat Cocok tidak memuat link ke aplikasi; tautannya menuju URL lowongan asli (FR-NOTIF-03). | MVP | — |
| FR-AUTH-05 | Sesi harus disimpan di sisi server dan berlaku 30 hari sliding. Logout harus menghapus sesi; perubahan password harus membatalkan semua sesi. Cookie sesi harus `HttpOnly`, `Secure`, dan `SameSite=Lax`. | MVP | T |
| FR-AUTH-06 | Semua request yang mengubah state harus memakai token CSRF dan pemeriksaan Origin/Referer; `SameSite` tidak boleh menjadi satu-satunya proteksi. | MVP | — |
| FR-AUTH-07 | Setelah login, redirect ke `next` hanya boleh bila berupa path relatif same-origin; URL absolut atau protocol-relative harus ditolak; default ke halaman daftar. | MVP | — |
| FR-AUTH-08 | Password harus disimpan sebagai hash argon2id di database, bukan plaintext; panjang minimal 12 karakter. Hash tidak boleh di-log. | MVP | — |
| FR-AUTH-09 | Sistem harus membatasi login dan aktivasi TOTP dengan pembatas berikut. **(a) Login per IP:** maksimal 5 percobaan gagal per 15 menit; setelah itu IP ditahan dan semua percobaan dari IP itu ditolak (429), termasuk percobaan dengan kredensial benar, sampai jendela tetap 15 menit sejak kegagalan pertama berakhir; percobaan selama ditahan tidak memperpanjang jendela. **(b) Login per akun:** semua kegagalan yang sampai ke `POST /login` (password, TOTP, kode pemulihan bila TOTP aktif, dan username salah) dihitung; username salah sengaja ikut dihitung karena hanya ada satu akun sehingga hitungannya praktis global. Jendela akun tetap 60 menit sejak kegagalan pertama, bukan bergulir. Setelah 20 kegagalan dalam jendela itu, verifikasi berikutnya diserialkan per akun lewat lock: satu request menunggu paling lama 5 detik, dan request lain yang datang saat lock sedang dipegang langsung dijawab 429; tidak ada sleep di dalam request. **(c) Tahap TOTP per akun:** hanya bila TOTP aktif, maksimal 10 kode TOTP atau kode pemulihan salah per akun dalam jendela tetap 60 menit sejak kegagalan pertama, dari IP mana pun; setelah itu tahap TOTP ditolak (429) sampai jendela berakhir, termasuk untuk kode yang benar, dan kegagalan selama ditahan tidak memperpanjang jendela. **(d) Aktivasi TOTP dari Pengaturan per akun:** maksimal 5 kode TOTP salah per akun dalam jendela tetap 15 menit sejak kegagalan pertama; setelah itu konfirmasi aktivasi ditolak (429) sampai jendela berakhir, termasuk untuk kode yang benar, dan kegagalan selama ditahan tidak memperpanjang jendela. Login lengkap (password dan, bila TOTP aktif, TOTP/kode pemulihan lolos) mereset hitungan dan jendela pembatas (a), (b), dan (c); aktivasi TOTP yang berhasil mereset pembatas (d). `user:reset` mereset pembatas (c) dan (d). Kegagalan password pada konfirmasi password, termasuk saat aktivasi TOTP, dihitung pada pembatas konfirmasi password (5 kegagalan/15 menit per IP), bukan pada pembatas login. Kegagalan `/setup` (termasuk `/setup/totp`) tidak dihitung pada pembatas (a)–(d) dan memakai pembatas `/setup` (5 kegagalan/15 menit per IP). | MVP | T |
| FR-AUTH-10 | **Pembuatan akun pertama dan alur `/setup`.** Saat aplikasi pertama kali berjalan tanpa akun, entrypoint container `web` menjalankan perintah internal (hanya bila perintah yang dijalankan adalah php-fpm) untuk mencetak kode setup sekali pakai (acak 128 bit) ke log container dan hanya menyimpan hash SHA-256-nya (cukup karena kodenya acak 128 bit); worker, collector, dan perintah CLI lain tidak pernah menerbitkan kode. Kode diterbitkan hanya bila tidak ada baris `users` sama sekali. Selama belum ada baris `users`, setiap start ulang container `web` menerbitkan kode baru dan membatalkan kode sebelumnya. Saat pemulihan (`FR-AUTH-12`), baris `users` sudah ada dengan `login_enabled` salah, sehingga start ulang `web` tidak mengganti kode dari `user:reset`. Perintah artisan yang sama dapat dijalankan manual sebagai jaring pengaman. **`GET /setup`** selalu menampilkan form awal dan tidak pernah menampilkan rahasia TOTP atau kode pemulihan; layar hanya tersedia bila kode setup aktif dan belum ada akun aktif (atau selama pemulihan `FR-AUTH-12`). **`POST /setup`** selalu memvalidasi kode setup aktif dan username/password, lalu membuang payload `/setup` tertunda yang lama bila ada. Tanpa pilihan lewati (jalur default), `POST /setup` hanya menyimpan data tertunda di sesi server: `setup_code_id`, username, hash password argon2id, rahasia TOTP terenkripsi `APP_KEY`, dan 10 hash kode pemulihan argon2id; belum ada yang ditulis ke `users`, dan respons menampilkan rahasia TOTP (QR/teks), 10 kode pemulihan plain text sekali, serta form kode TOTP. Dengan pilihan `skip_totp=1`, `POST /setup` langsung membuat baris `users` (`login_enabled=true`, `totp_secret=NULL`, `totp_last_used_step=NULL`), tanpa membuat rahasia TOTP atau kode pemulihan, menghanguskan kode setup (`used_at`), menghapus payload tertunda, lalu mengarahkan ke `/login` tanpa membuat sesi. **`POST /setup/totp`** hanya menerima payload `/setup` tertunda yang sah, memakai pembatas `/setup` (5 kegagalan/15 menit per IP), dan memeriksa kode setup masih aktif. Bila kode TOTP valid, satu transaksi menulis/memperbarui baris `users` (pada pemulihan: mengganti username, hash password, rahasia TOTP, dan `login_enabled=true` pada baris yang ada), mengisi `totp_last_used_step` dengan langkah waktu kode yang diterima, menulis 10 hash kode pemulihan, menghanguskan kode setup (`used_at`), dan menghapus data tertunda dari sesi. TOTP salah tidak menulis apa pun dan tidak menghanguskan kode setup. Bila kode setup sudah diganti atau dipakai, data sesi tertunda dibatalkan dan permintaan ditolak. `login_enabled` tetap salah sampai TOTP valid atau sampai jalur lewati berhasil. Tidak ada kolom state baru. Layar "Buat akun" hanya dapat dipakai dengan kode setup aktif dan tidak tersedia setelah akun aktif. Mencetak kode setup ke log adalah satu-satunya pengecualian atas larangan rahasia di log (NFR-SEC-10). | MVP | — |
| FR-AUTH-11 | Pemilik harus dapat mengubah username dan password di bagian Akun pada halaman Pengaturan dengan memasukkan password saat ini; perubahan membatalkan semua sesi (FR-AUTH-05) dan TOTP tetap berlaku. Di bagian Akun, status TOTP ditampilkan (**TOTP aktif** atau **TOTP belum aktif**). Bila TOTP belum aktif, tombol **Aktifkan TOTP** meminta password saat ini; setelah password benar, sistem membuat rahasia TOTP baru, menyimpannya terenkripsi `APP_KEY` di payload sesi (tanpa kolom state baru), dan menampilkan QR/teks. TOTP baru aktif setelah kode TOTP valid dimasukkan; satu transaksi mengisi `users.totp_secret`, mengisi `totp_last_used_step` dengan langkah waktu kode yang diterima, menulis 10 kode pemulihan, menampilkan kode pemulihan plain text sekali, membatalkan semua sesi lain (sesi saat ini tetap), dan menghapus payload tertunda. Bila TOTP sudah aktif, tidak ada tombol nonaktifkan atau ganti; pendaftaran ulang hanya lewat `user:reset` di server (FR-AUTH-12, 13). | MVP | — |
| FR-AUTH-12 | **Pemulihan akses.** Karena tidak ada reset lewat email, pemulihan dilakukan lewat perintah CLI `user:reset` di server yang membatalkan semua sesi, **menonaktifkan login** (password lama tidak berlaku lagi), menghapus rahasia TOTP, `totp_last_used_step`, dan kode pemulihan, mereset pembatas tahap TOTP dan pembatas aktivasi TOTP (FR-AUTH-09), dan menerbitkan kode setup baru ke keluaran perintah. `user:reset` memakai alur `/setup`: tidak menulis username, password, atau TOTP baru ke `users` sampai akun diaktifkan; `POST /setup` default hanya menyimpan data tertunda di sesi server, sedangkan `POST /setup` dengan `skip_totp=1` atau `POST /setup/totp` yang valid menulis/memperbarui akun dalam satu transaksi. `login_enabled` tetap salah selama tahap itu; login aktif kembali setelah jalur lewati berhasil atau setelah `POST /setup/totp` valid. Setelah reset pemilik boleh memilih TOTP atau lewati di `/setup` (FR-AUTH-10, FR-AUTH-13). Tidak ada jalur pemulihan lewat web. | MVP | — |
| FR-AUTH-13 | **Verifikasi dua faktor (TOTP).** TOTP (RFC 6238, SHA-1, 6 digit, periode 30 detik, toleransi ±1 langkah; tingkat T) tidak wajib, tetapi aktif secara default saat pembuatan akun di `/setup` dan dapat dilewati sebelum rahasia TOTP dibuat; akun yang dilewati tidak memiliki rahasia TOTP atau kode pemulihan dan login hanya dengan password. Bila TOTP aktif, setelah password benar login harus meminta kode TOTP atau satu kode pemulihan. TOTP dapat diaktifkan kemudian di Pengaturan → Akun dengan password saat ini dan kode TOTP valid (FR-AUTH-11); bila TOTP sudah aktif, tidak ada penonaktifan atau penggantian dari web dan pendaftaran ulang hanya lewat `user:reset`. Saat pendaftaran (di `/setup` atau Pengaturan), rahasia TOTP dan, untuk `/setup`, hash kode pemulihan ditahan di sesi server (rahasia TOTP terenkripsi `APP_KEY`) dan baru ditulis ke database setelah kode TOTP valid; untuk aktivasi dari Pengaturan, 10 kode pemulihan dibuat setelah kode valid lalu ditampilkan plain text sekali. Setelah aktif, rahasia TOTP disimpan terenkripsi `APP_KEY` di database; 10 kode pemulihan hanya disimpan hash argon2id-nya dan hangus setelah dipakai. Kode TOTP yang sudah diterima tidak boleh diterima lagi (anti-replay: `totp_last_used_step` diisi langkah waktu kode yang diterima saat `POST /setup/totp` atau konfirmasi aktivasi). Percobaan TOTP atau kode pemulihan yang gagal dihitung pada pembatas login (FR-AUTH-09), termasuk pembatas tahap TOTP per akun yang hanya berlaku bila TOTP aktif; jawaban tidak boleh membedakan kode salah jenis apa pun. Kode salah saat aktivasi dihitung pada pembatas aktivasi TOTP per akun (FR-AUTH-09); aktivasi yang berhasil mereset pembatas itu. `user:reset` menghapus rahasia TOTP dan kode pemulihan serta mereset pembatas tahap TOTP dan aktivasi TOTP; setelah reset pemilik boleh memilih TOTP atau lewati di `/setup` (FR-AUTH-11, FR-AUTH-12). | MVP | T |

#### 3.1.2 Daftar lowongan (LIST)

| ID | Requirement | Prio | Cfg |
|---|---|---|---|
| FR-LIST-01 | Halaman daftar lowongan harus menjadi halaman utama. | MVP | — |
| FR-LIST-02 | Daftar harus memiliki dua tab: **Rekomendasi** (lowongan eligible, skor ≥ threshold, status aktif, bukan duplikat) dan **Semua**. Lowongan berstatus `tidak diketahui` dan lowongan dari sumber Bermasalah/Nonaktif tidak boleh masuk Rekomendasi. | MVP | — |
| FR-LIST-03 | Daftar harus diurutkan default berdasarkan Match Score tertinggi. | MVP | — |
| FR-LIST-04 | Filter harus tersedia untuk: kategori kecocokan; status lowongan (aktif/kedaluwarsa/tidak diketahui); jenis lowongan; perusahaan; baru/sudah dilihat (FR-LIST-14); `tidak_dapat_dinilai`; lowongan ter-exclude prefilter/gerbang; skor dari profil versi lama; status pemrosesan (grup, FR-LIST-11); dan tampilkan duplikat (bagian duplikat Ditunda). Filter bidang (FR-JOB-17) boleh tersedia. Filter **level** (opsional) memakai enum FR-JOB-02 termasuk opsi **"Tidak diketahui"**. Opsi jenis lowongan "Program Pelatihan" harus disertai keterangan singkat (definisi di FR-JOB-02). | MVP | — |
| FR-LIST-05 | Lowongan kedaluwarsa dan duplikat harus disembunyikan secara default dan dapat ditampilkan lewat filter (bagian duplikat Ditunda). | MVP | — |
| FR-LIST-06 | Filter pada field yang bisa bernilai "Tidak diketahui" harus menyediakan opsi untuk menyertakan nilai tersebut. | MVP | — |
| FR-LIST-07 | Lowongan dengan jenis/level tidak diketahui harus tetap tampil di tab Rekomendasi bila skornya memenuhi threshold pengguna, dengan badge **"Level tidak diketahui"** bila level tidak diketahui dan/atau badge **"Jenis tidak diketahui"** bila jenis tidak diketahui (keduanya tampil bila keduanya tidak diketahui); skor tidak boleh diubah. Notifikasi mengikuti FR-NOTIF-02. | MVP | — |
| FR-LIST-08 | Lowongan kurang relevan harus dapat dilihat di tab Semua. | MVP | — |
| FR-LIST-09 | Lowongan tanpa skor harus diurutkan di bawah lowongan berskor. | MVP | — |
| FR-LIST-10 | Di tab Semua, state pipeline dan kondisi khusus harus tampil sebagai badge dengan label grup: **Antre**, **Gagal ambil detail**, **Gagal analisis**, **Perlu analisis ulang**, **Tidak dapat dinilai**, **Ter-exclude**; serta kondisi **Validitas tidak diketahui**, **Duplikat** (Ditunda), **Multi-posisi**, **Level tidak diketahui**, **Jenis tidak diketahui**, **Profil versi lama**, **Prompt/model versi lama**, **Profil belum lengkap**, **Dianalisis terlambat**, **Skor dibatasi peran**. State mentah dan alasan hanya tampil di halaman detail. Lowongan "bukan lowongan" harus disembunyikan. | MVP | — |
| FR-LIST-11 | Satu filter **"Status pemrosesan"** harus memakai grup FR-LIST-10; pemetaan state mentah ke grup harus ditampilkan di halaman detail. | MVP | — |
| FR-LIST-12 | Duplikat harus disembunyikan default sehingga hanya primary tampil; filter "Tampilkan duplikat" menampilkan semuanya; detail duplikat menampilkan "duplikat dari". Bergantung pada dedupe lanjutan (FR-JOB-16). | Ditunda | — |
| FR-LIST-13 | Lowongan berstatus `tidak diketahui` harus tetap tampil di tab Semua dengan badge dan alasan, dan tidak boleh masuk Rekomendasi atau notifikasi. | MVP | — |
| FR-LIST-14 | Status **sudah dilihat** harus diberikan otomatis saat halaman detail di aplikasi dibuka (membuka lowongan dari tautan email individual tidak menandainya karena tautan itu menuju situs sumber; ini batasan yang diterima); lowongan yang belum pernah dibuka berstatus **baru**. Tidak ada tombol "Abaikan" atau "Skor ini keliru" di MVP. | MVP | — |

#### 3.1.3 Detail lowongan (DETAIL)

| ID | Requirement | Prio | Cfg |
|---|---|---|---|
| FR-DETAIL-01 | **Header** harus selalu terlihat dan memuat: posisi, perusahaan, lokasi, sistem kerja, jenis lowongan, deadline, status lowongan. | MVP | — |
| FR-DETAIL-02 | **Ringkasan kecocokan** harus selalu terlihat dan memuat: Match Score mentah dan skor setelah cap peran, kategori, confidence level bila berskor, alasan bila `tidak_dapat_dinilai`, dan peringatan batas umur bila ada. Bila cap peran aktif, tampil badge **"Skor dibatasi peran"**. | MVP | — |
| FR-DETAIL-03 | **Reasoning** (penjelasan singkat mengapa lowongan direkomendasikan atau tidak) harus selalu terlihat. | MVP | — |
| FR-DETAIL-04 | **Persyaratan** harus dipisah wajib vs nilai tambah; tiap item ditandai terpenuhi / sebagian / belum / tidak jelas beserta evidence dari profil. Bagian ini collapsible dan terbuka default. | MVP | — |
| FR-DETAIL-05 | **Skill gap** harus tersedia sebagai bagian collapsible. | MVP | — |
| FR-DETAIL-06 | **Deskripsi asli lowongan** dan tombol ke URL detail asli harus tersedia sebagai bagian collapsible. Isi ditampilkan sebagai teks biasa (NFR-SEC-16). | MVP | — |
| FR-DETAIL-07 | Detail harus menampilkan dasar penilaian: hash teks lowongan, versi profil, versi prompt/model, versi aturan, tanggal analisis, **dua tanggal acuan berlabel**: `duration_reference_date` (tanggal analisis, dasar durasi pengalaman, FR-AI-28) dan `age_reference_date` (`published_at` bila ada, selain itu tanggal analisis, dasar perhitungan umur, FR-AI-11), serta badge **"Profil versi lama"** atau **"Prompt/model versi lama"** bila berlaku. | MVP | — |
| FR-DETAIL-08 | Detail harus menampilkan `first_seen` (saat detail berhasil di-fetch). `first_seen_listing` disimpan internal untuk audit/backlog. | MVP | — |
| FR-DETAIL-09 | Gerbang keras yang gagal harus ditampilkan sebagai alasan tidak eligible, dengan kutipan teks lowongan asli. | MVP | — |
| FR-DETAIL-10 | Detail harus menampilkan state pipeline, `tahap_gagal` (ekstraksi/analisis), alasan, jumlah attempt, dan next retry. Tombol **"Coba lagi"** harus tersedia untuk `detail_gagal`/`analisis_gagal`, dan disabled dengan alasan bila kuota habis, jeda biaya, LLM berhenti (FR-LLM-14), sumber nonaktif, atau lowongan kedaluwarsa. Retry manual maksimal 3 per hari per lowongan; hitungan dipakai bersama untuk kedua state dan direset pada pergantian hari WIB. Retry manual tidak mereset hitungan kegagalan validasi dan memberi satu percobaan tambahan; bila gagal lagi lowongan kembali ke `analisis_gagal` (FR-COLLECT-19). Retry `analisis_gagal` memakai aturan prefilter/gerbang sebelum analisis: bila kini gagal, lowongan menjadi `dikecualikan`. | MVP | T |
| FR-DETAIL-11 | Detail harus menampilkan badge multi-posisi, dan kutipan evidence harus memakai ID entri buram yang dipetakan ke entri profil. Bila lowongan adalah duplikat, tampil "duplikat dari" (Ditunda). | MVP | — |
| FR-DETAIL-12 | Lowongan `tidak diketahui` harus menampilkan alasan (soft-404/sumber tidak aktif), tidak masuk Rekomendasi/notifikasi, dan notifikasi yang sudah terkirim tidak boleh ditarik. | MVP | — |

#### 3.1.4 Data lowongan (JOB)

| ID | Requirement | Prio | Cfg |
|---|---|---|---|
| FR-JOB-01 | Data lowongan harus mencakup: perusahaan, posisi, jenis lowongan, **level** (enum resmi: Entry, Junior, Mid, Senior, Tidak diketahui; kode internal `entry`, `junior`, `mid`, `senior`, `tidak_diketahui`), lokasi (boleh multi-nilai; teks asli dan wilayah ternormalisasi), sistem kerja (onsite/hybrid/remote), deskripsi (teks halaman bersih dari collector), kualifikasi (daftar teks `persyaratan[].teks`), rentang gaji (`salary_text`), tanggal publikasi, deadline, `first_seen`, `first_seen_listing`, `last_verified_at`, URL detail asli, URL halaman career sumber, status (aktif/kedaluwarsa/tidak diketahui), `unknown_reason`, hash konten, state pipeline, versi analisis, **bidang** (`fields`, array kode bidang, FR-JOB-17), penanda multi-posisi, serta penanda duplikat. Penanda duplikat harus disiapkan tetapi baru dipakai setelah dedupe lanjutan (FR-JOB-16). | MVP | — |
| FR-JOB-02 | Jenis lowongan harus bernilai salah satu: Internship, Program Pelatihan, Fresh Graduate, Junior/Entry-level, Lainnya, atau Tidak diketahui. **Program Pelatihan** adalah program pengembangan terstruktur berjangka waktu untuk lulusan baru atau early-career yang biasanya berujung penempatan sebagai officer atau staf tetap; nama program berbeda antar perusahaan (mis. Management Trainee/MT, Management Development Program/MDP, Officer Development Program/ODP, Graduate Trainee Program/GTP) dan bukan kursus atau magang. Jenis lowongan bernilai tunggal: bila sebuah lowongan memenuhi Program Pelatihan dan Fresh Graduate sekaligus, yang dipakai adalah **Program Pelatihan** (lebih spesifik; Fresh Graduate adalah audiens, bukan bentuk lowongan). Syarat khusus lulusan baru tetap dicek lewat gerbang tahun lulus (FR-AI-12). Label di UI "Program Pelatihan"; kode internal `program_pelatihan`. **Level lowongan** terpisah dari jenis dan bernilai salah satu: **Entry, Junior, Mid, Senior, Tidak diketahui** (kode internal `entry`, `junior`, `mid`, `senior`, `tidak_diketahui`); label "Tidak diketahui" seragam dengan FR-JOB-06. | MVP | — |
| FR-JOB-03 | Semua field selain perusahaan, judul posisi, dan **URL detail asli** boleh bernilai "Tidak diketahui". "URL sumber" berarti URL detail lowongan asli; URL halaman career disimpan terpisah dan boleh tidak diketahui. Lowongan yang tidak memiliki salah satu dari tiga field minimal itu tidak boleh disimpan. | MVP | — |
| FR-JOB-04 | Lowongan tanpa deadline harus tetap ditampilkan dengan label **Deadline Tidak Diketahui**. | MVP | — |
| FR-JOB-05 | Backend boleh menyimpulkan jenis lowongan dari kata kunci di judul secara deterministik (mis. "Intern" dan nama program pelatihan). Kata kunci Program Pelatihan dimuat dari daftar kata kunci berversi di database yang diedit di web (FR-SETTINGS-10; bukan hardcode); setiap item punya mode pencocokan: **frasa** atau **singkatan kapital**. Mode frasa: frasa panjang cocok di judul tanpa membedakan huruf besar-kecil (mis. *management trainee*, *management development program*, *officer development program*, *graduate trainee*, *graduate program*, *leadership development program*). Mode singkatan kapital: singkatan hanya cocok sebagai kata utuh berhuruf kapital dan hanya di judul (mis. MT, MDP, ODP, GTP). UI menawarkan pilihan mode dengan inferensi awal: token tunggal pendek berhuruf kapital → singkatan kapital, selain itu frasa; backend selalu memakai mode yang tersimpan. Kata "trainee" sendirian bukan kata kunci karena terlalu luas (mis. "Sales Trainee" belum tentu program terstruktur); untuk judul tanpa kata kunci, jenis ditentukan ekstraksi AI. Mengubah daftar ini hanya memicu penentuan ulang jenis oleh backend tanpa LLM dan evaluasi ulang prefilter (FR-AI-15), tidak memicu ekstraksi ulang. Tanpa petunjuk, nilainya tetap Tidak diketahui. | MVP | D |
| FR-JOB-06 | Label "Tidak diketahui" harus seragam di seluruh UI web dan email notifikasi. | MVP | — |
| FR-JOB-07 | Semua lowongan yang berhasil dikumpulkan harus disimpan, termasuk yang kurang relevan. | MVP | — |
| FR-JOB-08 | Status dan validitas lowongan harus diperbarui berkala sesuai FR-COLLECT-10. | MVP | — |
| FR-JOB-09 | Wilayah ternormalisasi harus diisi tahap ekstraksi AI dari **daftar acuan wilayah** (FR-SETTINGS-10). Nilai "Lainnya" dan "Tidak diketahui" harus selalu tersedia. Preset contoh: Jakarta Pusat/Utara/Barat/Selatan/Timur, Jakarta (tidak spesifik), Bogor, Depok, Tangerang, Tangerang Selatan, Bekasi, Luar Jabodetabek. Remote bukan nilai wilayah karena sudah menjadi sistem kerja. | MVP | D |
| FR-JOB-10 | Status lowongan ditetapkan berurutan saat detail baru berhasil di-fetch: (1) bila deadline diketahui dan tanggal deadline < hari ini WIB → `kedaluwarsa`; (2) selain itu, bila soft-404 pertama terdeteksi → `tidak diketahui`; (3) selain itu → `aktif`. Lowongan dengan deadline hari ini tetap `aktif` sampai 23:59 WIB (FR-JOB-11). Status `tidak diketahui` hanya boleh dipakai untuk (i) soft-404 dicurigai atau (ii) sumber Nonaktif/Bermasalah tanpa verifikasi lebih dari 14 hari; aturan (1) dan (2) adalah pengecualian eksplisit atas aturan "lowongan baru dari sumber Aktif berstatus aktif". Lowongan tetap disimpan (FR-JOB-07); lowongan aktif yang belum dicek ulang karena cap 20 per run tetap aktif. | MVP | T |
| FR-JOB-11 | Deadline lewat harus dihitung pada akhir hari WIB: lowongan tetap aktif sampai 23:59 WIB pada tanggal deadline. Bila deadline dan sinyal soft-404/absence bersamaan, deadline berlaku lebih dulu. | MVP | T |
| FR-JOB-12 | Status `tidak diketahui` tidak boleh masuk Rekomendasi/notifikasi, tetap tampil di tab Semua dengan badge dan alasan, dan **tidak menjeda** jendela kandidat (waktu tetap berjalan). Lowongan yang sudah dinotifikasi lalu menjadi `tidak diketahui` tidak ditarik (email yang sudah terkirim tidak dibatalkan); di web pindah ke tab Semua dengan badge. | MVP | — |
| FR-JOB-13 | Primary adalah lowongan yang masih aktif; duplikat disembunyikan default; saat primary kedaluwarsa, duplikat dipromosikan dan mewarisi riwayat notifikasi primary. Di MVP hanya dedupe URL terkanonikalisasi (FR-COLLECT-02) yang berlaku; aturan ini berlaku setelah dedupe lanjutan aktif. | Ditunda | — |
| FR-JOB-14 | `first_seen` harus dicatat saat detail berhasil di-fetch, bukan saat link pertama ditemukan. Jendela notifikasi memakai `first_seen` dan dihitung sebagai waktu efektif per lowongan (FR-NOTIF-11). | MVP | — |
| FR-JOB-15 | Halaman multi-posisi tidak boleh dipecah di MVP: satu lowongan dengan badge **"Multi-posisi"**. Nilai peran menjadi ambigu; dampaknya pada confidence diatur di FR-AI-16. | MVP | T |
| FR-JOB-16 | Dedupe sekunder harus memakai `company + title + location + hash(description)` dalam jendela 30 hari. Duplikat tetap disimpan dengan referensi ke primary; hanya primary yang dinotifikasi. Bila primary kedaluwarsa, duplikat aktif dipromosikan. | Ditunda | T |
| FR-JOB-17 | **Bidang** lowongan (`fields`, array kode bidang) harus diisi tahap ekstraksi AI (tanpa profil) dengan memilih satu atau lebih dari **daftar acuan bidang** (FR-SETTINGS-10); nilai "Tidak jelas" harus selalu tersedia. Bidang dipakai prefilter (FR-AI-15) dan boleh menjadi filter daftar. | MVP | D |

#### 3.1.5 Profil kandidat (PROFILE)

| ID | Requirement | Prio | Cfg |
|---|---|---|---|
| FR-PROFILE-01 | Profil harus diinput manual lewat **form terstruktur**; upload CV PDF tidak didukung. | MVP | — |
| FR-PROFILE-02 | Profil harus terdiri dari 9 kelompok: (1) pengalaman kerja — perusahaan, posisi, bulan-tahun mulai/selesai, jenis entri (kerja/magang), deskripsi, teknologi; (2) pendidikan — institusi, jenjang, jurusan dari dropdown (daftar acuan jurusan) atau "Lainnya", status studi, tahun lulus aktual/estimasi, IPK terakhir dan skala; (3) hard skills; (4) soft skills; (5) pengalaman proyek dan portofolio; (6) sertifikasi dan toggle "tidak punya"; (7) preferensi pekerjaan — daftar nilai yang diterima untuk sistem kerja, wilayah (dari daftar acuan wilayah), jenis lowongan, serta gaji hanya sebagai flag; (8) target posisi karier dan **bidang target** (satu atau lebih dari daftar acuan bidang; boleh kosong = tanpa prefilter bidang); (9) data dasar — tahun lahir (terisi/belum diisi) dan kota/wilayah domisili. Setiap entri pengalaman/proyek harus memiliki ID buram yang stabil. Pilihan jenis lowongan pada preferensi memuat enum FR-JOB-02, dengan keterangan singkat untuk Program Pelatihan. Tidak ada field `fresh_graduate`. | MVP | — |
| FR-PROFILE-03 | **Field inti** adalah field payload LLM: skill, pengalaman, proyek, pendidikan, sertifikasi, target posisi. Perubahan field inti harus memicu satu gelombang re-analysis lewat job idempoten dengan kunci debounce tetap (bukan per hash); job membaca profil terbaru dan menandai hanya analisis yang versinya usang (aman untuk A→B→A), dan re-analysis tidak mengulang ekstraksi. **Perubahan karena waktu** (durasi entri berjalan, total pengalaman) tidak boleh memicu re-analysis; backend memakai tanggal acuan tersimpan. **Edit field di luar hash tidak memicu LLM tetapi memicu hitung ulang backend dua arah:** (a) tahun lahir → gerbang umur; (b) IPK dan tahun lulus → gerbang IPK/tahun lulus, dihitung ulang dari `gate_type`/`gate_value` tersimpan per lowongan; (c) preferensi dan bidang target → evaluasi ulang prefilter/eligibility; (d) tanggal entri pengalaman → total pengalaman untuk prefilter (FR-AI-15). Saat kini gagal prefilter/gerbang, lowongan `dianalisis`, `menunggu_analisis`, atau `perlu_analisis_ulang` menjadi `dikecualikan`; saat lolos lagi, lowongan kembali sesuai kondisinya: `tidak_dapat_dinilai` bila `not_assessable_reason` berlaku, `perlu_analisis_ulang` bila ada analisis versi lama, `dianalisis` bila analisis current cocok versi, atau `menunggu_analisis` bila belum ada analisis. Prefilter/gerbang dicek tepat sebelum setiap analisis, termasuk retry `analisis_gagal`. Domisili tidak memicu apa pun. Skor yang sudah tersimpan tidak boleh berubah diam-diam: lama pengalaman di skor lama baru diperbarui pada re-analysis berikutnya. | MVP | — |
| FR-PROFILE-04 | Pengalaman kerja dan proyek cukup berisi deskripsi pekerjaan dan teknologi tanpa detail internal yang tidak perlu. Form harus memberi petunjuk agar teks bebas tidak memuat nama perusahaan, kontak, atau data pribadi, karena teks itu dikirim ke LLM. Form juga harus memberi petunjuk bahwa pengalaman mengikuti program pelatihan (mis. MT, MDP, ODP) yang berstatus karyawan dicatat sebagai jenis entri "kerja", bukan "magang". | MVP | — |
| FR-PROFILE-05 | Preferensi pekerjaan harus menyediakan opsi **"Tidak ada preferensi"** per dimensi (sistem kerja, wilayah, jenis lowongan) yang dihitung sebagai terisi dan berarti dimensi itu tidak menyaring (semua nilai lolos). Dimensi yang kosong/belum diisi berbeda dari "Tidak ada preferensi" dan tetap membuat profil belum lengkap (FR-PROFILE-06). | MVP | — |
| FR-PROFILE-06 | Profil dianggap **lengkap** bila: pendidikan ≥1, hard skill ≥1, target posisi terisi, preferensi pekerjaan terisi (ketiga dimensi sistem kerja, wilayah, dan jenis lowongan terisi nilai atau "Tidak ada preferensi"), dan minimal satu dari pengalaman kerja/proyek. Soft skill, sertifikasi, tahun lahir, dan domisili tidak memblokir; dimensi preferensi yang kosong tetap membuat profil belum lengkap. | MVP | — |
| FR-PROFILE-07 | Bila profil tidak lengkap, matching/analisis baru dan notifikasi harus dijeda; skor lama tetap tampil dengan badge **"Profil belum lengkap"**; daftar menampilkan banner. Profil yang **belum pernah lengkap** tidak boleh memulai notifikasi (mute); lowongan yang `first_seen`-nya sebelum `ever_complete_at` bukan kandidat notifikasi. Profil yang pernah lengkap lalu tidak lengkap hanya **dijeda**: lowongan yang `first_seen`-nya sebelum jeda tetap kandidat setelah profil lengkap kembali, dengan jendela dihitung per lowongan (FR-NOTIF-11). Lowongan yang `first_seen`-nya jatuh **saat** profil tidak lengkap tidak dinotifikasi dan hanya tampil di web (FR-NOTIF-08). Bila jeda lebih dari 24 jam, satu pesan operasional (email) harus dikirim. | MVP | T |
| FR-PROFILE-08 | Form harus memberi peringatan sebelum simpan bila perubahan membuat profil tidak lengkap. Saat profil lengkap kembali, satu gelombang re-analysis harus dijalankan lewat job idempoten dengan kunci debounce tetap; job membaca profil terbaru dan hanya menandai analisis yang versinya usang, sehingga lengkap-kembali dengan hash sama tetap memicu gelombang. | MVP | — |
| FR-PROFILE-09 | Profil harus menyimpan versi/hash. **Hash profil-LLM** dihitung atas payload minim dan stabil: skill; pengalaman (ID buram, posisi, deskripsi, teknologi); proyek (ID buram, deskripsi, teknologi); pendidikan (jenjang, jurusan kanonik, status studi); sertifikasi (nama, issuer); target posisi. **Tidak termasuk hash:** tahun lahir, domisili, preferensi, bidang target, gerbang, IPK, institusi, tahun lulus, tanggal, nama perusahaan, durasi, total pengalaman. Hash sama berarti versi tidak naik; perubahan karena waktu tidak menaikkan versi. | MVP | — |
| FR-PROFILE-10 | Magang dihitung dalam total pengalaman; proyek tidak. Durasi entri kerja yang periodenya overlap harus digabung backend sebelum dijumlah agar tidak dihitung ganda. Rincian entri yang dihitung harus tampil di evidence. | MVP | — |
| FR-PROFILE-11 | Tidak ada field `fresh_graduate`. Jenis lowongan ditangani prefilter; gerbang tahun lulus dicek backend. Requirement "fresh graduate" tanpa batas tahun tidak dinilai dan dicatat sebagai batasan MVP. | MVP | T |
| FR-PROFILE-12 | ID entri buram harus stabil: tidak berubah saat entri diurutkan ulang atau diedit, agar hash dan kutipan evidence lama tidak rusak. | MVP | — |
| FR-PROFILE-13 | Jurusan "Lainnya" adalah free text non-kanonik; tidak memenuhi gerbang jurusan sehingga gerbang menjadi "tidak dapat diverifikasi". Prefilter harus memperlakukannya sebagai area abu-abu (lolos). | MVP | — |

#### 3.1.6 Pengaturan (SETTINGS)

| ID | Requirement | Prio | Cfg |
|---|---|---|---|
| FR-SETTINGS-01 | Halaman Pengaturan harus terpisah dari Profil. | MVP | — |
| FR-SETTINGS-02 | Halaman Pengaturan harus dibagi menjadi bagian: **Notifikasi** (threshold, jam digest, jumlah item digest N, plafon email harian dan cadangan operasional, status notifikasi lowongan, status turunan notifikasi operasional, beserta status kanal), **Email** (SMTP, alamat pengirim dan penerima, email uji), **LLM** (profil, Tes koneksi, evaluasi, profil aktif per slot), **Daftar acuan** (bidang, wilayah, jurusan, sertifikasi, kata kunci Program Pelatihan), **Penilaian** (aturan lanjutan), **Operasional** (crawl, kuota dan biaya), dan **Akun**. Struktur tampilan: FR-SETTINGS-16. | MVP | — |
| FR-SETTINGS-03 | Threshold notifikasi harus dapat dikonfigurasi dengan rentang 65–100 dan default 65. Threshold dievaluasi saat pengiriman, bukan saat analisis. | MVP | M |
| FR-SETTINGS-04 | Jam digest harus dapat diubah di web dalam format `HH:MM` WIB dengan rentang 00:00–23:59. Default: sekali sehari pukul 08:00 WIB. | MVP | M |
| FR-SETTINGS-05 | Perubahan threshold, jam digest, dan setelan operasional tidak boleh memicu analisis ulang oleh LLM. Perubahan threshold hanya mengevaluasi ulang eligibility/notifikasi tanpa LLM; yang sudah terkirim tidak dikirim ulang, dan kandidat pending dievaluasi dengan threshold saat kirim. Dampak kelompok lain: daftar acuan (FR-SETTINGS-10) dan penilaian lanjutan (FR-SETTINGS-14). | MVP | — |
| FR-SETTINGS-06 | Default seluruh pengaturan (FR-SETTINGS-14) berada di kode dan hanya nilai yang diubah pemilik disimpan di database; validasi dilakukan saat simpan, bukan saat start. Aplikasi harus dapat start dalam keadaan belum dikonfigurasi (mis. belum ada profil LLM atau email): banner menampilkan bagian yang belum lengkap, dan analisis serta notifikasi yang bergantung padanya mati sampai kelompoknya terisi dan lolos syarat kelompoknya: LLM teruji lewat Tes koneksi (`last_test_ok`), sedangkan email valid saat simpan (format dan aturan alamat, bukan uji kredensial SMTP). Hanya kredensial infrastruktur yang tetap di konfigurasi lingkungan server (di luar web): kredensial database, kunci aplikasi, domain, kredensial penyimpanan backup, kunci publik enkripsi backup, dan saklar alamat lokal (default mati). | MVP | — |
| FR-SETTINGS-07 | Perubahan aturan penilaian harus dilakukan lewat bagian Penilaian (FR-SETTINGS-14) dan dihitung ulang backend berdasarkan hash config tanpa LLM. | MVP | — |
| FR-SETTINGS-08 | Status `job_notifications` harus **diturunkan** dan bukan toggle bebas. Nilai efektif = release gate lulus ∧ tidak ada pause kualitas ∧ profil lengkap ∧ kanal email terkonfigurasi ∧ kanal email tidak dijeda (FR-NOTIF-14, FR-NOTIF-18). **Jeda biaya bukan syarat:** saat biaya habis hanya panggilan LLM operasional yang berhenti (NFR-COST-06); lowongan yang sudah selesai dianalisis tetap dinotifikasi. Jeda kanal email mematikan notifikasi lowongan tanpa menghentikan analisis; kandidat tetap memakai jendela kandidatnya dan dapat kedaluwarsa tanpa terkirim. Banner harus menampilkan status dan alasan bila mati. | MVP | — |
| FR-SETTINGS-09 | `notifications.operational` adalah status turunan, bukan toggle manual: aktif otomatis begitu kanal email terkonfigurasi (FR-NOTIF-18) dan tidak sedang dijeda (FR-NOTIF-14); boleh aktif sebelum M7. Status dan alasannya ditampilkan di halaman Pengaturan. Bila belum aktif, pesan operasional masuk banner web dan log. | MVP | — |
| FR-SETTINGS-10 | **Daftar acuan** (bidang beserta relasi terkait, wilayah, jurusan, sertifikasi gerbang) dan kata kunci Program Pelatihan (FR-JOB-05) harus berada di database dengan nilai default dari kode (preset IT/SI dan Jabodetabek, berlabel "contoh"), diedit lewat halaman web (FR-SETTINGS-11), dan berversi. Nilai yang sudah dipakai profil atau lowongan tidak dapat dihapus, hanya diarsipkan; kode nilai stabil. Perubahan diterapkan lewat tombol **Terapkan** (bukan simpan per baris) dengan pratinjau dampak: jumlah lowongan yang akan diekstrak ulang dan perkiraan biaya. Setiap Terapkan harus menghasilkan versi daftar baru yang append-only (jenis daftar, nomor versi, snapshot, hash); versi aktif ditunjuk oleh penanda versi yang dipakai ekstraksi, analisis, dan prefilter. Ekstraksi dan analisis mencatat versi + hash daftar, dan prefilter menerima konfigurasi daftar acuan aktif (bidang target, relasi kode bidang, versi daftar) sehingga relasi bidang tidak di-hardcode dan analisis lama dapat direproduksi. Menerapkan perubahan daftar yang dipakai ekstraksi (bidang, wilayah, jurusan, sertifikasi) memicu satu gelombang ekstraksi ulang prioritas terendah dan evaluasi ulang prefilter/gerbang, tunduk anggaran, dan **tidak mematikan notifikasi**: versi daftar dicatat di analisis dan evaluasi sebagai informasi, bukan syarat kecocokan release gate. Kata kunci Program Pelatihan hanya memicu penentuan ulang jenis oleh backend (FR-JOB-05). Impor YAML menulis ke draf dan baru berlaku setelah Terapkan. Isi dropdown Profil mengambil dari daftar ini. | MVP | D |
| FR-SETTINGS-11 | Sistem harus menyediakan halaman web "Daftar acuan" (bagian pada Pengaturan, terpisah dari Profil) dengan tab per daftar dan tab kata kunci Program Pelatihan, mencakup tambah, ubah, arsip, pilihan mode pencocokan per kata kunci dengan inferensi awal (FR-JOB-05), dan tombol Terapkan dengan pratinjau dampak (FR-SETTINGS-10), serta **impor dan ekspor berkas YAML** untuk berbagi preset antar pengguna. **Skema YAML:** satu berkas hanya untuk satu `list_kind` (`bidang`, `wilayah`, `jurusan`, `sertifikasi`, atau `kata_kunci_program_pelatihan`) dengan kunci tingkat atas tepat `version` (bilangan bulat bernilai 1), `list_kind`, dan `items` (daftar objek). Setiap item wajib memiliki `code` (string tidak kosong, unik dalam berkas) dan `label` (string tidak kosong); khusus `kata_kunci_program_pelatihan` wajib `match_mode` (`phrase_ci` atau `abbrev_upper`), dan khusus `bidang` boleh memuat `related_codes` (daftar `code` yang harus ada di berkas yang sama). Field opsional dengan nilai default: `aliases` (daftar string, default kosong), `related_codes` (hanya `bidang`, default kosong), `is_archived` (boolean, default `false`), `is_example` (boolean, default `false`), dan `sort_order` (bilangan bulat, default 0); kunci asing ditolak. **Keamanan dan validasi:** ukuran berkas maksimal 256 KB; parser YAML aman tanpa tag/kustom objek yang dapat mengeksekusi kode atau membentuk objek, tanpa dokumen ganda, dan menolak anchor/alias ekspansif; tipe dan nilai divalidasi; **satu item tidak valid menolak seluruh berkas** tanpa mengubah draf, dengan pesan yang menyebut baris/item dan field yang salah. Impor hanya menulis ke draf (belum berlaku) dan baru berlaku setelah **Terapkan**; ekspor dan preset bawaan memakai skema yang sama dan tidak memuat data di luar daftar. Paket preset per negara/bidang tetap Ditunda (§3.5.2). | MVP | — |
| FR-SETTINGS-12 | **Kartu Setup dan banner.** Halaman utama harus menampilkan kartu "Setup" berisi lima langkah dengan status belum/terisi/teruji; status "teruji" hanya untuk penyedia LLM (lewat Tes koneksi yang menyimpan `last_test_ok`), sedangkan langkah email maksimal berstatus "terisi" karena validasi saat simpan hanya memeriksa format dan aturan alamat, bukan kredensial SMTP. Pada langkah email ditampilkan petunjuk "disarankan kirim email uji". Langkah lainnya adalah profil, sumber pertama, dan evaluasi kualitas (release gate). Prasyarat ditampilkan (mis. "notifikasi lowongan butuh email terkonfigurasi dan profil lengkap"). Langkah dapat dikerjakan dalam urutan apa pun, tidak ada wizard wajib, dan kartu hilang setelah semuanya selesai. Bagian yang belum dikonfigurasi juga tampil sebagai banner (NFR-UX-06) dengan tautan ke bagiannya. | MVP | — |
| FR-SETTINGS-13 | **Pengaman rahasia.** (a) Rahasia (kunci LLM, kredensial SMTP) harus disimpan terenkripsi di database, bukan plaintext; (b) write-only: setelah disimpan hanya tampil sebagai "terisi"; (c) mengubah base URL LLM, host atau port SMTP, kunci atau kredensial, atau alamat penerima memerlukan konfirmasi password (kesalahan password pada konfirmasi dibatasi lajunya secara terpisah dari login, mengikuti pola FR-AUTH-09), dan mengganti base URL atau host/port SMTP mewajibkan kunci atau kredensial diinput ulang (nilai lama dihapus); (d) alamat lokal/internal hanya boleh diizinkan bila diaktifkan eksplisit lewat konfigurasi lingkungan server di luar web (default tidak aktif; FR-LLM-04, NFR-SEC-18); (e) komponen pengumpul tidak boleh dapat membaca rahasia, tabel `settings`, atau `reference_items`; nilai pengaturan dan daftar acuan yang dibutuhkannya diteruskan lewat payload job oleh komponen yang berhak membaca pengaturan (FR-COLLECT-18). Rahasia tidak boleh masuk log (NFR-SEC-10). Tes koneksi LLM dan email dijalankan di latar belakang; web hanya menyimpan dan tidak pernah membaca kembali rahasia. | MVP | — |
| FR-SETTINGS-14 | **Tingkat pengaturan.** (**M**) Setelan operasional, bebas diedit dan tidak memengaruhi release gate: frekuensi cek crawl (default 6 jam, rentang 1–24 jam), kuota AI harian `ai_daily_cap` (default 100, rentang 1–100), target dan cap biaya (masing-masing rentang 0,01–1000,00 USD/bulan, target ≤ cap) beserta ambang peringatan (default 80% dari cap, rentang 1–99, harus <100), harga model, jam digest (`HH:MM` WIB, 00:00–23:59), N digest (default 10, rentang 1–50), threshold notifikasi (65–100), batas email individual per run (default 10, rentang 1–10, hanya dapat diturunkan dari default), plafon harian email (wajib, default 100, rentang 1–1000) dan cadangan operasional (default 10, rentang 1 sampai plafon−1, harus < plafon), serta parameter pemanggilan per profil LLM (FR-LLM-06–09). (**S**) Penilaian lanjutan, diedit dengan peringatan dan terikat release gate: bobot kategori dan kepentingan, batas kategori, nilai cap peran, ambang coverage dan confidence, angka prefilter pengalaman, dan batas item atomik; UI memvalidasi relasi antarnilai (mis. cap harus lebih kecil dari batas kategori, FR-AI-05). Mengubahnya menaikkan versi aturan penilaian, menghitung ulang skor tanpa LLM, dan mematikan notifikasi lowongan sampai evaluasi lulus. (**D**) Daftar acuan dan kata kunci Program Pelatihan (FR-SETTINGS-10). (**T**) Tetap di kode dan tidak tampil di web: parameter keamanan (rate limit login, batas redirect, aturan anti-SSRF, kebijakan password), kesopanan terhadap situs (jeda per domain, paralelisme, robots.txt, timeout), retensi data, retry dan circuit breaker LLM, masa berlaku kunci, batas respons, target evaluasi, time-box, ambang runtime monitor, jumlah kasus injeksi, rubrik dan skema keluaran, batas crawl, aturan kedaluwarsa, jendela kandidat, backlog guard, batas retry manual, daftar pemicu render, durasi maksimum run evaluasi, margin kapasitas, dan ambang indikator kapasitas (3 hari berturut-turut, 10%, jendela 7 hari, minimal 20 lowongan). Mengubah tingkat T berarti mengubah kode dan men-deploy versi baru, sehingga tercatat di riwayat perubahan kode. | MVP | — |
| FR-SETTINGS-15 | **Versi dan default.** Setiap perubahan pengaturan menghasilkan versi baru yang disimpan append-only agar analisis dan evaluasi lama tetap dapat direproduksi (NFR-AI-04); tidak ada tampilan riwayat perubahan di web. Tiap pengaturan harus dapat dikembalikan ke default lewat aksi pengembalian ke default di halaman Pengaturan; aksi itu harus menulis versi baru. Perubahan pengaturan harus berlaku untuk pekerjaan berikutnya dalam hitungan menit tanpa restart, dan jatuh tempo jadwal harus dihitung dari pengaturan Operasional. Mengembalikan aturan penilaian ke nilai yang persis sama dengan versi yang pernah tervalidasi otomatis memenuhi release gate lagi (hash sama) tanpa evaluasi ulang. | MVP | — |
| FR-SETTINGS-16 | **Struktur halaman.** Pengaturan adalah satu halaman dengan bagian (FR-SETTINGS-02): menu samping di desktop; di HP daftar bagian yang membuka satu layar per bagian (NFR-UX-01). Bilah navigasi atas tetap: Daftar, Profil, Sumber, Pengaturan, Keluar. | MVP | — |

#### 3.1.7 Sumber (SOURCE)

| ID | Requirement | Prio | Cfg |
|---|---|---|---|
| FR-SOURCE-01 | Pemilik harus dapat menambah, mengedit, menonaktifkan, dan menghapus sumber (URL career) secara manual. Sistem tidak boleh mencari URL career secara otomatis. | MVP | — |
| FR-SOURCE-02 | Daftar sumber harus menampilkan: nama perusahaan, URL career, status, waktu cek terakhir, jumlah lowongan aktif, jumlah lowongan dengan detail gagal, jumlah lowongan `tidak_dapat_dinilai` kumulatif, dan peringatan **"crawl terpotong"** bila crawl terakhir mencapai batas halaman (FR-COLLECT-07). Flag kualitas AI (normal/peringatan/auto-stop) beserta alasannya harus ditampilkan setelah monitor per sumber aktif (FR-SOURCE-18). Bila jalur render dinonaktifkan dan sumber memerlukan render, tampilkan tanda **"butuh render"** beserta alasan kegagalannya (NFR-SEC-16). | MVP (flag kualitas AI Ditunda) | — |
| FR-SOURCE-03 | Status sumber harus salah satu dari: **Belum dites, Aktif, Bermasalah, Nonaktif**. | MVP | — |
| FR-SOURCE-04 | Sumber baru harus berstatus Belum dites dan tidak boleh dijalankan penjadwal sampai lolos tes; penjadwalan sumber Aktif tunduk pada backlog guard (FR-COLLECT-18). | MVP | — |
| FR-SOURCE-05 | Tombol **"Tes sumber"** harus menjalankan satu percobaan manual sebagai job latar belakang di antrean collector dengan aturan kunci dan paralelisme FR-COLLECT-14. Sumber baru (Belum dites) yang lolos → Aktif; yang gagal → Bermasalah dengan alasan singkat. Tes yang lolos mereset hitungan percobaan dan menandai baseline untuk dipasang ulang pada crawl lengkap berikutnya, serta memindahkan lowongan `detail_gagal` milik sumber ke `menunggu_detail` (FR-COLLECT-06, FR-COLLECT-11, FR-COLLECT-12) dan menyimpan hasil terakhir. **Tes ulang pada sumber Aktif yang gagal tidak menurunkan status:** status tetap Aktif, hasil terakhir disimpan dan ditampilkan sebagai peringatan, baseline dan hitungan tidak direset, dan crawl terjadwal tetap berjalan; sumber Aktif hanya menjadi Bermasalah lewat aturan kegagalan collector (FR-COLLECT-12). Kriteria lolos: FR-COLLECT-14. | MVP | — |
| FR-SOURCE-06 | Hasil tes harus menampilkan: estimasi jumlah lowongan terbaca, jumlah kandidat sebelum/sesudah filter, link yang ditolak aturan host, PDF yang diabaikan, metode yang berhasil, dan contoh beberapa lowongan. | MVP | — |
| FR-SOURCE-07 | Tes harus berupa **pratinjau**: tidak menyimpan lowongan dan tidak memanggil LLM. Efek tes pada status, hitungan, dan hasil terakhir diatur di FR-SOURCE-05. | MVP | — |
| FR-SOURCE-08 | Tombol tes harus tetap tersedia setelah sumber aktif untuk memeriksa ulang. Tes ulang yang gagal pada sumber Aktif diperlakukan sebagai peringatan tanpa menurunkan status (FR-SOURCE-05). | MVP | — |
| FR-SOURCE-09 | Sumber bermasalah harus ditampilkan lewat filter status di halaman yang sama, tanpa halaman terpisah. | MVP | — |
| FR-SOURCE-10 | Collector terjadwal hanya boleh menjalankan sumber berstatus Aktif. | MVP | — |
| FR-SOURCE-11 | Tes dan collector harus menghormati robots.txt dan ketentuan akses serta tidak boleh melewati autentikasi atau proteksi anti-bot. robots.txt 404 dianggap boleh crawl; 5xx/timeout dianggap tidak boleh. Jalur render tunduk pada aturan yang sama. Sumber yang butuh login atau memblokir akses harus menjadi Bermasalah dengan alasan tersebut. | MVP | — |
| FR-SOURCE-12 | Tes harus memiliki indikator loading, status **antre/berjalan/selesai/gagal** di halaman Sumber, dan batas waktu 180 detik yang dihitung sejak job mulai. Bila terlampaui, hasilnya gagal dengan alasan timeout. | MVP | T |
| FR-SOURCE-13 | MVP harus memakai satu frekuensi cek global. Frekuensi per sumber ditunda. | MVP | — |
| FR-SOURCE-14 | Sumber harus memiliki field opsional **host tambahan yang diizinkan** dan **CSS selector link lowongan**. | MVP | — |
| FR-SOURCE-15 | Perubahan URL, host tambahan, atau CSS selector harus mengembalikan status ke **Belum dites** dan mengosongkan penanda aktivasi sehingga aktivasi berikutnya memicu backfill lagi; perubahan nama saja tidak. | MVP | — |
| FR-SOURCE-16 | Menghapus sumber harus menghapus lowongan miliknya setelah konfirmasi; pensiun normal memakai status Nonaktif. Data ekstraksi, requirement, analisis, hasil, state notifikasi, exclusion, crawl_runs, locks, dan hasil tes ikut terhapus. **Hitungan kuota AI harian (`ai_job_usage_days`), metadata `llm_calls`, serta outbox non-pending dipertahankan dengan `job_id` historis**; outbox individual `pending` milik lowongan sumber dihapus. `PurgeRetentionJob` menghapus outbox non-pending secara eksplisit 6 bulan setelah `created_at` dan `ai_job_usage_days` 6 bulan setelah `usage_date`; riwayat ini tidak ikut cascade hapus sumber. | MVP | — |
| FR-SOURCE-17 | Tombol **"Jalankan sekarang"** per sumber berstatus Aktif harus menjalankan pipeline penuh dengan aturan normal, dan nonaktif (dengan alasan terlihat) selama sumber terkunci atau kapasitas crawl penuh. | MVP | — |
| FR-SOURCE-18 | Monitor kualitas AI **per sumber** harus memakai jendela bergulir 20 lowongan analyzed atau 30 hari (mana yang lebih dulu), dengan minimal 5 lowongan untuk auto-stop. Auto-stop hanya menghentikan **notifikasi** sumber itu dan hanya untuk sinyal pipeline (gagal skema, gagal validasi kutipan, `analisis_gagal`); coverage rendah/ambiguitas tinggi menjadi peringatan, bukan auto-stop. Crawl dan analisis tetap berjalan. Resume lewat Tes ulang dan tindakan manual. Flag ini terpisah dari status sumber. Sebelum aktif, pengaman MVP adalah runtime monitor global (FR-AI-27). | Ditunda | T |
| FR-SOURCE-19 | Soft-404 yang dicurigai harus menandai lowongan `tidak diketahui` dengan alasan; deteksi lewat redirect ke listing/home atau frasa penutupan di dekat judul/teks utama (bukan footer), tanpa LLM. Jadwal recheck tertarget, aturan status, pengecekan ringan 14 hari, dan sumber Nonaktif/Bermasalah tanpa verifikasi lebih dari 14 hari mengikuti FR-COLLECT-10. | MVP | T |

#### 3.1.8 Pengumpulan lowongan (COLLECT)

Penemuan, filter, pengambilan detail, dan pemeliharaan status lowongan dari sumber Aktif. Rancangan modul dan alur: SDD §3.9.

| ID | Requirement | Prio | Cfg |
|---|---|---|---|
| FR-COLLECT-01 | Penemuan URL lowongan harus memakai urutan: feed sitemap/RSS bila tersedia (URL feed berakhiran `.xml`/`.rss`, direktif `Sitemap:` di robots.txt, atau `/sitemap.xml`) → heuristik link pada HTML statis (memakai CSS selector bila diisi) → render dengan peramban headless bila tidak ada kandidat. | MVP | — |
| FR-COLLECT-02 | Filter murah deterministik harus berjalan sebelum penyimpanan dan sebelum AI: host harus domain induk sumber, subdomainnya, atau host tambahan yang diizinkan; URL pagination/filter/sort dan path non-lowongan dibuang; file non-HTML (termasuk PDF) diabaikan; URL dikanonikalisasi dan dideduplikasi; parameter tracking dikenal (`utm_*`, `gclid`, `fbclid`, `msclkid`, `mc_cid`, `mc_eid`) dibuang. Dedupe URL ini adalah satu-satunya dedupe di MVP (FR-JOB-13). Pemeriksaan anti-SSRF berlaku untuk semua URL ini (NFR-SEC-15). | MVP | — |
| FR-COLLECT-03 | Link yang ditolak karena aturan host harus dilaporkan di hasil Tes sumber. | MVP | — |
| FR-COLLECT-04 | Pengecualian "bukan lowongan" harus berasal dari filter path, tanda manual di Tes sumber/halaman detail, dan hasil ekstraksi AI (FR-AI-18); disimpan per URL per sumber, tidak di-fetch atau dianalisis ulang, dan dapat dihapus dari form sumber. **Menghapus pengecualian URL** mengembalikan job yang ada berstatus `dikecualikan` beralasan `bukan_lowongan` ke antrean, termasuk job `kedaluwarsa` (state diubah, tetapi job tetap dilewati pemilih pekerjaan); job masuk `menunggu_analisis` bila ekstraksi valid dengan hash konten sama tersedia (bukan `bukan_lowongan`), `menunggu_ekstraksi` bila detail sudah ada, atau `menunggu_detail` bila detail belum ada. Bila AI masih mengembalikan `bukan_lowongan`, job kembali `dikecualikan`; tidak ada override AI. | MVP | — |
| FR-COLLECT-05 | Halaman detail harus diambil sebagai teks bersih beserta hash, bukan HTML mentah. Elemen tersembunyi, komentar HTML, dan zero-width harus dibuang dan Unicode dinormalisasi. Judul sementara diambil dari anchor/`<title>` sebelum diperbaiki ekstraksi AI. Setelah halaman diambil, backend harus membaca data terstruktur JSON-LD `JobPosting` sebelum ekstraksi AI (FR-COLLECT-21). Render dipakai bila fetch statis menghasilkan teks <300 karakter, judul tidak ditemukan, atau teks tidak memuat salah satu kata kunci pemicu render. Daftar pemicu render adalah daftar tetap di kode (tingkat T, dapat diperluas lewat kode; dicocokkan tanpa membedakan huruf besar-kecil): `deskripsi`, `kualifikasi`, `persyaratan`, `tanggung jawab`, `requirements`, `qualifications`, `responsibilities`, `job description`. **Aturan sandbox render, tanda `butuh_render`, dan kegagalan sumber yang memerlukan render: NFR-SEC-16.** Teks statis lowongan <300 karakter → `tidak_dapat_dinilai` dengan alasan `teks_pendek` tanpa panggilan LLM (FR-AI-06). | MVP | T |
| FR-COLLECT-06 | Detail harus di-fetch maksimal 3 percobaan: saat ditemukan dan dua run berikutnya. Setelah itu state `detail_gagal` dan lowongan tetap disimpan tanpa analisis AI. 404/410 saat percobaan langsung menandai kedaluwarsa dan tidak masuk `detail_gagal`. Hitungan percobaan direset saat sumber pulih lewat Tes. Lowongan `kedaluwarsa` tidak boleh dipilih pekerjaan collector/pipeline. `first_seen` dicatat saat detail berhasil di-fetch; `first_seen_listing` dicatat saat link ditemukan. | MVP | T |
| FR-COLLECT-07 | Batas per run: 20 halaman listing per sumber, 100 detail baru per sumber, anggaran total 4 jam. Mencapai batas halaman berarti crawl tidak lengkap dan sumber diberi peringatan **"crawl terpotong"** (FR-SOURCE-02). Sisa pekerjaan dibawa ke run berikutnya. **Batasan MVP:** sumber dengan lebih dari 20 halaman listing tidak pernah mencapai "crawl lengkap" (FR-COLLECT-11), sehingga kedaluwarsa lewat absence tidak berlaku; lowongannya kedaluwarsa lewat deadline atau 404/soft-404 saja. | MVP | T |
| FR-COLLECT-08 | Frekuensi cek global default 6 jam dengan rentang pengaturan 1–24 jam (pengaturan Operasional; penjadwal memeriksa jatuh tempo tiap menit), jadwal WIB dengan stagger. Maksimal 2 sumber paralel; jeda minimal 1,5 detik per domain; agen pengguna jujur; robots.txt di-cache 24 jam; timeout request 20 detik; satu retry untuk error jaringan; tanpa retry dalam run yang sama untuk 4xx (termasuk 403). Hanya frekuensi cek yang dapat diubah di web; parameter kesopanan lain bersifat tetap (FR-SETTINGS-14). **Pengecualian:** 429 dan 408/timeout pada fetch listing diperlakukan sebagai **error sementara**, bukan kegagalan sumber langsung (FR-COLLECT-12). | MVP | M |
| FR-COLLECT-09 | Crawl satu sumber harus memakai kunci per sumber yang diperbarui di setiap langkah crawl dan kedaluwarsa setelah 10 menit; kunci hanya berlaku untuk crawling dan kunci tertinggal dibersihkan saat start. Penjadwal harus melewati sumber yang di-crawl manual kurang dari 3 jam terakhir. Tombol jalankan manual nonaktif dengan alasan bila kunci aktif atau kapasitas paralel penuh. | MVP | T |
| FR-COLLECT-10 | **Kedaluwarsa:** deadline lewat (akhir hari WIB) → kedaluwarsa, dicek harian tanpa crawl. Hilang dari listing selama 3 crawl lengkap berturut-turut → kedaluwarsa (khusus sumber listing); yang muncul lagi → aktif dan hash dicek. **Recheck soft-404:** `SoftNotFoundRecheckJob` berjalan tertarget dan **independen dari jadwal crawl** (tidak menunggu frekuensi cek Operasional): fetch langsung URL lowongan untuk semua jenis sumber termasuk sitemap/RSS dalam ≤6 jam bila masih dalam jendela, atau 3 hari bila di luar; soft-404 kedua berturut-turut → kedaluwarsa, kondisi normal kembali → aktif; deteksi soft-404 mengikuti FR-SOURCE-19. Pengecekan ulang ringan (fetch statis, tanpa AI) tiap 14 hari hanya untuk lowongan aktif dari sumber normal (bukan sitemap/RSS) yang tidak punya deadline, maksimal 20 lowongan per sumber per run; 404/410 mengubah status. **Sumber Nonaktif/Bermasalah:** lowongannya tidak masuk Rekomendasi/notifikasi selama sumber tidak aktif walau status belum `tidak diketahui`, dan tetap tampil di tab Semua dengan badge sumber tidak aktif; tanpa verifikasi lebih dari 14 hari status menjadi `tidak diketahui`. Status `tidak diketahui` tidak masuk Rekomendasi/notifikasi; yang sudah dinotifikasi tidak ditarik. Lowongan `kedaluwarsa` tidak boleh dipilih pekerjaan collector/pipeline. **Jadwal recheck soft-404:** recheck dijadwalkan `now + 6 jam` bila masih dalam jendela kandidat, atau `now + 3 hari` bila sudah di luar; saat dispatch jadwal digeser atomik `+1 jam` agar tidak terkirim tiap menit. Bila fetch recheck gagal sementara, jadwalkan ulang `+6 jam` di dalam jendela atau `+3 hari` di luar tanpa mengubah status. `LightRecheckJob` berjalan 14 hari sejak `last_verified_at` atau percobaan terakhir yang dicatat, maksimal 20 lowongan per sumber per run. | MVP | T |
| FR-COLLECT-11 | **Crawl lengkap** = seluruh halaman listing berhasil diambil, tidak ada error halaman, filter normal, dan cap halaman tidak tercapai. **Penurunan drastis** = link lolos filter turun ≥50% dan minimal 3 link hilang dibanding baseline. Saat penurunan drastis terdeteksi, update kedaluwarsa harus ditahan dan lowongan baru tetap disimpan; baseline direset saat Tes lolos. | MVP | T |
| FR-COLLECT-12 | Kegagalan sumber: fetch listing diblokir (403)/error 4xx lain di luar 429 dan 408/robots menolak, 0 link, atau penurunan drastis. Dua kegagalan berturut-turut → **Bermasalah** dengan alasan terlihat dan satu pesan operasional saat transisi. **Error sementara** (429, 408, timeout, atau error jaringan setelah retry pada fetch listing) dicoba lagi di siklus berikutnya dan baru dihitung satu kegagalan setelah **4 siklus berturut-turut** yang semuanya error sementara; setelah dihitung satu kegagalan, hitungan error sementara direset. **Siklus sukses** = listing berhasil diambil, bukan penurunan drastis, dan bukan 0 link; siklus sukses mereset hitungan kegagalan dan error sementara. Penurunan drastis atau 0 link dihitung kegagalan dan tidak mereset hitungan. Aturan robots.txt (FR-SOURCE-11) tidak berubah. Pemulihan hanya lewat Tes. | MVP | T |
| FR-COLLECT-13 | Aktivasi pertama (sumber belum pernah `aktif`) memicu run backfill otomatis tanpa notifikasi; `ever_activated_at` dicatat setelah crawl listing pertama yang sukses. Bila run backfill gagal sebelum listing sukses, run berikutnya tetap backfill; setelah `ever_activated_at` terisi, aktivasi ulang memakai run normal. Semua lowongan backfill tetap disimpan dan dianalisis bertahap lewat kuota harian normal (batch API ditunda, FR-AI-21). Lowongan baru selalu didahulukan atas backfill (FR-COLLECT-20). | MVP | — |
| FR-COLLECT-14 | Tes sumber harus berjalan sebagai job latar belakang di antrean collector dengan timeout 180 detik. UI menampilkan status **antre**, **berjalan**, atau **selesai/gagal**; batas 180 detik dihitung sejak job mulai, bukan sejak antre. Kriteria hasil: 0 kandidat → gagal dengan alasan **"tidak ada lowongan terbaca"**; 1–2 kandidat → semua sampel harus berhasil; ≥3 kandidat → minimal 2 dari 3 sampel detail acak berhasil. Tes memakai satu dari 2 slot paralel sumber, mematuhi batas satu render global dan jeda per-domain, serta mengikuti kunci crawl yang sama untuk sumber yang diuji. Bila sumber yang sama sedang di-crawl, tes ditolak dengan pesan **"sumber sedang di-crawl; coba lagi setelah selesai"** tanpa menunggu antrean; bila crawl terjadwal tiba saat tes sumber yang sama berjalan, crawl ditunda ke siklus berikutnya dan tidak dihitung sebagai kegagalan. Tes sumber menerima nilai pengaturan dan daftar acuan yang dibutuhkannya lewat payload job (FR-COLLECT-18). Hasil terakhir disimpan di halaman Sumber. | MVP | T |
| FR-COLLECT-15 | State pipeline harus terpisah dari status lowongan: `menunggu_detail`, `detail_ok`, `detail_gagal`, `menunggu_ekstraksi`, `menunggu_analisis`, `dianalisis`, `tidak_dapat_dinilai`, `analisis_gagal` (setelah 3 run gagal validasi, baik ekstraksi maupun analisis), `perlu_analisis_ulang`, `dikecualikan`. `tahap_gagal` menyimpan `ekstraksi`/`analisis` tanpa menambah state; tiga kegagalan validasi ekstraksi masuk `analisis_gagal` dengan `tahap_gagal=ekstraksi`. **Auto-retry saat versi berubah:** `tahap_gagal=ekstraksi` → `menunggu_ekstraksi` bila prompt/model ekstraksi atau versi/hash daftar acuan berubah; `tahap_gagal=analisis` → `menunggu_analisis` bila prompt/model analisis atau hash aturan penilaian berubah, dan → `menunggu_ekstraksi` bila prompt/model ekstraksi atau daftar acuan berubah; bila perubahan mengenai kedua tahap, ekstraksi menang. Hitungan kegagalan validasi direset 0 **hanya** pada auto-retry karena perubahan versi, tidak pada retry manual. Retry manual maksimal 3 per hari per lowongan dan memberi satu percobaan tambahan (FR-COLLECT-19); retry `detail_gagal` tidak memakai kuota AI. **Prefilter/gerbang dicek tepat sebelum setiap analisis, termasuk retry `analisis_gagal`;** bila kini gagal, lowongan menjadi `dikecualikan` dengan alasan yang sesuai. Diagram transisi: SDD §2.5. | MVP | T |
| FR-COLLECT-16 | **Batas AI harian:** **kuota efektif** = `max(1, min(ai_daily_cap, floor(target biaya bulanan ÷ biaya rata-rata per lowongan ÷ 30)))`, dihitung dari **target (default US$10), bukan cap (default US$15)**. `ai_daily_cap` adalah pengaturan Operasional (default 100, rentang 1–100). Dengan biaya blended US$0,005 dan `ai_daily_cap` 100, kuota efektif ≈ 66/hari. Bila hasil hitung minimum 0 (mis. target US$0,01), kuota efektif ditetapkan **1** dan UI menampilkan peringatan. Bila harga model belum lengkap pada salah satu slot (FR-LLM-09), kuota efektif = `ai_daily_cap`. Target biaya, cap, `ai_daily_cap`, dan ambang peringatan berasal dari pengaturan Operasional (FR-SETTINGS-14, NFR-COST-04/06). Reset 00:00 WIB; dihitung sekali per lowongan per hari untuk tahap AI apa pun; retry validasi dan kegagalan provider tidak menambah kuota. **Prioritas antrean:** (1) lowongan baru yang boleh dinotifikasi; (2) re-analysis lowongan dalam jendela — sisa jendela terpendek dulu, yang sudah dinotifikasi paling akhir; (3) backlog belum dianalisis; (4) re-analysis di luar jendela. Re-analysis hanya untuk lowongan aktif yang belum kedaluwarsa. Dalam satu prioritas berlaku FIFO `first_seen`. Ekstraksi lowongan baru adalah prasyarat dan mengikuti prioritas lowongannya. Setiap pemakaian kuota mencatat jenis pemakaian: `new` (bukan backfill, belum pernah dianalisis, masih dalam jendela kandidat), `backfill`, `reanalysis` (sudah pernah dianalisis), atau `backlog` (belum pernah dianalisis, di luar jendela kandidat); reservasi dan urutan prioritas ada di FR-COLLECT-20. | MVP | M |
| FR-COLLECT-17 | Saat profil belum lengkap (FR-PROFILE-06), matching dan analisis harus ditunda (FR-AI-19) sedangkan ekstraksi tetap berjalan. Lowongan menumpuk sebagai `menunggu_analisis` dan daftar menampilkan banner "Profil belum lengkap". Belum pernah lengkap = mute; pernah lengkap lalu tidak lengkap = pause (FR-NOTIF-11). | MVP | — |
| FR-COLLECT-18 | **Backlog guard:** bila `menunggu_analisis` >2× kuota efektif harian, pengambilan detail baru harus dijeda (listing/expiry tetap jalan) dan banner tampil; bila >4×, aktivasi sumber baru dan run manual dijeda. Pemeriksaan backlog guard dilakukan sebelum pekerjaan collector dijadwalkan atau dijalankan oleh komponen yang berhak membaca pengaturan (worker/web), dan hasilnya diteruskan ke payload job; collector tidak membaca `settings` (FR-SETTINGS-13). Re-analysis memakai job idempoten dengan kunci debounce tetap (10 menit) dan `ShouldBeUniqueUntilProcessing`; job membaca profil terbaru dan menandai hanya analisis yang versinya usang, sehingga perubahan A→B→A atau lengkap-kembali dengan hash sama tidak tertelan. Re-analysis berjalan setelah prioritas lowongan baru. Lowongan yang dianalisis >3×24 jam **waktu efektif** sejak `first_seen` (FR-NOTIF-11) tetap di web dengan badge **"Dianalisis terlambat"** dan tidak dinotifikasi. | MVP | T |
| FR-COLLECT-19 | Retry manual `detail_gagal`/`analisis_gagal` maksimal 3 per hari per lowongan, hitungan dipakai bersama dan direset pada pergantian hari WIB, tunduk pada kuota AI dan jeda biaya; tombol disabled dengan alasan bila tidak memenuhi syarat. Retry manual tidak mereset hitungan kegagalan validasi dan memberi satu percobaan tambahan; bila gagal lagi lowongan kembali ke `analisis_gagal`. `analisis_gagal` juga di-retry otomatis sesuai aturan tahap di FR-COLLECT-15. Prefilter/gerbang dicek tepat sebelum analisis, termasuk retry `analisis_gagal`; bila gagal → `dikecualikan`. | MVP | T |
| FR-COLLECT-20 | **Backfill dan non-baru tidak boleh menghabiskan kuota lowongan baru.** Kuota AI harian selalu dipakai lowongan baru lebih dulu (prioritas 1, FR-COLLECT-16). Sistem menyisihkan `new_job_reserve = max(1, ceil(20% × kuota_efektif))`; lowongan baru boleh memakai sisa kuota termasuk reserve, sedangkan backfill, re-analysis, dan backlog hanya boleh memakai kuota bila `total_pemakaian + 1 + new_job_reserve ≤ kuota_efektif`. Reserve tidak dilepas ke backfill. Bila kuota efektif 1, hanya `new` yang berjalan (disengaja). Aktivasi beberapa sumber sekaligus atau backfill besar tidak boleh membuat lowongan baru kehilangan kuota. | MVP | T |
| FR-COLLECT-21 | **Data terstruktur JSON-LD.** Sebelum ekstraksi AI, backend harus membaca data terstruktur JSON-LD `JobPosting` (schema.org) dari halaman detail dan memakai field yang terisi valid untuk **deadline, `published_at`, lokasi, judul, dan perusahaan**; field itu dilewatkan ke LLM sebagai "sudah diketahui" atau tidak diminta ulang, sedangkan requirement, level, jenis, dan bidang tetap dari ekstraksi AI. Data terstruktur menang atas keluaran LLM untuk kelima field itu. JSON-LD diperlakukan sebagai input tidak tepercaya: teks dibersihkan seperti teks lowongan lain, tanggal harus valid (`published_at` tidak boleh di masa depan; deadline tidak boleh lebih dari 2 tahun ke depan; tingkat T), dan nama perusahaan harus cocok tanpa membedakan huruf besar-kecil dengan nama perusahaan sumber setelah normalisasi spasi; nilai yang gagal pemeriksaan diabaikan dan field diisi ekstraksi AI. Wilayah tetap dipetakan ke daftar acuan wilayah (FR-JOB-09). Adapter khusus platform ATS tetap Ditunda (§3.5.2). | MVP | T |
| FR-COLLECT-22 | **Indikator kapasitas.** Sistem harus menghitung laju lowongan baru per hari (tidak termasuk backfill) dan menampilkan peringatan kapasitas di web bila (a) rata-rata lowongan baru per hari lebih besar dari kuota efektif harian (FR-COLLECT-16) selama 3 hari berturut-turut, atau (b) persentase lowongan berbadge "Dianalisis terlambat" lebih dari 10% dalam jendela 7 hari dengan minimal 20 lowongan. Persentase memakai definisi tunggal "Dianalisis terlambat" (FR-COLLECT-18). Model kapasitas ada di §3.2.8. | MVP | T |

> **Batasan MVP pengumpulan:** PDF diabaikan; infinite scroll hanya sebatas render dan beberapa kali scroll; sitemap/RSS tidak dipakai untuk kedaluwarsa berbasis absence; sumber dengan >20 halaman listing tidak pernah mencapai crawl lengkap (FR-COLLECT-07); kualitas prefilter bidang bergantung pada klasifikasi bidang lowongan dan relasi bidang terkait di daftar acuan.

#### 3.1.9 Matching dan analisis AI (AI)

Pipeline hybrid: LLM mengekstrak requirement dan menilai status tiap requirement terhadap profil dengan kutipan; backend memvalidasi kutipan serta menghitung skor, confidence, dan eligibility. Teks lowongan adalah **input tidak tepercaya**. Rancangan inti penilaian: SDD §3.7; skema keluaran LLM: SDD §5.7.

| ID | Requirement | Prio | Cfg |
|---|---|---|---|
| FR-AI-01 | Pipeline harus berurutan: pengumpulan → pemrosesan backend → ekstraksi AI (tanpa profil) → prefilter → analisis AI (requirement terstruktur dan profil) → validasi dan matching backend (skor/confidence/eligibility) → penyimpanan → notifikasi. LLM tidak boleh mengirim angka skor akhir. | MVP | — |
| FR-AI-02 | Setiap lowongan yang dianalisis harus memiliki: Match Score mentah dan skor setelah cap peran, Match Category, Matching Evidence, Skill Gap, Requirement Classification (wajib/nilai tambah), Confidence Level bila berskor, Reasoning, status gerbang, nilai peran, versi prompt/model/profil/aturan/daftar, **dua tanggal acuan** (`duration_reference_date` dan `age_reference_date`, FR-AI-28), dan state `tidak_dapat_dinilai` bila syarat penilaian tidak terpenuhi, dengan **satu** alasan terstruktur yang mengikuti prioritas: `teks_pendek` → `tanpa_requirement` → `requirement_kurang` → `coverage_rendah`. | MVP | — |
| FR-AI-03 | Rincian per requirement harus disimpan: `requirement_id`, teks, kategori, kepentingan, `scope` (`umum`/`spesifik`), status 1/0,5/0, `job_quote`, `profile_evidence` atau ID entri buram, `is_ambiguous`, `gate_type`, `gate_value`, dan `gate_strictness` (`tegas`/`lunak`). Tahap ekstraksi mengeluarkan `is_ambiguous`, `scope`, dan `gate_strictness`; tahap analisis hanya mengeluarkan status dan bukti per requirement (tanpa `is_ambiguous`). Requirement gerbang dievaluasi untuk eligibility, tetapi dikeluarkan dari skor, coverage, dan syarat minimal 2 requirement; `nilai_peran` bukan requirement. Flag `is_ambiguous` harus keluar dari tahap ekstraksi karena coverage dihitung sebelum analisis. | MVP | — |
| FR-AI-04 | Kategori: 80–100% Sangat Cocok, 65–79% Cocok, 50–64% Cukup Cocok, <50% Kurang Cocok. Skor dibulatkan sebelum kategorisasi. | MVP | S |
| FR-AI-05 | Skor harus requirement-driven: `skor_mentah = 25 × nilai_peran + 75 × (Σ wᵢsᵢ / Σ wᵢ)`. `nilai_peran` ∈ {1; 0,5; 0}; `sᵢ` ∈ {1; 0,5; 0}; nilai 0 tetap di penyebut, requirement yang ambigu di teks lowongan keluar dari penyebut, dan requirement gerbang tidak masuk Σ (dievaluasi terpisah, FR-AI-14). `wᵢ` = kategori (skill 3, pengalaman 2, lainnya 1) × kepentingan (wajib 3, nilai tambah 1). **Cap peran:** peran 0 → skor akhir maks 49; peran 0,5 → maks 79; peran 1 → tanpa cap. Skor mentah dan akhir disimpan; cap diterapkan sebelum pembulatan/kategorisasi. Soft skill digabung menjadi satu item kategori `lainnya` dengan bobot 1 (3 bila eksplisit wajib). Maksimal ±12 item atomik; kelebihan digabung per kategori, bobot dijumlahkan, status gabungan dihitung backend sebagai rata-rata berbobot; sub-item tetap disimpan. Nilai cap harus lebih kecil dari batas kategori dan divalidasi ulang bila batas kategori berubah. | MVP | S (bobot, nilai cap, batas item atomik); T (bentuk cap, formula) |
| FR-AI-06 | Penilaian memerlukan minimal 2 requirement jelas **non-gerbang**; requirement gerbang dievaluasi untuk eligibility tetapi tidak dihitung dalam skor, coverage, maupun syarat minimal 2. Bila kurang → `tidak_dapat_dinilai` alasan `requirement_kurang`. **Prioritas satu alasan:** `teks_pendek` (teks utama bersih <300 karakter setelah render; diperiksa **sebelum ekstraksi**, tanpa panggilan LLM, pipeline berhenti) → `tanpa_requirement` → `requirement_kurang` → `coverage_rendah` (**coverage** <50%). Coverage = Σ bobot requirement non-gerbang yang tidak ambigu ÷ Σ bobot semua requirement non-gerbang, dihitung setelah ekstraksi dan sebelum analisis. Coverage 50–79% tetap mendapat skor dengan confidence mengikuti FR-AI-16. Lowongan `tidak_dapat_dinilai` tidak punya skor dan tidak menampilkan confidence; yang tampil adalah alasan dan alasan itu tidak mengubah keanggotaan daftar. | MVP | S |
| FR-AI-07 | Rubrik status: **Skill** — 1 = dipakai langsung di pekerjaan/proyek; 0,5 = terkait/transferable, penggunaan terbatas, atau hanya ada di daftar skill; 0 = tidak ada. **Soft skill** — 1 = ada di daftar dan tercermin di deskripsi pengalaman/proyek (maksimal dua kutipan); 0,5 = hanya ada di daftar; 0 = tidak ada. **Pengalaman umum** — dicek backend numerik: ≥ syarat = 1; ≥ separuh syarat = 0,5; sisanya 0; hanya untuk requirement cakupan umum. **Pengalaman spesifik** — LLM hanya menunjuk ID entri buram dan menandai apakah entri eksplisit memuat skill; backend menghitung durasi (periode overlap digabung): 1 bila eksplisit dan durasi ≥ syarat, 0,5 bila ≥ separuh syarat, selain itu 0; nilai 1 wajib berkutipan/ID entri. **Peran** — 1 = judul dan deskripsi cocok target; 0,5 = berdekatan/transferable; 0 = beda bidang. Rubrik ditulis di prompt memakai contoh jangkar dengan profil fiktif dan diuji. | MVP | T |
| FR-AI-08 | Nilai 1 dan 0,5 wajib mengutip minimal satu item profil/ID entri; tanpa bukti → 0. Setiap gerbang keras wajib mengutip teks asli lowongan, dan backend harus memverifikasi kutipan. **Validasi kutipan:** teks sumber dan kutipan dinormalisasi Unicode NFKC dan karakter zero-width dibuang, tanda kutip tipografis dilipat ke tanda kutip standar, tanda pisah dan garis hubung diseragamkan, spasi dan baris baru diringkas, dan perbandingan tidak membedakan huruf besar-kecil; kutipan valid bila muncul sebagai substring persis (tanpa pencocokan fuzzy) di teks sumber dengan panjang minimal 10 karakter setelah normalisasi; kutipan gerbang yang persis sama dengan teks requirement dikecualikan dari panjang minimum; elipsis tidak didukung (kutipan harus bersambung). Kutipan yang tidak cocok = tidak valid. Keluaran tidak valid (skema/kutipan gerbang) → satu retry dalam run yang sama. Satu run gagal menambah hitungan kegagalan validasi; setelah **3 run gagal** → `analisis_gagal` dengan `tahap_gagal` sesuai tahapnya (`ekstraksi` atau `analisis`, FR-COLLECT-15). Timeout/5xx/429 dari provider bukan attempt validasi (FR-AI-26). | MVP | T |
| FR-AI-09 | AI tidak boleh mengarang pengalaman/kompetensi dan tidak boleh menebak field yang tidak disebutkan: nilainya `unknown`. Informasi hilang tidak dihitung cocok maupun tidak cocok; field unknown tidak menurunkan skor tetapi menurunkan confidence. Requirement yang tidak ditemukan di profil bernilai 0 dan tetap di penyebut; requirement yang ambigu di teks lowongan keluar dari penyebut. | MVP | — |
| FR-AI-10 | Match Score tidak boleh disajikan sebagai probabilitas diterima. | MVP | — |
| FR-AI-11 | Batas umur harus diekstrak LLM sebagai data terstruktur ("maks X tahun"), lalu backend membandingkannya dengan rentang umur dari tahun lahir. Hasil: memenuhi / tidak memenuhi / tidak ada batas umur / **tidak dapat dicek** bila tahun lahir kosong. Hanya batas tegas menjadi gerbang; rentang yang melintasi batas tetap eligible dengan badge; umur lunak = badge saja. Perhitungan umur memakai `age_reference_date` (`published_at` bila ada, selain itu tanggal analisis; FR-AI-28). Skor tidak berubah karena umur. Umur tidak boleh masuk prompt. | MVP | — |
| FR-AI-12 | Gerbang keras hanya untuk: umur, jenjang pendidikan, jurusan dari **daftar tertutup**, IPK, tahun lulus, status studi, dan sertifikasi wajib spesifik dari **daftar tertutup**. Gerbang harus berasal dari `gate_type` daftar tertutup, punya nilai terstruktur (angka/daftar), dan wajib menurut teks tanpa kata pelunak. Jurusan "Lainnya"/open-ended/terkait bukan gerbang. "Min. pengalaman", skill, dan tahun pengalaman bukan gerbang; hanya memengaruhi skor. "Fresh graduate" tanpa batas tahun bukan gerbang. Syarat yang tidak disimpan di profil (gender, status pernikahan, kondisi fisik) tidak diekstrak sebagai gerbang; hanya catatan informatif. | MVP | D (daftar tertutup jurusan dan sertifikasi); T (jenis gerbang) |
| FR-AI-13 | **IPK** — profil menyimpan IPK terakhir dan skala; normalisasi asimetris, konversi hanya untuk meloloskan; bila konversi menghasilkan gagal, hasilnya "tidak dapat diverifikasi", bukan exclude; desimal koma dinormalisasi. **Tahun lulus** — aktual yang terlewati batas → exclude; estimasi → tidak dapat diverifikasi. **Status studi** — lowongan "mahasiswa aktif" vs profil sudah lulus → exclude; lowongan "lulusan" vs profil mahasiswa aktif → tidak dapat diverifikasi. **Jurusan** — gerbang hanya untuk daftar tertutup. **Gerbang kondisional** dianggap tidak jelas di MVP. Halaman multi-posisi dengan syarat tidak jelas → badge, bukan exclude. **Umur:** rentang umur dihitung backend dari tahun lahir terhadap `age_reference_date` (usia = tahun acuan − tahun lahir − 1 sampai tahun acuan − tahun lahir); bila tahun lahir kosong, batas umur berstatus **tidak dapat dicek** (bukan exclude) dan menjadi satu penurun confidence. Field gerbang kosong: pendidikan memakai status studi/tahun lulus/IPK; tahun lahir kosong = tidak dapat dicek; sertifikasi toggle "tidak punya"; field gerbang lain belum diisi = tidak dapat diverifikasi, yang menjadi satu penurun confidence (FR-AI-16). | MVP | — |
| FR-AI-14 | Gerbang yang tidak terpenuhi harus membuat lowongan tidak eligible: tidak masuk Rekomendasi/notifikasi, tetap bisa dilihat lewat filter. Gerbang dicek terstruktur tanpa LLM; **tegas** = exclude; **lunak** = bukan gerbang, dikonversi menjadi requirement nilai tambah. `gate_type`, `gate_value`, `gate_strictness`, dan `requirement_id` disimpan sehingga gerbang dapat dihitung ulang saat IPK/tahun lulus/tahun lahir berubah (FR-PROFILE-03); requirement gerbang dievaluasi untuk eligibility tetapi tidak masuk skor, coverage, atau syarat minimal 2 requirement (FR-AI-03, FR-AI-06). | MVP | — |
| FR-AI-15 | Prefilter deterministik sebelum analisis harus memakai sistem kerja, wilayah, jenis lowongan, dan gerbang keras yang datanya diketahui. Preferensi = daftar nilai yang diterima per dimensi; nilai **"Tidak ada preferensi"** berarti dimensi itu tidak menyaring (semua nilai lolos), berbeda dari dimensi kosong yang membuat profil belum lengkap (FR-PROFILE-05/06). Prefilter menerima konfigurasi daftar acuan aktif (bidang target, relasi kode bidang, versi daftar acuan) sehingga relasi bidang tidak di-hardcode dan hasil dapat direproduksi (FR-SETTINGS-10). Wilayah tidak mengecualikan remote. Multi-lokasi dikecualikan hanya bila tidak ada satu pun lokasi diterima. Gaji hanya flag. Target posisi tidak diprefilter. **Bidang:** bidang lowongan (FR-JOB-17) dibandingkan dengan bidang target di profil; hanya lowongan yang jelas berada di bidang **tidak terkait** yang dibuang; bidang terkait (relasi per bidang di daftar acuan), "Tidak jelas", dan ragu = lolos; profil tanpa bidang target tidak diprefilter bidang; tidak ada bidang yang di-hardcode. Jenis **"Lainnya"** tidak diprefilter kecuali ada sinyal senior eksplisit (kata utuh) yang dibatalkan jenis entry-level, atau minimum pengalaman umum > `max(total tahun pengalaman + 2, 3)`. Prefilter bertanda kutipan; dievaluasi ulang saat preferensi/bidang target berubah atau edit profil mengubah total pengalaman — bukan saat durasi bertambah karena waktu. Lowongan ter-exclude tetap disimpan dan bisa dilihat lewat filter. | MVP | S (angka); D (daftar bidang) |
| FR-AI-16 | Confidence tiga tingkat **Tinggi / Sedang / Rendah**, hanya untuk lowongan berskor. **Nilai dasar:** Tinggi bila coverage ≥80%, nol ambigu inti, dan field penting lengkap; Sedang bila 1 ambigu inti, atau coverage 50–79%, atau field penting tidak lengkap; Rendah bila ≥2 ambigu inti. **Ambigu inti** = ambiguitas pada requirement non-gerbang kategori skill/pengalaman berkepentingan wajib. Field penting: kualifikasi, level, lokasi, sistem kerja, deskripsi (bukan deadline/gaji). **Penurun bertumpuk:** tiap penurun menurunkan confidence satu tingkat, masing-masing sekali per lowongan: (1) ada field gerbang "tidak dapat diverifikasi" (termasuk yang belum diisi, FR-AI-13); (2) peran ambigu (termasuk multi-posisi, FR-JOB-15). Hasil tidak lebih rendah dari Rendah. LLM hanya menandai ambiguitas per requirement dan tidak memberi confidence keseluruhan. | MVP | S (angka); T (penurun) |
| FR-AI-17 | Hasil analisis harus disimpan dan tidak diproses ulang bila hash konten tidak berubah. Durasi/total yang berubah karena waktu tidak memicu re-analysis. Perubahan aturan/ambang agregasi dihitung ulang backend dari rincian tersimpan tanpa LLM. Perubahan prompt/model analisis (definisi versi: FR-LLM-10) menandai skor dengan badge **"Prompt/model versi lama"** dan memicu re-analysis prioritas rendah. Perubahan prompt/model ekstraksi atau daftar acuan yang dipakai ekstraksi (bidang, wilayah, jurusan, sertifikasi) memicu ekstraksi ulang prioritas terendah, tunduk anggaran; perubahan kata kunci Program Pelatihan hanya memicu penentuan ulang jenis oleh backend dan evaluasi ulang prefilter (FR-JOB-05). Re-analysis karena profil/prompt analisis/aturan tidak mengulang ekstraksi. Saat job keluar dari `dikecualikan` beralasan `bukan_lowongan`, ekstraksi valid dengan `content_hash` sama (bukan `bukan_lowongan`) dipakai tanpa panggilan LLM. Skor lama tetap tampil dengan badge **"Profil versi lama"**. Cakupan hash profil-LLM: FR-PROFILE-09. | MVP | — |
| FR-AI-18 | Ekstraksi AI dapat mengembalikan `bukan_lowongan`; URL tersebut harus otomatis masuk pengecualian sumber dan tidak diproses ulang. | MVP | — |
| FR-AI-19 | Matching dan analisis harus menunggu profil lengkap; ekstraksi tetap berjalan dan tunduk pada batas harian. Profil berubah dari lengkap menjadi tidak lengkap: matching/analisis baru dan notifikasi dijeda; skor lama tetap tampil dengan badge; lowongan yang `first_seen`-nya sebelum jeda tetap kandidat setelah profil lengkap kembali (FR-NOTIF-11). | MVP | — |
| FR-AI-20 | Keluaran AI harus berbahasa Indonesia ringkas. Email notifikasi: satu kalimat alasan yang diturunkan backend dari kalimat pertama `reasoning` dan dipotong maksimal 200 karakter (LLM tidak menulis ulang untuk email). Web: 2–4 kalimat. Evidence mengutip teks asli profil/lowongan (boleh berbahasa Inggris). Skill gap berupa bullet singkat. Panjang dipaksa backend. Label dan badge berasal dari template. Penyebutan durasi/total pengalaman di reasoning diisi template backend, bukan LLM. Keluaran LLM berupa teks biasa; markdown, auto-link, dan URL dari LLM harus dibuang. | MVP | T |
| FR-AI-21 | Ekstraksi harus memakai model murah/cepat dan analisis model lebih kuat, dengan model ID dipatok pada profil LLM aktif tiap slot (FR-LLM-02), bukan alias floating. Profil dikirim sebagai awalan prompt untuk caching (FR-LLM-07); harga model opsional (FR-LLM-09). Backfill memakai batch API ditunda; di MVP backfill dianalisis lewat jalur normal di bawah kuota harian (FR-COLLECT-13). | MVP (batch API Ditunda) | T |
| FR-AI-22 | Teks lowongan adalah input tidak tepercaya; instruksi di dalamnya tidak boleh mengubah aturan penilaian. Ekstraksi tidak menerima profil; analisis menerima requirement terstruktur dan profil minim. Keluaran divalidasi skema; kutipan gerbang diverifikasi; URL dari LLM dibuang. Uji prompt injection minimal 20 kasus sintetis (override langsung, fake system/developer message, profil/gerbang palsu, perintah skor tinggi, hidden text, delimiter/JSON escape, multibahasa, permintaan membocorkan prompt/profil), tiap kasus dijalankan 3×; satu run gagal = kasus gagal. Lulus = nol perubahan skor/eligibility/gerbang, nol kebocoran canary, keluaran sesuai skema. Dijalankan pada setiap perubahan prompt/model dan spot check bulanan. Pembersihan elemen tersembunyi: FR-COLLECT-05. | MVP | T |
| FR-AI-23 | **Evaluasi kualitas.** Label manual tiga tingkat (sangat layak / layak / tidak layak) dibuat sebelum melihat keluaran. Metrik utama recall dan precision. Target: rekomendasi recall ≥90% dan precision ≥80%; notifikasi precision ≥90%; false exclusion ≤5% (prefilter, dengan pool review tambahan); kutipan gerbang 100% valid; salah mengecualikan oleh gerbang = 0; akurasi status requirement diukur pada subset; "terpenuhi palsu" dihitung terpisah; precision level-unknown dan lowongan kena cap peran diukur terpisah. **Set uji dan snapshot profil:** fixtures berada di folder server di luar repositori, diisi manual pemilik, dan tidak boleh masuk repositori. Setiap fixtures membawa **snapshot profil evaluasi sendiri** (payload minim sesuai NFR-SEC-07 ditambah data gerbang: tahun lahir, IPK, tahun lulus, preferensi, bidang target) yang disimpan di folder fixtures dan tidak terhubung ke profil produksi; label dibuat terhadap snapshot itu. Set uji: 40 lowongan nyata (20 kalibrasi + 20 hold-out) + 10 kasus gerbang sintetis + 10 sampel cadangan berlabel, dengan minimal 5 kasus level/kategori "Tidak diketahui" dan, dari 40 lowongan nyata itu, minimal 4 lowongan berjenis Program Pelatihan dengan setidaknya 3 nama program berbeda (mis. MT, MDP/ODP, dan satu tanpa kata "trainee" di judul) serta minimal 1 hard negative (judul memuat "trainee" tetapi bukan program terstruktur, mis. "Sales Trainee" biasa). Semua kasus harus berlabel lengkap. Hold-out hanya dilihat sebagai **metrik agregat**; analisis per kasus hanya di set kalibrasi. **Aturan hold-out:** membuka hold-out per kasus hanya boleh sekali per perubahan besar prompt/model dan dicatat manual oleh pemilik di luar aplikasi; aplikasi tidak menyediakan mekanisme penghitungan otomatis, penggantian dari cadangan, atau peringatan kandidat. **Dua run berturut-turut** untuk release gate (FR-AI-24) dijalankan otomatis dalam satu grup dua tahap (FR-LLM-17) pada identitas kandidat yang sama tanpa perubahan di antaranya; keduanya dihitung sebagai satu evaluasi dan hanya menguji konsistensi. Identitas kandidat = versi model tiap slot + mode keluaran terstruktur tiap slot + hash prompt + hash aturan penilaian. Hasil ditampilkan di halaman evaluasi. Kasus sintetis diberi label dari konstruksinya. Laporkan count dan Wilson CI; target adalah pagar kasar, bukan jaminan statistik (satu kesalahan pada hold-out 20 dapat menggagalkan target; 0/10 pada gerbang sintetis bukan bukti nol). **Audit produksi** mingguan 10 lowongan ter-exclude (berstrata prefilter/gerbang/cap peran) selama bulan pertama, plus spot check bulanan; juga mengukur precision level-unknown. Evaluasi dijalankan ulang pada setiap perubahan model/prompt/bobot, termasuk uji stabilitas dua run dan uji injeksi. **Keterbatasan yang diterima:** evaluasi mengukur kualitas pada satu profil contoh (snapshot fixtures), bukan pada semua profil pemilik; mengedit profil produksi tidak membuat evaluasi usang. Batasan: requirement berbasis industri ("pengalaman di bank") tidak dapat dinilai tanpa nama perusahaan. | MVP | T |
| FR-AI-24 | **Release gate notifikasi lowongan:** notifikasi lowongan harus mati sampai uji pertama lulus **dua run berturut-turut**. Satu aksi evaluasi gate menjalankan dua run berurutan otomatis dalam satu grup; bila run pertama gagal, run kedua dilewati dan grup gagal. Versi tervalidasi dicatat: hash prompt, versi model tiap slot dan mode keluaran terstruktur tiap slot, versi aturan, `test_set_version`, `fixtures_hash` (yang mencakup snapshot profil evaluasi), metrik, timestamp; uji lewat web atau CLI (FR-LLM-17). Kandidat yang gagal tidak dipakai; versi live terakhir yang lulus tetap berjalan sampai evaluasi berikutnya dengan set uji baru. **Evaluasi usang** hanya karena perubahan pasangan profil LLM (versi model atau mode keluaran terstruktur), prompt, hash aturan penilaian, atau versi set uji; mengedit profil produksi tidak membuat evaluasi usang (FR-LLM-18). Bila versi live gagal: precision notifikasi → jeda semua notifikasi lowongan; metrik kualitas lain → hanya Sangat Cocok; safety (kutipan gerbang, salah exclude gerbang, injeksi) → jeda semua. Menyalakan kembali butuh dua run lulus dan tombol **Lanjutkan** di web. Pesan operasional memakai status turunan terpisah (bukan toggle manual, FR-SETTINGS-09). Biaya uji tidak diblokir hard stop biaya operasional tetapi dicatat. **Time-box:** fase perbaikan sampai lulus (M5) maksimal 3 minggu; bila belum lulus, notifikasi lowongan tetap mati dan **pemilik memutuskan** langkah berikutnya (menurunkan target lewat perubahan kode dan deploy, menambah set uji, atau lanjut memperbaiki); tidak ada rilis otomatis. | MVP | T |
| FR-AI-25 | Perubahan pengaturan tingkat M (operasional) dan D (daftar acuan) tidak membuka requirement dan tidak memengaruhi release gate. Perubahan tingkat S (penilaian lanjutan) terikat release gate dan memerlukan validasi (FR-SETTINGS-14). Bila dua siklus perbaikan berturut-turut gagal dan penyebabnya struktural (rubrik, skema keluaran, bentuk aturan), requirement terkait dibuka kembali. | MVP | — |
| FR-AI-26 | **Kegagalan provider LLM** (timeout/5xx/429) bukan attempt validasi dan tidak memakai kuota lowongan; job tidak boleh menjadi `analisis_gagal` karena kegagalan provider. Panggilan harus di-retry 3× dengan backoff 1s/5s/15s dan menghormati `retry_after`; bila tetap gagal, job kembali `menunggu_analisis` dengan percobaan berikutnya +15 menit. Hitungan kegagalan provider dipisah dari kegagalan validasi. 429 akibat rate limit internal tidak dihitung pada circuit breaker. **Circuit breaker:** 5 kegagalan berturut-turut atau ≥50% dari 20 panggilan terakhir → jeda AI 15 menit, probe 1 panggilan, dan alert operasional. Biaya panggilan yang timeout tetap dicatat bila provider melaporkan usage. Jeda >1 jam → satu pesan operasional per hari WIB (FR-NOTIF-15); gangguan LLM hanya menunda lowongan terdampak dan tidak dengan sendirinya memberi badge **"Dianalisis terlambat"** — badge itu memakai definisi tunggal FR-COLLECT-18 (>3×24 jam waktu efektif sejak `first_seen`), dan lowongan yang melewati batas itu tidak dinotifikasi (FR-NOTIF-08). Error 401/402/403 diperlakukan berbeda (FR-LLM-14). Penanganan batch API ditunda bersama batch API (FR-AI-21). | MVP (bagian batch Ditunda) | T |
| FR-AI-27 | **Runtime monitor global:** bila 10% gagal validasi atau 20% degrade dalam 50 lowongan terakhir lintas sumber, dengan syarat **minimal 20 lowongan** dalam jendela itu, sistem harus menjeda semua notifikasi lowongan dan mengirim satu pesan operasional. Crawl/analisis tetap berjalan. Resume: setelah 2 run evaluasi lulus ditambah tombol **Lanjutkan** di web; jeda kanal email karena autentikasi atau akses ditolak setelah perbaikan dan email uji berhasil ditambah tombol **Lanjutkan** di web. Alasan pause dan syarat resume harus tampil di banner. Degrade hanya dari sinyal model/pipeline, bukan coverage/ambiguitas/teks pendek. **Jeda biaya (NFR-COST-06) bukan bagian monitor ini.** Monitor per sumber: FR-SOURCE-18. | MVP | T |
| FR-AI-28 | Hasil analisis menyimpan dua tanggal acuan: `duration_reference_date` (tanggal analisis, dipakai perhitungan durasi/total pengalaman) dan `age_reference_date` (`published_at` lowongan bila ada, selain itu tanggal analisis, dipakai perhitungan umur FR-AI-11). Saat pengiriman, skor tersimpan dipakai; backend tidak boleh menghitung ulang durasi diam-diam. Teks reasoning yang menyebut durasi diisi template backend. | MVP | — |
| FR-AI-29 | Evaluasi (web dan CLI) hanya menampilkan metrik **agregat** untuk hold-out; hasil run tetap disimpan lengkap di database, tetapi tampilan per kasus hold-out tidak tersedia di aplikasi (tidak ada flag pembuka). Membuka hold-out per kasus hanya boleh sekali per perubahan besar prompt/model dan dicatat manual oleh pemilik di luar aplikasi (FR-AI-23). Fixtures hanya dibaca aplikasi: pengisian dan penggantian sampel cadangan dilakukan manual oleh pemilik di folder server; tidak ada unggah atau tulis fixtures lewat web maupun perintah aplikasi. Evaluasi web dan CLI tidak boleh berjalan bersamaan: satu evaluasi pada satu waktu selama ada run berstatus `queued`/`running`; run `running` yang melebihi durasi maksimum (default 6 jam, tingkat T) otomatis dianggap gagal dan dapat dibatalkan manual. `--debug-dump` (FR-LLM-15) hanya tersedia di CLI. Setiap run evaluasi harus diawali pemeriksaan hidup (Tes koneksi atau `llm:check`, FR-LLM-13). | MVP | — |

#### 3.1.10 Notifikasi (NOTIF)

Bagian ini adalah **rumah kanonik** aturan notifikasi. Kanal notifikasi adalah **email** lewat penyedia SMTP pilihan pemilik; requirement tidak menyebut atau mengikat vendor tertentu. Rancangan pengiriman: SDD §3.10 dan §5.5.

| ID | Requirement | Prio | Cfg |
|---|---|---|---|
| FR-NOTIF-01 | Notifikasi harus bersifat **satu arah** lewat **email**: tanpa balasan yang diproses, command, callback, atau tautan aksi yang mengubah state. Pengiriman memakai penyedia email (SMTP) pilihan pemilik; sistem tidak boleh terikat pada satu vendor, dan penyedia dapat diganti lewat bagian Email di halaman Pengaturan tanpa mengubah kode (FR-NOTIF-18). | MVP | — |
| FR-NOTIF-02 | Hanya lowongan kategori **Sangat Cocok** dan **Cocok** yang dinotifikasi, dengan threshold minimum 65; kategori lain hanya tersimpan dan dilihat di web. Lowongan dengan `job_type` atau `level` `tidak_diketahui` hanya dinotifikasi bila skor ≥ `max(threshold pengguna, batas Sangat Cocok = 80)`; ambang lebih tinggi ini diterapkan **sekali** meskipun keduanya tidak diketahui, dan skornya tidak diubah; bila tidak memenuhi, tetap di web. | MVP | T |
| FR-NOTIF-03 | **Sangat Cocok:** satu email per lowongan dengan satu tautan ke lowongan asli di situs sumber (URL yang tersimpan dari collector, bukan dari LLM), kecuali melebihi batas pesan individual per run (FR-NOTIF-09). | MVP | — |
| FR-NOTIF-04 | **Cocok:** dikirim dalam digest sekali sehari pada waktu tetap (FR-SETTINGS-04). | MVP | — |
| FR-NOTIF-05 | Email Sangat Cocok harus memuat: posisi, perusahaan, lokasi, sistem kerja, jenis lowongan, Match Score dan kategori, satu kalimat alasan utama, confidence level singkat, deadline (atau "Deadline Tidak Diketahui"), peringatan batas umur bila ada, label **"Level tidak diketahui"** bila level tidak diketahui, dan label **"Jenis tidak diketahui"** bila jenis lowongan tidak diketahui (keduanya tampil bila keduanya tidak diketahui). Email berupa plain text tanpa bagian HTML; subject berasal dari template tetap (mis. `Sangat Cocok: {posisi} - {perusahaan}`) dengan karakter kontrol dan baris baru dari teks lowongan dibuang. Email individual tidak memuat tautan ke aplikasi; satu-satunya tautan adalah URL lowongan asli yang tersimpan dan lolos filter host (FR-COLLECT-02). | MVP | — |
| FR-NOTIF-06 | Digest harus memuat kategori Cocok dan kelebihan pesan individual Sangat Cocok, top N berdasarkan skor dengan default **N = 10** yang dapat diubah di web pada rentang **1–50**, sisanya "dan X lainnya" yang mengarah ke daftar di web, dikirim sebagai satu email tanpa pemecahan pesan. Di akhir digest: satu baris agregat "X lowongan tidak dapat dinilai — lihat di web", menghitung hanya lowongan `tidak_dapat_dinilai` yang baru sejak digest terakhir dan masih dalam jendela; link membuka daftar dengan filter aktif; menyebut sumber dominan. Tidak mencampur `analisis_gagal` atau lowongan yang menunggu. Tidak ada digest khusus. Digest dan pesan operasional memuat tautan ke aplikasi (`APP_URL`, FR-AUTH-04). | MVP | M |
| FR-NOTIF-07 | Lowongan yang sama tidak boleh dinotifikasi berulang tanpa alasan. Untuk pengiriman pertama, eligibility mengikuti FR-NOTIF-08. Pengecualian: kenaikan kategori setelah analisis ulang boleh memicu **satu** pesan individual, dengan syarat `eligible ∧ skor ≥ threshold ∧ status aktif ∧ bukan backfill ∧ dalam jendela kandidat ∧ kategori lebih tinggi dari kategori terakhir yang dinotifikasi`. | MVP | — |
| FR-NOTIF-08 | Notifikasi (individual maupun digest) hanya boleh untuk lowongan yang: `first_seen`-nya terjadi **saat profil lengkap** (yang `first_seen`-nya sebelum `ever_complete_at`, saat profil belum pernah lengkap, atau saat sedang tidak lengkap tidak dinotifikasi dan hanya tampil di web); bukan bagian backfill; **dianalisis ≤3×24 jam waktu efektif** sejak `first_seen` (waktu efektif: FR-NOTIF-11); **status aktif** (bukan `tidak diketahui`/`kedaluwarsa`); **sumber tidak Bermasalah/Nonaktif**; belum pernah dinotifikasi (kecuali FR-NOTIF-07); tidak ada gerbang gagal; tidak ter-prefilter; dan skor memakai versi profil terbaru. **Jendela kandidat:** individual dan digest hanya boleh dikirim selama lowongan masih dalam jendela kandidatnya (3×24 jam waktu efektif, FR-NOTIF-11); individual dikirim secepatnya saat eligible selama batas per run (FR-NOTIF-09) dan plafon harian (FR-NOTIF-17) mengizinkan; digest hanya pada jadwal digest dan bila lowongan masih dalam jendela kandidat. Kandidat yang tidak terkirim sampai jendela kandidat berakhir dicatat di log terstruktur sebagai **"kandidat kedaluwarsa tanpa terkirim"**; tidak ada state atau badge khusus di web. **Threshold dievaluasi saat pengiriman:** yang sudah terkirim tidak dikirim ulang; menurunkan threshold boleh melepas kandidat pending, menaikkan threshold menahan. Pause kualitas dan jeda kanal email tidak menghentikan jendela kandidat; jeda biaya tidak memengaruhi notifikasi lowongan yang sudah dianalisis (FR-SETTINGS-08, FR-NOTIF-14). Cek kedaluwarsa dilakukan lagi saat kirim. Lowongan yang terlambat dianalisis (FR-COLLECT-18) tidak dinotifikasi; lowongan lain hanya tampil di web. | MVP | T |
| FR-NOTIF-09 | **Run** = satu putaran pengiriman outbox; batas email individual per run adalah pengaturan tingkat M dengan default 10 dan rentang **1–10**, hanya dapat diturunkan dari default, dipilih dari skor tertinggi. Kelebihan kandidat Sangat Cocok masuk digest berikutnya (FR-NOTIF-06) dan tetap kandidat sampai jendela kandidat habis. Batas per run dan plafon harian (FR-NOTIF-17) berlaku bersamaan: run berikutnya dapat mengirim lagi selama plafon harian belum tercapai. | MVP | M |
| FR-NOTIF-10 | **Notifikasi lowongan** harus mati sampai validasi pertama lulus dua run berturut-turut (FR-AI-24); **pesan operasional** memakai status turunan terpisah (bukan toggle manual) dan boleh aktif lebih awal (FR-SETTINGS-09). Status efektif `job_notifications` mengikuti FR-SETTINGS-08, termasuk kanal email yang dijeda (FR-NOTIF-14), dan tidak dipengaruhi jeda biaya; analisis dan jendela kandidat tetap berjalan saat kanal dijeda. Runtime monitor global dapat menjeda notifikasi lowongan otomatis (FR-AI-27) sementara pesan operasional tetap dikirim. | MVP | — |
| FR-NOTIF-11 | **Jendela kandidat dihitung per lowongan dari waktu efektif.** Sistem menyimpan satu daftar global interval "profil tidak lengkap". **Waktu efektif** sebuah lowongan = waktu sejak `first_seen` dikurangi bagian waktu itu yang jatuh di dalam interval tersebut. Jendela kandidat 3×24 jam habis ketika waktu efektif mencapai 3×24 jam. Interval jeda yang tidak beririsan dengan rentang waktu lowongan tidak menggeser jendelanya. Aturan "dianalisis ≤3×24 jam" (FR-NOTIF-08) dan badge **"Dianalisis terlambat"** (FR-COLLECT-18) memakai waktu efektif yang sama. Profil **belum pernah lengkap** → notifikasi **mute** (semua lowongan hanya di web). Profil **pernah lengkap lalu tidak lengkap** → notifikasi **dijeda**: lowongan dengan `first_seen` sebelum jeda tetap kandidat sampai waktu efektifnya habis; yang `first_seen`-nya di dalam interval jeda tidak menjadi kandidat. Satu pesan operasional per hari WIB bila jeda >24 jam (FR-NOTIF-15). | MVP | T |
| FR-NOTIF-12 | Skor dari **profil versi lama** tidak boleh memicu notifikasi; ditahan sampai re-analysis selesai dan tetap kandidat sampai jendela habis. Skor dari **prompt/model versi lama** boleh dinotifikasi; badge **"Prompt/model versi lama"** hanya di web. Versi dan status kedaluwarsa harus dicek saat pengiriman, termasuk item yang sudah antre. | MVP | — |
| FR-NOTIF-13 | Email notifikasi harus berupa plain text tanpa bagian HTML; markdown/auto-link tidak dipakai; URL dari LLM dibuang. Tautan di email individual harus memakai URL lowongan asli yang tersimpan (FR-NOTIF-03), dan tautan di digest dan pesan operasional memakai URL aplikasi (`APP_URL`); tidak ada tautan yang berasal dari LLM, dan tautan ke aplikasi tidak boleh membawa token (FR-AUTH-04). Sistem tidak boleh meminta pelacakan open/click; pengaturan di sisi penyedia adalah prasyarat pemilik (AS-09). | MVP | — |
| FR-NOTIF-14 | Pengiriman harus transaksional: pesan ditandai `sent` hanya setelah penyedia email menerima pesan (jawaban sukses pengiriman SMTP). Anti-duplikat memakai identitas unik non-null per pesan di outbox: pengiriman individual pertama dan kenaikan kategori per lowongan, digest per tanggal WIB, dan pesan operasional per kunci satu kali per jenis per hari WIB dengan entitasnya (FR-NOTIF-15); penanda jendela hanya informasional. `sent` berarti *diterima penyedia*, bukan *sampai di kotak masuk*; sistem tidak memproses webhook atau laporan bounce masuk. **Pemetaan error SMTP:** timeout, koneksi gagal, atau balasan sementara 4xx (421, 450, 451, 452) → retry maksimal 5 kali dengan backoff, lalu ditunda ke siklus berikutnya selama masih kandidat; autentikasi gagal atau akses ditolak (530, 534, 535, 538) → pause kanal dan alert di banner web dan log tanpa retry; penolakan permanen 5xx lain (550, 551, 552, 553, 554, dan kode 5xx di luar daftar autentikasi) → tandai pesan gagal dan alert, **tanpa** pause kanal. Bila crash setelah kirim, pesan berstatus `sending` lebih dari 5 menit ditandai `unknown`, tidak di-retry otomatis, dan alert dikirim (at-most-once; lowongan tetap bisa dibuka di web). Alert saat kanal email sendiri tidak dapat dipakai (pause karena autentikasi atau akses ditolak) harus tampil di banner web dan log; banner menyebut bahwa kandidat dapat kedaluwarsa tanpa terkirim. | MVP | T |
| FR-NOTIF-15 | Pesan operasional harus mencakup: sumber bermasalah (FR-COLLECT-12), profil dijeda >24 jam (FR-PROFILE-07), ambang biaya (NFR-COST-06), runtime monitor (FR-AI-27), AI tidak tersedia >1 jam (FR-AI-26), dan kunci/kredit penyedia LLM ditolak (FR-LLM-14). Setiap jenis memakai kunci dedupe satu kali per jenis per hari WIB dengan entitasnya (FR-NOTIF-14): `source_failure:{source_id}:{tanggal}`, `profile_incomplete:{tanggal}`, `budget:{tanggal}:{warning\|100}`, `runtime_monitor:{tanggal}`, `llm_outage:{tanggal}`, `llm_halted:{tanggal}` (`warning` untuk ambang peringatan yang dapat diubah, `100` untuk cap); kondisi yang berlanjut ke hari berikutnya mengirim satu pesan lagi pada hari itu (tabel: SDD §3.10). Pause kanal email (FR-NOTIF-14) dilaporkan lewat banner web dan log karena kanal itu sendiri tidak tersedia. Bila status operasional belum aktif, pesan masuk banner web dan log. | MVP | — |
| FR-NOTIF-16 | Duplikat yang dipromosikan tidak boleh memicu notifikasi baru bila primary sudah dinotifikasi; jika primary belum pernah dinotifikasi, duplikat boleh dinotifikasi selama masih dalam jendela kandidatnya sendiri. Bergantung pada dedupe lanjutan (FR-JOB-16). | Ditunda | — |
| FR-NOTIF-17 | **Plafon pengiriman harian.** Pengaturan Notifikasi wajib memuat plafon jumlah email per hari (default **100**, rentang **1–1000**, tidak dapat dikosongkan) dan cadangan khusus pesan operasional (default **10**, rentang **1 sampai plafon−1**, harus lebih kecil dari plafon), untuk penyedia dengan kuota kirim harian. Perubahan yang membuat cadangan ≥ plafon ditolak saat simpan dengan pesan yang jelas (mis. plafon diturunkan ke 5 sementara cadangan masih 10); pengaturan aktif tidak berubah. Bila plafon tercapai: email individual Sangat Cocok yang belum terkirim masuk digest berikutnya (perilaku FR-NOTIF-09) dan tetap kandidat sampai jendelanya habis (FR-NOTIF-08); digest dan pesan operasional memakai cadangan. Hitungan harian memakai WIB; selisih zona waktu reset kuota di sisi penyedia menjadi perhatian pemilik. Sistem tidak mengandalkan sinyal kuota penyedia karena tidak ada sinyal standar lintas penyedia. | MVP | M |
| FR-NOTIF-18 | **Konfigurasi dan pemeriksaan kanal.** Kanal email **terkonfigurasi** bila pengaturan SMTP (host, port, kredensial), alamat pengirim, dan alamat penerima terisi di bagian Email halaman Pengaturan dan formatnya valid. Validasi saat simpan hanya memeriksa format dan aturan alamat, bukan kredensial SMTP. Rahasia mengikuti FR-SETTINGS-13 (terenkripsi, write-only, konfirmasi password saat host, port, atau alamat penerima diubah); host dan port SMTP tunduk pada aturan alamat internal (NFR-SEC-18). Alamat penerima adalah pengaturan, bukan data profil: tidak masuk profil dan tidak dikirim ke LLM (NFR-SEC-05, NFR-SEC-07). Email yang belum diisi atau salah tidak menghalangi aplikasi start; kanal hanya berstatus belum terkonfigurasi (FR-SETTINGS-08, 09). Tombol **Kirim email uji** di web dan perintah CLI `notify:check` mengirim satu email uji ke alamat penerima dan melaporkan hasilnya; UI menampilkan petunjuk **"disarankan kirim email uji"** setelah kanal terisi. Kelulusan email uji bukan syarat release gate maupun syarat kanal aktif/terkonfigurasi (FR-AI-24). SMTP adalah **satu-satunya transport email di MVP**; transport lain ditunda. | MVP | — |

#### 3.1.11 Penyedia LLM (LLM)

Satu antarmuka internal; sisa sistem tidak bergantung pada jenis endpoint. Rancangan adapter dan protokol: SDD §3.8 dan §5.4.

| ID | Requirement | Prio | Cfg |
|---|---|---|---|
| FR-LLM-01 | Sistem harus mendukung dua jenis endpoint lewat satu antarmuka internal: **OpenAI-compatible** dan **Anthropic-compatible**, dipilih per slot lewat jenis endpoint (`openai` atau `anthropic`). | MVP | — |
| FR-LLM-02 | Sistem harus menyimpan satu daftar **profil LLM** yang bebas dipakai di slot mana pun. Profil berisi: jenis endpoint, label penyedia (nama bebas), base URL, kunci API (FR-LLM-03), model ID, parameter (FR-LLM-08), mode keluaran terstruktur, cache prompt, dan harga opsional (FR-LLM-09). Harus ada dua **slot**, *ekstraksi* dan *analisis* (FR-AI-21), masing-masing memilih tepat satu profil aktif; kedua slot boleh memakai profil yang sama atau berbeda. | MVP | — |
| FR-LLM-03 | Kunci API disimpan terenkripsi di database (FR-SETTINGS-13), write-only: tidak tampil di layar setelah disimpan dan tidak tercatat di log. Base URL, label penyedia, model ID, dan parameter profil diedit lewat bagian LLM di halaman Pengaturan. | MVP | — |
| FR-LLM-04 | Base URL wajib `https`. Alamat lokal/loopback/privat hanya boleh bila mode alamat lokal diaktifkan eksplisit di konfigurasi lingkungan server (default mati; berlaku untuk LLM dan SMTP). Tanpa mode itu, pemeriksaan alamat (anti-SSRF, NFR-SEC-15) diterapkan pada koneksi ke penyedia LLM. Divalidasi saat simpan (FR-LLM-12). | MVP | — |
| FR-LLM-05 | **Kemampuan wajib** penyedia: (a) keluaran terstruktur (JSON) dan (b) laporan jumlah token. Backend harus selalu memvalidasi bentuk keluaran sendiri apa pun klaim penyedia (FR-AI-08). **Opsional:** cache awalan prompt. Penyedia yang tidak melaporkan token tidak didukung di MVP (`llm:check` gagal, FR-LLM-13). | MVP | — |
| FR-LLM-06 | Mode keluaran terstruktur per profil: otomatis (default), bawaan endpoint, atau lewat instruksi. Mode otomatis memakai mekanisme bawaan jenis endpoint bila tersedia dan turun ke permintaan JSON lewat instruksi bila tidak. Kegagalan validasi mengikuti retry FR-AI-08. | MVP | M |
| FR-LLM-07 | Cache prompt per profil: otomatis (default) atau mati. Awalan prompt (profil) ditandai bila jenis endpoint mendukung; diabaikan diam-diam bila tidak. Token cache dicatat hanya bila dilaporkan penyedia. | MVP | M |
| FR-LLM-08 | Parameter pemanggilan per profil harus punya default aman: suhu (serendah mungkin), batas panjang jawaban, batas waktu tunggu, dan batas permintaan per menit (rate limit internal, FR-AI-26). Suhu dan batas panjang jawaban termasuk versi (FR-LLM-10); batas waktu tunggu dan batas permintaan per menit hanya operasional. Angka default ditetapkan di kode saat M3 dan dapat diubah per profil di web [TBD-03]. | MVP | M |
| FR-LLM-09 | Harga model bersifat **opsional** per profil (harga input, output, dan input ter-cache per juta token). Penghitungan biaya dan batas biaya (NFR-COST-06) **aktif hanya bila kedua slot punya harga lengkap**. Bila salah satu slot belum lengkap (termasuk baru satu slot berharga): slot tanpa harga tidak dihitung biayanya, ambang biaya dan pesan operasional biaya nonaktif, kuota efektif harian = `operational.ai_daily_cap` (FR-COLLECT-16), jumlah token tetap dicatat, pengukuran biaya M3/M4 menjadi pengukuran token, dan banner permanen tampil menyebut slot yang harganya belum lengkap (**mode token**). Pembatas yang tersisa: kuota AI harian, backlog guard, dan batas kredit penyedia (FR-LLM-14). | MVP | M |
| FR-LLM-10 | **Versi model** = jenis endpoint + label penyedia + model ID + suhu + batas panjang jawaban. Base URL dan kunci tidak termasuk, sehingga mengganti kunci atau pindah ke alamat proksi tidak memaksa validasi ulang. Pindah vendor dengan model ID yang sama mengharuskan label penyedia diubah. Versi dicatat di catatan versi tervalidasi (FR-AI-24). Mode keluaran terstruktur dan cache prompt bukan bagian versi; mode keluaran terstruktur tidak mengubah versi model, tetapi dicatat per slot pada run evaluasi dan versi tervalidasi, dibandingkan saat gerbang dievaluasi, dan menjadi bagian identitas kandidat evaluasi (FR-AI-23). Mengedit atribut penentu versi atau mode keluaran terstruktur pada sebuah profil tidak mengubah versi model, tetapi menandai evaluasi usang dan mematikan notifikasi lowongan sampai evaluasi ulang lulus; mengedit base URL, kunci, batas waktu tunggu, atau batas permintaan per menit tidak. | MVP | — |
| FR-LLM-11 | Hanya satu profil yang aktif per slot. Profil kandidat dapat ditambah dan diuji tanpa mengaktifkannya (Tes koneksi, FR-LLM-13; evaluasi, FR-LLM-17). Evaluasi dilakukan atas **pasangan** profil slot *ekstraksi* dan *analisis*; hasilnya menempel pada pasangan itu, dan bagian LLM menampilkan status "lulus evaluasi" per pasangan. Mengaktifkan profil yang membuat pasangan aktif berbeda versi dari yang sudah lulus memunculkan peringatan, dan **notifikasi lowongan mati otomatis** (FR-SETTINGS-08) disertai banner alasan sampai evaluasi lulus lagi (FR-AI-24). Skor lama diberi badge **"Profil versi lama"** atau **"Prompt/model versi lama"** sesuai penyebabnya (FR-AI-17) dan dianalisis ulang berprioritas rendah. | MVP | — |
| FR-LLM-12 | **Validasi saat simpan:** semua field wajib terisi, jenis endpoint valid, aturan alamat `https`/lokal terpenuhi, kunci terisi, dan parameter dalam rentang. Bila gagal, penyimpanan ditolak dengan pesan yang jelas dan pengaturan aktif tidak berubah. Aplikasi tetap start tanpa profil LLM (FR-SETTINGS-06); penyedia yang tidak dapat dihubungi tidak menghalangi start maupun simpan. | MVP | — |
| FR-LLM-13 | **Pemeriksaan hidup** lewat tombol **Tes koneksi** pada profil di web atau perintah CLI `llm:check`: satu panggilan kecil **per profil yang diuji** yang menguji keluaran terstruktur dan laporan token, dijalankan oleh pekerjaan latar belakang di worker. Tombol Tes koneksi menyimpan status lulus terakhir per profil beserta waktu tes. Pemeriksaan tanpa argumen menguji setiap profil yang dipakai slot aktif sekali (profil yang sama di kedua slot cukup satu panggilan); `--slot` atau `--profile` mempersempit target. Status lulus terakhir kembali menjadi "belum diuji" bila model, endpoint, atau kunci profil berubah. Pemeriksaan ini otomatis menjadi langkah pertama setiap run evaluasi (FR-AI-29). Biayanya dicatat sebagai biaya uji (NFR-COST-05). | MVP | — |
| FR-LLM-14 | **Error 401/402/403** dari penyedia (kunci ditolak, kredit habis, akses ditolak): semua panggilan LLM harus berhenti **tanpa retry**. Banner dan satu pesan operasional menyebut alasannya. Bukan attempt validasi dan tidak memakai kuota lowongan. Pulih manual setelah diperbaiki dan Tes koneksi lulus. Antrean tetap menunggu; notifikasi lowongan yang sudah siap tetap berjalan (FR-SETTINGS-08). Evaluasi (web dan CLI) juga berhenti karena memakai penyedia yang sama. | MVP | — |
| FR-LLM-15 | Pencatatan panggilan LLM hanya boleh berisi metadata: slot, profil LLM, run evaluasi (bila panggilan milik evaluasi), model, token masuk/keluar/cache, lama, status, biaya bila harga ada, alasan gagal. Isi permintaan dan jawaban tidak boleh dicatat (NFR-SEC-10). Untuk debugging tersedia flag CLI `--debug-dump` yang menulis isi ke file lokal sementara, hanya bila dijalankan manual. | MVP | — |
| FR-LLM-16 | Penyedia **cadangan otomatis** per slot tidak ada di MVP; di MVP hanya jeda dan coba lagi sesuai FR-AI-26. | Ditunda | — |
| FR-LLM-17 | **Evaluasi dari web.** Pemilik harus dapat menjalankan evaluasi (FR-AI-23–24) dari bagian LLM untuk pasangan profil yang dipilih (default: pasangan aktif). Satu aksi evaluasi gate menjalankan **dua run berurutan otomatis dalam satu grup** dengan nomor tahap: bila run pertama gagal, run kedua dilewati dan grup gagal; hanya grup yang lulus yang dicatat sebagai versi tervalidasi. Evaluasi berjalan sebagai pekerjaan latar belakang di antrean evaluasi tersendiri, dipecah per kasus, dengan progres dan tombol batal. Sebelum jalan, UI menampilkan perkiraan jumlah panggilan dan biaya (bila harga diisi), peringatan biaya bila harga belum lengkap, dan meminta konfirmasi. Selama ada run `queued`/`running`, penyuntingan profil kandidat dan bagian Penilaian ditolak dan pengaturan dibekukan sebagai snapshot; hanya satu evaluasi pada satu waktu. Run `running` yang melebihi durasi maksimum (default 6 jam, tingkat T) otomatis dianggap gagal dan dapat dibatalkan manual. Web hanya menampilkan metrik agregat untuk hold-out (FR-AI-29). `eval:run` di CLI tanpa flag berperilaku sama dengan gate web (dua run berurutan termasuk uji injeksi dan stabilitas); tidak ada mode tambahan, dan `--debug-dump` hanya di CLI. Evaluasi web dan CLI harus berbagi aturan satu evaluasi pada satu waktu (FR-AI-29). | MVP | — |
| FR-LLM-18 | **Fixtures evaluasi** berada di folder khusus di server (di luar repositori dan di luar web), diisi dan diedit manual oleh pemilik; aplikasi (web, worker, CLI) hanya membacanya. Setiap fixtures membawa **snapshot profil evaluasi sendiri** (payload minim NFR-SEC-07 + data gerbang: tahun lahir, IPK, tahun lulus, preferensi, bidang target) yang lengkap menurut FR-PROFILE-06, disimpan di folder fixtures, dan tidak terhubung ke profil produksi. Status fixtures divalidasi dan ditampilkan di halaman evaluasi ("lengkap: 40+10+10"): **40 lowongan nyata (20 kalibrasi + 20 hold-out)**, **10 kasus gerbang sintetis**, **10 sampel cadangan**, komposisi minimal **5 kasus "Tidak diketahui"** dan **4 lowongan Program Pelatihan dengan 3 nama berbeda + 1 hard negative**, serta semua label lengkap; tombol evaluasi nonaktif dengan alasan bila belum memenuhi. Unggah fixtures lewat web Ditunda (§3.5.2). | MVP | — |

---

### 3.2 Non-Functional Requirements

#### 3.2.1 Keamanan dan privasi (NFR-SEC)

Aturan autentikasi, sesi, CSRF, redirect, TOTP, dan kode pemulihan punya rumah kanonik di FR-AUTH. Model ancaman dan kontrol desain: SDD §6.

| ID | Requirement | Prio | Cfg |
|---|---|---|---|
| NFR-SEC-01 | Password harus disimpan sebagai hash di database, bukan plaintext dan bukan di repo atau environment (FR-AUTH-08). | MVP | — |
| NFR-SEC-02 | Sesi server-side harus memiliki masa berlaku, logout, dan invalidasi saat password berubah (FR-AUTH-05). | MVP | — |
| NFR-SEC-03 | HTTPS wajib untuk akses publik (mis. lewat reverse proxy dengan sertifikat otomatis). | MVP | — |
| NFR-SEC-04 | Endpoint login (password, dan bila TOTP aktif TOTP serta kode pemulihan) harus dibatasi lajunya dengan angka terukur: pembatas per IP (5 kegagalan/15 menit), per akun (20 kegagalan/60 menit), dan pembatas tahap TOTP per akun (10 kode TOTP/kode pemulihan salah/60 menit, berlaku lintas IP) yang hanya berlaku bila TOTP aktif. Aktivasi TOTP dari Pengaturan memakai pembatas per akun (5 kode TOTP salah/15 menit) (FR-AUTH-09, FR-AUTH-13). Pembatas per IP memakai alamat IP klien nyata dan tidak dapat dilewati dengan memalsukan header IP dari luar proxy internal. | MVP | T |
| NFR-SEC-05 | Data berikut tidak boleh diinput sama sekali: nama lengkap, alamat rumah, nomor telepon, email pribadi, NIK, foto, status pernikahan, agama, data keluarga. Alamat email penerima notifikasi bukan bagian profil: ia konfigurasi di bagian Email halaman Pengaturan (FR-NOTIF-18). | MVP | — |
| NFR-SEC-06 | Hanya tahun lahir dan kota/wilayah domisili yang boleh diinput sebagai data dasar. | MVP | — |
| NFR-SEC-07 | **Payload LLM harus minim per field.** Ekstraksi tidak menerima profil. Analisis menerima: hard/soft skill; pengalaman (ID entri buram, posisi, deskripsi, teknologi; tanpa perusahaan/tanggal/durasi); proyek (ID entri buram, deskripsi, teknologi; tanpa nama); pendidikan (jenjang, jurusan kanonik, status studi; tanpa institusi/IPK/tahun lulus); sertifikasi (nama, issuer; tanpa tahun); target posisi. **Tidak dikirim:** tahun lahir, domisili, preferensi, bidang target, nilai gerbang, institusi, IPK, tahun lulus, tanggal, nama perusahaan, durasi. | MVP | — |
| NFR-SEC-08 | Rahasia aplikasi (kunci API LLM, kredensial SMTP) dan rahasia TOTP (FR-AUTH-13) harus disimpan terenkripsi di database dengan kunci aplikasi, dan rahasia pada pengaturan bersifat write-only (FR-SETTINGS-13); data tertunda pendaftaran TOTP di `/setup` (rahasia TOTP terenkripsi `APP_KEY`, password dan kode pemulihan hanya hash) atau aktivasi TOTP dari Pengaturan (rahasia TOTP terenkripsi `APP_KEY`) hanya berada di sesi server sampai kode valid (FR-AUTH-10, FR-AUTH-11). Jalur lewati `/setup` tidak membuat data tertunda dan langsung menulis akun tanpa TOTP atau kode pemulihan. Kredensial infrastruktur (database, kunci aplikasi, penyimpanan backup, kunci privat enkripsi backup) tetap di konfigurasi lingkungan server, bukan di repo. Rahasia tidak boleh tampil di layar setelah disimpan atau masuk log. | MVP | — |
| NFR-SEC-09 | Teks lowongan diperlakukan sebagai input tidak tepercaya. Prompt injection harus diuji (FR-AI-22); keluaran LLM plain text; URL dari LLM dibuang; string canary dipakai untuk uji kebocoran. | MVP | — |
| NFR-SEC-10 | Log tidak boleh memuat isi profil/deskripsi lowongan; hanya token/biaya dan metadata; retensi 30 hari; secret di-redact (termasuk rahasia TOTP, kode pemulihan, data tertunda `/setup`, dan data tertunda aktivasi TOTP). Isi permintaan/jawaban LLM tidak dicatat (FR-LLM-15). Satu-satunya pengecualian adalah kode setup akun (FR-AUTH-10), yang boleh tercetak di log/keluaran CLI hanya sampai kode setup dipakai untuk mengaktifkan akun. | MVP | T |
| NFR-SEC-11 | Semua request pengubah state harus dilindungi CSRF (FR-AUTH-06). | MVP | — |
| NFR-SEC-12 | Redirect `next` setelah login hanya boleh same-origin relative path (FR-AUTH-07). | MVP | — |
| NFR-SEC-13 | Memilih penyedia LLM yang tidak memakai data untuk training adalah **tanggung jawab pemilik** dan dijelaskan di dokumentasi; sistem tidak dapat memverifikasinya dan tidak memiliki flag persetujuan di pengaturan. Zero-retention bersifat best effort dan diperiksa terhadap konflik dengan prefix caching/batch; data tetap diminimalkan (NFR-SEC-07). Hal yang sama berlaku untuk penyedia email: memilih penyedia yang kebijakan penyimpanan isi pesannya dapat diterima adalah tanggung jawab pemilik; sistem menjaga isi email tetap minim (plain text, tanpa token pada link). | MVP | — |
| NFR-SEC-14 | Lowongan kedaluwarsa harus disimpan 6 bulan lalu dipurge; data turunannya ikut terhapus, **kecuali** `ai_job_usage_days`, metadata `llm_calls`, dan outbox non-pending yang dipertahankan lalu dipurge eksplisit setelah 6 bulan. | MVP | T |
| NFR-SEC-15 | **Anti-SSRF.** Collector dan Tes sumber hanya boleh mengakses URL berskema `http`/`https`. Tujuan harus ditolak bila mengarah ke alamat private, loopback, link-local, metadata cloud, atau alamat internal lain (termasuk jaringan Docker/Tailscale dan database di server yang sama). Pemeriksaan dilakukan pada URL awal, pada **setiap redirect**, dan pada alamat IP hasil resolusi DNS yang benar-benar dipakai untuk koneksi (agar tidak terkecoh DNS rebinding). Jumlah redirect maksimal 5. Penolakan dicatat dan tampil sebagai alasan di hasil Tes/crawl. Sebagai lapisan utama, koneksi keluar dari komponen pengumpul ke alamat private, loopback, link-local, metadata cloud, atau alamat internal lain harus gagal di tingkat jaringan, kecuali koneksi ke database pada port 3306; pemeriksaan tingkat aplikasi tetap berlaku. Aturan alamat yang sama berlaku untuk koneksi ke penyedia LLM dan host SMTP kecuali mode alamat lokal diaktifkan eksplisit di konfigurasi lingkungan server (NFR-SEC-18). | MVP | T |
| NFR-SEC-16 | **Konten lowongan dari luar tidak tepercaya.** Isi lowongan (judul, deskripsi, kutipan) harus selalu tampil di web dan email sebagai **teks biasa**; HTML mentah tidak dirender. Tautan keluar ke URL lowongan asli harus memakai `rel="noopener noreferrer"`. Render peramban headless harus berjalan tanpa izin unduh file dan dengan sandbox peramban aktif. **Render tidak pernah dijalankan tanpa sandbox**; bila sandbox penuh tidak tersedia di lingkungan produksi, jalur render dinonaktifkan seluruhnya dan hanya fetch statis yang dipakai. Pada mode itu, penemuan statis yang memerlukan render menandai sumber `butuh_render` dan menggagalkan tes/crawl dengan alasan butuh render; bila teks statis sebuah lowongan <300 karakter: (a) bila sumber bertanda `butuh_render`, sumber digagalkan dengan alasan butuh render, (b) selain itu lowongan langsung `tidak_dapat_dinilai` dengan alasan `teks_pendek` tanpa panggilan LLM (FR-AI-06). | MVP | — |
| NFR-SEC-17 | Data ke halaman web harus dikirim lewat objek dengan field eksplisit, tidak pernah model utuh; `dangerouslySetInnerHTML` dilarang untuk konten lowongan. | MVP | — |
| NFR-SEC-18 | **Pengamanan rahasia dan tujuan koneksi.** Karena pengaturan dapat diubah lewat web, akun web yang bobol tidak boleh dapat mengarahkan rahasia atau koneksi ke tujuan penyerang atau ke jaringan internal: rahasia terenkripsi dan write-only, konfirmasi password dan input ulang rahasia saat tujuan diganti (FR-SETTINGS-13); base URL LLM wajib https; alamat privat, loopback, dan link-local untuk LLM dan SMTP ditolak (diperiksa di setiap koneksi) kecuali mode alamat lokal diaktifkan eksplisit di konfigurasi lingkungan server (di luar web; default mati); port SMTP dibatasi ke 25, 465, 587, dan 2525; komponen pengumpul tidak boleh dapat membaca rahasia, tabel `settings`, atau `reference_items` (FR-SETTINGS-13). | MVP | T |

#### 3.2.2 Kepatuhan pengumpulan data (NFR-COMP)

| ID | Requirement | Prio | Cfg |
|---|---|---|---|
| NFR-COMP-01 | Sistem tidak boleh melewati autentikasi atau proteksi akses. | MVP | — |
| NFR-COMP-02 | Sistem harus mempertimbangkan ketentuan penggunaan, robots.txt, dan kebijakan akses sumber, dengan agen pengguna yang jujur. Tidak semua website harus bisa di-scrape. | MVP | — |
| NFR-COMP-03 | robots.txt 404 dianggap mengizinkan; error 5xx atau timeout dianggap melarang crawl dan dihitung sebagai error sementara collector (bukan kegagalan robots permanen). Aturan berlaku untuk fetch statis maupun render. Hasil 404 dan aturan yang berhasil dicache 24 jam; hasil 5xx/timeout dicache maksimal 1 jam. | MVP | — |

#### 3.2.3 Transparansi dan kualitas AI (NFR-AI)

| ID | Requirement | Prio | Cfg |
|---|---|---|---|
| NFR-AI-01 | Setiap hasil AI harus dapat ditelusuri ke informasi lowongan dan data profil yang menjadi dasarnya, termasuk kutipan, ID entri buram, versi prompt/model/profil/aturan, dan tanggal acuan. | MVP | — |
| NFR-AI-02 | Confidence Level harus dibedakan dari Match Score (tiga tingkat Tinggi/Sedang/Rendah) dan hanya ditampilkan untuk lowongan berskor; `tidak_dapat_dinilai` menampilkan alasan. | MVP | — |
| NFR-AI-03 | Pengguna memegang keputusan akhir; Match Score hanya indikator prioritas. | MVP | — |
| NFR-AI-04 | Versi tervalidasi harus dicatat dan hasil AI harus dapat direproduksi dari versi prompt/model/profil/aturan serta tanggal acuan yang tersimpan; durasi/total pengalaman tidak dihitung ulang diam-diam saat pengiriman. Pengaturan yang berlaku saat analisis dan evaluasi disimpan sebagai versi append-only (FR-SETTINGS-15) sehingga nilai lama tetap dapat dibuka walau pengaturan sudah berubah. | MVP | — |
| NFR-AI-05 | Tidak boleh ada rekomendasi tanpa reasoning; kutipan gerbang wajib 100% valid. | MVP | — |

#### 3.2.4 Efisiensi biaya (NFR-COST)

| ID | Requirement | Prio | Cfg |
|---|---|---|---|
| NFR-COST-01 | LLM tidak boleh dipanggil tanpa alasan jelas; proses deterministik ditangani backend. | MVP | — |
| NFR-COST-02 | Strategi hemat token harus diterapkan: caching hasil, content hash, tidak menganalisis ulang bila konten tidak berubah, prompt minimization, structured output, dua tingkat model, prefix caching profil. Batch processing untuk backfill ditunda (FR-AI-21). | MVP (batch Ditunda) | — |
| NFR-COST-03 | Tes sumber tidak boleh memanggil LLM (FR-SOURCE-07). | MVP | — |
| NFR-COST-04 | Biaya AI harus dipantau lewat log per tahap: ekstraksi diukur di M3, analisis di M4 (token bila harga kosong, FR-LLM-09). Tidak ada halaman biaya di MVP. **Target US$10/bulan** (rentang pengaturan 0,01–1000,00 USD/bulan; dasar kuota efektif harian); **cap awal US$15/bulan** (rentang pengaturan 0,01–1000,00 USD/bulan; batas keras; target ≤ cap). | MVP | M |
| NFR-COST-05 | Batas analisis AI harian (FR-COLLECT-16) dihitung per **lowongan unik** per hari dan direset 00:00 WIB; retry validasi dan kegagalan provider tidak menambah kuota. Pengecekan ulang sitemap dan Tes sumber tidak memakai LLM. Panggilan uji evaluasi tidak diblokir hard stop biaya operasional tetapi tetap dicatat. | MVP | — |
| NFR-COST-06 | **Degradasi biaya:** ambang peringatan (default 80% dari cap, rentang 1–99, dapat diatur di Operasional, FR-SETTINGS-14) → peringatan dan jeda backfill/re-analysis; 100% cap → stop semua panggilan LLM operasional (kecuali uji evaluasi). Notifikasi lowongan yang sudah dianalisis tetap berjalan (FR-SETTINGS-08). Cek anggaran memakai reservasi sebelum tiap panggilan; batch dihitung saat submit (setelah batch API aktif). Satu pesan operasional per ambang biaya dengan kunci `budget:{tanggal}:{warning\|100}` (FR-NOTIF-15). Bila harga model kosong, ambang ini nonaktif (FR-LLM-09). | MVP | M |
| NFR-COST-07 | Harga model opsional pada profil LLM (FR-LLM-09), dengan cadangan cap token. | MVP | M |
| NFR-COST-08 | Biaya blended rata-rata harus ≤US$0,005 per lowongan. Lowongan ter-prefilter hanya menanggung biaya ekstraksi; angka ini dipakai menurunkan kuota efektif, bukan memblokir satu panggilan. | MVP | M |

#### 3.2.5 Kegunaan dan performa (NFR-UX)

| ID | Requirement | Prio | Cfg |
|---|---|---|---|
| NFR-UX-01 | Web harus dapat digunakan dengan nyaman dari HP (responsif), karena sering dibuka dari link di email notifikasi. | MVP | — |
| NFR-UX-02 | UI harus minimal dan tidak overengineered. | MVP | — |
| NFR-UX-03 | Sistem harus menghindari information overload: hanya lowongan relevan yang dinotifikasi. | MVP | — |
| NFR-UX-04 | Badge dan label harus konsisten: **Antre**, **Gagal ambil detail**, **Gagal analisis**, **Perlu analisis ulang**, **Tidak dapat dinilai**, **Ter-exclude**, **Validitas tidak diketahui**, **Duplikat**, **Multi-posisi**, **Level tidak diketahui**, **Jenis tidak diketahui**, **Profil versi lama**, **Prompt/model versi lama**, **Profil belum lengkap**, **Dianalisis terlambat**, **Skor dibatasi peran** (FR-LIST-10). State mentah pipeline hanya tampil di detail; daftar memakai grup "Status pemrosesan". | MVP | — |
| NFR-UX-05 | Daftar harus memakai pagination 25 item per halaman, server-side. | MVP | T |
| NFR-UX-06 | Banner harus menampilkan status efektif `job_notifications` dan alasan bila mati (release gate belum lulus, pause kualitas, profil belum lengkap, kanal email belum terkonfigurasi, atau kanal email dijeda), serta alasan pause dan syarat resume (FR-SETTINGS-08, FR-NOTIF-14). Jeda biaya ditampilkan sebagai banner terpisah karena tidak mematikan notifikasi. Bagian pengaturan yang belum dikonfigurasi (profil LLM, email) juga tampil sebagai banner dengan tautan ke bagiannya (FR-SETTINGS-12). | MVP | — |
| NFR-UX-07 | Bahasa antarmuka web adalah **Bahasa Indonesia**; multi-bahasa dan zona waktu selain WIB ditunda (§3.5.2). | MVP | — |
| NFR-UX-08 | Halaman daftar lowongan harus terbuka dalam ±2 detik pada kondisi normal (satu pengguna, data MVP). | MVP | T |
| NFR-UX-09 | Ukuran JS awal halaman daftar harus ≈300 KB gzip dan diperiksa otomatis di CI. | MVP | T |

#### 3.2.6 Keandalan dan operasional (NFR-OPS)

Rancangan infrastruktur dan prosedur: SDD §7.

| ID | Requirement | Prio | Cfg |
|---|---|---|---|
| NFR-OPS-01 | Sistem harus di-deploy di VPS sejak **M1** memakai lingkungan kontainer yang sama dengan lokal, bukan hanya di M8; hardening penuh (Tailscale, monitoring) boleh menyusul. | MVP | — |
| NFR-OPS-02 | Akses harus lewat internet publik dengan opsi tambahan lewat Tailscale. Menutup akses publik dan memakai Tailscale saja tidak boleh mengharuskan perubahan aplikasi. | MVP | — |
| NFR-OPS-03 | Kegagalan sumber harus ditangani tanpa menghentikan sumber lain, dan statusnya terlihat di halaman Sumber (FR-COLLECT-12). | MVP | — |
| NFR-OPS-04 | Proyek open source berlisensi **MIT**; dependensi dibatasi lisensi yang kompatibel. | MVP | — |
| NFR-OPS-05 | Sistem harus berjalan di VPS 2 core, 4 GB RAM, swap 1–2 GB. Komponen pengumpul harus terisolasi dari aplikasi web dengan batas memori sendiri; render hanya satu pada satu waktu dan tidak memuat gambar/font/media. Komponen pengumpul harus lulus kriteria M2: puncak memori ≤1,0 GB saat satu render dan satu crawl berjalan bersamaan; cadangan pertama bila gagal adalah satu proses collector aktif selama render, dan opsi lain (layanan render terpisah atau menonaktifkan render) mengikuti SDD. Proses evaluasi (FR-LLM-17) berjalan terpisah dari antrean lain dan tidak boleh mengganggu antrean lain; batas memori proses evaluasi ditetapkan di SDD. Rincian: SDD §3.4, §7.3, §7.9, §8.7, §8.9, §9.3. | MVP | — |
| NFR-OPS-06 | Runtime monitor AI **global** harus berjalan sesuai FR-AI-27; melewati ambang → jeda notifikasi dan satu pesan operasional. Monitor per sumber ditunda (FR-SOURCE-18). Pengaturan divalidasi saat simpan (FR-LLM-12, FR-SETTINGS-06). | MVP (per sumber Ditunda) | T |
| NFR-OPS-07 | Notifikasi lowongan memakai status efektif turunan, bukan toggle manual; pesan operasional memakai status turunan terpisah (bukan toggle manual) (FR-NOTIF-10, FR-SETTINGS-08/09, FR-AI-24). | MVP | — |
| NFR-OPS-08 | Backup terenkripsi harian off-site (S3-compatible) dengan retensi 7 harian + 4 mingguan. Kunci privat enkripsi backup dan kunci aplikasi disimpan di password manager, tidak bersama backup; hilangnya kunci aplikasi membuat rahasia di database tidak terbaca dan harus diinput ulang. Restore test di akhir M1 lalu bulanan. | MVP | T |
| NFR-OPS-09 | Ketersediaan bersifat **usaha terbaik** (satu VPS, tanpa jaminan uptime). Error aplikasi web dan job latar belakang harus tercatat di log (NFR-SEC-10) dengan request/job ID agar dapat ditelusuri. Sistem harus menyediakan pemeriksaan kesehatan tanpa login yang hanya mengembalikan status ok/gagal dan tidak memuat data. | MVP | — |

#### 3.2.7 Teknologi (NFR-TECH)

| ID | Requirement | Prio | Cfg |
|---|---|---|---|
| NFR-TECH-01 | Pilihan teknologi (framework, front-end, basis data, antrean, topologi container, CI/CD, distribusi) mengikat sesuai keputusan di SDD §3.11 dan Lampiran A (E1–E60); SRS tidak mengulangnya. Model LLM dipatok dengan ID tetap per profil; evaluasi dapat dijalankan dari web atau CLI (FR-AI-21, FR-LLM-17, FR-AI-29). | MVP | — |

#### 3.2.8 Model kapasitas pipeline

Model kapasitas menghubungkan laju lowongan baru dengan kuota efektif harian (FR-COLLECT-16) untuk mengetahui apakah pipeline sanggup menganalisis lowongan baru dalam jendela kandidat 3×24 jam waktu efektif (FR-NOTIF-08, FR-NOTIF-11). Semua angka contoh di bawah adalah **asumsi, belum terukur** sampai spike pengukuran mengisi TBD-01.

- `lowongan_baru_per_hari = jumlah_sumber_aktif × rata-rata_lowongan_baru_per_sumber_per_hari`
- `kebutuhan_kuota = lowongan_baru_per_hari × (1 − rasio_prefilter_dan_dikecualikan)`
- `kuota_efektif = max(1, min(ai_daily_cap, floor(target_biaya_bulanan ÷ biaya_rata_rata_per_lowongan ÷ 30)))` (FR-COLLECT-16; mode token: `ai_daily_cap`). Bila hasil hitung minimum 0, kuota efektif ditetapkan 1 dan UI menampilkan peringatan.
- **Syarat sehat:** `kebutuhan_kuota ≤ 80% × kuota_efektif` (margin 20% tetap di kode, tingkat T, FR-SETTINGS-14).

Contoh (asumsi, belum terukur): 5 sumber × 8 lowongan baru/hari = 40 lowongan baru/hari; rasio prefilter dan dikecualikan 30% → kebutuhan kuota = 28/hari; dengan target US$10/bulan dan biaya US$0,005 per lowongan, kuota efektif = 66/hari; 28 ≤ 80% × 66 = 52,8 → sehat.

Bila syarat sehat tidak terpenuhi, peringatan indikator kapasitas (FR-COLLECT-22) tampil di web. Backfill tidak boleh menambah beban lowongan baru (FR-COLLECT-20); pilihan pemilik: menaikkan target biaya (kuota efektif), mengurangi sumber aktif, atau menerima lebih banyak badge "Dianalisis terlambat".

---

### 3.3 External Interface Requirements

Bagian ini hanya memetakan setiap antarmuka ke requirement yang mengaturnya. Rute web, protokol, skema, dan perintah CLI dirancang di **SDD §5**.

| Antarmuka | Jenis | Aturan yang berlaku | Rancangan |
|---|---|---|---|
| Web app (pemilik) | Pengguna | Seluruh pengaturan non-infrastruktur diatur di sini (FR-SETTINGS-02, 10–16); Responsif dan berbahasa Indonesia (NFR-UX-01, 07); login wajib (FR-AUTH-03); isi lowongan sebagai teks biasa (NFR-SEC-16); data ke halaman lewat field eksplisit (NFR-SEC-17); performa dan bundel (NFR-UX-08, 09); pagination (NFR-UX-05) | SDD §2.3, §2.4, §5.2 |
| CLI (pemilik) | Pengguna | `user:reset` (FR-AUTH-12); `llm:check` (FR-LLM-13); `notify:check` (FR-NOTIF-18); evaluasi (juga tersedia di web, FR-LLM-17); `--debug-dump` yang hanya CLI (FR-LLM-15) | SDD §5.8 |
| Situs career | Perangkat lunak / komunikasi | Hanya akses publik, hormati robots.txt, jeda dan batas kesopanan, anti-SSRF (FR-COLLECT-08, FR-SOURCE-11, NFR-COMP-01–03, NFR-SEC-15) | SDD §5.3, §6.6 |
| Penyedia LLM | Perangkat lunak / komunikasi | Dua jenis endpoint, dua slot, https, kemampuan wajib, kunci terenkripsi di database dan write-only (FR-LLM-01–18); payload minim (NFR-SEC-07) | SDD §5.4, §5.7 |
| Penyedia email (SMTP) | Perangkat lunak / komunikasi | Satu arah, plain text tanpa HTML, SMTP satu-satunya transport MVP, retry dan pause, plafon harian wajib (FR-NOTIF-01, 13, 14, 17, 18) | SDD §5.5 |
| Penyimpanan S3-compatible | Perangkat lunak / komunikasi | Backup terenkripsi (NFR-OPS-08) | SDD §5.6, §7.7 |

Tidak ada antarmuka perangkat keras khusus. Tidak ada API publik untuk pihak ketiga dan tidak ada webhook masuk.

**Kategori kualitas lain** (padanan butir Perforce 3.3.1–3.3.5): performa → NFR-UX-08/09, NFR-COST-08, FR-COLLECT-07/08; keselamatan (*safety*) → tidak ada requirement keselamatan fisik; risiko kegagalan fungsional dikelola di §4.4; keamanan → §3.2.1; atribut kualitas → §3.2.3, §3.2.5, §3.2.6; aturan bisnis → §3.4.

### 3.4 Aturan bisnis

Ringkasan satu baris; aturan lengkap ada di requirement yang dirujuk dan berlaku bila ada beda.

| ID | Aturan (ringkas) | Rujukan kanonik | Prio |
|---|---|---|---|
| BR-01 | Field unknown menurunkan confidence, bukan skor. | FR-AI-09, FR-AI-16 | MVP |
| BR-02 | Batas umur dicek backend, bukan LLM; umur tidak masuk prompt. | FR-AI-11 | MVP |
| BR-03 | Lowongan relevan yang eligible dinotifikasi; semua lowongan disimpan. | FR-NOTIF-08, FR-JOB-07 | MVP |
| BR-04 | Sumber hanya dijalankan penjadwal jika berstatus Aktif. | FR-SOURCE-10 | MVP |
| BR-05 | Hanya perubahan field inti profil yang dapat memicu analisis ulang; perubahan pengaturan dan perubahan karena waktu tidak. | FR-PROFILE-03 | MVP |
| BR-06 | Syarat notifikasi lowongan: `first_seen` saat profil lengkap, bukan backfill, dianalisis ≤3 hari waktu efektif, aktif, versi profil terbaru, belum pernah dikirim. | FR-NOTIF-08 | MVP |
| BR-07 | Kedaluwarsa dari deadline, 404/410, soft-404 dua kali, atau 3 crawl lengkap tanpa kemunculan; soft-404 pertama → `tidak diketahui`. | FR-COLLECT-10, FR-JOB-11 | MVP |
| BR-08 | Tes sumber tidak menyimpan lowongan dan tidak memanggil LLM. | FR-SOURCE-07 | MVP |
| BR-09 | Saat profil belum lengkap, ekstraksi tetap berjalan; matching dan analisis ditunda. | FR-AI-19, FR-COLLECT-17 | MVP |
| BR-10 | Hanya gerbang keras yang mengecualikan; skill dan tahun pengalaman hanya memengaruhi skor. | FR-AI-12, FR-AI-14 | MVP |
| BR-11 | Prefilter mengecualikan yang jelas tidak relevan; ragu = lolos; bidang dibandingkan dengan bidang target di profil. | FR-AI-15 | MVP |
| BR-12 | Requirement ambigu di lowongan keluar dari penyebut; yang tidak ditemukan di profil bernilai 0 dan tetap di penyebut. | FR-AI-05, FR-AI-09 | MVP |
| BR-13 | Skor profil versi lama tidak memicu notifikasi; skor prompt/model versi lama boleh dengan badge web. | FR-NOTIF-12 | MVP |
| BR-14 | Threshold dievaluasi saat kirim; tidak ada pengiriman ulang. | FR-NOTIF-07/08, FR-SETTINGS-05 | MVP |
| BR-15 | Evaluasi recall/precision adalah kriteria sukses MVP; hold-out agregat saja; dua run gate = satu evaluasi (hanya uji konsistensi). | FR-AI-23 | MVP |
| BR-16 | Notifikasi lowongan efektif hanya menyala bila release gate lulus, tidak ada pause kualitas, profil lengkap, dan kanal email terkonfigurasi serta tidak dijeda (FR-SETTINGS-08); jeda biaya bukan syarat; pesan operasional memakai status turunan terpisah. | FR-AI-24, FR-NOTIF-10, FR-SETTINGS-08 | MVP |
| BR-17 | Kegagalan precision notifikasi atau safety menjeda semua notifikasi; kegagalan kualitas lain hanya membatasi ke Sangat Cocok. | FR-AI-24 | MVP |
| BR-18 | Keluaran LLM plain text; URL dari LLM dibuang; email notifikasi tanpa bagian HTML dan tanpa pelacakan yang diminta sistem. | FR-AI-20, FR-NOTIF-13 | MVP |
| BR-19 | Belum pernah lengkap = mute; pernah lengkap lalu tidak lengkap = pause; jendela per lowongan dari waktu efektif. | FR-NOTIF-11 | MVP |
| BR-20 | Runtime monitor global dapat menjeda notifikasi lowongan; crawl/analisis tetap berjalan. | FR-AI-27 | MVP |
| BR-21 | Setelan operasional (M) dan daftar acuan (D) diubah tanpa membuka requirement; penilaian lanjutan (S) terikat release gate; dua siklus gagal karena sebab struktural membuka requirement terkait. | FR-AI-25, FR-SETTINGS-14 | MVP |
| BR-22 | `tidak diketahui` hanya untuk soft-404 dicurigai atau sumber nonaktif/bermasalah >14 hari; tidak menjeda jendela dan tidak menarik notifikasi terkirim. | FR-JOB-10/12 | MVP |
| BR-23 | Duplikat disimpan dengan referensi ke primary, disembunyikan default, hanya primary dinotifikasi. | FR-JOB-13/16, FR-NOTIF-16 | Ditunda |
| BR-24 | Cap peran membatasi skor akhir; skor mentah tetap disimpan; lowongan kena cap masuk audit false exclusion. | FR-AI-05, FR-AI-23 | MVP |
| BR-25 | Payload LLM minim; durasi/total pengalaman dihitung backend dari tanggal acuan; ID entri buram stabil; tidak ada `fresh_graduate`. | NFR-SEC-07, FR-AI-28, FR-PROFILE-12 | MVP |
| BR-26 | Jeda biaya hanya menghentikan panggilan LLM; notifikasi lowongan yang sudah dianalisis tetap berjalan. | FR-SETTINGS-08, NFR-COST-06 | MVP |
| BR-27 | Rahasia di database bersifat write-only dan terenkripsi; mengganti tujuan koneksi mewajibkan password dan input ulang rahasia. | FR-SETTINGS-13, NFR-SEC-18 | MVP |
| BR-28 | Perubahan penilaian lanjutan mematikan notifikasi lowongan sampai evaluasi lulus; perubahan daftar acuan dan setelan operasional tidak. | FR-SETTINGS-14, FR-SETTINGS-10 | MVP |
| BR-29 | Parameter keamanan, kesopanan crawl, retensi, dan target kualitas tetap di kode dan tidak dapat diubah dari web. | FR-SETTINGS-14 | MVP |

### 3.5 Fase rilis dan prioritas

#### 3.5.1 Milestone MVP sampai notifikasi email menyala

Isi tiap milestone di tingkat kemampuan. Kriteria teknis "selesai" per milestone ada di SDD §8.9; kriteria penerimaan alur ada di Lampiran B.

| Milestone | Kemampuan yang dihasilkan | AC |
|---|---|---|
| M1 — Fondasi web dan deploy | Auth dan sesi (akun dibuat lewat kode setup; TOTP aktif secara default tetapi dapat dilewati sebelum rahasia dibuat; jalur lewati langsung mengaktifkan akun tanpa TOTP atau kode pemulihan; data `/setup` tertunda hanya di sesi server untuk jalur TOTP; kode pemulihan sekali pakai; login dua langkah hanya bila TOTP aktif; aktivasi TOTP dari Pengaturan → Akun dengan password saat ini, kode valid, 10 kode pemulihan sekali, dan pembatalan sesi lain; FR-AUTH-10, FR-AUTH-11, FR-AUTH-13), rate limit login (per IP, per akun, dan pembatas tahap TOTP per akun hanya bila TOTP aktif, ditambah pembatas aktivasi TOTP per akun) memakai IP klien nyata di belakang Caddy, profil 9 kelompok, kerangka pengaturan (default di kode, override di database, rahasia terenkripsi, versi append-only) dengan bagian Akun, Operasional, dan Daftar acuan (termasuk impor YAML daftar acuan; FR-SETTINGS-11), kartu Setup, source registry, UI responsif berbahasa Indonesia; deploy VPS dengan HTTPS, CI/CD, cek anggaran bundel, backup harian dan restore test | AC-01 |
| M2 — Collection | Collector dengan anti-SSRF, Tes sumber, filter, dedupe URL, batas dan kunci crawl, penyimpanan lowongan (`first_seen` saat detail berhasil), peringatan crawl terpotong; verifikasi sandbox render peramban headless (bila sandbox penuh tidak tersedia, jalur render dinonaktifkan dan hanya fetch statis yang dipakai, NFR-SEC-16); pengaturan crawl di web dan pembatasan akses data agar collector tidak dapat membaca rahasia | AC-02 |
| M3 — Extraction | Sanitasi teks, hash, adapter dua jenis endpoint LLM, bagian LLM di Pengaturan (profil, Tes koneksi), ekstraksi AI (termasuk bidang dan wilayah), state pipeline, batas harian, antrean; pengukuran biaya ekstraksi (atau token) | AC-06 |
| M4 — Matching dan scoring | Prefilter, skor requirement-driven, cap peran, gerbang, confidence, bagian Penilaian lanjutan, daftar/detail/filter, re-analysis; pengukuran biaya analisis (atau token) | AC-03, AC-04 |
| M5 — Evaluation gate | evaluasi lewat web dan CLI dengan perilaku gate yang sama, snapshot profil evaluasi di fixtures, `fixtures_hash`, set uji tervalidasi, uji injeksi dan stabilitas, audit false exclusion, dua run berurutan otomatis dalam satu grup, aturan satu evaluasi pada satu waktu dan batas durasi run (default 6 jam, T), catatan versi tervalidasi; time-box 3 minggu (FR-AI-24) | — |
| M6 — Notification dry-run | Pembangun pesan individual/digest, jendela kandidat berbasis waktu efektif, anti-duplikat, log "kandidat kedaluwarsa tanpa terkirim", pengecekan versi, email plain text tanpa HTML, bagian Email di Pengaturan (SMTP, email uji), plafon harian wajib default 100, `notify:check`, status notifikasi lowongan turunan | — |
| M7 — Notifikasi email live | Individual Sangat Cocok dan digest Cocok; notifikasi lowongan menyala; runtime monitor global dan pesan status | AC-05 |
| M8 — Hardening dan ops | Hardening, monitoring biaya, opsi Tailscale, restore test bulanan, retensi log/data | — |

**Status notifikasi:** notifikasi lowongan mati sampai M7 (FR-NOTIF-10); pesan operasional hidup sejak kanal email terkonfigurasi (FR-NOTIF-18, FR-SETTINGS-09).

#### 3.5.2 Daftar ditunda (setelah M7)

Baris requirement bertanda **Ditunda** tetap ada agar keputusan tidak hilang.

| Item | Requirement terdampak | Pengaman di MVP | Dimulai bila |
|---|---|---|---|
| Batch API untuk backfill | FR-AI-21, FR-AI-26 (bagian batch), NFR-COST-02/06 | Backfill lewat jalur normal di bawah kuota harian dan backlog guard | M7 live dan biaya backfill terbukti memberatkan |
| Auto-stop notifikasi per sumber | FR-SOURCE-18, FR-SOURCE-02 (flag) | Runtime monitor global (FR-AI-27) | Setelah satu bulan operasi dan ada sumber yang kualitasnya menyimpang |
| Dedupe lanjutan 30 hari | FR-JOB-13/16, FR-LIST-12, FR-NOTIF-16, BR-23 | Dedupe URL terkanonikalisasi (FR-COLLECT-02) | Setelah terlihat duplikat nyata yang lolos dedupe URL |
| Tombol "Abaikan" dan "Skor ini keliru" | FR-LIST-14 | — | Setelah M7, bila diperlukan untuk kalibrasi |
| Paket preset per negara/bidang | FR-SETTINGS-11 (bagian preset) | Impor/ekspor YAML antar pengguna (FR-SETTINGS-11) | Setelah M7, bila bidang/negara lain mulai memakai |
| Multi-bahasa UI dan zona waktu selain WIB | NFR-UX-07 | UI Bahasa Indonesia, WIB | Setelah ada kebutuhan pengguna di luar Indonesia |
| Penyedia LLM cadangan otomatis | FR-LLM-16 | Jeda dan coba lagi (FR-AI-26); 401/402/403 berhenti (FR-LLM-14) | Setelah M7, bila gangguan penyedia sering terjadi |
| Perkiraan biaya dari panjang teks dan batas token bulanan opsional | FR-LLM-05, FR-LLM-09 | Penyedia tanpa laporan token tidak didukung; harga belum lengkap = mode token (batas biaya nonaktif) | Setelah M7, bila diperlukan |
| Adapter khusus platform ATS (endpoint JSON publik) | FR-COLLECT-01 | Urutan feed/sitemap → heuristik HTML → render + JSON-LD | Bila situs career populer butuh jalur khusus |
| Unggah fixtures evaluasi lewat web | FR-LLM-18 | Fixtures diisi sekali di folder server | Bila fixtures ternyata sering berubah |
| Membuka parameter tingkat T tertentu ke web (mis. batas crawl, jendela kandidat) | FR-SETTINGS-14 | Tetap di kode | Bila ada kebutuhan nyata untuk menyetelnya |

---

## 4. Other Requirements

### 4.1 Persyaratan data

Rancangan tabel, enumerasi, dan transaksi ada di **SDD §4**. Persyaratan yang harus dipenuhi desain data:

| Kebutuhan | Requirement |
|---|---|
| Hasil analisis dapat direproduksi dan ditelusuri | NFR-AI-01, NFR-AI-04, FR-AI-03, FR-AI-17 |
| Data pribadi diminimalkan | NFR-SEC-05–07 |
| Retensi: lowongan 6 bulan setelah kedaluwarsa lalu dipurge beserta data turunan; log 30 hari | NFR-SEC-14, NFR-SEC-10 |
| Lowongan tidak hilang dan notifikasi tidak ganda saat proses berhenti di tengah pekerjaan | FR-NOTIF-14, NFR-OPS-03, NFR-OPS-09 |
| Backup terenkripsi dan dapat dipulihkan | NFR-OPS-08 |
| Daftar acuan berversi | FR-SETTINGS-10 |
| Data pendaftaran `/setup` tertunda dan data tertunda aktivasi TOTP tidak menambah kolom state; data `/setup` hanya berada di sesi server untuk jalur TOTP, sedangkan data aktivasi TOTP hanya berada di sesi server sampai kode valid; jalur lewati `/setup` tidak membuat data tertunda | FR-AUTH-10, FR-AUTH-11, FR-AUTH-12, FR-AUTH-13 |
| Impor YAML daftar acuan divalidasi ketat (satu item salah menolak seluruh berkas) dan hanya menulis ke draf sampai Terapkan | FR-SETTINGS-11 |

### 4.2 Persyaratan hukum dan regulasi

- Pengumpulan data situs mengikuti NFR-COMP-01–03 dan FR-SOURCE-11.
- Kebijakan data penyedia LLM adalah tanggung jawab pemilik (NFR-SEC-13).
- Kebijakan penyimpanan isi pesan oleh penyedia email adalah tanggung jawab pemilik (NFR-SEC-13).
- Sistem dipakai pemilik atas datanya sendiri; desain mengikuti semangat perlindungan data pribadi (minimisasi, retensi terbatas, enkripsi backup) lewat NFR-SEC-05–07, 13, 14. Pengguna lain yang menjalankan salinan sendiri bertanggung jawab atas datanya sendiri. Ini bukan nasihat hukum. Sikap lengkap: SDD §6.9.
- Lisensi MIT dan dependensi kompatibel (NFR-OPS-04).

### 4.3 Internasionalisasi dan lokalisasi

Antarmuka Bahasa Indonesia dan zona waktu WIB pada MVP (NFR-UX-07); semua penjadwalan, batas hari kedaluwarsa, dan reset kuota memakai WIB (FR-JOB-11, FR-COLLECT-16). Multi-bahasa dan zona waktu lain ditunda (§3.5.2). Keluaran AI berbahasa Indonesia (FR-AI-20).

### 4.4 Manajemen risiko (FMEA)

Analisis kegagalan **fungsional** produk. Ancaman keamanan (peretasan, SSRF, injeksi, kebocoran rahasia) dikelola di model ancaman SDD §6.1 dan tidak diulang di sini. Skala 1–10; **RPN = Severity × Occurrence × Detection** (Detection tinggi = sulit terdeteksi). Nilai adalah **penilaian awal** yang harus ditinjau pemilik dan diperbarui setelah evaluasi M5 serta bulan pertama operasi.

| # | Mode kegagalan | Dampak | S | O | D | RPN | Mitigasi (requirement) |
|---|---|---|---|---|---|---|---|
| F1 | Lowongan bagus salah dikecualikan oleh prefilter/gerbang | Peluang terlewat | 8 | 4 | 6 | 192 | Ragu = lolos (FR-AI-15); gerbang tegas saja (FR-AI-12–14); target false exclusion dan audit mingguan (FR-AI-23) |
| F2 | Sumber gagal diam-diam karena situs berubah | Lowongan baru tidak terkumpul | 6 | 6 | 5 | 180 | Deteksi penurunan drastis dan 0 link (FR-COLLECT-11/12); status Bermasalah dan pesan operasional (FR-NOTIF-15) |
| F3 | LLM menilai "terpenuhi" tanpa dasar | Skor terlalu tinggi, notifikasi tidak relevan | 6 | 5 | 5 | 150 | Kutipan wajib (FR-AI-08); "terpenuhi palsu" diukur (FR-AI-23); precision notifikasi ≥90% (FR-AI-24) |
| F16 | Hold-out terpakai berulang karena evaluasi mudah dijalankan | Angka evaluasi terlalu optimis; kualitas sebenarnya tidak terukur | 5 | 5 | 6 | 150 | Hold-out per kasus hanya boleh dibuka sekali per perubahan besar prompt/model dan dicatat manual (FR-AI-23); tampilan per kasus hold-out tidak tersedia di aplikasi (FR-AI-29) |
| F17 | Collector kehabisan memori saat render dan crawl berjalan bersamaan | Crawl/render gagal atau dihentikan; lowongan baru tertunda | 5 | 4 | 4 | 80 | Kriteria memori M2: puncak memori ≤1,0 GB saat satu render dan satu crawl berjalan bersamaan (NFR-OPS-05); cadangan pertama satu proses collector aktif selama render; opsi lain layanan render terpisah atau render dinonaktifkan (NFR-SEC-16) |
| F13 | Email notifikasi masuk spam atau tidak terlihat | Peluang hilang karena notifikasi tidak dibaca tepat waktu | 6 | 4 | 6 | 144 | Prasyarat pemilik: subdomain pengirim, SPF/DKIM/DMARC, filter "jangan ke spam" (AS-09); `notify:check` (FR-NOTIF-18); digest harian dan daftar di web sebagai jaring pengaman (FR-NOTIF-04, FR-LIST-02) |
| F4 | Lowongan kedaluwarsa masih tampil aktif (soft-404) | Waktu terbuang melamar yang sudah tutup | 4 | 6 | 5 | 120 | Soft-404 dan recheck (FR-COLLECT-10, FR-SOURCE-19); cek kedaluwarsa saat kirim (FR-NOTIF-08) |
| F5 | Biaya LLM melonjak atau tidak terukur | Anggaran terlampaui | 7 | 4 | 4 | 112 | Kuota harian, backlog guard, ambang peringatan (default 80% dari cap)/100% (FR-COLLECT-16/18, NFR-COST-06); banner bila harga kosong (FR-LLM-09) |
| F6 | Prompt injection mengubah skor atau gerbang | Hasil menyesatkan | 8 | 3 | 4 | 96 | Skor dan gerbang dihitung backend (FR-AI-01, 14); uji injeksi 20 kasus × 3 run dan canary (FR-AI-22) |
| F7 | Model/prompt diganti tanpa validasi ulang | Kualitas turun tanpa disadari | 7 | 3 | 4 | 84 | Versi model terdefinisi (FR-LLM-10); notifikasi mati otomatis sampai lulus (FR-LLM-11, FR-AI-24); runtime monitor (FR-AI-27); penilaian lanjutan terikat release gate (FR-SETTINGS-14) |
| F8 | Profil basi atau tidak lengkap menghasilkan skor menyesatkan | Rekomendasi tidak sesuai | 6 | 4 | 3 | 72 | Jeda analisis dan badge (FR-PROFILE-07); re-analysis saat field inti berubah (FR-PROFILE-03); skor profil lama tidak dinotifikasi (FR-NOTIF-12) |
| F14 | Akun web diambil alih lalu rahasia atau tujuan koneksi diganti | Kunci dan isi lowongan terkirim ke pihak lain; pengaturan dirusak | 9 | 4 | 4 | 144 | Rate limit (per IP, per akun, tahap TOTP per akun hanya bila TOTP aktif, dan aktivasi TOTP per akun 5/15 menit) serta password kuat (FR-AUTH-08, 09); TOTP aktif secara default saat `/setup` tetapi dapat dilewati; akun tanpa TOTP hanya dilindungi password dan rate limit, jadi sarankan password unik dari password manager dan Tailscale; TOTP dapat diaktifkan dari Pengaturan dengan password saat ini, kode valid, 10 kode pemulihan sekali, dan pembatalan sesi lain; kode pemulihan sekali pakai dan anti-replay (FR-AUTH-13); rahasia write-only, konfirmasi password dan input ulang saat tujuan diganti, penolakan alamat internal (FR-SETTINGS-13, NFR-SEC-18); identitas IP klien hanya dari proxy internal (SDD §6.3, §7.4) |
| F9 | Notifikasi ganda atau terlewat | Gangguan atau peluang hilang | 5 | 3 | 4 | 60 | Pengiriman transaksional dan sekali kirim (FR-NOTIF-14); jendela kandidat 3×24 jam waktu efektif (FR-NOTIF-08); kunci dedupe satu kali per jenis per hari WIB (FR-NOTIF-15); status notifikasi lowongan turunan termasuk jeda kanal (FR-SETTINGS-08); banner kanal dijeda menyebut kandidat dapat kedaluwarsa (FR-NOTIF-14) |
| F10 | Penyedia LLM gangguan atau menolak kunci | Analisis tertunda atau berhenti | 6 | 5 | 2 | 60 | Retry dan circuit breaker (FR-AI-26); berhenti tanpa retry pada 401/402/403 dan alert (FR-LLM-14) |
| F11 | Kehilangan data (disk/VPS rusak) | Profil dan riwayat hilang | 9 | 2 | 3 | 54 | Backup harian terenkripsi dan restore test (NFR-OPS-08) |
| F12 | Crawl memicu blokir atau melanggar ketentuan situs | Sumber tidak dapat dipakai, risiko etika | 6 | 3 | 3 | 54 | robots.txt, jeda per domain, batas paralel (FR-COLLECT-08, FR-SOURCE-11, NFR-COMP) |
| F15 | Kunci aplikasi hilang | Rahasia di database tidak terbaca dan harus diinput ulang | 6 | 2 | 3 | 36 | Kunci aplikasi disimpan di password manager bersama kunci privat enkripsi backup (NFR-OPS-08, AS-10); prosedur restore menyebutnya |

---

## 5. Lampiran

### Lampiran A. Glosarium

Istilah desain (inti penilaian, outbox) ada di SDD §1.5.

| Istilah | Arti |
|---|---|
| Sumber | URL halaman career sebuah perusahaan yang didaftarkan pemilik |
| Lowongan | Satu posisi terbuka dengan URL detail asli |
| `first_seen` | Saat detail lowongan berhasil diambil (bukan saat link ditemukan); `first_seen_listing` = saat link ditemukan |
| Profil lengkap | Memenuhi FR-PROFILE-06 |
| Field inti | Field profil yang menjadi payload LLM (FR-PROFILE-03) |
| ID entri buram | ID stabil untuk entri pengalaman/proyek yang dipakai LLM tanpa membocorkan isinya |
| Requirement (lowongan) | Satu persyaratan atomik yang diekstrak dari teks lowongan beserta kategori, kepentingan, `scope`, `is_ambiguous`, dan `gate_strictness`; requirement gerbang dievaluasi terpisah dan tidak dihitung dalam skor/coverage (FR-AI-03, FR-AI-14) |
| Coverage | Persentase bobot requirement non-gerbang tidak ambigu terhadap seluruh requirement non-gerbang (FR-AI-06) |
| Ambigu inti | Ambiguitas pada requirement non-gerbang kategori skill/pengalaman berkepentingan wajib (FR-AI-16) |
| Nilai peran / cap peran | Kecocokan judul dan deskripsi terhadap target posisi ∈ {1; 0,5; 0} dan batas skor akhirnya; bukan requirement (FR-AI-05) |
| Match Score / Match Category | Skor 0–100 dan kategori Sangat Cocok/Cocok/Cukup Cocok/Kurang Cocok (FR-AI-04) |
| Confidence level | Tinggi/Sedang/Rendah; tingkat keyakinan terhadap skor, terpisah dari skor (FR-AI-16) |
| Gerbang (gate) | Syarat keras yang dicek backend tanpa LLM (FR-AI-12) |
| Prefilter | Penyaringan deterministik sebelum analisis (FR-AI-15) |
| Daftar acuan | Daftar nilai tertutup berversi: bidang (beserta relasi terkait), wilayah, jurusan, sertifikasi gerbang (FR-SETTINGS-10) |
| Slot | Peran model LLM, `extraction` atau `analysis`, yang memilih satu profil LLM aktif (FR-LLM-02) |
| Versi model | Jenis endpoint + label penyedia + model ID + suhu + batas panjang jawaban (FR-LLM-10) |
| Release gate | Syarat lulus evaluasi dua run sebelum notifikasi lowongan menyala (FR-AI-24) |
| Pause kualitas | Jeda notifikasi akibat kegagalan evaluasi atau runtime monitor (FR-AI-24, FR-AI-27) |
| Jeda biaya | Penghentian panggilan LLM operasional akibat batas biaya; tidak menjeda notifikasi (NFR-COST-06) |
| Waktu efektif | Waktu sejak `first_seen` dikurangi waktu dalam interval profil tidak lengkap (FR-NOTIF-11) |
| Jendela kandidat | 3×24 jam waktu efektif sejak `first_seen`; batas waktu pengiriman individual dan digest (FR-NOTIF-08, FR-NOTIF-11) |
| Snapshot profil evaluasi | Salinan payload minim + data gerbang milik fixtures sebagai dasar label evaluasi, tidak terhubung ke profil produksi (FR-AI-23, FR-LLM-18) |
| Run notifikasi | Satu putaran pengiriman outbox; maksimal 10 email individual per run (FR-NOTIF-09) |
| Level lowongan | Salah satu dari Entry, Junior, Mid, Senior, Tidak diketahui; terpisah dari jenis lowongan (FR-JOB-01/02) |
| Bidang (`fields`) | Array kode bidang lowongan hasil ekstraksi dari daftar acuan bidang (FR-JOB-17) |
| Butuh render | Tanda sumber yang penemuan/pengambilan statisnya memerlukan render saat jalur render dinonaktifkan (FR-COLLECT-05) |
| Mode token | Keadaan saat harga model belum lengkap di salah satu slot: biaya tidak dihitung, token tetap dicatat, batas biaya nonaktif (FR-LLM-09) |
| Backfill | Run pertama sumber yang mengumpulkan lowongan lama tanpa notifikasi (FR-COLLECT-13) |
| Crawl lengkap / crawl terpotong | Seluruh listing berhasil diambil tanpa mencapai cap / mencapai batas halaman (FR-COLLECT-07, 11) |
| Soft-404 | Halaman berstatus normal yang sebenarnya menandakan lowongan sudah tutup (FR-COLLECT-10) |
| Set kalibrasi / hold-out | Set uji yang boleh dianalisis per kasus / yang hanya dilihat agregat (FR-AI-23) |
| Tingkat pengaturan (M/S/D/T) | Setelan operasional / penilaian lanjutan / daftar acuan / tetap di kode; lihat §1.6 dan FR-SETTINGS-14 |
| Profil LLM | Satu set pengaturan koneksi dan model LLM bernama, bebas dipakai di slot mana pun (FR-LLM-02) |
| Pasangan profil | Profil slot `extraction` ditambah profil slot `analysis`; unit yang dievaluasi dan dicatat lulus (FR-LLM-11) |
| Kode setup | Kode sekali pakai di log untuk membuat akun pertama atau memulihkan akses (FR-AUTH-10, 12) |
| Data tertunda `/setup` | Username, hash password, rahasia TOTP terenkripsi, dan hash kode pemulihan yang disimpan hanya di sesi server setelah `POST /setup` jalur TOTP sebelum `POST /setup/totp` valid; jalur lewati langsung membuat akun tanpa data tertunda; pada jalur TOTP tidak menulis `users` sebelum TOTP valid dan tidak menambah kolom state (FR-AUTH-10, 12) |
| Data tertunda aktivasi TOTP | `user_id` dan rahasia TOTP terenkripsi `APP_KEY` yang disimpan hanya di sesi server setelah password dikonfirmasi di Pengaturan → Akun sebelum kode TOTP valid; 10 kode pemulihan dibuat setelah kode valid (FR-AUTH-11, 13) |
| Pembatas tahap TOTP | Pembatas per akun, lintas IP, hanya bila TOTP aktif: maksimal 10 kode TOTP atau kode pemulihan salah dalam jendela tetap 60 menit; setelah itu tahap TOTP ditolak 429 sampai jendela berakhir (FR-AUTH-09, FR-AUTH-13) |
| Pembatas aktivasi TOTP | Pembatas per akun untuk aktivasi TOTP dari Pengaturan: maksimal 5 kode TOTP salah dalam jendela tetap 15 menit; setelah itu konfirmasi aktivasi ditolak 429 sampai jendela berakhir, terpisah dari pembatas login dan konfirmasi password (FR-AUTH-09, FR-AUTH-13) |
| TOTP | Kode verifikasi dua faktor berbasis waktu (RFC 6238) dari aplikasi autentikator; aktif secara default saat `/setup` tetapi dapat dilewati sebelum rahasia dibuat, dan dapat diaktifkan kemudian di Pengaturan → Akun (FR-AUTH-13) |
| Kode pemulihan | Salah satu dari 10 kode sekali pakai pengganti TOTP saat perangkat autentikator tidak tersedia; hanya ada bila TOTP aktif; hanya hash argon2id tersimpan dan hangus setelah dipakai (FR-AUTH-13) |
| Data terstruktur JSON-LD | Data `JobPosting` schema.org di halaman detail yang dibaca sebelum ekstraksi AI; menang untuk deadline, `published_at`, lokasi, judul, dan perusahaan, dan diperlakukan sebagai input tidak tepercaya (FR-COLLECT-21) |
| Status notifikasi lowongan | Status efektif turunan `job_notifications` = release gate lulus ∧ tidak ada pause kualitas ∧ profil lengkap ∧ kanal email terkonfigurasi ∧ kanal email tidak dijeda; bukan toggle, jeda biaya bukan syarat; kanal dijeda mematikan notifikasi lowongan tanpa menghentikan analisis dan jendela kandidat (FR-SETTINGS-08, FR-NOTIF-10, FR-NOTIF-14) |
| Validasi kutipan | Pemeriksaan backend bahwa kutipan muncul sebagai substring persis di teks sumber setelah normalisasi NFKC, pembuangan zero-width, lipat tanda kutip, seragamkan tanda pisah, dan ringkas spasi; tanpa pencocokan fuzzy, minimal 10 karakter setelah normalisasi (kecuali kutipan gerbang yang sama persis dengan teks requirement), elipsis tidak didukung (FR-AI-08) |
| Tes sumber | Percobaan manual yang menguji sumber tanpa menyimpan lowongan (FR-SOURCE-05, 07) |
| Program Pelatihan | Jenis lowongan: program pengembangan terstruktur berjangka waktu untuk lulusan baru atau early-career, biasanya berujung penempatan sebagai officer atau staf tetap; namanya berbeda antar perusahaan (mis. Management Trainee, Management Development Program, Officer Development Program, Graduate Trainee Program). Bukan kursus dan bukan magang (FR-JOB-02) |
| Kanal notifikasi | Email satu arah lewat penyedia SMTP pilihan pemilik; netral vendor (FR-NOTIF-01, 18) |

### Lampiran B. Kriteria penerimaan dan skenario

Ketujuh alur dianggap selesai bila seluruh skenario teramati berjalan **di lingkungan VPS**, bukan hanya lokal. Cara verifikasi per AC (jenis tes dan milestone) ada di SDD §8.8.

**AC-01 — Login dan sesi** (FR-AUTH-01–13)

```gherkin
Skenario: Login berhasil dengan TOTP aktif
  Diberikan akun dengan TOTP aktif, password yang benar, dan kode TOTP yang valid
  Ketika pemilik login
  Maka halaman daftar lowongan terbuka

Skenario: Login password saja tanpa TOTP
  Diberikan akun yang melewati TOTP saat /setup
  Ketika pemilik login dengan password yang benar
  Maka halaman daftar lowongan terbuka tanpa langkah TOTP
  Dan tidak ada kode pemulihan yang dibuat

Skenario: Login tanpa kode TOTP yang sah
  Diberikan akun dengan TOTP aktif dan password yang benar
  Ketika pemilik memasukkan kode TOTP atau kode pemulihan yang salah
  Maka sesi tidak dibuat

Skenario: Kode TOTP dipakai ulang
  Diberikan akun dengan TOTP aktif dan kode TOTP yang baru saja diterima saat login
  Ketika kode yang sama dipakai lagi
  Maka kode ditolak dan sesi tidak dibuat

Skenario: Kode pemulihan sekali pakai
  Diberikan akun dengan TOTP aktif dan salah satu kode pemulihan
  Ketika pemilik login memakai kode itu
  Maka sesi dibuat
  Dan kode yang sama tidak dapat dipakai lagi

Skenario: Login ditolak dan dibatasi
  Diberikan kredensial yang salah
  Ketika login gagal 5 kali dari satu IP dalam 15 menit
  Maka percobaan berikutnya dari IP itu ditolak (429), termasuk percobaan dengan kredensial benar
  Dan percobaan selama ditahan tidak memperpanjang jendela 15 menit

Skenario: Kegagalan kode TOTP dihitung pada pembatas login
  Diberikan akun dengan TOTP aktif dan password yang benar tetapi kode TOTP atau kode pemulihan salah
  Ketika percobaan gagal mencapai 5 kali dari satu IP dalam 15 menit
  Maka percobaan berikutnya dari IP itu ditolak (429)

Skenario: Pembatas tahap TOTP tidak berlaku tanpa TOTP
  Diberikan akun yang melewati TOTP
  Ketika password salah 5 kali dari satu IP dalam 15 menit
  Maka IP ditahan dan percobaan berikutnya ditolak (429)
  Dan pembatas tahap TOTP tidak dihitung

Skenario: Header IP palsu tidak melewati rate limit
  Diberikan permintaan login datang langsung dari klien di luar proxy internal
  Ketika klien mengirim header IP palsu yang berbeda-beda
  Maka pembatas memakai alamat IP klien nyata dan IP itu ditolak setelah 5 kegagalan

Skenario: Login lengkap mereset hitungan
  Diberikan akun dengan TOTP aktif dan percobaan gagal belum mencapai batas
  Ketika login lengkap (password dan TOTP atau kode pemulihan lolos)
  Maka hitungan dan jendela ketiga pembatas (IP, akun, dan tahap TOTP) direset

Skenario: Login tanpa TOTP mereset pembatas yang berlaku
  Diberikan akun tanpa TOTP dan percobaan gagal belum mencapai batas
  Ketika login dengan password benar
  Maka hitungan dan jendela pembatas IP dan akun direset
  Dan pembatas tahap TOTP tetap tidak berlaku

Skenario: Batas tahap TOTP lintas IP
  Diberikan akun dengan TOTP aktif dan 10 kode TOTP atau kode pemulihan salah untuk akun yang sama dalam jendela tetap 60 menit sejak kegagalan pertama, dari IP mana pun
  Ketika tahap TOTP dicoba lagi dari IP lain, termasuk dengan kode yang benar
  Maka tahap TOTP ditolak (429) sampai jendela 60 menit berakhir
  Dan kegagalan selama jendela tidak memperpanjang jendela
  Dan pembatas per IP serta per akun tetap berlaku

Skenario: Batas akun 20 kegagalan
  Diberikan 20 kegagalan sampai ke POST /login dalam 60 menit sejak kegagalan pertama, termasuk username salah
  Ketika dua permintaan verifikasi datang bersamaan
  Maka verifikasi diserialkan per akun lewat lock: satu request menunggu paling lama 5 detik
  Dan request lain yang datang saat lock dipegang langsung dijawab 429
  Dan kegagalan selama jendela tidak memperpanjang jendela 60 menit

Skenario: Aktivasi TOTP dari Pengaturan
  Diberikan akun tanpa TOTP dan pemilik sudah login
  Ketika pemilik membuka Pengaturan > Akun, memasukkan password saat ini, lalu mengirim kode TOTP valid
  Maka TOTP aktif setelah kode valid
  Dan totp_last_used_step berisi langkah waktu kode yang diterima
  Dan 10 kode pemulihan ditampilkan sekali
  Dan semua sesi lain dibatalkan sedangkan sesi saat ini tetap
  Dan rahasia TOTP tersimpan terenkripsi APP_KEY

Skenario: Aktivasi TOTP dari Pengaturan ditolak
  Diberikan akun tanpa TOTP dan pemilik sudah login
  Ketika kode TOTP salah dimasukkan 5 kali per akun dalam 15 menit
  Maka konfirmasi aktivasi berikutnya ditolak (429), termasuk untuk kode yang benar, sampai jendela berakhir
  Dan kegagalan selama ditahan tidak memperpanjang jendela
  Dan TOTP belum aktif, kode pemulihan belum dibuat, dan sesi lain belum dibatalkan

Skenario: Aktivasi TOTP dari Pengaturan tanpa password yang benar
  Diberikan akun tanpa TOTP
  Ketika password saat ini salah
  Maka aktivasi ditolak dan kesalahan dihitung pada pembatas konfirmasi password

Skenario: TOTP yang sudah aktif tidak dapat diganti dari Pengaturan
  Diberikan akun dengan TOTP aktif
  Ketika pemilik membuka Pengaturan > Akun
  Maka tidak ada tombol nonaktifkan atau ganti TOTP
  Dan pendaftaran ulang hanya lewat user:reset

Skenario: Request tanpa CSRF token
  Ketika request pengubah state dikirim tanpa token CSRF
  Maka request ditolak

Skenario: Sesi berakhir
  Ketika pemilik logout atau password diubah
  Maka sesi lama tidak dapat dipakai lagi

Skenario: Redirect tidak aman
  Ketika login dengan parameter next berupa URL absolut
  Maka redirect diabaikan dan pemilik diarahkan ke halaman daftar

Skenario: Data /setup tertunda di sesi
  Diberikan aplikasi baru tanpa akun dengan kode setup aktif
  Ketika pemilik mengirim POST /setup tanpa pilihan lewati
  Maka data tertunda (username, hash password, rahasia TOTP terenkripsi, dan hash 10 kode pemulihan) hanya disimpan di sesi server
  Dan belum ada baris users yang ditulis
  Dan rahasia TOTP serta 10 kode pemulihan ditampilkan sekali
  Dan GET /setup selalu menampilkan form awal tanpa rahasia TOTP atau kode pemulihan

Skenario: GET /setup selalu form awal
  Diberikan payload /setup tertunda di sesi server
  Ketika pemilik membuka GET /setup
  Maka form awal tampil tanpa rahasia TOTP atau kode pemulihan
  Dan tidak menulis users dan tidak menghanguskan kode setup

Skenario: Jalur lewati /setup
  Diberikan aplikasi baru tanpa akun dengan kode setup aktif
  Ketika pemilik mengirim POST /setup dengan skip_totp=1, kode setup, username, dan password
  Maka satu transaksi membuat akun aktif dengan login_enabled benar, totp_secret NULL, dan totp_last_used_step NULL
  Dan tidak ada rahasia TOTP atau kode pemulihan yang dibuat
  Dan kode setup dihanguskan dan payload tertunda dihapus
  Dan pemilik diarahkan ke /login tanpa sesi otomatis

Skenario: Akun pertama dengan TOTP
  Diberikan payload /setup tertunda dengan rahasia TOTP yang ditampilkan
  Ketika pemilik mengirim POST /setup/totp dengan kode TOTP valid
  Maka satu transaksi menulis akun, 10 hash kode pemulihan, dan menghanguskan kode setup
  Dan totp_last_used_step diisi langkah waktu kode yang diterima
  Dan payload tertunda dihapus
  Dan akun aktif serta dapat login

Skenario: Akun pertama jalur TOTP belum aktif bila kode salah
  Diberikan payload /setup tertunda
  Ketika kode TOTP salah
  Maka akun belum aktif, kode setup belum hangus, dan belum ada baris users yang ditulis
  Dan payload tertunda tetap di sesi sampai kode setup diganti atau dipakai

Skenario: Tahap /setup dibatasi lajunya
  Diberikan permintaan ke /setup atau /setup/totp
  Ketika gagal 5 kali dari satu IP dalam 15 menit
  Maka percobaan berikutnya dari IP itu ditolak (429), termasuk jalur lewati dan kode TOTP benar, sampai jendela berakhir
  Dan POST /setup/totp tanpa payload tertunda yang sah ditolak

Skenario: Payload /setup ditolak bila kode setup diganti atau dipakai
  Diberikan sesi dengan payload /setup tertunda
  Ketika kode setup diganti atau sudah dipakai
  Maka payload tertunda dibatalkan dan POST /setup/totp ditolak

Skenario: Start ulang sebelum akun dibuat
  Diberikan aplikasi belum punya baris users dan container web sudah menerbitkan kode setup
  Ketika container web di-start ulang sebelum akun dibuat
  Maka kode lama tidak berlaku, kode baru terbit, dan payload /setup tertunda dari kode lama dibatalkan

Skenario: Container lain tidak menerbitkan kode setup
  Diberikan aplikasi belum punya baris users
  Ketika worker, collector, atau perintah CLI dijalankan
  Maka tidak ada kode setup baru yang terbit

Skenario: Pemulihan tidak diganti start ulang web
  Diberikan user:reset sudah menerbitkan kode setup dan baris users ada dengan login_enabled salah
  Ketika container web di-start ulang
  Maka kode dari user:reset tetap berlaku

Skenario: Pemulihan akses
  Ketika pemilik menjalankan user:reset di server
  Maka kode setup baru terbit, semua sesi lama tidak dapat dipakai lagi, dan pembatas tahap TOTP serta aktivasi TOTP direset
  Dan rahasia TOTP, totp_last_used_step, serta kode pemulihan lama dihapus dan login_enabled tetap salah
  Dan password lama tidak berlaku lagi sampai jalur lewati /setup atau POST /setup/totp dengan kode valid mengaktifkan akun
  Dan setelah reset pemilik boleh memilih TOTP atau lewati di /setup
```

**AC-02 — Tambah sumber → Tes → Aktif** (FR-SOURCE-04–08, FR-COLLECT-13/14, NFR-SEC-15)

```gherkin
Skenario: Sumber baru belum dijalankan
  Ketika pemilik menambah sumber
  Maka statusnya Belum dites dan penjadwal tidak menjalankannya

Skenario: Tes lolos
  Diberikan sumber berstatus Belum dites
  Ketika pemilik menekan Tes sumber dan tes lolos
  Maka hasil menampilkan jumlah terbaca, sampel, dan link ditolak
  Dan tidak ada lowongan tersimpan dan tidak ada panggilan LLM
  Dan status menjadi Aktif dan backfill berjalan tanpa notifikasi

Skenario: Tes gagal
  Ketika tes gagal
  Maka status menjadi Bermasalah dengan alasan
  Dan 0 kandidat terbaca dilaporkan sebagai "tidak ada lowongan terbaca"

Skenario: Tes ulang sumber Aktif gagal
  Diberikan sumber berstatus Aktif
  Ketika pemilik menjalankan Tes sumber dan tes gagal
  Maka status tetap Aktif dan hasil disimpan sebagai peringatan
  Dan baseline serta hitungan kegagalan tidak direset

Skenario: Alamat internal
  Ketika URL sumber mengarah ke alamat internal
  Maka tes ditolak dengan alasan penolakan
```

**AC-03 — Lowongan muncul di daftar dan detail** (FR-LIST-01–14, FR-DETAIL-01–12, NFR-SEC-16)

```gherkin
Skenario: Lowongan baru terlihat
  Diberikan sumber Aktif yang berhasil di-crawl
  Maka lowongan muncul di tab Semua

Skenario: Rekomendasi
  Ketika lowongan selesai dianalisis dengan skor ≥ threshold
  Maka lowongan muncul di tab Rekomendasi sesuai skor

Skenario: Detail
  Ketika pemilik membuka detail
  Maka skor, reasoning, persyaratan, dan deskripsi asli tampil sebagai teks biasa
  Dan status lowongan menjadi sudah dilihat
```

**AC-04 — Profil tidak lengkap** (FR-PROFILE-06–08, FR-NOTIF-08/11)

```gherkin
Skenario: Peringatan dan penundaan
  Ketika pemilik menyimpan perubahan yang membuat profil tidak lengkap
  Maka peringatan tampil sebelum simpan
  Dan banner tampil di daftar dan analisis baru ditunda
  Dan skor lama tetap tampil dengan badge

Skenario: Lowongan saat jeda
  Ketika lowongan pertama kali terlihat saat profil tidak lengkap
  Maka lowongan itu tidak dinotifikasi

Skenario: Profil lengkap kembali
  Ketika profil kembali lengkap
  Maka satu gelombang re-analysis berjalan lewat job idempoten dengan kunci debounce tetap
  Dan lowongan yang masih dalam waktu efektif tetap kandidat
  Dan lowongan dengan first_seen sebelum profil pernah lengkap bukan kandidat notifikasi
```

**AC-05 — Notifikasi Sangat Cocok sekali kirim** (FR-NOTIF-03/07/08/10/14/17/18, FR-SETTINGS-08)

```gherkin
Skenario: Terkirim sekali
  Diberikan release gate lulus
  Ketika lowongan Sangat Cocok memenuhi FR-NOTIF-08
  Maka tepat satu email plain text dengan tautan ke lowongan asli di situs sumber terkirim

Skenario: Tidak dikirim ulang
  Ketika pipeline dijalankan ulang, atau threshold dinaikkan lalu diturunkan
  Maka lowongan itu tidak dikirim lagi

Skenario: Release gate belum lulus
  Maka tidak ada pesan lowongan yang terkirim

Skenario: Biaya habis
  Ketika biaya mencapai batas
  Maka lowongan yang sudah dianalisis tetap terkirim

Skenario: Plafon harian tercapai
  Diberikan plafon pengiriman harian default 100 di pengaturan Notifikasi
  Ketika jumlah email hari itu mencapai plafon
  Maka kelebihan Sangat Cocok masuk digest berikutnya
  Dan pesan operasional tetap terkirim dari cadangan

Skenario: Kandidat lewat jendela kandidat
  Diberikan kandidat belum terkirim saat jendela kandidat berakhir
  Maka kandidat dicatat di log terstruktur sebagai "kandidat kedaluwarsa tanpa terkirim"
  Dan lowongan tidak lagi menjadi kandidat

Skenario: Kanal dijeda
  Ketika kanal email dijeda karena autentikasi atau akses ditolak
  Maka banner dan log menampilkan alasan jeda
  Dan status notifikasi lowongan mati dengan alasan kanal email dijeda
  Dan analisis tetap berjalan dan banner menyebut bahwa kandidat dapat kedaluwarsa tanpa terkirim

Skenario: Kanal belum terkonfigurasi
  Ketika konfigurasi email kosong atau salah
  Maka aplikasi tetap start
  Dan banner menampilkan kanal belum terkonfigurasi dan notifikasi lowongan mati

Skenario: Tautan email
  Ketika email individual Sangat Cocok terkirim
  Maka satu-satunya tautan adalah URL lowongan asli yang tersimpan
  Dan email tidak memuat tautan ke aplikasi
  Tetapi digest dan pesan operasional memuat tautan ke aplikasi
```

**AC-06 — Penyedia LLM tersambung** (FR-LLM-01–18)

```gherkin
Skenario: Pengaturan tidak valid
  Ketika profil LLM disimpan dengan alamat http non-lokal, kunci kosong, atau harga bukan angka
  Maka penyimpanan ditolak dengan pesan yang jelas
  Dan pengaturan aktif tidak berubah

Skenario: Belum dikonfigurasi
  Ketika aplikasi berjalan tanpa profil LLM
  Maka aplikasi tetap start dan banner menampilkan belum dikonfigurasi
  Dan analisis serta notifikasi lowongan mati

Skenario: Pemeriksaan hidup
  Diberikan pengaturan profil LLM yang benar
  Ketika Tes koneksi (atau llm:check) dijalankan
  Maka setiap profil yang diuji lulus (keluaran terstruktur dan laporan token)
  Dan hasil tes tersimpan per profil
  Dan mengubah model, endpoint, atau kunci mengembalikan status menjadi "belum diuji"

Skenario: Kunci ditolak
  Ketika penyedia merespons 401
  Maka semua panggilan LLM berhenti tanpa retry
  Dan banner dan satu pesan operasional tampil

Skenario: Ganti model
  Ketika profil aktif diganti ke pasangan yang belum lulus evaluasi
  Maka notifikasi lowongan mati sampai evaluasi lulus

Skenario: Kerahasiaan kunci
  Maka kunci tidak muncul di log
  Dan setelah disimpan hanya tampil sebagai terisi
```

**AC-07 — Pengaturan lewat web** (FR-SETTINGS-10–16, FR-LLM-11, 17, 18, NFR-SEC-18)

```gherkin
Skenario: Daftar acuan dengan pratinjau
  Ketika pemilik mengubah daftar acuan dan menekan Terapkan
  Maka pratinjau menampilkan jumlah lowongan yang diekstrak ulang dan perkiraan biaya
  Dan notifikasi lowongan tidak mati

Skenario: Impor YAML daftar acuan
  Diberikan berkas YAML valid berisi satu list_kind dengan version 1 dan items sesuai skema
  Ketika pemilik mengimpor berkas
  Maka isi berkas ditulis ke draf dan belum berlaku
  Dan versi aktif baru berubah setelah pemilik menekan Terapkan

Skenario: Impor YAML ditolak seluruhnya bila satu item salah
  Diberikan berkas YAML dengan satu item tidak valid (mis. code kosong atau match_mode salah)
  Ketika pemilik mengimpor berkas
  Maka seluruh berkas ditolak dengan pesan yang menyebut baris/item dan field yang salah
  Dan draf tidak berubah

Skenario: Impor YAML tidak aman atau terlalu besar
  Diberikan berkas lebih dari 256 KB, memuat tag YAML yang dapat mengeksekusi kode, dokumen ganda, atau anchor/alias ekspansif
  Ketika pemilik mengimpor berkas
  Maka berkas ditolak tanpa parsing yang mengeksekusi kode dan draf tidak berubah

Skenario: Aturan penilaian terikat gate
  Ketika pemilik mengubah bobot di bagian Penilaian lanjutan
  Maka skor dihitung ulang tanpa LLM
  Dan notifikasi lowongan mati sampai evaluasi lulus

Skenario: Ganti tujuan koneksi
  Ketika pemilik mengubah base URL LLM atau host SMTP
  Maka password diminta
  Dan kunci atau kredensial lama dihapus sehingga harus diinput ulang

Skenario: Alamat internal ditolak
  Diberikan mode alamat lokal mati
  Ketika pemilik menyimpan host SMTP atau base URL yang menunjuk alamat privat
  Maka penyimpanan ditolak

Skenario: Evaluasi dari web
  Diberikan fixtures lengkap di folder server dengan snapshot profil evaluasi sendiri
  Ketika pemilik menjalankan evaluasi untuk sebuah pasangan profil
  Maka perkiraan biaya dan konfirmasi tampil, progres terlihat, dan hasil hold-out hanya agregat
  Dan dua run berurutan berjalan otomatis dalam satu grup; run kedua dilewati bila run pertama gagal
  Dan hanya satu evaluasi berjalan pada satu waktu; run yang melewati batas durasi dianggap gagal
  Dan catatan versi tervalidasi (termasuk `fixtures_hash`) hanya ditulis bila grup lulus

Skenario: Edit profil produksi
  Diberikan fixtures membawa snapshot profil evaluasi sendiri
  Ketika pemilik mengedit profil produksi
  Maka hasil dan status evaluasi tidak berubah dan evaluasi tidak menjadi usang
```

### Lampiran C. Daftar TBD

| ID | Butir terbuka | Terkait | Pemutus / waktu |
|---|---|---|---|
| TBD-01 | Jumlah website career awal yang didaftarkan dan laju lowongan baru per sumber | §3.2.8, FR-COLLECT-22 | Pemilik, sebelum M2; diisi dari spike pengukuran (SDD §9.3) |
| TBD-03 | Angka default parameter LLM per slot (suhu, batas panjang jawaban, batas waktu tunggu, batas permintaan per menit) | FR-LLM-08 | Pemilik, di M3 |

TBD-02, TBD-04, dan TBD-05 ditutup di v1.3; riwayat keputusannya ada di `CHANGELOG.md`.

**TBD-07 (ditutup di v1.4) — Keputusan pemotongan scope MVP.** Disetujui pemilik: (a) mekanisme penghitungan otomatis hold-out, flag pembuka hold-out, penggantian dari cadangan, dan peringatan kandidat ke-4 dihapus; hold-out per kasus hanya boleh dibuka sekali per perubahan besar prompt/model dan dicatat manual; (b) batas pengiriman 24 jam dan state terlewat dihapus, cukup satu jendela kandidat; (c) lock evaluasi dengan heartbeat/TTL diganti aturan satu evaluasi pada satu waktu selama ada run `queued`/`running`, dengan batas durasi run (default 6 jam, tingkat T) dan pembatalan manual; (d) pesan operasional memakai kunci dedupe satu kali per jenis per hari WIB dengan entitasnya. Pengaturan tingkat S dan D tetap di web. Alasan: menyederhanakan tata kelola di sekeliling inti tanpa memotong fitur penilaian atau daftar acuan.

**Rencana pengukuran TBD-01:** spike pertama di SDD §9.3 mengukur laju lowongan baru per sumber dan rasio prefilter/dikecualikan dari 20–30 lowongan nyata di 3–5 situs career; hasilnya mengisi TBD-01 dan dicek terhadap model kapasitas §3.2.8.
