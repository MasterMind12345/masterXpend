<?php
require_once 'config.php';

// Rediriger si déjà connecté
if (is_logged_in()) {
    header('Location: dashboard.php');
    exit();
}

$error_message = null;

// Gestion de la connexion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (login($email, $password)) {
        header('Location: dashboard.php');
        exit();
    } else {
        $error_message = "Email ou mot de passe incorrect.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?> - Connexion</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        :root {
            --color-primary: <?= APP_COLOR_PRIMARY ?>;
            --color-dark: <?= APP_COLOR_DARK ?>;
            --color-light: <?= APP_COLOR_LIGHT ?>;
        }
        
        body {
            background-color: var(--color-dark);
            height: 100vh;
            display: flex;
            align-items: center;
        }
        
        .login-card {
            border: 1px solid var(--color-primary);
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(124, 58, 237, 0.3);
        }
        
        .btn-primary {
            background-color: var(--color-primary);
            border-color: var(--color-primary);
        }
    </style>
</head>
<body>
    <div class="container" style="margin-top:200px">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card login-card bg-dark">
                    <div class="card-body p-4 p-sm-5">
                        <div class="text-center mb-4">
                            <h2 style="color:white"><i class="fas fa-wallet text-primary me-2"></i><?= APP_NAME ?></h2>
                            <p class="text-muted" style="color:white">Connectez-vous pour gérer vos dépenses</p>
                        </div>
                        
                        <?php if ($error_message): ?>
                        <div class="alert alert-danger"><?= $error_message ?></div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label for="email" class="form-label" style="color:white">Email</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                    <input type="email" class="form-control" id="email" name="email" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label" style="color:white">Mot de passe</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                </div>
                            </div>
                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-sign-in-alt me-1"></i> Se connecter
                                </button>
                            </div>
                            <div class="text-center">
                                <p class="mb-0" style="color:white">Pas encore de compte? <a href="register.php" class="text-primary">S'inscrire</a></p>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</body>
</html>