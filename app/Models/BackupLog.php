<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BackupLog extends Model
{
    protected $guarded = [];

    protected $casts = [
        'scheduled_for' => 'datetime',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'remote_deleted_at' => 'datetime',
    ];

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** The file was uploaded and has not been removed by the retention rule. */
    public function downloadable(): bool
    {
        return $this->status === 'success' && $this->dropbox_path && !$this->remote_deleted_at;
    }
}
