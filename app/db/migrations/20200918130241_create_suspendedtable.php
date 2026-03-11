<?php

use Phinx\Migration\AbstractMigration;

class CreateSuspendedtable extends AbstractMigration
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
        DROP TABLE IF EXISTS `suspended_campaign_tracker`;

        CREATE TABLE `suspended_campaign_tracker` (
          `id` INT NOT NULL AUTO_INCREMENT,
          `user_id` INT NULL DEFAULT NULL COMMENT 'unforced FK to users >id',
          `campaign_id` INT NOT NULL COMMENT 'This is campaign ID from SIB',
          `unique_clicks` INT NOT NULL DEFAULT 0,
          `clickers` INT NOT NULL DEFAULT 0,
          `complaints` INT NOT NULL DEFAULT 0,
          `delivered` INT NOT NULL DEFAULT 0,
          `sent` INT NOT NULL DEFAULT 0,
          `soft_bounces` INT NOT NULL DEFAULT 0,
          `hard_bounces` INT NOT NULL DEFAULT 0,
          `unique_views` INT NOT NULL DEFAULT 0,
          `viewed` INT NOT NULL DEFAULT 0,
          `blocked` INT NOT NULL DEFAULT 0,
          `invalid` INT NOT NULL DEFAULT 0,
          `unsubscribed` INT NOT NULL DEFAULT 0,
          `created_at` TIMESTAMP NOT NULL,
          `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          UNIQUE KEY (`campaign_id`),
        KEY (`created_at`, `updated_at`),
        KEY (`user_id`)
        ) COMMENT 'needed for stupid SIB API design';");

        $this->execute("ALTER TABLE `suspended_campaign_tracker` ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin;");

    }
}
