<?php
namespace Database\Traits;

use PDO;
use PDOException;

trait QueryTrait
{
    /**
     * 🔍 Exécute une requête SQL (SELECT ou INSERT/UPDATE/DELETE)
     */
    public function query(string $sql, ?array $params = null, bool $single = false): bool
    {
        try {
            $stmt = $params ? $this->getConnection()->prepare($sql) : $this->getConnection()->query($sql);

            if ($params) {
                $stmt->execute($params);
            }

            $result = $single ? $stmt->fetch() : $stmt->fetchAll();
            
            $this->logInfo("Requête exécutée avec succès", ['sql' => $sql, 'params' => $params]);
            $this->setResponse(true, 'Données récupérées avec succès', [
                'data' => $result,
                'lastInsertId' => $this->lastInsertId(),
            ]);

            return true;

        } catch (PDOException $e) {
            $this->handlePDOError($e, $sql, $params ?? []);
            return false;
        }
    }

    /**
     * ⚙️ Exécution rapide pour INSERT / UPDATE / DELETE
     */
    public function execute(string $sql, array $params = []): bool
    {
        try {
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->execute($params);

            //$this->logInfo("Exécution SQL réussie", ['sql' => $sql, 'params' => $params]);
            $this->setResponse(true, 'Opération exécutée avec succès', [
                'lastInsertId' => $this->lastInsertId(),
                'rowCount'     => $stmt->rowCount(),
            ]);

            return true;

        } catch (PDOException $e) {
            $this->handlePDOError($e, $sql, $params);
            return false;
        }
    }

    /**
     * Prépare une requête SQL
     */
    public function prepare(string $sql): \PDOStatement|false
    {
        try {
            $stmt = $this->getConnection()->prepare($sql);
            $this->logInfo("Requête préparée avec succès", ['sql' => $sql]);
            return $stmt;
        } catch (PDOException $e) {
            $this->handlePDOError($e, $sql);
            return false;
        }
    }

    /**
     * Récupère une seule ligne
     */
    public function fetchOne(string $sql, array $params = []): mixed
    {
        $this->query($sql, $params, true);
        $response = $this->getResponse();
        return $response->success ? ($response->data['data'] ?? null) : null;
    }

    /**
     * Récupère toutes les lignes
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        $this->query($sql, $params, false);
        $response = $this->getResponse();
        return $response->success ? ($response->data['data'] ?? []) : [];
    }

    /**
     * Compte le nombre d'enregistrements
     */
    public function count(string $table, string $where = '', array $params = []): int
    {
        $sql = "SELECT COUNT(*) as count FROM {$table}";
        if ($where) {
            $sql .= " WHERE {$where}";
        }

        $result = $this->fetchOne($sql, $params);
        return $result['count'] ?? 0;
    }
}