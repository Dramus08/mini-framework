<?php
namespace Core\Traits\Controller;

use Router\Router;

trait AuthenticationTrait
{
    protected function isAuthenticated(): bool
    {
        return !empty($_SESSION['user']) && 
               !empty($_SESSION['auth']) && 
               ($_SESSION['auth'] === true) &&
               !empty($_SESSION['user']['is_active']);
    }

    protected function requireAuth(): void
    {
        if (empty($_SESSION['auth']) || $_SESSION['auth'] !== true) {
            $this->flash('error', 'Vous devez être connecté pour accéder à cette page.');
            $this->redirect(Router::route('login'));
            exit;
        }
    }

    public function isConfirmMail(): bool
    {
        return isset($_SESSION['user']) && 
               isset($_SESSION['email_confirmed']) && 
               ($_SESSION['email_confirmed'] === 1);
    }

    protected function requireMailConfirm(): void
    {
        $this->requireAuth();
        if (!$this->isConfirmMail()) {
            $this->flash('error', "Vous devez confirmer votre email avant d'accéder à cette page."); 
            $this->redirect(Router::route('waiting_confirmation_mail', ['slug' => $_SESSION['user']['slug']]));
        }
    }

    protected function getCurrentUser(): ?array
    {
        return $_SESSION['user'] ?? null;
    }
}