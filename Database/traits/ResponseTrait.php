<?php
namespace Database\Traits;

use stdClass;

trait ResponseTrait
{
    protected stdClass $response;

    public function __construct()
    {
        $this->initResponse();
    }

    /**
     * Initialise la réponse standard
     */
    protected function initResponse(): void
    {
        $this->response = (object) [
            'success' => false,
            'message' => '',
            'data' => [],
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }

    /**
     * Définit une réponse standardisée
     */
    public function setResponse(bool $success, string $message = '', array $data = []): stdClass
    {
        $this->response->success = $success;
        $this->response->message = $message;
        $this->response->data = $data;
        $this->response->timestamp = date('Y-m-d H:i:s');

        // Log automatique selon le type de réponse
        if ($success) {
            $this->logSuccess($message, $data);
        } else {
            $this->logError($message, $data);
        }

        return $this->response;
    }

    /**
     * Retourne la dernière réponse complète
     */
    public function getResponse(): stdClass
    {
        return $this->response;
    }

    /**
     * Récupère uniquement les données de la réponse
     */
    public function getData(): array
    {
        return $this->response->data ?? [];
    }

    /**
     * Définit une réponse de succès
     */
    public function setSuccessResponse(string $message, array $data = []): stdClass
    {
        return $this->setResponse(true, $message, $data);
    }

    /**
     * Définit une réponse d'erreur
     */
    public function setErrorResponse(string $message, array $data = []): stdClass
    {
        return $this->setResponse(false, $message, $data);
    }

    /**
     * Formate une réponse pour l'affichage utilisateur
     */
    public function formatUserResponse(): array
    {
        $response = $this->getResponse();
        
        return [
            'type' => $response->success ? 'success' : 'error',
            'title' => $response->success ? 'Succès' : 'Erreur',
            'message' => $response->message,
            'data' => $response->data,
            'timestamp' => $response->timestamp
        ];
    }

    /**
     * Génère un message flash à partir de la réponse
     */
    public function generateFlashMessage(): void
    {
        $response = $this->getResponse();
        
        if (!empty($response->message)) {
            $type = $response->success ? 'success' : 'error';
            
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            
            $_SESSION['flash'][$type] = $response->message;
        }
    }
}