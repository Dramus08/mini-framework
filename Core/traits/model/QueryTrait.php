<?php
namespace Core\Traits\Model;

use PDOException;
use stdClass;
use Exception;

trait QueryTrait
{
    /**
     * Vérifie si la table existe.
     */
    public function isTableExist(): bool
    {
        return $this->db->isTableExist($this->table);
    }

    /**
     * Récupère la structure de la table.
     */
    public function getColumnsInfoTable(): array
    {
        return $this->db->getColumnsInfoTable($this->table);
    }

    /**
     * Récupère uniquement les noms des colonnes.
     */
    public function getColumnsTable(): array
    {
        return $this->db->getColumnsTable($this->table);
    }

    /**
     * Filtre les données pour ne garder que les champs existants dans la table.
     */
    public function getFilteredData(array $data): array
    {
        return $this->db->getFilteredData($this->table, $data);
    }

    /**
     * Condition simple WHERE avec relations optionnelles
     */
    public function where(string $column, mixed $value, string $operator = '=', bool $withRelations = false): mixed
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$column} {$operator} :val";
        $this->db->query($sql, ['val' => $value]);
        $data = $this->getData()[0] ?? [];
        
        if (!$data) {
            return null;
        }
        
        $object = $this->hydrate($data);
        
        if ($withRelations) {
            $object->loadRelations();
        }
        
        return $object;
    }

    /**
     * Pagination optimisée avec relations
     */
    public function paginate(int $page = 1, int $perPage = 15, array $relations = []): array
    {
        $offset = ($page - 1) * $perPage;
        $sql = "SELECT * FROM {$this->table} ORDER BY {$this->primaryKey} DESC LIMIT :limit OFFSET :offset";
        
        $this->db->query($sql, ['limit' => $perPage, 'offset' => $offset]);
        $data = $this->getData() ?? [];
        $objects = $this->hydrateAll($data);
        
        if (!empty($relations)) {
            $this->batchLoadSpecificRelations($objects, $relations);
        }
        
        $countSql = "SELECT COUNT(*) as total FROM {$this->table}";
        $this->db->query($countSql);
        $total = $this->getData()[0]['total'] ?? 0;
        
        return [
            'data' => $objects,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => ceil($total / $perPage)
            ]
        ];
    }

    /**
     * Récupère les données avec tags
     */
    public function getItemsWithTags(?int $id = null, ?string $table = null): mixed
    {
        $table = $table ?? $this->table;
        if (!$table) {
            throw new Exception("Aucune table spécifiée pour getItemsWithTags().");
        }

        $columns = $this->getColumnsTable();
        $cols = implode(", ", array_map(fn($c) => "p.$c", $columns));

        $sql = "
            SELECT 
                $cols,
                t.id AS tag_id,
                t.name AS tag_name,
                t.color AS tag_color
            FROM {$table} AS p
            LEFT JOIN tagged_items ti 
                ON ti.tagged_table = :table 
                AND ti.tagged_id = p.id
            LEFT JOIN tags t 
                ON t.id = ti.tag_id
        ";

        $params = ['table' => $table];
        if (!is_null($id)) {
            $sql .= " WHERE p.id = :id";
            $params['id'] = $id;
        }

        $sql .= " ORDER BY p.created_at DESC";

        $this->db->query($sql, $params);
        $results = $this->getData();

        if (empty($results)) {
            return $id ? null : [];
        }

        $items = [];
        foreach ($results as $row) {
            $pid = $row['id'];

            if (!isset($items[$pid])) {
                $mainData = [];
                foreach ($columns as $col) {
                    $mainData[$col] = $row[$col] ?? null;
                }
                
                $items[$pid] = $this->hydrate($mainData);
                $items[$pid]->tags = [];
            }

            if (!empty($row['tag_id'])) {
                $tagData = [
                    'id' => $row['tag_id'],
                    'name' => $row['tag_name'],
                    'color' => $row['tag_color']
                ];
                
                $items[$pid]->tags[] = (object)$tagData;
            }
        }

        $final = array_values($items);
        
        if ($id) {
            return $final[0] ?? null;
        }
        
        return $final;
    }

    /**
     * Définit une réponse standardisée (succès ou erreur)
     */
    public function setResponse(
        bool $success = true,
        string $message = '',
        array $dataOrError = []): ?stdClass
    {
        return $this->db->setResponse($success, $message, $dataOrError);
    }

    /**
     * Retourne la dernière réponse complète
     */
    public function getResponse(): stdClass
    {
        return $this->db->getResponse();
    }

    /**
     * Récupère les données du response.
     */
    public function getData(): array
    {
        return $this->getResponse()->data;
    }

    /**
     * Gestion des erreurs PDO
     */
    protected function handlePDOError(PDOException $e, string $sql = '', array $params = []): ?stdClass
    {
        $errorCode = (int)($e->errorInfo[1] ?? 0);
        $errorMsg = $e->getMessage();
        $errorField = null;

        $messages = [
            1062 => "Une entrée avec cette valeur existe déjà.",
            1048 => "Le champ requis '{field}' ne peut pas être vide.",
            1452 => "La valeur d'une clé étrangère n'existe pas dans la table liée.",
            1451 => "Impossible de supprimer cet enregistrement car il est référencé ailleurs.",
            1364 => "Le champ '{field}' n'a pas de valeur par défaut.",
            1054 => "La colonne '{field}' n'existe pas dans la table.",
            1146 => "La table spécifiée est introuvable dans la base de données.",
            1064 => "Erreur de syntaxe SQL : vérifie ta requête."
        ];

        if (in_array($errorCode, [1062, 1048, 1364, 1054])) {
            if (preg_match("/(?:for key|Column|Field|Unknown column) '(.+?)'/", $errorMsg, $m)) {
                $errorField = $m[1];
            }
        }

        $userMessage = $messages[$errorCode] ?? "Erreur SQL : {$errorMsg}";
        if ($errorField) {
            $userMessage = str_replace('{field}', $errorField, $userMessage);
        }

        $this->logger?->logError(
            "Erreur SQL [Code: {$errorCode}] : {$errorMsg} | Champ: {$errorField} | SQL: {$sql} | Params: " . json_encode($params)
        );

        $responseData = ['sql_error' => $errorMsg, 'code' => $errorCode];
        if ($errorField) {
            $responseData['field'] = $errorField;
        }

        return $this->setResponse(false, $userMessage, $responseData);
    }
}