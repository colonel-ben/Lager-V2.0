<?php
declare(strict_types=1);
namespace OCA\Lager\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\DB\Types;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version010200Date20261222000000 extends SimpleMigrationStep {
	public function __construct(private IDBConnection $db) {}

	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		$schema = $schemaClosure();
		if (!$schema->hasTable('lager_warehouses')) {
			$t = $schema->createTable('lager_warehouses');
			$t->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true]);
			$t->addColumn('location_id', Types::BIGINT, ['notnull' => true, 'default' => 0]);
			$t->addColumn('name', Types::STRING, ['notnull' => true, 'length' => 100]);
			$t->addColumn('description', Types::TEXT, ['notnull' => false]);
			$t->addColumn('created_at', Types::BIGINT, ['notnull' => true, 'default' => 0]);
			$t->setPrimaryKey(['id']);
			$t->addIndex(['location_id'], 'lager_wh_loc');
		}
		if ($schema->hasTable('lager_cabinets') && !$schema->getTable('lager_cabinets')->hasColumn('warehouse_id')) {
			$t = $schema->getTable('lager_cabinets');
			$t->addColumn('warehouse_id', Types::BIGINT, ['notnull' => true, 'default' => 0]);
			$t->addIndex(['warehouse_id'], 'lager_cab_wh');
		}
		if ($schema->hasTable('lager_movements') && !$schema->getTable('lager_movements')->hasColumn('warehouse_name')) {
			$schema->getTable('lager_movements')->addColumn('warehouse_name', Types::STRING, ['notnull' => false, 'length' => 100]);
		}
		return $schema;
	}

	public function postSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void {
		$qb = $this->db->getQueryBuilder();
		$qb->selectDistinct('location_id')->from('lager_cabinets')
			->where($qb->expr()->eq('warehouse_id', $qb->createNamedParameter(0, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->gt('location_id', $qb->createNamedParameter(0, IQueryBuilder::PARAM_INT)));
		$rows = $qb->executeQuery()->fetchAllNumeric();
		foreach ($rows as $row) {
			$locId = (int)$row[0];
			$ins = $this->db->getQueryBuilder();
			$ins->insert('lager_warehouses')->values([
				'location_id' => $ins->createNamedParameter($locId, IQueryBuilder::PARAM_INT),
				'name' => $ins->createNamedParameter('Hauptlager'),
				'created_at' => $ins->createNamedParameter(time(), IQueryBuilder::PARAM_INT),
			])->executeStatement();
			$whId = (int)$this->db->lastInsertId('lager_warehouses');
			$upd = $this->db->getQueryBuilder();
			$upd->update('lager_cabinets')->set('warehouse_id', $upd->createNamedParameter($whId, IQueryBuilder::PARAM_INT))
				->where($upd->expr()->eq('location_id', $upd->createNamedParameter($locId, IQueryBuilder::PARAM_INT)))
				->andWhere($upd->expr()->eq('warehouse_id', $upd->createNamedParameter(0, IQueryBuilder::PARAM_INT)))->executeStatement();
		}
	}
}
