<?php
namespace Core\Traits\Controller;

trait ResponseTrait
{
    protected function toJson(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    public function responseSuccess(string $message = "", string $route = '/'): void
    {
        if ($this->isAjaxRequest()) {
            $response = ['success' => true, 'message' => $message, 'route' => $route];
            echo json_encode($response);
        } else {
            $this->flash('success', $message);
            $this->redirect($route);
        }
    }

    public function responseDelete(string $message = "", string $route = '/'): void
    {
        if ($this->isAjaxRequest()) {
            $response = ['success' => true, 'message' => $message, 'route' => $route];
            echo json_encode($response);
        } else {
            $this->flash('warning', $message);
            $this->redirect($route);
        }
    }

    public function responseError(string $message = "", string $route = '/', array $errorForms = []): void
    {
        if ($this->isAjaxRequest()) {
            $response = ['error' => true, 'message' => $message, 'errorForms' => $errorForms];
            echo json_encode($response);
        } else {
            $this->flash('danger', $message);
        }
    }

    protected function setFlashAndRedirect(string $type, string $message, string $url): void
    {
        $this->flash($type, $message);
        $this->redirect($url);
    }
}