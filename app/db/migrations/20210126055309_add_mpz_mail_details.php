<?php

use Phinx\Migration\AbstractMigration;

class AddMpzMailDetails extends AbstractMigration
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
        $this->execute("ALTER TABLE `users` ADD `mpz_username` VARCHAR(250) NULL DEFAULT NULL AFTER `used_contacts`, ADD `mpz_pw` VARCHAR(250) NULL DEFAULT NULL AFTER `mpz_username`, ADD `mpz_api_key` TEXT NULL DEFAULT NULL AFTER `mpz_pw`, ADD `mpz_account_id` BIGINT NULL DEFAULT NULL AFTER `mpz_api_key`;");
    }
}
