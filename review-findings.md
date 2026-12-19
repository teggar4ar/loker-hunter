# Temuan Review SRS v1.3 dan SDD v0.4: Loker Hunter

> **Tujuan dokumen ini:** daftar perbaikan untuk AI agent. Tiap temuan berisi masalah, bukti (ID/bagian), dan tindakan yang diminta.
> **Dokumen target:** `srs.md` v1.3, `sdd.md` v0.4.
> **Aturan kerja untuk agent:**
> 1. Pertahankan semua ID (`FR-*`, `NFR-*`, `BR-*`, `AC-*`, `E*`). Jangan ganti nomor.
> 2. Sesuai SRS §1.6: tentang **apa** SRS berlaku, tentang **bagaimana** SDD berlaku.
> 3. Setiap perubahan perilaku: ubah SRS dulu, lalu SDD, lalu matriks SDD §10.
> 4. Tiap aturan ditulis di **satu tempat kanonik**; tempat lain hanya merujuk ID.
> 5. Jangan menambah fitur di luar temuan. Jika keputusan butuh input pemilik, tulis sebagai butir baru di SRS Lampiran C (TBD), jangan menebak.
> 6. Naikkan versi dokumen (SRS 1.4, SDD 0.5) dan catat ringkasan perubahan satu paragraf saja di header. Jangan menambah lampiran changelog baru.
> 7. **Keputusan pemilik yang dikunci (tidak boleh diubah oleh agent):** pengaturan tingkat **S** (penilaian lanjutan) dan **D** (daftar acuan dan kata kunci Program Pelatihan) **tetap diatur lewat halaman web**, dengan default di kode dan override di database (FR-SETTINGS-06, 10, 11, 14, 15). Jangan memindahkannya ke berkas YAML, config, atau hardcode, dan jangan mengusulkan itu sebagai pemotongan scope. Impor/ekspor YAML hanya fitur tambahan untuk berbagi preset, bukan pengganti editor web.

---

## Ringkasan

| # | Temuan | Dokumen | Tingkat | Jenis kerja |
|---|---|---|---|---|
| 1 | Scope MVP terlalu besar untuk satu pengembang paruh waktu (S dan D tetap di web, dikecualikan dari pemotongan) | SRS, SDD | Tinggi | Keputusan scope (butuh pemilik) |
| 2 | SRS membocorkan desain; aturan diduplikasi lintas bagian; lampiran changelog membengkak | SRS, SDD | Tinggi | Refactor dokumen |
| 3 | Kapasitas pipeline vs jendela notifikasi belum dihitung | SRS, SDD | Tinggi | Analisis + TBD |
| 4 | Evaluasi bergantung pada profil, tetapi profil tidak dibekukan | SRS, SDD | Tinggi | Requirement baru |
| 5 | Celah desain collector (jalur deterministik, anti-SSRF browser, akses settings, memori) | SRS, SDD | Sedang-Tinggi | Requirement + desain |
| 6 | Celah keamanan (IP di belakang proxy, TOTP) | SDD, SRS | Sedang | Desain + keputusan |
| 7 | Gap dan drift kecil (CitationValidator, `tahap_gagal`/`failed_stage`, rumus status) | SRS, SDD | Rendah-Sedang | Perbaikan teks |

Urutan pengerjaan yang disarankan: **7 → 6 → 5 → 4 → 3 → 2 → 1**. Perbaikan kecil dulu, lalu yang menambah requirement, lalu refactor struktur. Temuan 1 butuh keputusan pemilik; agent hanya menyiapkan usulan, tidak mengeksekusi pemindahan scope tanpa persetujuan.

---

## Temuan 1: Scope MVP terlalu besar

**Masalah.** SRS memuat sekitar 300 requirement dan 8 milestone untuk satu pengembang paruh waktu. TBD-06 (estimasi durasi) masih terbuka padahal tenggatnya "sebelum M1". Sebagian besar kompleksitas ada pada tata kelola di sekeliling inti produk, bukan inti produknya.

