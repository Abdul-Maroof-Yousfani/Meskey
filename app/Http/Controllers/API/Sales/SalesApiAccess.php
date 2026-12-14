<?php

namespace App\Http\Controllers\API\Sales;

use App\Helpers\ApiResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** Permission and arrival location checks shared by the sales APIs. */
trait SalesApiAccess
{
    private function requirePermission(string $permission, string $label): void
    {
        $this->middleware(function ($request, $next) use ($permission, $label) {
            try {
                $allowed = canAccess($permission) || auth()->user()->can($permission);
            } catch (HttpException $e) {
                return ApiResponse::error($e->getMessage(), $e->getStatusCode());
            }

            return $allowed
                ? $next($request)
                : ApiResponse::error("You do not have permission to access {$label}", 403);
        });
    }

    private function isSuperAdmin(): bool
    {
        return auth()->user()->user_type === 'super-admin';
    }

    private function userArrivalLocations(): array
    {
        $locations = getUserCurrentCompanyArrivalLocations();

        return $locations ?: array_filter([auth()->user()->arrival_location_id]);
    }
}
