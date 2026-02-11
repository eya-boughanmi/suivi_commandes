<?php
require_once '../includes/config.php';
checkRole('admin');

$pdo = getPDO();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_quantite'])) {
    $hord = cleanInput($_POST['hord']);
    $ligne = intval($_POST['ligne']);
    $colonne = cleanInput($_POST['colonne']);
    $valeur = intval($_POST['valeur']);

    $colonne_mapping = [
        'blanc_10' => 'qte_blanc_10',
        'dec_20' => 'qte_dec_20',
        'magasin_30' => 'qte_magasin_30',
        'decoration_135' => 'qte_decoration_135',
        'filet_65' => 'qte_filet_65',
        'lust_45' => 'qte_lust_45',
        'putois_40' => 'qte_putois_40',
        'four_70' => 'qte_four_70',
        'retirage_80' => 'qte_retirage_80',
        'emballage_85' => 'qte_emballage_85',
        'pal_90' => 'qte_pal_90'
    ];
    
    if (isset($colonne_mapping[$colonne])) {
        $colonne_db = $colonne_mapping[$colonne];
        
        $update_sql = "UPDATE commande_detail SET $colonne_db = :valeur 
                       WHERE HORD = :hord AND ligne = :ligne";
        $update_stmt = $pdo->prepare($update_sql);
        $update_stmt->execute([
            ':valeur' => $valeur,
            ':hord' => $hord,
            ':ligne' => $ligne
        ]);
        
        setFlashMessage('success', 'Quantité mise à jour avec succès!');
    }
}

$commande = $_POST['hord'] ?? '';
if ($commande) {
    header("Location: suivi_commande.php?commande=" . $commande);
}
else {
    header("Location: suivi_commande.php");
}
exit();
?>