<?php

use app\models\Ticket;
use yii\data\ActiveDataProvider;
use yii\helpers\Html;
use yii\widgets\LinkPager;

/** @var yii\web\View $this */
/** @var ActiveDataProvider $dataProvider */
/** @var string $search */
/** @var string $status */
/** @var string $priority */
/** @var int $total */
/** @var int $open */
/** @var int $resolved */
/** @var array $unreadByTicket */
/** @var int $unreadTotal */

$this->title = 'Support Tickets';

$isClient = Yii::$app->user->can('portalTickets');

/** @var Ticket[] $tickets */
$tickets = $dataProvider->getModels();

?>

<div class="sd-tickets">

    <div class="sd-page-heading">

        <div>

            <span class="sd-eyebrow">
                TECHNICAL SUPPORT
            </span>

            <h1>
                <?= $isClient
                    ? 'My support requests'
                    : 'Support tickets' ?>
            </h1>

            <p>
                <?= $isClient
                    ? 'Submit and track your website support requests.'
                    : 'Manage technical incidents and client requests.' ?>
            </p>

        </div>

        <?php if ($isClient): ?>

            <?= Html::a(
                '+ New Request',
                ['/ticket/create'],
                ['class' => 'btn sd-primary-button']
            ) ?>

        <?php endif; ?>

    </div>

    <div class="sd-client-stats">

        <div class="sd-stat-card">
            <div class="sd-stat-label">Total tickets</div>
            <div class="sd-stat-value"><?= $total ?></div>
        </div>

        <div class="sd-stat-card">
            <div class="sd-stat-label">Unresolved</div>
            <div class="sd-stat-value"><?= $open ?></div>
        </div>

        <div class="sd-stat-card">
            <div class="sd-stat-label">Resolved or closed</div>
            <div class="sd-stat-value"><?= $resolved ?></div>
        </div>

    </div>

    <?= Html::beginForm(
        ['/ticket/index'],
        'get',
        ['class' => 'sd-filter-bar']
    ) ?>

    <?= Html::textInput('q', $search, [
        'class' => 'form-control sd-search-input',
        'placeholder' => 'Search subject or ticket reference...',
        'aria-label' => 'Search tickets',
    ]) ?>

    <?= Html::dropDownList(
        'status',
        $status,
        Ticket::statusOptions(),
        [
            'class' => 'form-select sd-status-filter',
            'prompt' => 'All statuses',
            'aria-label' => 'Ticket status',
        ]
    ) ?>

    <?= Html::dropDownList(
        'priority',
        $priority,
        Ticket::priorityOptions(),
        [
            'class' => 'form-select sd-status-filter',
            'prompt' => 'All priorities',
            'aria-label' => 'Ticket priority',
        ]
    ) ?>

    <?= Html::submitButton('Search', [
        'class' => 'btn sd-primary-button',
    ]) ?>

    <?= Html::a(
        'Reset',
        ['/ticket/index'],
        ['class' => 'btn sd-secondary-button']
    ) ?>

    <?= Html::endForm() ?>

    <div class="sd-ticket-results">

        <div class="sd-results-label">

            <?= $dataProvider->getTotalCount() ?> tickets found

        </div>

        <?php if ($unreadTotal > 0): ?>

            <span class="sd-unread-indicator">

                <?= Html::encode($unreadTotal) ?>

                unread messages

            </span>

        <?php endif; ?>

    </div>

    <section class="sd-panel">

        <?php if (empty($tickets)): ?>

            <div class="sd-empty-state">

                <div class="sd-empty-icon">ST</div>

                <h3>No support requests found</h3>

                <p>
                    New or assigned support tickets
                    will appear here.
                </p>

            </div>

        <?php else: ?>

            <div class="table-responsive">

                <table class="table sd-ticket-table">

                    <thead>
                        <tr>
                            <th>Reference / Subject</th>

                            <?php if (!$isClient): ?>
                                <th>Client</th>
                            <?php endif; ?>

                            <th>Priority</th>
                            <th>Status</th>
                            <th>Assigned to</th>
                            <th>Updated</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($tickets as $ticket): ?>

                            <tr>

                                <td>

                                    <div class="sd-ticket-reference">

                                        <?= Html::encode($ticket->reference) ?>

                                        <?php if (!empty($unreadByTicket[$ticket->id])): ?>

                                            <span class="sd-unread-indicator">

                                                <?= Html::encode(
                                                    $unreadByTicket[$ticket->id]
                                                ) ?> new

                                            </span>

                                        <?php endif; ?>

                                    </div>

                                    <?= Html::a(
                                        Html::encode(
                                            $ticket->subject
                                        ),
                                        [
                                            '/ticket/view',
                                            'id' => $ticket->id,
                                        ],
                                        ['class' => 'sd-ticket-link']
                                    ) ?>

                                    <div class="sd-ticket-website">
                                        <?= Html::encode(
                                            $ticket->website->name
                                        ) ?>
                                    </div>

                                </td>

                                <?php if (!$isClient): ?>

                                    <td>
                                        <?= Html::encode(
                                            $ticket->client->company_name
                                        ) ?>
                                    </td>

                                <?php endif; ?>

                                <td>

                                    <span class="sd-ticket-badge
                                        sd-priority-<?= Html::encode(
                                                        $ticket->priority
                                                    ) ?>">

                                        <?= Html::encode(
                                            $ticket->priorityLabel
                                        ) ?>

                                    </span>

                                </td>

                                <td>

                                    <span class="sd-ticket-badge
                                        sd-ticket-status-<?= Html::encode(
                                                                $ticket->status
                                                            ) ?>">

                                        <?= Html::encode(
                                            $ticket->statusLabel
                                        ) ?>

                                    </span>

                                </td>

                                <td>
                                    <?= Html::encode(
                                        $ticket->assignee?->employee?->fullName
                                            ?? 'Unassigned'
                                    ) ?>
                                </td>

                                <td>
                                    <?= Html::encode(
                                        date(
                                            'd M Y, H:i',
                                            $ticket->updated_at
                                        )
                                    ) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>

    <?= LinkPager::widget([
        'pagination' => $dataProvider->getPagination(),
        'options' => [
            'class' => 'pagination sd-pagination',
        ],
        'linkOptions' => [
            'class' => 'page-link',
        ],
        'pageCssClass' => 'page-item',
    ]) ?>

</div>