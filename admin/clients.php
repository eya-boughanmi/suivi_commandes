<?php
require_once '../includes/config.php';
require_once '../includes/pagination.php';
checkRole('admin');

$pdo = getPDO();

$search = isset($_GET['search']) ? cleanInput($_GET['search']) : '';
$type = isset($_GET['type']) ? cleanInput($_GET['type']) : '';
$actif = isset($_GET['actif']) ? cleanInput($_GET['actif']) : '';
$tri = isset($_GET['tri']) ? cleanInput($_GET['tri']) : 'nom';


$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = isset($_GET['per_page']) ? intval($_GET['per_page']) : 15;

$where = array();
$params = array();

if ($search) {
    $where[] = "(c.CCUST LIKE :search_code OR c.CNME LIKE :search_nom)";
    $params[':search_code'] = "%$search%";
    $params[':search_nom'] = "%$search%";
}

if ($type && $type != 'all') {
    $where[] = "c.type_client = :type_client";
    $params[':type_client'] = $type;
}

if ($actif !== '' && $actif != 'all') {
    $where[] = "c.actif = :actif_client";
    $params[':actif_client'] = (int)$actif;
}

$sql_count = "SELECT COUNT(*) as total
        FROM client c
        LEFT JOIN commercial com ON c.CSAL = com.SSAL";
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

$sql = "SELECT c.*, com.SNAME as commercial_nom,
               (SELECT COUNT(*) FROM commande_entete ce WHERE ce.HCUST = c.CCUST) as nb_commandes
        FROM client c
        LEFT JOIN commercial com ON c.CSAL = com.SSAL";

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

switch($tri) {
    case 'commandes':
        $sql .= " ORDER BY nb_commandes DESC";
        break;
    case 'code':
        $sql .= " ORDER BY c.CCUST";
        break;
    case 'type':
        $sql .= " ORDER BY c.type_client, c.CNME";
        break;
    default:
        $sql .= " ORDER BY c.CNME";
}

$sql .= " LIMIT :offset, :limit";

$stmt = $pdo->prepare($sql);

foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
$stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);

$stmt->execute();
$clients = $stmt->fetchAll();

