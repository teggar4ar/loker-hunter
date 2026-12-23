# Loker Hunter — Changelog dan Riwayat Keputusan

Arsip riwayat perubahan dokumen dan keputusan arsitektur/desain. Dokumen aktif adalah `srs.md` (requirement) dan `sdd.md` (desain); riwayat di bawah tidak mengikat perilaku yang berlaku.

- **Bagian 1** — SRS Lampiran D: catatan harmonisasi SRS v1.0–v1.9 (D.1–D.11).
- **Bagian 2** — SDD Lampiran A: log keputusan arsitektur lengkap E1–E46, termasuk keputusan yang kemudian digantikan.
- **Bagian 3** — SDD Lampiran B: ringkasan perubahan SDD v0.4 dan v0.3.

---

## Bagian 1. SRS — Lampiran D. Catatan harmonisasi

**D.1 Penyelarasan dalam SRS ini** (terhadap `fr-nfr` v0.5 dan `sdd.md` v0.1)

| # | Temuan | Penyelesaian di SRS |
|---|---|---|
| 1 | FR-AUTH-03 (semua halaman butuh login) bertentangan dengan SDD §5.2 yang menetapkan `/health` tanpa login | Pengecualian eksplisit di FR-AUTH-03 dan butir kesehatan di NFR-OPS-09 |
| 2 | NFR-UX-09 hanya muncul sebagai baris salah tempat di tabel nilai fr-nfr, namun dirujuk SDD | Dijadikan requirement resmi di §3.2.5 |
| 3 | SDD §2.9 menyebut kanal Telegram dijeda sebagai pesan operasional, FR-NOTIF-15 tidak memuatnya (padahal tidak mungkin terkirim lewat kanal yang mati) | FR-NOTIF-14/15: dilaporkan lewat banner web dan log |
| 4 | NFR-SEC-16 mewajibkan sandbox aktif, SDD §6.6 menyiapkan jalur bila tidak tercapai | Dicatat sebagai TBD-05 |
| 5 | Batas redirect collector hanya ada di tabel nilai fr-nfr | Dipindah ke NFR-SEC-15 (nilai 5) |
| 6 | NFR-TECH tidak bernomor | Diberi ID NFR-TECH-01 dan diarahkan ke SDD §3.11 |
| 7 | Harga model "opsional per slot" tidak menjelaskan kasus satu slot berharga | Dicatat sebagai TBD-04 |
| 8 | Tabel nilai default (fr-nfr §4.11) menduplikasi angka di requirement | Dihapus; angka berada di teks requirement dengan kolom Cfg |

**D.2 Penyelarasan di SDD** — seluruh butir berikut sudah diterapkan di `sdd.md` v0.2

| # | Bagian SDD | Penerapan |
|---|---|---|
| 1 | Header dan semua rujukan ke "fr-nfr" (termasuk "§4.11 fr-nfr" di §4.6) | Ganti dengan SRS; angka operasional kini di teks requirement |
| 2 | §5.2 dan §6.2: rate limit "per IP + akun" | Samakan dengan FR-AUTH-09: 5 gagal/15 menit **per IP**, plus batas akun 20 gagal/jam |
| 3 | §5.7: `nilai_peran` "angka 0–1" | Samakan dengan FR-AI-05: nilai diskret {1; 0,5; 0} |
| 4 | §4.3 `notification_outbox`: kunci unik `(job_id, kind, window_id, part_no)` dengan `job_id` NULL pada digest/operasional | Pada MySQL, UNIQUE dengan NULL tidak mencegah duplikat; pakai nilai pengganti atau kolom turunan agar FR-NOTIF-14 terjamin |
| 5 | §7.3: batas memori contoh Compose (96 MB, 512 MB, 1536 MB, 1 GB) berjumlah jauh di atas "±2,8 GB" pada tabel yang sama | Selaraskan agar sesuai NFR-OPS-05 |
| 6 | §5.2: "filter sesuai FR-LIST-05–10" | Rujukan filter yang benar: FR-LIST-04–06 |
| 7 | §1.1–1.2, §1.5, §2.6–2.9, §9.2–9.3 | Ringkasan yang menduplikasi SRS diganti rujukan ke ID SRS; SDD mempertahankan sudut pandang desain (use case §2.2 tetap milik SDD) |
| 8 | §8.8 kolom "Isi ringkas" AC | Diganti rujukan ke Lampiran B SRS; kolom verifikasi dipertahankan |

**D.3 Perubahan v1.1 (2026-12-15) dan penyelarasan yang dibutuhkan di SDD**

Dua keputusan baru, hasil sesi grilling: kanal notifikasi dan jenis lowongan. Tabel D.1 di atas menggambarkan keadaan v1.0 dan tidak diubah. Alasan penggantian kanal: preferensi pemilik; trade-off (push kurang instan dibanding aplikasi chat, risiko spam, penyedia email sebagai dependensi baru) diterima dan dicatat sebagai keputusan E31 di SDD Lampiran A.

| # | Perubahan di SRS | Requirement terdampak |
|---|---|---|
| 1 | Telegram diganti email lewat penyedia SMTP, tanpa menyebut vendor; konfigurasi transport diatur di bagian Email halaman Pengaturan (semula environment; lihat D.4; SMTP satu-satunya transport MVP menurut D.6) | FR-NOTIF-01, 03, 05, 06, 11, 13, 14, 15; CN-04; DP-02 (ditimpa); AS-02; §1.4, §2.1 (diagram), §3.3 |
| 2 | Alamat penerima di environment, bukan di web atau profil; field chat ID dihapus dari Pengaturan | FR-SETTINGS-02, 08, 09; NFR-SEC-05; FR-NOTIF-18 (baru) |
| 3 | Plafon pengiriman harian opsional dan cadangan operasional; pemetaan error SMTP netral penyedia; `sent` = diterima penyedia tanpa webhook | FR-NOTIF-14, 17 (baru) |
| 4 | Perintah CLI `notify:check`; konfigurasi email kosong tidak menghalangi start | FR-NOTIF-18 (baru); §3.3 |
| 5 | Email plain text tanpa HTML; subject dari template tetap; digest satu email tanpa pemecahan | FR-NOTIF-05, 06, 13; BR-18 |
| 6 | Prasyarat pemilik (verifikasi domain pengirim, SPF/DKIM/DMARC, pelacakan open/click nonaktif) dicatat sebagai asumsi, bukan requirement sistem; tanggung jawab kebijakan penyimpanan oleh penyedia email | AS-09 (baru); NFR-SEC-13; §4.2 |
| 7 | Risiko baru email masuk spam atau tidak terlihat | F13 di §4.4 |
| 8 | "Management Trainee" menjadi **Program Pelatihan** (definisi, prioritas atas Fresh Graduate, kata kunci di config berversi, tooltip di filter dan preferensi) | FR-JOB-02, FR-JOB-05, FR-LIST-04, FR-PROFILE-02, 04; Lampiran A |
| 9 | Set uji evaluasi: minimal 4 lowongan Program Pelatihan dengan 3 nama berbeda dan 1 hard negative | FR-AI-23 |
| 10 | Milestone dan label dinamai ulang (M7 "Notifikasi email live"), AC-05 menambah skenario plafon harian dan kanal belum terkonfigurasi | §3.5.1, Lampiran B |

**Penyelarasan yang dibutuhkan di SDD (menuju v0.3)**

| # | Bagian SDD | Penerapan |
|---|---|---|
| 1 | §1.4, §2.1, UC-03, UC-13, §2.3, §2.4, §2.9 | Ganti terminologi Telegram menjadi kanal email; halaman Pengaturan tanpa field chat ID |
| 2 | §3.2 dan §7.2 (diagram), §3.11 | Ganti Telegram dengan penyedia email (SMTP); tambah baris teknologi email (mailer Laravel, SMTP acuan) |
| 3 | §3.10 | Tulis ulang: outbox tanpa pemecahan digest, pemetaan error SMTP, plafon harian dan cadangan operasional |
| 4 | §4.3 | `telegram_chat_id` dihapus dari `app_settings`; `notification_outbox`: hapus `part_no`, kunci unik menjadi (`job_key`,`kind`,`window_id`), `telegram_message_id` menjadi `provider_message_id`; `system_flags` memakai istilah kanal notifikasi |
| 5 | §4.4 dan §5.7 | Enum `job_type`: `program_pelatihan` menggantikan Management Trainee; `tipe_kerja` ekstraksi dan rubrik |
| 6 | §4.6 | Tambah berkas config kata kunci Program Pelatihan (berversi) dan `config/notify.php` (`daily_cap`, `operational_reserve`) |
| 7 | §3.9 / `Collection\Normalize` dan §8.3 | Inferensi kata kunci jenis dan tes unitnya (frasa panjang, singkatan kapital di judul, hard negative "Sales Trainee") |
| 8 | §5.1, §5.5, §5.8, §5.9, §5.10 | Antarmuka email (menggantikan Telegram), perintah `notify:check`, pemetaan error, `Notifier` |
| 9 | §6.1, §6.4, §6.5, §6.8, §6.9, §7.3, §7.6, §7.8 | Variabel `MAIL_*` dan `NOTIFY_EMAIL_TO` hanya di container `worker`; kebijakan data penyedia email; rotasi kredensial email |
| 10 | §8.2, §8.3, §8.6, §8.8, §8.9, §9.1, §9.3, §10 | Tes adapter email dengan server SMTP tiruan; set uji Program Pelatihan; baris matriks FR-NOTIF-17/18; M6 dan M7 |
| 11 | Lampiran A | Tambah E31: kanal notifikasi email lewat mailer Laravel (SMTP acuan), menggantikan Telegram; alasan: preferensi pemilik |

**D.4 Perubahan v1.2 (2026-12-16) dan penyelarasan yang dibutuhkan di SDD**

Tiga keputusan baru, hasil sesi grilling lanjutan: pengaturan pindah ke web, akun dikelola di web, dan link email menuju sumber karir. Penyelarasan SDD di bawah melengkapi D.3. Butir D.3 yang digantikan oleh v1.2: butir 2 (alamat penerima di environment, kini di pengaturan Email, FR-NOTIF-18), butir 8 (kata kunci Program Pelatihan di config, kini di web, FR-SETTINGS-10), serta butir SDD D.3 nomor 1 (field chat ID, tetap dihapus) dan nomor 6 (berkas config kata kunci dan `config/notify.php`, kini diganti pengaturan di database). Bila D.3 dan D.4 berbeda, D.4 yang berlaku.

