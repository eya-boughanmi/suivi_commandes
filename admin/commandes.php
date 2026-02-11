<?php
require_once '../includes/config.php';
require_once '../includes/pagination.php'; // AJOUTER CETTE LIGNE
checkRole('admin');

$pdo = getPDO();

$search = isset($_GET['search']) ? cleanInput($_GET['search']) : '';
$statut = isset($_GET['statut']) ? cleanInput($_GET['statut']) : '';
$client = isset($_GET['client']) ? cleanInput($_GET['client']) : '';
$commercial = isset($_GET['commercial']) ? cleanInput($_GET['commercial']) : '';
$date_debut = isset($_GET['date_debut']) ? cleanInput($_GET['date_debut']) : '';
$date_fin = isset($_GET['date_fin']) ? cleanInput($_GET['date_fin']) : '';

$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = isset($_GET['per_page']) ? intval($_GET['per_page']) : 15;

$where = array();
$params = array();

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

if ($commercial && $commercial != 'all') {
    $where[] = "ce.HSAL = :commercial_code";
    $params[':commercial_code'] = $commercial;
}

if ($date_debut) {
    $where[] = "DATE(ce.HEDTE) >= :date_start";
    $params[':date_start'] = $date_debut;
}

if ($date_fin) {
    $where[] = "DATE(ce.HEDTE) <= :date_end";
    $params[':date_end'] = $date_fin;
}

$sql_count = "SELECT COUNT(*) as total
        FROM commande_entete ce
        JOIN client cl ON ce.HCUST = cl.CCUST
        JOIN commercial com ON ce.HSAL = com.SSAL";
if (!empty($where)) {
    $sql_count .= " WHERE " . implode(" AND ", $where);
}
$stmt_count = $pdo->prepare($sql_count);
$stmt_count->execute($params);
$total_items = $stmt_count->fetchColumn();

$filters = $_GET;
$filters['page'] = '';
$pagination = getPaginationData($total_items, $current_page, $per_page, 
    buildPaginationUrl($filters));

$sql = "SELECT ce.*, cl.CNME, com.SNAME as commercial_nom,
               (SELECT SUM(qte_commande) FROM commande_detail cd WHERE cd.HORD = ce.HORD) as total_pieces
        FROM commande_entete ce
        JOIN client cl ON ce.HCUST = cl.CCUST
        JOIN commercial com ON ce.HSAL = com.SSAL";

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY ce.HEDTE DESC";

$sql .= " LIMIT :offset, :limit";

$clients_liste = $pdo->query("SELECT CCUST, CNME FROM client WHERE actif = 1 ORDER BY CNME")->fetchAll();
$commerciaux_liste = $pdo->query("SELECT SSAL, SNAME FROM commercial WHERE actif = 1 ORDER BY SNAME")->fetchAll();

$stmt = $pdo->prepare($sql);

foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
$stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);

