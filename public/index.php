<?php
ini_set('display_errors', 1);
require "../vendor/autoload.php";

//require "../autoload_home.php";
//use Router\Router;
use Core\Exceptions\NotFoundException;
use Core\CSRFProtection;
use Router\Router;
use Router\routes;

// === CONSTANTES ===
// config/paths.php
define('APP', dirname(__DIR__) . '/App/');

// Ou si vous voulez spécifier chaque chemin :
define('VIEWS_ADMIN', APP . 'Admin/Views/');
//define('VIEWS_CV', APP . 'Application_cv/Views/');
//define('VIEWS_STOCK', APP . 'Application_gestion_stock/Views/');


define('VIEWS', value: dirname(__DIR__) . '/Views/');
define('MEDIA', "/".basename(dirname(__DIR__)) . '/assets/');
define('ASSETS', "/".basename(dirname(__DIR__)) . '/Static/');
define('STATIC', "/".basename(dirname(__DIR__)) . '/Static/');
define('INCLUDES', (dirname(__DIR__)) . '/includes/');
define('SCRIPTS', dirname($_SERVER['SCRIPT_NAME']) . '/');
define('HTDOCS', '/'.basename(dirname(__DIR__)));
//define('ERROR_LOG_PATH',  enregistrer dans storages/logs/site_errors.log);
//define('SQL_LOG_PATH', enregistrer dans storages/logs/sql_query.log);
// === CONFIG BASE DE DONNÉES ===
define('DB_HOST', 'localhost');
define('DB_NAME', 'portfolio');
define('DB_USER', 'root');
define('DB_PASS', 'SandatuAdamou@1965');
// === CSRF Protection ===
$csrf = new CSRFProtection();
$token = $_POST['csrf_token'] ?? ($_SESSION['csrf_token'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$csrf->verifyToken($token)) {
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        echo json_encode(["error"=>true,"message" => "Le token CSRF est invalide ou a expiré."]);
        exit();
    }
    die("Erreur : Le token CSRF est invalide ou a expiré.");


}

    // === ROUTES ===
    $router = new Router($_GET['url'] ?? '/');

    // Exemple routes User
    $router->get('/', 'App\Admin\Controllers\HomeController@index','index');
    $router->get('/home', 'App\Admin\Controllers\HomeController@home','home');

    $router->get('/brouillon', 'App\Admin\Controllers\HomeController@brouillon','brouillon');



    // les differesnts des liens des dashboard
    $router->get('/admin/dashboard', 'App\Admin\\Controllers\\DashboardController@home','dashboard_admin');

    // les liens des differents authentification 
    $router->get('/auth/login', 'App\Admin\\Controllers\\AuthController@login','login');
    $router->get('/auth/register', 'App\Admin\\Controllers\\AuthController@register','register');
    $router->post('/auth/login', 'App\Admin\\Controllers\\AuthController@login','login');
    $router->post('/auth/register', 'App\Admin\\Controllers\\AuthController@register','register');

    // les liens pour la procedure de confirmation de mail
    $router->get('/auth/logout', 'App\\Admin\\Controllers\\AuthController@logout','logout');
    $router->get('/auth/waiting-confirmation/', 'App\\Admin\\Controllers\\AuthController@waitingConfirmation','waiting_confirmation_mail');
    $router->get('/auth/confirm-email/', 'App\\Admin\\Controllers\\AuthController@confirmEmail', 'confirm_email');
    $router->post('/auth/change-email/', 'App\\Admin\\Controllers\\AuthController@changeEmail', 'change_email');
    $router->get('/auth/change-email/', 'App\\Admin\\Controllers\\AuthController@changeEmail', 'change_email');
    $router->post('/auth/resend-token/', 'App\\Admin\\Controllers\\AuthController@resendToken', 'resend_token');
    // Lien pour la deconnection 
    $router->get('/auth/logout', 'App\\Admin\\Controllers\\AuthController@logout','logout');

    // Pour test modification mot de passe 


    $router->get('/auth/forgot-password', 'App\\Admin\\Controllers\\AuthController@forgotPassword','forgot_password');
    $router->post('/auth/forgot-password', 'App\\Admin\\Controllers\\AuthController@forgotPassword','forgot_password');

    $router->get('/auth/reset-password','App\\Admin\\Controllers\\AuthController@resetPassword','reset_password');
    $router->post('/auth/process-reset-password','App\\Admin\\Controllers\\AuthController@processResetPassword','process_reset_password');
    $router->get('/auth/process-reset-password','App\\Admin\\Controllers\\AuthController@processResetPassword','process_reset_password');



    // Routes Google OAuth
$router->get('auth/google', 'App\\Admin\\Controllers\\AuthController@googleAuth', 'google_auth');
$router->get('auth/google/callback', 'App\\Admin\\Controllers\\AuthController@googleCallback', 'google_callback');
$router->get('auth/google/link', 'App\\Admin\\Controllers\\AuthController@googleLinkAccount', 'google_link_account');
$router->get('auth/google/create', 'App\\Admin\\Controllers\\AuthController@googleCreateAccount', 'google_create_account');
$router->post('auth/google/link', 'App\\Admin\\Controllers\\AuthController@googleLinkAccount');
$router->post('auth/google/create', 'App\\Admin\\Controllers\\AuthController@googleCreateAccount');





// === Lancer le routeur ===
try {
    $router->run();
} catch (NotFoundException $e) {
    $e->error404();
} catch (Exception $e) {
    echo "<h1>Erreur :</h1> <p>{$e->getMessage()}</p>";
}
