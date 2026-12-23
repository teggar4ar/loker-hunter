# Rekap Review Kesiapan SRS dan SDD

- **Tanggal review:** 2026-12-20
- **Dokumen ditinjau:** `srs.md` (v1.4), `sdd.md` (v0.5)
- **Metode:** review statis isi dokumen, cross-check SRS ↔ SDD, cek rujukan ID/§, dan pemeriksaan aturan/default/skema.
- **Cek otomatis:** `node scripts/check-doc-refs.mjs` lulus (`340 ID`, `117 bagian`); tidak ada rujukan ID/§ menggantung.
- **Nomor baris** mengacu pada versi dokumen 2026-12-20 dan dapat bergeser setelah edit.

## Verdict

**Belum siap dibekukan sebagai baseline final pengembangan.** Arsitektur dan cakupan requirement sudah matang, tetapi masih ada **blocker** pada klasifikasi setelan LLM, definisi metrik gate, kuota/backfill, alur evaluasi, kontrak fixtures, dan skema state machine.

- **M1** bisa dimulai setelah koreksi kecil di area auth/pengaturan/fondasi (rate limit, `SensitiveChangeGuard`, rentang setelan M, setup code, healthcheck, `APP_KEY` collector, DoD M1).
- **M2–M7** sebaiknya menunggu temuan Blocker ditutup lebih dulu karena menyangkut skema, migrasi, state machine, dan kontrak data.
- **TBD/spike** yang masih terbuka: TBD-01 (sebelum M2), TBD-03 (M3), TBD-06 (estimasi jadwal sebelum M1).

### Hal yang sudah baik

- Cek rujukan ID dan bagian lulus; matriks traceability §10 SDD mencakup seluruh ID SRS (termasuk bentuk rentang/ringkas).
- Mayoritas default utama konsisten: threshold 65 (rentang 65–100), jam digest 08:00, N digest 10 (1–50), plafon harian 100 (1–1000), cadangan operasional 10, jendela kandidat 3×24 jam waktu efektif, retensi lowongan 6 bulan/log 30 hari/backup 7+4, memori collector ≤1,0 GB, port SMTP, TOTP 6 digit/30 detik/±1 langkah/10 kode pemulihan.
- Pemisahan SRS (apa) vs SDD (bagaimana), keputusan arsitektur E1–E57, keamanan rahasia, dan strategi tes sudah terdokumentasi baik.

---

## Blocker

- [ ] **B-01 — Klasifikasi setelan LLM bertentangan dengan release gate.**
  - **Lokasi:** SRS `FR-SETTINGS-14` (364), `FR-AI-25` (453), `FR-LLM-06/08/10` (495, 497, 499), `FR-AI-24` (452).
  - **Masalah:** setelan M mencakup parameter pemanggilan LLM (`FR-LLM-06–09`) dan M dinyatakan tidak memengaruhi release gate, tetapi `FR-LLM-08/10` menyatakan suhu/batas panjang jawaban/mode keluaran terstruktur adalah bagian versi/evaluasi dan mematikan notifikasi bila berubah. `FR-LLM-10` juga menulis edit atribut penentu versi "tidak mengubah versi model".
  - **Tindakan:** tetapkan satu klasifikasi (M vs S) untuk setiap parameter LLM, definisikan apa yang masuk `version_hash` dan apa yang memicu evaluasi usang, lalu perbaiki kalimat `FR-LLM-10`.

- [ ] **B-02 — Metrik release gate tidak terdefinisi untuk diuji.**
  - **Lokasi:** SRS `FR-AI-23` (451), `FR-AI-24` (452), `FR-SETTINGS-03` (353), `FR-SETTINGS-14` (364).
  - **Masalah:** target recall/precision, false exclusion, dan akurasi requirement disebut tanpa rumus, populasi positif, perlakuan `tidak_dapat_dinilai`/ter-exclude/kena cap peran, atau definisi "pool review tambahan". Threshold adalah setelan M dan tidak masuk identitas gate, padahal metrik rekomendasi/notifikasi bergantung pada threshold.
  - **Tindakan:** definisikan rumus dan populasi tiap metrik, bekukan threshold acuan di snapshot/identitas validasi, dan tentukan cara gate menilai dengan threshold tersebut.

- [ ] **B-03 — Penyebut kuota efektif harian tidak jelas.**
  - **Lokasi:** SRS `FR-COLLECT-16` (413), `NFR-COST-08` (567), §3.2.8 (607–616).
  - **Masalah:** `biaya rata-rata per lowongan` tidak punya sumber data, jendela waktu, atau fallback sebelum data biaya terkumpul; angka 0,005 di §3.2.8 hanya contoh. Kuota hari pertama tidak deterministik.
  - **Tindakan:** tetapkan rumus biaya rata-rata (data apa, jendela berapa, fallback awal apa) dan perilaku saat data belum cukup.

