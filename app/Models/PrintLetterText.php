<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Edited text of one printed letter: content is [block key => sanitized HTML].
 * See App\Support\LetterText.
 */
class PrintLetterText extends Model
{
    protected $table = 'print_letter_texts';

    protected $fillable = ['company_id', 'letter_type', 'record_id', 'content', 'updated_by'];

    protected $casts = [
        'content' => 'array',
    ];

    public function editor()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
