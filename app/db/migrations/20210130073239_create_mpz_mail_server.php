<?php

use Phinx\Migration\AbstractMigration;

class CreateMpzMailServer extends AbstractMigration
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
        $this->execute("CREATE TABLE `mpz_mail_server_pools` (
          `id` INT(11) NOT NULL AUTO_INCREMENT,
          `pool_id` BIGINT NOT NULL COMMENT 'Its is the MailServerPoolId from MPZ',
          `type` TINYINT NOT NULL DEFAULT 0 COMMENT '0: disabled, 1: ME Sandbox, 2: ME Good Pool(80 - 100), 3: ME Bad Pool (70 - 80), 4: MP good sandbox , 5: MP bad sandbox , 6: MP (90+) , 7: MP (80 - 90), 8: MP (70 - 80)',
          PRIMARY KEY (`id`),
        KEY (`pool_id`, `type`),
          UNIQUE KEY (`pool_id`)
        ) COMMENT 'This will store the mail server pool data of the MPZ';");


        $this->execute("CREATE TABLE `has_mpz_mail_server_pool` (
          `user_id` INT(11) NOT NULL COMMENT 'FK to users table',
          `mpz_pool_id` INT(11) NOT NULL COMMENT 'FK to mpz_mail_server_pools table',
          PRIMARY KEY (`user_id`, `mpz_pool_id`),
          FOREIGN KEY (user_id) REFERENCES users(id),
          FOREIGN KEY (mpz_pool_id) REFERENCES mpz_mail_server_pools(id)
        ) COMMENT 'user-mpz_mail_server_pool relation for MPZ';");
    }
}
