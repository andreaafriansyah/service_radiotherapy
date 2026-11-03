# BG-236470-TC98462-Error_Edit_Penjamin

RS: Sentra Medika Cibinong. Laporan: simpan "Edit Penjamin" gagal dengan SQL
error (URL: `index.php?mod=edit_penjamin&reload=yes&regpid=1055625...`, submit
ke `mod=act_edit_penjamin`). Screenshot lampiran task berisi pesan error mentah
dari aplikasi:

```
sql error : ERROR: column c.pttid does not exist
LINE 5: ... JOIN mcu_paket_list c ON c.mpdid=b.mpdid AND c.pttid=OL...
QUERY: SELECT c.tarif, c.cost_dr, c.sales_rs, d.persentase_pengurang_tarif,
c.cost_jp -- ADD ihsan cost_jp
FROM mcu_pasien a JOIN mcu_paket_d b ON b.mpid=a.mpid AND b.mmid=0
JOIN mcu_dokter d ON d.mpaid = NEW.mpaid AND d.mpdid = b.mpdid
JOIN mcu_paket_list c ON c.mpdid=b.mpdid AND c.pttid=OLD.ptiid
WHERE a.regpid=OLD.regpid
CONTEXT: PL/pgSQL function ftaiu_patient_tindakan() line 406 at SQL statement
```

## Root Cause — 2 bug terpisah yang saling berantai

### Bug #1 (penyebab langsung error): trigger `ftaiu_patient_tindakan` refer ke kolom yang tidak ada

Fungsi trigger `ftaiu_patient_tindakan()` (attached ke trigger
`taiu_patient_tindakan` di tabel `patient_tindakan`, versi terakhir di
`update_sql/FT-227527-TC92142-Discount_Bertingkat_patient_tindakan.sql:412`)
punya blok `IF TG_OP='UPDATE' AND OLD.is_mcu='t'`:

```sql
JOIN mcu_paket_list c ON c.mpdid=b.mpdid AND c.pttid=OLD.ptiid
```

Tapi tabel `mcu_paket_list` **tidak punya kolom `pttid`** (dicek via
`db_schema`: `mplid, rsid, mpdid, tarif, create_id, create_time, modify_id,
modify_time, lpid, cost_dr, sales_rs, urutan, keterangan, kso, cost_jp` — 15
kolom, tanpa `pttid`). Jadi **setiap UPDATE ke baris `patient_tindakan` yang
`is_mcu=true` pasti gagal** dengan error kolom tidak ada — regardless data,
ini murni error struktural (skema hilang), bukan soal data spesifik.

**Bukan bug lokal Cibinong** — sudah dicek lintas project lain di server ini,
semua kena:

| Project | DB | `mcu_paket_list.pttid`? | baris `patient_tindakan.is_mcu=true` | pernah ter-UPDATE? |
|---|---|---|---|---|
| masterV5 | teramedik_master | ❌ tidak ada | 571 | 0 |
| v3 (basis rollout ke V5) | - | ❌ tidak ada | 23.740 | 0 |
| bunda_group | db_bmcpadang | ❌ tidak ada | 9.010 | 0 |
| **piket (Sentra Cibinong)** | db_sentracibinong_01072026 | ❌ tidak ada | **72.299** | **0** |

