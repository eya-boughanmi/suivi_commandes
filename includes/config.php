<?php
session_start();

// Configuration de la base de données
define('DB_HOST', '127.0.0.1:3307');
define('DB_NAME', 'suivi_commandes_tp');
define('DB_USER', 'root');
define('DB_PASS', '');


// Connexion à la base de données
function getPDO() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch(PDOException $e) {
            die("Erreur de connexion à la base de données: " . $e->getMessage());
        }
    }
    
    return $pdo;
}

// Vérifier si l'utilisateur est connecté
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
}

// Vérifier le rôle de l'utilisateur - VERSION CORRIGÉE
function checkRole($requiredRole) {
    if (!isLoggedIn()) {
        // Si pas connecté, rediriger vers la page de login
        header("Location: ../index.php");
        exit();
    }
    
    // Si connecté mais pas le bon rôle
    if ($_SESSION['user_role'] !== $requiredRole) {
        // Rediriger vers son propre dashboard selon son rôle
        switch($_SESSION['user_role']) {
            case 'admin':
                header("Location: ../admin/index.php");
                break;
            case 'commercial':
                header("Location: ../commercial/index.php");
                break;
            case 'client':
                header("Location: ../client/index.php");
                break;
            default:
                header("Location: ../index.php");
        }
        exit();
    }
}

// Rediriger si déjà connecté
function redirectIfLoggedIn() {
    if (isLoggedIn()) {
        switch($_SESSION['user_role']) {
            case 'admin':
                header("Location: admin/index.php");
                break;
            case 'commercial':
                header("Location: commercial/index.php");
                break;
            case 'client':
                header("Location: client/index.php");
                break;
        }
        exit();
    }
}

// Hachage mot de passe
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

// Vérification mot de passe
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Nettoyer les inputs
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// Formater la date
function formatDate($date, $format = 'd/m/Y') {
    if (empty($date) || $date == '0000-00-00') return '-';
    return date($format, strtotime($date));
}

// Messages flash (pour notifications)
function setFlashMessage($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

function getFlashMessage() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
?>