- [ ] **B-04 — Jaminan backfill tidak menghabiskan kuota lowongan baru belum punya mekanisme.**
  - **Lokasi:** SRS `FR-COLLECT-16` (413), `FR-COLLECT-20` (417).
  - **Masalah:** lowongan baru hanya diprioritaskan di antrean; jika backfill memakai sisa kuota pukul 00:05, lowongan baru pukul 08:00 tetap bisa kehilangan kuota.
  - **Tindakan:** tetapkan reservasi kuota, cut-off waktu, atau kuota terpisah untuk lowongan baru vs backfill.

- [ ] **B-05 — Profil lengkap kembali vs hash profil bertentangan.**
  - **Lokasi:** SRS `FR-PROFILE-03` (335), `FR-PROFILE-08` (340), `FR-PROFILE-09` (341), `FR-AI-17` (445).
  - **Masalah:** `FR-PROFILE-08` mewajibkan satu gelombang re-analysis saat profil lengkap kembali, sedangkan perubahan preferensi/bidang target di luar hash hanya memicu hitung ulang prefilter/eligibility dan `FR-AI-17` melarang proses ulang bila hash tidak berubah.
  - **Tindakan:** definisikan event "profil lengkap kembali" dan apakah gelombang re-analysis mencakup semua lowongan atau hanya yang terdampak perubahan non-hash.

- [ ] **B-06 — State `dikecualikan` kehilangan alasan dan jalur hitung ulang per penyebab.**
  - **Lokasi:** SDD 170, 173, 193, 654; SRS `FR-PROFILE-03`, `FR-AI-14/15/18`.
  - **Masalah:** `bukan_lowongan`, prefilter, dan gerbang digabung dalam satu state tanpa kolom alasan; transisi keluar hanya `dikecualikan → menunggu_analisis` saat preferensi berubah. URL `bukan_lowongan` berisiko diproses ulang.
  - **Tindakan:** tambah kolom alasan/penyebab `dikecualikan`, definisikan transisi per penyebab, dan kecualikan `bukan_lowongan` dari proses ulang.

- [ ] **B-07 — `GateEvaluator` belum membandingkan `prompt_hash`/`test_set_version` dan belum menangani versi live gagal.**
  - **Lokasi:** SDD 213, 521, 673, 542, 545; SRS `FR-AI-24`, `BR-17`.
  - **Masalah:** `GateEvaluator` hanya membandingkan `version_hash` + `structured_mode` + `rules_hash`; `prompt_hash` dan `test_set_version` disimpan tetapi tidak masuk perbandingan. SDD juga hanya punya `pause kualitas` penuh, tanpa pembatasan parsial “hanya Sangat Cocok” atau cara menandai versi live gagal.
  - **Tindakan:** masukkan `prompt_hash` dan `test_set_version` ke perbandingan gate, tambah state alasan/mode degradasi parsial, dan definisikan efek kegagalan versi live.

- [ ] **B-08 — Alur eksekusi gate evaluasi belum bisa diimplementasikan dari SDD.**
  - **Lokasi:** SDD 542–545, 674, 675; SRS `FR-LLM-17`, `FR-AI-24`.
  - **Masalah:** tidak ada job/aturan yang mengagregasi hasil kasus, menandai run selesai, memicu `pass_no=2`, menentukan lulus/gagal grup, atau menulis `validated_versions`. Hubungan run `injection`/`stability` dengan `gate_group_id`/`pass_no` tidak jelas; `evaluation_runs` tidak punya kolom eksplisit `prompt_hash`/`rules_hash`; `evaluation_case_results` belum punya UQ(`run_id`,`case_ref`).
  - **Tindakan:** tambahkan job finalisasi/agregasi gate, aturan transisi dua tahap, kolom hash eksplisit, dan kunci unik idempotensi.

- [ ] **B-09 — Kontrak fixtures evaluasi belum didefinisikan.**
  - **Lokasi:** SDD 540, 544–546, 735, 978; SRS `FR-AI-23`, `FR-LLM-18`.
  - **Masalah:** tidak ada format berkas, skema label/`case_ref`, bentuk snapshot profil evaluasi, sumber `test_set_version`, atau cara menghitung `fixtures_hash`; `FixtureStatus::inspect()` tidak bisa ditulis.
  - **Tindakan:** tetapkan kontrak berkas fixtures, skema validasi, sumber versi set uji, dan algoritma hash.

- [ ] **B-10 — Skema belum mendukung tiga perilaku wajib SRS.**
  - **Lokasi:** SDD 654, 142, 793, 608; SRS `FR-LIST-04/14`, `FR-DETAIL-10`, `FR-COLLECT-19`, `FR-AI-24`, `BR-17`.
  - **Masalah:** (a) retry manual maks 3/hari per lowongan tidak punya kolom/tabel penghitung; (b) status “sudah dilihat”/baru tidak punya kolom/tabel; (c) mode pembatasan “hanya Sangat Cocok” tidak ada di `system_flags`/`analyses`.
  - **Tindakan:** tambahkan kolom/tabel/state yang sesuai beserta aturan transisinya.

