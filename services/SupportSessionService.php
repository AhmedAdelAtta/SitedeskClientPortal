<?php

namespace app\services;

use Yii;
use app\models\Client;
use app\models\ClientUser;
use app\models\Ticket;
use app\models\User;
use yii\db\Query;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\HttpException;
use yii\web\NotFoundHttpException;

/** Business rules and persistence for ticket-bound, one-to-one support calls. */
class SupportSessionService
{
    private const TABLE = '{{%support_session}}';
    private const LIFETIME = 1800;

    private static function clientAccount(Ticket $ticket): ?User
    {
        $user = User::findOne([
            'id' => $ticket->created_by,
            'status' => User::STATUS_ACTIVE,
            'employee_id' => null,
        ]);
        if (!$user || !Yii::$app->authManager->checkAccess($user->id, 'portalTickets')) {
            return null;
        }
        if (!ClientUser::find()->where([
            'user_id' => $user->id, 'client_id' => $ticket->client_id,
        ])->exists()) {
            return null;
        }
        return $user;
    }

    private static function developerAccount(Ticket $ticket): ?User
    {
        if (!$ticket->assigned_to) {
            return null;
        }
        $user = User::findOne([
            'id' => $ticket->assigned_to, 'status' => User::STATUS_ACTIVE,
        ]);
        return $user && $user->employee_id !== null
            && Yii::$app->authManager->checkAccess($user->id, 'workTickets')
            ? $user : null;
    }

    /** Only the original requester and current assignee may enter this room. */
    public static function role(Ticket $ticket): ?string
    {
        $identity = Yii::$app->user->identity;
        if (!$identity || !Client::find()->where([
            'id' => $ticket->client_id, 'status' => Client::STATUS_ACTIVE,
        ])->exists()) {
            return null;
        }
        if ((int) $ticket->created_by === (int) $identity->id && self::clientAccount($ticket)) {
            return 'client';
        }
        if ((int) $ticket->assigned_to === (int) $identity->id && self::developerAccount($ticket)) {
            return 'developer';
        }
        return null;
    }

    public static function canOpen(Ticket $ticket): bool
    {
        return self::role($ticket) !== null;
    }

    private static function eligible(Ticket $ticket): bool
    {
        return $ticket->status === Ticket::STATUS_IN_PROGRESS
            && self::clientAccount($ticket) !== null
            && self::developerAccount($ticket) !== null;
    }

    public static function id($value): int
    {
        if ((!is_string($value) && !is_int($value)) || !ctype_digit((string) $value)
            || strlen((string) $value) > 10 || (int) $value < 1 || (int) $value > 2147483647) {
            throw new NotFoundHttpException('Session or ticket not found.');
        }
        return (int) $value;
    }

    /** Serialize room creation, acceptance and closure by locking the parent ticket. */
    public static function withTicket($ticketId, callable $operation)
    {
        $id = self::id($ticketId);
        return Yii::$app->db->transaction(function () use ($id, $operation) {
            $ticket = Ticket::findBySql(
                'SELECT * FROM {{%ticket}} WHERE [[id]] = :id FOR UPDATE',
                [':id' => $id]
            )->one();
            if (!$ticket || !($role = self::role($ticket))) {
                throw new NotFoundHttpException('Support session not found.');
            }
            $eligible = self::eligible($ticket);
            $room = (new Query())->from(self::TABLE)->where([
                'ticket_id' => $ticket->id, 'ended_at' => null,
            ])->one();
            if ($room) {
                $expired = (int) $room['expires_at'] <= time();
                $pairChanged = (int) $room['requester_id'] !== (int) $ticket->created_by
                    || (int) $room['developer_id'] !== (int) $ticket->assigned_to;
                if ($expired || !$eligible || $pairChanged) {
                    self::finish($room, $expired ? 'expired' : 'ticket_changed',
                        $expired ? (int) $room['expires_at'] : time());
                    $room = null;
                }
            }
            return $operation($ticket, $role, $eligible, $room ?: null);
        });
    }

    private static function update(array $room, array $values): void
    {
        Yii::$app->db->createCommand()->update(self::TABLE, $values, ['id' => $room['id']])->execute();
    }

    private static function finish(array $room, string $reason, int $at): void
    {
        self::update($room, [
            'ended_at' => $at, 'ended_reason' => $reason,
            'offer_sdp' => null, 'answer_sdp' => null,
        ]);
    }

    private static function requireRoom(?array $room, $sessionId): array
    {
        $id = self::id($sessionId);
        if (!$room || (int) $room['id'] !== $id) {
            throw new HttpException(409, 'This session is no longer active. Refresh the page.');
        }
        return $room;
    }

