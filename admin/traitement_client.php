<?php
require_once '../includes/config.php';
if (isset($_POST['action']) && in_array($_POST['action'], ['supprimer', 'ajouter', 'modifier', 'toggle_actif'])) {
    header('Content-Type: application/json');
}
checkRole('admin');

$pdo = getPDO();

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'ajouter') {
            $code = cleanInput($_POST['code']);
            $nom = cleanInput($_POST['nom']);
            $commercial = cleanInput($_POST['commercial']);
            $type = cleanInput($_POST['type']);
            
            $check = $pdo->prepare("SELECT CCUST FROM client WHERE CCUST = ?");
            $check->execute([$code]);
            
            if ($check->fetch()) {
                $response['message'] = 'Ce code client existe déjà!';
            } else {
                $stmt = $pdo->prepare("INSERT INTO client (CCUST, CNME, CSAL, type_client, actif, date_creation) VALUES (?, ?, ?, ?, 1, NOW())");
                $stmt->execute([$code, $nom, $commercial, $type]);
                
                $response['success'] = true;
                $response['message'] = 'Client ajouté avec succès!';
            }
            
        } elseif ($action === 'modifier') {
            $code = cleanInput($_POST['code']);
            $nom = cleanInput($_POST['nom']);
            $commercial = cleanInput($_POST['commercial']);
            $type = cleanInput($_POST['type']);
            $reference = cleanInput($_POST['reference'] ?? '');
            $actif = intval($_POST['actif'] ?? 1);
            
            $stmt = $pdo->prepare("UPDATE client SET CNME = ?, CSAL = ?, type_client = ?, CREF05 = ?, actif = ? WHERE CCUST = ?");
            $stmt->execute([$nom, $commercial, $type, $reference, $actif, $code]);
            
            $response['success'] = true;
            $response['message'] = 'Client modifié avec succès!';
            
        } elseif ($action === 'toggle_actif') {
            $code = cleanInput($_POST['code']);
            
            $stmt = $pdo->prepare("SELECT actif FROM client WHERE CCUST = ?");
            $stmt->execute([$code]);
            $current = $stmt->fetch();
        
            if ($current) {
                $new_actif = $current['actif'] == 1 ? 0 : 1;
                
                $update = $pdo->prepare("UPDATE client SET actif = ? WHERE CCUST = ?");
                $update->execute([$new_actif, $code]);
                
                $response['success'] = true;
                $response['message'] = $new_actif ? 'Client activé' : 'Client désactivé';
            } else {
                $response['message'] = 'Client non trouvé';
            }
            
        } elseif ($action === 'supprimer') {
            $code = cleanInput($_POST['code']);
    
            $check_commandes = $pdo->prepare("SELECT COUNT(*) FROM commande_entete WHERE HCUST = ?");
            $check_commandes->execute([$code]);
            $nb_commandes = $check_commandes->fetchColumn();
    
            if ($nb_commandes > 0) {
                $response['message'] = 'Impossible de supprimer ce client : il a ' . $nb_commandes . ' commande(s)';
            } else {
                $stmt = $pdo->prepare("DELETE FROM client WHERE CCUST = ?");
                $stmt->execute([$code]);
        
                $response['success'] = true;
                $response['message'] = 'Client supprimé avec succès!';
    }
}
    } catch (Exception $e) {
        $response['message'] = 'Erreur: ' . $e->getMessage();
    }
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) || (isset($_POST['action']) && $_POST['action'] === 'supprimer')) {
    echo json_encode($response);
    exit();
}
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    }
     else {
        setFlashMessage($response['success'] ? 'success' : 'danger', $response['message']);
        header("Location: clients.php");
        exit();
    }
}

header("Location: clients.php");
exit();
?>