---

## High

- [ ] **H-01 — Batas percobaan login tidak konsisten dan belum terukur.**
  - **Lokasi:** SRS `FR-AUTH-09` (265), AC-01 (846–859); SDD 786, 1035, 1417–1419.
  - **Masalah:** spesifikasi menyebut maksimal 5 gagal/15 menit, tetapi AC-01 dan tes SDD memakai 6 kegagalan. “Ditahan sementara” tanpa durasi, “memperlambat” tanpa besaran, dan periode jendela akun tidak jelas.
  - **Tindakan:** pilih ambang 5 atau 6, tetapkan durasi tahan, besaran perlambatan, dan definisi jendela akun.

- [ ] **H-02 — Syarat tombol evaluasi di route SDD terbalik.**
  - **Lokasi:** SDD 810 vs 540–541; SRS `FR-LLM-17/18` (506–507).
  - **Masalah:** route menulis evaluasi “ditawarkan bila fixtures belum lengkap atau ada evaluasi `queued`/`running`”, bertentangan dengan aturan fixtures lengkap dan satu evaluasi pada satu waktu.
  - **Tindakan:** balik menjadi “ditawarkan bila fixtures lengkap dan tidak ada evaluasi `queued`/`running`”.

- [ ] **H-03 — Retry manual `detail_gagal` bertentangan soal kuota/biaya.**
  - **Lokasi:** SRS `FR-DETAIL-10` (303), `FR-COLLECT-15` (412), `FR-COLLECT-19` (416).
  - **Masalah:** tombol “Coba lagi” dinonaktifkan saat kuota habis/jeda biaya/LLM berhenti untuk `detail_gagal` maupun `analisis_gagal`, tetapi `FR-COLLECT-15/19` menyatakan retry `detail_gagal` tidak memakai kuota AI. Hasil kegagalan retry untuk `detail_gagal` juga tidak jelas.
  - **Tindakan:** pisahkan aturan disabled `detail_gagal` vs `analisis_gagal` dan tegaskan state hasil kegagalannya.

- [ ] **H-04 — Kegagalan provider LLM selalu dikembalikan ke `menunggu_analisis`; cakupan circuit breaker belum jelas.**
  - **Lokasi:** SRS `FR-AI-26` (454), `FR-COLLECT-15` (412).
  - **Masalah:** kegagalan tahap ekstraksi seharusnya kembali ke `menunggu_ekstraksi`, bukan selalu `menunggu_analisis`. Cakupan circuit breaker (per profil/slot/global) dan perilaku jendela <20 panggilan belum ditetapkan.
  - **Tindakan:** kembalikan job ke state sesuai tahapnya dan tetapkan cakupan serta syarat circuit breaker.

- [ ] **H-05 — Transisi collector belum cukup untuk M2.**
  - **Lokasi:** SRS `FR-COLLECT-10/11/12/13` (407–410), `FR-COLLECT-08` (405), `FR-SOURCE-15` (386).
  - **Masalah:** “masih dalam jendela” dan titik mulai “3 hari” tidak terdefinisi; syarat recheck soft-404 ≤6 jam bisa bertabrakan dengan frekuensi crawl yang merupakan setelan M; inisialisasi/pembaruan baseline penurunan drastis belum jelas; apakah error sementara memutus hitungan dua kegagalan berturut-turut belum jelas; “aktivasi pertama” vs “aktivasi ulang” belum didefinisikan.
  - **Tindakan:** definisikan jendela waktu, titik nol, aturan reset streak, dan klasifikasi aktivasi pertama/ulang.

- [ ] **H-06 — Plafon email harian vs cadangan operasional ambigu.**
  - **Lokasi:** SRS `FR-NOTIF-17` (481), AC-05 (981–985).
  - **Masalah:** plafon 100 dan cadangan 10 “tidak boleh melebihi plafon”, tetapi AC-05 menyatakan saat plafon tercapai operasional tetap terkirim dari cadangan. Tidak jelas apakah 100 sudah termasuk cadangan atau 100 + 10.
  - **Tindakan:** nyatakan apakah plafon 100 adalah total termasuk cadangan atau plafon lowongan terpisah dari cadangan.

- [ ] **H-07 — `NFR-AI-04` “hasil AI dapat direproduksi” vs keluaran LLM non-deterministik.**
  - **Lokasi:** SRS `NFR-AI-04` (553), `FR-AI-24` (452).
  - **Masalah:** reproduksi hasil tidak bisa berarti regenerasi output identik dari LLM; yang bisa dijamin adalah audit output tersimpan dari versi input.
  - **Tindakan:** bedakan “output tersimpan dapat diaudit/ditelusuri dari versi input” vs “regenerasi output identik”.

