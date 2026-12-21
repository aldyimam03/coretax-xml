# Library Coretax XML (Faktur Pajak Keluaran) — Desain

Status: draf, menunggu persetujuan. Tanggal: 2026-12-21.

## Maksud dan alasan

Impor massal Faktur Pajak Keluaran ke Coretax harus lewat file XML. DJP hanya menyediakan converter Excel (aplikasi Windows). Aplikasi yang menerbitkan faktur (ERP, POS, toko online) tidak punya cara resmi untuk membuat XML itu dari kode. Dari pencarian per 2026-12-21, tidak ada library PHP atau npm untuk ini.

Library ini membuat file XML impor Coretax dari data faktur di PHP, dengan angka pajak dihitung dan divalidasi sebelum file dibuat, sehingga kesalahan ketahuan sebelum diunggah.

Tujuan kedua pemilik: punya proyek open source yang benar-benar dipakai dan dirawat, sebagai dasar mendaftar Codex for OSS. Itu bukan syarat teknis, tapi membenarkan prioritas pada rilis rutin dan dokumentasi.

## Tujuan, bukan-tujuan, anti-tujuan

Tujuan v1:
- Membuat XML Faktur Pajak Keluaran yang identik dengan contoh resmi DJP untuk input yang setara.
- Menghitung `TaxBase`, `OtherTaxBase`, `VAT`, dan `STLG` dari harga, qty, diskon, dan jenis tarif.
- Memvalidasi sebelum menulis XML, dengan pesan error berbahasa Indonesia yang menunjuk faktur dan field yang salah.
- Bisa dipakai tanpa Laravel (PHP biasa, Symfony, CodeIgniter), dengan adapter Laravel tipis.

Bukan-tujuan v1: retur faktur, faktur masukan, bukti potong, SPT, mengunggah ke Coretax, menjalankan converter DJP, antarmuka web.

Anti-tujuan (dianggap gagal walau secara teknis jalan):
- Menghasilkan angka pajak yang salah tanpa peringatan.
- Menulis XML yang ditolak Coretax padahal validasi library lolos tanpa disebut batasnya di dokumentasi.
- Bergantung pada float untuk uang.

## Pendekatan yang dipertimbangkan

| | A. Package Laravel saja | B. Inti PHP murni + adapter Laravel | C. Paket npm |
|---|---|---|---|
| Jangkauan | Laravel | Laravel, Symfony, CodeIgniter, PHP biasa | Node |
| Biaya | Terendah | Sedikit lebih tinggi, tetap satu repo | Bahasa di luar keahlian utama pemilik |

Dipilih: **B**, oleh pemilik. Alasan: jangkauan lebih luas tanpa kerja ganda, inti mudah dites dengan contoh XML resmi.

Keputusan kedua (oleh pemilik): **library menghitung sendiri** angka pajak. Nilai yang diisi manual tetap diterima, tapi diperiksa konsistensinya dan ditolak bila tidak cocok. Alasan: kesalahan hitung adalah penyebab utama impor ditolak.

## Sumber kebenaran

Satu-satunya spesifikasi yang tersedia adalah contoh resmi `Sample Faktur PK Template v.1.4.xml` (diperbarui DJP 1/03/2025). Struktur:

```
TaxInvoiceBulk
  TIN                          NPWP/NIK penjual, 16 digit
  ListOfTaxInvoice
    TaxInvoice
      TaxInvoiceDate           YYYY-MM-DD
      TaxInvoiceOpt            "Normal"
      TrxCode                  mis. "07"
      AddInfo, CustomDoc, CustomDocMonthYear, RefDesc, FacilityStamp
      SellerIDTKU              22 digit
      BuyerTin, BuyerDocument, BuyerCountry, BuyerDocumentNumber,
      BuyerName, BuyerAdress, BuyerEmail, BuyerIDTKU
      ListOfGoodService
        GoodService
          Opt (A/B), Code, Name, Unit, Price, Qty, TotalDiscount,
          TaxBase, OtherTaxBase, VATRate, VAT, STLGRate, STLG
```

