<?php

namespace app\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $client_id
 * @property int $website_id
 * @property int $created_by
 * @property int|null $assigned_to
 * @property string $subject
 * @property string $description
 * @property string $priority
 * @property string $status
 * @property int $version
 * @property int|null $resolved_at
 * @property int|null $closed_at
 * @property int $created_at
 * @property int $updated_at
 *
 * @property Client $client
 * @property Website $website
 * @property User $creator
 * @property User|null $assignee
 * @property string $reference
 * @property string $statusLabel
 * @property string $priorityLabel
 * @property int|null $first_response_due_at
 * @property int|null $first_response_at
 * @property-read int|null $firstResponseDuration
 * @property-read int|null $resolutionDuration
 * @property-read string $slaStatus
 */
class Ticket extends ActiveRecord
{
    public const STATUS_OPEN = 'open';
    public const STATUS_ASSIGNED = 'assigned';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_WAITING = 'waiting_client';
    public const STATUS_RESOLVED = 'resolved';
    public const STATUS_CLOSED = 'closed';

    public static function tableName()
    {
        return '{{%ticket}}';
    }

    public function behaviors()
    {
        return [
            TimestampBehavior::class,
        ];
    }

    public function rules()
    {
        return [
            [
                ['subject', 'description'],
                'trim',
                'skipOnArray' => true,
            ],

            [
                [
                    'website_id',
                    'subject',
                    'description',
                    'priority'
                ],
                'required'
            ],

            [['website_id'], 'integer', 'min' => 1],

            [['subject'], 'string', 'max' => 200],

            [['description'], 'string', 'max' => 10000],

            [
                ['priority'],
                'in',
                'range' => array_keys(
                    self::priorityOptions()
                ),
            ],
        ];
    }

    public function attributeLabels()
    {
        return [
            'website_id' => 'Affected Website',
            'subject' => 'Subject',
            'description' => 'Issue Description',
            'priority' => 'Priority',
        ];
    }

    public static function priorityOptions(): array
    {
        return [
            'low' => 'Low',
            'medium' => 'Medium',
            'high' => 'High',
            'critical' => 'Critical',
        ];
    }

    public static function statusOptions(): array
    {
        return [
            self::STATUS_OPEN => 'Open',
            self::STATUS_ASSIGNED => 'Assigned',
            self::STATUS_IN_PROGRESS => 'In progress',
            self::STATUS_WAITING => 'Waiting for client',
            self::STATUS_RESOLVED => 'Resolved',
            self::STATUS_CLOSED => 'Closed',
        ];
    }

    public function getClient()
    {
        return $this->hasOne(
            Client::class,
            ['id' => 'client_id']
        );
    }

    public function getWebsite()
    {
        return $this->hasOne(
            Website::class,
            ['id' => 'website_id']
        );
    }

    public function getCreator()
    {
        return $this->hasOne(
            User::class,
            ['id' => 'created_by']
        );
    }

    public function getAssignee()
    {
        return $this->hasOne(
            User::class,
            ['id' => 'assigned_to']
        );
    }

    public function getReference(): string
    {
        return 'SD-' . str_pad(
            (string) $this->id,
            4,
            '0',
            STR_PAD_LEFT
        );
    }

    public function getStatusLabel(): string
    {
        return self::statusOptions()[$this->status]
            ?? $this->status;
    }

    public function getPriorityLabel(): string
    {
        return self::priorityOptions()[$this->priority]
            ?? $this->priority;
    }


    public static function responseTargetHours(): array
    {
        return [
            'critical' => 1,
            'high' => 4,
            'medium' => 24,
            'low' => 48,
        ];
    }

    public function getFirstResponseDuration(): ?int
    {
        if ($this->first_response_at === null) {
            return null;
        }

        return max(
            0,
            $this->first_response_at - $this->created_at
        );
    }

    public function getResolutionDuration(): ?int
    {
        if ($this->resolved_at === null) {
            return null;
        }

        return max(
            0,
            $this->resolved_at - $this->created_at
        );
    }

    public function getSlaStatus(): string
    {
        if ($this->first_response_due_at === null) {
            return 'not_tracked';
        }

        if ($this->first_response_at !== null) {

            return $this->first_response_at
                <= $this->first_response_due_at

                ? 'met'
                : 'breached';
        }

        if ($this->status === self::STATUS_CLOSED) {

            return $this->closed_at
                > $this->first_response_due_at

                ? 'breached'
                : 'closed_without_reply';
        }

        return time() > $this->first_response_due_at

            ? 'overdue'
            : 'pending';
    }

    public static function formatDuration(?int $seconds): string
    {
        if ($seconds === null) {
            return '—';
        }

        if ($seconds < 60) {
            return $seconds . 's';
        }

        $hours = intdiv($seconds, 3600);

        $minutes = intdiv($seconds % 3600, 60);

        if ($hours === 0) {
            return $minutes . 'm';
        }

        return $hours . 'h ' . $minutes . 'm';
    }
}
