<?php
declare(strict_types=1);

namespace OCA\OpsSuite\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version2380Date20260629000000 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if ($schema->hasTable('ops_3d_models')) {
            $table = $schema->getTable('ops_3d_models');
            if ($table->hasColumn('document_id')) {
                $col = $table->getColumn('document_id');
                $col->setNotnull(false);
                $col->setDefault(null);
            }
        }

        return $schema;
    }
}