**Bukti.**
- Akuntansi hold-out: FR-AI-23 (`candidate_key`, `test_set_version`, `--reveal`, peringatan kandidat ke-4), FR-AI-29, FR-LLM-17/18, SDD §3.14, tabel `fixture_mutations`, `evaluation_lock`. Padahal FR-AI-23 sendiri mengakui hold-out 20 kasus tidak memberi jaminan statistik.
- Pengaturan 4 tingkat M/S/D/T (FR-SETTINGS-14, FR-AI-25, BR-21/28/29, SDD §3.13) dan daftar acuan berversi dengan Terapkan (FR-SETTINGS-10/11, tabel `reference_*`): **keputusan pemilik, tetap di web**. Dicatat sebagai beban kompleksitas yang sengaja diterima. Mitigasinya adalah urutan pengerjaan bertahap (Tindakan nomor 7), bukan pemindahan ke YAML atau kode.
- Outbox: jendela kandidat, jendela kirim `min(...)`, `missed_at`, episode operasional: FR-NOTIF-08/11/15, SDD §3.10.
- M5 sudah diberi time-box 3 minggu (FR-AI-24), tanda penulis sendiri tahu bagian ini rawan macet.

**Tindakan.**
1. Buat tabel usulan pemotongan scope sebagai berkas terpisah `scope-cut-proposal.md` (bukan mengubah SRS dulu). Kolom: requirement, alasan boleh ditunda, pengaman MVP, dampak ke requirement lain, ID yang harus diubah.
2. **Batasan:** pengaturan tingkat S dan D **tidak boleh** masuk usulan pemotongan atau dipindah ke YAML/kode (lihat aturan kerja nomor 7). Fitur-fitur turunannya (editor web, versi append-only, tombol Terapkan, pratinjau dampak, pengikatan S ke release gate) dipertahankan sebagaimana di SRS v1.3.
3. Kandidat yang wajib dievaluasi untuk dipindah ke **Ditunda** atau disederhanakan:
   - Penghitung pemakaian hold-out, `--reveal`, dan peringatan kandidat ke-4: ganti dengan aturan sederhana "hold-out dibuka sekali per perubahan prompt/model mayor, dicatat manual".
   - Jendela kirim 24 jam dan `missed_at`/`missed_reason`: sederhanakan menjadi satu jendela kandidat saja.
   - Lock evaluasi dengan heartbeat/TTL: evaluasi apakah cukup flag status run biasa, karena evaluasi hanya dijalankan satu orang.
   - Episode pesan operasional dengan kunci per jenis: evaluasi penyederhanaan menjadi satu kunci per jenis per hari.
4. Untuk setiap kandidat, tulis requirement yang terdampak dan baris matriks SDD §10 yang ikut berubah.
5. **Jangan** menerapkan pemotongan ke SRS/SDD sebelum pemilik menyetujui tabel itu.
6. Tambahkan TBD baru di Lampiran C: "Keputusan pemotongan scope MVP" dengan pemutus = pemilik, sebelum M1. Biarkan TBD-06 terbuka dan tautkan ke TBD baru ini.
7. Karena S dan D tetap di web, tabel usulan harus menyertakan **strategi pengerjaan bertahap** agar kompleksitasnya terkendali: M1 mengirim kerangka pengaturan dan editor D dasar (tambah, ubah, arsip, Terapkan); editor S dan pengikatan `rules_hash` ke release gate dikerjakan di M4–M5 bersama scoring. Bagian ini hanya mengatur urutan, bukan memotong fitur.

**Kriteria selesai.** Ada `scope-cut-proposal.md` yang lengkap tanpa menyentuh S/D, TBD baru tercatat, dan tidak ada perubahan perilaku di SRS/SDD tanpa persetujuan.
---

## Temuan 2: SRS membocorkan desain, aturan duplikat, changelog membengkak

**Masalah.** SRS §1.6 menyatakan SRS hanya memuat "apa", tetapi SRS berisi detail "bagaimana". Satu aturan sering ditulis ulang di banyak tempat, sehingga setiap revisi butuh penyelarasan massal (sudah 6 putaran) dan drift mudah terjadi. Lampiran D di SRS dan Lampiran A/B di SDD berfungsi sebagai changelog dan aturan prioritas antar-lampiran ("bila D.3 dan D.4 berbeda, D.4 berlaku").

