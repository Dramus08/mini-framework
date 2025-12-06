<?php
namespace App\Admin\Controllers;

use Core\Controller;
use App\Auth\Models\Auth;
use Router\Route;
use Router\Router;
use Core\Mailer;
use Core\Services\GoogleAuthService;


class AuthController extends Controller
{
    protected ?string $layout = 'layout-auth'; // layout par défaut
    //protected array $noLayoutViews = ["auth.change_password","auth.change_email","auth.change_phone","auth.reset_password",'auth.profile'];
    protected array $noLayoutViews = ['auth.login', 'auth.register'];

    /**
     * Connexion utilisateur
     */

    protected function initSession(array $user){
        // Authentification réussie
        $_SESSION['auth'] = true;
        $_SESSION['is_super_admin'] = $user['is_super_admin'];
        $_SESSION['is_staff'] = $user['is_staff'];
        $_SESSION['user'] = $user;
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        foreach ($user as $key => $value) {
            $_SESSION[$key] = $value;
        }
    }
    public function login()
    {
        $this->verifyCSRF();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $auth = new Auth();

            try {
                $identifier = trim($_POST['email'] ?? $_POST['username'] ?? '');
                $password = $_POST['password'] ?? '';
                
                $user = $auth->login($identifier, $password);
                if (!$user) {
                    $this->flash('error', "Identifiants incorrects.");
                    $this->redirect(Router::route('login'));
                }
                $this->initSession($user);
                if (!$user['email_confirmed']) {
                    $_SESSION['pending_user'] = $user;
                    $this->flash('info', 'Veuillez confirmer votre e-mail avant connexion.');
                    $this->redirect(Router::route('waiting_confirmation_mail'));
                }

                $this->flash('success', 'Bienvenue ' . htmlspecialchars($user['name']) . ' 🎉');
                $this->redirect(Router::route('home'));
            } catch (\Exception $e) {
                $this->flash('error', $e->getMessage());
                $this->redirect(Router::route('login'));
            }
        }

        return $this->render('auth.login', ['csrf' => $this->csrfToken(),'Router' => Router::class]);
    }

    /**
     * Enregistrement utilisateur + envoi mail de confirmation
     */
    public function register()
    {
        $this->verifyCSRF();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            if(!$this->checkInternetConnection()) {
                 $this->flash('error',"Veuillez vous connecter a internet avant de continuer !");
                return Router::redirect("register");
            }
            try {

                $auth = new Auth();
                $success=$auth->register([
                    'name' => isset($_POST['name']) ? $_POST['name']: '',
                    'username' => $_POST['username'],
                    'email' => $_POST['email'],
                    'password' => $_POST['password'],
                    'phone' => $_POST['phone'] ?? '' 
                ]);

                if( $success ) {
                    // Récupère l'utilisateur pour le mail
                    $user=$auth->login(htmlspecialchars($_POST['email']),htmlspecialchars($_POST['password']));
            
                    if ($user && isset($user['confirmation_token']) && !empty($user)) {
                        $confirmationLink=$this->hosted.Router::route('confirm_email').'?token=' . $user['confirmation_token'];
                        // Envoi du mail de confirmation
                        if($this->checkInternetConnection()) $this->sendConfirmationEmail($user['email'], $user['name'], $confirmationLink);
                        $this->initSession($user);
                    }
                    $this->responseSuccess( 'Compte créé ! Vérifiez votre e-mail pour le confirmer.',Router::route('waiting_confirmation_mail'));
                }else {
                    $this->flash('error',"ERREUR : Une erreur est survenu lors de l'enregistrement veuillez recommer et !");
                    return 
                    $this->router::redirect('register');
                }
                
                
            } catch (\Exception $e) {
                return $this->responseError("ERREUR : ".$e->getMessage(), Router::route('register'));
            }
        }

        return $this->render('auth.register', ['csrf' => $this->csrfToken(),'Router' => Router::class]);
    }

   



    /**
     * Déconnexion
     */
    public function logout()
    {
        session_destroy();
        $this->flash('info', 'Déconnexion réussie 👋');
        $this->redirect(Router::route('login'));
    }

/**
 * Confirme l’adresse e-mail via le token passé dans l’URL.
 */