$commerciaux_list = $pdo->query("SELECT SSAL, SNAME FROM commercial WHERE actif = 1 ORDER BY SNAME")->fetchAll();

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Clients - Administration</title>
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
        .type-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .type-locm { background: #007bff; color: #fff; }
        .type-loch { background: #28a745; color: #fff; }
        .type-exp { background: #6f42c1; color: #fff; }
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
            width: 80px;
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
        .stat-card.actifs { border-left-color: #28a745; }
        .stat-card.inactifs { border-left-color: #dc3545; }
        .stat-card.attente { border-left-color: #ffc107; }
        .stat-value {
            font-size: 24px;
            font-weight: bold;
            margin: 5px 0;
            color: #2c3e50;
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
        <a href="clients.php" class="active">
            <i class="bi bi-person-badge me-2"></i> Clients
        </a>
        <a href="validation_clients.php">
            <i class="bi bi-shield-check me-2"></i> Validation Clients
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

    <div class="main-content">
        <h2 class="mb-4">
            <i class="bi bi-person-badge text-success me-2"></i>
            Gestion des Clients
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
                           placeholder="Code ou nom client..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Type client</label>
                    <select name="type" class="form-select">
                        <option value="all" <?php echo $type == 'all' || !$type ? 'selected' : ''; ?>>Tous types</option>
                        <option value="LOCM" <?php echo $type == 'LOCM' ? 'selected' : ''; ?>>LOCM</option>
                        <option value="LOCH" <?php echo $type == 'LOCH' ? 'selected' : ''; ?>>LOCH</option>
                        <option value="EXP" <?php echo $type == 'EXP' ? 'selected' : ''; ?>>EXPORT</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Statut</label>
                    <select name="actif" class="form-select">
                        <option value="all" <?php echo $actif == 'all' || $actif === '' ? 'selected' : ''; ?>>Tous</option>
                        <option value="1" <?php echo $actif === '1' ? 'selected' : ''; ?>>Actifs</option>
                        <option value="0" <?php echo $actif === '0' ? 'selected' : ''; ?>>Inactifs</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Trier par</label>
                    <select name="tri" class="form-select">
                        <option value="nom" <?php echo $tri == 'nom' ? 'selected' : ''; ?>>Nom</option>
                        <option value="code" <?php echo $tri == 'code' ? 'selected' : ''; ?>>Code</option>
                        <option value="type" <?php echo $tri == 'type' ? 'selected' : ''; ?>>Type</option>
                        <option value="commandes" <?php echo $tri == 'commandes' ? 'selected' : ''; ?>>Commandes</option>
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
            
            <div class="mt-3 d-flex justify-content-between">
                <a href="clients.php" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-x-circle me-1"></i> Réinitialiser
                </a>
                <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#modalAjouterClient">
                    <i class="bi bi-plus-circle me-1"></i> Nouveau client
                </button>
            </div>
        </div>
        <div class="row mb-4">
            <?php
            $stats = array(
                'total' => $total_items,
                'actifs' => 0,
                'inactifs' => 0,
                'en_attente' => 0
            );
            
            foreach ($clients as $cl) {
                if ($cl['actif'] == 1) $stats['actifs']++;
                else $stats['inactifs']++;
                
                if ($cl['nb_commandes'] == 0) $stats['en_attente']++;
            }
            ?>
            
            <div class="col-md-3 mb-3">
                <div class="stat-card total">
                    <div class="stat-value"><?php echo $stats['total']; ?></div>
                    <div class="text-muted">Total clients</div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card actifs">
                    <div class="stat-value"><?php echo $stats['actifs']; ?></div>
                    <div class="text-muted">Clients actifs</div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card inactifs">
                    <div class="stat-value"><?php echo $stats['inactifs']; ?></div>
                    <div class="text-muted">Clients inactifs</div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="stat-card attente">
                    <div class="stat-value"><?php echo $stats['en_attente']; ?></div>
                    <div class="text-muted">Sans commandes</div>
                </div>
            </div>
        </div>
        
        <div class="table-container">
            <div class="pagination-top">
                <?php echo displayPaginationInfo($pagination); ?>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover table-striped">
                    <thead class="table-light">
                        <tr>
                            <th>Code</th>
                            <th>Nom Client</th>
                            <th>Commercial</th>
                            <th>Type</th>
                            <th>Commandes</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($clients)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4">
                                    <i class="bi bi-people display-4 text-muted mb-3"></i>
                                    <h5>Aucun client trouvé</h5>
                                    <p class="text-muted">Aucun client ne correspond à vos critères de recherche.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($clients as $cl): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($cl['CCUST']); ?></strong></td>
                                <td>
                                    <?php echo htmlspecialchars($cl['CNME']); ?>
                                    <?php if ($cl['CREF05']): ?>
                                        <br><small class="text-muted"><i class="bi bi-telephone"></i> <?php echo htmlspecialchars($cl['CREF05']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($cl['commercial_nom']): ?>
                                        <span class="badge bg-info"><?php echo htmlspecialchars($cl['commercial_nom']); ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Non assigné</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $class_type = 'type-locm';
                                    if ($cl['type_client'] === 'LOCH') $class_type = 'type-loch';
                                    if ($cl['type_client'] === 'EXP') $class_type = 'type-exp';
                                    ?>
                                    <span class="type-badge <?php echo $class_type; ?>">
                                        <?php echo htmlspecialchars($cl['type_client']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-dark rounded-pill">
                                        <?php echo $cl['nb_commandes']; ?> cmd
                                    </span>
                                </td>
                                <td>
                                    <?php if ($cl['actif'] == 1): ?>
                                        <span class="badge bg-success rounded-pill">Actif</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger rounded-pill">Inactif</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-primary btn-details-client"
                                                data-code="<?php echo $cl['CCUST']; ?>"
                                                data-nom="<?php echo htmlspecialchars($cl['CNME']); ?>"
                                                data-commercial="<?php echo htmlspecialchars($cl['commercial_nom']); ?>"
                                                data-type="<?php echo $cl['type_client']; ?>"
                                                data-commandes="<?php echo $cl['nb_commandes']; ?>"
                                                data-actif="<?php echo $cl['actif']; ?>"
                                                data-reference="<?php echo htmlspecialchars($cl['CREF05'] ?? ''); ?>"
                                                title="Détails">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        
                                        <button type="button" class="btn btn-outline-warning btn-modifier-client"
                                                data-code="<?php echo $cl['CCUST']; ?>"
                                                data-nom="<?php echo htmlspecialchars($cl['CNME']); ?>"
                                                data-commercial="<?php echo $cl['CSAL']; ?>"
                                                data-type="<?php echo $cl['type_client']; ?>"
                                                data-reference="<?php echo htmlspecialchars($cl['CREF05'] ?? ''); ?>"
                                                data-actif="<?php echo $cl['actif']; ?>"
                                                title="Modifier">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        
                                        <button type="button" class="btn btn-toggle-actif-client 
                                                <?php echo $cl['actif'] == 1 ? 'btn-outline-danger' : 'btn-outline-success'; ?>"
                                                data-code="<?php echo $cl['CCUST']; ?>"
                                                data-nom="<?php echo htmlspecialchars($cl['CNME']); ?>"
                                                data-actif="<?php echo $cl['actif']; ?>"
                                                title="<?php echo $cl['actif'] == 1 ? 'Désactiver' : 'Activer'; ?>">
                                            <i class="bi <?php echo $cl['actif'] == 1 ? 'bi-person-x' : 'bi-person-check'; ?>"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="pagination-container">
                <?php echo displayPaginationInfo($pagination); ?>
                <?php echo displayPagination($pagination); ?>
            </div>
        </div>
    </div>
    
    <div class="modal fade" id="modalAjouterClient" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="formAjouterClient" method="POST" action="traitement_client.php">
                    <div class="modal-header">
                        <h5 class="modal-title">Nouveau client</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Code client *</label>
                            <input type="text" name="code" class="form-control" required 
                                   placeholder="Ex: 70408">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nom client *</label>
                            <input type="text" name="nom" class="form-control" required 
                                   placeholder="Ex: UHD CARREFOUR">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Commercial *</label>
                            <select name="commercial" class="form-select" required>
                                <option value="">Sélectionner un commercial</option>
                                <?php foreach ($commerciaux_list as $com): ?>
                                <option value="<?php echo $com['SSAL']; ?>">
                                    <?php echo htmlspecialchars($com['SNAME']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Type client *</label>
                            <select name="type" class="form-select" required>
                                <option value="LOCM">LOCM</option>
                                <option value="LOCH">LOCH</option>
                                <option value="EXP">EXPORT</option>
                            </select>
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
    
    <div class="modal fade" id="modalDetailsClient" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Détails du client</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Code client</label>
                        <input type="text" id="details-client-code" class="form-control" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nom client</label>
                        <input type="text" id="details-client-nom" class="form-control" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Commercial assigné</label>
                        <input type="text" id="details-client-commercial" class="form-control" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Type client</label>
                        <div id="details-client-type"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nombre de commandes</label>
                        <input type="text" id="details-client-commandes" class="form-control" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Téléphone</label>
                        <input type="text" id="details-client-telephone" class="form-control" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Statut</label>
                        <div id="details-client-statut"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="modalModifierClient" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="formModifierClient" method="POST" action="traitement_client.php">
                    <input type="hidden" id="modifier-client-code" name="code">
                    <div class="modal-header">
                        <h5 class="modal-title">Modifier client</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Code client</label>
                            <input type="text" id="modifier-client-code-display" class="form-control" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nom client *</label>
                            <input type="text" id="modifier-client-nom" name="nom" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Commercial *</label>
                            <select id="modifier-client-commercial" name="commercial" class="form-select" required>
                                <option value="">Sélectionner un commercial</option>
                                <?php foreach ($commerciaux_list as $com): ?>
                                <option value="<?php echo $com['SSAL']; ?>">
                                    <?php echo htmlspecialchars($com['SNAME']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Type client *</label>
                            <select id="modifier-client-type" name="type" class="form-select" required>
                                <option value="LOCM">LOCM</option>
                                <option value="LOCH">LOCH</option>
                                <option value="EXP">EXPORT</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Téléphone</label>
                            <input type="text" id="modifier-client-reference" name="reference" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Statut</label>
                            <select id="modifier-client-actif" name="actif" class="form-select">
                                <option value="1">Actif</option>
                                <option value="0">Inactif</option>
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
        document.querySelectorAll('.btn-details-client').forEach(function(btn) {
            btn.addEventListener('click', function() {
                                document.getElementById('details-client-code').value = this.getAttribute('data-code');
                document.getElementById('details-client-nom').value = this.getAttribute('data-nom');
                document.getElementById('details-client-commercial').value = this.getAttribute('data-commercial');
                document.getElementById('details-client-commandes').value = this.getAttribute('data-commandes') + ' commandes';
                document.getElementById('details-client-telephone').value = this.getAttribute('data-reference') || 'Non renseigné';
                
                var type = this.getAttribute('data-type');
                var class_type = 'type-locm';
                if (type === 'LOCH') class_type = 'type-loch';
                if (type === 'EXP') class_type = 'type-exp';
                
                var typeHTML = '<span class="type-badge ' + class_type + '">' + type + '</span>';
                document.getElementById('details-client-type').innerHTML = typeHTML;
                
                var actif = this.getAttribute('data-actif');
                var statutHTML = actif == 1 ? 
                    '<span class="badge bg-success rounded-pill">Actif</span>' : 
                    '<span class="badge bg-danger rounded-pill">Inactif</span>';
                document.getElementById('details-client-statut').innerHTML = statutHTML;
                
                new bootstrap.Modal(document.getElementById('modalDetailsClient')).show();
            });
        });
        
        document.querySelectorAll('.btn-modifier-client').forEach(function(btn) {
            btn.addEventListener('click', function() {
                document.getElementById('modifier-client-code').value = this.getAttribute('data-code');
                document.getElementById('modifier-client-code-display').value = this.getAttribute('data-code');
                document.getElementById('modifier-client-nom').value = this.getAttribute('data-nom');
                document.getElementById('modifier-client-commercial').value = this.getAttribute('data-commercial');
                document.getElementById('modifier-client-type').value = this.getAttribute('data-type');
                document.getElementById('modifier-client-reference').value = this.getAttribute('data-reference') || '';
                document.getElementById('modifier-client-actif').value = this.getAttribute('data-actif');
                
                new bootstrap.Modal(document.getElementById('modalModifierClient')).show();
            });
        });
        
        document.querySelectorAll('.btn-toggle-actif-client').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var code = this.getAttribute('data-code');
                var nom = this.getAttribute('data-nom');
                var actif = this.getAttribute('data-actif');
                var action = actif == 1 ? 'désactiver' : 'activer';
                
                if (confirm('Voulez-vous vraiment ' + action + ' le client "' + nom + '" ?')) {
                    var formData = new FormData();
                    formData.append('action', 'toggle_actif');
                    formData.append('code', code);
                    
                    fetch('traitement_client.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(function(response) {
                        return response.text();
                    })
                    .then(function() {
                        location.reload();
                    })
                    .catch(function(error) {
                        console.error('Erreur:', error);
                        alert('Une erreur est survenue');
                    });
                }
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
        });
    </script>
</body>
</html>