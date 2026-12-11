<?php

namespace App\Models;

use App\Enums\SmsStatus;
use Database\Factories\SmsLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $mobile
 * @property string|null $recipient_name
 * @property string $sms_type
 * @property string $message
 * @property string $gateway
 * @property SmsStatus $status
 * @property int|null $response_code
 * @property string|null $response
 * @property Carbon|null $sent_at
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['mobile', 'recipient_name', 'sms_type', 'message', 'gateway', 'status', 'response_code', 'response', 'sent_at'])]
class SmsLog extends Model
{
    /** @use HasFactory<SmsLogFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SmsStatus::class,
            'response_code' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    /**
     * The member the SMS was sent to, if any.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The admin who sent it by hand, if any.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