public function confirmEmail()
{
    // Vérification du token
    $token = $_GET['token'] ?? null;
    if (!$token) {
        return $this->responseError(
            'Lien de confirmation invalide.',
            Router::route('login')
        );
    }

    //echo $token."</br>";
    //var_dump($auth);
    

    //return;

   
    $token = htmlspecialchars($token);
    $auth  = new Auth();
    $user  = $auth->findByToken($token);

    // Vérifie que l’utilisateur existe
    if (!$user) {
        $this->flash('error',
            'Lien invalide.<br>Veuillez récupérer votre mot de passe par e-mail.'
        );
        Router::redirect('forgot_password');
    }

    // Confirmation
    if ($auth->confirmEmail($token)) {
        $_SESSION['email_confirmed']      = 1;
        $_SESSION['confirmation_token']   = null;
        $_SESSION['token_expires_at']     = null;

        return $this->responseSuccess(
            'Votre e-mail a bien été confirmé !<br><br>
             Le groupe iicoding-tech vous souhaite la bienvenue '
            . $user['role'] . ' : <b>' . $user['username'] . '</b>',
            Router::route('home')
        );
    }

    // Token expiré
    return $this->responseError(
        'Lien expiré. Veuillez demander un nouveau lien de confirmation.',
        Router::route('waiting_confirmation_mail')
    );
    
}


    /**
     * Page d’attente après inscription
     */
    public function waitingConfirmation()
    {
       
        $this->requireAuth();
        $slug=htmlspecialchars($_SESSION['slug']);
        $user = (new Auth())->findBySlug($slug);
        return $this->render('auth.email.waiting_confirmation',['user' => $user ,'csrf' => $this->csrfToken(),'Router' => Router::class]);
    }

   

    public function profile(string $slug)
    {
        $this->requireAuth();
        $user = (new Auth())->findBySlug($slug);
        return $this->render('auth.profile.auth_profile',['user' => $user ,'csrf' => $this->csrfToken(),'Router' => Router::class]);
    }

       public function auth_profile(string $slug)
    {
        $this->requireAuth();
        $user = (new Auth())->findBySlug($slug);
        return $this->render('auth.profile.auth_profile',['user' => $user ,'csrf' => $this->csrfToken(),'Router' => Router::class]);
    }

    /**
     * Envoi du mail de confirmation via PHPMailer
     */
    private function sendConfirmationEmail(string $email, string $name, string $link): bool
    {
        $mail = new Mailer();
        return $mail->sendConfirmationEmail($email, $name, $link);

    }

    private function sendConfirmationMailResetPassword(string $email, string $name, string $link): bool
    {
        $mail = new Mailer();
        return $mail->sendConfirmationEmail($email, $name, $link);
    }

    /**
 * ✅ Changement d’adresse e-mail + génération d’un nouveau token
 */
    public function changeEmail()
    {
        $this->requireAuth();
        $slug=htmlspecialchars($_SESSION['slug']);
       if($_SERVER['REQUEST_METHOD'] == 'POST') {
        $newEmail = trim($_POST['email'] ?? '');
        if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            return $this->responseError("Adresse e-mail invalide.",Router::route("change_email"));
        }

        $auth = new Auth();
        $user = $auth->findBySlug($slug);
        // Vérifie si utilisateur existe
        if (!$user) {
            return $this->responseError("Utilisateur introuvable.",Router::route("change_email"));
        }

        // Vérifie si l’email existe déjà
        if ($auth->findByEmail($newEmail)) {
            return $this->responseError("Cette adresse e-mail est déjà utilisée.",Router::route("change_email"));
        }

        // Met à jour l’adresse et régénère le token
        $newToken = bin2hex(random_bytes(32));
        $auth->updateEmailAndToken($user->id, $newEmail, $newToken);
        $user=(array)$auth->find($user->id);
        $this->initSession($user);
        
        // Renvoi de l’e-mail
        $link=$this->hosted.Router::route('confirm_email').'?token=' . $user['confirmation_token'];
        if($this->checkInternetConnection()) $this->sendConfirmationEmail($newEmail, $user['name'], $link);

        return $this->responseSuccess( "Nouvelle adresse enregistrée. Vérifiez vos e-mails.",Router::route('waiting_confirmation_mail'));
       }
       $this->render('auth.email.change_email',['user'=>$_SESSION['user'],"Router"=>Router::class,'baseUrl'=>$this->baseUrl]);
    }

    /**
     * ✅ Renvoi du token de confirmation (sans changer l’adresse)
     */
    public function resendToken()
    {
        //$this->verifyCSRF();
        $this->requireAuth();
        $slug=htmlspecialchars($_SESSION['slug']);

        $auth = new Auth();
        $user = $auth->findBySlug($slug);

        if (!$user) {
            return $this->responseError( "Utilisateur introuvable.",Router::route('register'));
        }

        $newToken = bin2hex(random_bytes(32));
        $auth->resetToken($user->id, $newToken);
        $user = $auth->find($user->id);

        $link=$this->hosted.Router::route('confirm_email').'?token=' . $user->confirmation_token;
        if($this->checkInternetConnection()) $this->sendConfirmationEmail($user->email, $user->name, $link);

        return $this->responseSuccess( "Un nouveau lien de confirmation a été envoyé !",Router::route('waiting_confirmation_mail'));
    }

    

    /**
     * Affiche le formulaire de modification du mot de passe
     */


    /**
 * Vérifie si l'utilisateur connecté est bien le propriétaire du compte
 */
    private function isOwner(int|string $userId): bool
    {
        $currentUser = (new Auth())->getCurrentUser();
        
        if (!$currentUser) {
            return false;
        }
        
        // Vérifier que l'ID du compte à modifier correspond à l'ID de l'utilisateur connecté
        return (int)$currentUser->id === (int)$userId;
    }

    /**
     * Valide les données de changement de mot de passe
     */
    private function validatePasswordChange(?string $currentPassword, ?string $newPassword, ?string $confirmPassword): array
    {
        $errors = [];

        if (empty($currentPassword)) {
            $errors[] = 'Le mot de passe actuel est requis.';
        }

        if (empty($newPassword)) {
            $errors[] = 'Le nouveau mot de passe est requis.';
        } elseif (strlen($newPassword) < 8) {
            $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif (!preg_match('/[a-z]/', $newPassword)) {
            $errors[] = 'Le mot de passe doit contenir au moins une lettre minuscule.';
        } elseif (!preg_match('/[A-Z]/', $newPassword)) {
            $errors[] = 'Le mot de passe doit contenir au moins une lettre majuscule.';
        } elseif (!preg_match('/[0-9]/', $newPassword)) {
            $errors[] = 'Le mot de passe doit contenir au moins un chiffre.';
        } elseif (!preg_match('/[^A-Za-z0-9]/', $newPassword)) {
            $errors[] = 'Le mot de passe doit contenir au moins un caractère spécial.';
        }

        if (empty($confirmPassword)) {
            $errors[] = 'La confirmation du mot de passe est requise.';
        } elseif ($newPassword !== $confirmPassword) {
            $errors[] = 'Les mots de passe ne correspondent pas.';
        }

        return $errors;
    }






/**
 * Demande de réinitialisation de mot de passe
 */
public function forgotPassword()
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        
        $email = htmlspecialchars(trim($_POST['email'] ?? ''));
        
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->responseError('Adresse email invalide.', Router::route('forgot_password'));
        }
        
        $auth = new Auth();
        $user = $auth->findByEmail($email);
        
        if (!$user) {
            // Pour des raisons de sécurité, on ne révèle pas si l'email existe
             $this->flash('error',
                'Si votre adresse email existe dans notre système, vous recevrez un lien de réinitialisation.');
             return   Router::redirect('login');
            
        }
        var_dump($user);
        
        // Génère le token de réinitialisation
        $resetToken = $auth->generatePasswordResetToken($user['id']);
        $resetLink = $this->hosted . Router::route('reset_password') . '?token=' . $resetToken;
        
        // Envoi de l'email
        if ($this->checkInternetConnection()) {
            $this->sendPasswordResetEmail($user['email'], $user['name'], $resetLink);
            return $this->responseSuccess(
            'Un lien de réinitialisation a été envoyé à votre adresse email.',
            Router::route('login')
        );
        }
        else{
            $this->flash('error',"Veuillez vous connecter a internet avant de continuer !");
                return Router::redirect("register");
        }
        
        
    }
    
    return $this->render('auth.password.forgot_password', [
        'csrf' => $this->csrfToken(),
        'Router' => Router::class
    ]);
}

