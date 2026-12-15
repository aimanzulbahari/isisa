# Pengurusan Sisa > Kitar Semula

Modul pengurusan kitar semula JKAKS: pengusaha menghantar data penerimaan bahan di pusat pengumpulan dan jualan kepada MBSA, Pegawai JKAKS mengesahkan, dan Pengurusan Atasan melihat laporan.

Data disimpan dalam pangkalan data sebenar (jadual `ks_*` dalam `isisa_db`), bukan data sesi.

## Pasang

1. Jalankan `database/migrations/main-db/ks_kitar_semula.sql`, kemudian `database/migrations/reference/ks_rujukan.sql`. Kedua-duanya juga sudah ada di hujung `database/isisa_db.sql`.
2. Untuk demo sahaja: `database/sample/ks_data_contoh.sql` (294 penerimaan dan 222 jualan contoh, Jan hingga Nov 2026). Jangan import ke server sebenar.
3. Lampiran disimpan dalam `storage/uploads/kitar-semula/` (disekat oleh `.htaccess`, dimuat turun melalui laluan `waste-recycling-receipt-document` selepas semakan pemilikan).

## Peranan (lihat `KsRules.php`, `ksActor()`)

| Dalam modul | Peranan ISISA | Boleh |
| --- | --- | --- |
| Pegawai JKAKS (`ADMIN`) | SUPERADMIN, ADMIN, REVIEWER | Semua rekod, sahkan / kembalikan, kompaun, sisa bulanan, lokasi peta, rujukan, analisis |
| Pengurusan Atasan (`PENGURUSAN`) | APPROVER | Ringkasan dan Laporan & Prestasi sahaja (data disahkan) |
| Pengusaha (`PENGUSAHA`) | Pengguna yang dipautkan dalam `ks_pengguna_pengusaha` (biasanya USERS, jenis Kontraktor) | Rekod syarikat sendiri sahaja: penerimaan, jualan, kompaun (baca), laporan |

- Pautkan akaun di **Senarai Rujukan > Akaun Pengusaha**.
- SUPERADMIN boleh mencuba modul sebagai Pengusaha (Kompleks PKNS Shah Alam) atau Pengurusan Atasan (banner di atas setiap halaman), seperti modul Sisa Binaan.
- Setiap controller memanggil `ksRequire()`, jadi peranan disemak di pelayan, bukan sekadar menu.

## Aliran rekod

`Draf` -> `Dihantar` -> `Disahkan`, atau `Perlu Pembetulan` (dengan sebab) -> dibetulkan -> `Dihantar`.

- Tarikh akhir hantar: hari terakhir bulan berikutnya selepas tempoh data tamat (`KS_BULAN_TANGGUH`). Lewat dikira pada penghantaran pertama.
- Setiap tindakan direkod dalam jadual `audits` ISISA (CREATED, SUBMITTED, VERIFIED, RETURNED, PAID, ...), dan dipaparkan sebagai Sejarah Rekod.

## Halaman

| Route | Folder | Kandungan |
| --- | --- | --- |
| `waste-recycling-overview` | `Overview/` | Tugasan, angka tahun, peta lokasi (Leaflet), Graf Bulanan, bahan, penerimaan terkini |
| `waste-recycling-receipt(-form/-view)` | `Receipt/` | Penerimaan: senarai, borang (bahan, lampiran), butiran + slip cetak |
| `waste-recycling-output(-form/-view)` | `Output/` | Output & Jualan (satu bil RM bagi pusat + bahan, semakan baki) |
| `waste-recycling-compound(-form/-view)` | `Compound/` | Kompaun: keluarkan, bayaran, batal |
| `waste-recycling-report` (+ `-report-excel`) | `Report/` | Laporan & Prestasi, kategori kutipan, KKS, Excel (.xlsx) |
| `waste-recycling-analysis` | `Analysis/` | Semakan automatik (median/MAD, lewat, berganda, stok, kapasiti) dan rumusan |
| `waste-recycling-waste` | `Waste/` | Sisa pepejal bulanan ke pelupusan (untuk KKS) |
| `waste-recycling-map` | `Map/` | Urus lokasi peta |
| `waste-recycling-reference` | `Reference/` | Pengusaha, pusat, bahan (faktor CO2), akaun pengusaha |

Fail dikongsi: `KsRules.php` (peranan, status, format), `KsData.php` (rujukan, baki stok, lampiran, sejarah), `KsReport.php` (pengiraan laporan dan analisis), `KsXlsx.php` (penulis .xlsx tanpa sambungan PHP zip), `Shared/` (layout, banner peranan, penomboran, slip cetak).

JavaScript: `public/assets/js/dashboard-js/modules/ks-forms.js`, `ks-map.js`, `charts/ks-bar.js`. CSS: `components/kitar-semula.css` (peta dan cetakan slip).

## Untuk disahkan dengan JKAKS

- Senarai kesalahan kompaun dan amaun (`KS_KESALAHAN`).
- Kaedah dan sumber data KKS (sisa ke tapak pelupusan).
- Faktor CO2 setiap bahan (anggaran sementara).
