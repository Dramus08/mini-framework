<?php
namespace Core\Traits\Model;

use Core\Model;
use Exception;
use stdClass;

trait CRUDTrait
{
    /**
     * Crée un nouvel enregistrement.
     */
    public function create(array $data, array $files = []): bool
    {
        return $this->db::create($this->table, $data, $files);
    }

    /**
     * Met à jour un enregistrement.
     */
    public function update(int|string $id, array $data = [], array $files = []): bool
    {
        $dbInstance = $this->db->getInstance();
        return $dbInstance::update($this->table, $id, $data, $files);
    }

    /**
     * Supprime un enregistrement.
     */
    public function delete(int|string $id): bool
    {
        return $this->db->delete($this->table, $id);
    }

    /**
     * Récupère un enregistrement par ID
     */
    public function find(int|string $id, bool $withRelations = false, array $specificRelations = []): ?static
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = :id";
        $this->db->query($sql, ['id' => $id]);

        $data = $this->getData()[0] ?? null;
        
        if (!$data) {
            return null;
        }
        
        $object = $this->hydrate($data);
        
        if ($withRelations) {
            if (!empty($specificRelations)) {
                foreach ($specificRelations as $relation) {
                    $object->loadRelation($relation);
                }
            } else {
                $object->loadRelations();
            }
        }
        
        return $object;
    }

    /**
     * Récupère le premier enregistrement correspondant.
     */
    public function first(string $column, mixed $value, string $operator = '='): mixed
    {
        return $this->where($column, $value, $operator);
    }

    /**
     * Récupère tous les enregistrements
     */
    public function all(bool $withRelations = false, array $specificRelations = []): array
    {
        $sql = "SELECT * FROM {$this->table} ORDER BY {$this->primaryKey} DESC";
        $this->db->query($sql);

        $data = $this->getData() ?? [];
        $objects = $this->hydrateAll($data);
        
        if ($withRelations && !empty($this->relations)) {
            if (!empty($specificRelations)) {
                $this->batchLoadSpecificRelations($objects, $specificRelations);
            } else {
                $this->batchLoadAllRelations($objects);
            }
        }
        
        return $objects;
    }

    /**
     * Hydrate un objet depuis un tableau.
     */
    protected function hydrate(array $row): static
    {
        $obj = new static();
        foreach ($row as $key => $value) {
            if (property_exists($obj, $key)) {
                $obj->$key = $value;
            } else {
                $obj->fields[$key] = $value;
            }
        }
        return $obj;
    }

    /**
     * Hydrate plusieurs objets.
     */
    protected function hydrateAll(array $rows): array
    {
        return array_map(fn($r) => $this->hydrate($r), $rows);
    }

    /**
     * Retourne les données sous forme de tableau
     */
    public function toArray(bool $withRelations = false): array
    {
        $data = [];
        
        foreach ($this->fields as $key => $value) {
            $data[$key] = $value;
        }
        
        if ($withRelations) {
            foreach ($this->relations as $relation) {
                $relationKey = $this->getRelationKey($relation['related_model']);
                if (isset($this->{$relationKey})) {
                    if ($relation['type'] === self::HAS_MANY || $relation['type'] === self::MANY_TO_MANY) {
                        $data[$relationKey] = array_map(fn($item) => $item->toArray(false), $this->{$relationKey});
                    } else {
                        $data[$relationKey] = $this->{$relationKey}->toArray(false);
                    }
                }
            }
        }
        
        return $data;
    }
}