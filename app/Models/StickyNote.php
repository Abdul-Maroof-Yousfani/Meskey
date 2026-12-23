<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StickyNote extends Model
{
    public const COLORS = ['yellow', 'pink', 'green', 'blue', 'purple', 'orange'];

    protected $fillable = ['user_id', 'body', 'color', 'pinned', 'pos_x', 'pos_y', 'width', 'height'];

    protected $casts = [
        'pinned' => 'boolean',
        'pos_x' => 'float',
        'pos_y' => 'float',
        'width' => 'integer',
        'height' => 'integer',
    ];
}
