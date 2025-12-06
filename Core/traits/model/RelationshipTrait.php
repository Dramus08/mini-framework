<?php
namespace Core\Traits\Model;

trait RelationshipTrait
{
    // Constantes pour les types de relations
    public const HAS_ONE = 'has_one';
    public const HAS_MANY = 'has_many';
    public const BELONGS_TO = 'belongs_to';
    public const MANY_TO_MANY = 'many_to_many';
    
    // Configuration des relations et optimisations
    protected array $relations = [];
    private array $loadedRelations = [];
    private array $loadingDepth = [];
    private int $maxDepth = 3;
    
    // Cache pour le batch loading
    private static array $batchCache = [];

    /**
     * Définit une relation has_one
     */
    protected function hasOne(string $relatedModel, ?string $foreignKey = null, ?string $localKey = null): void
    {
        $foreignKey = $foreignKey ?? $this->getDefaultForeignKey();
        $localKey = $localKey ?? $this->primaryKey;
        
        $this->relations[] = [
            'type' => self::HAS_ONE,
            'related_model' => $relatedModel,
            'foreign_key' => $foreignKey,
            'local_key' => $localKey,
            'lazy' => true
        ];
    }

    /**
     * Définit une relation has_many
     */
    protected function hasMany(string $relatedModel, ?string $foreignKey = null, ?string $localKey = null): void
    {
        $foreignKey = $foreignKey ?? $this->getDefaultForeignKey();
        $localKey = $localKey ?? $this->primaryKey;
        
        $this->relations[] = [
            'type' => self::HAS_MANY,
            'related_model' => $relatedModel,
            'foreign_key' => $foreignKey,
            'local_key' => $localKey,
            'lazy' => true
        ];
    }

    /**
     * Définit une relation belongs_to
     */
    protected function belongsTo(string $relatedModel, ?string $foreignKey = null, ?string $ownerKey = null): void
    {
        $foreignKey = $foreignKey ?? $this->getDefaultBelongsToForeignKey($relatedModel);
        $ownerKey = $ownerKey ?? 'id';
        
        $this->relations[] = [
            'type' => self::BELONGS_TO,
            'related_model' => $relatedModel,
            'foreign_key' => $foreignKey,
            'owner_key' => $ownerKey,
            'lazy' => true
        ];
    }

    /**
     * Définit une relation many_to_many
     */
    protected function belongsToMany(string $relatedModel, string $pivotTable, ?string $foreignPivotKey = null, ?string $relatedPivotKey = null): void
    {
        $foreignPivotKey = $foreignPivotKey ?? $this->getDefaultForeignKey();
        $relatedPivotKey = $relatedPivotKey ?? $this->getDefaultForeignKey($relatedModel);
        
        $this->relations[] = [
            'type' => self::MANY_TO_MANY,
            'related_model' => $relatedModel,
            'pivot_table' => $pivotTable,
            'foreign_pivot_key' => $foreignPivotKey,
            'related_pivot_key' => $relatedPivotKey,
            'lazy' => true
        ];
    }

    /**
     * Charge uniquement les relations spécifiées
     */
    public function with(array $relations): static
    {
        foreach ($relations as $relation) {
            $this->loadRelation($relation);
        }
        return $this;
    }

    /**
     * Charge toutes les relations pour cet objet avec contrôle de profondeur
     */
    public function loadRelations(int $maxDepth = 3): static
    {
        $this->maxDepth = $maxDepth;
        $this->loadingDepth = [];
        $this->loadRelationsRecursive(1);
        return $this;
    }

    /**
     * Charge une relation spécifique
     */
    public function loadRelation(string $relationName): static
    {
        foreach ($this->relations as $relation) {
            $relationKey = $this->getRelationKey($relation['related_model']);
            
            if ($relationKey === $relationName) {
                $this->loadSingleRelation($relation, 1);
                break;
            }
        }
        return $this;
    }

    /**
     * Récupère tous les enregistrements avec des relations spécifiques
     */
    public function allWith(array $relations = []): array
    {
        return $this->all(true, $relations);
    }

    // Méthodes privées pour la gestion des relations
    private function handleRelationAccess(string $name): mixed
    {
        foreach ($this->relations as $relation) {
            $relationKey = $this->getRelationKey($relation['related_model']);
            
            if ($relationKey === $name) {
                if ($relation['lazy'] ?? true) {
                    $this->loadRelation($name);
                }
                return $this->{$name} ?? null;
            }
        }
        
        return null;
    }

