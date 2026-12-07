<?php

use app\models\Ticket;
use app\models\TicketMessage;
use app\models\TicketMessageForm;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var Ticket $ticket */
/** @var TicketMessage[] $messages */
/** @var TicketMessageForm $messageForm */
/** @var bool $isClient */
/** @var int $unreadCount */

?>

<section id="conversation"
    class="sd-panel sd-form-section">

    <div class="sd-panel-header">

        <div>

            <h2>Conversation</h2>

            <p>

                <?= $isClient
                    ? 'Communicate with your agency team.'
                    : 'Public replies and internal team notes.' ?>

            </p>

        </div>

        <span class="sd-conversation-count">

            <?= count($messages) ?> messages

        </span>

    </div>

    <?php if (empty($messages)): ?>

        <div class="sd-empty-state">

            <div class="sd-empty-icon">CM</div>

            <h3>No messages yet</h3>

            <p>
                Start the conversation by posting
                an update or asking a question.
            </p>

        </div>

    <?php else: ?>

        <div class="sd-conversation-thread">

            <?php foreach ($messages as $message): ?>

                <?php

                $internal = $message->visibility
                    === TicketMessage::VISIBILITY_INTERNAL;

                $ownMessage = (int) $message->author_id
                    === (int) Yii::$app->user->id;

                $words = preg_split(
                    '/\s+/',
                    trim($message->author_name),
                    -1,
                    PREG_SPLIT_NO_EMPTY
                );

                $initials = '';

                foreach (array_slice($words, 0, 2) as $word) {

                    $initials .= mb_substr(
                        $word,
                        0,
                        1
                    );
                }

                ?>

                <article class="sd-message
                    <?= $internal ? 'is-internal' : '' ?>">

                    <?php if ($internal): ?>

                        <div class="sd-internal-note-label">

                            Internal note

                            <span>
                                Agency team only
                            </span>

                        </div>

                    <?php endif; ?>

                    <div class="sd-message-header">

                        <div class="sd-message-avatar
                            <?= $message->author_type === 'Client'
                                ? 'is-client'
                                : 'is-agency' ?>">

                            <?= Html::encode(
                                mb_strtoupper($initials)
                            ) ?>

                        </div>

                        <div class="sd-message-author">

                            <strong>

                                <?= Html::encode(
                                    $message->author_name
                                ) ?>

                                <?php if ($ownMessage): ?>

                                    <span>(You)</span>

                                <?php endif; ?>

                            </strong>

                            <small>

                                <?= Html::encode(
                                    $message->author_type
                                ) ?>

                            </small>

                        </div>

                        <time class="sd-message-time">

                            <?= Html::encode(
                                date(
                                    'd M Y, H:i',
                                    $message->created_at
                                )
                            ) ?>

                        </time>

                    </div>

                    <div class="sd-message-body">

                        <?= nl2br(
                            Html::encode($message->body)
                        ) ?>

                    </div>

                    <?php if ($message->attachment_key): ?>

                        <?= Html::a(

                            '<div class="sd-attachment-icon">FILE</div>'
                                . '<div class="sd-attachment-details">'
                                . '<strong>'
                                . Html::encode(
                                    $message->attachment_name
                                )
                                . '</strong>'
                                . '<small>'
                                . Html::encode(
                                    number_format(
                                        $message->attachment_size / 1024,
                                        1
                                    )
                                )
                                . ' KB</small>'
                                . '</div>'
                                . '<span class="sd-attachment-action">'
                                . 'Download'
                                . '</span>',

                            [
                                '/ticket/download',
                                'id' => $message->id,
                            ],

                            [
                                'class' => 'sd-message-attachment',
                            ]
                        ) ?>

                    <?php endif; ?>

                </article>

            <?php endforeach; ?>

            <?php if ($unreadCount > 0): ?>

                <?= Html::beginForm(
                    [
                        '/ticket/read',
                        'id' => $ticket->id,
                    ],
                    'post',
                    ['class' => 'sd-mark-read-form']
                ) ?>

                <?= Html::hiddenInput(
                    'through_id',
                    $messages[count($messages) - 1]->id
                ) ?>

                <?= Html::submitButton(
                    'Mark conversation as read',
                    [
                        'class' => 'btn sd-secondary-button',
                    ]
                ) ?>

                <?= Html::endForm() ?>

            <?php endif; ?>

        </div>

    <?php endif; ?>

    <?php if ($ticket->status !== Ticket::STATUS_CLOSED): ?>

        <div class="sd-message-composer">

            <?php $form = ActiveForm::begin([

                'action' => [
                    '/ticket/reply',
                    'id' => $ticket->id,
                ],

                'options' => [
                    'enctype' => 'multipart/form-data',
                ],

            ]); ?>

            <?php if (!$isClient): ?>

                <?= $form->field(
                    $messageForm,
                    'visibility'
                )->radioList(
                    [
                        TicketMessage::VISIBILITY_PUBLIC =>
                        'Public reply',

                        TicketMessage::VISIBILITY_INTERNAL =>
                        'Internal note',
                    ],
                    [
                        'class' => 'sd-message-type-options',
                    ]
                )->hint(
                    'Internal notes are not visible to client users.'
                ) ?>

            <?php endif; ?>

            <?= $form->field(
                $messageForm,
                'body'
            )->textarea([
                'rows' => 5,

                'maxlength' => 10000,

                'placeholder' => 'Write your message...',
            ])->label(false) ?>

            <div class="sd-composer-footer">

                <div class="sd-composer-attachment">

                    <?= $form->field(
                        $messageForm,
                        'attachment'
                    )->fileInput([
                        'accept' => '.png,.jpg,.jpeg,.pdf,.txt',
                        'class' => 'form-control',
                    ])->hint(
                        'PNG, JPG, PDF or TXT. Up to 5 MB.'
                    ) ?>

                </div>

                <?= Html::submitButton(
                    'Post Message',
                    [
                        'class' => 'btn sd-primary-button',
                    ]
                ) ?>

            </div>

            <?php ActiveForm::end(); ?>

        </div>

    <?php else: ?>

        <div class="sd-closed-conversation">

            This ticket is closed.
            Its conversation history remains available
            for reference.

        </div>

    <?php endif; ?>

</section>