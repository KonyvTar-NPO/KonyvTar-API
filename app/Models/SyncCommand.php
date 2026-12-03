<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SyncCommand extends Model
{
    protected $fillable = ['user_id', 'command_id', 'command_type', 'payload_hash', 'processing_status', 'response'];

    protected function casts(): array
    {
        return ['response' => 'array'];
    }
}
