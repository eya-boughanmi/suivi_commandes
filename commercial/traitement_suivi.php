<?php
require_once '../includes/config.php';
checkRole('commercial');

$pdo = getPDO();
$code_commercial = $_SESSION['code_commercial'];


header("Location: suivi_commande.php");
exit();
?>