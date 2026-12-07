<?php

namespace app\services;

use Yii;
use app\models\Ticket;
use app\models\TicketMessage;
use app\models\TicketMessageForm;
use app\models\User;
use yii\db\ActiveQuery;
use yii\db\Query;
use yii\helpers\FileHelper;
use yii\web\ForbiddenHttpException;
use yii\web\HttpException;

class TicketMessageService
{
    public static function isClient(): bool
    {
        return Yii::$app->user->can('portalTickets');
    }

    public static function storagePath(): string
    {
        return Yii::getAlias(
            '@app/storage/private/ticket-attachments'
        );
    }

    public static function messageQuery(Ticket $ticket): ActiveQuery
    {
        $query = TicketMessage::find()
            ->where(['ticket_id' => $ticket->id]);

        if (self::isClient()) {

            $query->andWhere([
                'visibility' => TicketMessage::VISIBILITY_PUBLIC,
            ]);
        }

        return $query;
    }

    public static function messages(Ticket $ticket): array
    {
        return self::messageQuery($ticket)
            ->orderBy(['id' => SORT_ASC])
            ->all();
    }

    public static function post(
        Ticket $ticket,
        TicketMessageForm $form
    ): bool {
        if ($ticket->status === Ticket::STATUS_CLOSED) {

            throw new ForbiddenHttpException(
                'Closed tickets are read-only.'
            );
        }

        if (!$form->validate()) {
            return false;
        }

        $isClient = self::isClient();

        if (
            $isClient
            && $form->visibility
            !== TicketMessage::VISIBILITY_PUBLIC
        ) {
            throw new ForbiddenHttpException(
                'Clients cannot create internal notes.'
            );
        }

        /** @var User $user */
        $user = Yii::$app->user->identity;

        if ($isClient) {

            $authorName = $user->email === $ticket->client->contact_email

                ? $ticket->client->contact_name

                : $user->username;

            $authorType = 'Client';
        } else {

            $authorName = $user->employee?->fullName
                ?? $user->username;

            $authorType = Yii::$app->user->can('workTickets')
                ? 'Developer'
                : 'Agency team';
        }

        $savedPath = null;

        $now = time();

        $transaction = Yii::$app->db->beginTransaction();

        try {

            $changes = [
                'updated_at' => $now,

                'version' => (int) $ticket->version + 1,
            ];

            // Only the first public agency reply
            // satisfies the first-response SLA.
            if (
                !$isClient
                && $form->visibility
                === TicketMessage::VISIBILITY_PUBLIC
                && $ticket->first_response_at === null
            ) {
                $changes['first_response_at'] = $now;
            }

            // Prevent concurrent state changes.
            $affected = Ticket::updateAll(
                $changes,
                [
                    'and',

                    [
                        'id' => $ticket->id,
                        'version' => $ticket->version,
                    ],

                    [
                        '<>',
                        'status',
                        Ticket::STATUS_CLOSED,
                    ],
                ]
            );

            if ($affected !== 1) {

                throw new HttpException(
                    409,
                    'The ticket has changed. Refresh and try again.'
                );
            }

            $message = new TicketMessage();

            $message->ticket_id = $ticket->id;

            $message->author_id = $user->id;

            $message->author_name = mb_substr(
                $authorName,
                0,
                150
            );

            $message->author_type = $authorType;

            $message->body = $form->body;

            $message->visibility = $form->visibility;

            $message->created_at = $now;

            if ($form->attachment !== null) {

                $directory = self::storagePath();

                FileHelper::createDirectory(
                    $directory,
                    0700
                );

                // Generate a random storage filename.
                $key = bin2hex(random_bytes(32));

                $savedPath = $directory
                    . DIRECTORY_SEPARATOR
                    . $key;

                // Sanitize the download filename.
                $baseName = preg_replace(
                    '/[^A-Za-z0-9_-]/',
                    '_',
                    $form->attachment->baseName
                );

                $baseName = substr(
                    $baseName ?: 'attachment',
                    0,
                    180
                );

                $extension = strtolower(
                    $form->attachment->extension
                );

                $originalName = $baseName
                    . '.'
                    . $extension;

                if (!$form->attachment->saveAs($savedPath)) {

                    throw new \RuntimeException(
                        'Unable to store the attachment.'
                    );
                }

                if (!chmod($savedPath, 0600)) {
                    throw new \RuntimeException(
                        'Unable to secure the attachment.'
                    );
                }

                $message->attachment_name = $originalName;

                $message->attachment_key = $key;

                $message->attachment_size =
                    $form->attachment->size;
            }

            if (!$message->save(false)) {

                throw new \RuntimeException(
                    'Unable to save the message.'
                );
            }

            $internal = $message->visibility
                === TicketMessage::VISIBILITY_INTERNAL;

            Yii::$app->db->createCommand()
                ->insert('{{%ticket_activity}}', [

                    'ticket_id' => $ticket->id,

                    'user_id' => $user->id,

                    'action' => $internal
                        ? 'internal_note'
                        : 'public_reply',

                    'description' => $internal
                        ? 'Internal note added.'
                        : 'Public reply posted.',

                    'created_at' => $now,
                ])
                ->execute();

            $transaction->commit();

            return true;
        } catch (\Throwable $exception) {

            if ($transaction->isActive) {
                $transaction->rollBack();
            }

            if (
                $savedPath !== null
                && is_file($savedPath)
            ) {
                if (!unlink($savedPath)) {
                    Yii::error(
                        'Unable to clean up a failed attachment.',
                        __METHOD__
                    );
                }
            }

            throw $exception;
        }
    }

    public static function unreadCounts(
        ActiveQuery $visibleTickets
    ): array {
        $ticketIds = (clone $visibleTickets)
            ->select('id');

        $query = (new Query())

            ->select([
                'ticket_id' => 'm.ticket_id',
                'unread' => 'COUNT(*)',
            ])

            ->from([
                'm' => '{{%ticket_message}}',
            ])

            ->leftJoin(
                ['r' => '{{%ticket_message_read}}'],

                'r.message_id = m.id
                AND r.user_id = :readerId',

                [
                    ':readerId' => Yii::$app->user->id,
                ]
            )

            ->where([
                'm.ticket_id' => $ticketIds,
                'r.message_id' => null,
            ])

            ->andWhere([
                '<>',
                'm.author_id',
                Yii::$app->user->id,
            ])

            ->groupBy('m.ticket_id');

        if (self::isClient()) {

            $query->andWhere([
                'm.visibility' =>
                TicketMessage::VISIBILITY_PUBLIC,
            ]);
        }

        $result = [];

        foreach ($query->all() as $row) {

            $result[(int) $row['ticket_id']] =
                (int) $row['unread'];
        }

        return $result;
    }

    public static function markRead(
        Ticket $ticket,
        int $throughId
    ): void {
        $messageIds = self::messageQuery($ticket)

            ->select('id')

            ->andWhere(['<=', 'id', $throughId])

            ->andWhere([
                '<>',
                'author_id',
                Yii::$app->user->id,
            ])

            ->column();

        $transaction = Yii::$app->db->beginTransaction();

        try {

            foreach ($messageIds as $messageId) {

                Yii::$app->db->createCommand()
                    ->upsert(
                        '{{%ticket_message_read}}',
                        [
                            'message_id' => $messageId,

                            'user_id' => Yii::$app->user->id,

                            'read_at' => time(),
                        ],

                        false
                    )
                    ->execute();
            }

            $transaction->commit();
        } catch (\Throwable $exception) {

            $transaction->rollBack();

            throw $exception;
        }
    }
}
