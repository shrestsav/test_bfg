<?php

use Phinx\Migration\AbstractMigration;

class MpzEmailUsage extends AbstractMigration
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
        $this->execute("CREATE TABLE `mpz_email_usage` (
              `id` int(11) NOT NULL,
              `user_id` int(11) DEFAULT NULL COMMENT 'unforced FK to users >id',
              `type` varchar(50) CHARACTER SET latin1 NOT NULL DEFAULT 'total' COMMENT 'total | day | week | month ',
              `unique_clicks` int(11) NOT NULL DEFAULT '0' COMMENT 'how many unique_clicks',
              `clickers` int(11) NOT NULL DEFAULT '0' COMMENT 'how many clickers',
              `complaints` int(11) NOT NULL DEFAULT '0' COMMENT 'spam complaints',
              `delivered` int(11) NOT NULL DEFAULT '0' COMMENT 'how many emails are delivered',
              `sent` int(11) NOT NULL DEFAULT '0' COMMENT 'how many emails have been sent',
              `soft_bounces` int(11) NOT NULL DEFAULT '0' COMMENT 'how many unique soft_bounces',
              `hard_bounces` int(11) NOT NULL DEFAULT '0' COMMENT 'how many unique hard_bounces',
              `unique_views` int(11) NOT NULL DEFAULT '0' COMMENT 'how many unique viewed',
              `viewed` int(11) NOT NULL DEFAULT '0' COMMENT 'how many viewed',
              `blocked` int(11) NOT NULL DEFAULT '0',
              `invalid` int(11) NOT NULL DEFAULT '0',
              `unsubscribed` int(11) NOT NULL DEFAULT '0' COMMENT 'how many unsubscribed',
              `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin COMMENT='Table to store mpz email campaign''s usage stats';
            ALTER TABLE `mpz_email_usage`
              ADD PRIMARY KEY (`id`),
              ADD KEY `user_id` (`user_id`),
              ADD KEY `type` (`type`),
              ADD KEY `created_at` (`created_at`);
            ALTER TABLE `mpz_email_usage`
              MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
            ALTER TABLE `mpz_email_usage` ADD INDEX `user_id_index` (`user_id`);
            ALTER TABLE `mpz_email_usage` ADD INDEX `type_index` (`type`)
        ");
    }
}