    private static function sdp($value): string
    {
        if (!is_string($value) || !str_starts_with($value, 'v=0') || strlen($value) > 48000) {
            throw new BadRequestHttpException('Invalid or oversized SDP.');
        }
        return $value;
    }

    public static function create(Ticket $ticket, string $role, bool $eligible, ?array $room, $offer): array
    {
        if ($role !== 'client') {
            throw new ForbiddenHttpException('Only the client requester can start a session.');
        }
        if (!$eligible || $room) {
            throw new HttpException(409, 'The ticket is not ready or already has an active session.');
        }
        $now = time();
        Yii::$app->db->createCommand()->insert(self::TABLE, [
            'ticket_id' => $ticket->id,
            'requester_id' => $ticket->created_by,
            'developer_id' => $ticket->assigned_to,
            'offer_sdp' => self::sdp($offer),
            'created_at' => $now,
            'expires_at' => $now + self::LIFETIME,
        ])->execute();
        return ['sessionId' => (int) Yii::$app->db->getLastInsertID()];
    }

    public static function accept(string $role, ?array $room, $sessionId): array
    {
        if ($role !== 'developer') {
            throw new ForbiddenHttpException('Only the assigned developer can accept.');
        }
        $room = self::requireRoom($room, $sessionId);
        if ($room['accepted_at'] !== null) {
            throw new HttpException(409, 'This invitation has already been accepted.');
        }
        self::update($room, ['accepted_at' => time()]);
        return ['sessionId' => (int) $room['id'], 'offer' => $room['offer_sdp']];
    }

    public static function answer(string $role, ?array $room, $sessionId, $answer): array
    {
        if ($role !== 'developer') {
            throw new ForbiddenHttpException();
        }
        $room = self::requireRoom($room, $sessionId);
        if ($room['accepted_at'] === null || $room['answer_sdp'] !== null) {
            throw new HttpException(409, 'This session cannot receive another answer.');
        }
        self::update($room, ['answer_sdp' => self::sdp($answer)]);
        return ['ok' => true];
    }

    public static function end(?array $room, $sessionId): array
    {
        $id = self::id($sessionId);
        // Ending an already-closed session is harmless; never end a newer one.
        if ($room && (int) $room['id'] === $id) {
            self::finish($room, 'participant_ended', time());
        }
        return ['ok' => true];
    }

    public static function state(Ticket $ticket, string $role, bool $eligible, ?array $room, $sessionId, bool $connected, bool $wantAnswer): array
    {
        $active = null;
        if ($room) {
            $same = $sessionId !== null && (string) $room['id'] === (string) $sessionId;
            if ($same && $connected && $room['answer_sdp'] !== null) {
                $field = $role === 'client' ? 'requester_connected_at' : 'developer_connected_at';
                if ($room[$field] === null) {
                    $room[$field] = time();
                    self::update($room, [$field => $room[$field]]);
                }
                if ($room['connected_at'] === null && $room['requester_connected_at'] !== null && $room['developer_connected_at'] !== null) {
                    $room['connected_at'] = max((int) $room['requester_connected_at'], (int) $room['developer_connected_at']);
                    self::update($room, ['connected_at' => $room['connected_at']]);
                }
            }
            $active = [
                'id' => (int) $room['id'],
                'status' => $room['connected_at'] !== null ? 'connected_reported'
                    : ($room['answer_sdp'] !== null ? 'answered'
                        : ($room['accepted_at'] !== null ? 'accepted' : 'invited')),
                'expiresAt' => (int) $room['expires_at'],
            ];
            if ($role === 'client' && $same && $wantAnswer) {
                $active['answer'] = $room['answer_sdp'];
            }
        }
        $history = (new Query())->select([
            's.id', 's.created_at', 's.accepted_at', 's.connected_at', 's.ended_at', 's.ended_reason',
            'requester' => 'r.username', 'developer' => 'd.username',
        ])->from(['s' => self::TABLE])
            ->innerJoin(['r' => '{{%user}}'], 'r.id = s.requester_id')
            ->innerJoin(['d' => '{{%user}}'], 'd.id = s.developer_id')
            ->where(['s.ticket_id' => $ticket->id,
                $role === 'client' ? 's.requester_id' : 's.developer_id' => Yii::$app->user->id])
            ->andWhere(['not', ['s.ended_at' => null]])
            ->orderBy(['s.id' => SORT_DESC])->limit(10)->all();
        return ['eligible' => $eligible, 'active' => $active, 'history' => $history];
    }
}
