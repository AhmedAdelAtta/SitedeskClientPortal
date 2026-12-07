<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property int $id
 * @property int $ticket_id
 * @property int $author_id
 * @property string $author_name
 * @property string $author_type
 * @property string $body
 * @property string $visibility
 * @property string|null $attachment_name
 * @property string|null $attachment_key
 * @property int|null $attachment_size
 * @property int $created_at
 *
 * @property Ticket $ticket
 * @property User $author
 */
class TicketMessage extends ActiveRecord
{
    public const VISIBILITY_PUBLIC = 'public';

    public const VISIBILITY_INTERNAL = 'internal';

    public static function tableName()
    {
        return '{{%ticket_message}}';
    }

    public function getTicket()
    {
        return $this->hasOne(
            Ticket::class,
            ['id' => 'ticket_id']
        );
    }

    public function getAuthor()
    {
        return $this->hasOne(
            User::class,
            ['id' => 'author_id']
        );
    }
}
