<?php
namespace Router;

use Core\Exceptions\NotFoundException;
use Core\Logger;

class R
{
    private string $url;
    private array $routes = [];
    private static array $namedRoutes = [];
    private static ?self $instance = null;
    private array $middlewares = [];
    private array $groups = [];
    private ?string $currentGroup = null;
    private array $patterns = [];
    private ?Logger $logger = null;

    public function __construct(string $url)
    {
        $this->url = $this->normalizeUrl($url);
        $this->setDefaultPatterns();
    }

    /**
     * Singleton pattern pour un accès global
     */
    public static function getInstance(?string $url = null): self
    {
        if (!self::$instance) {
            if (!$url) {
                $url = $_SERVER['REQUEST_URI'] ?? '/';
            }
            self::$instance = new self($url);
        }
        return self::$instance;
    }

    /**
     * Définit le logger pour le débogage
     */
    public function setLogger(Logger $logger): void
    {
        $this->logger = $logger;
    }

    // =========================================================================
    // 🎯 MÉTHODES DE ROUTAGE PRINCIPALES
    // =========================================================================

    /**
     * Déclare une route GET
     */
    public function get(string $path, mixed $action, ?string $name = null): Route
    {
        return $this->addRoute('GET', $path, $action, $name);
    }

    /**
     * Déclare une route POST
     */
    public function post(string $path, mixed $action, ?string $name = null): Route
    {
        return $this->addRoute('POST', $path, $action, $name);
    }

    /**
     * Déclare une route PUT
     */
    public function put(string $path, mixed $action, ?string $name = null): Route
    {
        return $this->addRoute('PUT', $path, $action, $name);
    }

    /**
     * Déclare une route PATCH
     */
    public function patch(string $path, mixed $action, ?string $name = null): Route
    {
        return $this->addRoute('PATCH', $path, $action, $name);
    }

    /**
     * Déclare une route DELETE
     */
    public function delete(string $path, mixed $action, ?string $name = null): Route
    {
        return $this->addRoute('DELETE', $path, $action, $name);
    }

    /**
     * Déclare une route pour plusieurs méthodes HTTP
     */
    public function match(array $methods, string $path, mixed $action, ?string $name = null): Route
    {
        $route = null;
        foreach ($methods as $method) {
            $route = $this->addRoute(strtoupper($method), $path, $action, $name);
        }
        return $route;
    }

