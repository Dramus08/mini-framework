<?php
namespace Core;

use Exception;

class Logger
{
    protected string $logDir;
    protected string $defaultLogFile;
    protected string $logLevel;
    
    protected array $levels = ['debug', 'info', 'success', 'warning', 'error', 'critical'];
    protected array $levelPriority = [
        'debug' => 100,
        'info' => 200,
        'success' => 250,
        'warning' => 300,
        'error' => 400,
        'critical' => 500
    ];

    protected array $logFiles = [
        'error' => 'storages/logs/site_errors.log',
        'warning' => 'storages/logs/site_warning.log',
        'info' => 'storages/logs/site_info.log',
        'success' => 'storages/logs/site_success.log',
        'sql_query' => 'storages/logs/sql_query.log',
        'sql_crud' => 'storages/logs/sql_crud.log',
        'debug' => 'storages/logs/site_debug.log',
        'critical' => 'storages/logs/site_critical.log'
    ];

    // Formats de log personnalisables
    protected array $logFormats = [
        'default' => "[{datetime}] {level}: {message} {context}",
        'sql' => "[{datetime}] {level}: {duration}ms | {query} | Params: {params}",
        'crud' => "[{datetime}] {level}: {operation} | Table: {table} | ID: {id} | Data: {data}"
    ];

    private static ?self $instance = null;

    public function __construct(?string $logDir = null, string $logLevel = 'info')
    {
        $this->logDir = $logDir ?? dirname(__DIR__) . '/../storages/logs';
        $this->defaultLogFile = $this->logDir . '/app.log';
        $this->logLevel = $logLevel;

        $this->initializeLogFiles();
        self::$instance = $this;
    }

