<?php
namespace Core\Traits\Controller;

use Router\Router;

trait AuthorizationTrait
{
    protected function hasRole(array $roles): bool
    {
        if (isset($_SESSION['user'])) {
            $userRole = $_SESSION['user']['role'] ?? null;
            return in_array($userRole, $roles);
        }
        return false;
    }

    protected function hasExactRole(string $role): bool
    {
        $userRole = $_SESSION['user']['role'] ?? null;
        return $userRole === $role;
    }

    protected function isAdmin(): bool
    {
        return $this->hasRole(['admin', 'superadmin']);
    }

    protected function isSuperAdmin(): bool
    {
        return ($_SESSION['user']['is_super_admin'] ?? false) === true;
    }

    protected function requireRole(string|array $roles, bool $allowSuperAdmin = true): void
    {
        if (!$this->isAuthenticated()) {
            $this->flash('error', 'Vous devez être connecté pour accéder à cette page.');
            $this->redirect(Router::route('login'));
            exit;
        }

        $allowedRoles = is_array($roles) ? $roles : [$roles];
        $userRole = $_SESSION['user']['role'] ?? null;
        $isSuperAdmin = $_SESSION['user']['is_super_admin'] ?? false;
        $isActive = $_SESSION['user']['is_active'] ?? false;

        if (!$isActive) {
            $this->flash('error', 'Votre compte est désactivé. Contactez un administrateur.');
            $this->redirect(Router::route('login'));
            exit;
        }

        if ($allowSuperAdmin && $isSuperAdmin) {
            return;
        }

        if (!$this->hasRole($allowedRoles)) {
            $this->handleAccessDenied($allowedRoles);
            exit;
        }
    }

    protected function handleAccessDenied(array $requiredRoles = []): void
    {
        $roleNames = [
            'superadmin' => 'Super Administrateur',
            'admin' => 'Administrateur', 
            'manager' => 'Manager',
            'staff' => 'Staff',
            'user' => 'Utilisateur'
        ];

        if (!empty($requiredRoles)) {
            $requiredRolesText = array_map(fn($role) => $roleNames[$role] ?? $role, $requiredRoles);
            $message = "Accès refusé : droits insuffisants. Rôle(s) requis : " . implode(', ', $requiredRolesText);
        } else {
            $message = "Accès refusé : droits insuffisants.";
        }

        $this->flash('error', $message);

        if ($this->isAuthenticated()) {
            $this->redirect(Router::route('dashboard_admin'));
        } else {
            $this->redirect(Router::route('login'));
        }
    }

    protected function getUserRole(): ?string
    {
        return $_SESSION['user']['role'] ?? null;
    }
}