<?php

namespace App\Services;

class SecurityHelper
{
    public static function sanitizeUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }

        $decoded = html_entity_decode($url, ENT_QUOTES, 'UTF-8');
        $normalized = preg_replace('/[\x00-\x20\x7F]+/', '', $decoded) ?? '';
        $lower = strtolower($normalized);

        if (preg_match('/^(javascript|vbscript|data):/i', $lower)) {
            return '#blocked-uri';
        }

        return $url;
    }

    public static function sanitizeInt(mixed $val, int $min = 0, int $max = PHP_INT_MAX, int $default = 0): int
    {
        if (filter_var($val, FILTER_VALIDATE_INT) === false) {
            return $default;
        }
        $intVal = (int) $val;
        if ($intVal < $min || $intVal > $max) {
            return $default;
        }

        return $intVal;
    }

    public static function sanitizeString(string $input, int $maxLength = 500): string
    {
        $clean = str_replace("\0", '', $input);
        $clean = trim($clean);
        if (mb_strlen($clean, 'UTF-8') > $maxLength) {
            $clean = mb_substr($clean, 0, $maxLength, 'UTF-8');
        }

        return $clean;
    }

    public static function validateEnum(string $val, array $allowed, string $default): string
    {
        return in_array($val, $allowed, true) ? $val : $default;
    }
}
