# Laporan Menyeluruh — BG-236470-TC98462-Error_Edit_Penjamin

**Task:** RS Sentra Medika Cibinong melaporkan simpan "Edit Penjamin" gagal
dengan SQL error.

## 1. Ringkasan Eksekutif

**Root cause: trigger database `ftaiu_patient_tindakan()` (tabel
`patient_tindakan`) memanggil kolom `mcu_paket_list.pttid` yang sudah tidak
ada di skema.** Akibatnya, **setiap UPDATE ke baris tindakan pasien MCU
(`is_mcu=true`) selalu gagal** dengan error `column c.pttid does not exist`
— bukan hanya untuk kasus "Edit Penjamin", tapi untuk siapapun/alur apapun
yang meng-update baris tindakan MCU. Di database Cibinong sendiri ada
**72.299 baris** tindakan MCU yang **belum pernah sekalipun berhasil
di-update** sebelum fix ini.

Bug ini bukan cuma di Cibinong — dicek lintas 4 project lain di server yang
sama (masterV5, v3, bunda_group), semua punya kolom `pttid` yang hilang
dengan gejala identik, mengindikasikan ini bug bawaan template lama yang
belum pernah tertangkap karena jarang ada paket MCU dengan komponen
"Tindakan" yang benar-benar dipakai.

**Fix sudah diterapkan** (DB local/replika kantor dan DB production client)
dengan mengganti query trigger ke pola yang sudah terbukti aktif dipakai di
bagian lain fungsi yang sama — **tanpa perubahan skema apapun**. Diuji
terhadap seluruh data production Cibinong: **100% berhasil (72.299/72.299),
0 ambigu, 0 gagal**. Status sekarang: **menunggu QC dari user/RS**.

Ditemukan juga **1 bug independen** (di luar scope fix ini, perlu keputusan
terpisah) — proses reprice tindakan saat "Edit Penjamin" berpotensi
menyentuh baris tindakan milik pasien lain di kasus merge tagihan.

## 2. Kronologi Investigasi

1. **Laporan awal:** screenshot error dari aplikasi (URL
   `mod=edit_penjamin`→`act_edit_penjamin`, `regpid=1055625`) berisi pesan
   SQL error mentah yang menyebut `mcu_paket_list.pttid`.
2. **Verifikasi skema:** dicek langsung ke DB — kolom `pttid` memang tidak
   ada di `mcu_paket_list` (14-15 kolom tergantung project, tidak satupun
   punya `pttid`). Dicek lintas 4 project lain, semua kena bug yang sama.
3. **Penelusuran desain historis:** kolom `pttid` di `mcu_paket_list`
   ternyata dulu menyimpan `poly_tdk_list.ptiid` (identitas prosedur),
   sejajar dengan `lpid` (Lab) dan `rsid` (Radiologi) yang masih ada —
   dikonfirmasi dari pola pemakaian di `classes/modules/mcu/mcu.inc.php`.
4. **Rencana awal (restore kolom) dibatalkan** setelah ditemukan bahwa
   kondisi `mcu_paket_d.mmid=0` di trigger (dipakai bersama `pttid`) adalah
   kode legacy khusus **OBGYN** yang **tidak pernah ada di data manapun** —
   jalur ini sudah lama mati, bukan cuma kolomnya yang hilang. Desain
   modern (dikonfirmasi dari kode PHP aktif) sudah pindah ke tabel
   `mcu_module` + `mcu_paket_d`, tidak menyentuh `mcu_paket_list` sama
   sekali untuk komponen Tindakan.
5. **Penelusuran rantai pemicu di kasus nyata:** `regpid=1055625` sendiri
   ternyata tidak punya baris `patient_tindakan` — ditemukan **bug kedua**:
   fungsi `_repriceRowKeepDiscount()` (`patient.inc.php:8635-8671`,
   ditambahkan sejak task `FT-227527-TC92142-Discount_Bertingkat`)
   meng-UPDATE `patient_tindakan` berdasarkan `bill_id` tanpa filter
   `regpid`/`from_regpid` — berbeda dari fungsi sejenis
   `_updatePerubahanTarif()` yang sudah benar menangani kasus merge
   tagihan. Akibatnya update bisa menembus baris tindakan MCU milik pasien
   lain (regpid sumber merge).
6. **Iterasi pencarian query pengganti** (3 percobaan, semua diuji
   read-only terhadap 72.299 baris data nyata sebelum dipakai):

   | Percobaan | Pendekatan | 1 match | 0 match | ≥2 match (ambigu) |
   |---|---|---|---|---|
   | 1 | via `mcu_module`+`ptiid`+`mpaid` | 68.295 (94,5%) | 1.821 (2,5%) | 951 (1,3%) |
   | 2 | + filter `doctor_id` | 70.443 (97,4%) | 1.821 (2,5%) | 29 (0,04%) |
   | **3 (final)** | via `mcudid` (FK langsung ke `mcu_dokter`) | **72.299 (100%)** | **0** | **0** |

   Query final ditemukan dengan membaca ulang **seluruh** fungsi trigger
   (730 baris, diambil langsung dari DB via `pg_get_functiondef()`) — cabang
   **INSERT** fungsi yang sama ternyata sudah pakai pola `mcudid` ini dan
   terbukti aktif berjalan, tinggal diterapkan juga ke cabang UPDATE yang
   error.