    private function loadRelationsRecursive(int $currentDepth): void
    {
        if ($currentDepth > $this->maxDepth) {
            return;
        }
        
        foreach ($this->relations as $relation) {
            $relationKey = $this->getRelationKey($relation['related_model']);
            $depthKey = $relationKey . '_' . $currentDepth;
            
            if (in_array($depthKey, $this->loadingDepth)) {
                continue;
            }
            
            $this->loadingDepth[] = $depthKey;
            $this->loadSingleRelation($relation, $currentDepth);
        }
    }

    private function loadSingleRelation(array $relation, int $currentDepth): void
    {
        $relationKey = $this->getRelationKey($relation['related_model']);
        
        if (in_array($relationKey, $this->loadedRelations)) {
            return;
        }
        
        $this->loadedRelations[] = $relationKey;
        
        switch ($relation['type']) {
            case self::HAS_ONE:
                $this->loadHasOneRelation($relation, $relationKey, $currentDepth);
                break;
            case self::HAS_MANY:
                $this->loadHasManyRelation($relation, $relationKey, $currentDepth);
                break;
            case self::BELONGS_TO:
                $this->loadBelongsToRelation($relation, $relationKey, $currentDepth);
                break;
            case self::MANY_TO_MANY:
                $this->loadManyToManyRelation($relation, $relationKey, $currentDepth);
                break;
        }
    }

    private function loadHasOneRelation(array $relation, string $relationKey, int $currentDepth): void
    {
        $relatedModel = new $relation['related_model']();
        $foreignKey = $relation['foreign_key'];
        $localKeyValue = $this->{$relation['local_key']} ?? null;
        
        if ($localKeyValue) {
            $result = $relatedModel->where($foreignKey, $localKeyValue);
            if ($result && $currentDepth < $this->maxDepth) {
                $result->loadRelationsRecursive($currentDepth + 1);
            }
            $this->{$relationKey} = $result;
        }
    }

    private function loadHasManyRelation(array $relation, string $relationKey, int $currentDepth): void
    {
        $relatedModel = new $relation['related_model']();
        $foreignKey = $relation['foreign_key'];
        $localKeyValue = $this->{$relation['local_key']} ?? null;
        
        if ($localKeyValue) {
            $sql = "SELECT * FROM {$relatedModel->getTable()} WHERE {$foreignKey} = :value";
            $relatedModel->db->query($sql, ['value' => $localKeyValue]);
            $results = $relatedModel->getData();
            $objects = $relatedModel->hydrateAll($results);
            
            if ($currentDepth < $this->maxDepth) {
                foreach ($objects as $object) {
                    $object->loadRelationsRecursive($currentDepth + 1);
                }
            }
            
            $this->{$relationKey} = $objects;
        }
    }

    private function loadBelongsToRelation(array $relation, string $relationKey, int $currentDepth): void
    {
        $relatedModel = new $relation['related_model']();
        $foreignKey = $relation['foreign_key'];
        $foreignKeyValue = $this->{$foreignKey} ?? null;
        
        if ($foreignKeyValue) {
            $result = $relatedModel->find($foreignKeyValue);
            if ($result && $currentDepth < $this->maxDepth) {
                $result->loadRelationsRecursive($currentDepth + 1);
            }
            $this->{$relationKey} = $result;
        }
    }

    private function loadManyToManyRelation(array $relation, string $relationKey, int $currentDepth): void
    {
        $relatedModel = new $relation['related_model']();
        $pivotTable = $relation['pivot_table'];
        $foreignPivotKey = $relation['foreign_pivot_key'];
        $relatedPivotKey = $relation['related_pivot_key'];
        $localKeyValue = $this->{$this->primaryKey} ?? null;
        
        if ($localKeyValue) {
            $sql = "
                SELECT r.* 
                FROM {$relatedModel->getTable()} r
                INNER JOIN {$pivotTable} p ON r.{$relatedModel->getPrimaryKey()} = p.{$relatedPivotKey}
                WHERE p.{$foreignPivotKey} = :value
            ";
            
            $relatedModel->db->query($sql, ['value' => $localKeyValue]);
            $results = $relatedModel->getData();
            $objects = $relatedModel->hydrateAll($results);
            
            if ($currentDepth < $this->maxDepth) {
                foreach ($objects as $object) {
                    $object->loadRelationsRecursive($currentDepth + 1);
                }
            }
            
            $this->{$relationKey} = $objects;
        }
    }

