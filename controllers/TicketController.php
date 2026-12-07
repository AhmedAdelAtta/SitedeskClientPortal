<?php

namespace app\controllers;

use Yii;
use app\models\Client;
use app\models\ClientUser;
use app\models\Ticket;
use app\models\Website;
use app\services\TicketService;
use yii\data\ActiveDataProvider;
use yii\db\Query;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use app\models\TicketMessage;
use app\models\TicketMessageForm;
use app\services\TicketMessageService;
use yii\web\UploadedFile;
use yii\web\BadRequestHttpException;

class TicketController extends Controller
{
    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,

                'actions' => [
                    'index' => ['get'],
                    'view' => ['get'],
                    'create' => ['get', 'post'],
                    'assign' => ['post'],
                    'transition' => ['post'],

                    'reply' => ['post'],
                    'download' => ['get'],
                    'read' => ['post'],
                ],
            ],
        ];
    }

    public function beforeAction($action)
    {
        if (Yii::$app->user->can('portalTickets')) {
            $this->layout = 'portal';
        }

        return parent::beforeAction($action);
    }

    public function actionIndex()
    {
        $request = Yii::$app->request;

        $search = $request->get('q', '');

        $search = is_string($search)
            ? trim(mb_substr($search, 0, 200))
            : '';

        $status = $request->get('status', '');

        $status = is_string($status)
            && isset(Ticket::statusOptions()[$status])
            ? $status
            : '';

        $priority = $request->get('priority', '');

        $priority = is_string($priority)
            && isset(Ticket::priorityOptions()[$priority])
            ? $priority
            : '';

        $query = $this->visibleTickets();
        $unreadByTicket = TicketMessageService::unreadCounts(
            clone $query
        );

        $statsQuery = clone $query;

        $total = (int) (clone $statsQuery)->count();

        $open = (int) (clone $statsQuery)
            ->andWhere([
                'status' => [
                    Ticket::STATUS_OPEN,
                    Ticket::STATUS_ASSIGNED,
                    Ticket::STATUS_IN_PROGRESS,
                    Ticket::STATUS_WAITING,
                ],
            ])
            ->count();

        $resolved = (int) (clone $statsQuery)
            ->andWhere([
                'status' => [
                    Ticket::STATUS_RESOLVED,
                    Ticket::STATUS_CLOSED,
                ],
            ])
            ->count();

        if ($search !== '') {

            if (preg_match('/^SD-([0-9]+)$/i', $search, $match)) {

                $query->andWhere([
                    'id' => (int) $match[1],
                ]);
            } else {

                $query->andWhere([
                    'or',
                    ['like', 'subject', $search],
                    ['like', 'description', $search],
                ]);
            }
        }

        $query->andFilterWhere([
            'status' => $status,
            'priority' => $priority,
        ]);

        $query->with([
            'client',
            'website',
            'assignee.employee',
        ]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,

            'pagination' => [
                'pageSize' => 10,
                'pageSizeLimit' => [10, 10],
            ],

            'sort' => [
                'defaultOrder' => [
                    'created_at' => SORT_DESC,
                    'id' => SORT_DESC,
                ],
            ],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'search' => $search,
            'status' => $status,
            'priority' => $priority,
            'total' => $total,
            'open' => $open,
            'resolved' => $resolved,
            'unreadByTicket' => $unreadByTicket,
            'unreadTotal' => array_sum($unreadByTicket),
        ]);
    }

    public function actionCreate()
    {
        if (!Yii::$app->user->can('portalTickets')) {
            throw new ForbiddenHttpException();
        }

        $client = $this->currentClient();

        $websites = ArrayHelper::map(
            Website::find()
                ->where([
                    'client_id' => $client->id,
                    'status' => Website::STATUS_ACTIVE,
                ])
                ->orderBy(['name' => SORT_ASC])
                ->all(),
            'id',
            'name'
        );

        $model = new Ticket();

        $model->priority = 'medium';

        $model->status = Ticket::STATUS_OPEN;

        $model->version = 0;

        $model->client_id = $client->id;

        $model->created_by = Yii::$app->user->id;

        $websiteId = Yii::$app->request
            ->get('website_id');

        if (
            is_scalar($websiteId)
            && ctype_digit((string) $websiteId)
            && isset($websites[(int) $websiteId])
        ) {
            $model->website_id = (int) $websiteId;
        }

        if ($model->load(Yii::$app->request->post())) {

            if ($model->validate()) {

                if (!isset($websites[$model->website_id])) {

                    $model->addError(
                        'website_id',
                        'Select an authorized active website.'
                    );
                } elseif (TicketService::create($model)) {

                    Yii::$app->session->setFlash(
                        'success',
                        'Your support request has been submitted.'
                    );

                    return $this->redirect([
                        'view',
                        'id' => $model->id,
                    ]);
                }
            }
        }

        return $this->render('create', [
            'model' => $model,
            'websites' => $websites,
        ]);
    }


    public function actionView($id)
    {
        return $this->renderTicket(
            $this->findModel($id),
            new TicketMessageForm()
        );
    }

    protected function renderTicket(
        Ticket $ticket,
        TicketMessageForm $messageForm
    ) {
        $developers = [];

        if (TicketService::canAssign($ticket)) {

            foreach (TicketService::developers() as $developer) {

                $developers[$developer->id] =
                    $developer->employee->fullName;
            }
        }

        $isClient = Yii::$app->user->can('portalTickets');

        $activity = [];

        if (!$isClient) {

            $activity = (new Query())

                ->select([
                    'a.*',
                    'u.username',
                ])

                ->from([
                    'a' => '{{%ticket_activity}}',
                ])

                ->leftJoin(
                    ['u' => '{{%user}}'],
                    'u.id = a.user_id'
                )

                ->where([
                    'a.ticket_id' => $ticket->id,
                ])

                ->orderBy([
                    'a.id' => SORT_DESC,
                ])

                ->all();
        }

        $messages = TicketMessageService::messages($ticket);

        $unreadCounts = TicketMessageService::unreadCounts(
            $this->visibleTickets()
                ->andWhere(['id' => $ticket->id])
        );

        return $this->render('view', [
            'ticket' => $ticket,

            'developers' => $developers,

            'transitions' => TicketService::transitions($ticket),

            'activity' => $activity,

            'isClient' => $isClient,

            'messages' => $messages,

            'messageForm' => $messageForm,

            'unreadCount' => $unreadCounts[$ticket->id] ?? 0,
        ]);
    }


    public function actionAssign($id)
    {
        if (!Yii::$app->user->can('manageTickets')) {
            throw new ForbiddenHttpException();
        }

        $ticket = $this->findModel($id);

        TicketService::assign(
            $ticket,
            Yii::$app->request->post('developer_id'),
            Yii::$app->request->post('priority'),
            Yii::$app->request->post('version')
        );

        Yii::$app->session->setFlash(
            'success',
            'Ticket assignment updated.'
        );

        return $this->redirect([
            'view',
            'id' => $ticket->id,
        ]);
    }

    public function actionTransition($id)
    {
        $ticket = $this->findModel($id);

        TicketService::transition(
            $ticket,
            Yii::$app->request->post('status'),
            Yii::$app->request->post('version')
        );

        Yii::$app->session->setFlash(
            'success',
            'Ticket status updated.'
        );

        return $this->redirect([
            'view',
            'id' => $ticket->id,
        ]);
    }

    protected function visibleTickets()
    {
        $query = Ticket::find();

        if (Yii::$app->user->can('portalTickets')) {

            return $query->where([
                'client_id' => $this->currentClient()->id,
            ]);
        }

        if (Yii::$app->user->can('manageTickets')) {
            return $query;
        }

        if (Yii::$app->user->can('workTickets')) {

            return $query->where([
                'assigned_to' => Yii::$app->user->id,
            ]);
        }

        throw new ForbiddenHttpException();
    }

    protected function currentClient(): Client
    {
        if (Yii::$app->user->identity->employee_id !== null) {
            throw new ForbiddenHttpException(
                'A client account is required.'
            );
        }

        $membership = ClientUser::findOne([
            'user_id' => Yii::$app->user->id,
        ]);

        if ($membership === null) {
            throw new ForbiddenHttpException(
                'No client membership found.'
            );
        }

        $client = Client::findOne([
            'id' => $membership->client_id,
            'status' => Client::STATUS_ACTIVE,
        ]);

        if ($client === null) {
            throw new ForbiddenHttpException(
                'Client account is unavailable.'
            );
        }

        return $client;
    }

    protected function findModel($id): Ticket
    {
        if (
            !is_scalar($id)
            || !ctype_digit((string) $id)
        ) {
            throw new NotFoundHttpException(
                'Ticket not found.'
            );
        }

        $ticket = $this->visibleTickets()
            ->andWhere([
                'id' => (int) $id,
            ])
            ->with([
                'client',
                'website',
                'creator',
                'assignee.employee',
            ])
            ->one();

        if ($ticket === null) {
            throw new NotFoundHttpException(
                'Ticket not found.'
            );
        }

        return $ticket;
    }


    public function actionReply($id)
    {
        $ticket = $this->findModel($id);

        $form = new TicketMessageForm();

        if (!$form->load(Yii::$app->request->post())) {

            throw new BadRequestHttpException(
                'Invalid message submission.'
            );
        }

        $form->attachment = UploadedFile::getInstance(
            $form,
            'attachment'
        );

        if (TicketMessageService::post($ticket, $form)) {

            Yii::$app->session->setFlash(
                'success',
                'Message posted successfully.'
            );

            return $this->redirect([
                'view',
                'id' => $ticket->id,
                '#' => 'conversation',
            ]);
        }

        return $this->renderTicket($ticket, $form);
    }


    public function actionDownload($id)
    {
        if (
            !is_scalar($id)
            || !ctype_digit((string) $id)
        ) {

            throw new NotFoundHttpException(
                'Attachment not found.'
            );
        }

        $message = TicketMessage::findOne([
            'id' => (int) $id,
        ]);

        if ($message === null) {

            throw new NotFoundHttpException(
                'Attachment not found.'
            );
        }

        // Enforce ticket-level authorization.
        $this->findModel($message->ticket_id);

        // Enforce message-level authorization.
        if (
            TicketMessageService::isClient()
            && $message->visibility
            !== TicketMessage::VISIBILITY_PUBLIC
        ) {

            throw new NotFoundHttpException(
                'Attachment not found.'
            );
        }

        if (
            !$message->attachment_key
            || !preg_match(
                '/^[a-f0-9]{64}$/D',
                $message->attachment_key
            )
        ) {

            throw new NotFoundHttpException(
                'Attachment not found.'
            );
        }

        $path = TicketMessageService::storagePath()
            . DIRECTORY_SEPARATOR
            . $message->attachment_key;

        if (
            !is_file($path)
            || !is_readable($path)
            || is_link($path)
        ) {

            throw new NotFoundHttpException(
                'Attachment not found.'
            );
        }

        $response = Yii::$app->response;

        $response->headers->set(
            'X-Content-Type-Options',
            'nosniff'
        );

        $response->headers->set(
            'Cache-Control',
            'private, no-store'
        );

        return $response->sendFile(
            $path,
            $message->attachment_name,
            [
                'mimeType' => 'application/octet-stream',
                'inline' => false,
            ]
        );
    }


    public function actionRead($id)
    {
        $ticket = $this->findModel($id);

        $throughId = Yii::$app->request->post('through_id');

        if (
            !is_scalar($throughId)
            || !ctype_digit((string) $throughId)
        ) {

            throw new BadRequestHttpException(
                'Invalid message reference.'
            );
        }

        TicketMessageService::markRead(
            $ticket,
            (int) $throughId
        );

        return $this->redirect([
            'view',
            'id' => $ticket->id,
            '#' => 'conversation',
        ]);
    }
}