- [ ] **H-08 — TBD-01 dan TBD-03 menahan milestone terkait.**
  - **Lokasi:** SRS TBD-01 (1085), TBD-03 (1086), `FR-LLM-08` (497), §3.2.8 (607); SDD §9.3 (1518–1523).
  - **Masalah:** TBD-03 belum menetapkan default suhu, batas jawaban, timeout, dan rate limit LLM sampai M3; TBD-01 belum menetapkan jumlah situs dan laju lowongan sebelum M2.
  - **Tindakan:** jadwalkan keputusan pemilik/spike sebelum M2/M3; TBD-06 hanya estimasi jadwal pemilik, bukan blocker teknis.

- [ ] **H-09 — Perubahan `content_hash`/JSON-LD tidak punya transisi state.**
  - **Lokasi:** SDD 441 vs 167–179; SRS `FR-AI-17` (445).
  - **Masalah:** SDD menjanjikan perubahan JSON-LD terverifikasi memicu ekstraksi ulang, tetapi diagram state hanya keluar dari `dianalisis` karena profil/prompt/model; tidak ada transisi `dianalisis`/`perlu_analisis_ulang` ke `menunggu_ekstraksi` untuk perubahan konten.
  - **Tindakan:** tambahkan transisi ekstraksi ulang untuk perubahan `content_hash` dan aturan prioritasnya.

- [ ] **H-10 — Status lowongan dari sumber Bermasalah/Nonaktif dan aturan 14 hari belum didesain di SDD.**
  - **Lokasi:** SRS `FR-JOB-10` (320), `FR-COLLECT-10` (407); SDD 289, 347–352, 449.
  - **Masalah:** SDD hanya menetapkan status dari deadline/soft-404; tidak ada alur yang mengubah lowongan tanpa verifikasi >14 hari menjadi `tidak diketahui` dan tidak ada mekanisme menyembunyikan lowongan sumber nonaktif dari Rekomendasi/notifikasi.
  - **Tindakan:** tambahkan job/aturan propagasi status sumber, penyembunyian dari Rekomendasi/notifikasi, dan recheck 14 hari.

- [ ] **H-11 — Degradasi biaya 80% vs 100% tidak dibedakan di SDD.**
  - **Lokasi:** SRS `NFR-COST-06` (565); SDD 216, 336, 419, 608.
  - **Masalah:** SRS membedakan 80% (peringatan + jeda backfill/re-analysis) dan 100% (stop semua panggilan LLM operasional kecuali uji evaluasi), tetapi SDD hanya mengenal satu “jeda biaya” tanpa tingkat/cakupan.
  - **Tindakan:** petakan pekerjaan/panggilan yang diblokir pada 80% vs 100%, simpan tingkat status di flag, dan tunjuk komponen penegaknya.

- [ ] **H-12 — Mode degradasi parsial “hanya Sangat Cocok” belum terdesain.**
  - **Lokasi:** SRS `FR-AI-24` (452), `BR-17` (659), `FR-SETTINGS-08` (358); SDD 214, 520, 887, 608.
  - **Masalah:** SRS membedakan kegagalan precision/safety (jeda semua) dari metrik kualitas lain (hanya Sangat Cocok), tetapi SDD hanya punya `pause kualitas` biner dan `ConfigurationStatus` mematikan semua notifikasi bila pause kualitas aktif.
  - **Tindakan:** tambah state/mode `quality_restriction` terpisah atau field alasan/cakupan, lalu sesuaikan `NotificationRules` dan `ConfigurationStatus`.

- [ ] **H-13 — Hapus sumber tidak punya desain cascade.**
  - **Lokasi:** SRS `FR-SOURCE-16` (387); SDD 821, 751, 640–648.
  - **Masalah:** lowongan milik sumber wajib ikut terhapus, tetapi hanya `jobs_posting → turunan` yang punya `ON DELETE CASCADE`; FK/aksi hapus `sources → jobs_posting/exclusions/crawl_runs/source_locks/source_test_results` belum ditetapkan.
  - **Tindakan:** tetapkan urutan/aksi hapus transaksional dan FK cascade/cleanup untuk seluruh tabel milik sumber.

- [ ] **H-14 — Perubahan profil di luar hash tidak punya mekanisme recompute di SDD.**
  - **Lokasi:** SRS `FR-PROFILE-03` (335), `FR-PROFILE-08` (340); SDD 150, 633.
  - **Masalah:** tahun lahir, IPK/tahun lulus, preferensi/bidang target, dan tanggal pengalaman berada di luar hash; SDD hanya memicu re-analysis saat hash berubah dan belum punya komponen recompute gerbang/prefilter/eligibility atau re-analysis saat completeness pulih.
  - **Tindakan:** tambahkan layanan/job recompute per jenis perubahan dan event completeness.