    private function batchLoadAllRelations(array $objects): void
    {
        foreach ($this->relations as $relation) {
            $this->batchLoadRelation($objects, $relation);
        }
    }

    private function batchLoadSpecificRelations(array $objects, array $relationNames): void
    {
        foreach ($this->relations as $relation) {
            $relationKey = $this->getRelationKey($relation['related_model']);
            if (in_array($relationKey, $relationNames)) {
                $this->batchLoadRelation($objects, $relation);
            }
        }
    }

    private function batchLoadRelation(array $objects, array $relation): void
    {
        if (empty($objects)) return;
        
        $relatedModel = new $relation['related_model']();
        $foreignKey = $relation['foreign_key'];
        
        $ids = array_map(fn($obj) => $obj->{$relation['local_key']}, $objects);
        $ids = array_unique(array_filter($ids));
        
        if (empty($ids)) return;
        
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        
        switch ($relation['type']) {
            case self::HAS_ONE:
            case self::HAS_MANY:
                $sql = "SELECT * FROM {$relatedModel->getTable()} WHERE {$foreignKey} IN ($placeholders)";
                break;
            case self::BELONGS_TO:
                $sql = "SELECT * FROM {$relatedModel->getTable()} WHERE {$relatedModel->getPrimaryKey()} IN ($placeholders)";
                break;
            case self::MANY_TO_MANY:
                $pivotTable = $relation['pivot_table'];
                $foreignPivotKey = $relation['foreign_pivot_key'];
                $relatedPivotKey = $relation['related_pivot_key'];
                $sql = "
                    SELECT r.*, p.{$foreignPivotKey} as pivot_key
                    FROM {$relatedModel->getTable()} r
                    INNER JOIN {$pivotTable} p ON r.{$relatedModel->getPrimaryKey()} = p.{$relatedPivotKey}
                    WHERE p.{$foreignPivotKey} IN ($placeholders)
                ";
                break;
            default:
                return;
        }
        
        $relatedModel->db->query($sql, $ids);
        $relatedData = $relatedModel->getData();
        
        $groupedData = [];
        foreach ($relatedData as $item) {
            if ($relation['type'] === self::MANY_TO_MANY) {
                $fkValue = $item['pivot_key'];
                unset($item['pivot_key']);
            } else {
                $fkValue = $relation['type'] === self::BELONGS_TO ? $item[$relatedModel->getPrimaryKey()] : $item[$foreignKey];
            }
            
            $groupedData[$fkValue][] = $item;
        }
        
        foreach ($objects as $object) {
            $relationKey = $this->getRelationKey($relation['related_model']);
            $objectId = $object->{$relation['local_key']};
            
            if (isset($groupedData[$objectId])) {
                if ($relation['type'] === self::HAS_ONE || $relation['type'] === self::BELONGS_TO) {
                    $object->{$relationKey} = $relatedModel->hydrate($groupedData[$objectId][0]);
                } else {
                    $object->{$relationKey} = $relatedModel->hydrateAll($groupedData[$objectId]);
                }
            }
        }
    }

    private function getDefaultForeignKey(?string $modelName = null): string
    {
        if ($modelName) {
            $modelClass = new $modelName();
            $tableName = $modelClass->getTable();
            return str_replace('{table}', $tableName, $this->namingConventions['foreign_key']);
        }
        
        return str_replace('{table}', $this->table, $this->namingConventions['foreign_key']);
    }

    private function getDefaultBelongsToForeignKey(string $relatedModel): string
    {
        return $this->getDefaultForeignKey($relatedModel);
    }

    private function getRelationKey(string $modelClass): string
    {
        $model = new $modelClass();
        $tableName = $model->getTable();
        
        $pattern = $this->namingConventions['relation_name'];
        $key = str_replace('{table}', $tableName, $pattern);
        
        return lcfirst(str_replace(' ', '', ucwords(str_replace('_', ' ', $key))));
    }
}