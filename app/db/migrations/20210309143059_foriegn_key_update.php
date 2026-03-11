<?php

use Phinx\Migration\AbstractMigration;

class ForiegnKeyUpdate extends AbstractMigration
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
         $this->execute("ALTER TABLE has_mpz_mail_server_pool 
            DROP FOREIGN KEY `has_mpz_mail_server_pool_ibfk_1`;
            ALTER TABLE has_mpz_mail_server_pool 
            ADD CONSTRAINT `has_mpz_mail_server_pool_user`
              FOREIGN KEY (`user_id`)
              REFERENCES users (`id`)
              ON DELETE CASCADE
              ON UPDATE CASCADE;
              ALTER TABLE mpz_user_deactivate_log 
            DROP FOREIGN KEY `mpz_user_deactivate_log_user`;
            ALTER TABLE mpz_user_deactivate_log 
            ADD CONSTRAINT `mpz_user_deactivate_log_user`
              FOREIGN KEY (`user_id`)
              REFERENCES users (`id`)
              ON DELETE CASCADE
              ON UPDATE CASCADE"
        );
    }
}
