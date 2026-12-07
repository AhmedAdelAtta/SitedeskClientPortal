# SiteDesk — Stage 8C installation

This package adds ticket-bound WebRTC support sessions. It assumes Stage 8B and Stage 6B are installed. It does not change the manual or automatic signaling labs, sitedesk.css, login, SAML configuration, or existing database records.

## 1. Copy the seven new source files into the corresponding project folders

Extract the archive into the existing project directory with `unzip -n` (never overwrite existing files). The archive includes this guide as `STAGE-8C.md`.

## 2. Edit config/access.php

Immediately after `$route = $action->uniqueId;` inside the existing matchCallback, add:

```php
if (in_array($route, [
    'support-session/index',
    'support-session/state',
    'support-session/create',
    'support-session/accept',
    'support-session/answer',
    'support-session/end',
], true)) {
    return Yii::$app->user->can('portalTickets')
        || Yii::$app->user->can('workTickets');
}
```

Do not add public exceptions. Preserve all previous rules. The controller/service also validate each ticket and operation.

## 3. Edit views/ticket/view.php

Immediately before the existing `<?php if (TicketService::canAssign($ticket)): ?>` in the right-hand column, add:

```php
<?= $this->render('//support-session/_ticket-panel', [
    'ticket' => $ticket,
]) ?>
```

Do not replace the existing conversation, SLA, assignment or activity panels.

## 4. Apply migration

```bash
php yii migrate
```

Verify the support_session table exists. Existing application tables are untouched by this migration, apart from foreign-key relationships to them.

## 5. Test

Use separate browser profiles (regular Chrome and incognito, for example) to keep the Reem and Omar logins distinct. Use http://localhost:8080 in both. Ensure SD-0001 is In progress and assigned to Omar. If Resolved, Reem can reopen it. If Closed, use another ticket, assign Omar as Sarah, then start investigation as Omar.

Both participants open the same ticket and click Open Support Session. Reem requests a session and allows camera access. Omar's open session page automatically discovers the invitation; he accepts it. Verify actual remote video and connected state. Use End Session and check both browsers release their media connection and the history appears. Test unauthorized accounts and concurrent invitations separately.

## Limitations

One-way camera video, same-device or suitable local-network ICE only, one session per ticket through this service, non-trickle ICE, one-second HTTP polling, no push notifications, no automated background cleanup, no reconnection or recording, no audio/screen share yet. Expiration and invalid eligibility are detected on subsequent authorized requests; an abandoned room may retain SDP until then. Connected duration uses browser reports, not verified media uptime. A page reload does not restore a media connection; explicitly end the existing room and create another. Same-user multiple tabs may control that user's own session. Keep this local and use fictional data only. PHP/JS syntax checked, not end-to-end tested in your Yii2 environment.
