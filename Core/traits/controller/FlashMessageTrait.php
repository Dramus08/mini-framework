<?php
namespace Core\Traits\Controller;

trait FlashMessageTrait
{
    protected function flash(string $key, string $message): void
    {
        $_SESSION['flash'][$key] = $message;
    }

    protected function flashErrorForms(string $key, string $message): void
    {
        $_SESSION['errorForms'][$key] = $message;
    }

    protected function flashError(string $message): void
    {
        $_SESSION['errors'][] = $message;
    }

    protected function getFlash(string $key): ?string
    {
        if (isset($_SESSION['flash'][$key])) {
            $msg = $_SESSION['flash'][$key];
            unset($_SESSION['flash'][$key]);
            return $msg;
        }
        return null;
    }

    protected function getAllFlash(): array
    {
        return $_SESSION['flash'] ?? [];
    }

    protected function getAllErrorForms(): array
    {
        return $_SESSION['errorForms'] ?? [];
    }

    protected function getAllErrors(): array
    {
        return $_SESSION['errors'] ?? [];
    }

    protected function clearFlash(): void
    {
        $_SESSION['flash'] = [];
    }

    protected function clearErrors(): void
    {
        $_SESSION['errors'] = [];
    }

    protected function clearErrorForms(): void
    {
        $_SESSION['errorForms'] = [];
    }
}