7. **Verifikasi akhir setelah fix diterapkan programmer:**
   - Diff fungsi live vs sebelum fix — hanya blok yang dimaksud yang
     berubah (kode lama di-comment, tidak dihapus).
   - Tes UPDATE nyata (dibungkus transaksi + ROLLBACK, tidak ada data
     berubah): baris MCU biasa DAN 4 baris kasus multi-spesialis yang
     sebelumnya rawan ambigu — semua sukses tanpa error.

## 3. Root Cause — Detail Teknis

### Bug #1 (penyebab error langsung)

```sql
-- Sebelum (error):
JOIN mcu_paket_list c ON c.mpdid=b.mpdid AND c.pttid=OLD.ptiid
```

`mcu_paket_list.pttid` tidak ada di skema → setiap UPDATE ke baris
`patient_tindakan` ber-`is_mcu=true` gagal dengan error struktural (bukan
soal data), terlepas dari lewat jalur mana pun update itu dipicu.

### Bug #2 (kenapa regpid di laporan tidak match dengan yang error)

`_repriceRowKeepDiscount()` untuk `bphid=3` (tindakan) melakukan
`UPDATE patient_tindakan ... WHERE ptid=$bill_id` tanpa filter
regpid/from_regpid — di kasus merge tagihan (apotek/rawat inap merge),
update ini bisa menyentuh baris tindakan milik regpid lain (bukan yang
sedang dibuka user). Ini **celah data-integrity independen** dari Bug #1,
belum diperbaiki, menunggu diskusi dengan programmer yang paham alur
"Discount Bertingkat" (`FT-227527`) karena berisiko ke perhitungan diskon
bertingkat kalau salah tangani.

## 4. Solusi yang Diterapkan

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
-- Sesudah (fix):
SELECT INTO mykel b.cost_dr, b.sales_rs, b.cost_jp
FROM mcu_dokter a
     JOIN mcu_paket_d b ON a.mpdid = b.mpdid
WHERE a.mcudid = NEW.mcudid;
```

- Tidak ada perubahan skema (`ALTER TABLE`) sama sekali.
- Field yang dihapus dari SELECT (`mykel.tarif`, `persentase_pengurang_tarif`)
  dikonfirmasi via `grep` ke seluruh 730 baris fungsi — **tidak pernah
  dipakai** di baris manapun setelahnya, aman dihilangkan.
- File referensi lengkap (`CREATE OR REPLACE FUNCTION` utuh, sumber dari
  `pg_get_functiondef()` langsung ke DB, blok yang diubah ditandai marker
  `[AI] START/END`):
  `update_sql/BG-236470-TC98462-Error_Edit_Penjamin_patient_tindakan.sql`
- Diterapkan programmer secara manual (kode lama di-comment, bukan
  dihapus) ke **DB local/replika kantor** (`db_sentracibinong_01072026`,
  `192.168.0.15`) dan ke **DB production client**.

## 5. Status Akhir

- [x] Root cause Bug #1 & Bug #2 ditemukan dan terdokumentasi lengkap
- [x] Query fix ditemukan, diuji read-only terhadap seluruh data production
      (100% berhasil, 0 ambigu, 0 gagal)
- [x] Fix diterapkan ke DB local/replika kantor — diverifikasi via diff +
      tes UPDATE nyata (transaksi di-ROLLBACK, tidak ada data berubah)
- [x] Fix diterapkan ke DB production client (dilakukan programmer)
- [ ] **QC oleh user/RS** — ulangi alur "Edit Penjamin" utk regpid yang
      tadinya error, pastikan simpan berhasil tanpa error, di aplikasi
      production yang sebenarnya
- [ ] Keputusan scope Bug #2 (`_repriceRowKeepDiscount` tanpa filter
      regpid/from_regpid) — didiskusikan terpisah, belum diperbaiki
- [ ] Keputusan apakah bug pttid ini juga perlu ditambal di project lain
      yang kena (v3, masterV5, bunda_group) — lihat panduan adaptasi per
      project di `TODO_BG-236470-TC98462-Error_Edit_Penjamin.md`

Detail teknis lengkap (query mentah, hasil pengujian tiap percobaan, kode
call-chain per file/baris) ada di
`TODO_BG-236470-TC98462-Error_Edit_Penjamin.md`.