| # | Perubahan di SRS | Requirement terdampak |
|---|---|---|
| 1 | Seluruh pengaturan non-infrastruktur dipindah dari berkas config ke halaman web; default di kode, override di database, validasi saat simpan, aplikasi start dalam keadaan belum dikonfigurasi | FR-SETTINGS-02, 05, 06, 07, 12, 15, 16; CN-09; NFR-OPS-06 |
| 2 | Empat tingkat pengaturan M/S/D/T; aturan penilaian (S) terikat release gate, daftar acuan (D) tidak mematikan notifikasi, parameter keamanan dan kesopanan tetap di kode (T) | FR-SETTINGS-14, FR-AI-25, BR-21, 27, 28, 29; kolom Cfg diklasifikasi ulang |
| 3 | Daftar acuan dan kata kunci Program Pelatihan diedit di web: arsip (tidak hapus), tombol Terapkan dengan pratinjau dampak, impor/ekspor YAML | FR-SETTINGS-10, 11 (Ditunda menjadi MVP, bagian preset tetap Ditunda), FR-JOB-05, AS-08 |
| 4 | Profil LLM bebas dipakai di slot mana pun; evaluasi atas pasangan profil; Tes koneksi di web | FR-LLM-02, 03, 04, 10, 11, 12, 13, 14, FR-AI-21 |
| 5 | Evaluasi dari web: antrean `evaluation`, per kasus, konfirmasi biaya, config dibekukan, fixtures di folder server; `--reveal` dan `--debug-dump` tetap CLI-only; penghitung pemakaian hold-out | FR-LLM-17, 18 (baru), FR-AI-23, 24, 27, 29, NFR-OPS-05 |
| 6 | Pengaman rahasia (enkripsi, write-only, konfirmasi password dan input ulang saat tujuan diganti, DB user terpisah untuk collector) dan flag `ALLOW_LOCAL_ENDPOINTS` untuk LLM dan SMTP | FR-SETTINGS-13 (baru), NFR-SEC-18 (baru), NFR-SEC-01, 08, 10, 15, FR-NOTIF-18 |
| 7 | Akun dibuat lewat kode setup di log, dikelola di bagian Akun; `user:reset` menggantikan `user:sync` | FR-AUTH-02, 03, 04, 08, 10, 11, 12 (baru), NFR-SEC-01 |
| 8 | Email individual menautkan ke lowongan asli di situs sumber; digest dan pesan operasional tetap menautkan ke aplikasi; "sudah dilihat" hanya dari detail di aplikasi | FR-NOTIF-03, 05, 06, 13, FR-AUTH-04, FR-LIST-14 |
| 9 | Penempatan milestone, item Ditunda baru (TOTP, unggah fixtures, membuka parameter T), risiko F14–F16, AC-01/05/06 diperbarui dan AC-07 baru | §3.5, §4.4, Lampiran B |

Klasifikasi ulang kolom Cfg: M = FR-SETTINGS-03, 04, FR-COLLECT-08 (frekuensi), FR-COLLECT-16 (target dan cap biaya), FR-NOTIF-06 (N), FR-NOTIF-09, FR-NOTIF-17, FR-LLM-06–09, NFR-COST-04, 06, 07, 08. S = FR-AI-04, 05, 06, 15, 16 (angka). D = FR-JOB-05, 09, 17, FR-SETTINGS-10, FR-AI-12 (daftar tertutup), FR-AI-15 (daftar bidang). Seluruh baris lain yang sebelumnya bertanda M atau S menjadi T (tetap di kode), termasuk FR-AUTH-09, FR-DETAIL-10, FR-COLLECT-05–07, 09–12, 14, 15, 18, 19, FR-AI-07, 08, 20–24, 26, 27, FR-NOTIF-02, 08, 11, 14, NFR-SEC-04, 10, 15, NFR-UX-05, 08, 09, NFR-OPS-06.

**Penyelarasan SDD tambahan (menuju v0.3, melengkapi D.3)**

| # | Bagian SDD | Penerapan |
|---|---|---|
| 1 | Lampiran A | E11, E12, E18, E29 digantikan keputusan baru: E32 pengaturan di database dan web dengan default di kode; E33 evaluasi dari web dan antrean `evaluation`; E34 akun lewat kode setup; E35 pengaman rahasia dan tujuan koneksi; E36 link email individual ke sumber karir |
| 2 | §3.1 (prinsip "Konfigurasi, bukan hardcode"), §3.3 | Tambah modul `App\Settings` (default di kode, override, versi append-only, enkripsi) |
| 3 | §3.4 dan §3.5 | Antrean ketiga `evaluation` di container worker; batas memori worker dihitung ulang; penjadwal memeriksa jatuh tempo tiap menit dari pengaturan |
| 4 | §3.8 dan §5.4 | Adapter LLM membaca profil aktif per slot dari database; kunci dari penyimpanan terenkripsi |
| 5 | §4.3 | Tabel baru: pengaturan dan versinya, rahasia terenkripsi, profil LLM dan penetapan slot, daftar acuan dan item (dengan arsip), kata kunci Program Pelatihan, kode setup; `users` tanpa `credential_fingerprint`; `evaluation_runs` dengan pasangan profil dan penghitung hold-out; `validated_versions` mencatat versi daftar acuan hanya sebagai informasi; pengguna database terpisah untuk collector |
| 6 | §4.6 | Berkas config diganti: default di kode; YAML hanya untuk impor/ekspor daftar acuan |
| 7 | §5.2, §5.8 | Rute bagian Pengaturan, Tes koneksi, email uji, evaluasi, layar akun pertama; CLI: `user:reset` menggantikan `user:sync`, `eval:run --profile` |
| 8 | §5.5, §3.10 | Email individual ke URL lowongan asli; digest dan operasional ke `APP_URL` |
| 9 | §6.1, §6.2, §6.6, §6.8 | Model ancaman baru (akun bobol lalu mengganti tujuan koneksi), autentikasi dari database, isolasi collector lewat pengguna database, rahasia terenkripsi |
| 10 | §7.3, §7.6, §7.7, §7.8 | `.env` hanya kredensial infrastruktur; prosedur "ubah config" digantikan pengaturan web; `APP_KEY` di password manager dan di prosedur restore; hapus volume config |
| 11 | §8, §9, §10 | Tes pengaman rahasia dan SSRF SMTP/LLM, tes versi pengaturan append-only, evaluasi dari web, AC-07, baris matriks FR-AUTH-10–12, FR-SETTINGS-12–16, FR-LLM-17–18, NFR-SEC-18, BR-27–29 |

**D.5 Penyempurnaan 2026-12-18 (setelah tinjauan SDD v0.3)**

Empat keputusan desain di SDD v0.3 disetujui pemilik dan ditarik ke SRS agar SRS tetap menjadi sumber kebenaran tentang apa yang dilakukan sistem. Nomor versi SRS tetap 1.2 karena tidak ada ID baru.

| # | Penyempurnaan | Requirement |
|---|---|---|
| 1 | `user:reset` menonaktifkan login sampai kode setup dipakai (password lama tidak berlaku); layar pembuatan akun juga aktif selama pemulihan | FR-AUTH-03, FR-AUTH-12, AC-01 |
| 2 | Selama belum ada akun, setiap start menerbitkan kode setup baru dan membatalkan yang lama | FR-AUTH-10, AC-01 |
| 3 | Batas memori worker (±512 MB, total ±2,9 GB dari 4 GB) ditetapkan di SDD sebagaimana NFR-OPS-05 menyerahkannya; tidak ada perubahan teks SRS. Angkanya estimasi dan diukur di SDD §8.7 | NFR-OPS-05 |
| 4 | Konfirmasi password untuk aksi sensitif memakai pembatas laju terpisah dari login | FR-SETTINGS-13 |

**D.6 Perubahan v1.3 (2026-12-18) dan penyelarasan SDD v0.4**

Seluruh butir berikut adalah hasil tinjauan SRS v1.2–SDD v0.3 dan sesi grilling lanjutan. Bila D.1–D.5 berbeda, D.6 yang berlaku. TBD-02, TBD-04, dan TBD-05 ditutup; TBD-01, TBD-03, dan TBD-06 tetap terbuka.

