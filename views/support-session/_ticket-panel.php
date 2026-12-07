<?php

use app\models\Ticket;
use app\services\SupportSessionService;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var Ticket $ticket */

if (!SupportSessionService::canOpen($ticket)) {
    return;
}
?>
<section class="sd-panel sd-form-section">
    <div class="sd-panel-header">
        <div><h2>Live technical support</h2><p>Private browser-to-browser assistance</p></div>
    </div>
    <div class="sd-form-body">
        <div class="sd-client-info">
            <span>Assigned engineer</span>
            <strong><?= Html::encode($ticket->assignee?->employee?->fullName ?? 'Awaiting assignment') ?></strong>
        </div>
        <p class="mt-3 sd-results-label">
            <?= $ticket->status === Ticket::STATUS_IN_PROGRESS
                ? 'Open the session page to request or accept live support.'
                : 'Start or accept live support when this ticket is In progress. Previous sessions remain available.' ?>
        </p>
        <?= Html::a('Open Support Session', ['/support-session/index', 'ticketId' => $ticket->id], ['class' => 'btn sd-primary-button w-100']) ?>
    </div>
</section>