- [ ] **H-15 — Siklus kegagalan struktural dan audit produksi evaluasi belum ada di SDD.**
  - **Lokasi:** SRS `FR-AI-23/24/25` (451–453); SDD §8.6 (1440–1454), §3.14 (536–547).
  - **Masalah:** mekanisme “dua siklus perbaikan berturut-turut gagal karena sebab struktural → buka kembali requirement” tidak ada; audit mingguan 10 lowongan ter-exclude dan spot check bulanan uji injeksi tidak ada di rencana tes.
  - **Tindakan:** tambahkan state/pencatatan siklus perbaikan dan prosedur audit produksi ke desain/tes.

---

## Medium

- [ ] **M-01 — Rahasia SMTP dihapus saat alamat penerima berubah: tidak konsisten.**
  - **Lokasi:** SRS `FR-SETTINGS-13` (363), AC-07 (1057–1060); SDD 518, 1430 vs 1116.
  - **Masalah:** SRS dan SDD §6.8 hanya mewajibkan input ulang rahasia saat base URL/host/port SMTP berubah; SDD §3.13 dan §8.3 juga menghapus rahasia saat alamat penerima berubah.
  - **Tindakan:** pilih satu aturan dan samakan SRS, SDD, dan tes.

- [ ] **M-02 — Beberapa setelan tingkat M belum punya default/rentang/kunci pasti.**
  - **Lokasi:** SRS `FR-SETTINGS-14` (364), `FR-COLLECT-16` (413), `FR-NOTIF-09` (473); SDD 529, 719.
  - **Masalah:** `kuota AI harian` disebut setelan M tetapi `FR-COLLECT-16` memakai plafon keras 100 dan kuota efektif turunan; batas email individual per run disebut maks 10 tetapi di SDD default 10 yang dapat diubah tanpa rentang; rentang frekuensi crawl dan ambang peringatan biaya belum ditetapkan; SDD tidak memuat daftar konkret kunci `SettingDefinitions`.
  - **Tindakan:** tetapkan daftar kunci, tipe, default, rentang, dan relasi antarnilai untuk semua setelan M.

- [ ] **M-03 — Penanganan 404/410 saat fetch detail belum didesain.**
  - **Lokasi:** SRS `FR-COLLECT-06` (403); SDD 439, 449; catatan `BR-07` (1603).
  - **Masalah:** SRS menyatakan 404/410 saat percobaan langsung menandai kedaluwarsa; SDD hanya memuat aturan itu di traceability, bukan di langkah collector.
  - **Tindakan:** tambahkan aturan 404/410 pada `FetchDetailJob` dan tesnya.

- [ ] **M-04 — Anggaran crawl 4 jam tidak dicantumkan di SDD.**
  - **Lokasi:** SRS `FR-COLLECT-07` (404); SDD 439.
  - **Masalah:** SDD menyebut 20 halaman/100 detail tetapi tidak mencantumkan batas total 4 jam per run.
  - **Tindakan:** tambahkan batas total dan perilaku saat anggaran habis.

- [ ] **M-05 — Timeout 180 detik job Tes sumber hanya ada di polling UI.**
  - **Lokasi:** SRS `FR-SOURCE-12` (383), `FR-COLLECT-14` (411); SDD 451, 833.
  - **Masalah:** SRS mewajibkan job tes gagal dengan alasan timeout setelah 180 detik; SDD hanya menghentikan polling UI pada 180 detik, bukan timeout job di collector.
  - **Tindakan:** tetapkan timeout job di `TestSourceJob` dan cara hasil timeout disimpan.

- [ ] **M-06 — Hasil gerbang umur belum lengkap di SDD.**
  - **Lokasi:** SRS `FR-AI-11` (439); SDD `Gates` 394, tes 1380.
  - **Masalah:** SRS mendefinisikan empat hasil umur (`memenuhi`, `tidak memenuhi`, `tidak ada batas umur`, `tidak dapat dicek`), aturan batas tegas/lunak, dan rentang lintas batas; `Gates` SDD hanya punya `memenuhi / tidak memenuhi / tidak dapat diverifikasi`.
  - **Tindakan:** lengkapi kontrak keluaran `Gates` dan kasus ujinya.

- [ ] **M-07 — Alert kegagalan pengiriman email tidak punya jenis pesan operasional.**
  - **Lokasi:** SRS `FR-NOTIF-14` (478), `FR-NOTIF-15` (479); SDD §3.10 (475–477).
  - **Masalah:** SRS menjanjikan alert untuk penolakan permanen 5xx dan status `unknown`, tetapi daftar pesan operasional/dedupe tidak memuat jenis email gagal/unknown tersebut.
  - **Tindakan:** tambahkan jenis pesan operasional, kunci dedupe, dan kanal penyampaiannya (banner/log atau email).

