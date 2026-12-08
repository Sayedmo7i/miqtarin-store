<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AIChatMessage extends Model
{
    use HasFactory;

    protected $table = 'ai_chat_messages';

    protected $fillable = [
        'session_key',
        'user_id',
        'store_id',
        'role',
        'content',
        'intent',
        'dialect',
        'products_json',
        'is_blocked',
        'meta_json',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'store_id' => 'integer',
        'products_json' => 'array',
        'is_blocked' => 'boolean',
        'meta_json' => 'array',
    ];
}
