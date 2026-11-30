<?php

declare(strict_types=1);

namespace App\Migrations\Production;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261128073133 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'crash report data as files';
    }

    public function up(Schema $schema): void
    {
        $reports = $this->connection->fetchAllAssociative('SELECT * FROM crash_report');
        if ($reports) {
            foreach ($reports as $report) {

            }
        }
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs

    }
}
