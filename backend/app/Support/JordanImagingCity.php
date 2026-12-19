<?php

namespace App\Support;

final class JordanImagingCity
{
    // First two entries are canonical English and Arabic names. The rest are city or neighborhood aliases.
    private const CITIES = [
        ['Amman', 'عمّان', 'Khalda', 'خلدا', 'الجبيهة', 'صويلح', 'الشميساني', 'تلاع العلي'],
        ['Irbid', 'إربد'], ['Zarqa', 'الزرقاء', 'الزرقا'], ['As-Salt', 'السلط', 'Salt', 'Al Salt'],
        ['Madaba', 'مادبا'], ['Jerash', 'جرش'], ['Ajloun', 'عجلون'], ['Mafraq', 'المفرق', 'Al Mafraq'],
        ['Karak', 'الكرك', 'Al Karak', 'Kerak'], ['Tafilah', 'الطفيلة', 'Tafila', 'At-Tafilah'],
        ['Maan', 'معان', 'Ma’an', "Ma'an"], ['Aqaba', 'العقبة'], ['Ramtha', 'الرمثا', 'Ar Ramtha'],
        ['Russeifa', 'الرصيفة', 'Rusayfah'], ['Fuheis', 'الفحيص'],
    ];

    public static function resolve(?string $address): ?array
    {
        $address = ' '.self::normalize($address ?? '').' ';
        $matches = array_values(array_filter(self::CITIES, fn ($city) => collect($city)
            ->contains(fn ($alias) => str_contains($address, ' '.self::normalize($alias).' '))));

        return count($matches) === 1 ? $matches[0] : null;
    }

    public static function normalize(string $value): string
    {
        $value = str_replace(['أ', 'إ', 'آ', '’', "'"], ['ا', 'ا', 'ا', '', ''], mb_strtolower($value));
        $value = preg_replace('/[\p{M}ـ]/u', '', $value);

        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value));
    }
}
