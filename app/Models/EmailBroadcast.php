<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailBroadcast extends Model
{
    protected $fillable = [
        'subject',
        'body',
        'image_path',
        'image_link',
        'recipients_count',
        'sent_count',
        'failed_count',
        'status',
        'created_by',
    ];

    protected $casts = [
        'recipients_count' => 'integer',
        'sent_count' => 'integer',
        'failed_count' => 'integer',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
