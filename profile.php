<?php
require_once 'config.php';
$page_title = "Profil";

$user = get_current_app_user();
$success_message = $_SESSION['success_message'] ?? null;
$error_message = $_SESSION['error_message'] ?? null;

unset($_SESSION['success_message']);
unset($_SESSION['error_message']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    

    if (empty($username)) {
        $error_message = "Le nom d'utilisateur est requis.";
    } elseif (empty($email)) {
        $error_message = "L'email est requis.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "L'email n'est pas valide.";
    } elseif (!empty($new_password) && $new_password !== $confirm_password) {
        $error_message = "Les nouveaux mots de passe ne correspondent pas.";
    } else {
        try {
            $existing_user = DB::fetch("SELECT id FROM users WHERE email = :email AND id != :id", [
                'email' => $email,
                'id' => $user['id']
            ]);
            
            if ($existing_user) {
                $error_message = "Cet email est déjà utilisé par un autre compte.";
            } else {
                $data = [
                    'username' => $username,
                    'email' => $email
                ];
                
                if (!empty($new_password)) {
                    $current_user = DB::fetch("SELECT password FROM users WHERE id = :id", ['id' => $user['id']]);
                    
                    if (!password_verify($current_password, $current_user['password'])) {
                        $error_message = "Le mot de passe actuel est incorrect.";
                    } else {
                        $data['password'] = password_hash($new_password, PASSWORD_DEFAULT);
                    }
                }
                
                if (empty($error_message)) {
                    DB::update('users', $data, ['id' => $user['id']]);
                    
                    $_SESSION['username'] = $username;
                    $_SESSION['email'] = $email;
                    
                    $_SESSION['success_message'] = "Profil mis à jour avec succès!";
                    header('Location: profile.php');
                    exit();
                }
            }
        } catch (PDOException $e) {
            $error_message = "Erreur: " . $e->getMessage();
        }
    }
}

require_once 'includes/header.php';
?>

<div class="row">
    <div class="col-md-8 mx-auto">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0" style="color:white"><i class="fas fa-user-cog me-2"></i>Mon profil</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label for="username" class="form-label" style="color:greenyellow">Nom d'utilisateur</label>
                        <input type="text" class="form-control" id="username" name="username" 
                               value="<?= htmlspecialchars($user['username']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label" style="color:greenyellow">Email</label>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?= htmlspecialchars($user['email']) ?>" required>
                    </div>
                    
                    <hr>
                    
                    <h5 class="mb-3" style="color:white">Changer le mot de passe</h5>
                    
                    <div class="mb-3">
                        <label for="current_password" class="form-label" style="color:greenyellow"> Mot de passe actuel</label>
                        <input type="password" class="form-control" id="current_password" name="current_password">
                        <small class="text-muted">Laissez vide pour ne pas changer</small>
                    </div>
                    <div class="mb-3">
                        <label for="new_password" class="form-label" style="color:greenyellow">Nouveau mot de passe</label>
                        <input type="password" class="form-control" id="new_password" name="new_password">
                    </div>
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label" style="color:greenyellow">Confirmer le nouveau mot de passe</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Enregistrer les modifications
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>