| # | Keputusan | Requirement / bagian terdampak |
|---|---|---|
| 1 | Ekstraksi mengeluarkan `is_ambiguous`, `scope` (`umum`/`spesifik`), `gate_strictness` (`tegas`/`lunak`); analisis hanya status + bukti per requirement. Requirement gerbang dievaluasi untuk eligibility tetapi dikeluarkan dari skor, coverage, dan syarat minimal 2 requirement. `nilai_peran` bukan requirement; soft skill = kategori `lainnya` berbobot 1 (3 bila wajib). | FR-AI-03, FR-AI-05, FR-AI-06, FR-AI-14, FR-AI-16, Lampiran A |
| 2 | Kegagalan ekstraksi 3 kali → `analisis_gagal` dengan `failed_stage=ekstraksi`; detail menampilkan tahap gagal; badge grup "Gagal analisis"; tanpa state baru. | FR-COLLECT-15, FR-DETAIL-10, FR-LIST-10 |
| 3 | `version_hash` tidak berubah karena `structured_mode`; `structured_mode` disimpan per slot di run evaluasi dan versi tervalidasi, dibandingkan saat gerbang dievaluasi, dan masuk `candidate_key`. Mengubah `structured_mode` menandai evaluasi usang dan mematikan notifikasi sampai evaluasi ulang lulus. | FR-LLM-10, FR-AI-23, FR-AI-24, FR-SETTINGS-08 |
| 4 | Satu aksi evaluasi gate menjalankan dua run berurutan otomatis dalam satu grup; run kedua dilewati bila run pertama gagal; hanya grup lulus yang menulis `validated_versions`. Pemakaian hold-out dihitung sekali per `candidate_key` per `test_set_version` aktif sejak satu hasil hold-out tersimpan (termasuk run batal/gagal). Validasi fixtures 40 lowongan nyata (20 kalibrasi + 20 hold-out) + 10 kasus gerbang sintetis + 10 cadangan, komposisi minimal, dan label lengkap. UI menampilkan peringatan biaya sebelum evaluasi. | FR-LLM-17, FR-LLM-18, FR-AI-23, FR-AI-24 |
| 5 | Hanya CLI yang boleh menulis fixtures; worker read-only. `--reveal` memindahkan hold-out ke kalibrasi, menarik pengganti dari cadangan secara atomik (file sementara lalu rename), menolak bila cadangan kosong, menaikkan `test_set_version`, dan dicatat di audit. `fixtures_hash` dicatat di run evaluasi. | FR-AI-29, FR-LLM-17, FR-LLM-18 |
| 6 | Satu lock evaluasi eksklusif di database dipakai bersama web dan CLI (`holder`, heartbeat 30 detik, TTL 5 menit, `LockSweeperJob`). CLI menolak bila evaluasi web queued/running dan sebaliknya. Run gagal usang tetap dihitung pemakaian hold-out bila hasil hold-out sudah tersimpan; grup dua tahap ditandai gagal. `eval:run` tanpa flag berperilaku sama dengan gate web. | FR-LLM-17, FR-AI-29 |
| 7 | Outbox berbasis tarik: transaksi analisis hanya menyimpan hasil dan state kandidat di `job_notification_state`; `SendOutboxJob` memilih kandidat teratas dan membuat baris outbox individual; `BuildDigestJob` menyusun digest dari sisa kandidat. Antiduplikat memakai `dedupe_key` unik non-null: `job:{id}:individual:first`, `job:{id}:individual:upgrade`, `digest:{tanggal_WIB}`, `operational:{episode_key}`; `window_id` informasional. | FR-NOTIF-14, SDD §3.10 / §4.8 |
| 8 | **Run** notifikasi = satu eksekusi `SendOutboxJob` (tiap menit), maksimal 10 email individual per run, skor tertinggi dulu; kelebihan masuk digest berikutnya dan tetap kandidat. Jendela kirim = `min(penutupan jendela kandidat, eligible + 24 jam)`. Individual dikirim secepatnya; digest hanya pada jadwal digest. Kandidat yang tidak terkirim dicatat `missed_at`/`missed_reason` ("terlewat"), tampil dengan badge **"Notifikasi terlewat"** tanpa filter baru. N digest default 10, rentang 1–50. | FR-NOTIF-06, FR-NOTIF-08, FR-NOTIF-09, FR-DETAIL-02, FR-LIST-10, NFR-UX-04, BR-14 |
| 9 | Plafon email harian wajib diisi: default 100, rentang 1–1000, tidak dapat dikosongkan; cadangan operasional default 10 dan tidak melebihi plafon. | FR-NOTIF-17, FR-SETTINGS-02, FR-SETTINGS-14, AC-05 |
| 10 | `notifications.operational` adalah status turunan (aktif otomatis bila email terkonfigurasi dan tidak dijeda), ditampilkan di UI, bukan toggle manual. Episode pesan operasional memakai kunci: `source_failure:{source_id}:{failure_episode_started_at}`, `profile_incomplete:{interval_id}:{episode_started_at}`, `budget:{YYYY-MM}:{80\|100}`, `runtime_monitor:{pause_started_at}`, `llm_outage:{outage_started_at}`, `llm_halted:{halt_started_at}`; episode baru setelah pulih lalu gagal lagi. | FR-NOTIF-15, FR-SETTINGS-09, NFR-OPS-07, BR-16, SDD §3.10 |
| 11 | Pemetaan error SMTP: timeout/koneksi/4xx sementara (421, 450, 451, 452) → retry maksimal 5 kali lalu tunda; autentikasi/akses ditolak (530, 534, 535, 538) → pause kanal + banner/log; 5xx permanen lain (550, 551, 552, 553, 554, dan lainnya di luar daftar autentikasi) → tandai gagal + alert tanpa pause kanal. SMTP satu-satunya transport MVP. | FR-NOTIF-14, FR-NOTIF-18, §3.3 |
| 12 | Definisi tunggal badge **"Dianalisis terlambat"**: dianalisis >3×24 jam waktu efektif sejak `first_seen`. Gangguan LLM >1 jam hanya menunda dan mengirim alert operasional, tidak dengan sendirinya memberi badge; lowongan yang melewati batas tidak dinotifikasi. | FR-COLLECT-18, FR-AI-26, FR-NOTIF-08, FR-NOTIF-11 |
| 13 | Recheck soft-404 tertarget lewat `SoftNotFoundRecheckJob` (fetch langsung URL lowongan) untuk semua jenis sumber termasuk sitemap/RSS: ≤6 jam bila masih dalam jendela, atau 3 hari bila di luar. Pengecekan ringan 14 hari hanya untuk lowongan aktif sumber normal tanpa deadline. | FR-SOURCE-19, FR-COLLECT-10 |
| 14 | Analisis menyimpan dua tanggal acuan: `duration_reference_date` (tanggal analisis) untuk durasi dan `age_reference_date` (`published_at` bila ada, selain itu tanggal analisis) untuk umur; detail menampilkan keduanya berlabel. Umur dihitung backend dari tahun lahir; tahun lahir kosong = tidak dapat dicek. | FR-AI-02, FR-AI-11, FR-AI-28, FR-DETAIL-07 |
| 15 | Kata kunci Program Pelatihan punya `match_mode` (`phrase_ci`/`abbrev_upper`); UI menawarkan pilihan dengan inferensi awal, backend selalu memakai mode tersimpan. | FR-JOB-05, FR-SETTINGS-11 |
| 16 | Tombol Terapkan menulis `reference_list_versions` append-only (`list_kind`, versi, snapshot JSON, hash); `reference_state.applied_version` menunjuk versi aktif; ekstraksi/analisis mencatat versi + hash; prefilter menerima `ReferenceConfig` (bidang target, `related_codes`, versi daftar). Impor YAML menulis ke draf dan berlaku setelah Terapkan. Perubahan daftar yang dipakai ekstraksi memicu auto-retry ekstraksi; perubahan kata kunci Program Pelatihan hanya memicu penentuan ulang jenis + prefilter. | FR-SETTINGS-10, FR-SETTINGS-11, FR-AI-15, FR-AI-17, FR-JOB-05 |
| 17 | Lowongan menyimpan `fields` (array kode bidang), `level` enum resmi (Entry, Junior, Mid, Senior, Tidak diketahui), `published_at`, `salary_text`, `qualifications` (array `persyaratan[].teks`), dan `description` (teks bersih collector). Filter level opsional termasuk "Tidak diketahui". | FR-JOB-01, FR-JOB-02, FR-JOB-17, FR-LIST-04, FR-COLLECT-05 |
| 18 | Auto-retry `analisis_gagal` per tahap: `ekstraksi` → `menunggu_ekstraksi` bila prompt/model ekstraksi atau versi/hash daftar acuan berubah; `analisis` → `menunggu_analisis` bila prompt/model analisis atau `rules_hash` berubah, dan → `menunggu_ekstraksi` bila prompt/model ekstraksi atau daftar acuan berubah; bila keduanya berubah, ekstraksi menang. `validation_failure_count` direset 0 hanya pada auto-retry karena perubahan versi. Retry manual tidak mereset dan memberi satu percobaan tambahan; gagal lagi → `analisis_gagal`. | FR-COLLECT-15, FR-COLLECT-19, FR-DETAIL-10 |
| 19 | Tes ulang gagal pada sumber Aktif: status tetap Aktif, hasil disimpan/ditampilkan sebagai peringatan, baseline dan hitungan tidak direset, crawl terjadwal tetap berjalan; sumber Aktif hanya menjadi Bermasalah lewat aturan kegagalan collector. Sumber baru yang gagal tes pertama → Bermasalah. (Menutup TBD-02.) | FR-SOURCE-05, FR-SOURCE-08, FR-COLLECT-14, AC-02 |
| 20 | Penghitungan biaya dan batas biaya aktif hanya bila kedua slot punya harga lengkap. Bila satu slot tanpa harga: slot itu tidak dihitung biayanya, ambang biaya nonaktif, kuota efektif = plafon 100, token tetap dicatat, banner permanen menyebut slot yang belum berharga (mode token). (Menutup TBD-04.) | FR-LLM-09, FR-COLLECT-16, NFR-COST-06/07, §3.5.2 |
| 21 | Render tidak pernah berjalan tanpa sandbox. Bila sandbox penuh tidak tersedia di produksi, jalur render dinonaktifkan seluruhnya dan hanya fetch statis yang dipakai; sumber yang memerlukan render ditandai `butuh_render` dan gagal dengan alasan butuh render. Bila teks statis <300 karakter: sumber bertanda `butuh_render` → sumber gagal; sumber lain → lowongan langsung `tidak_dapat_dinilai` alasan `teks_pendek` tanpa panggilan LLM. (Menutup TBD-05.) | NFR-SEC-16, FR-COLLECT-05, FR-SOURCE-02, FR-AI-06, SDD §6.6 |
| 22 | Pemicu render = daftar tetap di kode (T): `deskripsi`, `kualifikasi`, `persyaratan`, `tanggung jawab`, `requirements`, `qualifications`, `responsibilities`, `job description`; pencocokan tanpa membedakan huruf besar-kecil; tidak ada yang cocok → render (sama seperti <300 karakter/judul hilang); dapat diperluas lewat kode. | FR-COLLECT-05, FR-SETTINGS-14 |
| 23 | `TestSourceJob` berjalan di antrean collector, memakai satu dari 2 slot paralel sumber, mematuhi `render_lock` global dan jeda per-domain, mengambil `source_locks` yang sama. Bila sumber sedang di-crawl, tes ditolak ("sumber sedang di-crawl; coba lagi setelah selesai") tanpa menunggu; crawl terjadwal saat tes sumber yang sama berjalan ditunda ke siklus berikutnya dan bukan kegagalan. Kriteria hasil: 0 kandidat → gagal "tidak ada lowongan terbaca"; 1–2 kandidat → semua sampel lulus; ≥3 kandidat → minimal 2 dari 3 lulus. | FR-SOURCE-05, FR-COLLECT-14, AC-02 |
| 24 | Tombol Tes koneksi = satu panggilan kecil per profil yang diuji, menyimpan `last_test_ok` + waktu per profil; `llm:check` tanpa argumen menguji tiap profil yang dipakai slot aktif sekali; `--slot`/`--profile` mempersempit target; `last_test_ok` menjadi "belum diuji" bila model/endpoint/kunci berubah. | FR-LLM-13, AC-06 |
| 25 | "Tidak ada preferensi" per dimensi (sistem kerja, wilayah, jenis lowongan) dihitung terisi dan berarti dimensi tidak menyaring; dimensi kosong berbeda dan membuat profil belum lengkap. | FR-PROFILE-05, FR-PROFILE-06, FR-AI-15 |
| 26 | Alasan tunggal `tidak_dapat_dinilai` berurutan: `teks_pendek` (diperiksa sebelum ekstraksi, tanpa LLM, pipeline berhenti) → `tanpa_requirement` → `requirement_kurang` → `coverage_rendah`. Alasan tampil di detail dan tidak mengubah keanggotaan daftar. | FR-AI-02, FR-AI-06, FR-AI-16, FR-DETAIL-02 |
| 27 | Status lowongan saat detail baru berhasil di-fetch: (1) deadline diketahui dan < hari ini WIB → `kedaluwarsa`; (2) selain itu soft-404 pertama → `tidak diketahui`; (3) selain itu → `aktif`. Deadline hari ini tetap `aktif` sampai 23:59 WIB; lowongan tetap disimpan. | FR-JOB-10, FR-JOB-11, FR-JOB-07 |
| 28 | Ambang notifikasi lebih tinggi `max(threshold, batas Sangat Cocok = 80)` berlaku bila `job_type` atau `level` `tidak_diketahui`, diterapkan sekali meskipun keduanya tidak diketahui. Badge "Level tidak diketahui" hanya bila level tidak diketahui; badge "Jenis tidak diketahui" bila jenis tidak diketahui; keduanya tampil bila keduanya tidak diketahui; keduanya terdaftar di daftar badge dan filter, serta eligible Rekomendasi bila threshold terpenuhi. | FR-NOTIF-02, FR-NOTIF-05, FR-LIST-07, FR-LIST-10, NFR-UX-04 |
| 29 | Penyelarasan editorial: rujukan SDD ke v0.4, daftar keputusan E1–E46, AC-01–AC-07, pengecualian `/setup` di SDD §8.5, NFR-SEC-02 tanpa "sidik jari", pengaturan M/S di SDD §4.3, NFR-SEC-05 email penerima di web, NFR-TECH-01 model per profil + evaluasi web/CLI, FR-NOTIF-18 SMTP satu-satunya transport MVP, port SMTP masuk pemicu konfirmasi FR-SETTINGS-13, NFR-COST-08 ber-Cfg T, label badge diseragamkan, FR-AI-13 rentang umur dari tahun lahir + empty state, FR-AI-20 alasan email diturunkan backend dari kalimat pertama `reasoning` maks 200 karakter, `llm_calls` menambah `evaluation_run_id` dan `profile_id`, rute reset `DELETE /settings/{bagian}/{key}` menulis versi baru, dan istilah pull diselaraskan dengan `next_attempt_at`. | FR-AI-13, FR-AI-20, FR-SETTINGS-13, FR-SETTINGS-15, FR-LLM-15, FR-NOTIF-18, NFR-SEC-02/05/16, NFR-TECH-01, NFR-UX-04, NFR-COST-08, D.1–D.5, SDD §1.3/§2.10/§3.8/§4.3/§5.2/§6/§8.5/§10 |
| 30 | Daftar TBD diperbarui: TBD-02, TBD-04, TBD-05 ditutup; TBD-01, TBD-03, TBD-06 tetap terbuka. | Lampiran C |