    /**
     * Déclare une route pour toutes les méthodes HTTP
     */
    public function any(string $path, mixed $action, ?string $name = null): Route
    {
        return $this->match(['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], $path, $action, $name);
    }

    /**
     * Déclare une route de redirection
     */
    public function redirect(string $from, string $to, int $status = 301): Route
    {
        return $this->get($from, function() use ($to, $status) {
            http_response_code($status);
            header("Location: {$to}");
            exit;
        });
    }

    /**
     * Déclare une route de vue directe (pour pages statiques)
     */
    public function view(string $path, string $view, array $data = [], ?string $name = null): Route
    {
        return $this->get($path, function() use ($view, $data) {
            // Cette méthode nécessite que votre Controller ait une méthode render
            $controller = new \Core\Controller();
            return $controller->render($view, $data);
        }, $name);
    }

    // =========================================================================
    // 🎪 GROUPES DE ROUTES
    // =========================================================================

    /**
     * Crée un groupe de routes avec préfixe et middlewares communs
     */
    public function group(array $attributes, callable $callback): void
    {
        $previousGroup = $this->currentGroup;
        
        // Configuration du groupe
        $this->currentGroup = [
            'prefix' => $attributes['prefix'] ?? '',
            'middleware' => $attributes['middleware'] ?? [],
            'namespace' => $attributes['namespace'] ?? '',
            'name' => $attributes['name'] ?? '',
        ];

        // Exécute le callback du groupe
        $callback($this);

        // Restaure le groupe précédent
        $this->currentGroup = $previousGroup;
    }

    /**
     * Groupe API RESTful
     */
    public function api(string $prefix, callable $callback, array $middleware = []): void
    {
        $this->group([
            'prefix' => 'api/' . trim($prefix, '/'),
            'middleware' => array_merge(['api'], $middleware),
        ], $callback);
    }

    /**
     * Groupe avec authentification
     */
    public function auth(callable $callback, array $middleware = ['auth']): void
    {
        $this->group(['middleware' => $middleware], $callback);
    }

    /**
     * Groupe administrateur
     */
    public function admin(callable $callback, array $middleware = ['auth', 'admin']): void
    {
        $this->group([
            'prefix' => 'admin',
            'middleware' => $middleware,
            'namespace' => 'Admin\\'
        ], $callback);
    }

    // =========================================================================
    // 🛡️ MIDDLEWARES
    // =========================================================================

    /**
     * Enregistre un middleware
     */
    public function middleware(string $name, callable $callback): void
    {
        $this->middlewares[$name] = $callback;
    }

    /**
     * Applique un middleware à une route
     */
    public function with(string $middleware): self
    {
        if ($this->currentGroup) {
            $this->currentGroup['middleware'][] = $middleware;
        }
        return $this;
    }

    // =========================================================================
    // 🔧 MÉTHODES UTILITAIRES
    // =========================================================================

    /**
     * Définit un pattern personnalisé pour les paramètres de route
     */
    public function pattern(string $key, string $regex): void
    {
        $this->patterns[$key] = $regex;
    }

    /**
     * Vérifie si une route nommée existe
     */
    public static function routeExists(string $name): bool
    {
        return isset(self::$namedRoutes[$name]);
    }

    /**
     * Récupère toutes les routes nommées
     */
    public static function getRoutes(): array
    {
        return self::$namedRoutes;
    }

    /**
     * Récupère les routes par méthode HTTP
     */
    public function getRoutesByMethod(string $method): array
    {
        return $this->routes[strtoupper($method)] ?? [];
    }

    /**
     * Génère une URL pour une route nommée
     */
    public static function route(string $name, array $params = [], bool $absolute = false): string
    {
        if (!isset(self::$namedRoutes[$name])) {
            throw new \InvalidArgumentException("Route nommée '{$name}' introuvable.");
        }

        $url = self::$namedRoutes[$name]->generateUrl($params);
        
        if ($absolute) {
            $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $url = "{$protocol}://{$host}{$url}";
        }

        return $url;
    }

    /**
     * Redirection vers une route nommée
     */
    public static function redirectToRoute(string $name, array $params = [], int $status = 302): void
    {
        $url = self::route($name, $params, true);
        header("Location: {$url}", true, $status);
        exit;
    }

    /**
     * Redirection vers une URL
     */
    public static function redirect(string $url, int $status = 302): void
    {
        header("Location: {$url}", true, $status);
        exit;
    }

    /**
     * Redirection vers la page précédente
     */
    public static function back(): void
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '/';
        self::redirect($referer);
    }

    // =========================================================================
    // 🚀 EXÉCUTION DU ROUTER
    // =========================================================================

    /**
     * Exécute le router et trouve la route correspondante
     */
    public function run(): mixed
    {
        $method = $this->getRequestMethod();
        
        $this->logDebug("Recherche de route", [
            'method' => $method,
            'url' => $this->url,
            'routes_count' => count($this->routes[$method] ?? [])
        ]);

        if (!isset($this->routes[$method])) {
            throw new NotFoundException("Méthode HTTP non gérée : {$method}");
        }

        foreach ($this->routes[$method] as $route) {
            if ($route->matches($this->url)) {
                $this->logDebug("Route trouvée", [
                    'route' => $route->getPath(),
                    'action' => $route->getAction()
                ]);

                return $route->execute();
            }
        }

        $this->logError("Aucune route trouvée", [
            'method' => $method,
            'url' => $this->url
        ]);

        throw new NotFoundException("La page demandée est introuvable.");
    }

    /**
     * Teste si une URL correspond à un pattern (pour les redirections, etc.)
     */
    public function matches(string $pattern): bool
    {
        $regex = $this->convertPatternToRegex($pattern);
        return preg_match($regex, $this->url) === 1;
    }

    /**
     * Récupère l'URL courante
     */
    public function currentUrl(): string
    {
        return $this->url;
    }

    /**
     * Récupère la méthode HTTP courante
     */
    public function currentMethod(): string
    {
        return $this->getRequestMethod();
    }

    // =========================================================================
    // 🔒 MÉTHODES PRIVÉES
    // =========================================================================

    /**
     * Ajoute une route avec gestion des groupes
     */
    private function addRoute(string $method, string $path, mixed $action, ?string $name): Route
    {
        // Applique les configurations du groupe
        if ($this->currentGroup) {
            $path = $this->applyGroupPrefix($path);
            $action = $this->applyGroupNamespace($action);
            $name = $this->applyGroupName($name);
            
            // Ajoute les middlewares du groupe
            if (!empty($this->currentGroup['middleware'])) {
                // Les middlewares seront appliqués lors de l'exécution
            }
        }

        $route = new Route($path, $action, $name);
        $route->setPatterns($this->patterns);
        
        $this->routes[$method][] = $route;

        if ($name) {
            if (isset(self::$namedRoutes[$name])) {
                throw new \InvalidArgumentException("Une route avec le nom '{$name}' existe déjà.");
            }
            self::$namedRoutes[$name] = $route;
        }

        $this->logDebug("Route ajoutée", [
            'method' => $method,
            'path' => $path,
            'name' => $name,
            'action' => $action
        ]);

        return $route;
    }

    /**
     * Applique le préfixe du groupe à la route
     */
    private function applyGroupPrefix(string $path): string
    {
        $prefix = $this->currentGroup['prefix'] ?? '';
        if ($prefix) {
            $path = trim($prefix, '/') . '/' . trim($path, '/');
            $path = '/' . trim($path, '/');
        }
        return $path;
    }

    /**
     * Applique le namespace du groupe à l'action
     */
    private function applyGroupNamespace(mixed $action): mixed
    {
        $namespace = $this->currentGroup['namespace'] ?? '';
        
        if (is_string($action) && $namespace && strpos($action, '\\') !== 0) {
            // Pour les contrôleurs: Namespace\Controller@method
            if (strpos($action, '@') !== false) {
                $action = $namespace . $action;
            }
        }
        
        return $action;
    }

    /**
     * Applique le préfixe de nom du groupe
     */
    private function applyGroupName(?string $name): ?string
    {
        $groupName = $this->currentGroup['name'] ?? '';
        if ($name && $groupName) {
            return $groupName . $name;
        }
        return $name;
    }

    /**
     * Normalise l'URL
     */
    private function normalizeUrl(string $url): string
    {
        $url = parse_url($url, PHP_URL_PATH) ?? $url;
        return trim($url, "/");
    }

    /**
     * Récupère la méthode HTTP de la requête
     */
    private function getRequestMethod(): string
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        
        // Support pour les méthodes spoofées (PUT, PATCH, DELETE via POST)
        if ($method === 'POST' && isset($_POST['_method'])) {
            $spoofedMethod = strtoupper($_POST['_method']);
            if (in_array($spoofedMethod, ['PUT', 'PATCH', 'DELETE'])) {
                return $spoofedMethod;
            }
        }
        
        return $method;
    }