$stmt->execute();
$commandes = $stmt->fetchAll();

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Toutes les Commandes - Administration</title>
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
        .statut-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .statut-attente { background: #ffc107; color: #000; }
        .statut-production { background: #0dcaf0; color: #000; }
        .statut-terminee { background: #198754; color: #fff; }
        .statut-livree { background: #6f42c1; color: #fff; }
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
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="p-3 text-white">

    <div class="d-flex align-items-center">

        <div class="me-3 rounded-circle bg-danger text-white
                    d-flex align-items-center justify-content-center"
             style="width:45px; height:45px;">
            <i class="bi bi-shield-lock-fill fs-4"></i>
        </div>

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
        <a href="validation_clients.php">
            <i class="bi bi-shield-check me-2"></i> Validation Clients
        </a>
        <a href="commandes.php" class="active">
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
    
    <div class="main-content">
        <h2 class="mb-4">
            <i class="bi bi-clipboard-data text-warning me-2"></i>
            Toutes les Commandes
        </h2>
        
        <?php if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show">
                <?php echo htmlspecialchars($flash['message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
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
                        <?php foreach ($clients_liste as $cli): ?>
                        <option value="<?php echo htmlspecialchars($cli['CCUST']); ?>" 
                            <?php echo $client == $cli['CCUST'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cli['CNME']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Commercial</label>
                    <select name="commercial" class="form-select">
                        <option value="all" <?php echo $commercial == 'all' || !$commercial ? 'selected' : ''; ?>>Tous</option>
                        <?php foreach ($commerciaux_liste as $com): ?>
                        <option value="<?php echo htmlspecialchars($com['SSAL']); ?>" 
                            <?php echo $commercial == $com['SSAL'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($com['SNAME']); ?>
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
                        <option value="50" <?php echo $per_page == 50 ? 'selected' : ''; ?>>50</option>
                    </select>
                </div>
                <div class="col-md-1 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-funnel"></i>
                    </button>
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
                    <a href="commandes.php" class="btn btn-outline-secondary">
                        <i class="bi bi-x-circle me-1"></i> Réinitialiser
                    </a>
                </div>
            </div>
        </div>
        
        <div class="row mb-4">
            <?php
            $stats = array(
                'total' => $total_items,
                'en_attente' => 0,
                'en_production' => 0,
                'terminee' => 0,
                'livree' => 0,
                'total_montant' => 0
            );
            
            $sql_stats = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN statut = 'En attente' THEN 1 ELSE 0 END) as en_attente,
                SUM(CASE WHEN statut = 'En production' THEN 1 ELSE 0 END) as en_production,
                SUM(CASE WHEN statut = 'Terminée' THEN 1 ELSE 0 END) as terminee,
                SUM(CASE WHEN statut = 'Livrée' THEN 1 ELSE 0 END) as livree,
                SUM(HDTOT) as total_montant
                FROM commande_entete ce
                JOIN client cl ON ce.HCUST = cl.CCUST
                JOIN commercial com ON ce.HSAL = com.SSAL";
            
            if (!empty($where)) {
                $sql_stats .= " WHERE " . implode(" AND ", $where);
            }
            
            $stmt_stats = $pdo->prepare($sql_stats);
            $stmt_stats->execute($params);
            $stats_data = $stmt_stats->fetch();
            
            if ($stats_data) {
                $stats['total'] = $stats_data['total'] ?: 0;
                $stats['en_attente'] = $stats_data['en_attente'] ?: 0;
                $stats['en_production'] = $stats_data['en_production'] ?: 0;
                $stats['terminee'] = $stats_data['terminee'] ?: 0;
                $stats['livree'] = $stats_data['livree'] ?: 0;
                $stats['total_montant'] = $stats_data['total_montant'] ?: 0;
            }
            ?>
            
            <div class="col-md-3 mb-3">
                <div class="stat-card total">
                    <div class="stat-value"><?php echo number_format($stats['total']); ?></div>
                    <div class="text-muted">Total commandes</div>
                </div>
            </div>
            <div class="col-md-2 mb-3">
                <div class="stat-card attente">
                    <div class="stat-value"><?php echo number_format($stats['en_attente']); ?></div>
                    <div class="text-muted">En attente</div>
                </div>
            </div>
            <div class="col-md-2 mb-3">
                <div class="stat-card production">
                    <div class="stat-value"><?php echo number_format($stats['en_production']); ?></div>
                    <div class="text-muted">En production</div>
                </div>
            </div>
            <div class="col-md-2 mb-3">
                <div class="stat-card terminee">
                    <div class="stat-value"><?php echo number_format($stats['terminee']); ?></div>
                    <div class="text-muted">Terminées</div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card livree">
                    <div class="stat-value"><?php echo number_format($stats['total_montant'], 0, ',', ' '); ?> DT</div>
                    <div class="text-muted">Chiffre d'affaires</div>
                </div>
            </div>
        </div>
        
        <div class="table-container">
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
                                <th>Commercial</th>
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
                            $date_commande = $cmd['HEDTE'] ? date('d/m/Y', strtotime($cmd['HEDTE'])) : '-';
                            $date_livraison = $cmd['HSDTE'] ? date('d/m/Y', strtotime($cmd['HSDTE'])) : '-';
                            
                            $class_statut = 'statut-attente';
                            if ($cmd['statut'] === 'En production') $class_statut = 'statut-production';
                            if ($cmd['statut'] === 'Terminée') $class_statut = 'statut-terminee';
                            if ($cmd['statut'] === 'Livrée') $class_statut = 'statut-livree';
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
                                    <?php if ($cmd['commercial_nom']): ?>
                                        <span class="badge bg-info"><?php echo htmlspecialchars($cmd['commercial_nom']); ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Non assigné</span>
                                    <?php endif; ?>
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
                                    <span class="statut-badge <?php echo $class_statut; ?>">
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
                                        <button type="button" class="btn btn-outline-warning btn-modifier-commande"
                                                data-id="<?php echo $cmd['HORD']; ?>"
                                                data-nom="<?php echo htmlspecialchars($cmd['HNAME']); ?>"
                                                data-statut="<?php echo htmlspecialchars($cmd['statut']); ?>"
                                                title="Modifier">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="pagination-container">
                    <?php echo displayPaginationInfo($pagination); ?>
                    <?php echo displayPagination($pagination); ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="modal fade" id="modalModifierCommande" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="formModifierCommande" method="POST" action="traitement_commande.php">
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
                            <label class="form-label">Nom commande</label>
                            <input type="text" id="modifier-commande-nom" name="nom" class="form-control">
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
        document.querySelectorAll('.btn-modifier-commande').forEach(function(btn) {
            btn.addEventListener('click', function() {
                document.getElementById('modifier-commande-id').value = this.getAttribute('data-id');
                document.getElementById('modifier-commande-numero').value = this.getAttribute('data-id');
                document.getElementById('modifier-commande-nom').value = this.getAttribute('data-nom');
                document.getElementById('modifier-commande-statut').value = this.getAttribute('data-statut');
                
                new bootstrap.Modal(document.getElementById('modalModifierCommande')).show();
            });
        });
        
        document.addEventListener('DOMContentLoaded', function() {
            const perPageSelect = document.querySelector('select[name="per_page"]');
            if (perPageSelect) {
                const currentPerPage = new URLSearchParams(window.location.search).get('per_page');
                if (currentPerPage) {
                    perPageSelect.value = currentPerPage;
                }
            }
            
            const dateFinInput = document.querySelector('input[name="date_fin"]');
            if (dateFinInput && !dateFinInput.value) {
                const today = new Date().toISOString().split('T')[0];
                dateFinInput.value = today;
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