**Penyelarasan wajib di SDD v0.4** (seluruhnya diterapkan di `sdd.md` v0.4): perubahan skema dan transaksi (Q2–Q23), kolom/tabel baru (`fields`, `level`, `reference_list_versions`, `match_mode`, dua tanggal acuan, `dedupe_key`, `missed_at`/`missed_reason`, `structured_mode` per slot, `fixtures_hash`, `test_set_version`, `gate_group_id`/`pass_no`, lock evaluasi dengan heartbeat/TTL, `llm_calls.profile_id`/`evaluation_run_id`, `job_notification_state`), kontrak status detail baru, aturan render tanpa sandbox, konfigurasi wajib plafon harian, status operasional turunan, episode operasional, dan seluruh perbaikan editorial serta matriks keterlacakan AC-07/NFR/SRS ID yang tertunda.

**D.7 Perubahan v1.5 (2026-12-20) dan penyelarasan SDD v0.6**

Penutupan enam temuan kesiapan `review-findings-readiness-2026-12-20.md` (H-01, M-01, M-02, M-11, M-13, M-14). Bila D.1–D.6 berbeda, D.7 yang berlaku.

| # | Keputusan | Requirement / bagian terdampak |
|---|---|---|
| 1 | **H-01 rate limit login.** Ambang 5 gagal/15 menit per IP (bukan 6); IP ditahan dan semua percobaan ditolak 429 sampai jendela tetap 15 menit sejak kegagalan pertama berakhir, termasuk kredensial benar; percobaan selama ditahan tidak memperpanjang jendela. Batas akun: semua kegagalan yang sampai ke `POST /login` (password, TOTP, kode pemulihan, username salah) dihitung; jendela tetap 60 menit sejak kegagalan pertama (bukan bergulir); setelah 20 kegagalan verifikasi diserialkan per akun lewat lock (satu request menunggu paling lama 5 detik, request lain saat lock dipegang langsung 429, tanpa sleep). Login lengkap (password + TOTP/kode pemulihan lolos) mereset hitungan dan jendela; kegagalan `/setup` dan konfirmasi password tidak dihitung. AC-01 dan SDD §8.5 memakai angka 5 serta skenario lock akun. | FR-AUTH-09, AC-01, SDD §5.2, §6.2, §8.5 |
| 2 | **M-01 perubahan penerima email.** Mengubah alamat penerima hanya memerlukan konfirmasi password; rahasia SMTP tetap. Rahasia dihapus dan wajib diinput ulang hanya saat base URL LLM atau host/port SMTP berubah. | FR-SETTINGS-13, SDD §3.13, §6.8, §8.5 |
| 3 | **M-02 setelan Notifikasi.** `notify.operational_reserve` rentang 1 sampai (`notify.daily_cap` − 1), harus lebih kecil dari plafon; simpan ditolak dengan pesan jelas bila cadangan ≥ plafon (mis. plafon diturunkan ke 5 sementara cadangan masih 10). `notify.digest_hour` `HH:MM` WIB 00:00–23:59; `notify.individual_per_run` 1–10 hanya dapat diturunkan dari default. Daftar kunci konkret ditambahkan di SDD §3.13. | FR-SETTINGS-04, 14, FR-NOTIF-09, 17, SDD §2.4, §3.13, §4.6, §5.2, §5.5, §8.3, §8.5 |
| 4 | **M-02 setelan Operasional (opsi B).** `operational.ai_daily_cap` (default 100, rentang 1–100) menggantikan plafon keras 100; kuota efektif = `max(1, min(ai_daily_cap, floor(target ÷ biaya rata-rata ÷ 30)))`, minimal 1 dan UI menampilkan peringatan bila hasil hitung 0; mode token memakai `ai_daily_cap`; `budget_target_usd` dan `budget_cap_usd` 0,01–1000,00 (target ≤ cap); `budget_warning_pct` default 80% dari cap, rentang 1–99. `operational.crawl_frequency_hours` 1–24 jam; `SoftNotFoundRecheckJob` berjalan independen dari jadwal crawl. Kunci dedupe ambang biaya menjadi `budget:{tanggal}:{warning\|100}`. | FR-COLLECT-08, 10, 16, FR-LLM-09, FR-NOTIF-15, NFR-COST-04, 06, SRS §3.2.8, SDD §3.5, §3.8, §3.10, §3.13, §4.6, §5.5 |
| 5 | **M-11 "teruji" vs email.** Validasi saat simpan hanya memeriksa format dan aturan alamat, bukan kredensial SMTP. "Teruji" hanya untuk LLM (`last_test_ok`); langkah email di Kartu Setup maksimal "terisi" dengan petunjuk "disarankan kirim email uji". Tidak ada flag baru dan M-12 tidak disentuh. | FR-SETTINGS-06, 12, FR-NOTIF-18, SDD §2.4, §2.8, §3.13, §5.2, §6.8, §8.3 |
| 6 | **M-13 kode setup.** Kode hanya diterbitkan entrypoint container `web` lewat `setup-code:issue` saat perintah yang dijalankan php-fpm dan belum ada baris `users` sama sekali; worker, collector, dan CLI lain tidak menerbitkan kode. Start ulang `web` tanpa baris `users` mengganti kode; saat pemulihan (`user:reset`, baris `users` ada dengan `login_enabled` salah) start ulang `web` tidak mengganti kode. Urutan instalasi pertama `db → migrate → web`; perintah artisan yang sama tersedia manual sebagai jaring pengaman. | FR-AUTH-10, 12, AC-01, SDD §4.3, §5.2, §5.8, §6.2, §7.8, §8.5 |
| 7 | **M-14 healthcheck `web`.** Healthcheck memakai skrip kecil `cgi-fcgi` ke FastCGI `127.0.0.1:9000` dengan `SCRIPT_FILENAME`, `SCRIPT_NAME`, `REQUEST_METHOD=GET`, `REQUEST_URI=/health`; lulus hanya bila `Status: 200` dan body sehat (karena `cgi-fcgi` keluar 0 walau respons 500). `/health` di luar middleware sesi. `depends_on`: `web` menunggu `db` sehat; `caddy` menunggu `web` sehat; `worker` dan `collector` menunggu `db` sehat. | NFR-OPS-09, SDD §5.2, §6.3, §7.3, §7.8, §8.7, §10 |

**D.8 Perubahan v1.6 (2026-12-22) dan penyelarasan SDD v0.7**

Penutupan lanjutan `review-findings-readiness-2026-12-20.md` (L-07, M-19, M-20, H-02, L-04, L-05). Bila D.1–D.7 berbeda, D.8 yang berlaku.

