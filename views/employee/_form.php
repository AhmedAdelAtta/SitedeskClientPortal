<?php

use app\models\Department;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\Employee $model */
/** @var yii\widgets\ActiveForm $form */

?>

<div class="employee-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'department_id')->dropDownList(
        ArrayHelper::map(
            Department::find()->orderBy('name')->all(),
            'id',
            'name'
        ),
        ['prompt' => 'Select Department']
    ) ?>

    <div class="row">

        <div class="col-md-6">
            <?= $form->field($model, 'first_name')->textInput([
                'maxlength' => true
            ]) ?>
        </div>

        <div class="col-md-6">
            <?= $form->field($model, 'last_name')->textInput([
                'maxlength' => true
            ]) ?>
        </div>

    </div>

    <?= $form->field($model, 'email')->input('email') ?>

    <?= $form->field($model, 'position')->textInput([
        'maxlength' => true
    ]) ?>

    <?= $form->field($model, 'hire_date')->input('date') ?>

    <div class="form-group">

        <?= Html::submitButton('Save Team Member', [
            'class' => 'btn btn-primary'
        ]) ?>

    </div>

    <?php ActiveForm::end(); ?>

</div>