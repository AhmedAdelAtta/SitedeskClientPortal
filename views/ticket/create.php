<?php

use app\models\Ticket;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var Ticket $model */
/** @var array $websites */

$this->title = 'New Support Request';

?>

<div class="sd-ticket-create">

    <div class="sd-portal-back">

        <?= Html::a(
            '← Back to support requests',
            ['/ticket/index'],
            ['class' => 'sd-profile-link']
        ) ?>

    </div>

    <div class="sd-page-heading">

        <div>

            <span class="sd-eyebrow">
                TECHNICAL SUPPORT
            </span>

            <h1>Submit a support request</h1>

            <p>
                Tell us about the issue you are experiencing.
            </p>

        </div>

    </div>

    <?php $form = ActiveForm::begin(); ?>

    <div class="sd-profile-grid">

        <section class="sd-panel sd-form-section">

            <div class="sd-panel-header">

                <div>
                    <h2>Request information</h2>
                    <p>
                        Provide enough detail for our team
                        to investigate the issue.
                    </p>
                </div>

            </div>

            <div class="sd-form-body">

                <?= $form->field($model, 'website_id')
                    ->dropDownList(
                        $websites,
                        ['prompt' => 'Select website']
                    ) ?>

                <?= $form->field($model, 'subject')->textInput([
                    'maxlength' => true,
                    'placeholder' => 'Brief summary of the issue',
                ]) ?>

                <?= $form->field($model, 'priority')
                    ->dropDownList(
                        Ticket::priorityOptions()
                    ) ?>

                <?= $form->field($model, 'description')
                    ->textarea([
                        'rows' => 9,
                        'maxlength' => 10000,
                        'placeholder' =>
                        'Describe the issue, when it started, '
                            . 'and the steps needed to reproduce it.',
                    ]) ?>

                <div class="sd-form-actions">

                    <?= Html::submitButton(
                        'Submit Request',
                        ['class' => 'btn sd-primary-button']
                    ) ?>

                    <?= Html::a(
                        'Cancel',
                        ['/ticket/index'],
                        ['class' => 'btn sd-secondary-button']
                    ) ?>

                </div>

            </div>

        </section>

        <div>

            <section class="sd-panel">

                <div class="sd-panel-header">

                    <h2>Choosing a priority</h2>

                </div>

                <div class="sd-form-body sd-priority-guide">

                    <div>
                        <span class="sd-ticket-badge sd-priority-critical">
                            Critical
                        </span>
                        <p>
                            Website unavailable or essential
                            business functionality blocked.
                        </p>
                    </div>

                    <div>
                        <span class="sd-ticket-badge sd-priority-high">
                            High
                        </span>
                        <p>
                            Major functionality affected with
                            significant business impact.
                        </p>
                    </div>

                    <div>
                        <span class="sd-ticket-badge sd-priority-medium">
                            Medium
                        </span>
                        <p>
                            Functional issues that do not
                            prevent normal operations.
                        </p>
                    </div>

                    <div>
                        <span class="sd-ticket-badge sd-priority-low">
                            Low
                        </span>
                        <p>
                            Minor improvements, content updates
                            or general requests.
                        </p>
                    </div>

                    <small>
                        Please do not include passwords,
                        payment card details or access credentials.
                    </small>

                </div>

            </section>

        </div>

    </div>

    <?php ActiveForm::end(); ?>

</div>