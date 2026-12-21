# Library Coretax XML Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Library PHP yang membuat file XML impor Faktur Pajak Keluaran Coretax dari data faktur, dengan angka pajak dihitung dan divalidasi sebelum XML ditulis.

**Architecture:** Inti PHP murni di `src/` (value object, `Decimal`, `Calculator`, `Validator`, `XmlWriter`), tanpa referensi Laravel. Adapter Laravel tipis di `src/Laravel/` (service provider dan facade). Satu repo.

**Tech Stack:** PHP 8.2+, `ext-bcmath`, `ext-xmlwriter`, PHPUnit 11, Orchestra Testbench (hanya dev, untuk adapter).

**Spec:** `docs/superpowers/specs/2026-12-21-coretax-xml-design.md`

## Global Constraints

- PHP `^8.2`; adapter untuk Laravel 11 dan 12.
- Tanpa dependensi runtime selain `ext-bcmath` dan `ext-xmlwriter`. Uang tidak pernah `float`.
- XML ditulis dengan `XMLWriter` bawaan; elemen kosong ditulis self-closing (`<RefDesc/>`) seperti contoh DJP.
- Maksimal 1.000 faktur per file. `TIN` 16 digit. `SellerIDTKU` dan `BuyerIDTKU` 22 digit.
- Pesan error berbahasa Indonesia, menyebut faktur ke-N dan barang ke-M.
- Lisensi MIT. Namespace `CoretaxXml`, paket `aldyimam03/coretax-xml` (pilihan rencana ini; ganti sebelum rilis bila perlu).
- Commit message diakhiri `Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>`.

## Review Focus

- Diskon lebih besar dari harga × qty → error, bukan `TaxBase` negatif.
- Nama/alamat berisi `& < > "` dan karakter kontrol → XML tetap valid (escape benar) atau ditolak jelas.
- Harga/qty desimal (`0.10` × `3`) → hasil tepat, tanpa selisih float.
- Tepat 1.000 faktur lolos, 1.001 ditolak.
- Faktur tanpa barang, atau bulk tanpa faktur → error. NPWP berformat titik/strip (`09.123.456.7-891.000`) → ditolak dengan petunjuk "tulis 16 digit tanpa pemisah".

## Poin terbuka dari spec (diputuskan di rencana ini)

- **Pembulatan:** sementara half-up ke 2 desimal, satu konstanta `Calculator::ROUND_SCALE`. Verifikasi dengan impor nyata ke Coretax sebelum rilis 1.0.
- **Format angka di XML:** bulat ditulis tanpa desimal (`2900000`, sesuai contoh), pecahan ditulis hingga 2 desimal tanpa nol di belakang.
- **DPP Nilai Lain (11/12, tarif 12):** belum ada contoh resmi. v1 hanya mendukung `OtherTaxBase = TaxBase`; tarif lain dari itu memicu `UnsupportedTaxMode`. Dibuka lagi setelah dokumentasi DJP terkonfirmasi.
- **`TrxCode`:** sementara cukup `^\d{2}$`; daftar sah menyusul.

---

### Task 1: Scaffold proyek

**Files:**
- Create: `composer.json`, `phpunit.xml`, `.gitignore`, `LICENSE`, `tests/SmokeTest.php`
- Create: `tests/fixtures/sample-faktur-pk-v1.4.xml` (salin dari `Sample Faktur PK Template v.1.4.xml` hasil unduhan DJP)
- Copy: dua dokumen `docs/superpowers/specs/` dan `plans/` ke repo baru

