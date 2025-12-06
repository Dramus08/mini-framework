<?php
namespace Core\Traits\Controller;

use Exception;
use Router\Router;

trait ViewRendererTrait
{
    protected array $applications = [
        'admin' => 'Admin',
        'cv' => 'Application_cv', 
        'gestion_stock' => 'Application_gestion_stock'
    ];

    protected string $defaultApp = 'admin'; // Application par défaut
    protected array $viewPaths = [];

    /**
     * Initialise les chemins de vues pour toutes les applications
     */
    protected function initializeViewPaths(): void
    {
        $this->viewPaths = [
            'root' => VIEWS, // Dossier racine Views
        ];

        // Ajoute les chemins pour chaque application
        foreach ($this->applications as $key => $app) {
            $this->viewPaths[$key] = APP . $app . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR;
        }
    }

    /**
     * Rendu de vue amélioré avec recherche multi-applications
     */
    protected function render(string $view, array $data = []): void
    {
        $this->initializeViewPaths();
        
        // Détermine l'application cible à partir de la vue
        $appKey = $this->detectApplicationFromView($view);
        $viewPath = $this->resolveViewPath($view, $appKey);

        if (!$viewPath) {
            $this->handleViewNotFound($view);
            return;
        }

        // Rendu de la vue
        $content = $this->renderView($viewPath, $data);

        // Application du layout si nécessaire
        if ($this->shouldUseLayout($view)) {
            $layoutPath = $this->resolveLayoutPath($appKey);
            $this->renderWithLayout($content, $layoutPath, $data);
        } else {
            echo $content;
        }
    }

    /**
     * Détermine l'application à partir du nom de la vue
     */
    protected function detectApplicationFromView(string $view): string
    {
        $parts = explode('.', $view);
        
        // Si la vue commence par un préfixe d'application (ex: "admin.dashboard")
        if (count($parts) > 1 && isset($this->applications[$parts[0]])) {
            return $parts[0];
        }

        // Sinon, essaie de détecter à partir de la route courante
        return $this->detectApplicationFromRoute();
    }

    /**
     * Détecte l'application à partir de la route courante
     */
    protected function detectApplicationFromRoute(): string
    {
        $currentRoute = $_SERVER['REQUEST_URI'] ?? '';
        
        foreach ($this->applications as $key => $app) {
            if (strpos($currentRoute, "/{$key}/") !== false || 
                strpos($currentRoute, "{$key}.") !== false) {
                return $key;
            }
        }

        return $this->defaultApp;
    }

    /**
     * Résout le chemin complet de la vue
     */
    protected function resolveViewPath(string $view, string $appKey): ?string
    {
        // Nettoie le nom de la vue (enlève le préfixe d'application si présent)
        $cleanView = $this->cleanViewName($view, $appKey);
        
        // Ordre de recherche des vues
        $searchOrder = $this->getViewSearchOrder($appKey);

        foreach ($searchOrder as $source) {
            $viewPath = $this->buildViewPath($cleanView, $source);
            
            if (file_exists($viewPath)) {
                return $viewPath;
            }
        }

        return null;
    }

    /**
     * Nettoie le nom de la vue (enlève le préfixe d'application)
     */
    protected function cleanViewName(string $view, string $appKey): string
    {
        $prefix = $appKey . '.';
        if (str_starts_with($view, $prefix)) {
            return substr($view, strlen($prefix));
        }
        return $view;
    }

    /**
     * Définit l'ordre de recherche des vues
     */
    protected function getViewSearchOrder(string $appKey): array
    {
        return [
            $appKey,        // D'abord dans l'application détectée
            'root',         // Puis dans le dossier racine Views
            // Ensuite dans les autres applications (optionnel)
            ...array_diff(array_keys($this->applications), [$appKey])
        ];
    }

    /**
     * Construit le chemin complet d'une vue
     */
    protected function buildViewPath(string $view, string $source): string
    {
        $basePath = $this->viewPaths[$source] ?? $this->viewPaths['root'];
        return $basePath . str_replace('.', DIRECTORY_SEPARATOR, $view) . '.php';
    }

    /**
     * Résout le chemin du layout
     */
    protected function resolveLayoutPath(string $appKey): string
    {
        $layoutName = $this->layout ?? 'layout';
        
        // Cherche d'abord le layout dans l'application
        $appLayoutPath = $this->viewPaths[$appKey] . $layoutName . '.php';
        if (file_exists($appLayoutPath)) {
            return $appLayoutPath;
        }

        // Sinon utilise le layout du dossier racine
        return $this->viewPaths['root'] . $layoutName . '.php';
    }

    /**
     * Rendu d'une vue simple
     */
    protected function renderView(string $viewPath, array $data): string
    {
        extract($data);
        ob_start();
        require $viewPath;
        return ob_get_clean();
    }

    /**
     * Rendu avec layout
     */
    protected function renderWithLayout(string $content, string $layoutPath, array $data): void
    {
        if (!file_exists($layoutPath)) {
            throw new Exception("Layout introuvable : {$layoutPath}");
        }

        extract($data);
        $viewContent = $content; // La variable $viewContent sera disponible dans le layout
        require $layoutPath;
    }

    /**
     * Gère l'absence de vue
     */
    protected function handleViewNotFound(string $view): void
    {
        $errorMessage = "Vue introuvable : '{$view}'. Recherchée dans : " . 
                       implode(', ', array_keys($this->viewPaths));
        
        // Log l'erreur
        error_log($errorMessage);
        
        // Message flash d'erreur
        $this->flash('error', "La vue '{$view}' est introuvable.");
        
        // Redirection vers la page 404
        $this->redirectTo404();
    }

