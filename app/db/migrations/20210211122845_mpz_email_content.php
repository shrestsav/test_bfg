<?php

use Phinx\Migration\AbstractMigration;

class MpzEmailContent extends AbstractMigration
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
        $this->execute("CREATE TABLE `user_email_content` (
              `id` int(11) NOT NULL,
              `user_id` int(11) NOT NULL COMMENT 'unforced FK to users >id',
              `campaignID` bigint(20) NOT NULL,
              `email_content` text NOT NULL,
              `subject` VARCHAR(255) NOT NULL,
              `date_sent` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              `spam_score` decimal(10,2) NOT NULL,
              `flagged` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0- not spam, 1- is spam',
              `checked` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0- not checked for spam, 1- checked for spam'
            ) ENGINE=InnoDB DEFAULT CHARSET=latin1;
            ALTER TABLE `user_email_content`
              ADD PRIMARY KEY (`id`),
              ADD KEY `campaignID` (`campaignID`),
              ADD KEY `user_id` (`user_id`);
            ALTER TABLE `user_email_content`
              MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;"
        );
    }
}