- [ ] **M-08 — Alur draf Daftar acuan belum ditetapkan.**
  - **Lokasi:** SRS `FR-SETTINGS-10/11` (360–361); SDD §4.6.
  - **Masalah:** belum jelas apakah draf tunggal/global, apakah tersimpan setelah navigasi, apa yang diekspor (draf atau versi aktif), dan bagaimana nilai arsip tetap dipakai profil/lowongan lama.
  - **Tindakan:** definisikan model draf, siklus simpan/ekspor, dan aturan arsip.

- [ ] **M-09 — Beberapa aturan tingkat T belum punya angka/daftar yang bisa diuji dari SRS.**
  - **Lokasi:** SRS §1.4 (75), `FR-SOURCE-19` (390), `FR-AI-15` (443).
  - **Masalah:** jumlah scroll “beberapa kali”, daftar frasa soft-404 dan definisi “dekat”, serta daftar sinyal senior eksplisit belum ditetapkan.
  - **Tindakan:** pindahkan daftar/angka konkret ke SDD/konstanta kode atau tetapkan di SRS bila wajib diuji.

- [ ] **M-10 — Istilah/status sumber belum konsisten.**
  - **Lokasi:** SRS `FR-JOB-03` (313), `FR-SOURCE-03` (374), `FR-COLLECT-10` (407), `NFR-SEC-16` (534); SDD 152.
  - **Masalah:** “sumber listing” dan “sumber normal” tidak ada di glosarium; hubungan penanda `butuh_render` dengan enum status sumber belum jelas; `FR-JOB-03` “semua field selain tiga boleh Tidak diketahui” terlalu luas.
  - **Tindakan:** tambahkan definisi istilah dan batasi field yang boleh bernilai “Tidak diketahui”.

- [ ] **M-11 — Syarat “teruji” untuk email tidak konsisten dengan status efektif.**
  - **Lokasi:** SRS `FR-SETTINGS-06` (356), `FR-SETTINGS-08` (358), `FR-NOTIF-18` (482).
  - **Masalah:** `FR-SETTINGS-06` meminta kelompok pengaturan “terisi dan teruji” sebelum dipakai, sedangkan status kanal email efektif hanya mensyaratkan terkonfigurasi dan tidak dijeda; email uji bukan syarat release gate.
  - **Tindakan:** tegaskan apakah email uji wajib untuk mengaktifkan notifikasi atau cukup validasi format/konfigurasi.

- [ ] **M-12 — Hasil email uji dan pemulihan `llm_halted`/evaluasi belum punya tempat/alur di SDD.**
  - **Lokasi:** SDD 547, 803–805, 889, 616, 423; SRS `FR-LLM-14` (503).
  - **Masalah:** status hasil email uji dan tombol Lanjutkan setelah email uji berhasil tidak punya tabel/kolom/flag; jalur pemulihan `llm_halted` setelah Tes koneksi lulus dan penghentian evaluasi saat 401/402/403 belum eksplisit.
  - **Tindakan:** tetapkan penyimpanan hasil tes email, flag/aksi resume, dan perilaku evaluasi saat `llm_halted`.

- [ ] **M-13 — Siklus hidup kode setup di PHP-FPM belum jelas.**
  - **Lokasi:** SDD 1029, 1216.
  - **Masalah:** “saat start tanpa akun” pada container PHP-FPM berisiko diartikan setiap request; perlu ditetapkan dibuat di entrypoint/CLI, bukan boot aplikasi per request/worker.
  - **Tindakan:** tetapkan pemicu pembuatan kode setup satu kali saat container start/CLI.

- [ ] **M-14 — Healthcheck container `web` `/health` tidak cocok dengan PHP-FPM port 9000.**
  - **Lokasi:** SDD 1216, 827.
  - **Masalah:** healthcheck `/health` pada container PHP-FPM yang hanya mendengar port 9000 belum dijelaskan caranya (via Caddy/FastCGI atau perintah artisan).
  - **Tindakan:** tetapkan mekanisme healthcheck yang benar dan urutan `depends_on`.

- [ ] **M-15 — Kontrak job “menerima ID, bukan objek” bertentangan dengan payload collector.**
  - **Lokasi:** SDD 980 vs 443, 984.
  - **Masalah:** payload job collector membawa nilai pengaturan (`backlog_guard`, batas, kata kunci) yang berupa data, bukan sekadar ID.
  - **Tindakan:** perjelas pengecualian payload collector atau ubah kontrak job.

- [ ] **M-16 — Keunikan `analyses.is_current` dan kunci idempotensi belum dijamin skema.**
  - **Lokasi:** SDD 657, 675, 749, 980.
  - **Masalah:** hanya satu `is_current` per lowongan dan “kunci unik mencegah dobel” diklaim, tetapi tidak ada UQ/indeks parsial (MySQL tidak mendukung partial unique) atau mekanisme transaksi/kunci yang memastikannya; UQ eksplisit baru ada untuk usage.
  - **Tindakan:** tetapkan mekanisme transaksi/kolom generasi atau constraint yang menjamin keunikan.

