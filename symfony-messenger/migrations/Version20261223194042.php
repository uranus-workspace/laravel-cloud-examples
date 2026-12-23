<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

// Written with the Schema API instead of SQL, so the same migration runs on
// SQLite locally and on Postgres in Laravel Cloud.
final class Version20261223194042 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the reports table';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->createTable('reports');
        $table->addColumn('id', Types::INTEGER, ['autoincrement' => true]);
        $table->addColumn('status', Types::STRING, ['length' => 20]);
        $table->addColumn('requested_at', Types::DATETIME_IMMUTABLE);
        $table->addColumn('finished_at', Types::DATETIME_IMMUTABLE, ['notnull' => false]);
        $table->addColumn('handled_by', Types::STRING, ['length' => 100, 'notnull' => false]);
        $table->addColumn('attempts', Types::INTEGER);
        $table->setPrimaryKey(['id']);
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('reports');
    }
}
