<?php
namespace Database\Traits;

use PDOException;
use stdClass;

trait ErrorHandlingTrait
{
    /**
     * ⚠️ Méthode centralisée pour gérer toutes les erreurs PDO
     */
    protected function handlePDOError(PDOException $e, string $sql = '', array $params = []): stdClass
    {
        $errorCode = (int)($e->errorInfo[1] ?? 0);
        $errorMsg  = $e->getMessage();
        $errorField = null;

        $errorConfig = $this->getErrorConfig($errorCode, $errorMsg);
        $userMessage = $errorConfig['message'];
        $errorField = $errorConfig['field'];

        // Journalisation détaillée de l'erreur
        $this->logError("Erreur SQL", [
            'code' => $errorCode,
            'message' => $errorMsg,
            'field' => $errorField,
            'sql' => $sql,
            'params' => $params
        ]);

        // Préparation des données d'erreur pour la réponse
        $errorData = [
            'sql_error' => $errorMsg,
            'code'      => $errorCode,
        ];

        if ($errorField) {
            $errorData['field'] = $errorField;
        }

        return $this->setResponse(false, $userMessage, $errorData);
    }

    /**
     * Configuration centralisée des erreurs SQL
     */
    protected function getErrorConfig(int $errorCode, string $errorMsg): array
    {
        $errorMap = [
            1062 => [
                'message' => "Une entrée avec cette valeur existe déjà.",
                'extract_field' => "/for key '(.+?)'/"
            ],
            1048 => [
                'message' => "Le champ requis '{field}' ne peut pas être vide.",
                'extract_field' => "/Column '(.+?)'/"
            ],
            1452 => [
                'message' => "La valeur d'une clé étrangère n'existe pas dans la table liée.",
                'extract_field' => null
            ],
            1451 => [
                'message' => "Impossible de supprimer cet enregistrement car il est référencé ailleurs.",
                'extract_field' => null
            ],
            1364 => [
                'message' => "Le champ '{field}' n'a pas de valeur par défaut.",
                'extract_field' => "/Field '(.+?)'/"
            ],
            1054 => [
                'message' => "La colonne '{field}' n'existe pas dans la table.",
                'extract_field' => "/Unknown column '(.+?)'/"
            ],
            1146 => [
                'message' => "La table spécifiée est introuvable dans la base de données.",
                'extract_field' => null
            ],
            1064 => [
                'message' => "Erreur de syntaxe SQL : vérifiez votre requête.",
                'extract_field' => null
            ]
        ];

        $config = $errorMap[$errorCode] ?? [
            'message' => "Erreur SQL : {$errorMsg}",
            'extract_field' => null
        ];

        // Extraction du nom du champ si possible
        $field = null;
        if ($config['extract_field'] && preg_match($config['extract_field'], $errorMsg, $matches)) {
            $field = $matches[1];
            $config['message'] = str_replace('{field}', $field, $config['message']);
        }

        return [
            'message' => $config['message'],
            'field' => $field
        ];
    }

    /**
     * Vérifie si la dernière opération a réussi
     */
    public function isSuccess(): bool
    {
        $response = $this->getResponse();
        return $response->success ?? false;
    }

    /**
     * Récupère le dernier message d'erreur
     */
    public function getLastError(): string
    {
        $response = $this->getResponse();
        return !$response->success ? $response->message : '';
    }

    /**
     * Récupère les détails de la dernière erreur
     */
    public function getLastErrorDetails(): array
    {
        $response = $this->getResponse();
        return !$response->success ? ($response->data ?? []) : [];
    }
}