**Bukti kebocoran desain di SRS.**
- Nama tabel/kolom: `job_notification_state`, `reference_list_versions`, `reference_state.applied_version`, `source_locks`, `render_lock`, `validated_versions`, `dedupe_key` (FR-NOTIF-14, FR-SETTINGS-10, FR-COLLECT-14, FR-AI-24).
- Nama job: `SendOutboxJob`, `SoftNotFoundRecheckJob`, `LockSweeperJob` (FR-NOTIF-09, FR-SOURCE-19, FR-AI-29).
- Rute/endpoint: `DELETE /settings/{bagian}/{key}` (FR-SETTINGS-15).
- Mekanisme: lock di database dengan heartbeat dan TTL (FR-AI-29), pengguna database terpisah (FR-SETTINGS-13e), antrean bernama `evaluation` (FR-LLM-17).

**Bukti duplikasi (contoh; agent harus mencari sisanya).**
- Aturan "render tidak pernah tanpa sandbox penuh": FR-COLLECT-05, NFR-SEC-16, FR-SOURCE-02, SDD §2.8, §3.9, §5.9, §6.6, §9.3, E45, dan SRS D.6 butir 21.
- Aturan notifikasi terlewat/jendela kirim: FR-NOTIF-08, FR-DETAIL-02, FR-LIST-10, SDD §2.8, §3.10, §4.3, §4.5.
- Pemetaan error SMTP: FR-NOTIF-14, SDD §3.10, §5.5, §5.9, E41, D.6 butir 11.
- Daftar kata kunci pemicu render: FR-COLLECT-05, SDD §3.9, D.6 butir 22.

**Tindakan.**
1. **Bersihkan SRS dari nama implementasi.** Ganti nama tabel/job/rute/lock dengan perilaku yang dapat diamati, contoh: "sistem harus mencegah pengiriman ganda untuk lowongan/digest/pesan operasional yang sama" menggantikan sebutan `dedupe_key`. Detail yang dilepas dipindah ke SDD (jika belum ada di sana).
2. **Tetapkan satu rumah kanonik per aturan.** Buat tabel di SRS §1.6 atau lampiran baru "Peta kanonik" berisi: topik → ID kanonik. Di tempat lain, ganti salinan aturan dengan rujukan satu baris ("lihat FR-xxx"). Mulai dari empat contoh duplikasi di atas, lalu telusuri sisanya dengan pencarian kata kunci (sandbox, jendela kirim, SMTP, soft-404, `structured_mode`, hold-out, mode token).
3. **Hapus Lampiran D.1–D.6 dari SRS** dan Lampiran B (B.1, B.2) serta log E1–E46 yang berstatus "digantikan" dari SDD. Pindahkan ke berkas `CHANGELOG.md` (atau andalkan git). Sisakan di SDD Lampiran A hanya keputusan yang **masih berlaku**, tanpa rantai "digantikan oleh". Hapus kalimat aturan prioritas antar-lampiran.
4. Pastikan setelah pembersihan: semua rujukan silang (`FR-*`, `§`, `E*`) masih valid. Jalankan pemeriksaan otomatis: ekstrak semua ID yang dirujuk, pastikan tiap ID ada definisinya.
5. Jangan mengubah makna perilaku requirement. Jika dua salinan bertentangan, hentikan dan laporkan, jangan pilih sendiri.

**Kriteria selesai.** SRS tidak memuat nama tabel/job/rute/lock. Setiap aturan di daftar kanonik hanya didefinisikan sekali. Tidak ada lampiran changelog di SRS dan SDD. Pemeriksaan ID rujukan lulus.

---

## Temuan 3: Kapasitas pipeline belum dihitung

**Masalah.** Notifikasi hanya sah bila lowongan dianalisis dalam 3×24 jam waktu efektif sejak `first_seen` (FR-NOTIF-08, FR-COLLECT-18). Kuota efektif sekitar 66 lowongan/hari (FR-COLLECT-16), dan ekstraksi ikut memakan kuota. Jumlah sumber dan laju lowongan baru belum diketahui (TBD-01). Backfill sumber baru bisa langsung melampaui backlog guard (2× kuota efektif).

**Bukti.** FR-COLLECT-13 (backfill tetap dianalisis bertahap lewat kuota normal), FR-COLLECT-16/18, FR-NOTIF-08, TBD-01.

**Risiko.** Banyak lowongan berbadge "Dianalisis terlambat" dan tidak pernah dinotifikasi, tanpa ada peringatan dini bahwa kapasitas tidak cukup.