/**
 * Affiche le formulaire de réinitialisation de mot de passe
 */
public function resetPassword()
{
    $token = $_GET['token'] ?? '';
    
    if (empty($token)) {
        return $this->responseError('Lien de réinitialisation invalide.', Router::route('forgot_password'));
    }
    
    $auth = new Auth();
    $user = $auth->findByResetToken($token);
    
    if (!$user) {
        return $this->responseError(
            'Lien invalide ou expiré. Veuillez demander un nouveau lien.',
            Router::route('forgot_password')
        );
    }
    
    return $this->render('auth.password.reset_password', [
        'token' => $token,
        'csrf' => $this->csrfToken(),
        'Router' => Router::class
    ]);
}

/**
 * Traite la réinitialisation du mot de passe
 */
public function processResetPassword()
{
    //$this->verifyCSRF();
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return $this->responseError('Méthode non autorisée.', Router::route('forgot_password'));
    }
    
    $token = $_POST['token'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (empty($token)) {
        return $this->responseError('Token manquant.', Router::route('forgot_password'));
    }
    
    $auth = new Auth();
    $user = $auth->findByResetToken($token);
    
    if (!$user) {
        return $this->responseError(
            'Lien invalide ou expiré. Veuillez demander un nouveau lien.',
            Router::route('forgot_password')
        );
    }
    
    // Validation du mot de passe
    $errors = $this->validatePassword($password, $confirmPassword);
    if (!empty($errors)) {
        return $this->responseError(implode('<br>', $errors), Router::route('reset_password') . '?token=' . $token);
    }
    
    // Réinitialisation du mot de passe
    if ($auth->resetPassword($user['id'], $password)) {
        return $this->responseSuccess(
            'Votre mot de passe a été réinitialisé avec succès. Vous pouvez maintenant vous connecter.',
            Router::route('login')
        );
    }
    
    return $this->responseError(
        'Une erreur est survenue lors de la réinitialisation.',
        Router::route('reset_password') . '?token=' . $token
    );
}

