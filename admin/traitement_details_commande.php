<?php
require_once '../includes/config.php';
checkRole('admin');

$pdo = getPDO();

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'modifier') {
            $id_commande = cleanInput($_POST['id_commande']);
            $nom_commande = cleanInput($_POST['nom_commande']);
            $date_commande = cleanInput($_POST['date_commande']);
            $date_livraison = cleanInput($_POST['date_livraison']);
            $statut = cleanInput($_POST['statut']);
            $reference = cleanInput($_POST['reference'] ?? '');
            $commentaire = cleanInput($_POST['commentaire'] ?? '');
            
            $stmt = $pdo->prepare("
                UPDATE commande_entete 
                SET HNAME = ?, 
                    HEDTE = ?, 
                    HSDTE = ?, 
                    statut = ?, 
                    HCPO = ?,
                    commentaire = ?
                WHERE HORD = ?
            ");
            
            $stmt->execute([
                $nom_commande,
                $date_commande,
                $date_livraison ?: null,
                $statut,
                $reference,
                $commentaire,
                $id_commande
            ]);
            
            $response['success'] = true;
            $response['message'] = 'Commande modifiée avec succès!';
        }
    } catch (Exception $e) {
        $response['message'] = 'Erreur: ' . $e->getMessage();
    }
    
    setFlashMessage($response['success'] ? 'success' : 'danger', $response['message']);
    header("Location: details_commande.php?id=" . $id_commande);
    exit();
}

header("Location: commandes.php");
exit();
?>