<?php
require_once '../includes/config.php';
checkRole('admin');

$pdo = getPDO();

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'ajouter') {
            $code = cleanInput($_POST['code']);
            $nom = cleanInput($_POST['nom']);
            
            if (!preg_match('/^\d{6}$/', $code)) {
                $response['message'] = 'Le code doit contenir 6 chiffres';
                echo json_encode($response);
                exit;
            }
            
            // Vérifier si le code existe déjà
            $check = $pdo->prepare("SELECT SSAL FROM commercial WHERE SSAL = ?");
            $check->execute([$code]);
            
            if ($check->fetch()) {
                $response['message'] = 'Ce code commercial existe déjà!';
            } else {
                $stmt = $pdo->prepare("INSERT INTO commercial (SSAL, SNAME, actif, date_creation) VALUES (?, ?, 1, NOW())");
                $stmt->execute([$code, $nom]);
                
                $response['success'] = true;
                $response['message'] = 'Commercial ajouté avec succès!';
            }
            
        } elseif ($action === 'modifier') {
            $code = cleanInput($_POST['code']);
            $nom = cleanInput($_POST['nom']);
            $actif = intval($_POST['actif'] ?? 1);
            
            $stmt = $pdo->prepare("UPDATE commercial SET SNAME = ?, actif = ? WHERE SSAL = ?");
            $stmt->execute([$nom, $actif, $code]);
            
            $response['success'] = true;
            $response['message'] = 'Commercial modifié avec succès!';
            
        } elseif ($action === 'toggle_actif') {
            $code = cleanInput($_POST['code']);
            
            $stmt = $pdo->prepare("SELECT actif FROM commercial WHERE SSAL = ?");
            $stmt->execute([$code]);
            $current = $stmt->fetch();
            
            if ($current) {
                $new_actif = $current['actif'] == 1 ? 0 : 1;
                
                $update = $pdo->prepare("UPDATE commercial SET actif = ? WHERE SSAL = ?");
                $update->execute([$new_actif, $code]);
                
                $response['success'] = true;
                $response['message'] = $new_actif ? 'Commercial activé' : 'Commercial désactivé';
            } else {
                $response['message'] = 'Commercial non trouvé';
            }
        } elseif ($action === 'supprimer') {
    $code = cleanInput($_POST['code']);
    
    $check_clients = $pdo->prepare("SELECT COUNT(*) FROM client WHERE CSAL = ?");
    $check_clients->execute([$code]);
    $nb_clients = $check_clients->fetchColumn();
    
    if ($nb_clients > 0) {
        $response['message'] = 'Impossible de supprimer ce commercial : il a ' . $nb_clients . ' client(s) assigné(s)';
    } else {
        $check_commandes = $pdo->prepare("SELECT COUNT(*) FROM commande_entete WHERE HSAL = ?");
        $check_commandes->execute([$code]);
        $nb_commandes = $check_commandes->fetchColumn();
        
        if ($nb_commandes > 0) {
            $response['message'] = 'Impossible de supprimer ce commercial : il a ' . $nb_commandes . ' commande(s)';
        } else {
            $stmt = $pdo->prepare("DELETE FROM commercial WHERE SSAL = ?");
            $stmt->execute([$code]);
            
            $response['success'] = true;
            $response['message'] = 'Commercial supprimé avec succès!';
        }
    }
}
    } catch (Exception $e) {
        $response['message'] = 'Erreur: ' . $e->getMessage();
    }
    
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    } else {
        setFlashMessage($response['success'] ? 'success' : 'danger', $response['message']);
        header("Location: commerciaux.php");
        exit();
    }
}

header("Location: commerciaux.php");
exit();
?>