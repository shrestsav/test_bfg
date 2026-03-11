<?php

use Phinx\Migration\AbstractMigration;

class MpzUserDeactivateLog extends AbstractMigration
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
        $this->execute("CREATE TABLE `mpz_user_deactivate_log` (
          `id` int(11) NOT NULL,
          `user_id` int(11) NOT NULL,
          `reason` text NOT NULL,
          `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=latin1;
        ALTER TABLE `mpz_user_deactivate_log`
          ADD CONSTRAINT `mpz_user_deactivate_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
        ALTER TABLE `mpz_user_deactivate_log`
          ADD PRIMARY KEY (`id`);
        ALTER TABLE `mpz_user_deactivate_log`
          MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;");
    }
}
