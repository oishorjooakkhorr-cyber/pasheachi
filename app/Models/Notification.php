<?php

namespace App\Models;

use Database\Factories\NotificationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An in-app message shown under the navbar bell (F16).
 */
#[Fillable(['type', 'message', 'is_read'])]
class Notification extends Model
{
    /** @use HasFactory<NotificationFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
        ];
    }

    /**
     * Only the notifications the user has not read yet (drives the bell badge).
     *
     * @param  Builder<Notification>  $query
     */
    #[Scope]
    protected function unread(Builder $query): void
    {
        $query->where('is_read', false);
    }

    /**
     * Send one in-app notification. Every feature calls this one method, so
     * the rest of the app never touches the notifications table directly.
     * A null user (for example an errand with no runner yet) is ignored.
     */
    public static function notify(?User $user, string $type, string $message): ?self
    {
        if ($user === null) {
            return null;
        }

        return $user->notifications()->create([
            'type' => $type,
            'message' => $message,
            'is_read' => false,
        ]);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
