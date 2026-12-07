<?php

use app\models\Ticket;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var Ticket $ticket */

$statuses = [
    'met' => 'Target met',

    'breached' => 'Target breached',

    'pending' => 'Awaiting first response',

    'overdue' => 'Response overdue',

    'closed_without_reply' => 'Closed without response',

    'not_tracked' => 'Legacy ticket - SLA not tracked',
];

$slaStatus = $ticket->slaStatus;

?>

<section class="sd-panel sd-form-section">

    <div class="sd-panel-header">

        <div>

            <h2>Service level</h2>

            <p>First response and resolution</p>

        </div>

    </div>

    <div class="sd-form-body">

        <div class="sd-sla-status
            sd-sla-<?= Html::encode($slaStatus) ?>">

            <?= Html::encode(
                $statuses[$slaStatus]
                    ?? $slaStatus
            ) ?>

        </div>

        <div class="sd-client-info mt-3">

            <span>First response target</span>

            <strong>

                <?= $ticket->first_response_due_at !== null

                    ? Html::encode(
                        Ticket::formatDuration(
                            $ticket->first_response_due_at
                                - $ticket->created_at
                        )
                    )

                    : 'Not tracked' ?>

            </strong>

        </div>

        <hr>

        <div class="sd-client-info">

            <span>Response deadline</span>

            <strong>

                <?= $ticket->first_response_due_at

                    ? Html::encode(
                        date(
                            'd M Y, H:i',
                            $ticket->first_response_due_at
                        )
                    )

                    : 'Not tracked' ?>

            </strong>

        </div>

        <hr>

        <div class="sd-client-info">

            <span>First recorded response</span>

            <strong>

                <?= $ticket->first_response_at

                    ? Html::encode(
                        date(
                            'd M Y, H:i',
                            $ticket->first_response_at
                        )
                    )

                    : 'No public agency reply yet' ?>

            </strong>

        </div>

        <hr>

        <div class="sd-client-info">

            <span>First response time</span>

            <strong>

                <?= $ticket->first_response_due_at === null

                    ? 'Not tracked'

                    : Html::encode(
                        Ticket::formatDuration(
                            $ticket->firstResponseDuration
                        )
                    ) ?>

            </strong>

        </div>

        <hr>

        <div class="sd-client-info">

            <span>Latest resolution time</span>

            <strong>

                <?= Html::encode(
                    Ticket::formatDuration(
                        $ticket->resolutionDuration
                    )
                ) ?>

            </strong>

        </div>

        <?php if (
            $ticket->first_response_due_at !== null
            && $ticket->first_response_at === null
            && $ticket->status !== Ticket::STATUS_CLOSED
        ): ?>

            <hr>

            <?php

            $remaining = $ticket->first_response_due_at
                - time();

            ?>

            <div class="sd-client-info">

                <span>

                    <?= $remaining >= 0
                        ? 'Time remaining'
                        : 'Overdue by' ?>

                </span>

                <strong class="sd-sla-countdown
                    <?= $remaining < 0 ? 'is-overdue' : '' ?>">

                    <?= Html::encode(
                        Ticket::formatDuration(
                            abs($remaining)
                        )
                    ) ?>

                </strong>

                <small>Calculated when the page loads</small>

            </div>

        <?php endif; ?>

    </div>

</section>