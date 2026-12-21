# Changelog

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