**Interfaces:** Produces: autoload PSR-4 `CoretaxXml\` → `src/`, `CoretaxXml\Tests\` → `tests/`.

- [ ] **Step 1:** Minta pengguna memilih folder untuk repo baru (`request_directory`), lalu `change_directory` ke sana, `git init`, branch `main`.
- [ ] **Step 2:** Tulis `composer.json` (nama, require, require-dev `phpunit/phpunit ^11` dan `orchestra/testbench ^9.0|^10.0`, autoload) dan `phpunit.xml` (suite `tests/`).
- [ ] **Step 3:** Tes yang gagal dulu: `SmokeTest::test_fixture_djp_ada` menegaskan `file_exists` fixture dan `extension_loaded('bcmath')`. Jalankan `vendor/bin/phpunit` → Expected: FAIL (fixture belum disalin).
- [ ] **Step 4:** Salin fixture dan dokumen; `composer install`. Jalankan `vendor/bin/phpunit` → Expected: PASS.
- [ ] **Step 5:** Commit `scaffold proyek, fixture contoh DJP`.

### Task 2: `Decimal`

**Files:** Create `src/Decimal.php`; Test `tests/DecimalTest.php`

**Interfaces:** Produces `final class CoretaxXml\Decimal` dengan `static of(string|int $v): self` (lempar `InvalidArgumentException` bila bukan angka), `add/sub/mul/div(self): self`, `percentOf(self $base): self` (`$this`% dari `$base`), `round(int $scale = 2): self` (half away from zero), `compare(self): int`, `isNegative(): bool`, `toXml(): string`.

- [ ] **Step 1:** Tulis tes dulu:
  - `of('0.10')->mul(of(3))->toXml() === '0.3'`
  - `of(15000)->mul(of(200))->sub(of(100000))->toXml() === '2900000'`
  - `of(11)->percentOf(of(2900000))->toXml() === '319000'`
  - `of('2.345')->round(2)->toXml() === '2.35'`; `of('-2.345')->round(2)->toXml() === '-2.35'`
  - `of('abc')` melempar `InvalidArgumentException`
- [ ] **Step 2:** Jalankan `vendor/bin/phpunit tests/DecimalTest.php` → Expected: FAIL (kelas belum ada).
- [ ] **Step 3:** Implementasi dengan fungsi `bc*` (scale internal 10). `toXml()`: bulat tanpa desimal, selain itu hingga 2 desimal tanpa nol di belakang.
- [ ] **Step 4:** Jalankan tes → Expected: PASS.
- [ ] **Step 5:** Commit `Decimal berbasis bcmath`.

### Task 3: Model dan `Calculator`

**Files:** Create `src/GoodService.php`, `src/TaxInvoice.php`, `src/Calculator.php`, `src/LineAmounts.php`, `src/UnsupportedTaxMode.php`; Test `tests/CalculatorTest.php`

**Interfaces:**
- Consumes: `Decimal` (Task 2).
- Produces:
  - `GoodService::make(string $name, string $unit, string|int $price, string|int $qty, string|int $discount = 0, string|int $vatRate = 11, string|int $stlgRate = 0, string $opt = 'A', string $code = '000000'): self`; `->withAmounts(taxBase, otherTaxBase, vat, stlg): self` untuk angka manual.
  - `TaxInvoice::make(string $date, string $trxCode, string $opt = 'Normal', string $addInfo = '', string $customDoc = '', string $customDocMonthYear = '', string $refDesc = '', string $facilityStamp = ''): self`; `->seller(string $idtku)`; `->buyer(string $tin, string $idtku, string $document = 'TIN', string $country = 'IND', string $documentNumber = '', string $name = '', string $address = '', string $email = '')`; `->item(...)` menerima named parameter yang sama dengan `GoodService::make`.
  - `Calculator::lineAmounts(GoodService): LineAmounts` dengan properti readonly `Decimal $taxBase, $otherTaxBase, $vat, $stlg`.

- [ ] **Step 1:** Tes dulu, nilai dari contoh DJP (harga 15000, qty 200, diskon 100000, tarif 11, PPnBM 20):
  - `taxBase=2900000`, `otherTaxBase=2900000`, `vat=319000`, `stlg=580000`
  - qty `0.5` dan harga `10001` → `taxBase=5000.5`
  - `vatRate: 12` → melempar `UnsupportedTaxMode` (lihat poin terbuka)
- [ ] **Step 2:** Jalankan → Expected: FAIL.
- [ ] **Step 3:** Implementasi. `taxBase = price*qty − discount`; `otherTaxBase = taxBase`; `vat = vatRate.percentOf(otherTaxBase)`; `stlg = stlgRate.percentOf(taxBase)`; semua di-`round(ROUND_SCALE)`.
- [ ] **Step 4:** Jalankan → Expected: PASS.
- [ ] **Step 5:** Commit `model faktur dan kalkulator`.

### Task 4: `Validator`

**Files:** Create `src/Validator.php`, `src/ValidationException.php`; Test `tests/ValidatorTest.php`

**Interfaces:**
- Consumes: `TaxInvoice`, `GoodService`, `Calculator`.
- Produces: `Validator::validate(string $tin, array $invoices): array` (daftar pesan, kosong bila valid); `ValidationException::getErrors(): array`.

Aturan (tepat seperti spec): `TIN` 16 digit; maksimal 1.000 faktur dan minimal 1; tanggal valid `Y-m-d`; `TrxCode` `^\d{2}$`; ID TKU 22 digit; `BuyerTin` 16 digit bila `BuyerDocument === 'TIN'`; minimal satu barang; harga dan qty positif; diskon ≤ harga × qty; angka manual harus sama dengan hasil hitung; karakter kontrol XML ditolak.

- [ ] **Step 1:** Satu tes per aturan, termasuk:
  - `Faktur ke-3, barang ke-1: diskon (500000) melebihi harga × qty (300000).`
  - NPWP `09.123.456.7-891.000` → pesan memuat `tulis 16 digit tanpa pemisah`
  - 1.000 faktur → `[]`; 1.001 → satu error
  - nama berisi `\x01` → error; nama berisi `A & B <C>` → valid
- [ ] **Step 2:** Jalankan → Expected: FAIL.
- [ ] **Step 3:** Implementasi; kumpulkan semua error, jangan berhenti di yang pertama.
- [ ] **Step 4:** Jalankan → Expected: PASS.
- [ ] **Step 5:** Commit `validasi faktur`.

### Task 5: `XmlWriter`, `TaxInvoiceBulk`, dan golden test

**Files:** Create `src/XmlWriter.php`, `src/TaxInvoiceBulk.php`, `src/Coretax.php`; Test `tests/GoldenTest.php`

**Interfaces:**
- Consumes: Task 2–4.
- Produces: `Coretax::taxInvoices(string $npwp): TaxInvoiceBulk`; `TaxInvoiceBulk::add(TaxInvoice): self`, `->validate(): array`, `->toXml(): string` (melempar `ValidationException` bila ada error).

- [ ] **Step 1:** `GoldenTest::test_xml_sama_dengan_contoh_djp`: bangun input setara contoh (TIN `1091031210912281`, tanggal `2025-02-02`, `TrxCode 07`, `AddInfo TD.00502`, `FacilityStamp TD.01102`, barang `Barang`, unit `UM.0001`, harga 15000 × 200, diskon 100000, tarif 11, PPnBM 20). Bandingkan dengan fixture setelah normalisasi spasi antar-tag. Tambah: `test_teks_berisi_ampersand_ter_escape`.
- [ ] **Step 2:** Jalankan → Expected: FAIL.
- [ ] **Step 3:** Implementasi `XmlWriter` dengan urutan elemen persis seperti contoh (lihat spec, bagian Sumber kebenaran); atribut `xsi:noNamespaceSchemaLocation="TaxInvoice.xsd"` di root; indentasi tab seperti contoh.
- [ ] **Step 4:** Jalankan seluruh suite → Expected: PASS.
- [ ] **Step 5:** Commit `penulis XML dan golden test`.

### Task 6: Adapter Laravel

**Files:** Create `src/Laravel/CoretaxServiceProvider.php`, `src/Laravel/Facades/Coretax.php`; Modify `composer.json` (`extra.laravel.providers` dan `aliases`); Test `tests/Laravel/FacadeTest.php`

**Interfaces:** Consumes `CoretaxXml\Coretax`. Produces facade `CoretaxXml\Laravel\Facades\Coretax` dengan alias `Coretax`.

- [ ] **Step 1:** Tes dengan Testbench: `Coretax::taxInvoices('1091031210912281')->add(...)->toXml()` menghasilkan string yang sama dengan pemanggilan inti langsung.
- [ ] **Step 2:** Jalankan → Expected: FAIL.
- [ ] **Step 3:** Provider mendaftarkan `CoretaxXml\Coretax` sebagai singleton; facade accessor ke kelas itu. Tidak ada fitur lain.
- [ ] **Step 4:** Jalankan seluruh suite → Expected: PASS.
- [ ] **Step 5:** Commit `adapter Laravel`.

### Task 7: README, CI, rilis awal

**Files:** Create `README.md`, `.github/workflows/tests.yml`

- [ ] **Step 1:** README berbahasa Indonesia: contoh pakai (inti dan Laravel), versi template DJP yang dipakai (v1.4, diperbarui 1/03/2025), daftar yang belum didukung (retur, DPP Nilai Lain), peringatan wajib periksa hasil sebelum mengunggah, cara melaporkan template baru.
- [ ] **Step 2:** Workflow GitHub Actions: matriks PHP 8.2/8.3/8.4, jalankan `vendor/bin/phpunit`.
- [ ] **Step 3:** Setelah pengguna menyetujui: push ke GitHub, tag `v0.1.0`. Pengguna sendiri yang mendaftarkan paket ke Packagist.
- [ ] **Step 4:** Commit `README dan CI`.