**Tindakan.**
1. Tambahkan bagian "Model kapasitas" di SRS §3.2 atau Lampiran baru berisi rumus: `lowongan_baru_per_hari = jumlah_sumber × rata-rata_lowongan_baru_per_sumber_per_hari`; kebutuhan kuota = `lowongan_baru × (1 − rasio_prefilter_dan_dikecualikan)`; syarat sehat: kebutuhan ≤ kuota efektif dengan margin. Sertakan contoh angka dengan label "asumsi, belum terukur".
2. Tambahkan requirement baru (nomor lanjutan, mis. `FR-COLLECT-20`): backfill tidak boleh menghabiskan kuota yang dibutuhkan lowongan baru. Rumuskan sebagai perilaku (prioritas sudah ada di FR-COLLECT-16; periksa apakah backfill benar-benar di prioritas 3 dan dokumentasikan eksplisit bahwa aktivasi banyak sumber sekaligus tetap aman).
3. Tambahkan indikator kapasitas yang terlihat pemilik: banner/peringatan bila rata-rata lowongan baru per hari melebihi kuota efektif selama N hari, atau bila persentase "Dianalisis terlambat" melewati ambang. Tentukan ambang sebagai parameter tingkat T dan tulis di FR-SETTINGS-14.
4. Isi TBD-01 dengan rencana pengisian: angka diambil dari spike pengukuran, bukan ditebak. Tautkan ke TBD baru dari Temuan 1.
5. Di SDD §3.5, jelaskan bagaimana `PipelineTick` menegakkan prioritas pada kondisi backfill besar.

**Kriteria selesai.** Rumus kapasitas ada dan dirujuk, ada requirement/indikator yang mendeteksi kekurangan kapasitas, dan TBD-01 punya cara pengisian yang jelas.

---

## Temuan 4: Evaluasi bergantung pada profil, profil tidak dibekukan

**Masalah.** Label evaluasi "sangat layak / layak / tidak layak" (FR-AI-23) secara inheren dibuat terhadap **profil tertentu**. Tidak ada requirement yang menyatakan profil mana yang dipakai saat evaluasi. Bila pemilik mengubah field inti profil, label di fixtures menjadi basi, dan `validated_versions` tidak mencatat versi profil sehingga hasil validasi tidak dapat direproduksi.

**Bukti.** FR-AI-23, FR-AI-24 (catatan versi tervalidasi tidak memuat versi profil), FR-LLM-17 ("pengaturan dibekukan sebagai snapshot" tidak menyebut profil), SDD §3.14 poin 2 (snapshot memuat `SettingsSnapshot` dan pasangan profil LLM, bukan profil kandidat), SDD §4.3 `validated_versions` dan `evaluation_runs` tidak punya kolom versi profil.

**Tindakan.**
1. **SRS, FR-AI-23:** tambahkan aturan bahwa fixtures membawa **snapshot profil evaluasi sendiri** (payload minim sesuai NFR-SEC-07 ditambah data gerbang: tahun lahir, IPK, tahun lulus, preferensi, bidang target), disimpan di folder fixtures dan tidak terhubung ke profil produksi. Label dibuat terhadap snapshot itu.
2. **SRS, FR-AI-24:** catatan versi tervalidasi harus memuat `fixtures_hash` (yang mencakup snapshot profil) atau pengenal setara. Hapus ketergantungan pada profil produksi.
3. **SRS, FR-LLM-18:** perluas validasi status fixtures: snapshot profil evaluasi harus ada dan lengkap menurut FR-PROFILE-06.
4. Tambahkan catatan eksplisit: edit profil produksi **tidak** membuat evaluasi usang; yang membuat usang hanya perubahan pasangan profil LLM, prompt, `rules_hash`, atau `test_set_version` (selaras FR-AI-24). Tambahkan juga keterbatasan yang diterima: evaluasi mengukur kualitas pada satu profil contoh, bukan pada semua profil pemilik.
5. **SDD:** perbarui §3.14, §4.7, §4.3 (kolom/berkas untuk snapshot profil fixtures), `FixtureStatus` (§5.10), dan matriks §10.
6. Tambahkan skenario di Lampiran B (AC-07, "Evaluasi dari web"): mengedit profil produksi tidak mengubah hasil atau status evaluasi.

**Kriteria selesai.** Hasil evaluasi dapat direproduksi tanpa membaca profil produksi, dan dokumen menyatakan dengan jelas apa yang membuat evaluasi usang.