    /**
     * Redirection vers la page 404
     */
    protected function redirectTo404(): void
    {
        // Essaie d'abord de trouver une vue 404 dans l'application courante
        $notFoundView = $this->findNotFoundView();
        
        if ($notFoundView) {
            http_response_code(404);
            $this->render($notFoundView, [], false); // Rendu sans layout
            exit;
        }

        // Fallback: redirection vers une route 404
        if (Router::routeExists('404')) {
            $this->redirect(Router::route('404'));
        } else {
            // Fallback ultime
            http_response_code(404);
            echo "<h1>404 - Page non trouvée</h1>";
            echo "<p>La vue demandée est introuvable.</p>";
            exit;
        }
    }

    /**
     * Cherche une vue 404 dans les applications
     */
    protected function findNotFoundView(): ?string
    {
        $possiblePaths = [
            'errors.404',
            'pages.404', 
            '404',
            'errors/404',
            'pages/404'
        ];

        foreach ($possiblePaths as $view) {
            foreach ($this->viewPaths as $app => $path) {
                $viewPath = $this->buildViewPath($view, $app);
                if (file_exists($viewPath)) {
                    return ($app !== 'root' ? $app . '.' : '') . $view;
                }
            }
        }

        return null;
    }

    /**
     * Vérifie si une vue existe
     */
    public function viewExists(string $view): bool
    {
        $this->initializeViewPaths();
        $appKey = $this->detectApplicationFromView($view);
        return $this->resolveViewPath($view, $appKey) !== null;
    }

    /**
     * Rendu partiel (pour les inclusions)
     */
    protected function partial(string $view, array $data = []): void
    {
        $this->initializeViewPaths();
        
        // Pour les partials, on cherche dans toutes les applications
        foreach ($this->viewPaths as $app => $path) {
            $viewPath = $this->buildViewPath($view, $app);
            
            if (file_exists($viewPath)) {
                $this->renderView($viewPath, $data);
                return;
            }
        }

        // Si le partial n'est trouvé nulle part
        error_log("Partial introuvable : {$view}");
    }

    /**
     * Rendu d'une vue sans layout (pour AJAX, API, etc.)
     */
    protected function renderRaw(string $view, array $data = []): void
    {
        $this->initializeViewPaths();
        $appKey = $this->detectApplicationFromView($view);
        $viewPath = $this->resolveViewPath($view, $appKey);

        if (!$viewPath) {
            throw new Exception("Vue introuvable : {$view}");
        }

        echo $this->renderView($viewPath, $data);
    }

    /**
     * Rendu d'un template avec des données
     */
    protected function template(string $template, array $data = []): string
    {
        $this->initializeViewPaths();
        $appKey = $this->detectApplicationFromView($template);
        $templatePath = $this->resolveViewPath($template, $appKey);

        if (!$templatePath) {
            return "<!-- Template '{$template}' introuvable -->";
        }

        return $this->renderView($templatePath, $data);
    }

    /**
     * Définit l'application par défaut
     */
    protected function setDefaultApplication(string $appKey): void
    {
        if (isset($this->applications[$appKey])) {
            $this->defaultApp = $appKey;
        }
    }

    /**
     * Ajoute une application personnalisée
     */
    protected function addApplication(string $key, string $appName): void
    {
        $this->applications[$key] = $appName;
    }

    /**
     * Récupère la liste des applications disponibles
     */
    protected function getApplications(): array
    {
        return $this->applications;
    }

    /**
     * Détermine si la vue doit utiliser un layout
     */
    protected function shouldUseLayout(string $view): bool
    {
        return !in_array($view, $this->noLayoutViews);
    }

    // Méthodes utilitaires pour les URLs
    protected function getBaseUrl(): string
    {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $_SERVER['SERVER_PORT'] == 443 ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        $scriptPath = dirname($_SERVER['SCRIPT_NAME']);
        $baseUrl = $protocol . '://' . $host . $scriptPath;
        return rtrim($baseUrl, 'public');
    }

    protected function getFullBaseUrl(): string
    {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        $port = $_SERVER['SERVER_PORT'];
        $scriptDir = dirname($_SERVER['SCRIPT_NAME']);

        if (($protocol === 'http' && $port != 80) || ($protocol === 'https' && $port != 443)) {
            $host = $host . ':' . $port;
        }

        $baseUrl = $protocol . '://' . $host . $scriptDir;
        return rtrim($baseUrl, '/');
    }

    /**
     * Génère une URL pour les assets selon l'application
     */
    protected function asset(string $path, string $appKey = null): string
    {
        $appKey = $appKey ?? $this->detectApplicationFromRoute();
        $baseUrl = $this->getBaseUrl();
        
        return "{$baseUrl}/App/{$this->applications[$appKey]}/assets/{$path}";
    }

    /**
     * Génère une URL pour une route d'application spécifique
     */
    protected function appUrl(string $route, array $params = [], string $appKey = null): string
    {
        $appKey = $appKey ?? $this->detectApplicationFromRoute();
        $routeName = $appKey . '.' . $route;
        
        if (Router::routeExists($routeName)) {
            return Router::route($routeName, $params);
        }
        
        // Fallback: route sans préfixe
        return Router::route($route, $params);
    }
}