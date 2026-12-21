<?php

declare(strict_types=1);

namespace CoretaxXml;

use InvalidArgumentException;

/** Angka desimal presisi tetap berbasis bcmath. Tidak pernah memakai float. */
final class Decimal
{
    private const SCALE = 10;

    /** Jumlah desimal di file XML; satu-satunya sumber skala pembulatan. */
    public const XML_SCALE = 2;

    /** Batas digit bagian bulat (Rp 10^20 jauh di atas nilai faktur mana pun). */
    public const MAX_INT_DIGITS = 20;

    /** Panjang teks input maksimal (20 digit bulat + titik + 10 desimal + tanda, dengan sedikit ruang untuk nol di depan). */
    public const MAX_INPUT_LENGTH = 64;

    private function __construct(private readonly string $value)
    {
    }

    public static function of(string|int $v): self
    {
        $s = (string) $v;
        if (strlen($s) > self::MAX_INPUT_LENGTH) {
            throw new InvalidArgumentException('Input terlalu panjang (maksimal ' . self::MAX_INPUT_LENGTH . ' karakter): "' . Safe::text($s) . '"');
        }
        if (!preg_match('/^-?\d+(\.\d+)?$/D', $s)) {
            throw new InvalidArgumentException('Bukan angka desimal yang valid: "' . Safe::text($s) . '"');
        }
        if (strlen(ltrim(explode('.', ltrim($s, '-'))[0], '0')) > self::MAX_INT_DIGITS) {
            throw new InvalidArgumentException('Terlalu banyak digit bagian bulat (maksimal ' . self::MAX_INT_DIGITS . '): "' . Safe::text($s) . '"');
        }
        $dot = strpos($s, '.');
        if ($dot !== false && strlen($s) - $dot - 1 > self::SCALE) {
            throw new InvalidArgumentException('Terlalu banyak desimal (maksimal ' . self::SCALE . '): "' . Safe::text($s) . '"');
        }

        return new self(self::normalize(bcadd($s, '0', self::SCALE)));
    }

    public function add(self $o): self
    {
        return new self(self::normalize(bcadd($this->value, $o->value, self::SCALE)));
    }

    public function sub(self $o): self
    {
        return new self(self::normalize(bcsub($this->value, $o->value, self::SCALE)));
    }

    public function mul(self $o): self
    {
        return new self(self::normalize(bcmul($this->value, $o->value, self::SCALE)));
    }

    /** @throws \DivisionByZeroError bila pembagi nol (perilaku standar PHP). */
    public function div(self $o): self
    {
        return new self(self::normalize(bcdiv($this->value, $o->value, self::SCALE)));
    }

    /** $this persen dari $base. */
    public function percentOf(self $base): self
    {
        return $base->mul($this)->div(self::of(100));
    }

    /** Pembulatan half away from zero. */
    public function round(int $scale = 2): self
    {
        if ($scale < 0 || $scale > self::SCALE) {
            throw new InvalidArgumentException('Skala pembulatan harus antara 0 dan ' . self::SCALE . '.');
        }

        $half = '0.' . str_repeat('0', $scale) . '5';
        $shifted = $this->isNegative()
            ? bcsub($this->value, $half, $scale + 1)
            : bcadd($this->value, $half, $scale + 1);

        return new self(self::normalize(bcadd($shifted, '0', $scale)));
    }

    public function compare(self $o): int
    {
        return bccomp($this->value, $o->value, self::SCALE);
    }

    /** Jumlah digit desimal bermakna (nol di belakang tidak dihitung). */
    public function scale(): int
    {
        $pos = strpos($this->value, '.');

        return $pos === false ? 0 : strlen($this->value) - $pos - 1;
    }

    /** Nilai eksak, tanpa pembulatan (beda dengan toXml). */
    public function __toString(): string
    {
        return $this->value;
    }

    /** Jumlah digit bagian bulat (tanpa nol di depan; 0 untuk nilai di bawah 1). */
    public function integerDigits(): int
    {
        return strlen(ltrim(explode('.', ltrim($this->value, '-'))[0], '0'));
    }

    public function isNegative(): bool
    {
        return str_starts_with($this->value, '-');
    }

    /** Bulat tanpa desimal; pecahan hingga XML_SCALE desimal tanpa nol di belakang. */
    public function toXml(): string
    {
        return $this->round(self::XML_SCALE)->value;
    }

    private static function normalize(string $v): string
    {
        if (str_contains($v, '.')) {
            $v = rtrim(rtrim($v, '0'), '.');
        }

        return ($v === '' || $v === '-0') ? '0' : $v;
    }
}
