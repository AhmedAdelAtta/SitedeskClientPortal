<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\LoginForm $model */

$this->title = 'Sign in';

?>

<div class="sd-login">

    <span class="sd-eyebrow">
        AGENCY &amp; CLIENT PORTAL
    </span>

    <h1>Welcome back</h1>

    <p class="sd-login-description">
        Sign in to access your workspace.
    </p>

    <?php $form = ActiveForm::begin([
        'id' => 'sitedesk-login-form',
    ]); ?>

    <?= $form->field($model, 'username')->textInput([
        'autofocus' => true,
        'placeholder' => 'Enter your username',
        'autocomplete' => 'username',
    ]) ?>

    <?= $form->field($model, 'password')->passwordInput([
        'placeholder' => 'Enter your password',
        'autocomplete' => 'current-password',
    ]) ?>

    <?= Html::submitButton('Sign in', [
        'class' => 'btn sd-login-submit',
        'name' => 'login-button',
    ]) ?>

    <?php ActiveForm::end(); ?>

    <div class="sd-login-security">
        Secure workspace access
    </div>

</div>