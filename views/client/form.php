<?php

use app\models\Client;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var Client $model */
/** @var array $managers */

$this->title = $model->isNewRecord
    ? 'Add Client'
    : 'Edit Client';

$this->params['breadcrumbs'][] = [
    'label' => 'Clients',
    'url' => ['index'],
];

$this->params['breadcrumbs'][] = $this->title;

?>

<div class="sd-client-form">

    <div class="sd-page-heading">

        <div>
            <span class="sd-eyebrow">CLIENT MANAGEMENT</span>

            <h1><?= Html::encode($this->title) ?></h1>

            <p>
                Manage company information and account details.
            </p>
        </div>

    </div>

    <?php $form = ActiveForm::begin(); ?>

    <section class="sd-panel sd-form-section">

        <div class="sd-panel-header">
            <div>
                <h2>Company information</h2>
                <p>Basic details about the client organization.</p>
            </div>
        </div>

        <div class="sd-form-body">

            <?= $form->field($model, 'company_name')->textInput([
                'maxlength' => true,
            ]) ?>

            <div class="row">

                <div class="col-md-6">
                    <?= $form->field($model, 'industry')->textInput([
                        'maxlength' => true,
                    ]) ?>
                </div>

                <div class="col-md-6">
                    <?= $form->field($model, 'country')->textInput([
                        'maxlength' => true,
                    ]) ?>
                </div>

                <div class="col-md-6">
                    <?= $form->field($model, 'city')->textInput([
                        'maxlength' => true,
                    ]) ?>
                </div>

                <div class="col-md-6">
                    <?= $form->field($model, 'currency')->dropDownList(
                        Client::currencyOptions(),
                        ['prompt' => 'Select currency']
                    ) ?>
                </div>

            </div>

            <?= $form->field($model, 'description')->textarea([
                'rows' => 5,
            ]) ?>

        </div>

    </section>

    <section class="sd-panel sd-form-section">

        <div class="sd-panel-header">
            <div>
                <h2>Primary contact</h2>
                <p>The main representative of the client company.</p>
            </div>
        </div>

        <div class="sd-form-body">

            <div class="row">

                <div class="col-md-6">
                    <?= $form->field($model, 'contact_name')->textInput([
                        'maxlength' => true,
                    ]) ?>
                </div>

                <div class="col-md-6">
                    <?= $form->field($model, 'contact_position')->textInput([
                        'maxlength' => true,
                    ]) ?>
                </div>

                <div class="col-md-6">
                    <?= $form->field($model, 'contact_email')->input('email') ?>
                </div>

                <div class="col-md-6">
                    <?= $form->field($model, 'contact_phone')->input('tel') ?>
                </div>

            </div>

        </div>

    </section>

    <section class="sd-panel sd-form-section">

        <div class="sd-panel-header">
            <div>
                <h2>Account management</h2>
                <p>Internal ownership and account status.</p>
            </div>
        </div>

        <div class="sd-form-body">

            <div class="row">

                <div class="col-md-6">
                    <?= $form->field($model, 'account_manager_id')
                        ->dropDownList(
                            $managers,
                            ['prompt' => 'Select account manager']
                        ) ?>
                </div>

                <div class="col-md-6">
                    <?= $form->field($model, 'client_since')->input('date') ?>
                </div>

                <div class="col-md-6">
                    <?= $form->field($model, 'status')->dropDownList(
                        Client::statusOptions()
                    ) ?>
                </div>

            </div>

        </div>

    </section>

    <div class="sd-form-actions">

        <?= Html::submitButton(
            $model->isNewRecord ? 'Create Client' : 'Save Changes',
            ['class' => 'btn sd-primary-button']
        ) ?>

        <?= Html::a(
            'Cancel',
            $model->isNewRecord
                ? ['index']
                : ['view', 'id' => $model->id],
            ['class' => 'btn sd-secondary-button']
        ) ?>

    </div>

    <?php ActiveForm::end(); ?>

</div>