| # | Keputusan | Requirement / bagian terdampak |
|---|---|---|
| 1 | **L-07 hash kode setup dan kode pemulihan.** Kode setup (acak 128 bit) disimpan sebagai hash SHA-256 karena entropinya sudah 128 bit; kode pemulihan disimpan sebagai hash argon2id karena kode pendek yang dapat diketik berentropi rendah. | FR-AUTH-10, FR-AUTH-13, SDD §4.3, §6.2, §6.8 |
| 2 | **M-19 DoD M1.** DoD M1 SDD diselaraskan dengan SRS M1: profil 9 kelompok, source registry, bagian Akun/Operasional/Daftar acuan, dan kartu Setup. | SDD §8.9, SRS §3.5.1 |
| 3 | **M-20 `APP_KEY` collector.** `tanpa APP_KEY` adalah desain target; `APP_KEY` berbeda yang tidak dapat mendekripsi rahasia adalah fallback hasil spike M2 (bukan kontradiksi). | SDD §6.8, §8.9, §9.3 |
| 4 | **H-02 tombol evaluasi.** Evaluasi ditawarkan bila fixtures lengkap dan tidak ada evaluasi berstatus `queued`/`running`. | SDD §5.2, FR-LLM-17, FR-LLM-18 |
| 5 | **L-04 rujukan `tahap_gagal`.** Rujukan `FR-AI-08` diganti `FR-COLLECT-15`. | SDD §4.3, §4.4 |
| 6 | **L-05 istilah basi.** `EvaluationLock` dihapus dari daftar antarmuka; E20 menyebut tiga antrean (`collector`, `default`, `evaluation`); `analyses.config_hash` = `setting_versions.rules_hash` yang berlaku saat analisis. | SDD §5.1, Lampiran A E20, §4.3; CHANGELOG E20 |

**D.9 Perubahan v1.7 (2026-12-23) dan penyelarasan SDD v0.8**

Penutupan lanjutan `review-findings-readiness-2026-12-20.md` (B-10, B-06, H-14, H-13, B-04, H-05, M-18, L-01, M-03, M-04, M-05, M-17). Bila D.1–D.8 berbeda, D.9 yang berlaku.

| # | Keputusan | Requirement / bagian terdampak |
|---|---|---|
| 1 | **B-10 retry manual dan dilihat.** `jobs_posting.manual_retry_date` + `manual_retry_count` (3/hari per lowongan, hitungan bersama `detail_gagal`/`analisis_gagal`, reset saat tanggal WIB berganti); `viewed_at` diisi saat GET detail, bukan tautan email. Retry `detail_gagal` memberi satu percobaan (`detail_attempts = 2`); retry `analisis_gagal` tidak mereset `validation_failure_count`. | FR-DETAIL-10, FR-LIST-14, FR-COLLECT-19, SDD §2.4, §3.5, §4.3, §4.4, §5.2 |
| 2 | **B-06 + H-14 `dikecualikan` dan recompute.** `excluded_reason` (`bukan_lowongan`/`prefilter`/`gerbang`) + `excluded_detail`; `bukan_lowongan` hanya keluar lewat penghapusan pengecualian URL (job lama ikut diubah, termasuk `kedaluwarsa`; ekstraksi valid hash sama dipakai tanpa LLM), prefilter/gerbang keluar lewat `RecomputeEligibilityJob` dua arah; `dianalisis`/`menunggu_analisis`/`perlu_analisis_ulang` yang kini gagal menjadi `dikecualikan`; saat lolos hormati `not_assessable_reason`/analisis versi lama/current; prefilter/gerbang dicek sebelum setiap analisis termasuk retry `analisis_gagal`. Satu gelombang re-analysis memakai job idempoten kunci debounce tetap dan `ShouldBeUniqueUntilProcessing`, membaca profil terbaru, hanya menandai analisis usang (aman A→B→A). `first_seen` sebelum `ever_complete_at` bukan kandidat notifikasi. | FR-PROFILE-03, FR-PROFILE-07/08, FR-COLLECT-04, FR-COLLECT-15, FR-COLLECT-18/19, FR-AI-14, FR-AI-17/18/19, FR-NOTIF-08, SDD §2.5, §3.5, §3.9, §3.10, §4.3, §4.8, §5.7, §8.3, Lampiran E45 |
| 3 | **H-13 cascade `sources` dengan riwayat.** Hapus sumber = satu transaksi cascade ke `jobs_posting`, `source_url_exclusions`, `crawl_runs`, `source_locks`, `source_test_results`, lalu anak lowongan kecuali riwayat; `ai_job_usage_days`, `llm_calls`, dan outbox non-pending dipertahankan dengan `job_id` historis tanpa FK; outbox individual `pending` dihapus eksplisit; `domain_throttle` tetap; hapus ditolak bila `source_locks` aktif. `PurgeRetentionJob` menghapus outbox non-pending 6 bulan (`created_at`) dan `ai_job_usage_days` 6 bulan (`usage_date`). | FR-SOURCE-16, FR-COLLECT-16, NFR-SEC-14, SDD §4.2, §4.3, §4.8, §6.4, §6.8 |
| 4 | **B-04 reservasi kuota.** `new_job_reserve = max(1, ceil(20% × kuota_efektif))`; `new` boleh selama total + 1 ≤ kuota, `backfill`/`reanalysis`/`backlog` hanya bila total + 1 + reserve ≤ kuota; `usage_kind` disimpan di `ai_job_usage_days`; kuota efektif 1 hanya `new` (disengaja); baris lowongan/hari yang sudah ada tidak dicek ulang. | FR-COLLECT-16, FR-COLLECT-20, SDD §3.5, §4.3, §4.4, §4.8, Lampiran E47 |
| 5 | **H-05 transisi collector.** `crawl_runs.links_found` = link unik lolos filter; baseline NULL sampai crawl lengkap pertama, update hanya tanpa drop, drop ≥50% + ≥3 link hilang menahan update/expiry, `baseline_reset_pending` saat Tes lulus; siklus sukses = listing berhasil, bukan drop, bukan 0 link; `failure_streak`/`transient_streak` reset hanya oleh siklus sukses, 4 siklus sementara = 1 kegagalan; `ever_activated_at` diisi setelah listing pertama sukses, sebelum itu backfill; edit URL/host/selector mengulang backfill. Soft-404: `now + 6 jam` di dalam jendela atau `now + 3 hari` di luar, disimpan di `soft_not_found_recheck_at`, digeser atomik +1 jam saat dispatch, gagal sementara dijadwalkan ulang +6 jam/+3 hari; `LightRecheckJob` memakai `light_checked_at` dan `COALESCE(light_checked_at, last_verified_at)`. | FR-COLLECT-06, FR-COLLECT-10/11/12/13, FR-SOURCE-05/12/15, SDD §2.5, §3.5, §3.9, §4.3, §4.8, §5.9, §5.10, Lampiran E45 |
| 6 | **M-18 cache robots.** Tabel `robots_cache` (`outcome` `allow_all`/`rules`/`disallow_all`/`fetch_error`, `body`, `fetched_at`, `expires_at`); rules/404 24 jam, `fetch_error` (5xx/timeout) 1 jam dan dihitung error sementara; pengguna DB collector boleh akses hanya ke tabel ini, bukan `cache` umum. | NFR-COMP-03, SDD §3.9, §4.3, §4.4, §5.3, §6.6, §6.8, §8.5 |
| 7 | **L-01/M-03/M-04/M-05 langkah collector.** Rute `POST /sources/{id}/not-a-job` (payload `url`) dan `POST /jobs/{id}/not-a-job`; 404/410 di `FetchDetailJob` → `status = kedaluwarsa` dan bukan `detail_gagal`; semua pemilih melewati `kedaluwarsa`; anggaran crawl 4 jam → `truncated=true`, sisa `menunggu_detail`; `TestSourceJob::$timeout = 180` detik dari `started_at`, status di `source_test_results` (`queued`/`running`/`done`/`failed`), `LockSweeperJob` timeout 180+30 detik; `collector.retry_after = 15000` detik dan `CrawlSourceJob::$timeout = 14700` detik. | FR-COLLECT-04/07/14, FR-SOURCE-12/16, SDD §2.5, §3.5, §3.9, §4.3, §4.4, §4.8, §5.2, §5.3, §5.8, §5.9, §8.3, §8.5, Lampiran E20/E45 |
| 8 | **M-17 kontrol Chrome vs egress.** Hanya ditambahkan sebagai checklist spike M2 (verifikasi pipe/CDP tanpa loopback atau pengecualian sempit); desain egress §6.6/§7.4 tidak diubah. | SDD §9.3, Lampiran E54 |

**D.10 Perubahan v1.8 (2026-12-23) dan penyelarasan SDD v0.9**

Penutupan tiga celah kesiapan sebelum M1: alur `/setup` tertunda, skema YAML daftar acuan, dan pembatas tahap TOTP per akun. Bila D.1–D.9 berbeda, D.10 yang berlaku.

