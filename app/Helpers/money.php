<?php

if (!function_exists('bd_number')) {
    /**
     * Group digits the Bangladeshi way — last three, then pairs — so 1234567
     * reads as 12,34,567 rather than 1,234,567.
     */
    function bd_number($amount, int $decimals = 0): string
    {
        $amount = (float) $amount;
        $sign = $amount < 0 ? '-' : '';
        $amount = abs($amount);

        $formatted = number_format($amount, $decimals, '.', '');
        $parts = explode('.', $formatted);
        $whole = $parts[0];
        $fraction = $parts[1] ?? null;

        if (strlen($whole) > 3) {
            $last3 = substr($whole, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($whole, 0, -3));
            $whole = $rest . ',' . $last3;
        }

        return $sign . $whole . ($fraction !== null ? '.' . $fraction : '');
    }
}

if (!function_exists('taka')) {
    /** Money for display: ৳12,34,567, with the minus outside the symbol. */
    function taka($amount, int $decimals = 0): string
    {
        $amount = (float) $amount;

        return ($amount < 0 ? '-' : '') . '৳' . bd_number(abs($amount), $decimals);
    }
}

if (!function_exists('short_taka')) {
    /**
     * The notebook shorthand: 5000 becomes 5K, 150000 becomes 1.5L. Used where
     * space is tight, like stat tiles and chart labels.
     */
    function short_taka($amount): string
    {
        $amount = (float) $amount;
        $sign = $amount < 0 ? '-' : '';
        $abs = abs($amount);

        $trim = fn (float $n) => rtrim(rtrim(number_format($n, 1, '.', ''), '0'), '.');

        return match (true) {
            $abs >= 10000000 => $sign . '৳' . $trim($abs / 10000000) . 'Cr',
            $abs >= 100000 => $sign . '৳' . $trim($abs / 100000) . 'L',
            $abs >= 1000 => $sign . '৳' . $trim($abs / 1000) . 'K',
            default => $sign . '৳' . bd_number($abs),
        };
    }
}

if (!function_exists('money_class')) {
    /**
     * Green for money coming in, red for money going out, grey for a wash.
     * Keeps the colour rule in one place instead of in every Blade file.
     */
    function money_class($amount, string $prefix = 'text'): string
    {
        $amount = (float) $amount;

        return match (true) {
            $amount > 0 => $prefix . '-emerald-600',
            $amount < 0 => $prefix . '-rose-600',
            default => $prefix . '-gray-500',
        };
    }
}