    /**
     * Singleton pattern
     */
    public static function getInstance(): self
    {
        if (!self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Initialise tous les fichiers de log
     */
    protected function initializeLogFiles(): void
    {
        // Crée le dossier principal s'il n'existe pas
        if (!is_dir($this->logDir)) {
            mkdir($this->logDir, 0775, true);
        }

        // Crée chaque fichier de log avec en-tête
        foreach ($this->logFiles as $type => $file) {
            $fullPath = $this->logDir . '/' . basename($file);
            $this->logFiles[$type] = $fullPath;
            
            if (!file_exists($fullPath)) {
                $header = "=== " . strtoupper(str_replace('_', ' ', $type)) . " LOGS ===\n";
                $header .= "Generated: " . date('Y-m-d H:i:s') . "\n";
                $header .= "==========================================\n\n";
                file_put_contents($fullPath, $header);
            }
        }

        // Fichier par défaut
        if (!file_exists($this->defaultLogFile)) {
            file_put_contents($this->defaultLogFile, "=== APPLICATION LOGS ===\n");
        }
    }

    /**
     * Log principal avec gestion de niveau et fichiers multiples
     */
    public function log(string $message, string $level = 'info', array $context = []): void
    {
        if (!$this->shouldLog($level)) {
            return;
        }

        $logEntry = $this->formatLogEntry($message, $level, $context);
        
        // Détermine le(s) fichier(s) de destination
        $targetFiles = $this->getTargetFiles($level, $context);
        
        foreach ($targetFiles as $file) {
            file_put_contents($file, $logEntry, FILE_APPEND | LOCK_EX);
        }

        // Log supplémentaire dans le fichier par défaut pour tous les logs
        file_put_contents($this->defaultLogFile, $logEntry, FILE_APPEND | LOCK_EX);
    }

    /**
     * Détermine les fichiers cibles selon le type de log
     */
    protected function getTargetFiles(string $level, array $context): array
    {
        $files = [];

        // Fichier spécifique au niveau
        if (isset($this->logFiles[$level])) {
            $files[] = $this->logFiles[$level];
        }

        // Fichiers spéciaux selon le contexte
        if (isset($context['type'])) {
            $specialType = $context['type'];
            if (isset($this->logFiles[$specialType])) {
                $files[] = $this->logFiles[$specialType];
            }
        }

        // Logs SQL spéciaux
        if (isset($context['query_type'])) {
            switch ($context['query_type']) {
                case 'select':
                case 'query':
                    $files[] = $this->logFiles['sql_query'];
                    break;
                case 'insert':
                case 'update':
                case 'delete':
                case 'crud':
                    $files[] = $this->logFiles['sql_crud'];
                    break;
            }
        }

        return array_unique($files);
    }

    /**
     * Formate l'entrée de log
     */
    protected function formatLogEntry(string $message, string $level, array $context): string
    {
        $format = $this->getLogFormat($level, $context);
        
        $replacements = [
            '{datetime}' => date('Y-m-d H:i:s'),
            '{level}' => strtoupper($level),
            '{message}' => $message,
            '{context}' => !empty($context) ? json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '',
            '{ip}' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            '{user_agent}' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            '{user_id}' => $_SESSION['user']['id'] ?? 'guest',
            '{script}' => $_SERVER['PHP_SELF'] ?? 'unknown',
        ];

        // Ajoute les variables spécifiques au contexte
        foreach ($context as $key => $value) {
            $placeholder = '{' . $key . '}';
            if (strpos($format, $placeholder) !== false) {
                $replacements[$placeholder] = is_array($value) ? json_encode($value) : $value;
            }
        }

        /*$formatted = str_replace(
            array_keys($replacements),
            array_values($replacements),
            $format
        );*/

        return  isset($formatted) ? $formatted . "\n" : "Formated text take memory !";
    }

    /**
     * Détermine le format de log à utiliser
     */
    protected function getLogFormat(string $level, array $context): string
    {
        if (isset($context['query_type'])) {
            return $this->logFormats['sql'] ?? $this->logFormats['default'];
        }

        if (isset($context['operation']) && in_array($context['operation'], ['create', 'read', 'update', 'delete'])) {
            return $this->logFormats['crud'] ?? $this->logFormats['default'];
        }

        return $this->logFormats['default'];
    }

    /**
     * Vérifie si le niveau de log est suffisant
     */
    protected function shouldLog(string $level): bool
    {
        $currentPriority = $this->levelPriority[$this->logLevel] ?? 200;
        $messagePriority = $this->levelPriority[$level] ?? 100;
        
        return $messagePriority >= $currentPriority;
    }

    // =========================================================================
    // MÉTHODES SPÉCIALISÉES POUR DIFFÉRENTS TYPES DE LOGS
    // =========================================================================

    /**
     * Log une erreur
     */
    public function logError(string $message, array $context = []): void
    {
        $this->log($message, 'error', $context);
    }

    /**
     * Log une information
     */
    public function logInfo(string $message, array $context = []): void
    {
        $this->log($message, 'info', $context);
    }

    /**
     * Log un succès
     */
    public function logSuccess(string $message, array $context = []): void
    {
        $this->log($message, 'success', $context);
    }

    /**
     * Log un avertissement
     */
    public function logWarning(string $message, array $context = []): void
    {
        $this->log($message, 'warning', $context);
    }

    /**
     * Log un message de débogage
     */
    public function logDebug(string $message, array $context = []): void
    {
        $this->log($message, 'debug', $context);
    }

    /**
     * Log une erreur critique
     */
    public function logCritical(string $message, array $context = []): void
    {
        $this->log($message, 'critical', $context);
        
        // Envoi éventuel d'email ou notification pour les erreurs critiques
        $this->handleCriticalError($message, $context);
    }

    /**
     * Log une requête SQL
     */
    public function logQuery(string $query, array $params = [], ?float $duration = null): void
    {
        $context = [
            'query_type' => 'query',
            'query' => $query,
            'params' => $params,
            'duration' => $duration ? round($duration * 1000, 2) : null
        ];

        $message = $duration ? "SQL Query executed in {$context['duration']}ms" : "SQL Query executed";
        $this->log($message, 'info', $context);
    }

    /**
     * Log une opération CRUD
     */
    public function logCrud(string $operation, string $table, $id = null, array $data = []): void
    {
        $context = [
            'operation' => $operation,
            'table' => $table,
            'id' => $id,
            'data' => $data,
            'query_type' => 'crud'
        ];

        $message = "CRUD Operation: {$operation} on table {$table}";
        $this->log($message, 'info', $context);
    }

    /**
     * Log une exception complète
     */
    public function logException(\Throwable $e, array $context = []): void
    {
        $exceptionContext = [
            'exception' => get_class($e),
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
        ];

        $fullContext = array_merge($exceptionContext, $context);
        
        $this->logError("Exception: " . $e->getMessage(), $fullContext);
    }

    // =========================================================================
    // MÉTHODES UTILITAIRES
    // =========================================================================

    /**
     * Gère les erreurs critiques (notifications, etc.)
     */
    protected function handleCriticalError(string $message, array $context): void
    {
        // Ici vous pouvez ajouter l'envoi d'emails, notifications, etc.
        error_log("CRITICAL ERROR: {$message} - " . json_encode($context));
        
        // Exemple d'envoi d'email (à adapter)
        // $this->sendCriticalAlert($message, $context);
    }

    /**
     * Définit le niveau de log
     */
    public function setLogLevel(string $level): void
    {
        if (in_array($level, $this->levels)) {
            $this->logLevel = $level;
        }
    }

    /**
     * Ajoute un fichier de log personnalisé
     */
    public function addLogFile(string $type, string $filePath): void
    {
        $fullPath = $this->logDir . '/' . basename($filePath);
        $this->logFiles[$type] = $fullPath;
        
        if (!file_exists($fullPath)) {
            file_put_contents($fullPath, "=== " . strtoupper($type) . " LOGS ===\n");
        }
    }

    /**
     * Définit un format de log personnalisé
     */
    public function setLogFormat(string $formatType, string $format): void
    {
        $this->logFormats[$formatType] = $format;
    }

    /**
     * Récupère les logs récents d'un fichier spécifique
     */
    public function getLogs(string $logType = 'default', int $lines = 100): array
    {
        $file = $this->logFiles[$logType] ?? $this->defaultLogFile;
        
        if (!file_exists($file)) {
            return ["Log file not found: {$file}"];
        }

        $content = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        return array_slice($content, -$lines);
    }

    /**
     * Vide un fichier de log spécifique
     */
    public function clearLog(string $logType = 'default'): bool
    {
        $file = $this->logFiles[$logType] ?? $this->defaultLogFile;
        
        if (file_exists($file)) {
            $header = "=== " . strtoupper($logType) . " LOGS - CLEARED ON " . date('Y-m-d H:i:s') . " ===\n\n";
            return file_put_contents($file, $header) !== false;
        }
        
        return false;
    }

    /**
     * Rotation des logs (archive les vieux logs)
     */
    public function rotateLogs(int $maxSize = 10485760): void // 10MB par défaut
    {
        foreach ($this->logFiles as $type => $file) {
            if (file_exists($file) && filesize($file) > $maxSize) {
                $backupFile = $file . '.' . date('Y-m-d_His');
                rename($file, $backupFile);
                
                // Recrée le fichier avec l'en-tête
                $header = "=== " . strtoupper(str_replace('_', ' ', $type)) . " LOGS - ROTATED ===\n";
                file_put_contents($file, $header);
                
                $this->logInfo("Log file rotated: {$type}", ['backup_file' => $backupFile]);
            }
        }
    }

    /**
     * Récupère les statistiques des fichiers de log
     */
    public function getLogStats(): array
    {
        $stats = [];
        
        foreach ($this->logFiles as $type => $file) {
            if (file_exists($file)) {
                $stats[$type] = [
                    'size' => filesize($file),
                    'lines' => count(file($file)),
                    'modified' => date('Y-m-d H:i:s', filemtime($file))
                ];
            }
        }
        
        return $stats;
    }
}

// =========================================================================
// FONCTIONS GLOBALES POUR UN USAGE FACILITÉ
// =========================================================================

/**
 * Fonction helper pour logger rapidement
 */
function log_message(string $message, string $level = 'info', array $context = []): void
{
    Logger::getInstance()->log($message, $level, $context);
}

/**
 * Fonction helper pour logger les erreurs
 */
function log_error(string $message, array $context = []): void
{
    Logger::getInstance()->logError($message, $context);
}

/**
 * Fonction helper pour logger les succès
 */
function log_success(string $message, array $context = []): void
{
    Logger::getInstance()->logSuccess($message, $context);
}

/**
 * Fonction helper pour logger les requêtes SQL
 */
function log_query(string $query, array $params = [], ?float $duration = null): void
{
    Logger::getInstance()->logQuery($query, $params, $duration);
}

/**
 * Fonction helper pour logger les exceptions
 */
function log_exception(\Throwable $e, array $context = []): void
{
    Logger::getInstance()->logException($e, $context);
}