<?php

namespace app\services;

use Yii;
use app\models\Ticket;
use app\models\User;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\HttpException;

class TicketService
{
    public static function developers(): array
    {
        $ids = Yii::$app->authManager
            ->getUserIdsByRole('developer');

        return User::find()
            ->with('employee')
            ->where([
                'id' => $ids,
                'status' => User::STATUS_ACTIVE,
            ])
            ->andWhere(['not', ['employee_id' => null]])
            ->orderBy(['username' => SORT_ASC])
            ->all();
    }

    public static function canAssign(Ticket $ticket): bool
    {
        return Yii::$app->user->can('manageTickets')
            && in_array(
                $ticket->status,
                [
                    Ticket::STATUS_OPEN,
                    Ticket::STATUS_ASSIGNED,
                ],
                true
            );
    }

    public static function transitions(Ticket $ticket): array
    {
        $user = Yii::$app->user;

        $manager = $user->can('manageTickets');

        $developer = $user->can('workTickets')
            && (int) $ticket->assigned_to === (int) $user->id;

        if ($ticket->status === Ticket::STATUS_RESOLVED) {

            if ($manager || $user->can('portalTickets')) {

                return [
                    Ticket::STATUS_CLOSED =>
                    'Confirm resolution and close',

                    Ticket::STATUS_IN_PROGRESS =>
                    'Reopen ticket',
                ];
            }
        }

        if (!$manager && !$developer) {
            return [];
        }

        return match ($ticket->status) {

            Ticket::STATUS_ASSIGNED => [
                Ticket::STATUS_IN_PROGRESS =>
                'Start investigation',
            ],

            Ticket::STATUS_IN_PROGRESS => [
                Ticket::STATUS_WAITING =>
                'Wait for client',

                Ticket::STATUS_RESOLVED =>
                'Mark as resolved',
            ],

            Ticket::STATUS_WAITING => [
                Ticket::STATUS_IN_PROGRESS =>
                'Resume investigation',
            ],

            default => [],
        };
    }


    public static function create(Ticket $ticket): bool
    {
        $transaction = Yii::$app->db->beginTransaction();

        try {

            if (!$ticket->save()) {

                $transaction->rollBack();

                return false;
            }

            $targetHours = Ticket::responseTargetHours()[$ticket->priority];

            $dueAt = (int) $ticket->created_at
                + ($targetHours * 3600);

            $ticket->updateAttributes([
                'first_response_due_at' => $dueAt,
            ]);

            self::log(
                $ticket->id,
                'created',
                'Support request submitted.'
            );

            $transaction->commit();

            return true;
        } catch (\Throwable $exception) {

            $transaction->rollBack();

            throw $exception;
        }
    }


    public static function assign(
        Ticket $ticket,
        $developerId,
        $priority,
        $version
    ): void {
        if (!self::canAssign($ticket)) {
            throw new ForbiddenHttpException(
                'This ticket cannot be assigned.'
            );
        }

        if (
            !is_scalar($developerId)
            || !ctype_digit((string) $developerId)
        ) {
            throw new BadRequestHttpException(
                'Select a valid developer.'
            );
        }

        if (
            !is_string($priority)
            || !isset(Ticket::priorityOptions()[$priority])
        ) {
            throw new BadRequestHttpException(
                'Invalid priority.'
            );
        }

        $developer = null;

        foreach (self::developers() as $candidate) {

            if ((int) $candidate->id === (int) $developerId) {
                $developer = $candidate;
                break;
            }
        }

        if ($developer === null) {
            throw new BadRequestHttpException(
                'The selected developer is unavailable.'
            );
        }

        self::updateTicket(
            $ticket,
            [
                'assigned_to' => $developer->id,
                'priority' => $priority,
                'status' => Ticket::STATUS_ASSIGNED,
            ],
            $version,
            'assigned',
            'Assigned to '
                . $developer->employee->fullName
                . '. Priority: '
                . Ticket::priorityOptions()[$priority]
        );
    }

    public static function transition(
        Ticket $ticket,
        $target,
        $version
    ): void {
        if (
            !is_string($target)
            || !isset(self::transitions($ticket)[$target])
        ) {
            throw new ForbiddenHttpException(
                'This status transition is not permitted.'
            );
        }

        $changes = [
            'status' => $target,
        ];

        if ($target === Ticket::STATUS_RESOLVED) {

            $changes['resolved_at'] = time();
        }

        if ($target === Ticket::STATUS_CLOSED) {

            $changes['closed_at'] = time();
        }

        if ($target === Ticket::STATUS_IN_PROGRESS) {

            $changes['resolved_at'] = null;

            $changes['closed_at'] = null;
        }

        self::updateTicket(
            $ticket,
            $changes,
            $version,
            'status_changed',
            'Status changed from '
                . $ticket->statusLabel
                . ' to '
                . Ticket::statusOptions()[$target]
                . '.'
        );
    }

    private static function updateTicket(
        Ticket $ticket,
        array $changes,
        $version,
        string $action,
        string $description
    ): void {
        if (
            !is_scalar($version)
            || !ctype_digit((string) $version)
            || (int) $version !== (int) $ticket->version
        ) {
            throw new HttpException(
                409,
                'This ticket has changed. Refresh and try again.'
            );
        }

        $transaction = Yii::$app->db->beginTransaction();

        try {

            $changes['updated_at'] = time();

            $changes['version'] = (int) $ticket->version + 1;

            $affected = Ticket::updateAll(
                $changes,
                [
                    'id' => $ticket->id,
                    'version' => $ticket->version,
                ]
            );

            if ($affected !== 1) {
                throw new HttpException(
                    409,
                    'This ticket has changed. Refresh and try again.'
                );
            }

            self::log(
                $ticket->id,
                $action,
                $description
            );

            $transaction->commit();
        } catch (\Throwable $exception) {

            $transaction->rollBack();

            throw $exception;
        }
    }

    private static function log(
        int $ticketId,
        string $action,
        string $description
    ): void {
        Yii::$app->db->createCommand()
            ->insert('{{%ticket_activity}}', [
                'ticket_id' => $ticketId,

                'user_id' => Yii::$app->user->id,

                'action' => $action,

                'description' => $description,

                'created_at' => time(),
            ])
            ->execute();
    }
}
