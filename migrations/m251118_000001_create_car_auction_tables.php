<?php

use yii\db\Migration;

/**
 * Handles the creation of tables needed for the car auction platform.
 */
class m251118_000001_create_car_auction_tables extends Migration
{
    public function safeUp(): void
    {
        $this->createTable('{{%user}}', [
            'id' => $this->primaryKey(),
            'username' => $this->string()->notNull()->unique(),
            'auth_key' => $this->string(32)->notNull(),
            'password_hash' => $this->string()->notNull(),
            'password_reset_token' => $this->string()->unique(),
            'email' => $this->string()->notNull()->unique(),
            'role' => $this->string(32)->notNull()->defaultValue('user'),
            'status' => $this->smallInteger()->notNull()->defaultValue(10),
            'last_login_at' => $this->integer(),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ]);

        $this->createTable('{{%car}}', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull(),
            'make' => $this->string(64)->notNull(),
            'model' => $this->string(64)->notNull(),
            'year' => $this->smallInteger()->notNull(),
            'mileage' => $this->integer()->notNull()->defaultValue(0),
            'vin' => $this->string(32),
            'description' => $this->text(),
            'condition' => $this->string(32),
            'is_deleted' => $this->boolean()->notNull()->defaultValue(false),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ]);
        $this->createIndex('idx_car_user', '{{%car}}', 'user_id');
        $this->addForeignKey('fk_car_user', '{{%car}}', 'user_id', '{{%user}}', 'id', 'CASCADE', 'CASCADE');

        $this->createTable('{{%car_image}}', [
            'id' => $this->primaryKey(),
            'car_id' => $this->integer()->notNull(),
            'path' => $this->string()->notNull(),
            'thumbnail_path' => $this->string(),
            'storage_driver' => $this->string(32)->defaultValue('local'),
            'sort_order' => $this->integer()->defaultValue(0),
            'created_at' => $this->integer()->notNull(),
        ]);
        $this->createIndex('idx_car_image_car', '{{%car_image}}', 'car_id');
        $this->addForeignKey('fk_car_image_car', '{{%car_image}}', 'car_id', '{{%car}}', 'id', 'CASCADE', 'CASCADE');

        $this->createTable('{{%auction}}', [
            'id' => $this->primaryKey(),
            'car_id' => $this->integer()->notNull(),
            'user_id' => $this->integer()->notNull(),
            'start_time' => $this->integer()->notNull(),
            'end_time' => $this->integer()->notNull(),
            'starting_price' => $this->decimal(12, 2)->notNull(),
            'current_price' => $this->decimal(12, 2)->notNull()->defaultValue(0),
            'reserve_price' => $this->decimal(12, 2),
            'status' => $this->string(16)->notNull()->defaultValue('pending'),
            'winner_bid_id' => $this->integer(),
            'approved_by' => $this->integer(),
            'approved_at' => $this->integer(),
            'deleted_at' => $this->integer(),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ]);
        $this->createIndex('idx_auction_status', '{{%auction}}', 'status');
        $this->createIndex('idx_auction_end_time', '{{%auction}}', 'end_time');
        $this->createIndex('idx_auction_user', '{{%auction}}', 'user_id');
        $this->addForeignKey('fk_auction_car', '{{%auction}}', 'car_id', '{{%car}}', 'id', 'CASCADE', 'CASCADE');
        $this->addForeignKey('fk_auction_user', '{{%auction}}', 'user_id', '{{%user}}', 'id', 'CASCADE', 'CASCADE');

        $this->createTable('{{%bid}}', [
            'id' => $this->primaryKey(),
            'auction_id' => $this->integer()->notNull(),
            'user_id' => $this->integer()->notNull(),
            'price' => $this->decimal(12, 2)->notNull(),
            'created_at' => $this->integer()->notNull(),
            'ip_address' => $this->string(45),
            'user_agent' => $this->string(255),
        ]);
        $this->createIndex('idx_bid_auction_created', '{{%bid}}', ['auction_id', 'created_at']);
        $this->createIndex('idx_bid_user', '{{%bid}}', 'user_id');
        $this->addForeignKey('fk_bid_auction', '{{%bid}}', 'auction_id', '{{%auction}}', 'id', 'CASCADE', 'CASCADE');
        $this->addForeignKey('fk_bid_user', '{{%bid}}', 'user_id', '{{%user}}', 'id', 'CASCADE', 'CASCADE');

        $this->createTable('{{%notification}}', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull(),
            'type' => $this->string(32)->notNull(),
            'message' => $this->text()->notNull(),
            'payload' => $this->json(),
            'is_read' => $this->boolean()->notNull()->defaultValue(false),
            'created_at' => $this->integer()->notNull(),
        ]);
        $this->createIndex('idx_notification_user_read', '{{%notification}}', ['user_id', 'is_read']);
        $this->addForeignKey('fk_notification_user', '{{%notification}}', 'user_id', '{{%user}}', 'id', 'CASCADE', 'CASCADE');

        $this->createTable('{{%queue}}', [
            'id' => $this->primaryKey(),
            'channel' => $this->string()->notNull(),
            'job' => $this->binary()->notNull(),
            'pushed_at' => $this->integer()->notNull(),
            'ttr' => $this->integer()->notNull(),
            'delay' => $this->integer()->notNull(),
            'priority' => $this->integer()->unsigned()->notNull()->defaultValue(1024),
            'reserved_at' => $this->integer(),
            'attempt' => $this->integer(),
            'done_at' => $this->integer(),
        ]);
        $this->createIndex('idx_queue_channel', '{{%queue}}', 'channel');
    }

    public function safeDown(): void
    {
        $this->dropTable('{{%queue}}');
        $this->dropForeignKey('fk_notification_user', '{{%notification}}');
        $this->dropTable('{{%notification}}');
        $this->dropForeignKey('fk_bid_user', '{{%bid}}');
        $this->dropForeignKey('fk_bid_auction', '{{%bid}}');
        $this->dropTable('{{%bid}}');
        $this->dropForeignKey('fk_auction_user', '{{%auction}}');
        $this->dropForeignKey('fk_auction_car', '{{%auction}}');
        $this->dropTable('{{%auction}}');
        $this->dropForeignKey('fk_car_image_car', '{{%car_image}}');
        $this->dropTable('{{%car_image}}');
        $this->dropForeignKey('fk_car_user', '{{%car}}');
        $this->dropTable('{{%car}}');
        $this->dropTable('{{%user}}');
    }
}



