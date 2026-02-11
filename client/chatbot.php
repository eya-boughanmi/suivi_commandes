<?php
require_once '../includes/config.php';

$pdo = getPDO();
$code_client = $_SESSION['code_client'] ?? null;
$message = strtolower(trim($_POST['message'] ?? ''));
$response = "";

/* =========================
   A. NAVIGATION / SUIVI
=========================*/
if (
    strpos($message, 'suivi') !== false ||
    strpos($message, 'suivre') !== false ||
    strpos($message, 'voir mes commandes') !== false
) {
    $response = "📦 Pour suivre vos commandes, veuillez consulter la page <b>Suivi des commandes</b> depuis votre dashboard client.";
}

/* =========================
   B. NOMBRE DE COMMANDES
=========================*/
elseif (
    (strpos($message, 'combien') !== false || strpos($message, 'nombre') !== false) &&
    strpos($message, 'commande') !== false
) {
    if ($code_client) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM commande_entete WHERE HCUST = ?");
        $stmt->execute([$code_client]);
        $total = $stmt->fetchColumn();
        $response = "📊 Vous avez actuellement <b>$total</b> commande(s).";
    } else {
        $response = "⚠️ Veuillez vous connecter pour consulter vos commandes.";
    }
}

/* =========================
   C. LISTE DES COMMANDES
=========================*/
elseif (
    strpos($message, 'mes commandes') !== false ||
    strpos($message, 'liste commandes') !== false
) {
    if ($code_client) {
        $stmt = $pdo->prepare("
            SELECT HORD, statut, HEDTE 
            FROM commande_entete 
            WHERE HCUST = ?
            ORDER BY HEDTE DESC
            LIMIT 5
        ");
        $stmt->execute([$code_client]);
        $rows = $stmt->fetchAll();

        if ($rows) {
            $response = "📋 <b>Vos dernières commandes :</b><br>";
            foreach ($rows as $r) {
                $response .= "- Commande <b>{$r['HORD']}</b> | {$r['statut']} | ".date('d/m/Y', strtotime($r['HEDTE']))."<br>";
            }
        } else {
            $response = "Vous n'avez aucune commande pour le moment.";
        }
    }
}

/* =========================
   D. PRODUITS
=========================*/
elseif (
    strpos($message, 'produit') !== false ||
    strpos($message, 'porcelaine') !== false ||
    strpos($message, 'service') !== false
) {
    $response = "🫖 Nos produits en porcelaine incluent :<br>
    • Assiettes<br>
    • Tasses & mugs<br>
    • Articles décoratifs<br><br>
    👉 Découvrez plus sur notre site officiel :<br>
    <a href='https://www.tunisie-porcelaine.com' target='_blank'>www.tunisie-porcelaine.com</a>";
}

/* =========================
   E. SOCIÉTÉ
=========================*/
elseif (
    strpos($message, 'société') !== false ||
    strpos($message, 'entreprise') !== false ||
    strpos($message, 'tunisie porcelaine') !== false
) {
    $response = "🏭 <b>Tunisie Porcelaine</b> est spécialisée dans la fabrication et la commercialisation de produits en porcelaine de haute qualité.";
}

/* =========================
   F. AUTRE / INCONNU
=========================*/
else {
    $response = "😊 Merci pour votre message.<br>
    Je suis là pour vous aider concernant vos commandes, produits ou le suivi.<br>
    📞 Si besoin, n'hésitez pas à contacter notre service client.";
}

echo $response;
