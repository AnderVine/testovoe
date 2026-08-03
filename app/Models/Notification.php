<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Enum\Notification\NotificationStatus;
use Database\Factories\NotificationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $channel
 * @property string $message
 * @property NotificationStatus $status_const
 * @property int $attempts
 * @property ?string $last_error
 * @property ?Carbon $sent_at
 * @property ?string $idempotency_key
 * @property ?Carbon $created_at
 * @property ?Carbon $updated_at
 */
class Notification extends Model
{
    /** @use HasFactory<NotificationFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'channel',
        'message',
        'status_const',
        'attempts',
        'last_error',
        'sent_at',
        'idempotency_key',
    ];

    protected $attributes = [
        'attempts' => 0,
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_const' => NotificationStatus::class,
            'attempts' => 'integer',
            'sent_at' => 'datetime',
        ];
    }
}
