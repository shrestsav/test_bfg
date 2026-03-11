<?php

use Phinx\Migration\AbstractMigration;

class CreatePoolIpsTable extends AbstractMigration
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
        $table = $this->table('pool_ips');
        $table->addColumn('ip', 'string', ['limit' => 20])
            ->addColumn('domain', 'string', ['limit' => 60, 'comment' => 'domain that belongs with the IP. E.g. mailervio2.com'])
            ->addColumn('is_sandbox_ip', 'smallinteger', ['limit' => 1, 'default' => 0,'comment' => '0: not sandbox IP | 1: sandbox IP'])
            ->addColumn('status', 'smallinteger', ['limit' => 1, 'default' => 1,'comment' => '0: disabled | 1: active'])
            ->addColumn('level', 'smallinteger', ['limit' => 2, 'comment' => 'pool lvl. Currently 1-7. If muliple IP\'s have lvl eg. 1 then user gets either random. Used to have multiple IP\'s for same pool'])
            ->save();
    }
}
