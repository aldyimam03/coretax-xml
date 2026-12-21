# Changelog

## v0.2.5 (belum dirilis)

- `examples/`: contoh XML hasil library (kode 04 dan pembeli paspor) dengan data dummy, dijaga tetap sinkron oleh tes.
- README: badge (CI, versi Packagist, PHP, lisensi), bagian "Contoh hasil XML", catatan ekstensi PHP.
- CI: ringkasan coverage (`--coverage-text`) di satu kombinasi; belum ada badge coverage karena butuh layanan eksternal.
- **Perbaikan:** `Decimal::round()` dengan skala sangat besar (mis. 2 miliar) bisa menghabiskan memori (fatal error). Skala kini harus 0 sampai 10.
- `Decimal::of()` menolak input lebih dari 64 karakter, dan `Decimal::integerDigits()` ditambahkan. `Safe::text()` memotong dulu sebelum memproses string.
- Validasi: harga × qty maksimal 20 digit bulat; tahun `CustomDocMonthYear` 1900 sampai 2999; `BuyerEmail` wajib berdomain bertitik dan satu alamat (`a@b` dan `a@b.co;c@d.co` ditolak); nama barang dan nomor dokumen pembeli berisi spasi Unicode saja dianggap kosong.

## v0.2.4

- Validasi: nama barang wajib (tidak boleh kosong atau spasi saja) dan satuan harus berformat `UM.nnnn` (DJP mewajibkan satuan dan memvalidasinya terhadap referensi; format saja yang dicek di sini supaya satuan baru dari DJP tidak ikut ditolak).
- `Decimal::round()` dengan skala negatif kini melempar `InvalidArgumentException` yang jelas.
- `XmlWriter` ditandai `@internal`: ia tidak memvalidasi, pakai `Coretax::taxInvoices()->...->toXml()`.
- CI: Actions dipin ke SHA commit, `permissions: contents: read`, dan Dependabot untuk Actions dan Composer.

## v0.2.3

- `Coretax::TEMPLATE_VERSION`, `Coretax::RULES_REVIEWED`, dan `Coretax::rulesReviewAgeDays()`: informasi lokal tentang versi aturan DJP yang dipakai. Tanpa koneksi internet dan tanpa memblokir apa pun.
- README: bagian "Memperbarui library" (cara membaca CHANGELOG, contoh Dependabot).

## v0.2.2

- **Perbaikan penting:** angka bulat 11 digit ke atas (mulai Rp 10 miliar), misalnya `price: 12345678901`, ditolak sebagai "terlalu banyak desimal". Bug ini ada di semua rilis sebelumnya.
- Angka manual (`withAmounts`) yang negatif ditolak untuk semua kode transaksi.
- Pesan error tidak lagi memuat karakter kontrol (CRLF dll.) dan dipotong 40 karakter per nilai.
- `Decimal` dibatasi 20 digit bagian bulat dengan pesan yang jelas.
- Validasi tambahan: tahun faktur minimal 1900, karakter kontrol C1 (U+007F sampai U+009F), `CustomDocMonthYear` harus `MMYYYY`, format `BuyerEmail`, nomor dokumen pembeli berisi spasi saja dianggap kosong.
- Kunci non-integer pada `TaxInvoice::$items` tidak lagi memicu `TypeError`.

## v0.2.1

- **Perbaikan:** negara pembeli default sebelumnya `IND` (kode untuk India, disalin dari contoh XML DJP). Kini `IDN` (Indonesia), sesuai daftar kode negara resmi di template DJP v1.6.1.
- Pembeli tanpa NPWP didukung: `TaxInvoice::buyerWithoutTin()` untuk `National ID`, `Passport`, dan `Other ID` (NPWP/NIK 16 nol, ID TKU `000000`, nomor dokumen wajib). Sebelumnya Validator menuntut ID TKU 22 digit untuk semua pembeli.
- Validator memeriksa jenis ID pembeli dan kode negara terhadap referensi DJP.

## v0.2.0

Dukungan DPP Nilai Lain (kode transaksi 04) dan tarif PPN 12, dengan rumus dari template Excel resmi DJP (Sample Faktur PK Template v1.6.1).

Perubahan yang **tidak kompatibel** (masih v0.x):
- Kode transaksi `04`: `OtherTaxBase` = 11/12 × `TaxBase`, tarif default **12** (sebelumnya 11). Tarif selain 12 untuk kode 04 ditolak Validator.
- `GoodService::make(vatRate: ...)` kini default `null` (12 untuk kode 04, 11 untuk lainnya); `GoodService::$vatRate` bertipe `?Decimal`.
- `Calculator::lineAmounts()` menerima kode transaksi sebagai argumen kedua. Ada `Calculator::vatRate()`.
- `STLG` (PPnBM) kini dihitung dari `OtherTaxBase`, bukan `TaxBase` (sama dengan DJP; hasilnya sama untuk kode non-04).
- `UnsupportedTaxMode` dihapus; tarif 12 tidak lagi ditolak.
- Angka manual (`withAmounts`) hanya dibandingkan dengan rumus untuk kode 01, 04, dan 09, dan ditulis apa adanya untuk kode lain.

## v0.1.0

Rilis awal: Faktur Pajak Keluaran (tarif 0 dan 11), validasi berbahasa Indonesia, adapter Laravel.
