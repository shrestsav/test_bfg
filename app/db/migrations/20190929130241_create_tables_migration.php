<?php

use Phinx\Migration\AbstractMigration;

class CreateTablesMigration extends AbstractMigration
{
    /**
     * Change Method.
     *
     * Write your reversible migrations using this method.
     *
     * More information on writing migrations is available here:
     * http://docs.phinx.org/en/latest/migrations.html#the-abstractmigration-class
     *
     * The following commands can be used in this method and Phinx will
     * automatically reverse them when rolling back:
     *
     *    createTable
     *    renameTable
     *    addColumn
     *    addCustomColumn
     *    renameColumn
     *    addIndex
     *    addForeignKey
     *
     * Any other destructive changes will result in an error when trying to
     * rollback the migration.
     *
     * Remember to call "create()" or "update()" and NOT "save()" when working
     * with the Table class.
     */
    public function change()
    {
        $this->execute("
            DROP TABLE IF EXISTS `users`;
            CREATE TABLE `users` (
              `id` INT(11) NOT NULL AUTO_INCREMENT,
              `email` VARCHAR(100) NOT NULL,
              `first_name` VARCHAR(50) NULL DEFAULT NULL,
              `last_name` VARCHAR(50) NULL DEFAULT NULL,
              `country` VARCHAR(50) NULL DEFAULT NULL,
              `city` VARCHAR(50) NULL DEFAULT NULL,
              `zip` VARCHAR(20) NULL DEFAULT NULL,
              `auth_key` VARCHAR(50) NULL DEFAULT NULL,
              `private_ip` VARCHAR(30) NULL DEFAULT NULL COMMENT 'if NULL no private IP. Otherwise put which IP',
              `sender_score` INT NOT NULL DEFAULT 0,
              `open_rate_review` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0: all good | 1: failed first check | 2: failed 2nd check | ',
              `spam_review` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0: all good | 1: failed first check | 2: failed 2nd check | ',
              `review_last_credits` INT NULL DEFAULT NULL COMMENT 'number of credits when account was (temp) set to 0 credits d',
              `onboarding_period` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '0: no | 1: yes',
              `volume_flag` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0: < 50K sent this month | 1: >50K sent this month',
              `sleep_account` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0: no | 1: sleep account (temp deactivated)',
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
              `deleted_at` TIMESTAMP NULL DEFAULT NULL,
              PRIMARY KEY (`id`),
              KEY (`email`),
              KEY (`open_rate_review`, `spam_review`, `onboarding_period`,`volume_flag`,`sleep_account`,`deleted_at`)
            );");

        $this->execute("
            DROP TABLE IF EXISTS `transactions`;
            CREATE TABLE `transactions` (
              `id` INT(11) NOT NULL AUTO_INCREMENT,
              `subscription_id` INT(11) NOT NULL,
              `txn_id` VARCHAR(250) NOT NULL,
              `type` VARCHAR(200) NOT NULL COMMENT 'as provided by platform',
              `amount` DECIMAL(50) NOT NULL,
              `currency` VARCHAR(3) NOT NULL DEFAULT 'USD' COMMENT '3-char currency code',
              `gateway` VARCHAR(50) NOT NULL COMMENT 'Payment provider name e.g thrivecart , stripe , paddle etc',
              `ipn_data` TEXT NOT NULL COMMENT 'Json with ipn data',
              `buyer_email` VARCHAR(50) NULL DEFAULT NULL,
              `buyer_fname` VARCHAR(50) NULL DEFAULT NULL,
              `buyer_lname` VARCHAR(50) NULL DEFAULT NULL,
              `trans_hash` VARCHAR(512) NOT NULL COMMENT 'used to prevent double IPNs',
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
            KEY (`subscription_id`, `txn_id`)
            ) COMMENT 'Table to store payment provider''s transaction details';");

        $this->execute("
            DROP TABLE IF EXISTS `blacklists`;
            CREATE TABLE `blacklists` (
              `id` INT(11) NOT NULL AUTO_INCREMENT,
              `email` VARCHAR(50) NOT NULL,
              `name` VARCHAR(50) NULL DEFAULT NULL,
              `reason` VARCHAR(50) NULL DEFAULT NULL,
              `extra` MEDIUMTEXT NULL DEFAULT NULL,
              `ip` VARCHAR(50) NULL DEFAULT NULL,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`)
            ) COMMENT 'Blacklisted emails';");

        $this->execute("
            DROP TABLE IF EXISTS `email_usage`;

            CREATE TABLE `email_usage` (
              `id` INT(11) NOT NULL AUTO_INCREMENT,
              `user_id` INT NULL DEFAULT NULL COMMENT 'unforced FK to users >id',
              `type` VARCHAR(50) NOT NULL DEFAULT 'total' COMMENT 'total | day | week | month ',
              `unique_clicks` INT NOT NULL,
              `clickers` INT NOT NULL,
              `complaints` INT NOT NULL COMMENT 'spam complaints',
              `delivered` INT NOT NULL COMMENT 'how many emails are delivered',
              `sent` INT NOT NULL COMMENT 'how many emails have been sent',
              `soft_bounces` INT NOT NULL,
              `hard_bounces` INT NOT NULL,
              `unique_views` INT NOT NULL,
              `viewed` INT NOT NULL,
              `blocked` INT NOT NULL DEFAULT 0,
              `invalid` INT NOT NULL DEFAULT 0,
              `unsubscribed` INT NOT NULL DEFAULT 0,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
            KEY (`user_id`),
            KEY (`type`)
            ) COMMENT 'Table to store email campaign''s usage stats';");

        $this->execute("
            DROP TABLE IF EXISTS `sms_usage`;
            CREATE TABLE `sms_usage` (
              `id` INT(11) NOT NULL AUTO_INCREMENT,
              `user_id` INT NULL DEFAULT NULL COMMENT 'unforced FK to users >id',
              `type` VARCHAR(50) NOT NULL DEFAULT 'total' COMMENT 'total | day | week | month',
              `delivered` INT NOT NULL,
              `sent` INT NOT NULL,
              `processing` INT NOT NULL,
              `soft_bounces` INT NOT NULL,
              `hard_bounces` INT NOT NULL,
              `answered` INT NOT NULL,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`)
            ) COMMENT 'Table to store sms campaign''s usage stats';");

        $this->execute("
            DROP TABLE IF EXISTS `subscriptions`;
            CREATE TABLE `subscriptions` (
              `id` INT(11) NOT NULL AUTO_INCREMENT,
              `user_id` INT(11) NOT NULL COMMENT 'FK to users table',
              `product_id` INT(11) NOT NULL COMMENT 'FK to products',
              `status` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '0 : off | 1 : on | 2 : paused | 3: refunded',
              `period` VARCHAR(50) NOT NULL COMMENT 'month | quarter | year | bi-year | onetime',
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
            KEY (`user_id`),
            KEY (`product_id`, `status`, `period`)
            ) COMMENT 'all orders if a product is one-time it will also be saved it';");

        $this->execute("
            DROP TABLE IF EXISTS `modules`;
            CREATE TABLE `modules` (
              `id` INT(11) NOT NULL AUTO_INCREMENT,
              `name` VARCHAR(50) NOT NULL COMMENT 'Broadcast email | Transactional email | Email automation ',
              `type` VARCHAR(50) NOT NULL COMMENT 'broadcast_email | transactional_email | email_automation ',
              `status` TINYINT(1) NOT NULL DEFAULT 1,
              PRIMARY KEY (`id`)
            ) COMMENT 'User module types';");

        $this->execute("
            DROP TABLE IF EXISTS `user_modules`;
            CREATE TABLE `user_modules` (
              `id` INT(11) NOT NULL AUTO_INCREMENT,
              `user_id` INT(11) NOT NULL COMMENT 'FK to users',
              `module_id` INT(11) NOT NULL COMMENT 'FK to modules table',
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`)
            );");

        $this->execute("
            DROP TABLE IF EXISTS `products`;
            CREATE TABLE `products` (
              `id` INT(11) NOT NULL AUTO_INCREMENT,
              `name` VARCHAR(50) NOT NULL,
              `description` MEDIUMTEXT NULL DEFAULT NULL,
              `image` VARCHAR(50) NULL DEFAULT NULL,
              `price` INT NOT NULL,
              `period` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1: yearly 2: monthly | 3: one-time',
              `status` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '0: disabled | 1: enabled',
              `email_credits` INT NOT NULL DEFAULT 0 COMMENT '# of email credits for this product',
              `sms_credits` INT NOT NULL DEFAULT 0,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `deleted_at` TIMESTAMP NULL DEFAULT NULL,
              PRIMARY KEY (`id`)
            );");

        $this->execute("
            DROP TABLE IF EXISTS `product_settings`;
            CREATE TABLE `product_settings` (
              `id` INT(11) NOT NULL AUTO_INCREMENT,
              `product_id` INT(11) NOT NULL,
              `key` VARCHAR(50) NOT NULL,
              `value` VARCHAR(50) NOT NULL,
              PRIMARY KEY (`id`),
            KEY (`product_id`, `key`)
            );");

        $this->execute("
            DROP TABLE IF EXISTS `user_credits`;
            CREATE TABLE `user_credits` (
              `id` INT(11) NOT NULL AUTO_INCREMENT,
              `user_id` INT(11) NOT NULL COMMENT 'FK to users table',
              `email_credits` INT(11) NOT NULL,
              `sms_credits` INT(11) NOT NULL DEFAULT 0,
              `daily_limit` INT(6) NULL DEFAULT NULL COMMENT 'NULL means not activated | otherwise daily_limit credits ove',
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY (`user_id`)
            ) COMMENT '1-to-1 relation with users that keeps track of how many credits';");

        $this->execute("
            DROP TABLE IF EXISTS `integrations`;
            CREATE TABLE `integrations` (
              `id` INT(11) NOT NULL AUTO_INCREMENT,
              `user_id` INT(11) NOT NULL COMMENT 'FK to users table',
              `key` VARCHAR(50) NOT NULL,
              `value` VARCHAR(250) NOT NULL COMMENT 'Json array with integration''s api_key , access_token etc',
              PRIMARY KEY (`id`),
            KEY (`user_id`, `key`)
            );");

        $this->execute("
            ALTER TABLE `transactions` ADD FOREIGN KEY (subscription_id) REFERENCES `subscriptions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
            ALTER TABLE `subscriptions` ADD FOREIGN KEY (user_id) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
            ALTER TABLE `subscriptions` ADD FOREIGN KEY (product_id) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
            ALTER TABLE `user_modules` ADD FOREIGN KEY (user_id) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
            ALTER TABLE `user_modules` ADD FOREIGN KEY (module_id) REFERENCES `modules` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
            ALTER TABLE `product_settings` ADD FOREIGN KEY (product_id) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
            ALTER TABLE `user_credits` ADD FOREIGN KEY (user_id) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
            ALTER TABLE `integrations` ADD FOREIGN KEY (user_id) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
            ");

        $this->execute("
            ALTER TABLE `users` ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin;
            ALTER TABLE `transactions` ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin;
            ALTER TABLE `blacklists` ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin;
            ALTER TABLE `email_usage` ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin;
            ALTER TABLE `sms_usage` ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin;
            ALTER TABLE `subscriptions` ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin;
            ALTER TABLE `modules` ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin;
            ALTER TABLE `user_modules` ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin;
            ALTER TABLE `products` ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin;
            ALTER TABLE `product_settings` ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin;
            ALTER TABLE `user_credits` ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin;
            ALTER TABLE `integrations` ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin;
            ");

    }
}