---

## Temuan 5: Celah desain collector

Lima sub-masalah. Kerjakan sebagai sub-butir 5a–5e dan laporkan masing-masing.

### 5a. Jalur deterministik murah belum ada

**Masalah.** Urutan penemuan/ekstraksi di FR-COLLECT-01 hanya sitemap/RSS → heuristik link HTML → render, dan semua ekstraksi field bergantung pada LLM. Banyak situs career menyediakan data terstruktur yang dapat dibaca tanpa LLM: JSON-LD `schema.org/JobPosting` (judul, lokasi, `datePosted`, `validThrough`, deskripsi) dan endpoint JSON publik milik platform ATS populer.

**Tindakan.**
- Tambahkan requirement (nomor lanjutan di FR-COLLECT) bahwa sebelum ekstraksi LLM, backend mencoba membaca data terstruktur JSON-LD `JobPosting` dari halaman detail; field yang terisi valid dipakai langsung dan dilewatkan ke LLM sebagai "sudah diketahui" atau dilewati dari keluaran yang diminta.
- Tentukan prioritas sumber kebenaran bila JSON-LD dan LLM berbeda (usulan: data terstruktur menang untuk deadline, `published_at`, lokasi; LLM tetap untuk requirement, level, jenis, bidang).
- Jangan mengikat ke vendor ATS tertentu dalam SRS; jika adapter ATS dipertimbangkan, tulis sebagai item **Ditunda** di §3.5.2.
- Update SDD §3.9 (langkah crawl), §5.7 (field ekstraksi yang bisa diisi dari data terstruktur), dan §3.5 (dampak ke biaya: NFR-COST-08).

### 5b. Anti-SSRF untuk browser headless tidak realistis di level aplikasi

**Masalah.** NFR-SEC-15 dan SDD §6.6 menuntut pemeriksaan alamat "pada permintaan sub-resource browser" dengan IP pinning. Chrome headless tidak mudah dikendalikan pada level ini dari PHP. Collector juga berada di jaringan Docker yang sama dengan `db` (SDD §7.2/§7.4).

**Tindakan.**
- SDD §6.6/§7.4: tambahkan kontrol **tingkat jaringan** sebagai lapisan utama untuk container collector: egress ke rentang privat, loopback, link-local, dan metadata cloud diblokir (aturan firewall host/iptables untuk container, atau forward proxy dengan penegakan alamat), dengan pengecualian eksplisit hanya ke `db` pada port 3306.
- Pertahankan pemeriksaan tingkat aplikasi untuk `PageFetcher` (HTTP klien). Untuk browser, jelaskan bahwa perlindungan bergantung pada kontrol jaringan, dan turunkan klaim "IP pinning pada sub-resource browser" menjadi apa yang benar-benar dapat dijamin.
- SRS NFR-SEC-15: rumuskan ulang sebagai hasil yang dapat diuji ("koneksi keluar dari komponen pengumpul ke alamat internal harus gagal") tanpa menyebut mekanisme.
- Tambahkan tes keamanan di SDD §8.5: dari dalam container collector, koneksi ke alamat privat/metadata harus gagal, termasuk dari proses browser.

### 5c. Inkonsistensi akses collector ke pengaturan

**Masalah.** SDD §6.8 menyatakan pengguna database collector tidak boleh membaca `settings`, tetapi SDD §5.10 menyatakan `SettingsSnapshot::forJob()` dipakai "semua modul", dan collector membutuhkan nilai pengaturan (frekuensi crawl, backlog guard dari kuota efektif yang bergantung target biaya dan harga model, kata kunci Program Pelatihan di `reference_items`).

**Tindakan.**
1. Inventarisasi seluruh nilai pengaturan dan daftar acuan yang dibaca kode collector (`CrawlSourceJob`, `FetchDetailJob`, `TestSourceJob`, `SoftNotFoundRecheckJob`, `LightRecheckJob`, normalizer).
2. Pilih dan tulis satu pola di SDD §3.13/§6.8 (jangan memilih diam-diam; jika ada trade-off keamanan, catat): (i) tabel/view khusus `collector_settings` berisi hanya nilai non-rahasia yang dibutuhkan, dibaca collector; atau (ii) nilai diteruskan lewat payload job oleh worker saat dispatch. Backlog guard dipindahkan ke sisi yang berhak membaca settings (worker/dispatcher) bila lebih sederhana.
3. Perbarui daftar hak akses pengguna database collector (§6.8) dan tes di §8.5 agar sesuai.
4. Koreksi §5.10 agar `SettingsSnapshot` tidak diklaim dipakai collector bila pola yang dipilih berbeda.

