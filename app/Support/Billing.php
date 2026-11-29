<?php

namespace App\Support;

/** What the settings currently put on sale. */
class Billing
{
    /**
     * Only the plans or payment methods that have been given a value.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function offered(string $group, string $required): array
    {
        return array_filter(config("billing.{$group}"), fn (array $item) => ! empty($item[$required]));
    }
}
