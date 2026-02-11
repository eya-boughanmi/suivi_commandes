<?php
require_once '../includes/config.php';

// Vérifier que l'utilisateur est bien un client
if ($_SESSION['user_role'] !== 'client' || !isset($_SESSION['code_client'])) {
    header("Location: ../index.php");
    exit();
}

$pdo = getPDO();
$code_client = $_SESSION['code_client'];

// Filtres
$search = isset($_GET['search']) ? cleanInput($_GET['search']) : '';
$statut = isset($_GET['statut']) ? cleanInput($_GET['statut']) : '';
$date_debut = isset($_GET['date_debut']) ? cleanInput($_GET['date_debut']) : '';
$date_fin = isset($_GET['date_fin']) ? cleanInput($_GET['date_fin']) : '';

// Récupérer les valeurs des filtres
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$statut = isset($_GET['statut']) ? trim($_GET['statut']) : '';
$client = isset($_GET['client']) ? trim($_GET['client']) : '';
$date_debut = isset($_GET['date_debut']) ? trim($_GET['date_debut']) : '';
$date_fin = isset($_GET['date_fin']) ? trim($_GET['date_fin']) : '';

// Construire les conditions
$where = ["ce.HCUST = :code_client"];
$params = [':code_client' => $code_client];

if ($search) {
    $where[] = "(ce.HORD LIKE :search_cmd OR ce.HNAME LIKE :search_name)";
    $params[':search_cmd'] = "%$search%";
    $params[':search_name'] = "%$search%";
}

if ($statut && $statut != 'all') {
    $where[] = "ce.statut = :statut_cmd";
    $params[':statut_cmd'] = $statut;
}

if ($client && $client != 'all') {
    $where[] = "ce.HCUST = :client_code";
    $params[':client_code'] = $client;
}

if ($date_debut) {
    $where[] = "DATE(ce.HEDTE) >= :date_start";
    $params[':date_start'] = $date_debut;
}

if ($date_fin) {
    $where[] = "DATE(ce.HEDTE) <= :date_end";
    $params[':date_end'] = $date_fin;
}

// Requête principale
$sql = "SELECT ce.*, 
               (SELECT SUM(qte_commande) FROM commande_detail cd WHERE cd.HORD = ce.HORD) AS total_pieces
        FROM commande_entete ce
        WHERE " . implode(" AND ", $where) . "
        ORDER BY ce.HEDTE DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$commandes = $stmt->fetchAll();

// Requête pour total
$sql_count = "SELECT COUNT(*) as total
              FROM commande_entete ce
              WHERE " . implode(" AND ", $where);
$stmt_count = $pdo->prepare($sql_count);
$stmt_count->execute($params);
$total_items = $stmt_count->fetchColumn();

