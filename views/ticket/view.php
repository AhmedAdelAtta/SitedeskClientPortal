<?php

use app\models\Ticket;
use app\services\TicketService;
use yii\helpers\Html;
use app\models\TicketMessage;
use app\models\TicketMessageForm;

/** @var yii\web\View $this */
/** @var Ticket $ticket */
/** @var array $developers */
/** @var array $transitions */
/** @var array $activity */
/** @var bool $isClient */
/** @var TicketMessage[] $messages */
/** @var TicketMessageForm $messageForm */
/** @var int $unreadCount */

$this->title = $ticket->reference;

$this->params['breadcrumbs'][] = [
    'label' => 'Support Tickets',
    'url' => ['/ticket/index'],
];

$this->params['breadcrumbs'][] = $this->title;

?>

<div class="sd-ticket-profile">

    <?php if ($isClient): ?>

        <div class="sd-portal-back">

            <?= Html::a(
                '← Back to support requests',
                ['/ticket/index'],
                ['class' => 'sd-profile-link']
            ) ?>

        </div>

    <?php endif; ?>

    <div class="sd-page-heading">

        <div>

            <span class="sd-eyebrow">

                <?= Html::encode($ticket->reference) ?>

                &middot; SUPPORT REQUEST

            </span>

            <h1>
                <?= Html::encode($ticket->subject) ?>
            </h1>

            <p>

                <?= Html::encode(
                    $ticket->website->name
                ) ?>

                &middot;

                Created <?= Html::encode(
                            date('d M Y, H:i', $ticket->created_at)
                        ) ?>

            </p>

        </div>

        <div class="sd-ticket-heading-badges">

            <span class="sd-ticket-badge
                sd-priority-<?= Html::encode(
                                $ticket->priority
                            ) ?>">

                <?= Html::encode(
                    $ticket->priorityLabel
                ) ?>

            </span>

            <span class="sd-ticket-badge
                sd-ticket-status-<?= Html::encode(
                                        $ticket->status
                                    ) ?>">

                <?= Html::encode(
                    $ticket->statusLabel
                ) ?>

            </span>

        </div>

    </div>

    <div class="sd-profile-grid">

        <div>

            <section class="sd-panel sd-form-section">

                <div class="sd-panel-header">

                    <div>

                        <h2>Issue description</h2>

                        <p>Original support request</p>

                    </div>

                </div>

                <div class="sd-form-body">

                    <div class="sd-ticket-description">

                        <?= nl2br(
                            Html::encode($ticket->description)
                        ) ?>

                    </div>

                </div>

            </section>

            <?= $this->render('_conversation', [
                'ticket' => $ticket,

                'messages' => $messages,

                'messageForm' => $messageForm,

                'isClient' => $isClient,

                'unreadCount' => $unreadCount,
            ]) ?>

            <?php if (!$isClient): ?>

                <section class="sd-panel sd-form-section">

                    <div class="sd-panel-header">

                        <div>

                            <h2>Activity history</h2>

                            <p>Internal audit trail</p>

                        </div>

                    </div>

                    <div class="sd-form-body">

                        <?php foreach ($activity as $event): ?>

                            <div class="sd-activity-item">

                                <div class="sd-activity-marker"></div>

                                <div>

                                    <strong>

                                        <?= Html::encode(
                                            $event['description']
                                        ) ?>

                                    </strong>

                                    <small>

                                        <?= Html::encode(
                                            $event['username']
                                        ) ?>

                                        &middot;

                                        <?= Html::encode(
                                            date(
                                                'd M Y, H:i',
                                                $event['created_at']
                                            )
                                        ) ?>

                                    </small>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </section>

            <?php endif; ?>

        </div>

        <div>

            <section class="sd-panel sd-form-section">

                <div class="sd-panel-header">

                    <h2>Ticket details</h2>

                </div>

                <div class="sd-form-body">

                    <div class="sd-client-info">

                        <span>Client</span>

                        <strong>
                            <?= Html::encode(
                                $ticket->client->company_name
                            ) ?>
                        </strong>

                    </div>

                    <hr>

                    <div class="sd-client-info">

                        <span>Affected website</span>

                        <strong>
                            <?= Html::encode(
                                $ticket->website->name
                            ) ?>
                        </strong>

                    </div>

                    <hr>

                    <div class="sd-client-info">

                        <span>Assigned developer</span>

                        <strong>

                            <?= Html::encode(
                                $ticket->assignee?->employee?->fullName
                                    ?? 'Awaiting assignment'
                            ) ?>

                        </strong>

                    </div>

                    <hr>

                    <div class="sd-client-info">

                        <span>Last updated</span>

                        <strong>

                            <?= Html::encode(
                                date(
                                    'd M Y, H:i',
                                    $ticket->updated_at
                                )
                            ) ?>

                        </strong>

                    </div>

                </div>

            </section>
            <?= $this->render('_sla', [
                'ticket' => $ticket,
            ]) ?>

            <?= $this->render('//support-session/_ticket-panel', [
                'ticket' => $ticket,
            ]) ?>
            <?php if (TicketService::canAssign($ticket)): ?>

                <section class="sd-panel sd-form-section">

                    <div class="sd-panel-header">

                        <h2>Ticket assignment</h2>

                    </div>

                    <div class="sd-form-body">

                        <?= Html::beginForm(
                            [
                                '/ticket/assign',
                                'id' => $ticket->id,
                            ],
                            'post'
                        ) ?>

                        <?= Html::hiddenInput(
                            'version',
                            $ticket->version
                        ) ?>

                        <?= Html::label(
                            'Developer',
                            'ticket-developer'
                        ) ?>

                        <?= Html::dropDownList(
                            'developer_id',
                            $ticket->assigned_to,
                            $developers,
                            [
                                'id' => 'ticket-developer',
                                'class' => 'form-select mb-3',
                                'prompt' => 'Select developer',
                                'required' => true,
                            ]
                        ) ?>

                        <?= Html::label(
                            'Priority',
                            'ticket-priority'
                        ) ?>

                        <?= Html::dropDownList(
                            'priority',
                            $ticket->priority,
                            Ticket::priorityOptions(),
                            [
                                'id' => 'ticket-priority',
                                'class' => 'form-select mb-3',
                            ]
                        ) ?>

                        <?= Html::submitButton(
                            'Save Assignment',
                            [
                                'class' =>
                                'btn sd-primary-button w-100',
                                'disabled' => empty($developers),
                            ]
                        ) ?>

                        <?= Html::endForm() ?>

                    </div>

                </section>

            <?php endif; ?>

            <?php if (!empty($transitions)): ?>

                <section class="sd-panel sd-form-section">

                    <div class="sd-panel-header">

                        <h2>Available actions</h2>

                    </div>

                    <div class="sd-form-body">

                        <?php foreach ($transitions as $status => $label): ?>

                            <?= Html::beginForm(
                                [
                                    '/ticket/transition',
                                    'id' => $ticket->id,
                                ],
                                'post',
                                ['class' => 'mb-3']
                            ) ?>

                            <?= Html::hiddenInput(
                                'version',
                                $ticket->version
                            ) ?>

                            <?= Html::hiddenInput(
                                'status',
                                $status
                            ) ?>

                            <?= Html::submitButton(
                                $label,
                                [
                                    'class' =>
                                    'btn sd-primary-button w-100',
                                ]
                            ) ?>

                            <?= Html::endForm() ?>

                        <?php endforeach; ?>

                    </div>

                </section>

            <?php endif; ?>

        </div>

    </div>

</div>