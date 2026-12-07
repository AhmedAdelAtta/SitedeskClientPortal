<?php

namespace app\controllers;

use Yii;
use app\models\Client;
use app\models\Department;
use app\models\Employee;
use app\models\Ticket;
use app\models\User;
use app\models\Website;
use app\services\TicketMessageService;
use yii\db\ActiveQuery;
use yii\db\Query;
use yii\web\Controller;

class DashboardController extends Controller
{
    public function actionIndex()
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;

        $ticketScope = Ticket::find();

        if (!Yii::$app->user->can('manageTickets')) {

            if (Yii::$app->user->can('workTickets')) {

                $ticketScope->where([
                    'assigned_to' => $user->id,
                ]);
            } else {

                $ticketScope->where('0 = 1');
            }
        }

        $recentActivity = $this->getRecentActivity(
            $ticketScope
        );

        $unreadMessages = array_sum(
            TicketMessageService::unreadCounts(
                $ticketScope
            )
        );

        if (!Yii::$app->user->can('manageClients')) {

            return $this->render('developer', [

                'employee' => $user->employee,

                'recentActivity' => $recentActivity,

                'unreadMessages' => $unreadMessages,
            ]);
        }

        $employeeCount = (int) Employee::find()->count();

        $departmentCount = (int) Department::find()->count();

        $clientCount = (int) Client::find()
            ->where([
                'status' => Client::STATUS_ACTIVE,
            ])
            ->count();

        $websiteCount = (int) Website::find()
            ->where([
                'status' => Website::STATUS_ACTIVE,
            ])
            ->count();

        $clients = Client::find()
            ->with('accountManager')
            ->where([
                'status' => Client::STATUS_ACTIVE,
            ])
            ->orderBy([
                'company_name' => SORT_ASC,
            ])
            ->limit(5)
            ->all();

        return $this->render('index', [

            'employeeCount' => $employeeCount,

            'departmentCount' => $departmentCount,

            'clientCount' => $clientCount,

            'websiteCount' => $websiteCount,

            'clients' => $clients,

            'recentActivity' => $recentActivity,

            'unreadMessages' => $unreadMessages,
        ]);
    }

    protected function getRecentActivity(
        ActiveQuery $ticketScope
    ): array {
        $ticketIds = (clone $ticketScope)
            ->select('id');

        return (new Query())

            ->select([
                'a.ticket_id',

                'a.description',

                'a.created_at',

                'u.username',

                't.subject',
            ])

            ->from([
                'a' => '{{%ticket_activity}}',
            ])

            ->innerJoin(
                ['t' => '{{%ticket}}'],
                't.id = a.ticket_id'
            )

            ->innerJoin(
                ['u' => '{{%user}}'],
                'u.id = a.user_id'
            )

            ->where([
                'a.ticket_id' => $ticketIds,
            ])

            ->orderBy([
                'a.id' => SORT_DESC,
            ])

            ->limit(6)

            ->all();
    }
}
