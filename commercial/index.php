<?php
require_once '../includes/config.php';
checkRole('commercial');

$pdo = getPDO();
$code_commercial = $_SESSION['code_commercial'];

// Statistiques
$stmt_clients = $pdo->prepare("SELECT COUNT(*) FROM client WHERE CSAL = ? AND actif = 1");
$stmt_clients->execute([$code_commercial]);
$nb_clients = $stmt_clients->fetchColumn();

$stmt_en_cours = $pdo->prepare("SELECT COUNT(*) FROM commande_entete ce 
                                JOIN client c ON ce.HCUST = c.CCUST 
                                WHERE c.CSAL = ? AND ce.statut IN ('En attente', 'En production')");
$stmt_en_cours->execute([$code_commercial]);
$commandes_en_cours = $stmt_en_cours->fetchColumn();

$stmt_terminees = $pdo->prepare("SELECT COUNT(*) FROM commande_entete ce 
                                 JOIN client c ON ce.HCUST = c.CCUST 
                                 WHERE c.CSAL = ? AND ce.statut = 'Terminée'");
$stmt_terminees->execute([$code_commercial]);
$commandes_terminees = $stmt_terminees->fetchColumn();

$stats = [
    'clients' => $nb_clients,
    'commandes_en_cours' => $commandes_en_cours,
    'commandes_terminees' => $commandes_terminees
];

// Dernières commandes
$stmt_commandes = $pdo->prepare("
    SELECT ce.HORD, ce.HNAME, cl.CNME, ce.statut, ce.HEDTE,
           (SELECT SUM(qte_commande) FROM commande_detail cd WHERE cd.HORD = ce.HORD) as total_pieces
    FROM commande_entete ce
    JOIN client cl ON ce.HCUST = cl.CCUST
    WHERE cl.CSAL = ?
    ORDER BY ce.HEDTE DESC 
    LIMIT 5
");
$stmt_commandes->execute([$code_commercial]);
$commandes_recentes = $stmt_commandes->fetchAll();

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Commercial</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        body { background: linear-gradient(
    180deg,
  #FFFFFF 0%,
  #FFFFFF 40%,
  #f9d4c3 60%,
  #e5bc9c 80%,
  #d4804f 100%
  ); font-family: 'Segoe UI', sans-serif; }
        .sidebar {
            width: 250px; background: linear-gradient(180deg, #0f315e 0%, #081A30 100%); min-height: 100vh; position: fixed;
        }
        .sidebar a {
            color: #ecf0f1; padding: 14px 20px; display: block; text-decoration: none;
            border-left: 4px solid transparent; transition: all 0.3s;
        }
        .sidebar a:hover { background: #34495e; border-left-color: #3498db; }
        .sidebar a.active { background: #34495e; border-left-color: #3498db; color: #3498db; }
        .main-content { margin-left: 250px; padding: 25px; min-height: 100vh;}
        .stat-card {
            background: white; border-radius: 10px; padding: 20px; box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            border-left: 5px solid; transition: transform 0.3s;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-card.clients { border-left-color: #3498db; }
        .stat-card.en_cours { border-left-color: #f39c12; }
        .stat-card.terminee { border-left-color: #2ecc71; }
        .stat-value { font-size: 32px; font-weight: 700; margin: 10px 0; }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="p-3 text-white">

    <!-- PROFILE COMMERCIAL -->
    <div class="d-flex align-items-center">

        <!-- PHOTO -->
        <div class="me-3 rounded-circle bg-success text-white
                    d-flex align-items-center justify-content-center"
             style="width:45px; height:45px;">
            <i class="bi bi-briefcase-fill fs-4"></i>
        </div>

        <!-- NAME + ROLE -->
        <div>
            <h5 class="mb-0">
                <?php echo htmlspecialchars($_SESSION['user_prenom'] . ' ' . $_SESSION['user_nom']); ?>
            </h5>
            <small class="text-muted">Commercial</small>
        </div>

    </div>

    <hr class="mt-2 mb-2">

    <small>
        <strong>Code:</strong> <?php echo htmlspecialchars($code_commercial); ?>
    </small>

</div>

        <a href="index.php" class="active"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
        <a href="clients.php"><i class="bi bi-person-badge me-2"></i> Mes Clients</a>
        <a href="commandes.php"><i class="bi bi-clipboard-data me-2"></i> Mes Commandes</a>
        <a href="suivi_commande.php">
            <i class="bi bi-table me-2"></i> Suivi Commande
        </a>
        <a href="../logout.php" class="text-danger"><i class="bi bi-box-arrow-right me-2"></i> Déconnexion</a>
        
    </div>
    
    <div class="main-content">
        <div class="d-flex align-items-center justify-content-between mb-4">

    <!-- TITLE -->
    <h2 class="mb-0">
        <i class="bi bi-speedometer2 text-primary me-2"></i>
        Tableau de Bord
    </h2>

    <!-- IMAGE RIGHT -->
    <img 
        src="../images/ts.png"
        alt="Dashboard illustration"
        class="img-fluid"
        style="max-height:40px ;"
    >

</div>
        <?php if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show">
                <?php echo htmlspecialchars($flash['message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="stat-card clients">
                    <div class="d-flex align-items-center">
                        <div class="me-3"><i class="bi bi-people text-primary" style="font-size: 28px;"></i></div>
                        <div><div class="stat-value"><?php echo $stats['clients']; ?></div><div class="text-muted">Clients assignés</div></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stat-card en_cours">
                    <div class="d-flex align-items-center">
                        <div class="me-3"><i class="bi bi-clock-history text-warning" style="font-size: 28px;"></i></div>
                        <div><div class="stat-value"><?php echo $stats['commandes_en_cours']; ?></div><div class="text-muted">Commandes en cours</div></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stat-card terminee">
                    <div class="d-flex align-items-center">
                        <div class="me-3"><i class="bi bi-check-circle text-success" style="font-size: 28px;"></i></div>
                        <div><div class="stat-value"><?php echo $stats['commandes_terminees']; ?></div><div class="text-muted">Commandes terminées</div></div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Dernières Commandes</h5>
                <a href="commandes.php" class="btn btn-sm btn-primary"><i class="bi bi-list-ul me-1"></i> Voir toutes</a>
            </div>
            <div class="card-body">
                <?php if (empty($commandes_recentes)): ?>
                    <p class="text-muted text-center py-4">Aucune commande</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead><tr><th>Commande</th><th>Client</th><th>Date</th><th>Pièces</th><th>Statut</th><th>Actions</th></tr></thead>
                            <tbody>
                                <?php foreach ($commandes_recentes as $cmd): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($cmd['HORD']); ?></strong><br><small class="text-muted"><?php echo htmlspecialchars($cmd['HNAME']); ?></small></td>
                                    <td><?php echo htmlspecialchars($cmd['CNME']); ?></td>
                                    <td><?php echo formatDate($cmd['HEDTE']); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo $cmd['total_pieces'] ?: 0; ?> pièces</span></td>
                                    <td>
                                        <?php $badge_class = $cmd['statut'] == 'En attente' ? 'bg-warning' : ($cmd['statut'] == 'En production' ? 'bg-info' : ($cmd['statut'] == 'Terminée' ? 'bg-success' : 'bg-primary')); ?>
                                        <span class="badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars($cmd['statut']); ?></span>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="details_commande.php?id=<?php echo $cmd['HORD']; ?>" class="btn btn-outline-primary" title="Détails"><i class="bi bi-eye"></i></a>
                                            <a href="suivi_commande.php?commande=<?php echo $cmd['HORD']; ?>" class="btn btn-outline-success" title="Suivi"><i class="bi bi-table"></i></a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>