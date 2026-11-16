<?php

namespace App\Models;

use Database\Factories\NotificationDictionaryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table(name: 'notification_dictionary', key: 'type', keyType: 'string', incrementing: false, timestamps: false)]
#[RouteKey('type')]
#[Fillable(['type', 'message'])]
class NotificationDictionary extends Model
{
    /** @use HasFactory<NotificationDictionaryFactory> */
    use HasFactory;

    /**
     * @return HasMany<Notification, $this>
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'type', 'type');
    }
}
