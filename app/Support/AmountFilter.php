<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Number filter with a condition, for list filters (view: management.layouts.partials.amount-filter).
 *
 * Request fields for a filter named "amount":
 *     amount      the number ("200,000", "200000" and "200000.00" are the same)
 *     amount_op   eq (default) | lt | lte | gt | gte | between
 *     amount_to   upper number, only for "between"
 *
 * Numbers are compared after rounding to $decimals places, so 280 = 280.00 and 199999.999 = 200000.
 */
class AmountFilter
{
    public const OPERATORS = [
        'eq' => ['=', 'Equal to'],
        'lt' => ['<', 'Less than'],
        'lte' => ['≤', 'Less than or equal to'],
        'gt' => ['>', 'More than'],
        'gte' => ['≥', 'More than or equal to'],
        'between' => ['↔', 'Between (from - to)'],
    ];

    /** True when the field has no usable number in the request. */
    public static function isEmpty(Request $request, string $field): bool
    {
        $op = static::operator($request, $field);

        return static::number($request->input($field)) === null
            && ($op !== 'between' || static::number($request->input($field . '_to')) === null);
    }

    /** Does $value pass the filter? An empty filter lets everything pass; no value fails an active filter. */
    public static function matches(Request $request, string $field, $value, int $decimals = 2): bool
    {
        if (static::isEmpty($request, $field)) {
            return true;
        }
        if ($value === null || $value === '' || !is_numeric($value)) {
            return false;
        }

        $scale = 10 ** $decimals;
        $toUnits = fn ($number) => (int) round(((float) $number) * $scale);
        $actual = $toUnits($value);
        $from = static::number($request->input($field));
        $from = $from === null ? null : $toUnits($from);

        switch (static::operator($request, $field)) {
            case 'lt':
                return $actual < $from;
            case 'lte':
                return $actual <= $from;
            case 'gt':
                return $actual > $from;
            case 'gte':
                return $actual >= $from;
            case 'between':
                $to = static::number($request->input($field . '_to'));
                $to = $to === null ? null : $toUnits($to);
                if ($from !== null && $to !== null && $from > $to) {
                    [$from, $to] = [$to, $from];
                }

                return ($from === null || $actual >= $from) && ($to === null || $actual <= $to);
            default:
                return $actual === $from;
        }
    }

    public static function operator(Request $request, string $field): string
    {
        $op = (string) $request->input($field . '_op', 'eq');

        return array_key_exists($op, static::OPERATORS) ? $op : 'eq';
    }

    /** "200,000.50" => 200000.5; anything that is not a number => null */
    public static function number($input): ?float
    {
        $clean = str_replace([',', ' '], '', trim((string) $input));

        return $clean !== '' && is_numeric($clean) ? (float) $clean : null;
    }
}
