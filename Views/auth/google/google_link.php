<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lier le compte Google</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 20px 0;
        }
        .auth-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            max-width: 500px;
            margin: 0 auto;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="auth-container">
            <div class="p-5">
                <div class="text-center mb-4">
                    <i class="fab fa-google fa-3x text-primary mb-3"></i>
                    <h3>Lier votre compte</h3>
                </div>
                
                <div class="alert alert-info">
                    <p class="mb-0">Un compte existe déjà avec l'adresse email : <strong><?= htmlspecialchars($user['email']) ?></strong></p>
                </div>
                
                <p>Souhaitez-vous lier votre compte Google à ce compte existant ?</p>
                
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= $csrf ?>">
                    
                    <div class="d-grid gap-2">
                        <button type="submit" name="action" value="link" class="btn btn-primary btn-lg">
                            <i class="fas fa-link me-2"></i>Oui, lier les comptes
                        </button>
                        
                        <button type="submit" name="action" value="cancel" class="btn btn-outline-secondary btn-lg">
                            <i class="fas fa-plus me-2"></i>Non, créer un nouveau compte
                        </button>
                        
                        <a href="<?= $Router::route('login') ?>" class="btn btn-link">
                            <i class="fas fa-arrow-left me-2"></i>Retour à la connexion
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>