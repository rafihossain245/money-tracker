<?php

if (! function_exists('bd_number')) {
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
            $whole = $rest.','.$last3;
        }

        return $sign.$whole.($fraction !== null ? '.'.$fraction : '');
    }
}

if (! function_exists('taka')) {
    /** Money for display: ৳12,34,567, with the minus outside the symbol. */
    function taka($amount, int $decimals = 0): string
    {
        $amount = (float) $amount;

        return ($amount < 0 ? '-' : '').'৳'.bd_number(abs($amount), $decimals);
    }
}

if (! function_exists('short_taka')) {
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
            $abs >= 10000000 => $sign.'৳'.$trim($abs / 10000000).'Cr',
            $abs >= 100000 => $sign.'৳'.$trim($abs / 100000).'L',
            $abs >= 1000 => $sign.'৳'.$trim($abs / 1000).'K',
            default => $sign.'৳'.bd_number($abs),
        };
    }
}

if (! function_exists('money_class')) {
    /**
     * Green for money coming in, red for money going out, grey for a wash.
     * Keeps the colour rule in one place instead of in every Blade file.
     */
    function money_class($amount, string $prefix = 'text'): string
    {
        $amount = (float) $amount;

        return match (true) {
            $amount > 0 => $prefix.'-emerald-700',
            $amount < 0 => $prefix.'-rose-600',
            default => $prefix.'-gray-500',
        };
    }
}

if (! function_exists('number_in_words')) {
    /** A whole number in words, grouped the Bangladeshi way: crore, lakh, thousand. */
    function number_in_words(int $number): string
    {
        $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
            'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

        if ($number === 0) {
            return 'Zero';
        }

        $words = [];

        // Recurses so that "one hundred crore" and beyond still read correctly.
        if ($number >= 10000000) {
            $words[] = number_in_words(intdiv($number, 10000000)).' Crore';
            $number %= 10000000;
        }

        foreach ([100000 => 'Lakh', 1000 => 'Thousand', 100 => 'Hundred'] as $size => $name) {
            if ($number >= $size) {
                $words[] = number_in_words(intdiv($number, $size)).' '.$name;
                $number %= $size;
            }
        }

        if ($number > 0) {
            $words[] = $number < 20 ? $ones[$number] : trim($tens[intdiv($number, 10)].' '.$ones[$number % 10]);
        }

        return implode(' ', $words);
    }
}

if (! function_exists('taka_in_words')) {
    /** For printed documents: "Fifteen Taka and Fifty Paisa Only". */
    function taka_in_words($amount): string
    {
        // Worked in whole paisa so floating point cannot lose one.
        $paisa = (int) round(abs((float) $amount) * 100);
        $sign = (float) $amount < 0 && $paisa > 0 ? 'Minus ' : '';

        $words = $sign.number_in_words(intdiv($paisa, 100)).' Taka';

        if ($paisa % 100) {
            $words .= ' and '.number_in_words($paisa % 100).' Paisa';
        }

        return $words.' Only';
    }
}
