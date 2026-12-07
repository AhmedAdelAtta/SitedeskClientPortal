<?php

namespace app\controllers;

use Yii;
use yii\db\Query;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\Response;
use yii\web\HttpException;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

class WebrtcSignalController extends Controller
{
    private const TABLE = '{{%webrtc_room}}';

    private const ROOM_LIFETIME = 1800;

    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,

                'actions' => [
                    'index' => ['get'],
                    'create' => ['post'],
                    'join' => ['post'],
                    'answer' => ['post'],
                    'poll' => ['post'],
                    'end' => ['post'],
                ],
            ],
        ];
    }

    public function beforeAction($action)
    {
        if ($action->id !== 'index') {

            Yii::$app->response->format =
                Response::FORMAT_JSON;

            Yii::$app->response->headers->set(
                'Cache-Control',
                'no-store'
            );
        }

        if (
            !YII_ENV_DEV
            || !Yii::$app->user->can('manageTeam')
        ) {
            throw new ForbiddenHttpException();
        }

        return parent::beforeAction($action);
    }

    public function actionIndex()
    {
        return $this->render('index');
    }

    public function actionCreate()
    {
        $offer = $this->readSdp();

        $roomCode = bin2hex(random_bytes(16));

        $token = bin2hex(random_bytes(32));

        $now = time();

        Yii::$app->db->createCommand()
            ->insert(self::TABLE, [
                'owner_id' => Yii::$app->user->id,

                'room_code' => $roomCode,

                'caller_token_hash' =>
                hash('sha256', $token),

                'offer_sdp' => $offer,

                'created_at' => $now,

                'expires_at' =>
                $now + self::ROOM_LIFETIME,
            ])
            ->execute();

        return [
            'roomCode' => $roomCode,

            'token' => $token,

            'role' => 'caller',

            'status' => 'waiting',
        ];
    }

    public function actionJoin()
    {
        $room = $this->findRoom();

        if (
            $this->isEnded($room)
            || $room['receiver_token_hash'] !== null
        ) {
            throw new HttpException(
                409,
                'Room is unavailable or already occupied.'
            );
        }

        $token = bin2hex(random_bytes(32));

        // Claim the receiver slot atomically.
        $affected = Yii::$app->db->createCommand()

            ->update(
                self::TABLE,

                [
                    'receiver_token_hash' =>
                    hash('sha256', $token),
                ],

                [
                    'and',

                    [
                        'id' => $room['id'],

                        'owner_id' => Yii::$app->user->id,

                        'receiver_token_hash' => null,

                        'ended_at' => null,
                    ],

                    ['>', 'expires_at', time()],
                ]
            )

            ->execute();

        if ($affected !== 1) {
            throw new HttpException(
                409,
                'The receiver slot is no longer available.'
            );
        }

        return [
            'roomCode' => $room['room_code'],

            'token' => $token,

            'role' => 'receiver',

            'offer' => $room['offer_sdp'],

            'status' => 'joined',
        ];
    }

    public function actionAnswer()
    {
        [$room, $role] = $this->participant();

        if ($role !== 'receiver') {
            throw new ForbiddenHttpException(
                'Only the receiver can submit an answer.'
            );
        }

        if ($this->isEnded($room)) {
            throw new HttpException(
                409,
                'The room has ended.'
            );
        }

        $answer = $this->readSdp();

        $affected = Yii::$app->db->createCommand()

            ->update(
                self::TABLE,

                ['answer_sdp' => $answer],

                [
                    'and',

                    [
                        'id' => $room['id'],

                        'receiver_token_hash' =>
                        $room['receiver_token_hash'],

                        'answer_sdp' => null,

                        'ended_at' => null,
                    ],

                    ['>', 'expires_at', time()],
                ]
            )

            ->execute();

        if ($affected !== 1) {
            throw new HttpException(
                409,
                'An answer already exists or the room has ended.'
            );
        }

        return [
            'status' => 'answered',
        ];
    }

    public function actionPoll()
    {
        [$room, $role] = $this->participant();

        if ($this->isEnded($room)) {
            return [
                'status' => 'ended',
            ];
        }

        $status = 'waiting';

        if ($room['receiver_token_hash'] !== null) {
            $status = 'joined';
        }

        if ($room['answer_sdp'] !== null) {
            $status = 'answered';
        }

        return [
            'status' => $status,

            // Only the caller needs the answer.
            'answer' => $role === 'caller'
                ? $room['answer_sdp']
                : null,
        ];
    }

    public function actionEnd()
    {
        [$room, $role] = $this->participant();

        Yii::$app->db->createCommand()

            ->update(
                self::TABLE,

                [
                    'ended_at' => time(),

                    // Remove sensitive signaling data.
                    'offer_sdp' => null,

                    'answer_sdp' => null,
                ],

                [
                    'id' => $room['id'],

                    'ended_at' => null,
                ]
            )

            ->execute();

        return [
            'status' => 'ended',
        ];
    }

    private function findRoom(): array
    {
        $code = Yii::$app->request
            ->post('roomCode');

        if (
            !is_string($code)
            || !preg_match('/^[a-f0-9]{32}$/D', $code)
        ) {
            throw new BadRequestHttpException(
                'Invalid room code.'
            );
        }

        $room = (new Query())

            ->from(self::TABLE)

            ->where([
                'room_code' => $code,

                'owner_id' => Yii::$app->user->id,
            ])

            ->one();

        if (!$room) {
            throw new NotFoundHttpException(
                'Room not found.'
            );
        }

        return $room;
    }

    private function participant(): array
    {
        $room = $this->findRoom();

        $token = Yii::$app->request
            ->post('token');

        if (
            !is_string($token)
            || !preg_match('/^[a-f0-9]{64}$/D', $token)
        ) {
            throw new ForbiddenHttpException(
                'Invalid participant token.'
            );
        }

        $hash = hash('sha256', $token);

        if (hash_equals(
            $room['caller_token_hash'],
            $hash
        )) {
            return [$room, 'caller'];
        }

        if (
            $room['receiver_token_hash'] !== null
            && hash_equals(
                $room['receiver_token_hash'],
                $hash
            )
        ) {
            return [$room, 'receiver'];
        }

        throw new ForbiddenHttpException(
            'You are not a participant in this room.'
        );
    }

    private function isEnded(array $room): bool
    {
        return $room['ended_at'] !== null

            || (int) $room['expires_at'] <= time();
    }

    private function readSdp(): string
    {
        $sdp = Yii::$app->request
            ->post('sdp');

        if (
            !is_string($sdp)

            || !str_starts_with($sdp, 'v=0')

            || strlen($sdp) > 48000
        ) {
            throw new BadRequestHttpException(
                'Invalid or oversized SDP description.'
            );
        }

        return $sdp;
    }
}
