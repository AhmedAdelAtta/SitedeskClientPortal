<?php

namespace app\controllers;

use Yii;
use app\models\Client;
use app\models\ClientUser;
use app\models\User;
use app\models\Website;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use app\models\Ticket;
use app\services\TicketMessageService;

class PortalController extends Controller
{
    public $layout = 'portal';

    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['accessPortal'],
                    ],
                ],
            ],

            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'index' => ['get'],
                    'website' => ['get'],
                ],
            ],
        ];
    }


    public function actionIndex()
    {
        $client = $this->findCurrentClient();

        $websites = Website::find()
            ->where([
                'client_id' => $client->id,
                'status' => Website::STATUS_ACTIVE,
            ])
            ->orderBy([
                'name' => SORT_ASC,
            ])
            ->all();

        $ticketCount = (int) Ticket::find()
            ->where([
                'client_id' => $client->id,
                'status' => [
                    Ticket::STATUS_OPEN,
                    Ticket::STATUS_ASSIGNED,
                    Ticket::STATUS_IN_PROGRESS,
                    Ticket::STATUS_WAITING,
                ],
            ])
            ->count();

        $unreadMessages = array_sum(
            TicketMessageService::unreadCounts(
                Ticket::find()->where([
                    'client_id' => $client->id,
                ])
            )
        );
        return $this->render('index', [
            'client' => $client,
            'websites' => $websites,
            'ticketCount' => $ticketCount,
            'unreadMessages' => $unreadMessages,
        ]);
    }


    public function actionWebsite($id)
    {
        $client = $this->findCurrentClient();

        if (
            !is_scalar($id)
            || !ctype_digit((string) $id)
        ) {
            throw new NotFoundHttpException(
                'Website not found.'
            );
        }

        $website = Website::findOne([
            'id' => (int) $id,

            'client_id' => $client->id,

            'status' => Website::STATUS_ACTIVE,
        ]);

        if ($website === null) {
            throw new NotFoundHttpException(
                'Website not found.'
            );
        }

        return $this->render('website', [
            'client' => $client,
            'website' => $website,
        ]);
    }

    protected function findCurrentClient(): Client
    {
        /** @var User|null $user */
        $user = Yii::$app->user->identity;

        if ($user === null || $user->employee_id !== null) {
            throw new ForbiddenHttpException(
                'A client account is required.'
            );
        }

        $membership = ClientUser::findOne([
            'user_id' => $user->id,
        ]);

        if ($membership === null) {
            throw new ForbiddenHttpException(
                'No client account has been assigned.'
            );
        }

        $client = Client::find()
            ->with('accountManager')
            ->where([
                'id' => $membership->client_id,
                'status' => Client::STATUS_ACTIVE,
            ])
            ->one();

        if ($client === null) {
            throw new ForbiddenHttpException(
                'This client account is unavailable.'
            );
        }

        return $client;
    }
}
