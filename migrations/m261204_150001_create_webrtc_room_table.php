<?php

use yii\db\Migration;

class m261204_150001_create_webrtc_room_table
extends Migration
{
    public function up()
    {
        $this->createTable('{{%webrtc_room}}', [
            'id' => $this->primaryKey(),

            'owner_id' => $this->integer()
                ->notNull(),

            'room_code' => $this->string(32)
                ->notNull()->unique(),

            'caller_token_hash' => $this->string(64)
                ->notNull(),

            'receiver_token_hash' => $this->string(64),

            'offer_sdp' => $this->text(),

            'answer_sdp' => $this->text(),

            'created_at' => $this->integer()
                ->notNull(),

            'expires_at' => $this->integer()
                ->notNull(),

            'ended_at' => $this->integer(),

        ], 'ENGINE=InnoDB');

        $this->createIndex(
            'idx-webrtc-room-expiry',
            '{{%webrtc_room}}',
            'expires_at'
        );

        $this->addForeignKey(
            'fk-webrtc-room-owner',
            '{{%webrtc_room}}',
            'owner_id',
            '{{%user}}',
            'id',
            'RESTRICT',
            'RESTRICT'
        );
    }

    public function down()
    {
        $this->dropTable('{{%webrtc_room}}');
    }
}
