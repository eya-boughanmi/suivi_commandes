<?php
require_once '../includes/config.php';
checkRole('commercial');

$pdo = getPDO();
$code_commercial = $_SESSION['code_commercial'];
$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'ajouter') {
            $code = cleanInput($_POST['code']);
            $nom = cleanInput($_POST['nom']);
            $type = cleanInput($_POST['type']);
            $reference = cleanInput($_POST['reference'] ?? '');
            
            $check = $pdo->prepare("SELECT CCUST FROM client WHERE CCUST = ?");
            $check->execute([$code]);
            
            if ($check->fetch()) {
                $response['message'] = 'Ce code client existe déjà!';
            } else {
                $stmt = $pdo->prepare("INSERT INTO client (CCUST, CNME, CSAL, type_client, CREF05, actif, date_creation) 
                                      VALUES (?, ?, ?, ?, ?, 1, NOW())");
                $stmt->execute([$code, $nom, $code_commercial, $type, $reference]);
                $response['success'] = true;
                $response['message'] = 'Client ajouté avec succès!';
            }
            
        } 
            
    } catch (Exception $e) {
        $response['message'] = 'Erreur: ' . $e->getMessage();
    }
    
    setFlashMessage($response['success'] ? 'success' : 'danger', $response['message']);
    header("Location: clients.php");
    exit();
}

header("Location: clients.php");
exit();
?>