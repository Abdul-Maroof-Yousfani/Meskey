<?php

namespace App\Support;

/**
 * Letterhead details of a company for printed letters (config/letterhead.php):
 * the "default" block with that company's overrides on top.
 */
class Letterhead
{
    public static function for($company = null): array
    {
        $company = $company ?? getCurrentCompany();
        $default = config('letterhead.default', []);
        $override = $company ? config('letterhead.companies.' . $company->id, []) : [];

        $letterhead = array_replace_recursive($default, $override);
        $letterhead['legal_name'] = ($letterhead['legal_name'] ?? null) ?: ($company->name ?? '');
        // Company logo when its file exists, else the logo set in the config.
        $logoPath = $company && $company->logo && is_file(public_path($company->logo))
            ? $company->logo
            : (($letterhead['logo'] ?? null) && is_file(public_path($letterhead['logo'])) ? $letterhead['logo'] : null);
        $letterhead['logo'] = $logoPath ? asset($logoPath) : null;
        $letterhead['short_name'] = $company->name ?? $letterhead['legal_name'];

        return $letterhead;
    }
}
