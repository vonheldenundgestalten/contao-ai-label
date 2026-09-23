<?php

declare(strict_types=1);

namespace VHUG\ContaoAiLabel\Migration;

use Contao\CoreBundle\Migration\AbstractMigration;
use Contao\CoreBundle\Migration\MigrationResult;
use Doctrine\DBAL\Connection;

/**
 * Takes over the tl_files.aiGenerated checkbox of agorum-basic and muenster-basic.
 */
class AiGeneratedMigration extends AbstractMigration
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function shouldRun(): bool
    {
        $schemaManager = $this->connection->createSchemaManager();

        if (!$schemaManager->tablesExist(['tl_files'])) {
            return false;
        }

        $columns = array_change_key_case($schemaManager->listTableColumns('tl_files'));

        if (!isset($columns['aigenerated'], $columns['ailabel'])) {
            return false;
        }

        return (bool) $this->connection->fetchOne("SELECT COUNT(*) FROM tl_files WHERE aiGenerated = 1 AND aiLabel = ''");
    }

    public function run(): MigrationResult
    {
        $count = $this->connection->executeStatement("UPDATE tl_files SET aiLabel = 'generated' WHERE aiGenerated = 1 AND aiLabel = ''");

        return $this->createResult(true, \sprintf('Migrated %d AI generated file(s) to tl_files.aiLabel.', $count));
    }
}
