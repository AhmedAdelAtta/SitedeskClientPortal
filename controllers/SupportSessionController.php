<?php

namespace app\controllers;

use Yii;
use app\services\SupportSessionService as Sessions;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\Response;

class SupportSessionController extends Controller
{
    public function behaviors()
    {
        return ['verbs' => [
            'class' => VerbFilter::class,
            'actions' => [
                'index' => ['get'], 'state' => ['post'], 'create' => ['post'],
                'accept' => ['post'], 'answer' => ['post'], 'end' => ['post'],
            ],
        ]];
    }

    public function beforeAction($action)
    {
        Yii::$app->response->headers->set('Cache-Control', 'private, no-store');
        if ($action->id !== 'index') {
            Yii::$app->response->format = Response::FORMAT_JSON;
        }
        if (!Yii::$app->user->can('portalTickets') && !Yii::$app->user->can('workTickets')) {
            throw new ForbiddenHttpException();
        }
        return parent::beforeAction($action);
    }

    public function actionIndex($ticketId)
    {
        $data = Sessions::withTicket($ticketId, static fn ($ticket, $role, $eligible, $room) => [
            'ticket' => $ticket, 'role' => $role,
        ]);
        $this->layout = $data['role'] === 'client' ? 'portal' : 'main';
        return $this->render('index', $data);
    }

    public function actionState($ticketId)
    {
        $request = Yii::$app->request;
        $sessionId = $request->post('sessionId');
        if ($sessionId !== null) {
            $sessionId = Sessions::id($sessionId);
        }
        return Sessions::withTicket($ticketId, static fn ($ticket, $role, $eligible, $room) =>
            Sessions::state($ticket, $role, $eligible, $room, $sessionId,
                $request->post('connected') === '1', $request->post('wantAnswer') === '1'));
    }

    public function actionCreate($ticketId)
    {
        return Sessions::withTicket($ticketId, static fn ($ticket, $role, $eligible, $room) =>
            Sessions::create($ticket, $role, $eligible, $room, Yii::$app->request->post('sdp')));
    }

    public function actionAccept($ticketId)
    {
        return Sessions::withTicket($ticketId, static fn ($ticket, $role, $eligible, $room) =>
            Sessions::accept($role, $room, Yii::$app->request->post('sessionId')));
    }

    public function actionAnswer($ticketId)
    {
        return Sessions::withTicket($ticketId, static fn ($ticket, $role, $eligible, $room) =>
            Sessions::answer($role, $room, Yii::$app->request->post('sessionId'), Yii::$app->request->post('sdp')));
    }

    public function actionEnd($ticketId)
    {
        return Sessions::withTicket($ticketId, static fn ($ticket, $role, $eligible, $room) =>
            Sessions::end($room, Yii::$app->request->post('sessionId')));
    }
}
