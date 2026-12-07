<?php

declare(strict_types=1);

namespace App\Migrations\Production;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207132050 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'change column name in bio table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE user_bio CHANGE bio content LONGTEXT NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE user_bio CHANGE content bio LONGTEXT NOT NULL');
    }
}