/**
 * Validation du mot de passe
 */
private function validatePassword(string $password, string $confirmPassword): array
{
    $errors = [];
    
    if (strlen($password) < 8) {
        $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'Le mot de passe doit contenir au moins une lettre minuscule.';
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Le mot de passe doit contenir au moins une lettre majuscule.';
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Le mot de passe doit contenir au moins un chiffre.';
    }
    
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = 'Le mot de passe doit contenir au moins un caractère spécial.';
    }
    
    if ($password !== $confirmPassword) {
        $errors[] = 'Les mots de passe ne correspondent pas.';
    }
    
    return $errors;
}

/**
 * Envoi d'email de réinitialisation
 */
private function sendPasswordResetEmail(string $email, string $name, string $link): bool
{
    $mail = new Mailer();
    return $mail->sendPasswordResetEmail($email, $name, $link);
}











     /**
 * Redirection vers Google OAuth
 */
public function googleAuth()
{
    $googleAuth = new GoogleAuthService();
    
    // Sauvegarde le state en session pour la validation
    $_SESSION['oauth2state'] = $googleAuth->getState();
    
    // Redirection vers Google
    header('Location: ' . $googleAuth->getAuthUrl());
    exit;
}

/**
 * Callback de Google OAuth
 */
public function googleCallback()
{
    $googleAuth = new GoogleAuthService();
    
    // Vérification des erreurs
    if (isset($_GET['error'])) {
        $this->flash('error', 'Erreur d\'authentification Google: ' . htmlspecialchars($_GET['error']));
        $this->redirect(Router::route('login'));
    }
    
    // Validation du state
    if (!isset($_GET['state']) || !$googleAuth->validateState($_GET['state'])) {
        $this->flash('error', 'State invalide. Veuillez réessayer.');
        $this->redirect(Router::route('login'));
    }
    
    // Échange du code contre un token
    if (!isset($_GET['code'])) {
        $this->flash('error', 'Code d\'autorisation manquant.');
        $this->redirect(Router::route('login'));
    }
    
    try {
        $googleUser = $googleAuth->getUser($_GET['code']);
        
        if (!$googleUser) {
            throw new \Exception('Impossible de récupérer les informations utilisateur Google.');
        }
        
        $auth = new Auth();
        
        // Vérifie si l'utilisateur existe déjà avec ce Google ID
        $existingUser = $auth->findByGoogleId($googleUser->getId());
        
        if ($existingUser) {
            // Connexion directe
            $this->initSession($existingUser);
            $this->flash('success', 'Bienvenue ' . htmlspecialchars($existingUser['name']) . '! 🎉');
            $this->redirect(Router::route('home'));
        }
        
        // Vérifie si un compte existe avec cet email (liaison de compte)
        $userByEmail = $auth->findByEmail($googleUser->getEmail());
        
        if ($userByEmail) {
            // Demande de liaison de compte
            $_SESSION['google_link_data'] = [
                'google_id' => $googleUser->getId(),
                'avatar' => $googleUser->getAvatar(),
                'user_id' => $userByEmail['id']
            ];
            
            $this->redirect(Router::route('google_link_account'));
        }
        
        // Création d'un nouveau compte
        $userData = [
            'google_id' => $googleUser->getId(),
            'email' => $googleUser->getEmail(),
            'name' => $googleUser->getName(),
            'first_name' => $googleUser->getFirstName(),
            'last_name' => $googleUser->getLastName(),
            'avatar' => $googleUser->getAvatar(),
        ];
        
        $newUser = $auth->createFromGoogle($userData);
        
        if ($newUser) {
            $this->initSession($newUser);
            $this->flash('success', 'Compte créé avec succès ! Bienvenue ' . htmlspecialchars($newUser['name']) . '! 🎉');
            $this->redirect(Router::route('home'));
        } else {
            throw new \Exception('Erreur lors de la création du compte.');
        }
        
    } catch (\Exception $e) {
        error_log("Google OAuth Error: " . $e->getMessage());
        $this->flash('error', 'Erreur d\'authentification Google: ' . $e->getMessage());
        $this->redirect(Router::route('login'));
    }
}

