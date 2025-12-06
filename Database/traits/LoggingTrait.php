<?php
namespace Database\Traits;

use Core\Logger;

trait LoggingTrait
{
    protected ?Logger $logger = null;
    protected string $logFile = __DIR__ . "/../logs/database.log";

    /**
     * Initialise le logger
     */
    protected function initLogger(): void
    {
        if (!$this->logger) {
            $this->logger = new Logger($this->logFile);
        }
    }

    /**
     * Log un message d'information
     */
    public function logInfo(string $message, array $context = []): void
    {
        $this->initLogger();
        $this->logger->logInfo($this->formatLogMessage($message, $context));
        
        // Log supplémentaire dans la base de données si disponible
        $this->logToDatabase('info', $message, $context);
    }

    /**
     * Log une erreur
     */
    public function logError(string $message, array $context = []): void
    {
        $this->initLogger();
        $this->logger->logError($this->formatLogMessage($message, $context));
        
        // Log supplémentaire dans la base de données si disponible
        $this->logToDatabase('error', $message, $context);
    }

    /**
     * Log un succès
     */
    public function logSuccess(string $message, array $context = []): void
    {
        $this->initLogger();
        $this->logger->logInfo("[SUCCESS] " . $this->formatLogMessage($message, $context));
        $this->logToDatabase('success', $message, $context);
    }

    /**
     * Log un avertissement
     */
    public function logWarning(string $message, array $context = []): void
    {
        $this->initLogger();
        $this->logger->logInfo("[WARNING] " . $this->formatLogMessage($message, $context));
        $this->logToDatabase('warning', $message, $context);
    }

    /**
     * Formate le message de log avec le contexte
     */
    protected function formatLogMessage(string $message, array $context = []): string
    {
        if (!empty($context)) {
            $message .= " | Context: ";//x . json_encode($context);
        }
        return $message;
    }

    /**
     * Log dans la base de données
     */
    protected function logToDatabase(string $type, string $message, array $context = []): void
    {
        try {
            $sql = "
                INSERT INTO app_logs (type, message, context, user_id, ip_address, user_agent, created_at)
                VALUES (:type, :message, :context, :user_id, :ip, :agent, NOW())
            ";

            $this->execute($sql, [
                ':type'    => $type,
                ':message' => $message,
                ':context' => "Context a prendre en jeu",
                ':user_id' => $_SESSION['user']['id'] ?? null,
                ':ip'      => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                ':agent'   => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            ]);
        } catch (\Exception $e) {
            // Fallback: log dans le fichier si la table n'existe pas
            error_log("Erreur de log DB: " . $e->getMessage());
        }
    }

    /**
     * Récupère les logs depuis la base de données
     */
    public function getLogs(?string $type = null, int $limit = 100): array
    {
        $sql = "SELECT * FROM app_logs";
        $params = [];

        if ($type) {
            $sql .= " WHERE type = :type";
            $params[':type'] = $type;
        }

        $sql .= " ORDER BY created_at DESC LIMIT :limit";
        $params[':limit'] = $limit;

        return $this->fetchAll($sql, $params);
    }
}