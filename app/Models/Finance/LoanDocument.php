<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;

// SBP documentation file against a fully settled loan disbursement (UI: Loan > SBP Documentation)
class LoanDocument extends Model
{
    protected $table = 'loan_documents';

    protected $fillable = [
        'company_id',
        'loan_settlement_id',
        'title',
        'file_path',
        'file_name',
        'file_type',
        'file_size',
        'uploaded_by',
    ];

    public function disbursement()
    {
        return $this->belongsTo(LoanSettlement::class, 'loan_settlement_id');
    }

    public function uploader()
    {
        return $this->belongsTo(\App\Models\User::class, 'uploaded_by');
    }

    // Path on the "public" disk (file_path is stored as "storage/...")
    public function getDiskPathAttribute(): string
    {
        return preg_replace('#^storage/#', '', (string) $this->file_path);
    }

    public function getSizeLabelAttribute(): string
    {
        $bytes = (int) $this->file_size;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }

        return number_format(max(1, $bytes) / 1024, 0) . ' KB';
    }
}