- [ ] **M-17 — Kontrol Chrome vs egress loopback belum dijelaskan.**
  - **Lokasi:** SDD 432, 1085, 1268.
  - **Masalah:** egress memblokir loopback untuk PHP dan Chrome, tetapi tidak dijelaskan apakah PHP mengendalikan Chrome lewat pipe atau butuh pengecualian loopback/port DevTools.
  - **Tindakan:** tetapkan mekanisme kontrol browser yang tidak melanggar aturan egress.

- [ ] **M-18 — Cache `robots.txt` 24 jam vs hak database collector.**
  - **Lokasi:** SDD 433, 842, 973, 1118, 1432.
  - **Masalah:** `RobotsPolicy` memakai cache 24 jam, tetapi cache store tidak ditetapkan; pengguna DB collector tidak diberi akses ke tabel `cache` bawaan Laravel.
  - **Tindakan:** tetapkan tempat cache (tabel khusus yang diizinkan, file, atau Redis yang ditunda) dan sesuaikan hak DB/tes.

- [ ] **M-19 — Definisi selesai M1 di SDD tidak selaras dengan SRS M1.**
  - **Lokasi:** SDD 1483 vs SRS M1 (681).
  - **Masalah:** DoD M1 SDD tidak menyebut profil 9 kelompok, source registry, dan bagian Pengaturan Akun/Operasional/Daftar acuan yang ada di SRS M1.
  - **Tindakan:** samakan kriteria selesai M1 di SRS/SDD.

- [ ] **M-20 — Kontradiksi fallback `APP_KEY` collector.**
  - **Lokasi:** SDD 1484, 1526 vs 1115, 1218, 1253.
  - **Masalah:** sebagian SDD menyebut collector tanpa `APP_KEY`, bagian lain menyebut fallback collector memakai `APP_KEY` berbeda yang tidak dapat mendekripsi rahasia.
  - **Tindakan:** pilih satu desain final dan hapus fallback yang bertentangan.

- [ ] **M-21 — Beberapa job/periodik tidak punya pemilik dan pemicu jelas.**
  - **Lokasi:** SDD 326, 347–352, 636, 709; SRS `FR-COLLECT-10/18`, `FR-PROFILE-07`.
  - **Masalah:** `ReanalysisWaveJob` hanya muncul di daftar antrean tanpa semantik; tidak ada penjadwal yang memicu `SoftNotFoundRecheckJob`/`LightRecheckJob`, mengisi `window_closed_at`, atau membuka/menutup `profile_incomplete_intervals`.
  - **Tindakan:** tetapkan job/penjadwal, frekuensi, dan pemilik tiap proses periodik.

---

## Low

- [ ] **L-01 — Rute “bukan lowongan” dari Tes sumber belum ada.**
  - **Lokasi:** SRS `FR-COLLECT-04` (401); SDD 795, UC-10 (113).
  - **Masalah:** SRS mewajibkan tanda manual dari Tes sumber maupun halaman detail, tetapi rute SDD hanya `POST /jobs/{id}/not-a-job` untuk halaman detail.
  - **Tindakan:** tambahkan aksi/rute pengecualian URL dari hasil Tes sumber.

- [ ] **L-02 — Isi email individual/digest belum lengkap di SDD.**
  - **Lokasi:** SRS `FR-NOTIF-05/06` (469–470); SDD 463, 880–881.
  - **Masalah:** SDD belum menyebut peringatan batas umur, sumber dominan, hitungan `tidak dapat dinilai` baru sejak digest terakhir, dan tautan filter aktif.
  - **Tindakan:** lengkapi kontrak isi email individual/digest.

- [ ] **L-03 — Alasan tombol “Jalankan sekarang” nonaktif belum lengkap.**
  - **Lokasi:** SRS `FR-SOURCE-17` (388); SDD 825.
  - **Masalah:** SRS mewajibkan alasan terlihat saat sumber terkunci atau kapasitas crawl penuh; SDD hanya menyebut sumber Aktif dan backlog guard.
  - **Tindakan:** tambahkan seluruh alasan disabled dan pesannya.

- [ ] **L-04 — Rujukan ID `tahap_gagal` salah.**
  - **Lokasi:** SDD 654, 687; SRS 412.
  - **Masalah:** `tahap_gagal` dirujuk ke `FR-AI-08`; ID kanoniknya `FR-COLLECT-15` (`FR-AI-08` adalah validasi kutipan).
  - **Tindakan:** ganti rujukan ke `FR-COLLECT-15`.

- [ ] **L-05 — Istilah/konstanta basi atau tidak konsisten.**
  - **Lokasi:** SDD 773, 1641, 614/657, 519.
  - **Masalah:** `EvaluationLock` masih ada di daftar antarmuka meski tanpa tabel lock evaluasi; E20 menyebut “antrean DB dua nama” padahal ada tiga antrean; `analyses.config_hash` vs `rules_hash` belum dijelaskan hubungannya.
  - **Tindakan:** hapus/rename istilah basi dan samakan nama field.