### 5d. Anggaran memori collector

**Masalah.** Collector menjalankan 2 proses `collector:work` ditambah Chrome dalam batas ±1,2 GB (SDD §3.4/§7.3), sementara VPS 4 GB dengan 5 container.

**Tindakan.**
- Tambahkan di SDD §9.3 dan §8.9 (M2) kriteria ukur eksplisit: puncak memori collector saat satu render aktif dan satu proses lain berjalan, dengan ambang lulus/gagal.
- Tulis keputusan cadangan bila gagal (mis. satu proses collector saat render aktif, atau layanan render terpisah, sesuai opsi yang sudah disebut di §3.9).
- Jadikan pengukuran ini spike pertama (lihat bagian "Spike yang disarankan").

### 5e. Penegasan prioritas

Bila waktu terbatas: kerjakan 5c (inkonsistensi nyata) dan 5b (klaim tidak realistis) lebih dulu; 5a menambah requirement baru dan menunggu keputusan scope dari Temuan 1.

**Kriteria selesai Temuan 5.** Tidak ada klaim keamanan yang tidak dapat diverifikasi, pola akses settings collector konsisten di §3.13, §5.10, §6.8, dan §8.5, serta persyaratan ukur memori ada di M2.

---

## Temuan 6: Celah keamanan

### 6a. Identitas IP di belakang reverse proxy

**Masalah.** Rate limit login per IP (FR-AUTH-09, SDD §6.2) dan rate limit `/setup` bergantung pada IP klien. Aplikasi berada di belakang Caddy, tetapi SDD tidak menjelaskan konfigurasi trusted proxy / header IP asli. Jika salah, semua permintaan tampak dari IP proxy sehingga rate limit per IP tidak berfungsi atau memblokir semua orang sekaligus.

**Tindakan.**
- SDD §6.3 atau §7.4: tetapkan bahwa aplikasi hanya mempercayai header IP klien dari proxy internal (Caddy) dan tidak dari klien langsung. Tulis konfigurasi yang diperlukan di level konsep (trusted proxies = jaringan internal Docker).
- SDD §8.5: tambahkan tes bahwa rate limit memakai IP klien nyata dan tidak dapat dilewati dengan memalsukan header IP dari luar.
- SRS: tidak perlu mengubah FR-AUTH-09; cukup pastikan NFR/AC dapat diuji dengan perilaku ini.

### 6b. Autentikasi dua faktor

**Masalah.** FR-SETTINGS-13 dan NFR-SEC-18 mengakui bahwa akun web yang bobol dapat mengubah tujuan koneksi dan merusak penilaian, tetapi TOTP ditunda (§3.5.2) walaupun catatan di sana menaikkan prioritasnya. Satu-satunya pelindung adalah password dan konfirmasi password.

**Tindakan.** Ini keputusan pemilik; agent tidak memutuskan.
- Tambahkan TBD baru di Lampiran C: "TOTP di MVP atau akses web hanya lewat jaringan privat (Tailscale) sebagai default". Sertakan dua opsi beserta biaya implementasinya: (a) TOTP ditarik ke MVP (requirement baru FR-AUTH-13, update AC-01, SDD §6.2, tabel `users`), (b) NFR-OPS-02 diubah agar default produksi adalah akses privat dan akses publik opsional.
- Selama TBD terbuka, tambahkan peringatan di dokumentasi deployment (SDD §7.4) bahwa akses publik tanpa 2FA memiliki risiko yang disebut di F14 (§4.4 SRS).

**Kriteria selesai Temuan 6.** Konfigurasi proxy tercatat dan teruji; keputusan 2FA tercatat sebagai TBD dengan opsi jelas.

---

## Temuan 7: Gap dan drift kecil

Kerjakan masing-masing; semuanya perubahan teks yang kecil.

### 7a. `CitationValidator` tidak punya aturan pencocokan

**Masalah.** FR-AI-08 mewajibkan backend memverifikasi kutipan, dan FR-AI-23 menargetkan kutipan gerbang 100% valid, tetapi aturan "valid" tidak didefinisikan. SDD §3.7 hanya memuat nama unit.

