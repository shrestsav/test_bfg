<?php

use Phinx\Migration\AbstractMigration;

class AccountAuthorizationTable extends AbstractMigration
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
        $this->execute("CREATE TABLE `account_authorization` (
            `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
            `requester_id` int(11) NOT NULL,
            `approver_id` int(11) NOT NULL,
            `status` tinyint(4) NOT NULL DEFAULT 0 COMMENT '1: Approved | 0: Pending',
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            `updated_at` timestamp NOT NULL DEFAULT current_timestamp(),
            `deleted_at` timestamp NULL,
            PRIMARY KEY (`id`),
            FOREIGN KEY (requester_id) REFERENCES users(id),
            FOREIGN KEY (approver_id) REFERENCES users(id)
          ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin COMMENT='Table to store account authorization request status';");
    }
}
