# coretax-xml

[![tests](https://github.com/aldyimam03/coretax-xml/actions/workflows/tests.yml/badge.svg)](https://github.com/aldyimam03/coretax-xml/actions/workflows/tests.yml)
[![Versi Packagist](https://img.shields.io/packagist/v/aldyimam03/coretax-xml)](https://packagist.org/packages/aldyimam03/coretax-xml)
[![PHP](https://img.shields.io/packagist/dependency-v/aldyimam03/coretax-xml/php)](https://packagist.org/packages/aldyimam03/coretax-xml)
[![Lisensi](https://img.shields.io/packagist/l/aldyimam03/coretax-xml)](LICENSE)

Library PHP untuk membuat file XML **impor Faktur Pajak Keluaran Coretax** dari data faktur. Angka pajak (DPP, PPN, PPnBM) dihitung dan divalidasi sebelum XML ditulis, jadi kesalahan ketahuan sebelum file diunggah.

> **Status: v0.x, belum diuji dengan impor nyata ke Coretax.** Strukturnya mengikuti contoh resmi DJP (`Sample Faktur PK Template v.1.4`, diperbarui 1/03/2025) dan diuji terhadap contoh itu. DJP tidak mempublikasikan XSD. **Selalu periksa hasilnya sebelum mengunggah ke Coretax**: kamu yang bertanggung jawab atas isi faktur.

## Untuk siapa, dan alurnya

Library ini dipasang oleh **developer** yang membuat atau memelihara aplikasi penjualan, POS, atau ERP yang menerbitkan Faktur Pajak. Staf pajak atau PKP tidak perlu memasangnya sendiri, dan **tidak perlu menyerahkan data ke pembuat library ini**: library berjalan di server atau komputer aplikasimu sendiri dan tidak terhubung ke DJP atau layanan mana pun.

1. **Developer** memasang library lewat Composer dan memetakan data invoice aplikasinya ke `TaxInvoice` (contoh di bawah).
2. Aplikasi menghasilkan file `ImporFK.xml` (misalnya lewat tombol "Ekspor Coretax").
3. **Staf pajak (PKP)** login ke Coretax: **e-Faktur, Pajak Keluaran, impor XML**. Menu impor hanya muncul untuk akun yang berhak menerbitkan faktur.
4. Staf pajak memeriksa hasilnya di Coretax dan menerbitkannya sesuai prosedur biasa. Library ini hanya menyiapkan file; penerbitan tetap di tangan PKP.

Untuk menguji tanpa data sungguhan, developer cukup memakai data contoh. Yang paling membantu proyek ini adalah laporan dari PKP: file XML hasil library ini diterima atau ditolak Coretax, beserta pesan errornya (samarkan NPWP dan nama).

## Pasang

```bash
composer require aldyimam03/coretax-xml
```

Butuh PHP 8.2+, `ext-bcmath`, dan `ext-xmlwriter` (cek dengan `php -m`; di Windows/Laragon aktifkan `extension=bcmath` di `php.ini`). Tidak ada dependensi lain. Laravel 11 dan 12 dikenali otomatis (facade `Coretax`), tapi Laravel tidak wajib.

## Pakai

```php
use CoretaxXml\Coretax;
use CoretaxXml\TaxInvoice;
use CoretaxXml\ValidationException;

try {
    $xml = Coretax::taxInvoices('1091031210912281')           // NPWP/NIK penjual, 16 digit
        ->add(
            TaxInvoice::make(date: '2026-12-21', trxCode: '04')
                ->seller(idtku: '1091031210912281000000')      // ID TKU penjual, 22 digit
                ->buyer(tin: '1091031210912281', idtku: '1091031210912281000000', name: 'PT Contoh')
                ->item(name: 'Barang', unit: 'UM.0001', price: 15000, qty: 200, discount: 100000)
        )
        ->toXml();

    file_put_contents('ImporFK.xml', $xml);   // lalu impor lewat menu e-Faktur Coretax
} catch (ValidationException $e) {
    foreach ($e->getErrors() as $error) {
        echo $error, PHP_EOL;   // mis. "Faktur ke-3, barang ke-1: diskon (500000) melebihi harga × qty (300000)."
    }
}
```

Di Laravel, `use CoretaxXml\Laravel\Facades\Coretax;` (atau alias `Coretax`) dan panggil `Coretax::taxInvoices(...)` dengan cara yang sama. Tanpa melempar: `->validate()` mengembalikan daftar pesan error.

Yang dihitung otomatis dari harga, qty, dan diskon (rumus dari template Excel resmi DJP, v1.6.1):

| | Kode **04** (DPP Nilai Lain, non-mewah) | Kode lain |
|---|---|---|
| `TaxBase` (DPP) | harga × qty − diskon | sama |
| `OtherTaxBase` | 11/12 × `TaxBase` | = `TaxBase` |
| Tarif PPN (`VATRate`) | 12 (default) | 11 (default) |
| `VAT` | tarif × `OtherTaxBase` | sama |
| `STLG` (PPnBM) | tarif PPnBM × `OtherTaxBase` | sama |

Semua angka dibulatkan komersial (half-up) ke 2 desimal. Barang mewah: pakai kode **01** dan `vatRate: 12`; DPP-nya penuh. Library tidak bisa menentukan sendiri apakah suatu barang tergolong mewah. Bila sistem akuntansimu sudah punya angkanya, pasang dengan `GoodService::make(...)->withAmounts(...)` dan `TaxInvoice::addItem(...)`; angka itu dibandingkan dengan hasil hitung dan ditolak bila berbeda.

## Yang divalidasi

TIN penjual 16 digit (tanpa titik/strip); pembeli ber-NPWP/NIK (`TIN`) pakai `buyer()` dengan ID TKU 22 digit, sedangkan pembeli tanpa NPWP (`National ID`, `Passport`, `Other ID`) pakai `buyerWithoutTin()` (NPWP diisi 16 nol dan ID TKU `000000`, nomor dokumen wajib, aturan DJP); kode negara pembeli dicek terhadap referensi DJP (Indonesia = `IDN`), maksimal 1.000 faktur per file, tanggal `YYYY-MM-DD`, kode transaksi 2 digit, ID TKU 22 digit, TIN pembeli 16 digit untuk dokumen `TIN`, minimal satu barang/jasa dengan nama terisi dan satuan berformat `UM.nnnn`, `TaxInvoiceOpt` = `Normal`, `Opt` barang/jasa `A` atau `B`, harga dan qty positif, harga/qty/diskon/tarif PPnBM maksimal 2 desimal, diskon tidak melebihi harga × qty, tarif PPN tepat 0, 11, atau 12 (nilai seperti 12.001 ditolak; kode 04 wajib 12), dan karakter kontrol, U+FFFE/U+FFFF, atau UTF-8 rusak di semua field teks. Angka manual dari `withAmounts()` harus sama persis dengan hasil hitung untuk kode 01, 04, dan 09; untuk kode lain PPN dan PPnBM boleh diisi nilai lain (aturan DJP), tetap maksimal 2 desimal.

## Contoh hasil XML

Folder [`examples/`](examples/) berisi XML yang benar-benar dihasilkan library ini, dengan data **dummy** (NPWP contoh dari DJP, bukan milik siapa pun; jangan diimpor ke Coretax apa adanya):

- [`faktur-kode-04.xml`](examples/faktur-kode-04.xml): satu faktur kode 04 (DPP Nilai Lain) dengan dua baris, barang dan jasa.
- [`faktur-pembeli-paspor.xml`](examples/faktur-pembeli-paspor.xml): pembeli asing tanpa NPWP (`buyerWithoutTin()`).

Cuplikan dari baris pertama `faktur-kode-04.xml` (harga 12.000.000 × 10):

```xml
<GoodService>
    <Opt>A</Opt>
    <Code>000000</Code>
    <Name>Barang ABC</Name>
    <Unit>UM.0002</Unit>
    <Price>12000000</Price>
    <Qty>10</Qty>
    <TotalDiscount>0</TotalDiscount>
    <TaxBase>120000000</TaxBase>
    <OtherTaxBase>110000000</OtherTaxBase>
    <VATRate>12</VATRate>
    <VAT>13200000</VAT>
    <STLGRate>0</STLGRate>
    <STLG>0</STLG>
</GoodService>
```

Sumber kodenya ada di [`examples/examples.php`](examples/examples.php); buat ulang dengan `php examples/generate.php`. Sebuah tes memastikan file contoh selalu sama dengan hasil library saat ini.

## Memperbarui library

Aturan pajak dan template DJP berubah, dan versi lama bisa menghasilkan XML yang ditolak Coretax atau angka yang salah. Library ini tidak bisa (dan tidak akan) memaksa kamu update, karena tidak terhubung ke internet. Yang bisa dilakukan:

- **Baca [CHANGELOG](CHANGELOG.md) sebelum update.** Selama masih `0.x`, naik minor (mis. 0.2 ke 0.3) bisa tidak kompatibel. `^0.2` otomatis mendapat perbaikan 0.2.x lewat `composer update`, tapi tidak melompat ke 0.3.
- **Biarkan bot yang mengingatkan.** Di repo aplikasimu, `.github/dependabot.yml` ini membuat pull request tiap ada versi baru:

  ```yaml
  version: 2
  updates:
    - package-ecosystem: "composer"
      directory: "/"
      schedule:
        interval: "weekly"
      allow:
        - dependency-name: "aldyimam03/coretax-xml"
  ```

- **Lihat versi aturan yang dipakai**, misalnya di halaman admin aplikasimu:

  ```php
  use CoretaxXml\Coretax;

  echo Coretax::TEMPLATE_VERSION;        // template DJP yang jadi dasar
  echo Coretax::RULES_REVIEWED;          // tanggal terakhir aturannya ditinjau

  if (Coretax::rulesReviewAgeDays() > 180) {
      // tampilkan pengingat: "periksa apakah ada versi coretax-xml yang lebih baru"
  }
  ```

  `rulesReviewAgeDays()` hanya menghitung dari tanggal di dalam library. Ia tidak mengecek versi terbaru dan tidak memblokir apa pun.
- **Gagal keras, bukan diam-diam.** Nilai di luar aturan yang dikenal (misalnya tarif PPN selain 0, 11, 12) ditolak Validator dengan pesan jelas, jadi perubahan aturan DJP biasanya muncul sebagai error, bukan faktur yang salah.

## Keamanan dan pesan error

- XML ditulis lewat `XMLWriter` bawaan PHP (karakter `& < > "` di-escape otomatis); karakter kontrol XML (termasuk U+0080 sampai U+009F) dan UTF-8 rusak ditolak.
- Pesan error hanya memuat ASCII tercetak dan dipotong 40 karakter per nilai, jadi aman untuk log. Nilai identitas (NPWP, ID TKU) **tidak** disamarkan: pesan itu untuk developer yang memperbaiki datanya. Kalau pesan ditampilkan di halaman web, tetap lewatkan `htmlspecialchars()`.
- Batas yang diterapkan: 1.000 faktur per file, tahun faktur minimal 1900, angka maksimal 20 digit bulat dan 2 desimal. Tidak ada batas jumlah barang per faktur atau panjang teks, karena DJP tidak menyebutkan batas itu di template yang kami baca.

## Belum didukung (v0.1)

- **Kode transaksi 02, 03, 05, 06, 08**: dihitung dengan DPP = harga (tanpa 11/12). Untuk besaran tertentu (05) atau DPP lain, hitung sendiri dan pasang lewat `withAmounts()`.
- Retur faktur, faktur pengganti (`TaxInvoiceOpt` selain `Normal`), faktur masukan, bukti potong, dan SPT.
- Daftar kode transaksi dan kode fasilitas yang sah (sementara hanya dicek formatnya).
- Pembulatan mengikuti "pembulatan komersial, maks 2 desimal" dari DJP, tapi belum diverifikasi dengan impor nyata ke Coretax (apakah PPN dihitung dari DPP Nilai Lain yang sudah dibulatkan).

## Template DJP berubah

Template XML dan converter DJP sering diperbarui. Kalau impormu ditolak atau DJP merilis template baru, buka issue dengan contoh XML yang valid dari DJP.

## Lisensi

MIT.