Kolom `pttid` di `mcu_paket_list` secara historis diisi nilai
`poly_tdk_list.ptiid` (bukan `poly_tdk_tarif.pttid` — dua entitas berbeda,
sudah diverifikasi lewat data & kode `classes/modules/mcu/mcu.inc.php`, contoh
pola `a.pttid AS ptiid ... WHERE a.pttid = b.ptiid`). Ini kolom identifier
"item tipe Tindakan" dalam paket MCU, sejajar dengan `lpid` (Lab) dan `rsid`
(Radiologi) yang masih ada. Empiris: dari 329 baris `mcu_paket_list` di
masterV5, 248 punya `lpid` + 81 punya `rsid` = 329 (pas) — **tidak ada satupun
paket MCU aktif yang punya komponen Tindakan saat ini**, di semua project yang
dicek. Ini menjelaskan kenapa bug ini baru kepicu lewat jalur *tidak
langsung* (lihat Bug #2), bukan lewat pemakaian normal fitur Tindakan MCU.

Tidak ditemukan jejak `DROP COLUMN pttid` di manapun di `update_sql/` — jadi
kolom ini kemungkinan hilang di luar prosedur normal (manual di production)
tanpa tercatat, atau hilang saat migrasi awal pembuatan DB dari master.

### Bug #2 (kenapa regpid yang error tidak match dengan yang diedit): `_repriceRowKeepDiscount()` update `patient_tindakan` tanpa filter regpid

Rantai pemicu error di kasus `regpid=1055625` (regpid ini sendiri **tidak
punya baris apapun** di `patient_tindakan` — dicek langsung, kosong):

```
Submit "Edit Penjamin"
  → sub_act_edit_penjamin() [patient.inc.php:7449]
  → loop bill_patient_row WHERE regpid=$regpid
  → _repriceRowKeepDiscount() [patient.inc.php:8635-8671]
  → untuk baris bphid=3 (tindakan):
      UPDATE patient_tindakan SET pttid=... WHERE ptid=$bill_id   [baris 8670]
  → WHERE ptid=$bill_id TIDAK difilter regpid / from_regpid
  → kalau bill_id ini nempel ke baris patient_tindakan milik regpid LAIN
    (kasus merge tagihan — apotek/rawat inap merge, kolom
    bill_patient_row.from_regpid), UPDATE tetap jalan ke regpid itu
  → trigger ftaiu_patient_tindakan() jalan untuk baris tsb
  → kalau baris itu is_mcu=true → Bug #1 → crash
```

Petunjuk kuat: fungsi sejenis `_updatePerubahanTarif()` (baris ~8700, dipakai
untuk `bphid` lain) secara eksplisit menangani kasus merge:

```php
if ($rs->fields['from_regpid']!='') { ... WHERE b.regpid=$rs->fields['from_regpid'] ... }
```

Sedangkan `_repriceRowKeepDiscount()` untuk `bphid=3` (ditambahkan sejak task
`FT-227527-TC92142-Discount_Bertingkat`) **tidak** melakukan pengecekan yang
sama — langsung `UPDATE ... WHERE ptid=$bill_id` tanpa peduli regpid asal.
Ini bukan cuma soal trigger MCU crash — **ini juga celah data integrity**:
proses edit tagihan/penjamin milik satu pasien berpotensi ikut mengubah
kolom `pttid` di baris `patient_tindakan` milik pasien lain (regpid sumber
merge), tanpa sepengetahuan operator, di kasus manapun (bukan cuma MCU).

## Rencana Solusi (belum dieksekusi — perlu review & keputusan programmer)

### Fix #1 (REVISI, sudah diuji) — Ganti join, TANPA tambah kolom baru

~~Rencana awal (restore kolom `mcu_paket_list.pttid`) dibatalkan~~ setelah
ditemukan bukti lebih dalam: `mcu_paket_d.mmid=0` di trigger lama itu kode
legacy khusus **OBGYN** (komentar asli kode: `0=OBGYN, 8=Laboratorium,
9=Radiologi`) yang **tidak pernah ada di data manapun** (baik piket maupun
masterV5, nilai `mmid` selalu -2/-1/positif). Desain paket MCU untuk komponen
Tindakan sudah pindah total ke tabel `mcu_module` (`kategori_master=3`,
`id_master=poly_tdk_list.ptiid`) — dikonfirmasi dari kode aktif
`classes/modules/mcu/mcu.inc.php:5980-5996` (cabang default/modern) yang
mengambil tarif langsung dari `mcu_paket_d.tarif/cost_dr/sales_rs`, sama
sekali tidak menyentuh `mcu_paket_list`. Jadi restore kolom `pttid` cuma akan
menghentikan crash tanpa pernah benar-benar terisi datanya oleh kode manapun.

**Query awal (percobaan 1, via `mcu_module`/`ptiid`/`doctor_id`)** sempat
diuji (94,5% match, 2,5% not-found, 1,3% ambigu — lihat riwayat di bawah),
tapi kemudian ditemukan pola yang **jauh lebih baik dan sudah TERBUKTI aktif
dipakai** di kode yang sama:

**Query final (REVISI TERAKHIR, dari `pg_get_functiondef()` lengkap via
`psql` langsung ke DB, dicek baris demi baris)** — cabang **INSERT** fungsi
`ftaiu_patient_tindakan()` yang sama (baris ~581-583) untuk kasus
`is_mcu='t'` ternyata sudah pakai pola ini dan TERBUKTI JALAN (bukan dead
code seperti cabang UPDATE yang error):

```sql
SELECT INTO myrow_mcu a.mpaid,c.module_name, b.cost_dr, b.sales_rs, b.cost_jp
FROM mcu_dokter a, mcu_paket_d b, mcu_module c
WHERE a.mpdid = b.mpdid AND b.mmid = c.mmid AND a.mcudid = NEW.mcudid;
```

Kuncinya: `patient_tindakan.mcudid` adalah FK **langsung** ke
`mcu_dokter.mcudid` — tidak perlu derive lewat `ptiid`+`doctor_id` sama
sekali (yang rawan ambigu, lihat riwayat di bawah). Query final untuk cabang
UPDATE (meniru pola INSERT di atas, cuma butuh `cost_dr/sales_rs/cost_jp`):

```sql
SELECT INTO mykel b.cost_dr, b.sales_rs, b.cost_jp
FROM mcu_dokter a
     JOIN mcu_paket_d b ON a.mpdid = b.mpdid
WHERE a.mcudid = NEW.mcudid;
```

**Sudah diuji terhadap SELURUH data nyata** (read-only, 72.299 baris
`patient_tindakan.is_mcu=true` di DB Cibinong, cek exact match count per
`mcudid`):

| Versi query | 1 match (benar) | 0 match | ≥2 match (ambigu) |
|---|---|---|---|
| Percobaan 1 — via `mcu_module`+`ptiid`+`doctor_id` | 68.295 (94,5%) | 1.821 (2,5%) | 951 (1,3%) |
| Percobaan 2 — + `AND d.doctor_id=NEW.doctor_id` | 70.443 (97,4%) | 1.821 (2,5%) | 29 (0,04%) |
| **FINAL — via `mcudid` langsung** | **72.299 (100%)** | **0** | **0** |

`mcudid` menang telak: tidak ada satupun kasus not-found atau ambigu, karena
`mcudid` adalah pointer 1:1 langsung ke komponen paket yang tepat — tidak
perlu rekonstruksi lewat `ptiid`/`doctor_id` yang rawan tabrakan waktu satu
kode tindakan generik dipakai beberapa spesialis sekaligus (kasus nyata yang
ditemukan waktu tes percobaan 1: `ptiid=5761` "Konsultasi Dokter Spesialis"
dipakai 4 komponen berbeda — Sp. Okupasi/Jantung/Kebidanan/Penyakit Dalam).

- **Tidak perlu ALTER TABLE apapun** — tidak ada perubahan skema sama sekali.
- File lengkap `CREATE OR REPLACE FUNCTION` (sumber diambil langsung dari DB
  via `pg_get_functiondef()`, dipastikan sama persis dengan yang aktif di
  production, HANYA blok `SELECT INTO mykel` yang diubah, ditandai marker
  `BG-236470-TC98462-Error_Edit_Penjamin[AI] START/END`) sudah disiapkan di:
  `update_sql/BG-236470-TC98462-Error_Edit_Penjamin_patient_tindakan.sql`
- ⚠️ Belum dieksekusi dari sesi ini — programmer yang review & jalankan
  manual (host `192.168.0.15`, DB `db_sentracibinong_01072026`).

#### Persis blok yang diubah (BEFORE / AFTER) — untuk konfirmasi & untuk project lain

File `update_sql/` isinya `CREATE OR REPLACE FUNCTION` **lengkap** (harus
lengkap, karena `CREATE OR REPLACE FUNCTION` mengganti seluruh isi fungsi,
tidak bisa cuma sepotong) — tapi **HANYA blok di bawah ini** yang benar-benar
berubah dari versi yang aktif sekarang di Cibinong (`patient_tindakan`, di
dalam `IF TG_OP='UPDATE' THEN IF OLD.is_mcu='t' THEN ...`, sekitar baris
313-320 versi asli):

**BEFORE (error, versi aktif sekarang di Cibinong):**
```sql
SELECT INTO mykel c.tarif, c.cost_dr, c.sales_rs, d.persentase_pengurang_tarif, c.cost_jp -- ADD ihsan cost_jp
FROM mcu_pasien a
     JOIN mcu_paket_d b ON b.mpid=a.mpid AND b.mmid=0
     JOIN mcu_dokter d ON d.mpaid = NEW.mpaid AND d.mpdid = b.mpdid 
     JOIN mcu_paket_list c ON c.mpdid=b.mpdid AND c.pttid=OLD.ptiid
WHERE a.regpid=OLD.regpid;
```

**AFTER (fix):**
```sql
SELECT INTO mykel b.cost_dr, b.sales_rs, b.cost_jp
FROM mcu_dokter a
     JOIN mcu_paket_d b ON a.mpdid = b.mpdid
WHERE a.mcudid = NEW.mcudid;
```

Baris-baris **setelah** `SELECT INTO mykel` (`myrow.cost_dr = mykel.cost_dr`,
`myrow.sales_rs = mykel.sales_rs + mykel.cost_jp`, dst — sampai sebelum
`UPDATE bill_patient_row SET ...`) **TIDAK diubah sama sekali**, karena
`mykel.cost_dr`/`mykel.sales_rs`/`mykel.cost_jp` tetap tersedia dengan nama
field yang sama persis dari query baru. Yang dihapus dari SELECT cuma
`mykel.tarif` dan `d.persentase_pengurang_tarif` (via alias `mykel`) —
dicek dulu: **kedua field ini ternyata tidak pernah dipakai** di baris
manapun setelahnya di fungsi ini (`mykel.tarif` tidak direferensi lagi;
`NEW.persentase_pengurang_tarif` yang dipakai di baris setelahnya adalah
field `NEW` langsung, bukan hasil `mykel` dari join `mcu_dokter`) — jadi
aman dihapus dari SELECT, tidak ada sisi lain yang patah.

⚠️ **Kalau mau terapkan fix ini ke project LAIN (v3/masterV5/bunda_group/dll)
— JANGAN copy-paste file `update_sql/` ini apa adanya.** Trigger
`ftaiu_patient_tindakan()` di tiap RS bisa saja punya isi berbeda di luar
blok ini — bisa ada kondisi tambahan khusus RS tsb (contoh: blok
`kebijakan_tarif`, kondisi paket rawat inap, dll di fungsi ini sendiri sudah
menunjukkan banyak logic yang di-custom per kebutuhan) yang tidak ada di
versi Cibinong, atau sebaliknya. **Langkah yang benar per project:**
1. Ambil definisi fungsi aktif project itu: `pg_get_functiondef()` (lewat
   `db_query`/`psql`, JANGAN dari file `update_sql` project lain — bisa
   sudah tidak sinkron dengan yang aktif).
2. Cari blok yang sama (`IF OLD.is_mcu = 't' THEN` di cabang UPDATE) di
   fungsi project itu — bandingkan dulu apakah isinya identik dengan
   BEFORE di atas atau ada tambahan lain.
3. Kalau identik → ganti persis dengan AFTER di atas.
4. Kalau ada tambahan → pertahankan tambahan itu, cuma ganti bagian
   `SELECT INTO mykel ... JOIN mcu_paket_list c ...` -nya saja dengan pola
   AFTER (via `mcudid`), lalu jalankan ulang pengujian read-only (hitung
   match 1/0/≥2 seperti tabel di atas) terhadap data project itu sendiri
   sebelum dieksekusi — jangan asumsikan hasil 100% Cibinong otomatis
   berlaku di project lain.
5. Perlu diputuskan juga apakah `cost_jp` ada di skema `mcu_paket_d`/
   `mcu_paket_list` project tsb — versi trigger di masterV5 **tidak** punya
   kolom `cost_jp` di `mcu_paket_d` sama sekali (schema drift antar project,
   fitur `cost_jp` sepertinya baru ditambahkan belakangan cuma di sebagian
   RS) — kalau tidak ada, query AFTER perlu disesuaikan tanpa `b.cost_jp`
   dan baris `myrow.cost_jp = mykel.cost_jp` dst juga perlu dicek ulang.

### Fix #2 — Perbaiki scoping `_repriceRowKeepDiscount()` (perlu diskusi lebih dulu)

Rekomendasi arah: tambahkan pengecekan `from_regpid` sebelum
`UPDATE patient_tindakan ... WHERE ptid=$bill_id`, konsisten dengan pola yang
sudah dipakai `_updatePerubahanTarif()` di baris ~8700 — supaya update hanya
menyentuh baris yang memang berasal dari transaksi merge yang benar, bukan
sembarang `ptid`.

⚠️ **Belum saya tulis kodenya** — perlu dipastikan dulu ke programmer yang paham
alur "Discount Bertingkat" (`FT-227527`) apakah `WHERE ptid=$bill_id` tanpa
filter regpid ini memang disengaja (ada alasan bisnis tertentu) atau murni
oversight. Salah tangani bisa berdampak ke perhitungan diskon bertingkat yang
jadi tujuan awal task itu.

## Checklist

- [x] Konfirmasi pesan error di lampiran cocok persis dengan bug trigger yang
      sudah dianalisa lintas project (masterV5, v3, bunda_group)
- [x] Konfirmasi kolom `mcu_paket_list.pttid` hilang di DB Cibinong
- [x] Temukan rantai pemicu penuh: `act_edit_penjamin` → `_repriceRowKeepDiscount`
      → `UPDATE patient_tindakan` tanpa filter regpid → trigger MCU
- [x] Identifikasi Bug #2 (celah data integrity di luar scope MCU)
- [ ] Programmer review & putuskan scope Fix #1 (Cibinong saja / semua project)
- [x] Fix diterapkan manual oleh programmer di DB local
      `db_sentracibinong_01072026` (192.168.0.15) — kode lama di-comment
      (bukan dihapus), blok baru ditandai marker `[AI] START/END` sesuai
      `update_sql/BG-236470-TC98462-Error_Edit_Penjamin_patient_tindakan.sql`
- [x] Verifikasi diff fungsi live vs sebelum fix — hanya blok yang dimaksud
      yang berubah, tidak ada bagian lain yang ikut terpengaruh
- [x] Tes trigger dengan UPDATE nyata (dibungkus transaksi + ROLLBACK, tidak
      ada data berubah): baris `is_mcu=true` biasa (ptid=711805) DAN 4 baris
      kasus multi-spesialis yang sebelumnya rawan ambigu (ptid=1164208-11,
      regpid=297106) — semua sukses tanpa error
- [ ] ⚠️ Belum diterapkan ke **DB production client asli** (server on-premise
      RS, beda dari `192.168.0.15` yang cuma replika/DB internal kantor) —
      programmer perlu konfirmasi apakah fix ini juga perlu diterapkan di
      sana, dan uji alur "Edit Penjamin" langsung di aplikasi client untuk
      regpid yang tadinya error
- [ ] Kalau scope diperluas ke project lain: ikuti langkah adaptasi per
      project di bagian "Persis blok yang diubah" di atas (jangan copy-paste
      langsung)
- [ ] QC: ulangi alur "Edit Penjamin" utk regpid yang tadinya error, pastikan
      simpan berhasil tanpa error
- [ ] Diskusi terpisah soal Fix #2 (`_repriceRowKeepDiscount` scoping) —
      putuskan apakah masuk scope task ini atau task terpisah
