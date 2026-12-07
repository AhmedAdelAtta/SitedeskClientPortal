<?php

use app\models\Website;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var Website $model */
/** @var array $clients */

$this->title = $model->isNewRecord
    ? 'Add Website'
    : 'Edit Website';

$this->params['breadcrumbs'][] = [
    'label' => 'Websites',
    'url' => ['index'],
];

$this->params['breadcrumbs'][] = $this->title;

?>

<div class="sd-website-form">

    <div class="sd-page-heading">

        <div>

            <span class="sd-eyebrow">DIGITAL ASSETS</span>

            <h1><?= Html::encode($this->title) ?></h1>

            <p>Manage website information and infrastructure.</p>

        </div>

    </div>

    <?php $form = ActiveForm::begin(); ?>

    <section class="sd-panel sd-form-section">

        <div class="sd-panel-header">

            <div>
                <h2>General information</h2>
                <p>Website identity and client ownership.</p>
            </div>

        </div>

        <div class="sd-form-body">

            <?= $form->field($model, 'client_id')->dropDownList(
                $clients,
                ['prompt' => 'Select client']
            ) ?>

            <?= $form->field($model, 'name')->textInput([
                'maxlength' => true,
            ]) ?>

            <div class="row">

                <div class="col-md-6">

                    <?= $form->field($model, 'technology')
                        ->dropDownList(
                            Website::technologyOptions(),
                            ['prompt' => 'Select technology']
                        ) ?>

                </div>

                <div class="col-md-6">

                    <?= $form->field($model, 'status')
                        ->dropDownList(Website::statusOptions()) ?>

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
                <h2>Website environments</h2>
                <p>Production and development environments.</p>
            </div>

        </div>

        <div class="sd-form-body">

            <?= $form->field($model, 'production_url')->input(
                'url',
                ['placeholder' => 'https://example.com']
            ) ?>

            <?= $form->field($model, 'staging_url')->input(
                'url',
                ['placeholder' => 'https://staging.example.com']
            ) ?>

        </div>

    </section>

    <section class="sd-panel sd-form-section">

        <div class="sd-panel-header">

            <div>
                <h2>Hosting and domain</h2>
                <p>Infrastructure and renewal information.</p>
            </div>

        </div>

        <div class="sd-form-body">

            <div class="row">

                <div class="col-md-6">

                    <?= $form->field($model, 'hosting_provider')
                        ->textInput([
                            'maxlength' => true,
                            'placeholder' => 'AWS, Cloudways, etc.',
                        ]) ?>

                </div>

                <div class="col-md-6">

                    <?= $form->field($model, 'domain_registrar')
                        ->textInput([
                            'maxlength' => true,
                        ]) ?>

                </div>

                <div class="col-md-6">

                    <?= $form->field($model, 'domain_expiry')
                        ->input('date') ?>

                </div>

                <div class="col-md-6">

                    <?= $form->field($model, 'launch_date')
                        ->input('date') ?>

                </div>

            </div>

        </div>

    </section>

    <div class="sd-form-actions">

        <?= Html::submitButton(
            $model->isNewRecord
                ? 'Create Website'
                : 'Save Changes',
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