- [ ] **L-06 — Jalur `RobotsPolicy` berpotensi rekursi.**
  - **Lokasi:** SDD 973.
  - **Masalah:** `PageFetcher` memakai `RobotsPolicy` untuk mengambil robots.txt, tetapi jalur fetch yang menghindari rekursi belum dijelaskan.
  - **Tindakan:** tetapkan jalur fetch robots.txt langsung tanpa memeriksa robots lagi.

- [ ] **L-07 — Algoritma hash kode setup/kode pemulihan TOTP tidak disebut.**
  - **Lokasi:** SDD 1029, 1031.
  - **Masalah:** `users.password_hash` eksplisit argon2id, tetapi algoritma hash untuk kode setup dan kode pemulihan tidak ditetapkan.
  - **Tindakan:** tetapkan algoritma hash yang dipakai.

- [ ] **L-08 — Skenario AC-04 bisa disalahartikan.**
  - **Lokasi:** SRS AC-04 (956–959), `FR-PROFILE-07` (339), `FR-NOTIF-08` (472).
  - **Masalah:** “lowongan yang masih dalam waktu efektif tetap kandidat” tidak membatasi `first_seen` sebelum jeda; lowongan yang pertama terlihat saat profil tidak lengkap seharusnya tidak dinotifikasi.
  - **Tindakan:** tambahkan prasyarat `first_seen` sebelum jeda di skenario.

- [ ] **L-09 — Beberapa NFR tidak terukur.**
  - **Lokasi:** SRS `NFR-UX-02/03` (574–575), `NFR-UX-08` (580), `NFR-UX-09` (581).
  - **Masalah:** “minimal dan tidak overengineered”, “menghindari information overload”, “±2 detik kondisi normal”, dan “≈300 KB” belum punya ukuran data/perangkat/toleransi CI yang presisi.
  - **Tindakan:** tetapkan definisi ukur atau kriteria uji yang dapat diulang.

- [ ] **L-10 — Penahanan skor profil versi lama sampai re-analysis selesai belum dijelaskan di SDD.**
  - **Lokasi:** SRS `FR-NOTIF-12` (476); SDD 466.
  - **Masalah:** SDD hanya menyebut “versi profil dicek ulang”, belum menjelaskan penahanan kandidat sampai re-analysis selesai.
  - **Tindakan:** tambahkan aturan penahanan di `NotificationRules`/pengiriman.



---

## Keputusan pemilik dan spike yang masih terbuka

- **TBD-06 (sebelum M1):** estimasi durasi tiap milestone oleh pemilik — bukan blocker teknis, tetapi menahan perencanaan.
- **TBD-01 (sebelum M2):** jumlah website career awal dan laju lowongan per sumber; diisi dari spike pengukuran 20–30 lowongan nyata dari 3–5 situs career.
- **TBD-03 (M3):** angka default parameter LLM per slot (suhu, batas jawaban, timeout, rate limit internal).
- **Spike M2:** puncak memori collector ≤1,0 GB saat render + crawl bersamaan; verifikasi sandbox Chrome penuh; collector berjalan tanpa `APP_KEY`.
- **Verifikasi M3/M6:** detail protokol penyedia LLM dan SMTP aktual.
- **Milik pemilik:** fixtures evaluasi 40+10+10 berlabel dengan snapshot profil evaluasi; domain/DNS; kebijakan penyedia LLM/email.

---

## Urutan perbaikan yang disarankan

1. **Sebelum M1:** H-01 (rate limit), M-01 (`SensitiveChangeGuard`), M-02 (rentang/default setelan M), M-11 (syarat email teruji), M-13 (kode setup PHP-FPM), M-14 (healthcheck `web`), M-20 (`APP_KEY` collector), M-19 (DoD M1).
2. **Rekonsiliasi SRS:** B-01 (klasifikasi setelan LLM), B-02 (metrik gate), B-03 (penyebut kuota), B-04 (backfill), B-05 (profil lengkap kembali), H-06 (plafon vs cadangan), H-07 (reproduktibilitas).
3. **Rekonsiliasi SDD/skema sebelum M2–M7:** B-06 (`dikecualikan`), B-07/B-08 (gate + evaluasi), B-09 (fixtures), B-10 (skema retry/seen/partial pause), H-09/H-10/H-11/H-12/H-13/H-14/H-15.
4. **Rapikan Medium/Low** sebelum implementasi modul terkait.
5. Mulai M1 setelah butir 1 selesai; M2 menunggu TBD-01 + spike; M3 menunggu TBD-03; M5 menunggu kontrak fixtures dan alur gate; M7 menunggu gate/notifikasi live teruji.

---

*Rekap ini hanya hasil review dokumen; tidak ada perubahan kode atau file SRS/SDD pada proses review.*