| # | Keputusan | Requirement / bagian terdampak |
|---|---|---|
| 1 | **Alur `/setup` tertunda (E58).** `POST /setup` memvalidasi kode setup aktif lalu hanya menyimpan `setup_code_id`, username, hash password argon2id, rahasia TOTP terenkripsi `APP_KEY`, dan 10 hash kode pemulihan argon2id di sesi server; tidak menulis `users` dan tidak menambah kolom state. Respons menampilkan rahasia TOTP (QR/teks) dan 10 kode pemulihan plain text sekali; `GET /setup` tidak pernah menampilkan ulang rahasia. `POST /setup/totp` hanya menerima sesi tertunda sah, memakai pembatas `/setup` 5 gagal/15 menit per IP, dan memeriksa kode setup masih aktif; TOTP valid menjalankan satu transaksi yang menulis/memperbarui `users` (`login_enabled=true`, `totp_last_used_step=NULL` saat pemulihan), menulis 10 `recovery_codes`, mengisi `setup_codes.used_at`, lalu menghapus data tertunda. TOTP salah tidak menulis apa pun dan tidak menghanguskan kode setup; kode setup diganti/dipakai membatalkan data tertunda; `user:reset` memakai alur sama dan mempertahankan `login_enabled=false` sampai TOTP valid. | FR-AUTH-10, 12, 13, FR-AUTH-03, NFR-SEC-08, NFR-SEC-10; SRS v1.8; SDD §1.5, §2.2 UC-17, §2.3, §2.4, §3.3, §3.13, §4.3, §4.8, §5.2, §5.8, §6.2, §6.3, §6.4, §6.8, §6.11, §7.8, §8.3, §8.5, §8.8, §8.9, §10.2, §10.3, Lampiran A E34/E50/E58 |
| 2 | **Skema YAML daftar acuan (E59).** Satu berkas hanya untuk satu `list_kind` (`bidang`, `wilayah`, `jurusan`, `sertifikasi`, `kata_kunci_program_pelatihan`) dengan kunci tingkat atas tepat `version` (bilangan bulat 1), `list_kind`, dan `items`; item wajib `code` (unik, tidak kosong) dan `label` (tidak kosong); `match_mode` (`phrase_ci`/`abbrev_upper`) wajib hanya untuk `kata_kunci_program_pelatihan`; `related_codes` hanya untuk `bidang` dan harus menunjuk kode di berkas yang sama; field opsional default `aliases []`, `is_archived false`, `is_example false`, `sort_order 0`; kunci asing ditolak. Batas 256 KB diperiksa sebelum parsing; parser YAML aman tanpa objek/tag kustom, dokumen ganda, atau anchor/alias ekspansif; satu item tidak valid menolak seluruh berkas dengan pesan baris/item dan field tanpa mengubah draf. Impor yang lolos hanya menulis `reference_drafts` dalam satu transaksi sampai Terapkan; ekspor dan preset memakai skema/validator yang sama. | FR-SETTINGS-10, 11; SRS v1.8; SDD §2.2 UC-19, §2.3, §2.4, §3.3, §4.3, §4.6, §4.8, §5.2, §6.11, §7.8, §8.3, §8.5, §8.8, §8.9, §10.2, Lampiran A E42/E59 |
| 3 | **Pembatas tahap TOTP per akun (E60).** Pembatas ketiga yang aditif terhadap pembatas per IP (5 gagal/15 menit, IP klien nyata) dan per akun (20 kegagalan/60 menit dengan lock): maksimal 10 kode TOTP atau kode pemulihan salah per akun dalam jendela tetap 60 menit sejak kegagalan pertama, lintas IP; setelah ambang `POST /login/totp` ditolak 429 sampai jendela berakhir termasuk untuk kode benar dan kegagalan selama ditahan tidak memperpanjang jendela. Login lengkap mereset ketiga pembatas; `user:reset` mereset pembatas tahap TOTP; kegagalan `/setup` dan `/setup/totp` tidak dihitung pada ketiga pembatas login dan memakai pembatas `/setup` 5 gagal/15 menit per IP. | FR-AUTH-09, 13, NFR-SEC-04; SRS v1.8; SDD §1.5, §2.2 UC-01, §2.4, §4.6, §5.2, §5.8, §6.2, §6.3, §6.11, §8.3, §8.5, §8.8, §8.9, §10.2, §10.3, Lampiran A E50/E51/E60 |
| 4 | **Sinkronisasi rujukan versi.** SRS naik ke v1.8 (SDD acuan v0.9, keputusan E1–E60); SDD naik ke v0.9 dengan Lampiran A E58–E60 dan riwayat D.10 ini. | SRS header, §1.6; SDD header, §10.5, Lampiran A; CHANGELOG D.10 |

**D.11 Perubahan v1.9 (2026-12-23) dan penyelarasan SDD v0.10**

TOTP menjadi opsional tetapi aktif secara default saat `/setup`; dapat dilewati sebelum rahasia dibuat dan diaktifkan kemudian dari Pengaturan → Akun. Bila D.1–D.10 berbeda, D.11 yang berlaku.

| # | Keputusan | Requirement / bagian terdampak |
|---|---|---|
| 1 | **TOTP opsional dengan default aktif (E50).** Pendaftaran TOTP saat `/setup` aktif secara default dan dapat dilewati sebelum rahasia dibuat; jalur lewati langsung membuat akun aktif tanpa TOTP dan tanpa kode pemulihan. Setelah TOTP aktif, login selalu meminta kode TOTP atau kode pemulihan setelah password benar; tidak ada jalur lewati per login. Aktivasi dari Pengaturan → Akun: `POST /settings/akun/totp` meminta password saat ini dan menyimpan rahasia TOTP baru di payload sesi terenkripsi `APP_KEY`; `POST /settings/akun/totp/confirm` dengan kode valid dalam satu transaksi menulis `users.totp_secret`, mengisi `totp_last_used_step` dengan langkah waktu kode diterima, menulis 10 `recovery_codes`, membatalkan semua sesi lain (sesi saat ini tetap), dan menampilkan 10 kode pemulihan plain text sekali. Bila TOTP sudah aktif, aktivasi ditolak dan tidak ada tombol nonaktifkan/ganti dari web; pendaftaran ulang hanya lewat `user:reset`. | FR-AUTH-01, 02, 03, 11, 13; NFR-SEC-08; AC-01; SDD §1.3, §2.2 UC-01, §2.3, §2.4, §3.13, §4.3, §4.6, §4.8, §5.2, §5.8, §6.1, §6.2, §6.3, §6.8, §8.3, §8.5 |
| 2 | **Alur `/setup` dan `totp_last_used_step` (E58).** `GET /setup` selalu menampilkan form awal dan tidak pernah menampilkan rahasia TOTP atau kode pemulihan; tidak ada `/setup/cancel`. `POST /setup` selalu memvalidasi kode setup aktif dan username/password, lalu menimpa atau membuang payload tertunda sebelumnya. Jalur default menyimpan payload tertunda di sesi server (`setup_code_id`, username, hash password argon2id, rahasia TOTP terenkripsi `APP_KEY`, 10 hash kode pemulihan argon2id), belum menulis `users`, lalu menampilkan rahasia TOTP dan 10 kode pemulihan sekali serta form konfirmasi TOTP. `POST /setup/totp` valid dalam satu transaksi menulis/memperbarui `users` (`login_enabled=true`), mengisi `totp_last_used_step` dengan langkah waktu kode diterima, menulis 10 `recovery_codes`, dan mengisi `setup_codes.used_at`; TOTP salah tidak menulis apa pun dan tidak menghanguskan kode setup. Jalur `skip_totp=1` dalam satu transaksi menulis `users` (`login_enabled=true`, `totp_secret=NULL`, `totp_last_used_step=NULL`), menghanguskan kode setup, menghapus payload tertunda, tanpa membuat rahasia TOTP atau kode pemulihan, lalu mengarahkan ke `/login` tanpa sesi. `user:reset` memakai alur yang sama dan mempertahankan `login_enabled` salah sampai jalur lewati atau `POST /setup/totp` valid. | FR-AUTH-02, 10, 12, 13; NFR-SEC-08, 10; SDD §1.5, §2.2 UC-17, §2.3, §2.4, §3.3, §3.13, §4.3, §4.8, §5.2, §5.8, §6.2, §6.3, §6.8, §7.8, §8.5, Lampiran A E58 |
| 3 | **Pembatas login dan pembatas aktivasi TOTP.** Pembatas per akun 20 kegagalan/60 menit tetap berlaku untuk password, TOTP, kode pemulihan, dan username salah; bila TOTP aktif, ditambah pembatas tahap TOTP per akun 10 kode TOTP/kode pemulihan salah/60 menit lintas IP yang menolak 429 termasuk kode benar setelah ambang. Pembatas aktivasi TOTP per akun untuk `POST /settings/akun/totp/confirm`: maksimal 5 kode TOTP salah dalam jendela tetap 15 menit sejak kegagalan pertama; setelah ambang, konfirmasi ditolak 429 termasuk untuk kode benar; percobaan selama ditahan tidak memperpanjang jendela. Password salah saat aktivasi dihitung pada pembatas konfirmasi password; kegagalan `/setup` dan `/setup/totp` tidak dihitung pada pembatas login dan memakai pembatas `/setup` 5 gagal/15 menit per IP. Login lengkap mereset hitungan dan jendela ketiga pembatas login; aktivasi TOTP berhasil dan `user:reset` mereset pembatas aktivasi; `user:reset` mereset pembatas tahap TOTP. | FR-AUTH-09, 13; NFR-SEC-04; SDD §2.4, §4.6, §5.2, §5.8, §6.2, §6.11, §8.3, §8.5, §10.2, Lampiran A E60 |
| 4 | **Risiko akun tanpa TOTP.** Akun tanpa TOTP hanya dilindungi password dan pembatas login; model ancaman menyarankan password unik dan akses lewat Tailscale. Layar lewati `/setup` menampilkan peringatan risiko singkat; Pengaturan → Akun menampilkan status "TOTP belum aktif" dan tombol Aktifkan TOTP. FMEA F14 menjadi `S=9/O=4/D=4/RPN=144`. | FR-AUTH-13; NFR-SEC-04; SDD §6.1, §6.2, §8.5; SRS §4.4 FMEA F14, AC-01 |
| 5 | **Asumsi implementasi.** Payload aktivasi TOTP memakai `sessions.payload` terenkripsi `APP_KEY`; tidak ada kolom DB baru dan tidak ada TTL tambahan selain masa berlaku sesi. Akun lama dengan `totp_secret` tetap TOTP aktif dan tidak dimigrasi paksa. ID requirement lama dipertahankan; tidak ada ID requirement baru. | SDD §4.3, §6.2, §6.8, §10.2; SRS §2.4, §3.1.1 |
| 6 | **Sinkronisasi rujukan versi.** SRS naik ke v1.9 dan SDD naik ke v0.10; E34, E50, E58, dan E60 diperbarui tanpa keputusan baru. | SRS header, §1.6; SDD header, §10.5, Lampiran A E34/E50/E58/E60; CHANGELOG D.11 |

---

## Bagian 2. SDD — Lampiran A. Log keputusan arsitektur (riwayat lengkap)

Keputusan hasil sesi System Architecture & Engineering. Bila ada keputusan yang digantikan, yang berlaku adalah yang terbaru.

