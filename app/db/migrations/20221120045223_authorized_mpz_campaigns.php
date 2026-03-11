<?php

use Phinx\Migration\AbstractMigration;

class AuthorizedMpzCampaigns extends AbstractMigration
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
        $this->execute("CREATE TABLE `authorized_mpz_campaigns` (
            `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
            `authorized_id` int(11) UNSIGNED NOT NULL COMMENT 'ID from account_authorization table',
            `parent_campaign_id` int(11) UNSIGNED NOT NULL COMMENT 'campaign ID from parent campaign',
            `campaign_id` int(11) UNSIGNED NULL COMMENT 'campaign ID of running campaign',
            `campaign_name` VARCHAR(256) NOT NULL COMMENT 'parent campaign name',
            `transpond_status` VARCHAR(191) NULL COMMENT 'current status of campaign on transpond',
            `start_date` timestamp NOT NULL COMMENT 'campaign start date in UTC',
            `from_name` VARCHAR(191) NOT NULL COMMENT 'name to send campaign from',
            `from_address` VARCHAR(191) NOT NULL COMMENT 'email to send campaign from',
            `reply_address` VARCHAR(191) NOT NULL COMMENT 'email used as reply address',
            `groups` TEXT NOT NULL COMMENT 'groups to include in campaign',
            `campaign_data` TEXT NULL COMMENT 'Temporary: Cleared after status 1',
            `status` tinyint NOT NULL DEFAULT 0 COMMENT 'For Cron: 0 - Pending | 1 - Created | 2 - Processed | 3 - Retryable | 4 - Non-retryable',
            `last_synced_on` DATETIME NULL COMMENT 'last synced time of campaign stats',
            `total_subscribers` int(11) UNSIGNED NULL,
            `total_opens` int(11) UNSIGNED NULL,
            `total_clicks` int(11) UNSIGNED NULL,
            `hard_bounces` int(11) UNSIGNED NULL,
            `soft_bounces` int(11) UNSIGNED NULL,
            `unique_opens` int(11) UNSIGNED NULL,
            `unique_clicks` int(11) UNSIGNED NULL,
            `total_sent` int(11) UNSIGNED NULL,
            `total_dropped` int(11) UNSIGNED NULL,
            `total_unsubscribes` int(11) UNSIGNED NULL,
            `total_junk_reports` int(11) UNSIGNED NULL,
            `unique_junk_reports` int(11) UNSIGNED NULL,
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            `updated_at` timestamp NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`id`),
            FOREIGN KEY (authorized_id) REFERENCES account_authorization(id)
          ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin COMMENT='Table to store running campaign status which are ran by Authorized Users on other user accounts';");
    }
}