**Tindakan.**
- SRS: tambahkan definisi valid pada FR-AI-08 sebagai perilaku, contoh: kutipan harus muncul dalam teks sumber setelah normalisasi (Unicode NFKC, spasi/baris baru diringkas, huruf besar-kecil diabaikan), tanpa pencocokan fuzzy; kutipan yang tidak cocok = tidak valid. Pemilik boleh mengoreksi aturannya, tetapi harus satu definisi.
- SDD §3.7: jelaskan algoritma, batas panjang minimum kutipan, dan perlakuan elipsis.
- SDD §8.3: tambahkan kasus uji (spasi ganda, tanda kutip tipografis, zero-width, kutipan terpotong, kutipan yang diparafrasekan).

### 7b. Istilah `tahap_gagal` vs `failed_stage`

**Masalah.** SRS memakai `failed_stage` (FR-AI-08) dan `tahap_gagal` (FR-COLLECT-15, FR-DETAIL-10, FR-AI-02) bergantian; SDD menulis `tahap_gagal` dengan catatan "padanan `failed_stage`".

**Tindakan.** Pilih satu istilah untuk SRS, yaitu `tahap_gagal` (selaras bahasa dokumen dan kolom SDD), ganti semua kemunculan `failed_stage` di SRS dan hapus catatan padanan di SDD §4.3/§4.4.

### 7c. Rumus status `job_notifications` tidak konsisten dengan jeda kanal

**Masalah.** FR-SETTINGS-08 mendefinisikan nilai efektif `job_notifications` = release gate lulus ∧ tidak ada pause kualitas ∧ profil lengkap ∧ kanal email **terkonfigurasi**. Sementara FR-SETTINGS-09 mensyaratkan status operasional aktif bila kanal terkonfigurasi **dan tidak dijeda**, dan FR-NOTIF-14 menjeda kanal pada kegagalan autentikasi. Tidak jelas apakah jeda kanal juga mematikan `job_notifications` atau hanya muncul sebagai banner.

**Tindakan.**
- Tetapkan satu aturan di FR-SETTINGS-08: apakah kanal yang **dijeda** termasuk syarat (usulan: ya, karena pengiriman tidak mungkin; analisis tetap berjalan). Jika diputuskan ya, ubah rumus menjadi "kanal email terkonfigurasi dan tidak dijeda".
- Selaraskan FR-NOTIF-10, FR-SETTINGS-09, NFR-UX-06, BR-16, dan SDD §2.8/§3.13 (`ConfigurationStatus`).
- Tambahkan skenario di AC-05: kanal dijeda karena autentikasi gagal → status dan banner sesuai.

### 7d. Pemeriksaan konsistensi lanjutan (agent diminta menyisir)

Jalankan pencarian otomatis dan laporkan hasilnya (jangan memperbaiki diam-diam bila ambigu):
- ID yang dirujuk tetapi tidak didefinisikan, dan sebaliknya.
- Nilai default yang berbeda untuk parameter yang sama di dua tempat (mis. N digest, plafon harian, batas email per run, jam digest).
- Istilah label UI yang tidak seragam dengan daftar badge di NFR-UX-04 / FR-LIST-10.
- Rujukan versi dokumen yang usang (mis. "SDD v0.3", "SRS v1.2") di luar riwayat.

**Kriteria selesai Temuan 7.** Satu definisi validasi kutipan, satu istilah tahap gagal, rumus status notifikasi tanpa ambiguitas, dan laporan pemeriksaan 7d terlampir.

---

## Spike yang disarankan (dikerjakan pemilik, bukan agent)

Hasil spike dipakai untuk mengisi TBD-01, TBD-03, TBD-06 dan memutuskan Temuan 1 serta 3.

1. Ambil 20–30 lowongan nyata dari 3–5 situs career. Jalankan ekstraksi dan analisis dengan model yang dituju. Ukur: biaya per lowongan (target ≤ US$0,005, NFR-COST-08), kualitas kasar, proporsi lowongan yang tidak dapat dinilai.
2. Di VPS target: jalankan Chrome headless dengan sandbox penuh di container, ukur puncak memori saat 2 proses collector aktif.
3. Hitung laju lowongan baru per sumber untuk mengisi model kapasitas (Temuan 3).

---