File itu merujuk `TaxInvoice.xsd` yang tidak dipublikasikan. Aturan validasi harus ditulis sendiri dan hanya sebagus dokumentasi publik DJP. Catatan DJP: tidak membulatkan manual, dua desimal, titik sebagai pemisah desimal; ada validasi NPWP, NITKU, kode objek pajak, dan tarif.

Rumus yang dipakai v1 (dari angka contoh; **harus diverifikasi** sebelum dikodekan):
- `TaxBase` = `Price` × `Qty` − `TotalDiscount` (contoh: 15000×200−100000 = 2.900.000)
- `VAT` = `OtherTaxBase` × `VATRate` / 100 (contoh: 2.900.000 × 11% = 319.000)
- `STLG` = `TaxBase` × `STLGRate` / 100 (contoh: 580.000)
- `OtherTaxBase` = `TaxBase` pada contoh bertarif 11. Untuk DPP Nilai Lain (11/12 dan tarif 12 sejak 2025) belum ada contoh resmi di tangan. Ini harus dipastikan lewat dokumentasi DJP atau contoh XML yang valid sebelum aturan itu masuk kode.

## Keputusan bentuk (pilihan saya, bisa diubah)

- PHP 8.2+, Laravel 11 dan 12 untuk adapter.
- XML ditulis dengan `XMLWriter` bawaan PHP, tanpa dependensi.
- Uang tidak pernah float. Pakai string desimal dan `ext-bcmath`. `shortcut:` bcmath harus terpasang; upgrade ke brick/math bila banyak pengguna tidak punya ekstensi itu.
- Struktur repo: `src/` (inti, tanpa referensi Laravel), `src/Laravel/` (service provider dan facade), `tests/`, `tests/fixtures/` (XML contoh DJP).
- Nama paket dan namespace: belum ditentukan. Dipilih saat repo dibuat.

## Validasi v1

Per file: `TIN` 16 digit, maksimal 1.000 faktur.
Per faktur: tanggal valid, `TrxCode` dikenal, `SellerIDTKU` dan `BuyerIDTKU` 22 digit, `BuyerTin` 16 digit bila `BuyerDocument` = TIN, minimal satu barang/jasa.
Per barang/jasa: `Price`, `Qty` positif, diskon tidak melebihi harga × qty, tarif termasuk yang diizinkan, dua desimal.
Angka manual: dibandingkan dengan hasil hitung. Selisih apa pun ditolak, kecuali toleransi pembulatan yang ditetapkan setelah aturan pembulatan Coretax dipastikan.

Pesan error contoh: `Faktur ke-3, barang ke-1: diskon (500000) melebihi harga × qty (300000).`

## Tes

- Golden test: input setara contoh DJP menghasilkan XML yang identik dengan contoh (setelah normalisasi spasi).
- Tes tabel untuk tiap rumus, termasuk 0 diskon, qty pecahan, dan pembulatan.
- Tes validasi: satu tes per aturan.
- Tes adapter Laravel: facade menghasilkan XML yang sama dengan inti.

## Diserahkan ke pembuat

- Aturan pembulatan persis dan toleransi angka manual.
- Daftar `TrxCode` dan kode `Opt` yang sah, serta kode fasilitas (`FacilityStamp`).
- Aturan DPP Nilai Lain dan tarif 12 (lihat di atas).
- Nama paket, lisensi (usul: MIT), dan alur rilis versi saat DJP mengubah template.

## Risiko

- Spesifikasi DJP tidak punya XSD dan template berubah tanpa pemberitahuan. Mitigasi: versi template dicatat di README, golden test per versi template, rilis cepat saat DJP memperbarui.
- Library tidak bisa menjamin Coretax menerima file. Dokumentasi harus jujur soal itu.
- Salah hitung pajak berdampak ke pengguna. Lisensi dan README harus menyatakan pengguna wajib memeriksa hasil sebelum mengunggah.
