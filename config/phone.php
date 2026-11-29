<?php
/**
 * SKYWEB.AZ — Telefon nömrəsinin vahid normalizasiyası.
 *
 * Qeydiyyat, giriş və dublikat yoxlaması eyni qaydanı işlədir:
 *   +994 50 123 45 67 / 050 123 45 67 / 994501234567 / 0501234567
 * hamısı 994501234567 olur. Köhnə sətirlərdə yerli (0XXXXXXXXX) və
 * '+' ilə saxlanmış formalar da oxunur.
 */

/** Etibarlı nömrəni 994XXXXXXXXX (və ya xarici nömrəni rəqəmlər) formatına salır. */
function sky_phone_normalize(string $raw): string {
    $d = preg_replace('/\D+/', '', $raw) ?? '';
    if ($d === '') return '';

    // 00 beynəlxalq prefiksi
    if (str_starts_with($d, '00')) $d = substr($d, 2);
    // 994 ölkə kodu və ya yerli 0 prefiksi
    if (str_starts_with($d, '994')) $d = substr($d, 3);
    if (str_starts_with($d, '0'))   $d = substr($d, 1);

    // Azərbaycan mobil/faks formatı: 9 rəqəm, ilk rəqəm 4–7
    if (preg_match('/^[4-7]\d{8}$/', $d)) return '994' . $d;

    // Digər ölkələr: 9–14 rəqəm (994 ilə başlamayan)
    if (strlen($d) >= 9 && strlen($d) <= 14) return $d;

    return '';
}

/**
 * Bazada ola bilən bütün yazılış formaları (köhnə sətirlər də daxil).
 * SELECT ... WHERE phone IN (...) və dublikat yoxlaması üçün istifadə olunur.
 */
function sky_phone_variants(string $raw): array {
    $canonical = sky_phone_normalize($raw);
    if ($canonical === '') return [];

    $variants = [$canonical, '+' . $canonical, '00' . $canonical];
    if (str_starts_with($canonical, '994') && strlen($canonical) === 12) {
        $national = substr($canonical, 3);          // 501234567
        $variants[] = '0' . $national;              // 0501234567 (köhnə yerli format)
        $variants[] = $national;                    // 501234567
    }

    // İstifadəçinin dəqiq daxil etdiyi kompakt yazılış (məs. '+994…')
    $variants[] = preg_replace('/[^0-9+]/', '', $raw) ?? '';

    $variants = array_values(array_unique(array_filter($variants, static fn($v) => $v !== '')));
    return $variants;
}
