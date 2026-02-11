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
            $numero = cleanInput($_POST['numero']);
            $nom = cleanInput($_POST['nom']);
            $client = cleanInput($_POST['client']);
            $date_commande = cleanInput($_POST['date_commande']);
            $date_livraison = cleanInput($_POST['date_livraison'] ?? null);
            $reference = cleanInput($_POST['reference'] ?? '');
            
            $check_client = $pdo->prepare("SELECT CCUST FROM client WHERE CCUST = ? AND CSAL = ?");
            $check_client->execute([$client, $code_commercial]);
            
            if (!$check_client->fetch()) {
                $response['message'] = 'Client non trouvé ou non autorisé!';
            } else {
                $check_commande = $pdo->prepare("SELECT HORD FROM commande_entete WHERE HORD = ?");
                $check_commande->execute([$numero]);
                
                if ($check_commande->fetch()) {
                    $response['message'] = 'Ce numéro de commande existe déjà!';
                } else {
                    $stmt = $pdo->prepare("INSERT INTO commande_entete 
                                          (HID, HORD, HEDTE, HCUST, HSAL, HNAME, HCPO, HSDTE, statut, created_at) 
                                          VALUES ('CH', ?, ?, ?, ?, ?, ?, ?, 'En attente', NOW())");
                    $stmt->execute([$numero, $date_commande, $client, $code_commercial, $nom, $reference, $date_livraison]);
                    $response['success'] = true;
                    $response['message'] = 'Commande ajoutée avec succès!';
                }
            }
            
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