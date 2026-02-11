<?php
require_once '../includes/config.php';
checkRole('admin');

$pdo = getPDO();

// Récupérer l'ID de la commande
$commande_id = isset($_GET['id']) ? cleanInput($_GET['id']) : '';
if (empty($commande_id)) {
    header("Location: commandes.php");
    exit();
}

// Récupérer les infos de la commande - CORRIGÉ
$stmt = $pdo->prepare("
    SELECT ce.*, cl.CNME, cl.type_client, com.SNAME as commercial_nom
    FROM commande_entete ce
    JOIN client cl ON ce.HCUST = cl.CCUST
    JOIN commercial com ON ce.HSAL = com.SSAL
    WHERE ce.HORD = ?
");

$stmt->execute([$commande_id]);
$commande = $stmt->fetch();

if (!$commande) {
    setFlashMessage('danger', 'Commande non trouvée!');
    header("Location: commandes.php");
    exit();
}

// Récupérer les lignes de la commande - CORRIGÉ
$stmt_lignes = $pdo->prepare("
    SELECT * FROM commande_detail 
    WHERE HORD = ? 
    ORDER BY ligne
");

$stmt_lignes->execute([$commande_id]);
$lignes = $stmt_lignes->fetchAll();

// Calculer les totaux
$total_pieces = array_sum(array_column($lignes, 'qte_commande'));
$total_montant = $commande['HDTOT'];

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails Commande - Administration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(
    180deg,
  #FFFFFF 0%,
  #FFFFFF 40%,
  #f9d4c3 60%,
  #e5bc9c 80%,
  #d4804f 100%);
            font-family: 'Segoe UI', sans-serif;
        }
        .sidebar {
            width: 250px;
            background: linear-gradient(180deg, #0f315e 0%, #081A30 100%);
            min-height: 100vh;
            position: fixed;
        }
        .sidebar a {
            color: #ecf0f1;
            padding: 14px 20px;
            display: block;
            text-decoration: none;
            border-left: 4px solid transparent;
            transition: all 0.3s;
        }
        .sidebar a:hover {
            background: #34495e;
            border-left-color: #3498db;
        }
        .sidebar a.active {
            background: #34495e;
            border-left-color: #3498db;
            color: #3498db;
        }
        .main-content {
            margin-left: 250px;
            padding: 25px;
            min-height: 100vh;
        }
        .info-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }
        .table-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.08);
            overflow-x: auto;
        }
        .statut-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
        }
        .statut-attente { background: #ffc107; color: #000; }
        .statut-production { background: #0dcaf0; color: #000; }
        .statut-terminee { background: #198754; color: #fff; }
        .statut-livree { background: #6f42c1; color: #fff; }
        .montant {
            font-size: 24px;
            font-weight: bold;
            color: #28a745;
        }
        
        /* Styles pour l'impression */
        @media print {
            .sidebar, .btn-actions, .no-print {
                display: none !important;
            }
            .main-content {
                margin-left: 0 !important;
                padding: 0 !important;
            }
            .info-card, .table-container {
                box-shadow: none !important;
                border: 1px solid #dee2e6 !important;
            }
            body {
                background: white !important;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="p-3 text-white">

    <!-- PROFILE ADMIN -->
    <div class="d-flex align-items-center">

        <!-- PHOTO -->
        <div class="me-3 rounded-circle bg-danger text-white
                    d-flex align-items-center justify-content-center"
             style="width:45px; height:45px;">
            <i class="bi bi-shield-lock-fill fs-4"></i>
        </div>

        <!-- NAME + ROLE -->
        <div>
            <h5 class="mb-0">
                <?php echo htmlspecialchars($_SESSION['user_prenom'] . ' ' . $_SESSION['user_nom']); ?>
            </h5>
            <small class="text-muted">Administrateur</small>
        </div>

    </div>

    <hr class="mt-2 mb-2">

    <small>
        <strong>Rôle:</strong> Accès total
    </small>

</div>
        
        <a href="index.php">
            <i class="bi bi-speedometer2 me-2"></i> Dashboard
        </a>
        <a href="commerciaux.php">
            <i class="bi bi-people me-2"></i> Commerciaux
        </a>
        <a href="clients.php">
            <i class="bi bi-person-badge me-2"></i> Clients
        </a>
        <a href="commandes.php">
            <i class="bi bi-clipboard-data me-2"></i> Commandes
        </a>
        <a href="suivi_commande.php">
            <i class="bi bi-table me-2"></i> Suivi Commande
        </a>
        
        <div class="mt-4">
            <a href="../logout.php" class="text-danger">
                <i class="bi bi-box-arrow-right me-2"></i> Déconnexion
            </a>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <h2 class="mb-4">
            <i class="bi bi-eye text-info me-2"></i>
            Détails de la Commande
        </h2>
        
        <?php if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show">
                <?php echo htmlspecialchars($flash['message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- Informations de la commande -->
        <div class="info-card">
            <div class="row">
                <div class="col-md-6">
                    <h4>Commande: <strong><?php echo htmlspecialchars($commande['HORD']); ?></strong></h4>
                    <p class="mb-2"><strong>Nom:</strong> <?php echo htmlspecialchars($commande['HNAME']); ?></p>
                    <p class="mb-2"><strong>Client:</strong> <?php echo htmlspecialchars($commande['CNME']); ?> 
                        <span class="badge bg-secondary"><?php echo htmlspecialchars($commande['type_client']); ?></span>
                    </p>
                    <p class="mb-2"><strong>Commercial:</strong> <?php echo htmlspecialchars($commande['commercial_nom']); ?></p>
                    <p class="mb-2"><strong>Référence:</strong> <?php echo htmlspecialchars($commande['HCPO'] ?: '-'); ?></p>
                </div>
                <div class="col-md-6">
                    <div class="text-end">
                        <p class="mb-2"><strong>Date commande:</strong> <?php echo formatDate($commande['HEDTE']); ?></p>
                        <p class="mb-2"><strong>Date livraison prévue:</strong> <?php echo formatDate($commande['HSDTE']); ?></p>
                        <p class="mb-2"><strong>Nombre de lignes:</strong> <?php echo $commande['HLINS']; ?></p>
                        <p class="mb-2"><strong>Nombre de pièces:</strong> <?php echo $commande['HPTOT']; ?></p>
                        <p class="mb-2">
                            <strong>Statut:</strong> 
                            <?php
                            $class_statut = 'statut-attente';
                            if ($commande['statut'] === 'En production') $class_statut = 'statut-production';
                            if ($commande['statut'] === 'Terminée') $class_statut = 'statut-terminee';
                            if ($commande['statut'] === 'Livrée') $class_statut = 'statut-livree';
                            ?>
                            <span class="statut-badge <?php echo $class_statut; ?>">
                                <?php echo htmlspecialchars($commande['statut']); ?>
                            </span>
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="row mt-4">
                <div class="col-md-4 text-center">
                    <div class="border rounded p-3">
                        <h6>Montant Total</h6>
                        <div class="montant"><?php echo number_format($commande['HDTOT'], 0, ',', ' '); ?> DT</div>
                    </div>
                </div>
                <div class="col-md-4 text-center">
                    <div class="border rounded p-3">
                        <h6>Total Pièces</h6>
                        <div class="montant"><?php echo $total_pieces; ?></div>
                    </div>
                </div>
                <div class="col-md-4 text-center">
                    <div class="border rounded p-3">
                        <h6>Taxes</h6>
                        <div class="montant"><?php echo number_format($commande['CHTAXA'], 0, ',', ' '); ?> DT</div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Boutons d'action -->
        <div class="d-flex justify-content-between mb-4 no-print">
            <div class="btn-actions">
                <a href="commandes.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Retour aux commandes
                </a>
                <a href="suivi_commande.php?commande=<?php echo $commande_id; ?>" class="btn btn-success ms-2">
                    <i class="bi bi-table me-1"></i> Voir le suivi
                </a>
            </div>
            <div class="btn-actions">
                <button type="button" class="btn btn-primary" onclick="window.print()">
                    <i class="bi bi-printer me-1"></i> Imprimer
                </button>
            </div>
        </div>
        
        <!-- Tableau des lignes de commande -->
        <div class="table-container">
            <h5 class="mb-3">Articles de la commande</h5>
            
            <?php if (empty($lignes)): ?>
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    Aucun article trouvé pour cette commande.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Ligne</th>
                                <th>Code Article</th>
                                <th>Désignation</th>
                                <th>Gamme</th>
                                <th>Qté Commandée</th>
                                <th>Qté Livrée</th>
                                <th>Prix Unitaire</th>
                                <th>Total Ligne</th>
                                <th>Avancement</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total_lignes = 0;
                            $total_qte_commande = 0;
                            $total_qte_livree = 0;
                            
                            foreach ($lignes as $ligne): 
                                $total_ligne = $ligne['qte_commande'] * ($ligne['prix'] ?: 0);
                                $total_lignes += $total_ligne;
                                $total_qte_commande += $ligne['qte_commande'];
                                $total_qte_livree += $ligne['qte_livree'];
                                
                                $pourcentage_livraison = $ligne['qte_commande'] > 0 ? 
                                    round(($ligne['qte_livree'] / $ligne['qte_commande']) * 100) : 0;
                            ?>
                            <tr>
                                <td><?php echo $ligne['ligne']; ?></td>
                                <td><code><?php echo htmlspecialchars($ligne['code_article']); ?></code></td>
                                <td><?php echo htmlspecialchars($ligne['designation']); ?></td>
                                <td><span class="badge bg-secondary"><?php echo htmlspecialchars($ligne['gamme']); ?></span></td>
                                <td><?php echo $ligne['qte_commande']; ?></td>
                                <td>
                                    <?php if ($ligne['qte_livree'] > 0): ?>
                                        <span class="badge bg-success"><?php echo $ligne['qte_livree']; ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">0</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo number_format($ligne['prix'], 0, ',', ' '); ?> DT</td>
                                <td><strong><?php echo number_format($total_ligne, 0, ',', ' '); ?> DT</strong></td>
                                <td>
                                    <div class="progress" style="height: 10px;">
                                        <div class="progress-bar bg-<?php echo $pourcentage_livraison == 100 ? 'success' : 'info'; ?>" 
                                             role="progressbar" style="width: <?php echo $pourcentage_livraison; ?>%">
                                        </div>
                                    </div>
                                    <small><?php echo $pourcentage_livraison; ?>%</small>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            
                            <!-- Ligne des totaux -->
                            <tr class="table-light">
                                <td colspan="4" class="text-end"><strong>TOTAUX</strong></td>
                                <td><strong><?php echo $total_qte_commande; ?></strong></td>
                                <td><strong><?php echo $total_qte_livree; ?></strong></td>
                                <td><strong><?php echo count($lignes); ?> articles</strong></td>
                                <td><strong class="text-success"><?php echo number_format($total_lignes, 0, ',', ' '); ?> DT</strong></td>
                                <td>
                                    <?php 
                                    $total_pourcentage = $total_qte_commande > 0 ? 
                                        round(($total_qte_livree / $total_qte_commande) * 100) : 0;
                                    ?>
                                    <div class="progress" style="height: 12px;">
                                        <div class="progress-bar bg-<?php echo $total_pourcentage == 100 ? 'success' : 'primary'; ?>" 
                                             role="progressbar" style="width: <?php echo $total_pourcentage; ?>%">
                                        </div>
                                    </div>
                                    <strong><?php echo $total_pourcentage; ?>%</strong>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        
        // Fonction d'impression améliorée
        function printPage() {
            window.print();
        }
        
        // Auto-remplissage des dates si vides
        document.addEventListener('DOMContentLoaded', function() {
            const dateCommande = document.querySelector('input[name="date_commande"]');
            const dateLivraison = document.querySelector('input[name="date_livraison"]');
            
            if (!dateCommande.value) {
                dateCommande.value = new Date().toISOString().split('T')[0];
            }
            
            if (!dateLivraison.value) {
                const today = new Date();
                today.setDate(today.getDate() + 30); // +30 jours par défaut
                dateLivraison.value = today.toISOString().split('T')[0];
            }
        });
    </script>
</body>
</html>