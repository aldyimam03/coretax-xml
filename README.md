# coretax-xml

Library PHP untuk membuat file XML **impor Faktur Pajak Keluaran Coretax** dari data faktur. Angka pajak (DPP, PPN, PPnBM) dihitung dan divalidasi sebelum XML ditulis, jadi kesalahan ketahuan sebelum file diunggah.

> **Status: v0.x, belum diuji dengan impor nyata ke Coretax.** Strukturnya mengikuti contoh resmi DJP (`Sample Faktur PK Template v.1.4`, diperbarui 1/03/2025) dan diuji terhadap contoh itu. DJP tidak mempublikasikan XSD. **Selalu periksa hasilnya sebelum mengunggah ke Coretax**: kamu yang bertanggung jawab atas isi faktur.

## Pasang

```bash
composer require aldyimam03/coretax-xml
```

Butuh PHP 8.2+, `ext-bcmath`, dan `ext-xmlwriter`. Tidak ada dependensi lain. Laravel 11 dan 12 dikenali otomatis (facade `Coretax`), tapi Laravel tidak wajib.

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

Yang dihitung otomatis dari harga, qty, dan diskon: `TaxBase`, `OtherTaxBase`, `VAT`, dan `STLG` (PPnBM). Bila sistem akuntansimu sudah punya angkanya, pasang dengan `GoodService::make(...)->withAmounts(...)` dan `TaxInvoice::addItem(...)`; angka itu dibandingkan dengan hasil hitung dan ditolak bila berbeda.

## Yang divalidasi

TIN penjual 16 digit (tanpa titik/strip), maksimal 1.000 faktur per file, tanggal `YYYY-MM-DD`, kode transaksi 2 digit, ID TKU 22 digit, TIN pembeli 16 digit untuk dokumen `TIN`, minimal satu barang/jasa, `TaxInvoiceOpt` = `Normal`, `Opt` barang/jasa `A` atau `B`, harga dan qty positif, harga/qty/diskon/tarif PPnBM maksimal 2 desimal, diskon tidak melebihi harga × qty, tarif PPN tepat 0 atau 11 (nilai seperti 12.001 ditolak), dan karakter kontrol, U+FFFE/U+FFFF, atau UTF-8 rusak di semua field teks. Angka manual dari `withAmounts()` harus sama persis dengan hasil hitung.

## Belum didukung (v0.1)

- **DPP Nilai Lain dan tarif PPN 12**: belum ada contoh resmi DJP untuk strukturnya. Tarif 12 dilaporkan sebagai error "belum didukung", bukan dihitung diam-diam.
- Retur faktur, faktur pengganti (`TaxInvoiceOpt` selain `Normal`), faktur masukan, bukti potong, dan SPT.
- Daftar kode transaksi dan kode fasilitas yang sah (sementara hanya dicek formatnya).
- Pembulatan: sementara half-up ke 2 desimal; belum diverifikasi dengan impor nyata.

## Template DJP berubah

Template XML dan converter DJP sering diperbarui. Kalau impormu ditolak atau DJP merilis template baru, buka issue dengan contoh XML yang valid dari DJP.

## Lisensi

MIT.
