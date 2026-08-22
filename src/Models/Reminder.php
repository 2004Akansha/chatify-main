<?php

declare(strict_types=1);

namespace Chatify\Models;

use Illuminate\Database\Eloquent\Model;

class Reminder extends Model
{
    protected $fillable = [
        'user_id',
        'conversation_id',
        'source_message_id',
        'body',
        'remind_at',
        'status',
        'sent_at',
    ];

    protected $casts = [
        'remind_at' => 'datetime',
        'sent_at' => 'datetime',
    ];
}