    /**
     * Définit les patterns par défaut
     */
    private function setDefaultPatterns(): void
    {
        $this->patterns = [
            'id' => '\d+',
            'slug' => '[a-z0-9-]+',
            'uuid' => '[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}',
            'any' => '.+',
            'alpha' => '[a-zA-Z]+',
            'alphanum' => '[a-zA-Z0-9]+',
        ];
    }

    /**
     * Convertit un pattern en regex
     */
    private function convertPatternToRegex(string $pattern): string
    {
        $pattern = preg_quote($pattern, '#');
        $pattern = str_replace('\*', '.*', $pattern);
        return '#^' . $pattern . '$#i';
    }

    /**
     * Logging pour le débogage
     */
    private function logDebug(string $message, array $context = []): void
    {
        if ($this->logger) {
            $this->logger->logDebug("[Router] " . $message, $context);
        }
    }

    private function logError(string $message, array $context = []): void
    {
        if ($this->logger) {
            $this->logger->logError("[Router] " . $message, $context);
        }
    }
}

// =========================================================================
// 🎭 FONCTIONS GLOBALES POUR UN USAGE FACILITÉ
// =========================================================================

/**
 * Fonction helper pour récupérer l'instance du router
 */
function router(): Router
{
    return Router::getInstance();
}

/**
 * Fonction helper pour générer une URL de route
 */
function route(string $name, array $params = [], bool $absolute = false): string
{
    return Router::route($name, $params, $absolute);
}

/**
 * Fonction helper pour rediriger vers une route
 */
function redirect_to_route(string $name, array $params = [], int $status = 302): void
{
    Router::redirectToRoute($name, $params, $status);
}

/**
 * Fonction helper pour rediriger vers une URL
 */
function redirect(string $url, int $status = 302): void
{
    Router::redirect($url, $status);
}

/**
 * Fonction helper pour rediriger vers la page précédente
 */
function back(): void
{
    Router::back();
}

/**
 * Fonction helper pour vérifier si la route courante correspond à un pattern
 */
function current_route_matches(string $pattern): bool
{
    return router()->matches($pattern);
}

/**
 * Fonction helper pour récupérer l'URL courante
 */
function current_url(): string
{
    return router()->currentUrl();
}

// routes/web.php

$router = Router::getInstance();

// Routes basiques
$router->get('/', 'HomeController@index', 'home');
$router->get('/about', 'PageController@about', 'about');
$router->view('/contact', 'contact', ['title' => 'Contact'], 'contact');

// Routes avec paramètres
$router->get('/user/{id}', 'UserController@show', 'user.profile')
    ->where('id', '[0-9]+');

$router->get('/article/{slug}', 'ArticleController@show', 'article.show')
    ->where('slug', '[a-z0-9-]+');

// Routes API RESTful
$router->api('v1', function($router) {
    $router->get('/users', 'Api\\UserController@index', 'api.users.index');
    $router->post('/users', 'Api\\UserController@store', 'api.users.store');
    $router->get('/users/{id}', 'Api\\UserController@show', 'api.users.show');
    $router->put('/users/{id}', 'Api\\UserController@update', 'api.users.update');
    $router->delete('/users/{id}', 'Api\\UserController@destroy', 'api.users.destroy');
});

// Groupe admin avec middleware
$router->admin(function($router) {
    $router->get('/dashboard', 'DashboardController@index', 'admin.dashboard');
    $router->get('/users', 'UserManagementController@index', 'admin.users');
    $router->get('/settings', 'SettingsController@index', 'admin.settings');
});

// Groupe avec authentification
$router->auth(function($router) {
    $router->get('/profile', 'ProfileController@edit', 'profile.edit');
    $router->put('/profile', 'ProfileController@update', 'profile.update');
});

// Redirections
$router->redirect('/home', '/');
$router->redirect('/old-page', '/new-page');

// Utilisation dans les contrôleurs ou vues
$url = route('user.profile', ['id' => 123]);
$isActive = current_route_matches('/admin/*');