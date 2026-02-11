<?php
require_once '../includes/config.php';
require_once '../includes/pagination.php'; // AJOUTER CETTE LIGNE
checkRole('commercial');

$pdo = getPDO();
$code_commercial = $_SESSION['code_commercial'];

// Recherche et filtres
$search = isset($_GET['search']) ? cleanInput($_GET['search']) : '';
$statut = isset($_GET['statut']) ? cleanInput($_GET['statut']) : '';
$client = isset($_GET['client']) ? cleanInput($_GET['client']) : '';
$date_debut = isset($_GET['date_debut']) ? cleanInput($_GET['date_debut']) : '';
$date_fin = isset($_GET['date_fin']) ? cleanInput($_GET['date_fin']) : '';

// PAGINATION - AJOUTER CES VARIABLES
$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = isset($_GET['per_page']) ? intval($_GET['per_page']) : 15;

// Construire les conditions avec filtre par défaut du commercial
$where = array("ce.HSAL = :code_commercial");
$params = array(':code_commercial' => $code_commercial);

if ($search) {
    $where[] = "(ce.HORD LIKE :search_cmd OR ce.HNAME LIKE :search_name OR cl.CNME LIKE :search_client)";
    $params[':search_cmd'] = "%$search%";
    $params[':search_name'] = "%$search%";
    $params[':search_client'] = "%$search%";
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

// REQUÊTE POUR LE TOTAL (sans LIMIT) - AJOUTER
$sql_count = "SELECT COUNT(*) as total
        FROM commande_entete ce
        JOIN client cl ON ce.HCUST = cl.CCUST
        WHERE " . implode(" AND ", $where);
$stmt_count = $pdo->prepare($sql_count);
$stmt_count->execute($params);
$total_items = $stmt_count->fetchColumn();

// CONFIGURER LA PAGINATION - AJOUTER
$filters = $_GET;
$filters['page'] = '';
$pagination = getPaginationData($total_items, $current_page, $per_page, 
    buildPaginationUrl($filters));

// Construire la requête SQL
$sql = "SELECT ce.*, cl.CNME, com.SNAME as commercial_nom,
               (SELECT SUM(qte_commande) FROM commande_detail cd WHERE cd.HORD = ce.HORD) as total_pieces
        FROM commande_entete ce
        JOIN client cl ON ce.HCUST = cl.CCUST
        JOIN commercial com ON ce.HSAL = com.SSAL
        WHERE " . implode(" AND ", $where) . "
        ORDER BY ce.HEDTE DESC";

// AJOUTER LIMIT POUR PAGINATION
$sql .= " LIMIT :offset, :limit";

// Récupérer SES clients pour le formulaire d'ajout
$clients_liste = $pdo->prepare("SELECT CCUST, CNME FROM client WHERE CSAL = ? AND actif = 1 ORDER BY CNME");
$clients_liste->execute([$code_commercial]);
$clients = $clients_liste->fetchAll();

// Récupérer aussi la liste pour les filtres
$clients_filtre = $pdo->prepare("
    SELECT DISTINCT c.CCUST, c.CNME 
    FROM client c
    JOIN commande_entete ce ON c.CCUST = ce.HCUST
    WHERE ce.HSAL = ? AND c.actif = 1
    ORDER BY c.CNME
");
$clients_filtre->execute([$code_commercial]);
$clients_filtre_liste = $clients_filtre->fetchAll();

$stmt = $pdo->prepare($sql);

// Binder les paramètres
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
$stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);

$stmt->execute();
$commandes = $stmt->fetchAll();

// Statistiques pour le commercial
$stats = array(
    'total' => $total_items,
    'en_attente' => 0,
    'en_production' => 0,
    'terminee' => 0,
    'livree' => 0,
    'total_montant' => 0
);

foreach ($commandes as $cmd) {
    switch($cmd['statut']) {
        case 'En attente': $stats['en_attente']++; break;
        case 'En production': $stats['en_production']++; break;
        case 'Terminée': $stats['terminee']++; break;
        case 'Livrée': $stats['livree']++; break;
    }
    $stats['total_montant'] += $cmd['HDTOT'] ?? 0;
}

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Commandes - Espace Commercial</title>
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
        .filter-card { 
            background: white; border-radius: 10px; padding: 20px; 
            margin-bottom: 20px; box-shadow: 0 3px 10px rgba(0,0,0,0.08); 
        }
        .table-container { 
            background: white; border-radius: 10px; padding: 20px; 
            box-shadow: 0 3px 15px rgba(0,0,0,0.08); overflow-x: auto; 
        }
        /* STYLES PAGINATION - AJOUTER */
        .pagination-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
            padding: 15px 0;
            border-top: 1px solid #e9ecef;
        }
        .pagination-top {
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e9ecef;
        }
        .page-item.active .page-link {
            background-color: #007bff;
            border-color: #007bff;
            color: white;
        }
        .page-link {
            color: #007bff;
            border-radius: 5px;
            margin: 0 2px;
        }
        .page-link:hover {
            background-color: #e9ecef;
            color: #0056b3;
        }
        .select-per-page {
            width: auto;
            display: inline-block;
        }
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            border-left: 4px solid;
            text-align: center;
            height: 100%;
        }
        .stat-card.total { border-left-color: #007bff; }
        .stat-card.attente { border-left-color: #ffc107; }
        .stat-card.production { border-left-color: #0dcaf0; }
        .stat-card.termine { border-left-color: #28a745; }
        .stat-card.ca { border-left-color: #6f42c1; }
        .stat-value {
            font-size: 18px;
            font-weight: bold;
            margin: 5px 0;
        }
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
        <a href="index.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
        <a href="clients.php"><i class="bi bi-person-badge me-2"></i> Mes Clients</a>
        <a href="commandes.php" class="active"><i class="bi bi-clipboard-data me-2"></i> Mes Commandes</a>
        <a href="suivi_commande.php"><i class="bi bi-table me-2"></i> Suivi Commande</a>
        <a href="../logout.php" class="text-danger"><i class="bi bi-box-arrow-right me-2"></i> Déconnexion</a>
    </div>
    
    <div class="main-content">
        <h2 class="mb-4"><i class="bi bi-clipboard-data text-warning me-2"></i> Mes Commandes</h2>
        
        <?php if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show">
                <?php echo htmlspecialchars($flash['message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- Statistiques -->
        <div class="row mb-4">
            <div class="col-md-2 mb-3">
                <div class="stat-card total">
                    <div class="stat-value"><?php echo $stats['total']; ?></div>
                    <div class="text-muted">Total</div>
                </div>
            </div>
            <div class="col-md-2 mb-3">
                <div class="stat-card attente">
                    <div class="stat-value"><?php echo $stats['en_attente']; ?></div>
                    <div class="text-muted">En attente</div>
                </div>
            </div>
            <div class="col-md-2 mb-3">
                <div class="stat-card production">
                    <div class="stat-value"><?php echo $stats['en_production']; ?></div>
                    <div class="text-muted">Production</div>
                </div>
            </div>
            <div class="col-md-2 mb-3">
                <div class="stat-card termine">
                    <div class="stat-value"><?php echo $stats['terminee']; ?></div>
                    <div class="text-muted">Terminées</div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="stat-card ca">
                    <div class="stat-value"><?php echo number_format($stats['total_montant'], 0, ',', ' '); ?> DT</div>
                    <div class="text-muted">Chiffre d'affaires</div>
                </div>
            </div>
        </div>
        
        <!-- Filtres -->
        <div class="filter-card">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Recherche</label>
                    <input type="text" name="search" class="form-control" 
                           placeholder="N° commande, nom, client..." 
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
                <div class="col-md-2">
                    <label class="form-label">Client</label>
                    <select name="client" class="form-select">
                        <option value="all" <?php echo $client == 'all' || !$client ? 'selected' : ''; ?>>Tous</option>
                        <?php foreach ($clients_filtre_liste as $cli): ?>
                        <option value="<?php echo htmlspecialchars($cli['CCUST']); ?>" 
                            <?php echo $client == $cli['CCUST'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cli['CNME']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Afficher</label>
                    <select name="per_page" class="form-select select-per-page" onchange="this.form.submit()">
                        <option value="10" <?php echo $per_page == 10 ? 'selected' : ''; ?>>10</option>
                        <option value="15" <?php echo $per_page == 15 ? 'selected' : ''; ?>>15</option>
                        <option value="20" <?php echo $per_page == 20 ? 'selected' : ''; ?>>20</option>
                        <option value="30" <?php echo $per_page == 30 ? 'selected' : ''; ?>>30</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2 w-100">
                        <i class="bi bi-funnel"></i> Filtrer
                    </button>
                    <a href="commandes.php" class="btn btn-outline-secondary w-100">
                        <i class="bi bi-x-circle"></i> Réinit
                    </a>
                </div>
            </form>
            
            <div class="row mt-3">
                <div class="col-md-6">
                    <label class="form-label">Dates</label>
                    <div class="row">
                        <div class="col-md-6">
                            <input type="date" name="date_debut" class="form-control" 
                                   value="<?php echo htmlspecialchars($date_debut); ?>" 
                                   onchange="this.form.submit()">
                        </div>
                        <div class="col-md-6">
                            <input type="date" name="date_fin" class="form-control" 
                                   value="<?php echo htmlspecialchars($date_fin); ?>"
                                   onchange="this.form.submit()">
                        </div>
                    </div>
                </div>
                <div class="col-md-6 d-flex align-items-end justify-content-end">
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalAjouterCommande">
                        <i class="bi bi-plus-circle me-1"></i> Nouvelle commande
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Tableau des commandes -->
        <div class="table-container">
            <!-- Pagination en haut - AJOUTER -->
            <div class="pagination-top">
                <?php echo displayPaginationInfo($pagination); ?>
            </div>
            
            <?php if (empty($commandes)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-clipboard-x display-1 text-muted mb-3"></i>
                    <h4>Aucune commande trouvée</h4>
                    <p class="text-muted">Aucune commande ne correspond à vos critères de recherche.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover table-striped">
                        <thead class="table-light">
                            <tr>
                                <th>N° Commande</th>
                                <th>Client</th>
                                <th>Date</th>
                                <th>Pièces</th>
                                <th>Montant</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($commandes as $cmd): ?>
                            <?php
                            // Formater les dates
                            $date_commande = $cmd['HEDTE'] ? date('d/m/Y', strtotime($cmd['HEDTE'])) : '-';
                            $date_livraison = $cmd['HSDTE'] ? date('d/m/Y', strtotime($cmd['HSDTE'])) : '-';
                            
                            // Déterminer la classe CSS pour le statut
                            $badge_class = 'bg-warning';
                            if ($cmd['statut'] == 'En production') $badge_class = 'bg-info';
                            if ($cmd['statut'] == 'Terminée') $badge_class = 'bg-success';
                            if ($cmd['statut'] == 'Livrée') $badge_class = 'bg-primary';
                            ?>
                            <tr>
                                <td>
                                    <strong class="d-block"><?php echo htmlspecialchars($cmd['HORD']); ?></strong>
                                    <small class="text-muted"><?php echo htmlspecialchars($cmd['HNAME']); ?></small>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($cmd['CNME']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($cmd['HCUST']); ?></small>
                                </td>
                                <td>
                                    <?php echo $date_commande; ?><br>
                                    <small class="text-muted">Livr: <?php echo $date_livraison; ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-dark rounded-pill">
                                        <?php echo $cmd['total_pieces'] ?: 0; ?> pièces
                                    </span>
                                </td>
                                <td>
                                    <strong><?php echo number_format($cmd['HDTOT'], 0, ',', ' '); ?> DT</strong>
                                </td>
                                <td>
                                    <span class="badge <?php echo $badge_class; ?> rounded-pill">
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
                
                <!-- Pagination en bas - AJOUTER -->
                <div class="pagination-container">
                    <?php echo displayPaginationInfo($pagination); ?>
                    <?php echo displayPagination($pagination); ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Modal Ajouter Commande -->
    <div class="modal fade" id="modalAjouterCommande">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="traitement_commande.php">
                    <input type="hidden" name="commercial" value="<?php echo $code_commercial; ?>">
                    <div class="modal-header">
                        <h5 class="modal-title">Nouvelle commande</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Numéro commande *</label>
                            <input type="text" name="numero" class="form-control" required placeholder="Ex: 560100">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nom commande *</label>
                            <input type="text" name="nom" class="form-control" required placeholder="Ex: COMMANDE JANVIER">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Client *</label>
                            <select name="client" class="form-select" required>
                                <option value="">Sélectionner un client</option>
                                <?php foreach ($clients as $cli): ?>
                                <option value="<?php echo htmlspecialchars($cli['CCUST']); ?>">
                                    <?php echo htmlspecialchars($cli['CNME']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Date commande *</label>
                            <input type="date" name="date_commande" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Date livraison prévue</label>
                            <input type="date" name="date_livraison" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Référence</label>
                            <input type="text" name="reference" class="form-control" placeholder="Référence interne">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" name="action" value="ajouter" class="btn btn-primary">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal Modifier Commande -->
    <div class="modal fade" id="modalModifierCommande">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="traitement_commande.php">
                    <input type="hidden" id="modifier-commande-id" name="id">
                    <div class="modal-header">
                        <h5 class="modal-title">Modifier commande</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Numéro commande</label>
                            <input type="text" id="modifier-commande-numero" class="form-control" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nom commande *</label>
                            <input type="text" id="modifier-commande-nom" name="nom" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Statut</label>
                            <select id="modifier-commande-statut" name="statut" class="form-select">
                                <option value="En attente">En attente</option>
                                <option value="En production">En production</option>
                                <option value="Terminée">Terminée</option>
                                <option value="Livrée">Livrée</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" name="action" value="modifier" class="btn btn-primary">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Conserver le paramètre per_page
            const perPageSelect = document.querySelector('select[name="per_page"]');
            if (perPageSelect) {
                const currentPerPage = new URLSearchParams(window.location.search).get('per_page');
                if (currentPerPage) {
                    perPageSelect.value = currentPerPage;
                }
            }
            
            // Dates par défaut
            const dateFinInput = document.querySelector('input[name="date_fin"]');
            if (dateFinInput && !dateFinInput.value) {
                dateFinInput.value = new Date().toISOString().split('T')[0];
            }
            
            const dateDebutInput = document.querySelector('input[name="date_debut"]');
            if (dateDebutInput && !dateDebutInput.value) {
                const twoMonthsAgo = new Date();
                twoMonthsAgo.setMonth(twoMonthsAgo.getMonth() - 2);
                dateDebutInput.value = twoMonthsAgo.toISOString().split('T')[0];
            }
        });
    </script>
</body>
</html>