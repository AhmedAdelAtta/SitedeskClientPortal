<?php

use yii\helpers\Html;
use yii\web\View;

/** @var View $this */
/** @var string $name */
/** @var string $message */
/** @var Throwable $exception */

$status = Yii::$app->response->statusCode;

$guest = Yii::$app->user->isGuest;

if ($guest) {
    $this->context->layout = 'auth';
} elseif (Yii::$app->user->can('accessPortal')) {
    $this->context->layout = 'portal';
} else {
    $this->context->layout = 'main';
}

$errors = [
    400 => [
        'Invalid request',
        'The request could not be processed. '
            . 'Please return and try again.',
    ],

    403 => [
        'Access restricted',
        'You do not have permission to access '
            . 'this resource.',
    ],

    404 => [
        'Page not found',
        'The requested page is unavailable '
            . 'or no longer exists.',
    ],

    405 => [
        'Request not allowed',
        'This operation is not supported.',
    ],

    409 => [
        'Request conflict',
        'The information may have changed. '
            . 'Please return and try again.',
    ],

    429 => [
        'Too many requests',
        'Please try again shortly.',
    ],
];

[$heading, $description] = $errors[$status] ?? [
    'Something went wrong',
    'We could not complete your request. '
        . 'Please try again later.',
];

$this->title = $heading;

$route = $guest
    ? ['/site/login']
    : ['/site/index'];

$buttonLabel = $guest
    ? 'Return to Sign In'
    : 'Return to Workspace';

?>

<div class="sd-error-page">

    <div class="sd-error-card">

        <div class="sd-error-code">
            <?= Html::encode((string) $status) ?>
        </div>

        <span class="sd-error-eyebrow">
            SITEDESK
        </span>

        <h1>
            <?= Html::encode($heading) ?>
        </h1>

        <p>
            <?= Html::encode($description) ?>
        </p>

        <?= Html::a(
            $buttonLabel,
            $route,
            ['class' => 'btn sd-primary-button']
        ) ?>

    </div>

</div>