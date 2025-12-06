<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Confirm Email</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome pour les icônes -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?=ASSETS."css/toast.css";?>">


</head>
<body>

<style>
    :root {
        --primary-color: #4361ee;
        --secondary-color: #3f37c9;
        --accent-color: #4cc9f0;
        --light-color: #f8f9fa;
        --dark-color: #212529;
        --success-color: #4bb543;
        --warning-color: #ffc107;
    }
    
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        min-height: 100vh;
        display: flex;
        align-items: center;
        padding: 20px 0;
    }
    .auth-container {
        background-color: white;
        border-radius: 15px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        overflow: hidden;
        max-width: 650px;
        width: 100%;
        margin: 0 auto;
    }
    
    .auth-header {
        background: linear-gradient(to right, var(--primary-color), var(--secondary-color));
        color: white;
        padding: 30px 20px;
        text-align: center;
    }
    
    .auth-header h2 {
        margin: 0;
        font-weight: 600;
    }
    
    .auth-body {
        padding: 20px;
    }
    
    .form-control {
        border-radius: 8px;
        padding: 12px 15px;
        border: 1px solid #e1e5ee;
        transition: all 0.3s;
    }
    
    .form-control:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 0.25rem rgba(67, 97, 238, 0.25);
    }
    
    .btn-primary {
        background: linear-gradient(to right, var(--primary-color), var(--secondary-color));
        border: none;
        border-radius: 8px;
        padding: 12px;
        font-weight: 600;
        transition: all 0.3s;
    }
    
    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(67, 97, 238, 0.4);
    }
    
    .divider {
        display: flex;
        align-items: center;
        margin: 25px 0;
    }
    
    .divider::before, .divider::after {
        content: "";
        flex: 1;
        height: 1px;
        background-color: #e1e5ee;
    }
    
    .divider span {
        padding: 0 15px;
        color: #6c757d;
        font-size: 14px;
    }
    
    .social-login {
        display: flex;
        justify-content: center;
        gap: 15px;
        margin-bottom: 20px;
    }
    
    .social-btn {
        width: 45px;
        height: 45px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #e1e5ee;
        background-color: white;
        transition: all 0.3s;
    }
        .step-indicator {
        display: flex;
        justify-content: center;
        margin-bottom: 25px;
    }
    
    .step {
        display: flex;
        flex-direction: column;
        align-items: center;
        width: 100px;
    }
    
    .step-circle {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background-color: #e9ecef;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        margin-bottom: 8px;
        color: #6c757d;
    }
    
    .step.active .step-circle {
        background-color: var(--primary-color);
        color: white;
    }
    
    .step.completed .step-circle {
        background-color: var(--success-color);
        color: white;
    }
    
    .step-line {
        flex-grow: 1;
        height: 2px;
        background-color: #e9ecef;
        margin-top: 19px;
    }
    
    .step:last-child .step-line {
        display: none;
    }
    
    .step.completed .step-line {
        background-color: var(--success-color);
    }
    
    .step-text {
        font-size: 12px;
        text-align: center;
        color: #6c757d;
    }
    
    .step.active .step-text {
        color: var(--primary-color);
        font-weight: 500;
    }
    .social-btn:hover {
        transform: translateY(-3px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }
    
    .auth-footer {
        text-align: center;
        padding: 20px;
        background-color: #f8f9fa;
        border-top: 1px solid #e1e5ee;
    }
    
    .auth-footer a {
        color: var(--primary-color);
        text-decoration: none;
        font-weight: 500;
    }
    
    .auth-footer a:hover {
        text-decoration: underline;
    }
    
    .validation-container {
        text-align: center;
        padding: 40px 30px;
    }
    
    .validation-icon {
        font-size: 80px;
        color: var(--primary-color);
        margin-bottom: 20px;
    }
    
    .progress {
        height: 8px;
        margin: 30px 0;
    }
    
    .floating-alert {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 1050;
        min-width: 300px;
        opacity: 0;
        transform: translateY(-20px);
        transition: all 0.3s ease;
    }
    
    .floating-alert.show {
        opacity: 1;
        transform: translateY(0);
    }
    
    .password-toggle {
        position: absolute;
        right: 15px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        color: #6c757d;
        cursor: pointer;
    }
    
    .password-container {
        position: relative;
    }
    
    .password-strength {
        height: 5px;
        margin-top: 5px;
        border-radius: 5px;
        transition: all 0.3s;
    }
    
    .strength-0 {
        width: 20%;
        background-color: #dc3545;
    }
    
    .strength-1 {
        width: 40%;
        background-color: #fd7e14;
    }
    
    .strength-2 {
        width: 60%;
        background-color: #ffc107;
    }
    
    .strength-3 {
        width: 80%;
        background-color: #20c997;
    }
    
    .strength-4 {
        width: 100%;
        background-color: #198754;
    }
    
    .countdown {
        font-size: 18px;
        font-weight: bold;
        color: var(--primary-color);
    }
</style>

    <!-- Alertes flottantes -->
    <?php //$this->displayToastMessagesBootstrap(); ?>
  <!-- Conteneur principal -->
  <div class="container">
      <!-- Page d'attente de validation email -->
      <div id="validation-page" class="auth-container">
        <div class="validation-container">
            <div class="validation-icon">
                <i class="fas fa-envelope-open-text " ></i>
            </div>
            <!-- Indicateur d'étapes -->
            <div class="step-indicator">
                <div class="step completed">
                    <div class="step-circle">
                        <i class="fas fa-check"></i>
                    </div>
                    <div class="step-line"></div>
                    <div class="step-text">Identification</div>
                </div>
                <div class="step completed">
                    <div class="step-circle"><i class="fas fa-check"></i></div>
                    <div class="step-line"></div>
                    <div class="step-text">Email</div>
                </div>
                <div class="step active">
                    <div class="step-circle">3</div>
                    <div class="step-text">Confirmation</div>
                </div>
            </div>
            <h3>Vérifiez votre email</h3>
            <p class="text-muted">Nous avons envoyé un lien de confirmation à <strong id="user-email"><?=$user->email ;?></strong></p>
            <p class="text-muted">Cliquez sur le lien dans l'email pour activer votre compte.</p>
            <p><a href="<?= $Router::route('index');?>">Retour à l’accueil</a></p>
            <div class="progress mt-4 mb-4">
                <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 85%"></div>
            </div>
            
            <p class="text-muted">Vous n'avez pas reçu l'email?</p>
            <form method="POST" action="<?= $Router::route('resend_token'); ?>" style="display:inline-block;"> 
            <input type="hidden" name="csrf" value="<?= $csrf;?>">

              <button type="submit" class="btn btn-outline-primary me-2" id="resend-email">Renvoyer le lien de confirmation</button>
            </form>

            <!-- Bouton de modification -->
          <a class="btn btn-outline-secondary toggle-email-btn" href="<?=$Router::route('change_email');?>">
            Modifier mon adresse e-mail
          </a>



   <?php
// s'assurer que $user existe et contient token_expires_at
$expiresIso = '';
if (!empty($user)) {
    // si $user est un objet
    if (is_object($user) && isset($user->token_expires_at)) {
        $expiresIso = date('c', strtotime($user->token_expires_at));
    }
    // si $user est un tableau
    if (is_array($user) && isset($user['token_expires_at'])) {
        $expiresIso = date('c', strtotime($user['token_expires_at']));
    }
}
?>         
            
            
            <div class="mt-4">
                <p class="text-muted">Temps restant avant expiration du lien: <span class="countdown"></span></p>
                <p class="text-muted text-dark bg-warning" id="endCountDown"></p>
            </div>
        </div>
      </div>
    
  </div>

  <!-- Bootstrap JS avec Popper -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="<?=ASSETS."js/toast.js";?>"></script>
  
  <script>
    const tokenExpiresAt = "<?= $expiresIso ? htmlspecialchars($expiresIso, ENT_QUOTES) : ''?>";
    document.addEventListener("DOMContentLoaded", () => {
        // Récupère le bouton et le formulaire
        startCountdown();

        // Éléments DOM
        const validationPage = document.getElementById('validation-page');
        const resendEmailBtn = document.getElementById('resend-email');
        const changeEmailBtn = document.getElementById('change-email');
        const userEmailSpan = document.getElementById('user-email');
        const alertElement = document.querySelector('.floating-alert');
        const  countdownElement= document.querySelector('.countdown');
        const endCountDown = document.getElementById('endCountDown');
        
        // Fonction pour masquer l'alerte
        function hideAlert() {
            alertElement.classList.remove('show');
        }
        
        
        // Fonction pour le compte à rebours
        if (!countdownElement || !tokenExpiresAt) return;

        function startCountdown() {
            const expirationTime = new Date(tokenExpiresAt).getTime();
            const countdownInterval = setInterval(() => {
                const now = new Date().getTime();
                const distance = expirationTime - now;

                if (distance <= 0) {
                    clearInterval(countdownInterval);
                    countdownElement.textContent = "00:00:00";
                    showToast('warning',"⏰ Le lien de confirmation a expiré. Veuillez en demander un nouveau.");
                    endCountDown.textContent= "⏰ Le lien de confirmation a expiré. Veuillez en demander un nouveau.";
                    return;
                }

                const hours = Math.floor((distance / (1000 * 60 * 60)) % 24);
                const minutes = Math.floor((distance / (1000 * 60)) % 60);
                const seconds = Math.floor((distance / 1000) % 60);

                countdownElement.textContent = 
                `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
            }, 1000);
        }
        
    });  
  </script>
</body>
</html>