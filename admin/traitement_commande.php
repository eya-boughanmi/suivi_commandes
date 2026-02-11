<?php
require_once '../includes/config.php';
checkRole('admin');

$pdo = getPDO();

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'modifier') {
            $id = cleanInput($_POST['id']);
            $nom = cleanInput($_POST['nom']);
            $statut = cleanInput($_POST['statut']);
            
            $stmt = $pdo->prepare("UPDATE commande_entete SET HNAME = ?, statut = ? WHERE HORD = ?");
            $stmt->execute([$nom, $statut, $id]);
            
            $response['success'] = true;
            $response['message'] = 'Commande modifiée avec succès!';
        }
    } catch (Exception $e) {
        $response['message'] = 'Erreur: ' . $e->getMessage();
    }
    
    setFlashMessage($response['success'] ? 'success' : 'danger', $response['message']);
    header("Location: commandes.php");
    exit();
}

header("Location: commandes.php");
exit();
?>