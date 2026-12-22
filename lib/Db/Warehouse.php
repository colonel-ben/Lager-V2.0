<?php
declare(strict_types=1);
namespace OCA\Lager\Db;

use JsonSerializable;
use OCP\AppFramework\Db\Entity;

class Warehouse extends Entity implements JsonSerializable {
	protected int $locationId = 0;
	protected string $name = '';
	protected ?string $description = null;
	protected int $createdAt = 0;

	public function jsonSerialize(): array {
		return [
			'id' => (int)$this->getId(),
			'location_id' => $this->locationId,
			'name' => $this->name,
			'description' => $this->description,
			'created_at' => $this->createdAt,
		];
	}
}
