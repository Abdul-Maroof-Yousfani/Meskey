<?php

namespace App\Models\Master;

use App\Traits\Cacheable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FumigationCompany extends Model
{
    use HasFactory, Cacheable; // master data: queries cache (app/Traits/Cacheable.php)

    protected $fillable = [
        'company_id',
        'name',
        'description',
        'status',
    ];

    /** Date range wise rates (start_date - end_date) */
    public function rates()
    {
        return $this->hasMany(FumigationCompanyRate::class)->orderBy('start_date');
    }

    /** Di gayi date (default aaj) par chalne wala rate */
    public function rateOn($date = null): ?FumigationCompanyRate
    {
        $date = \Illuminate\Support\Carbon::parse($date ?? now())->toDateString();

        return $this->rates()
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->first();
    }
}
