<?php

namespace App\Models;

use Database\Factories\ReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    /** @use HasFactory<ReportFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_REVIEWED = 'reviewed';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUS_DISMISSED = 'dismissed';

    /**
     * Statuses an administrator may set while reviewing a report. "pending"
     * remains reserved for newly submitted reports.
     *
     * @var list<string>
     */
    public const REVIEW_STATUSES = [
        self::STATUS_REVIEWED,
        self::STATUS_RESOLVED,
        self::STATUS_DISMISSED,
    ];

    public const TARGET_ITEM = 'item';

    public const TARGET_USER = 'user';

    public const TARGET_CONVERSATION = 'conversation';

    /**
     * Reason allow-lists per target type. Keeping them separate prevents a
     * listing reason from being submitted against a user or conversation.
     *
     * @var array<string, list<string>>
     */
    public const REASONS = [
        self::TARGET_ITEM => [
            'scam',
            'incorrect_information',
            'prohibited_item',
            'misleading_price',
            'other',
        ],
        self::TARGET_USER => [
            'scam',
            'harassment',
            'impersonation',
            'spam',
            'other',
        ],
        self::TARGET_CONVERSATION => [
            'harassment',
            'spam',
            'inappropriate_content',
            'other',
        ],
    ];

    /**
     * Reports always enter the moderation queue as pending. Status is never
     * accepted from browser input.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => self::STATUS_PENDING,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'reporter_id',
        'item_id',
        'reported_user_id',
        'conversation_id',
        'reason',
        'description',
        'admin_message',
    ];

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function reportedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_user_id');
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * @return list<string>
     */
    public static function reasonsFor(string $target): array
    {
        return self::REASONS[$target] ?? [];
    }
}