// Statistiques
$stats = [
    'total' => count($commandes),
    'en_attente' => array_filter($commandes, fn($c) => $c['statut'] === 'En attente'),
    'en_production' => array_filter($commandes, fn($c) => $c['statut'] === 'En production'),
    'terminee' => array_filter($commandes, fn($c) => $c['statut'] === 'Terminée'),
    'livree' => array_filter($commandes, fn($c) => $c['statut'] === 'Livrée')
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Commandes - Espace Client</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        /* Reprendre les mêmes styles que index.php */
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
        .filter-card {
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
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            border-left: 4px solid;
            text-align: center;
        }
        .stat-card.total { border-left-color: #007bff; }
        .stat-card.attente { border-left-color: #ffc107; }
        .stat-card.production { border-left-color: #0dcaf0; }
        .stat-card.terminee { border-left-color: #28a745; }
        .stat-card.livree { border-left-color: #6f42c1; }
        .stat-value {
            font-size: 20px;
            font-weight: bold;
            margin: 5px 0;
        }
    </style>
</head>
<body>
    <!-- Sidebar (identique à index.php) -->
    <div class="sidebar">
        <div class="p-3 text-white">

    <!-- PROFILE ROW -->
    <div class="d-flex align-items-center">

        <!-- PHOTO -->
        <div class="me-3 rounded-circle bg-info text-white
                    d-flex align-items-center justify-content-center"
             style="width:45px; height:45px;">
            <i class="bi bi-person-fill fs-4"></i>
        </div>

        <!-- NAME + ROLE -->
        <div>
            <h5 class="mb-0">
                <?php echo htmlspecialchars($_SESSION['user_prenom'] . ' ' . $_SESSION['user_nom']); ?>
            </h5>
            <small class="text-muted">Client</small>
        </div>

    </div>

    <hr class="mt-2 mb-2">

    

</div>
        
        <a href="index.php">
            <i class="bi bi-speedometer2 me-2"></i> Dashboard
        </a>
        <a href="commandes.php" class="active">
            <i class="bi bi-clipboard-data me-2"></i> Mes Commandes
        </a>
        <a href="suivi_commande.php">
            <i class="bi bi-table me-2"></i> Suivi Commandes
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
            <i class="bi bi-clipboard-data text-warning me-2"></i>
            Mes Commandes
        </h2>
        
        <!-- Filtres -->
        <div class="filter-card">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Recherche</label>
                    <input type="text" name="search" class="form-control" 
                           placeholder="N° commande ou nom..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Statut</label>
                    <select name="statut" class="form-select">
                        <option value="all" <?php echo $statut == 'all' || !$statut ? 'selected' : ''; ?>>Tous</option>
                        <option value="En attente" <?php echo $statut == 'En attente' ? 'selected' : ''; ?>>En attente</option>
                        <option value="En production" <?php echo $statut == 'En production' ? 'selected' : ''; ?>>En production</option>
                        <option value="Terminée" <?php echo $statut == 'Terminée' ? 'selected' : ''; ?>>Terminée</option>
                        <option value="Livrée" <?php echo $statut == 'Livrée' ? 'selected' : ''; ?>>Livrée</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <div class="row">
                        <div class="col-6">
                            <label class="form-label">Date début</label>
                            <input type="date" name="date_debut" class="form-control" value="<?php echo htmlspecialchars($date_debut); ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Date fin</label>
                            <input type="date" name="date_fin" class="form-control" value="<?php echo htmlspecialchars($date_fin); ?>">
                        </div>
                    </div>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-funnel"></i> Filtrer
                    </button>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <a href="commandes.php" class="btn btn-outline-secondary w-100">Réinitialiser</a>
                </div>
            </form>
        </div>
        
        <!-- Statistiques -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="stat-card total">
                    <div class="stat-value"><?php echo $stats['total']; ?></div>
                    <div class="text-muted">Total commandes</div>
                </div>
            </div>
            <div class="col-md-2 mb-3">
                <div class="stat-card attente">
                    <div class="stat-value"><?php echo count($stats['en_attente']); ?></div>
                    <div class="text-muted">En attente</div>
                </div>
            </div>
            <div class="col-md-2 mb-3">
                <div class="stat-card production">
                    <div class="stat-value"><?php echo count($stats['en_production']); ?></div>
                    <div class="text-muted">En production</div>
                </div>
            </div>
            <div class="col-md-2 mb-3">
                <div class="stat-card terminee">
                    <div class="stat-value"><?php echo count($stats['terminee']); ?></div>
                    <div class="text-muted">Terminées</div>
                </div>
            </div>
            <div class="col-md-2 mb-3">
                <div class="stat-card livree">
                    <div class="stat-value"><?php echo count($stats['livree']); ?></div>
                    <div class="text-muted">Livrées</div>
                </div>
            </div>
        </div>
        
        <!-- Tableau des commandes -->
        <div class="table-container">
            <?php if (empty($commandes)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-clipboard-x display-1 text-muted mb-3"></i>
                    <h4>Aucune commande trouvée</h4>
                    <p class="text-muted">Aucune commande ne correspond à vos critères de recherche.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>N° Commande</th>
                                <th>Nom</th>
                                <th>Date</th>
                                <th>Livraison</th>
                                <th>Pièces</th>
                                <th>Montant</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($commandes as $cmd): ?>
                            <tr>
                                <td>
                                    <strong class="d-block"><?php echo htmlspecialchars($cmd['HORD']); ?></strong>
                                    <small class="text-muted"><?php echo htmlspecialchars($cmd['HCPO'] ?: '-'); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($cmd['HNAME']); ?></td>
                                <td><?php echo formatDate($cmd['HEDTE']); ?></td>
                                <td><?php echo formatDate($cmd['HSDTE']); ?></td>
                                <td><span class="badge bg-dark"><?php echo $cmd['total_pieces'] ?: 0; ?> pièces</span></td>
                                <td><strong><?php echo number_format($cmd['HDTOT'], 0, ',', ' '); ?> DT</strong></td>
                                <td>
                                    <?php
                                    $class_statut = 'badge bg-warning';
                                    if ($cmd['statut'] === 'En production') $class_statut = 'badge bg-info';
                                    if ($cmd['statut'] === 'Terminée') $class_statut = 'badge bg-success';
                                    if ($cmd['statut'] === 'Livrée') $class_statut = 'badge bg-primary';
                                    ?>
                                    <span class="<?php echo $class_statut; ?>">
                                        <?php echo htmlspecialchars($cmd['statut']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="details_commande.php?id=<?php echo $cmd['HORD']; ?>" 
                                           class="btn btn-outline-primary" title="Détails">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="suivi_commande.php?commande=<?php echo $cmd['HORD']; ?>" 
                                           class="btn btn-outline-success" title="Suivi">
                                            <i class="bi bi-table"></i>
                                        </a>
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
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>