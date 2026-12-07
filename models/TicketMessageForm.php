<?php

namespace app\models;

use yii\base\Model;
use yii\web\UploadedFile;

class TicketMessageForm extends Model
{
    public $body;

    public $visibility = TicketMessage::VISIBILITY_PUBLIC;

    /** @var UploadedFile|null */
    public $attachment;

    public function rules()
    {
        return [
            [
                ['body'],
                'trim',
                'skipOnArray' => true,
            ],

            [['body', 'visibility'], 'required'],

            [
                ['body'],
                'string',
                'max' => 10000,
            ],

            [
                ['visibility'],
                'in',
                'range' => [
                    TicketMessage::VISIBILITY_PUBLIC,
                    TicketMessage::VISIBILITY_INTERNAL,
                ],
            ],

            [
                ['attachment'],
                'file',

                'skipOnEmpty' => true,

                'extensions' => [
                    'png',
                    'jpg',
                    'jpeg',
                    'pdf',
                    'txt',
                ],

                'mimeTypes' => [
                    'image/png',
                    'image/jpeg',
                    'application/pdf',
                    'text/plain',
                ],

                'checkExtensionByMimeType' => true,

                'maxSize' => 5 * 1024 * 1024,

                'minSize' => 1,

                'maxFiles' => 1,
            ],
        ];
    }

    public function attributeLabels()
    {
        return [
            'body' => 'Message',

            'visibility' => 'Message Type',

            'attachment' => 'Attachment',
        ];
    }
}
