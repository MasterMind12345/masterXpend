<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function login($email, $password) {
    try {
        $user = DB::fetch("SELECT * FROM users WHERE email = :email", ['email' => $email]);

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true); // Sécurise la session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            return true;
        }
    } catch (PDOException $e) {
        error_log("Erreur lors de la connexion : " . $e->getMessage());
    }

    return false;
}

function register($username, $email, $password) {
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    try {
        $user_id = DB::insert('users', [
            'username' => $username,
            'email' => $email,
            'password' => $hashed_password
        ]);

        session_regenerate_id(true);
        $_SESSION['user_id'] = $user_id;
        $_SESSION['username'] = $username;
        $_SESSION['email'] = $email;

        return true;
    } catch (PDOException $e) {
        error_log("Erreur lors de l'inscription : " . $e->getMessage());
        return false;
    }
}


function logout() {
    session_unset();
    session_destroy();
}

function get_current_app_user() {
    if (is_logged_in()) {
        return [
            'id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'email' => $_SESSION['email']
        ];
    }
    return null;
}

?>