| ID | Topik | Keputusan | Bagian SDD |
|---|---|---|---|
| E1 | Jumlah container | Lima: Caddy, web, collector, worker, MySQL | §3.4, §7.3 |
| E2 | Bentuk halaman | Server-rendered; **digantikan E16** (Inertia/React). Risiko kecepatan ditutup anggaran bundel E22 | §3.11 |
| E3 | Database | MySQL di container sendiri | §3.11, §4 |
| E4 | CI/CD | GitHub Actions → GHCR; deploy manual; dua image | §7.5 |
| E5 | HTTPS | Caddy | §7.2–7.4 |
| E6 | Inti penilaian | `App\Core` murni di dalam monolit | §3.7 |
| E7 | MySQL | MySQL resmi 8.4 LTS | §4.1 |
| E8 | Antar-proses | Antrean database + scheduler; **dirinci oleh E20** | §3.5 |
| E9 | Framework | Laravel | §3.11 |
| E10 | Akses data | Eloquent + query builder; migrasi kecil; **dirinci oleh E20** | §4.1, §4.8 |
| E11 | Config | Berkas config; **digantikan E18, lalu E32** | §4.6 |
| E12 | CLI evaluasi | Di VPS lewat `docker compose run`; fixtures di volume; hasil di DB; **diperluas E33** (evaluasi juga dari web) | §5.8, §8.6 |
| E13 | Backup | Cron host → container sekali jalan → age → S3 | §7.7 |
| E14 | Pilihan konvensional | Disetujui; **sebagian dirinci E20** | §3.12 |
| E15 | Lisensi | MIT | §1, §6.9 |
| E16 | Front-end | Inertia + React + TypeScript + Material UI | §3.11 |
| E17 | Bahasa collector | Seluruhnya PHP; Chrome dari PHP di balik `PageRenderer` | §3.9 |
| E18 | Format config | File config Laravel + daftar acuan YAML/JSON berversi; rahasia di environment; **digantikan E32** | §4.6 |
| E19 | Container web | Caddy + PHP-FPM | §7.3 |
| E20 | Konvensi Laravel | Antrean DB tiga nama (`collector`, `default`, `evaluation`), scheduler di worker, Eloquent/query builder, dsb. | §3.5, §3.12, §4.1 |
| E21 | Aset front-end | Disalin ke image Caddy dan disajikan Caddy | §7.3 |
| E22 | Anggaran bundel | ±300 KB gz JS awal halaman daftar, dicek di CI | §8.4 |
| E23 | Aturan front-end | DTO ke halaman, tanpa `dangerouslySetInnerHTML`, polling, SSR mati, Vitest | §5.2, §6.5 |
| E24 | Prinsip data | Satu baris per persyaratan; analisis append-only; snapshot profil; purge 6 bulan | §4.1 |
| E25 | Modul dan CLI | Tata letak modul + daftar perintah | §3.3, §5.8 |
| E26 | Memori container | MySQL ±768 MB, collector ±1,2 GB, web ±384 MB, worker ±512 MB (sejak E33), Caddy ±64 MB, swap | §7.9 |
| E27 | Banyak proses per container | Supervisor dengan restart berkala | §3.4 |
| E28 | Paralelisme collector | Dua proses; lock di DB dengan heartbeat per langkah | §3.9 |
| E29 | Akun tunggal | Dari environment lewat `user:sync`; sesi di DB; **digantikan E34** | §6.2 |
| E30 | Konvensi lanjutan | Disetujui | §3.12 |
| E31 | Kanal notifikasi | Email lewat mailer Laravel (SMTP sebagai transport acuan), menggantikan Telegram; **diperluas E41** (SMTP satu-satunya transport MVP). Alasan: preferensi pemilik. Trade-off diterima: push kurang instan, risiko spam, penyedia email sebagai dependensi | §3.10, §5.5 |
| E32 | Pengaturan | Default di kode, override di database lewat web, versi append-only, empat tingkat M/S/D/T; hanya kredensial infrastruktur di environment; **diperluas E42, E46** (daftar acuan berversi, reset, mode token, plafon wajib) | §3.13, §4.3, §4.6 |
| E33 | Evaluasi dari web | Antrean `evaluation` (satu proses), per kasus, pengaturan dibekukan, konfirmasi perkiraan biaya, hitungan pemakaian hold-out; `--reveal` dan `--debug-dump` tetap CLI; worker ±512 MB; **diperluas E38, E39** (dua tahap dalam satu grup, lock bersama, fixtures CLI-only) | §3.14, §8.6 |
| E34 | Akun | Dibuat lewat kode setup di log; `user:reset` untuk pemulihan; hash argon2id di database; konfirmasi password untuk aksi sensitif | §6.2 |
| E35 | Pengaman rahasia dan tujuan koneksi | Enkripsi `APP_KEY`, write-only, input ulang rahasia saat tujuan diganti, `ALLOW_LOCAL_ENDPOINTS` (LLM dan SMTP), tiga pengguna database, collector tanpa `APP_KEY` | §6.6, §6.8 |
| E36 | Tautan email | Individual ke URL lowongan asli yang tersimpan; digest dan operasional ke `APP_URL` | §3.10, §5.5 |
| E37 | Jenis lowongan | "Management Trainee" menjadi Program Pelatihan; kata kunci di daftar acuan (database); prioritas atas Fresh Graduate; **diperluas E42, E43** (`match_mode`, `level`, `fields`) | §4.4, §5.7 |
| E38 | Gate dua tahap dan lock evaluasi | Satu aksi gate = dua run berurutan otomatis dalam satu `gate_group_id` (`pass_no` 1–2); run kedua `skipped` dan grup gagal bila run pertama gagal; hanya grup lulus menulis `validated_versions`. Lock eksklusif `evaluation_lock` bersama web dan CLI (`holder`, heartbeat 30 dtk, TTL 5 mnt, `LockSweeperJob`); `eval:run` tanpa flag berparitas dengan gate web | §3.14, §4.3, §4.8, §5.2, §5.8 |
| E39 | Identitas kandidat dan fixtures | `version_hash` tanpa `structured_mode`; `structured_mode` per slot disimpan di run dan versi tervalidasi, dibandingkan `GateEvaluator`, masuk `candidate_key` (bersama `version_hash` tiap slot, hash prompt, `rules_hash`). Hold-out dihitung sekali per `candidate_key` per `test_set_version` aktif sejak satu hasil kasus tersimpan. Fixtures 40+10+10 dengan komposisi dan label lengkap (`FixtureStatus`); hanya CLI yang menulis, worker read-only; `--reveal` atomik (file sementara lalu rename), menarik cadangan, menolak bila kosong, menaikkan `test_set_version`, audit `fixture_mutations`, `fixtures_hash` dicatat run berikutnya | §3.14, §4.3, §4.7, §4.8, §6.8 |
| E40 | Outbox berbasis tarik | Transaksi analisis hanya menyimpan hasil dan state kandidat (`job_notification_state`); `SendOutboxJob` menarik kandidat teratas dan membuat outbox individual; `BuildDigestJob` menyusun digest dari sisa kandidat. Satu run = satu eksekusi `SendOutboxJob` (maks 10 individual, skor tertinggi dulu); jendela kirim = `min(penutupan jendela kandidat, eligible_at + 24 jam)`; kandidat terlewat dicatat `missed_at`/`missed_reason`. `dedupe_key` unik non-null (`job:{id}:individual:first`, `job:{id}:individual:upgrade`, `digest:{tanggal_WIB}`, `operational:{episode_key}`); `window_id` informasional; N digest default 10 (rentang 1–50) | §3.10, §4.3, §4.8, §5.5 |
| E41 | Email dan notifikasi | SMTP satu-satunya transport MVP; pemetaan kode SMTP (421/450/451/452 + timeout/koneksi → retry 5× lalu tunda; 530/534/535/538 → jeda kanal + banner/log; 550–554 dan 5xx lain → gagal + alert tanpa jeda kanal). `notify.daily_cap` wajib default 100 (rentang 1–1000, tidak dapat dikosongkan), cadangan operasional default 10 (≤ plafon); status `notifications.operational` turunan, bukan toggle; kunci episode operasional; ambang `max(threshold, 80)` bila `job_type` atau `level` `tidak_diketahui` (diterapkan sekali); badge "Level tidak diketahui"/"Jenis tidak diketahui"; alasan email dari kalimat pertama `reasoning` maks 200 karakter; definisi tunggal "Dianalisis terlambat" dan "Notifikasi terlewat" terpisah | §3.10, §5.5, §4.3, §2.8 |
| E42 | Daftar acuan dan prefilter | Terapkan menulis item + baris append-only `reference_list_versions` (snapshot + hash) dan memindahkan `reference_state.applied_version`/`applied_hash`; ekstraksi/analisis mencatat versi + hash; `match_mode` kata kunci Program Pelatihan dengan inferensi awal UI, backend memakai mode tersimpan; `ReferenceConfig` (`target_fields`, `related_codes`, versi) diberikan ke prefilter; impor YAML ke draf; perubahan daftar ekstraksi memicu ekstraksi ulang + auto-retry tahap `ekstraksi`, kata kunci hanya penentuan ulang jenis + prefilter; tidak mematikan notifikasi lowongan | §3.7, §3.13, §4.3, §4.6, §4.8, §5.7, §5.10 |
| E43 | Data lowongan dan analisis | `jobs_posting.fields` JSON array, `level` enum resmi, `qualifications` array `persyaratan[].teks`, `description` teks bersih collector, `published_at`, `salary_text`, `tahap_gagal`; `analyses` menyimpan `duration_reference_date` (tanggal analisis) dan `age_reference_date` (`published_at` bila ada, selain itu tanggal analisis); `not_assessable_reason` tunggal dengan prioritas `teks_pendek` → `tanpa_requirement` → `requirement_kurang` → `coverage_rendah` (`teks_pendek` diperiksa sebelum ekstraksi tanpa LLM); auto-retry `analisis_gagal` per tahap, reset `validation_failure_count` hanya pada auto-retry perubahan versi; retry manual satu percobaan tambahan tanpa reset | §4.3, §4.4, §2.5, §5.7 |
| E44 | Pemisahan ekstraksi dan analisis | `is_ambiguous`, `scope` (`umum`/`spesifik`), `gate_strictness` (`tegas`/`lunak`) dikeluarkan tahap ekstraksi; analisis hanya status + bukti per requirement. Requirement gerbang dievaluasi untuk eligibility tetapi dikeluarkan dari skor, coverage, dan syarat minimal 2 requirement; `nilai_peran` bukan requirement; soft skill = kategori `lainnya` berbobot 1 (3 bila wajib) | §2.6, §3.7, §4.3, §5.7, §8.3 |
| E45 | Collector, render, status, dan Tes sumber | Tidak pernah render tanpa sandbox penuh; bila tidak tersedia di produksi, jalur render dinonaktifkan seluruhnya dan hanya fetch statis; sumber `butuh_render` gagal dengan alasan butuh render; teks statis <300 karakter dari sumber lain → `tidak_dapat_dinilai` alasan `teks_pendek` tanpa LLM; pemicu render = daftar tetap di kode (case-insensitive). Urutan status detail baru: deadline < hari ini WIB → `kedaluwarsa`, soft-404 pertama → `tidak diketahui`, selain itu `aktif` (deadline hari ini tetap `aktif` sampai 23:59 WIB); `SoftNotFoundRecheckJob` fetch langsung URL untuk semua jenis sumber (≤6 jam dalam jendela, 3 hari di luar), `LightRecheckJob` 14 hari hanya sumber normal tanpa deadline (maks 20/sumber/run). `TestSourceJob` di antrean collector dengan `source_locks`/`render_lock`/slot paralel yang sama, ditolak tanpa menunggu bila sumber sedang di-crawl, crawl terjadwal saat tes ditunda ke siklus berikutnya; kriteria 0/1–2/≥3 kandidat; tes ulang gagal sumber Aktif jadi peringatan tanpa reset baseline/hitungan, sumber baru gagal → Bermasalah | §2.5, §3.5, §3.9, §4.3, §5.3, §5.10 |
| E46 | Pengaturan, LLM, dan operasional | Reset `DELETE /settings/{bagian}/{key}` menghapus override dan menulis versi baru; mode token (harga kedua slot tidak lengkap): tanpa biaya untuk slot itu, ambang biaya nonaktif, kuota efektif 100, token tetap dicatat, banner permanen menyebut slot; Tes koneksi/`llm:check` satu panggilan kecil per profil yang diuji, `last_test_ok` per profil dan kembali "belum diuji" bila model/endpoint/kunci berubah; `llm_calls` menambah `profile_id` dan `evaluation_run_id`; "Tidak ada preferensi" dihitung terisi per dimensi; `settings` hanya tingkat M/S; port SMTP masuk pemicu konfirmasi password; `SecretReader` hanya worker + CLI | §3.8, §3.13, §4.3, §5.2, §5.5, §5.8, §5.9, §6.8 |