/**
 * Page de liaison de compte Google
 */
public function googleLinkAccount()
{
    if (!isset($_SESSION['google_link_data'])) {
        $this->redirect(Router::route('login'));
    }
    
    $auth = new Auth();
    $user = (array) $auth->find($_SESSION['google_link_data']['user_id']);
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'link') {
            // Liaison du compte
            $success = $auth->linkToGoogle(
                $user['id'],
                $_SESSION['google_link_data']['google_id'],
                $_SESSION['google_link_data']['avatar']
            );
            
            if ($success) {
                unset($_SESSION['google_link_data']);
                $updatedUser = $auth->find($user['id']);
                $this->initSession($updatedUser);
                
                $this->flash('success', 'Votre compte a été lié avec Google avec succès !');
                $this->redirect(Router::route('home'));
            } else {
                $this->flash('error', 'Erreur lors de la liaison du compte.');
            }
            
        } elseif ($action === 'cancel') {
            // Annulation - création d'un nouveau compte
            unset($_SESSION['google_link_data']);
            $this->redirect(Router::route('google_create_account'));
        }
    }
    
    return $this->render('auth.google_link', [
        'user' => $user,
        'google_data' => $_SESSION['google_link_data'],
        'csrf' => $this->csrfToken(),
        'Router' => Router::class
    ]);
}

/**
 * Création d'un nouveau compte avec Google (si email existe déjà mais l'utilisateur veut un compte séparé)
 */
public function googleCreateAccount()
{
    if (!isset($_SESSION['google_link_data'])) {
        $this->redirect(Router::route('login'));
    }
    
    $auth = new Auth();
    $googleAuth = new GoogleAuthService();
    
    // Récupère les données Google depuis la session
    $googleUser = $googleAuth->getUser($_GET['code'] ?? '');
    
    if (!$googleUser && isset($_SESSION['google_user_data'])) {
        $userData = $_SESSION['google_user_data'];
    } else {
        $userData = [
            'google_id' => $_SESSION['google_link_data']['google_id'],
            'email' => $googleUser ? $googleUser->getEmail() : '',
            'name' => $googleUser ? $googleUser->getName() : '',
            'first_name' => $googleUser ? $googleUser->getFirstName() : '',
            'last_name' => $googleUser ? $googleUser->getLastName() : '',
            'avatar' => $_SESSION['google_link_data']['avatar'],
        ];
        $_SESSION['google_user_data'] = $userData;
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Création du compte
        $newUser = $auth->createFromGoogle($userData);
        
        if ($newUser) {
            unset($_SESSION['google_link_data'], $_SESSION['google_user_data']);
            $this->initSession($newUser);
            $this->flash('success', 'Compte créé avec succès ! Bienvenue ' . htmlspecialchars($newUser['name']) . '! 🎉');
            $this->redirect(Router::route('home'));
        } else {
            $this->flash('error', 'Erreur lors de la création du compte.');
        }
    }
    
    return $this->render('auth.google_create', [
        'user_data' => $userData,
        'csrf' => $this->csrfToken(),
        'Router' => Router::class
    ]);
}

  
      
    


}
