<?php
namespace Database\Traits;

use Exception;
use Core\Validators\DataValidator;

trait CRUDTrait
{
    /**
     * Crée un nouvel enregistrement
     */
    public function create(array $data, array $files = []): bool
    {
        if (!$this->tableName) {
            throw new Exception("Aucune table spécifiée pour la création.");
        }

        $this->validate = new DataValidator(
            $this->getColumnsInfoTable($this->tableName),
            $this->getFilteredData($this->tableName, $data)
        );

        try {
            if (!$this->isTableExist($this->tableName)) {
                throw new Exception("La table '{$this->tableName}' n'existe pas.");
            }

            $filtered = $this->validate->validate();

            if ($this->validate->isValidData()) {
                $sql = $this->buildInsertQuery($this->tableName, $filtered);
                return $this->execute($sql, $filtered);
            }

            $this->setResponse(false, 'Données de validation invalides', [
                'errors' => $this->validate->getErrors()
            ]);
            return false;

        } catch (Exception $e) {
            $this->logError("Erreur lors de la création", ['error' => $e->getMessage()]);
            $this->setResponse(false, $e->getMessage());
            return false;
        }
    }

    /**
     * Met à jour un enregistrement
     */
    public function update(int|string $id, array $data = [], array $files = []): bool
    {
        if (!$this->tableName) {
            throw new Exception("Aucune table spécifiée pour la mise à jour.");
        }

        $this->validate = new DataValidator(
            $this->getColumnsInfoTable($this->tableName),
            $this->getFilteredData($this->tableName, $data),
            $id
        );

        try {
            if (!$this->isTableExist($this->tableName)) {
                throw new Exception("La table '{$this->tableName}' n'existe pas.");
            }

            $filtered = $this->validate->validate();

            if ($this->validate->isValidData()) {
                $sql = $this->buildUpdateQuery($this->tableName, $filtered);
                $filtered['id'] = $id;
                return $this->execute($sql, $filtered);
            }

            $this->setResponse(false, 'Données de validation invalides', [
                'errors' => $this->validate->getErrors()
            ]);
            return false;

        } catch (Exception $e) {
            $this->logError("Erreur lors de la mise à jour", ['error' => $e->getMessage()]);
            $this->setResponse(false, $e->getMessage());
            return false;
        }
    }

    /**
     * Supprime un enregistrement
     */
    public function delete(int|string $id): bool
    {
        if (!$this->tableName) {
            throw new Exception("Aucune table spécifiée pour la suppression.");
        }

        $sql = "DELETE FROM {$this->tableName} WHERE {$this->primaryKey} = :id";
        return $this->execute($sql, ['id' => $id]);
    }

    /**
     * Construit une requête INSERT
     */
    protected function buildInsertQuery(string $table, array $data): string
    {
        $columns = array_keys($data);
        $placeholders = array_map(fn($c) => ":$c", $columns);

        return sprintf(
            "INSERT INTO %s (%s) VALUES (%s)",
            $table,
            implode(', ', $columns),
            implode(', ', $placeholders)
        );
    }

    /**
     * Construit une requête UPDATE
     */
    protected function buildUpdateQuery(string $table, array $data): string
    {
        $set = implode(', ', array_map(fn($col) => "$col = :$col", array_keys($data)));
        return "UPDATE {$table} SET {$set} WHERE {$this->primaryKey} = :id";
    }

    /**
     * Vérifie si une table existe
     */
    public function isTableExist(string $table): bool
    {
        $sql = "SHOW TABLES LIKE :table";
        $result = $this->fetchOne($sql, ['table' => $table]);
        return !empty($result);
    }

    /**
     * Récupère les informations des colonnes d'une table
     */
    public function getColumnsInfoTable(string $table): array
    {
        if (!$this->isTableExist($table)) {
            return [];
        }
        
        $result = $this->fetchAll("DESCRIBE {$table}");
        return $result ?: [];
    }

    /**
     * Récupère les noms des colonnes d'une table
     */
    public function getColumnsTable(string $table): array
    {
        $columns = $this->getColumnsInfoTable($table);
        return !empty($columns) ? array_column($columns, 'Field') : [];
    }

    /**
     * Filtre les données pour ne garder que les champs existants dans la table
     */
    public function getFilteredData(string $table, array $data): array
    {
        $columns = $this->getColumnsTable($table);
        $filtered = array_intersect_key($data, array_flip($columns));

        if (empty($filtered)) {
            throw new Exception("Aucune donnée valide trouvée pour la table '{$table}'.");
        }
        
        return $filtered;
    }
}