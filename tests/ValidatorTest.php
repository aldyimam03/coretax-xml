<?php

declare(strict_types=1);

namespace CoretaxXml\Tests;

use CoretaxXml\GoodService;
use CoretaxXml\TaxInvoice;
use CoretaxXml\ValidationException;
use CoretaxXml\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    private const TIN = '1091031210912281';
    private const IDTKU = '1091031210912281000000';

    private function invoice(string $date = '2026-12-21', string $trx = '04'): TaxInvoice
    {
        return TaxInvoice::make(date: $date, trxCode: $trx)
            ->seller(self::IDTKU)
            ->buyer(tin: self::TIN, idtku: self::IDTKU, name: 'PT Contoh')
            ->item(name: 'Barang', unit: 'UM.0001', price: 15000, qty: 200, discount: 100000);
    }

    public function test_faktur_valid_tanpa_error(): void
    {
        $this->assertSame([], Validator::validate(self::TIN, [$this->invoice()]));
    }

    /** @return list<TaxInvoice> n objek berbeda (objek yang sama dua kali dilaporkan sebagai error). */
    private function invoices(int $n): array
    {
        return array_map(fn (): TaxInvoice => $this->invoice(), range(1, $n));
    }

    public function test_diskon_melebihi_harga_kali_qty(): void
    {
        $bad = TaxInvoice::make(date: '2026-12-21', trxCode: '04')
            ->seller(self::IDTKU)
            ->buyer(tin: self::TIN, idtku: self::IDTKU)
            ->item(name: 'Barang', unit: 'UM.0001', price: 300000, qty: 1, discount: 500000);

        $errors = Validator::validate(self::TIN, [$this->invoice(), $this->invoice(), $bad]);

        $this->assertSame(['Faktur ke-3, barang ke-1: diskon (500000) melebihi harga × qty (300000).'], $errors);
    }

    public function test_npwp_berpemisah_ditolak_dengan_petunjuk(): void
    {
        $errors = Validator::validate('09.123.456.7-891.000', [$this->invoice()]);

        $this->assertCount(1, $errors);
        $this->assertStringContainsString('tulis 16 digit tanpa pemisah', $errors[0]);
    }

    public function test_batas_seribu_faktur(): void
    {
        $this->assertSame([], Validator::validate(self::TIN, $this->invoices(1000)));

        $errors = Validator::validate(self::TIN, $this->invoices(1001));

        $this->assertCount(1, $errors);
        $this->assertStringContainsString('1001', $errors[0]);
    }

    public function test_tanpa_faktur_atau_tanpa_barang_ditolak(): void
    {
        $this->assertCount(1, Validator::validate(self::TIN, []));

        $kosong = TaxInvoice::make(date: '2026-12-21', trxCode: '04')
            ->seller(self::IDTKU)
            ->buyer(tin: self::TIN, idtku: self::IDTKU);

        $this->assertSame(['Faktur ke-1: tidak ada barang/jasa.'], Validator::validate(self::TIN, [$kosong]));
    }

    public function test_karakter_kontrol_ditolak_tetapi_simbol_xml_boleh(): void
    {
        $ok = TaxInvoice::make(date: '2026-12-21', trxCode: '04')
            ->seller(self::IDTKU)
            ->buyer(tin: self::TIN, idtku: self::IDTKU, name: 'A & B <C> "D"')
            ->item(name: 'Kopi & Teh <paket>', unit: 'UM.0001', price: 1000, qty: 1);
        $this->assertSame([], Validator::validate(self::TIN, [$ok]));

        $bad = TaxInvoice::make(date: '2026-12-21', trxCode: '04')
            ->seller(self::IDTKU)
            ->buyer(tin: self::TIN, idtku: self::IDTKU, name: "Nama\x01Buruk")
            ->item(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1);
        $errors = Validator::validate(self::TIN, [$bad]);

        $this->assertCount(1, $errors);
        $this->assertStringContainsString('karakter kontrol', $errors[0]);
    }

    public function test_angka_manual_harus_sama_dengan_hasil_hitung(): void
    {
        $g = GoodService::make(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1);
        $cocok = $this->invoiceWith($g->withAmounts(taxBase: '1000', otherTaxBase: '1000', vat: '110', stlg: '0'));
        $salah = $this->invoiceWith($g->withAmounts(taxBase: '1000', otherTaxBase: '1000', vat: '111', stlg: '0'));

        $this->assertSame([], Validator::validate(self::TIN, [$cocok]));
        $this->assertSame(
            ['Faktur ke-1, barang ke-1: angka manual VAT (111) tidak sama dengan hasil hitung (110).'],
            Validator::validate(self::TIN, [$salah]),
        );
    }

    public function test_tarif_12_didukung_untuk_kode_04_dan_01(): void
    {
        $mk = fn (string $trx): TaxInvoice => TaxInvoice::make(date: '2026-12-21', trxCode: $trx)
            ->seller(self::IDTKU)
            ->buyer(tin: self::TIN, idtku: self::IDTKU)
            ->item(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1, vatRate: 12);

        $this->assertSame([], Validator::validate(self::TIN, [$mk('04')]));
        $this->assertSame([], Validator::validate(self::TIN, [$mk('01')]));
    }

    public function test_kode_04_dengan_tarif_selain_12_ditolak(): void
    {
        $inv = TaxInvoice::make(date: '2026-12-21', trxCode: '04')
            ->seller(self::IDTKU)
            ->buyer(tin: self::TIN, idtku: self::IDTKU)
            ->item(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1, vatRate: 11);

        $errors = Validator::validate(self::TIN, [$inv]);

        $this->assertCount(1, $errors);
        $this->assertStringContainsString('kode transaksi 04', $errors[0]);
    }

    public function test_angka_manual_kode_lain_tidak_dibandingkan_tapi_maksimal_dua_desimal(): void
    {
        $g = GoodService::make(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1)
            ->withAmounts(taxBase: '1000', otherTaxBase: '1000', vat: '999', stlg: '0');

        // kode 07: PPN boleh diisi nilai lain (DJP, sheet Keterangan)
        $this->assertSame([], Validator::validate(self::TIN, [$this->invoiceWith($g, '07')]));
        // kode 01/04/09: harus sama dengan rumus
        $this->assertCount(1, Validator::validate(self::TIN, [$this->invoiceWith($g, '01')]));

        $tigaDesimal = GoodService::make(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1)
            ->withAmounts(taxBase: '1000', otherTaxBase: '1000', vat: '110.001', stlg: '0');
        $this->assertStringContainsString('maksimal 2 desimal', implode("\n", Validator::validate(self::TIN, [$this->invoiceWith($tigaDesimal, '07')])));
    }

    public function test_tanggal_trxcode_dan_idtku_tidak_valid(): void
    {
        $inv = TaxInvoice::make(date: '2026-02-30', trxCode: '7')
            ->seller('123')
            ->buyer(tin: '12345', idtku: '456')
            ->item(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1);

        $this->assertCount(5, Validator::validate(self::TIN, [$inv]));
    }

    private function nonTin(string $tin = '0000000000000000', string $idtku = '000000', string $doc = 'Passport', string $no = 'A1234567', string $country = 'SGP'): TaxInvoice
    {
        return TaxInvoice::make(date: '2026-12-21', trxCode: '04')
            ->seller(self::IDTKU)
            ->buyer(tin: $tin, idtku: $idtku, document: $doc, country: $country, documentNumber: $no, name: 'John Tan')
            ->item(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1);
    }

    public function test_pembeli_non_tin_valid_dengan_nol_sesuai_aturan_djp(): void
    {
        $this->assertSame([], Validator::validate(self::TIN, [$this->nonTin()]));
        $this->assertSame([], Validator::validate(self::TIN, [$this->nonTin(doc: 'National ID')]));
        $this->assertSame([], Validator::validate(self::TIN, [$this->nonTin(doc: 'Other ID')]));
    }

    public function test_pembeli_non_tin_aturan_nol_dan_nomor_dokumen(): void
    {
        $tinTidakNol = implode("\n", Validator::validate(self::TIN, [$this->nonTin(tin: self::TIN)]));
        $idtku22 = implode("\n", Validator::validate(self::TIN, [$this->nonTin(idtku: self::IDTKU)]));
        $tanpaNomor = implode("\n", Validator::validate(self::TIN, [$this->nonTin(no: '')]));

        $this->assertStringContainsString('0000000000000000', $tinTidakNol);
        $this->assertStringContainsString('000000', $idtku22);
        $this->assertStringContainsString('nomor dokumen pembeli', $tanpaNomor);
    }

    public function test_jenis_id_pembeli_dan_kode_negara_divalidasi_terhadap_referensi_djp(): void
    {
        $ktp = implode("\n", Validator::validate(self::TIN, [$this->nonTin(doc: 'KTP')]));
        $negara = implode("\n", Validator::validate(self::TIN, [$this->nonTin(country: 'XXX')]));

        $this->assertStringContainsString('jenis ID pembeli', $ktp);
        $this->assertStringContainsString('kode negara', $negara);
        // IND (India) dan IDN (Indonesia) sama-sama kode sah di referensi DJP
        $this->assertSame([], Validator::validate(self::TIN, [$this->nonTin(country: 'IND')]));
        $this->assertSame([], Validator::validate(self::TIN, [$this->nonTin(country: 'IDN')]));
    }

    public function test_pembeli_ber_tin_tetap_wajib_16_dan_22_digit(): void
    {
        $inv = TaxInvoice::make(date: '2026-12-21', trxCode: '04')
            ->seller(self::IDTKU)
            ->buyer(tin: self::TIN, idtku: '000000')
            ->item(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1);

        $this->assertStringContainsString('22 digit', implode("\n", Validator::validate(self::TIN, [$inv])));
    }

    public function test_nominal_manual_negatif_ditolak_untuk_semua_kode(): void
    {
        $g = fn (string $tb, string $vat): GoodService => GoodService::make(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1)
            ->withAmounts(taxBase: $tb, otherTaxBase: '1000', vat: $vat, stlg: '0');

        $vatNegatif = implode("\n", Validator::validate(self::TIN, [$this->invoiceWith($g('1000', '-500'), '07')]));
        $dppNegatif = implode("\n", Validator::validate(self::TIN, [$this->invoiceWith($g('-1000', '110'), '07')]));

        $this->assertStringContainsString('negatif', $vatNegatif);
        $this->assertStringContainsString('negatif', $dppNegatif);
    }

    public function test_pesan_error_tidak_memuat_karakter_kontrol_dan_dipotong(): void
    {
        $inv = TaxInvoice::make(date: "2026-12-21\r\nFAKE", trxCode: '04')
            ->seller(self::IDTKU)
            ->buyer(tin: "1234\r\nFAKE LOG LINE", idtku: self::IDTKU, country: str_repeat('X', 5000))
            ->item(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1);

        $errors = Validator::validate("9\x01", [$inv]);

        $this->assertGreaterThanOrEqual(3, count($errors));
        foreach ($errors as $pesan) {
            $this->assertSame(0, preg_match('/[^\x20-\x7E]/', $pesan), $pesan);
            $this->assertLessThan(300, strlen($pesan));
        }
    }

    public function test_tahun_tidak_masuk_akal_ditolak(): void
    {
        $this->assertSame([], Validator::validate(self::TIN, [$this->invoice(date: '2026-12-21')]));
        $this->assertCount(1, Validator::validate(self::TIN, [$this->invoice(date: '0000-01-01')]));
        $this->assertCount(1, Validator::validate(self::TIN, [$this->invoice(date: '1899-12-31')]));
    }

    public function test_karakter_kontrol_c1_ditolak(): void
    {
        $inv = TaxInvoice::make(date: '2026-12-21', trxCode: '04')
            ->seller(self::IDTKU)
            ->buyer(tin: self::TIN, idtku: self::IDTKU, name: "A\u{0085}B")
            ->item(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1);

        $this->assertStringContainsString('karakter kontrol', implode("\n", Validator::validate(self::TIN, [$inv])));
    }

    public function test_custom_doc_month_year_dan_email_diperiksa_formatnya(): void
    {
        $mk = fn (string $bulanTahun, string $email): TaxInvoice => TaxInvoice::make(date: '2026-12-21', trxCode: '04', customDocMonthYear: $bulanTahun)
            ->seller(self::IDTKU)
            ->buyer(tin: self::TIN, idtku: self::IDTKU, email: $email)
            ->item(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1);

        $this->assertSame([], Validator::validate(self::TIN, [$mk('122024', 'a@b.co')]));
        $this->assertSame([], Validator::validate(self::TIN, [$mk('', '')]));
        $this->assertStringContainsString('CustomDocMonthYear', implode("\n", Validator::validate(self::TIN, [$mk('abc', '')])));
        $this->assertStringContainsString('CustomDocMonthYear', implode("\n", Validator::validate(self::TIN, [$mk('132024', '')])));
        $this->assertStringContainsString('BuyerEmail', implode("\n", Validator::validate(self::TIN, [$mk('', 'bukan email')])));
    }

    public function test_nomor_dokumen_pembeli_spasi_saja_dianggap_kosong(): void
    {
        $this->assertStringContainsString('nomor dokumen pembeli', implode("\n", Validator::validate(self::TIN, [$this->nonTin(no: '   ')])));
    }

    public function test_kunci_items_non_integer_tidak_memicu_typeerror(): void
    {
        $inv = $this->invoice();
        $inv->items = ['abc' => $inv->items[0], 'x' => new \stdClass()];

        $this->assertSame(['Faktur ke-1, barang ke-2: bukan objek GoodService.'], Validator::validate(self::TIN, [$inv]));
    }

    public function test_nama_dan_satuan_barang_wajib_dan_satuan_berformat_um(): void
    {
        $mk = fn (string $nama, string $satuan): TaxInvoice => TaxInvoice::make(date: '2026-12-21', trxCode: '04')
            ->seller(self::IDTKU)
            ->buyer(tin: self::TIN, idtku: self::IDTKU)
            ->item(name: $nama, unit: $satuan, price: 1000, qty: 1);

        $this->assertSame([], Validator::validate(self::TIN, [$mk('Barang', 'UM.0021')]));
        $this->assertStringContainsString('nama barang', implode("\n", Validator::validate(self::TIN, [$mk('', 'UM.0001')])));
        $this->assertStringContainsString('nama barang', implode("\n", Validator::validate(self::TIN, [$mk('   ', 'UM.0001')])));
        $this->assertStringContainsString('satuan', implode("\n", Validator::validate(self::TIN, [$mk('Barang', '')])));
        $this->assertStringContainsString('satuan', implode("\n", Validator::validate(self::TIN, [$mk('Barang', 'kg')])));
    }

    public function test_bruto_melebihi_dua_puluh_digit_ditolak(): void
    {
        $mk = fn (string $harga, int $qty): TaxInvoice => TaxInvoice::make(date: '2026-12-21', trxCode: '07')
            ->seller(self::IDTKU)
            ->buyer(tin: self::TIN, idtku: self::IDTKU)
            ->item(name: 'Barang', unit: 'UM.0001', price: $harga, qty: $qty);

        $this->assertSame([], Validator::validate(self::TIN, [$mk(str_repeat('9', 19), 1)]));
        $this->assertStringContainsString('melebihi', implode("\n", Validator::validate(self::TIN, [$mk(str_repeat('9', 20), 10)])));
    }

    public function test_tahun_custom_doc_month_year_wajar(): void
    {
        $mk = fn (string $bulanTahun): TaxInvoice => TaxInvoice::make(date: '2026-12-21', trxCode: '04', customDocMonthYear: $bulanTahun)
            ->seller(self::IDTKU)
            ->buyer(tin: self::TIN, idtku: self::IDTKU)
            ->item(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1);

        foreach (['122026', '121900', '012100'] as $ok) {
            $this->assertSame([], Validator::validate(self::TIN, [$mk($ok)]), $ok);
        }
        foreach (['120000', '121899', '121000'] as $buruk) {
            $this->assertStringContainsString('CustomDocMonthYear', implode("\n", Validator::validate(self::TIN, [$mk($buruk)])), $buruk);
        }
    }

    public function test_email_wajib_berdomain_dan_satu_alamat(): void
    {
        $mk = fn (string $email): TaxInvoice => TaxInvoice::make(date: '2026-12-21', trxCode: '04')
            ->seller(self::IDTKU)
            ->buyer(tin: self::TIN, idtku: self::IDTKU, email: $email)
            ->item(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1);

        foreach (['a@b.co', 'nama.baru+tag@sub.contoh.id'] as $ok) {
            $this->assertSame([], Validator::validate(self::TIN, [$mk($ok)]), $ok);
        }
        foreach (['a@b', 'a@b.co,c@d.co', 'a@b.co;c@d.co', 'a b@c.co', '@b.co', 'a@.co'] as $buruk) {
            $this->assertStringContainsString('BuyerEmail', implode("\n", Validator::validate(self::TIN, [$mk($buruk)])), $buruk);
        }
    }

    public function test_spasi_unicode_saja_dianggap_kosong(): void
    {
        $nbsp = "\u{00A0}\u{3000}\u{200B}";
        $mk = fn (string $nama): TaxInvoice => TaxInvoice::make(date: '2026-12-21', trxCode: '04')
            ->seller(self::IDTKU)
            ->buyer(tin: self::TIN, idtku: self::IDTKU)
            ->item(name: $nama, unit: 'UM.0001', price: 1000, qty: 1);

        $this->assertStringContainsString('nama barang', implode("\n", Validator::validate(self::TIN, [$mk($nbsp)])));
        $this->assertStringContainsString('nomor dokumen pembeli', implode("\n", Validator::validate(self::TIN, [$this->nonTin(no: $nbsp)])));
        $this->assertSame([], Validator::validate(self::TIN, [$mk('Kopi Ö')]));
    }

    public function test_validationexception_membawa_daftar_error(): void
    {
        $e = new ValidationException(['a', 'b']);

        $this->assertSame(['a', 'b'], $e->getErrors());
        $this->assertStringContainsString('2 error', $e->getMessage());
    }

    /** @return array<string, array{string}> */
    public static function tarifTidakEksak(): array
    {
        return ['12.001' => ['12.001'], '11.004' => ['11.004'], '0.004' => ['0.004']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('tarifTidakEksak')]
    public function test_tarif_ppn_dibandingkan_nilai_eksak_bukan_hasil_pembulatan(string $rate): void
    {
        $inv = TaxInvoice::make(date: '2026-12-21', trxCode: '04')
            ->seller(self::IDTKU)
            ->buyer(tin: self::TIN, idtku: self::IDTKU)
            ->item(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1, vatRate: $rate);

        $errors = Validator::validate(self::TIN, [$inv]);

        $this->assertNotSame([], $errors);
        $this->assertMatchesRegularExpression('/tidak didukung|belum didukung/', $errors[0]);
    }

    /** @return array<string, array{array<string, string|int>}> */
    public static function lebihDariDuaDesimal(): array
    {
        return [
            'harga 0.125' => [['price' => '0.125', 'qty' => 8]],
            'harga 0.004' => [['price' => '0.004', 'qty' => 1]],
            'qty 1.005' => [['price' => 1000, 'qty' => '1.005']],
            'diskon 0.005' => [['price' => 1000, 'qty' => 1, 'discount' => '0.005']],
            'tarif PPnBM 20.005' => [['price' => 1000, 'qty' => 1, 'stlgRate' => '20.005']],
        ];
    }

    /** @param array<string, string|int> $args */
    #[\PHPUnit\Framework\Attributes\DataProvider('lebihDariDuaDesimal')]
    public function test_angka_lebih_dari_dua_desimal_ditolak(array $args): void
    {
        $inv = TaxInvoice::make(date: '2026-12-21', trxCode: '04')
            ->seller(self::IDTKU)
            ->buyer(tin: self::TIN, idtku: self::IDTKU)
            ->item(...['name' => 'Barang', 'unit' => 'UM.0001', ...$args]);

        $errors = Validator::validate(self::TIN, [$inv]);

        $this->assertNotSame([], $errors);
        $this->assertStringContainsString('maksimal 2 desimal', implode("\n", $errors));
    }

    public function test_karakter_kontrol_di_semua_field_yang_ditulis(): void
    {
        $base = fn (string $opt = 'Normal', string $country = 'IND', string $itemOpt = 'A'): TaxInvoice => TaxInvoice::make(date: '2026-12-21', trxCode: '04', opt: $opt)
            ->seller(self::IDTKU)
            ->buyer(tin: self::TIN, idtku: self::IDTKU, country: $country)
            ->item(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1, opt: $itemOpt);

        foreach ([$base(opt: "Nor\x01mal"), $base(country: "I\x01ND"), $base(itemOpt: "A\x01")] as $inv) {
            $errors = Validator::validate(self::TIN, [$inv]);
            $this->assertNotSame([], $errors);
            $this->assertStringContainsString('karakter kontrol', implode("\n", $errors));
        }
    }

    public function test_newline_di_akhir_id_tidak_lolos(): void
    {
        $this->assertNotSame([], Validator::validate(self::TIN . "\n", [$this->invoice()]));

        $inv = TaxInvoice::make(date: '2026-12-21', trxCode: "04\n")
            ->seller(self::IDTKU . "\n")
            ->buyer(tin: self::TIN . "\n", idtku: self::IDTKU . "\n")
            ->item(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1);

        $this->assertCount(4, Validator::validate(self::TIN, [$inv]));
    }

    public function test_angka_manual_dengan_selisih_sekecil_apa_pun_ditolak(): void
    {
        $g = GoodService::make(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1)
            ->withAmounts(taxBase: '1000', otherTaxBase: '1000', vat: '110.004', stlg: '0');

        $errors = Validator::validate(self::TIN, [$this->invoiceWith($g)]);

        $this->assertCount(1, $errors);
        $this->assertStringContainsString('angka manual VAT', $errors[0]);
    }

    public function test_item_bukan_goodservice_dilaporkan_bukan_typeerror(): void
    {
        $inv = $this->invoice();
        $inv->items[] = new \stdClass();

        $errors = Validator::validate(self::TIN, [$inv]);

        $this->assertSame(['Faktur ke-1, barang ke-2: bukan objek GoodService.'], $errors);
    }

    public function test_objek_faktur_yang_sama_ditambahkan_dua_kali_dilaporkan(): void
    {
        $inv = $this->invoice();

        $errors = Validator::validate(self::TIN, [$inv, $inv]);

        $this->assertSame(['Faktur ke-2: objek faktur yang sama sudah ditambahkan sebagai faktur ke-1.'], $errors);
    }

    public function test_u_fffe_ditolak_dan_utf8_rusak_dilaporkan_sebagai_utf8(): void
    {
        $mk = fn (string $name): TaxInvoice => TaxInvoice::make(date: '2026-12-21', trxCode: '04')
            ->seller(self::IDTKU)
            ->buyer(tin: self::TIN, idtku: self::IDTKU, name: $name)
            ->item(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1);

        $fffe = Validator::validate(self::TIN, [$mk("A\u{FFFE}B")]);
        $rusak = Validator::validate(self::TIN, [$mk("A\xC3\x28B")]);

        $this->assertStringContainsString('karakter kontrol', implode("\n", $fffe));
        $this->assertStringContainsString('UTF-8', implode("\n", $rusak));
        $this->assertStringNotContainsString('karakter kontrol', implode("\n", $rusak));
    }

    public function test_opt_barang_jasa_dan_opt_faktur_divalidasi(): void
    {
        $item = fn (string $opt): TaxInvoice => TaxInvoice::make(date: '2026-12-21', trxCode: '04')
            ->seller(self::IDTKU)
            ->buyer(tin: self::TIN, idtku: self::IDTKU)
            ->item(name: 'Jasa', unit: 'UM.0033', price: 1000, qty: 1, opt: $opt);

        $this->assertSame([], Validator::validate(self::TIN, [$item('B')]));
        $this->assertStringContainsString('opt', implode("\n", Validator::validate(self::TIN, [$item('Z')])));

        $lain = TaxInvoice::make(date: '2026-12-21', trxCode: '04', opt: 'Lain')
            ->seller(self::IDTKU)
            ->buyer(tin: self::TIN, idtku: self::IDTKU)
            ->item(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1);
        $this->assertStringContainsString('TaxInvoiceOpt', implode("\n", Validator::validate(self::TIN, [$lain])));
    }

    public function test_goodservice_tidak_bisa_diubah_dari_luar(): void
    {
        $g = GoodService::make(name: 'Barang', unit: 'UM.0001', price: 1000, qty: 1);
        $dengan = $g->withAmounts(taxBase: '1000', otherTaxBase: '1000', vat: '110', stlg: '0');

        $this->assertNull($g->manual);
        $this->assertNotNull($dengan->manual);

        $this->expectException(\Error::class);
        $dengan->manual = null; // @phpstan-ignore-line
    }

    private function invoiceWith(GoodService $g, string $trx = '01'): TaxInvoice
    {
        return TaxInvoice::make(date: '2026-12-21', trxCode: $trx)
            ->seller(self::IDTKU)
            ->buyer(tin: self::TIN, idtku: self::IDTKU)
            ->addItem($g);
    }
}