---

## Bagian 3. SDD — Lampiran B. Perubahan (riwayat)

### B.1 Perubahan v0.4

Ringkasan penyelarasan SDD terhadap `srs.md` v1.3 (SRS Lampiran D.6). Bila ada beda, D.6 SRS berlaku.

| # | Perubahan | Bagian SDD |
|---|---|---|
| 1 | Evaluasi gate dua tahap otomatis dalam satu grup (`gate_group_id`, `pass_no`); hanya grup lulus menulis `validated_versions`; lock evaluasi eksklusif `evaluation_lock` bersama web/CLI (heartbeat 30 dtk, TTL 5 mnt, `LockSweeperJob`); `eval:run` tanpa flag berparitas dengan gate web | §3.14, §4.3, §4.8, §5.2, §5.8, §8.6 |
| 2 | `version_hash` tanpa `structured_mode`; `structured_mode` per slot disimpan di run/versi tervalidasi, dibandingkan `GateEvaluator`, masuk `candidate_key`; perubahan `structured_mode` membuat evaluasi usang dan mematikan notifikasi lowongan | §3.8, §3.13, §4.3, §5.2, §5.7 |
| 3 | Hold-out dihitung sekali per `candidate_key` per `test_set_version` aktif sejak satu hasil kasus tersimpan (termasuk run batal/gagal); `--reveal` atomik menaikkan `test_set_version`, menarik cadangan, menolak bila habis, audit `fixture_mutations`; `fixtures_hash` dicatat run berikutnya; versi live tetap berlaku sampai evaluasi berikutnya | §3.14, §4.3, §4.8, §5.2 |
| 4 | Fixtures 40 nyata (20 kalibrasi + 20 hold-out) + 10 sintetis + 10 cadangan; komposisi minimal 5 "Tidak diketahui", 4 Program Pelatihan (3 nama + 1 hard negative), label lengkap (`FixtureStatus`); worker read-only, hanya CLI yang menulis; peringatan biaya sebelum evaluasi | §3.14, §4.7, §5.2, §5.10, §6.8, §7.3 |
| 5 | Outbox berbasis tarik: transaksi analisis tidak menulis outbox; `SendOutboxJob` maks 10 individual/run (skor tertinggi dulu), kelebihan ke digest; jendela kirim `min(penutupan jendela kandidat, eligible_at + 24 jam)`; `missed_at`/`missed_reason` + badge "Notifikasi terlewat"; `dedupe_key` unik non-null, `window_id` informasional; N digest default 10 (1–50) | §2.4, §2.8, §3.10, §4.3, §4.8, §5.2, §5.5 |
| 6 | SMTP satu-satunya transport MVP + pemetaan kode (421/450/451/452, 530/534/535/538, 550–554 & 5xx lain); plafon harian wajib default 100 (1–1000), cadangan 10; status `notifications.operational` turunan; kunci episode operasional; ambang `max(threshold, 80)` untuk jenis/level tidak diketahui (sekali); badge "Level tidak diketahui"/"Jenis tidak diketahui"; alasan email dari kalimat pertama `reasoning` maks 200 karakter; definisi tunggal "Dianalisis terlambat" | §3.10, §4.3, §5.5, §5.9, §2.8, §2.4 |
| 7 | `reference_list_versions` append-only (snapshot + hash); `reference_state.applied_version`/`applied_hash`; `match_mode` kata kunci + inferensi UI; `ReferenceConfig` ke prefilter; impor YAML ke draf; perubahan daftar ekstraksi memicu re-ekstraksi + auto-retry tahap `ekstraksi`, kata kunci hanya jenis + prefilter | §3.7, §3.13, §4.3, §4.6, §4.8, §5.2, §5.7, §5.10 |
| 8 | `jobs_posting.fields` JSON array, `level` enum resmi, `qualifications`, `description`, `published_at`, `salary_text`, `tahap_gagal`; `analyses` dua tanggal acuan (`duration_reference_date`, `age_reference_date`); `not_assessable_reason` tunggal dengan prioritas (`teks_pendek` sebelum ekstraksi tanpa LLM); auto-retry `analisis_gagal` per tahap, retry manual tanpa reset; `llm_calls` menambah `profile_id` dan `evaluation_run_id` | §2.4, §2.5, §2.8, §3.10, §4.3, §4.4, §5.7 |
| 9 | Ekstraksi mengeluarkan `is_ambiguous`, `scope`, `gate_strictness`; analisis hanya status + bukti; requirement gerbang keluar dari skor/coverage/syarat minimal 2; `nilai_peran` bukan requirement; soft skill kategori `lainnya` berbobot 1 (3 bila wajib) | §2.6, §3.7, §4.3, §5.7, §8.3 |
| 10 | Render tidak pernah tanpa sandbox penuh; bila tidak tersedia jalur render dinonaktifkan (sumber `butuh_render` gagal dengan alasan butuh render, teks statis <300 karakter → `teks_pendek` tanpa LLM); pemicu render daftar tetap di kode; urutan status detail baru (deadline → soft-404 → aktif); `SoftNotFoundRecheckJob` semua jenis sumber, `LightRecheckJob` 14 hari; `TestSourceJob` di antrean collector (lock/slot sama, tolak saat crawl, crawl tertunda bila tes berjalan), kriteria 0/1–2/≥3 kandidat; tes ulang sumber Aktif gagal jadi peringatan; TBD-02/04/05 ditutup | §2.5, §2.8, §3.5, §3.9, §4.3, §5.3, §5.10, §6.6, §8.3, §8.9 |
| 11 | Mode token (harga satu slot belum lengkap); Tes koneksi/`llm:check` per profil dengan reset "belum diuji"; `DELETE /settings/{bagian}/{key}` menulis versi baru; `settings` hanya tingkat M/S; port SMTP masuk pemicu konfirmasi; "Tidak ada preferensi" dihitung terisi per dimensi | §3.8, §3.13, §4.3, §5.2, §5.5, §5.8, §5.9 |
| 12 | Editorial dan matriks: rujukan SRS v1.3, AC-01–AC-07, pengecualian `/setup` di §8.5 dan §6.3, NFR-SEC-02 tanpa "sidik jari", NFR-TECH-01 model per profil + evaluasi web/CLI, lampiran keputusan E38–E46 dan perluasan E31–E33/E37, §9.3 tanpa TBD-05, §10.5 | §1.2, §1.5–1.6, §2.4, §5.2, §5.8, §6.3, §8.5, §9.3, §10, Lampiran A |

### B.2 Perubahan v0.3 (riwayat)

Ringkasan penyelarasan SDD terhadap SRS v1.2 (SRS Lampiran D.3 dan D.4). Bila ada beda, D.4 SRS berlaku.

| # | Perubahan | Bagian SDD |
|---|---|---|
| 1 | Kanal notifikasi Telegram menjadi email (mailer, SMTP acuan); outbox tanpa `part_no`; plafon harian; tautan individual ke lowongan asli | §2, §3.10, §4.3, §5.5, §5.9, §7 |
| 2 | Jenis lowongan "Management Trainee" menjadi Program Pelatihan; kata kunci di daftar acuan | §4.4, §4.6, §5.7, §8.3, §8.6 |
| 3 | Pengaturan di web: modul `App\Settings`, tingkat M/S/D/T, versi append-only, rahasia terenkripsi | §3.13, §4.3, §4.6, §6.8 |
| 4 | Profil LLM dan slot; evaluasi dari web; antrean `evaluation` | §3.8, §3.14, §5.2, §8.6 |
| 5 | Akun lewat kode setup; `user:reset`; konfirmasi password | §5.2, §5.8, §6.2 |
| 6 | Pengaman tujuan koneksi, `ALLOW_LOCAL_ENDPOINTS`, tiga pengguna database | §6.6, §6.8, §7.3 |
| 7 | Memori worker ±512 MB; total ±2,9 GB | §3.4, §7.3, §7.9 |
| 8 | Keputusan baru E31–E37; E11, E12, E18, E29 digantikan atau diperluas | Lampiran A |
