<?php

declare(strict_types=1);

namespace CoretaxXml;

/** Menyiapkan nilai input mentah agar aman dicantumkan di pesan error (log, halaman web). */
final class Safe
{
    /** Hanya ASCII tercetak (selain itu menjadi "?"), dipotong ke $max karakter. Tanpa masking identitas. */
    public static function text(string $s, int $max = 40): string
    {
        $s = preg_replace('/[^\x20-\x7E]/', '?', $s) ?? '?';

        return strlen($s) > $max ? substr($s, 0, $max) . '...' : $s;
    }
}
