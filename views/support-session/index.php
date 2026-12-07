<?php

use app\models\Ticket;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\View;

/** @var View $this */
/** @var Ticket $ticket */
/** @var string $role */

$this->title = 'Live Support Session';
$this->params['breadcrumbs'][] = ['label' => 'Support Tickets', 'url' => ['/ticket/index']];
$this->params['breadcrumbs'][] = ['label' => $ticket->reference, 'url' => ['/ticket/view', 'id' => $ticket->id]];
$this->params['breadcrumbs'][] = $this->title;
$this->registerCssFile('@web/css/webrtc-lab.css');
$this->registerCssFile('@web/css/support-session.css');
$this->registerJsFile('@web/js/support-session.js', ['position' => View::POS_END]);

$endpoints = [];
foreach (['state', 'create', 'accept', 'answer', 'end'] as $action) {
    $endpoints[$action] = Url::to(['/support-session/' . $action, 'ticketId' => $ticket->id]);
}
?>
<div id="supportSessionApp" class="rtc-lab sd-live-session"
     data-role="<?= Html::encode($role) ?>"
     data-endpoints="<?= Html::encode(json_encode($endpoints, JSON_THROW_ON_ERROR)) ?>">
    <div class="sd-page-heading">
        <div>
            <span class="sd-eyebrow"><?= Html::encode($ticket->reference) ?> · LIVE TECHNICAL SUPPORT</span>
            <h1>Live Support Session</h1>
            <p><?= Html::encode($ticket->subject) ?></p>
        </div>
        <?= Html::a('← Back to ticket', ['/ticket/view', 'id' => $ticket->id], ['class' => 'btn sd-secondary-button']) ?>
    </div>

    <section class="sd-panel sd-form-section">
        <div class="sd-panel-header">
            <div><h2>Private support room</h2><p>Available only to the ticket requester and assigned engineer.</p></div>
            <span id="supportInvitation" class="sd-session-label" role="status">Checking session…</span>
        </div>
        <div class="sd-form-body">
            <div class="sd-session-participants">
                <div class="sd-client-info"><span>Client</span><strong><?= Html::encode($ticket->client->company_name) ?></strong></div>
                <div class="sd-client-info"><span>Assigned engineer</span><strong><?= Html::encode($ticket->assignee?->employee?->fullName ?? 'Unassigned') ?></strong></div>
                <div class="sd-client-info"><span>Your role</span><strong><?= $role === 'client' ? 'Client requester' : 'Assigned developer' ?></strong></div>
            </div>
            <p id="supportHint" class="sd-session-hint" aria-live="polite">Checking ticket eligibility and session status.</p>
            <div class="rtc-action-row">
                <?php if ($role === 'client'): ?>
                    <button id="requestSession" type="button" class="btn sd-primary-button" disabled>Request Session &amp; Start Camera</button>
                <?php else: ?>
                    <button id="acceptSession" type="button" class="btn sd-primary-button" disabled>Accept Invitation</button>
                <?php endif; ?>
                <button id="endSession" type="button" class="btn btn-danger" disabled>End Session</button>
            </div>
        </div>
    </section>

    <section class="rtc-stage">
        <div class="rtc-stage-header"><div><h2>Live media connection</h2><small>Video-only local demonstration</small></div><span id="rtc-status">Not connected</span></div>
        <div class="rtc-video-grid">
            <div class="rtc-video-panel"><video id="localVideo" autoplay playsinline muted></video><span class="rtc-video-label">Your camera</span></div>
            <div class="rtc-video-panel"><video id="remoteVideo" autoplay playsinline muted controls></video><span class="rtc-video-label">Remote video</span></div>
        </div>
        <div class="rtc-controls">
            <button id="toggleCamera" class="btn btn-outline-light" type="button" disabled>Turn Camera Off</button>
            <button id="inspectConnection" class="btn btn-outline-light" type="button" disabled>Inspect Connection</button>
        </div>
        <p class="rtc-stage-hint">Reem sends video; Omar receives only. The call is not recorded. Do not show confidential customer information.</p>
    </section>
    <div class="rtc-state-grid">
        <div class="rtc-state-card"><span>Connection state</span><strong id="connectionState">new</strong></div>
        <div class="rtc-state-card"><span>Signaling state</span><strong id="signalingState">stable</strong></div>
        <div class="rtc-state-card"><span>ICE connection</span><strong id="iceState">new</strong></div>
        <div class="rtc-state-card"><span>ICE gathering</span><strong id="gatheringState">new</strong></div>
    </div>
    <section class="sd-panel sd-form-section">
        <div class="sd-panel-header"><div><h2>Session history</h2><p>Latest 10 ended sessions involving your account</p></div></div>
        <div class="table-responsive">
            <table class="table sd-ticket-table">
                <thead><tr><th>Session</th><th>Participants</th><th>Requested</th><th>Ended</th><th>Connected duration*</th><th>Reason</th></tr></thead>
                <tbody id="supportHistory"><tr><td colspan="6">Loading history…</td></tr></tbody>
            </table>
        </div>
        <p class="sd-session-footnote">* Estimated elapsed time after both browsers first reported connected. Includes any later interruptions; not a billable time log.</p>
    </section>
    <section class="sd-panel rtc-log-panel">
        <div class="sd-panel-header"><h2>Connection log</h2></div>
        <div class="sd-form-body"><pre id="connectionLog" class="rtc-log" aria-live="polite"></pre></div>
    </section>
</div>
