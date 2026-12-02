<?php

namespace App\Services\Production;

use App\Models\Export\ExportOrder;
use App\Models\Production\JobOrderRequest\JobOrderRequest;

/**
 * Specification rules for a Job Order, decided by where it comes from:
 *  - 'jor': made from a Job Order Request that has specifications -> specs are frozen to the request's specs.
 *  - 'eo' : made from an Export Order (directly, or through a request without specs) -> same specs as the
 *           export order, the value can be lowered but never raised above the export order's value.
 *  - null : no source specs -> free (product master specs, as before).
 */
class JobOrderSpecLock
{
    public static function resolve($jobOrderRequestId = null, $exportOrderId = null): array
    {
        $none = ['mode' => null, 'source' => null, 'specs' => []];

        if ($jobOrderRequestId) {
            $jor = JobOrderRequest::with('specifications.productSlabType')->find($jobOrderRequestId);
            if ($jor) {
                if ($jor->specifications->isNotEmpty()) {
                    return [
                        'mode' => 'jor',
                        'source' => $jor->request_no ?? ('Request #' . $jor->id),
                        'specs' => self::mapSpecs($jor->specifications),
                    ];
                }
                $exportOrderId = $exportOrderId ?: $jor->export_order_id;
            }
        }

        if ($exportOrderId) {
            $eo = ExportOrder::with('specifications.productSlabType')->find($exportOrderId);
            if ($eo && $eo->specifications->isNotEmpty()) {
                return [
                    'mode' => 'eo',
                    'source' => $eo->voucher_no ?? $eo->contract_no ?? ('Export Order #' . $eo->id),
                    'specs' => self::mapSpecs($eo->specifications),
                ];
            }
        }

        return $none;
    }

    /**
     * Specifications to save, built from the lock (never from what the browser sent alone).
     */
    public static function apply(array $submitted, array $lock): array
    {
        if ($lock['mode'] === 'jor') {
            return array_map(fn($s) => self::row($s, $s['spec_value']), $lock['specs']);
        }

        if ($lock['mode'] === 'eo') {
            $byType = [];
            foreach ($submitted as $s) {
                if (isset($s['product_slab_type_id'])) {
                    $byType[(string) $s['product_slab_type_id']] = $s['spec_value'] ?? null;
                }
            }
            return array_map(function ($s) use ($byType) {
                $key = (string) $s['product_slab_type_id'];
                // Non-numeric source value can't be compared, so it stays as in the export order
                $value = (is_numeric($s['spec_value']) && array_key_exists($key, $byType)) ? $byType[$key] : $s['spec_value'];
                return self::row($s, $value);
            }, $lock['specs']);
        }

        return $submitted;
    }

    /**
     * Validation errors for the export-order rule: value must be a number not above the export order's value.
     */
    public static function errors(array $specs, array $lock): array
    {
        if ($lock['mode'] !== 'eo') {
            return [];
        }

        $max = [];
        foreach ($lock['specs'] as $s) {
            if (is_numeric($s['spec_value'])) {
                $max[(string) $s['product_slab_type_id']] = (float) $s['spec_value'];
            }
        }

        $errors = [];
        foreach ($specs as $i => $s) {
            $key = (string) ($s['product_slab_type_id'] ?? '');
            if (!array_key_exists($key, $max)) {
                continue;
            }
            $name = $s['spec_name'] ?? 'Specification';
            $value = trim((string) ($s['spec_value'] ?? ''));
            if (!is_numeric($value)) {
                $errors["specifications.$i.spec_value"] = "$name must be a number (max {$max[$key]} as per Export Order).";
            } elseif ((float) $value > $max[$key] + 0.000001) {
                $errors["specifications.$i.spec_value"] = "$name cannot be more than {$max[$key]} (Export Order value). You can only lower it.";
            }
        }

        return $errors;
    }

    private static function mapSpecs($specs): array
    {
        return $specs->map(function ($s) {
            return [
                'product_slab_type_id' => $s->product_slab_type_id,
                'spec_name' => $s->spec_name ?: ($s->productSlabType->name ?? ''),
                'spec_value' => (string) ($s->spec_value ?? '0'),
                'uom' => $s->uom ?: ($s->productSlabType->qc_symbol ?? ''),
                'value_type' => $s->value_type ?: 'min',
                'product_slab_type' => $s->productSlabType
                    ? ['name' => $s->productSlabType->name, 'qc_symbol' => $s->productSlabType->qc_symbol]
                    : null,
            ];
        })->values()->all();
    }

    private static function row(array $s, $value): array
    {
        return [
            'product_slab_type_id' => $s['product_slab_type_id'],
            'spec_name' => $s['spec_name'],
            'spec_value' => (string) $value,
            'uom' => $s['uom'],
            'value_type' => $s['value_type'],
        ];
    }
}
