<?php
require_once '../includes/config.php';
require_once '../includes/pagination.php';
checkRole('admin');

$pdo = getPDO();

$search = isset($_GET['search']) ? cleanInput($_GET['search']) : '';
$actif = isset($_GET['actif']) ? cleanInput($_GET['actif']) : '';
$tri = isset($_GET['tri']) ? cleanInput($_GET['tri']) : 'nom';

$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = isset($_GET['per_page']) ? intval($_GET['per_page']) : 15;

$where = array();
$params = array();

if ($search) {
    $where[] = "(c.SSAL LIKE :search_code OR c.SNAME LIKE :search_nom)";
    $params[':search_code'] = "%$search%";
    $params[':search_nom'] = "%$search%";
}

if ($actif !== '' && $actif != 'all') {
    $where[] = "c.actif = :actif_commercial";
    $params[':actif_commercial'] = (int)$actif;
}

$sql_count = "SELECT COUNT(*) as total FROM commercial c";
if (!empty($where)) {
    $sql_count .= " WHERE " . implode(" AND ", $where);
}
$stmt_count = $pdo->prepare($sql_count);
$stmt_count->execute($params);
$total_items = $stmt_count->fetchColumn();

$url_params = $_GET;
$url_params['page'] = '';
$pagination = getPaginationData($total_items, $current_page, $per_page, 
    'commerciaux.php?' . http_build_query($url_params));

$sql = "SELECT c.*, 
               (SELECT COUNT(*) FROM client cl WHERE cl.CSAL = c.SSAL) as nb_clients,
               (SELECT COUNT(*) FROM commande_entete ce WHERE ce.HSAL = c.SSAL) as nb_commandes,
               (SELECT SUM(HDTOT) FROM commande_entete ce WHERE ce.HSAL = c.SSAL) as ca_total
        FROM commercial c";

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

switch($tri) {
    case 'clients':
        $sql .= " ORDER BY nb_clients DESC";
        break;
    case 'commandes':
        $sql .= " ORDER BY nb_commandes DESC";
        break;
    case 'ca':
        $sql .= " ORDER BY ca_total DESC";
        break;
    default:
        $sql .= " ORDER BY c.SNAME";
}

$sql .= " LIMIT :offset, :limit";

$stmt = $pdo->prepare($sql);

foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
$stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);

$stmt->execute();
$commerciaux = $stmt->fetchAll();

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Commerciaux - Administration</title>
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
        }
        .stat-card.commercials { border-left-color: #007bff; }
        .stat-card.clients { border-left-color: #28a745; }
        .stat-card.commandes { border-left-color: #ffc107; }
        .stat-card.ca { border-left-color: #6f42c1; }
        .stat-value {
            font-size: 24px;
            font-weight: bold;
            margin: 5px 0;
        }
        .filter-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }
        .pagination-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
            padding: 10px 0;
            border-top: 1px solid #dee2e6;
        }
        .pagination-info {
            color: #6c757d;
            font-size: 0.9rem;
        }
        .page-item.active .page-link {
            background-color: #007bff;
            border-color: #007bff;
        }
        .page-link {
            color: #007bff;
        }
        .page-link:hover {
            color: #0056b3;
        }
        .select-per-page {
            width: auto;
            display: inline-block;
            margin-left: 10px;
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
        <a href="commerciaux.php" class="active">
            <i class="bi bi-people me-2"></i> Commerciaux
        </a>
        <a href="clients.php">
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
            <i class="bi bi-people text-primary me-2"></i>
            Gestion des Commerciaux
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
                           placeholder="Code ou nom commercial..." 
                           value="<?php echo htmlspecialchars($search); ?>">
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
                        <option value="clients" <?php echo $tri == 'clients' ? 'selected' : ''; ?>>Nombre clients</option>
                        <option value="commandes" <?php echo $tri == 'commandes' ? 'selected' : ''; ?>>Nombre commandes</option>
                        <option value="ca" <?php echo $tri == 'ca' ? 'selected' : ''; ?>>Chiffre d'affaires</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Afficher</label>
                    <select name="per_page" class="form-select" onchange="this.form.submit()">
                        <option value="10" <?php echo $per_page == 10 ? 'selected' : ''; ?>>10</option>
                        <option value="15" <?php echo $per_page == 15 ? 'selected' : ''; ?>>15</option>
                        <option value="20" <?php echo $per_page == 20 ? 'selected' : ''; ?>>20</option>
                        <option value="30" <?php echo $per_page == 30 ? 'selected' : ''; ?>>30</option>
                        <option value="50" <?php echo $per_page == 50 ? 'selected' : ''; ?>>50</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100 me-2">
                        <i class="bi bi-funnel"></i> Filtrer
                    </button>
                    <a href="commerciaux.php" class="btn btn-outline-secondary w-100">
                        <i class="bi bi-x-circle"></i> Réinitialiser
                    </a>
                </div>
            </form>
        </div>
        
        <div class="row mb-4">
            <?php
            $total_commerciaux = $total_items;
            $actifs = 0;
            $total_commandes = 0;
            $total_ca = 0;
            
            foreach ($commerciaux as $com) {
                if ($com['actif'] == 1) $actifs++;
                $total_commandes += $com['nb_commandes'];
                $total_ca += $com['ca_total'];
            }
            ?>
            
            <div class="col-md-3 mb-3">
                <div class="stat-card commercials">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="bi bi-people text-primary" style="font-size: 24px;"></i>
                        </div>
                        <div>
                            <div class="stat-value"><?php echo $total_commerciaux; ?></div>
                            <div class="text-muted">Commerciaux</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="stat-card clients">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="bi bi-person-check text-success" style="font-size: 24px;"></i>
                        </div>
                        <div>
                            <div class="stat-value"><?php echo $actifs; ?></div>
                            <div class="text-muted">Actifs</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="stat-card commandes">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="bi bi-clipboard-data text-warning" style="font-size: 24px;"></i>
                        </div>
                        <div>
                            <div class="stat-value"><?php echo $total_commandes; ?></div>
                            <div class="text-muted">Commandes</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="stat-card ca">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="bi bi-currency-exchange text-purple" style="font-size: 24px;"></i>
                        </div>
                        <div>
                            <div class="stat-value"><?php echo number_format($total_ca, 0, ',', ' '); ?> DT</div>
                            <div class="text-muted">Chiffre d'affaires</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="table-container">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Liste des commerciaux</h5>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalAjouter">
                    <i class="bi bi-plus-circle me-1"></i> Nouveau commercial
                </button>
            </div>
            
            <div class="mb-3">
                <?php echo displayPaginationInfo($pagination); ?>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Nom Commercial</th>
                            <th>Clients</th>
                            <th>Commandes</th>
                            <th>Chiffre d'affaires</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($commerciaux)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4">
                                    <i class="bi bi-people display-4 text-muted mb-3"></i>
                                    <h5>Aucun commercial trouvé</h5>
                                    <p class="text-muted">Aucun commercial ne correspond à vos critères de recherche.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($commerciaux as $com): ?>
                            <tr>
                                <td>
                                    <strong class="text-primary"><?php echo htmlspecialchars($com['SSAL']); ?></strong>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($com['SNAME']); ?></strong><br>
                                    <small class="text-muted">Créé: <?php echo formatDate($com['date_creation'], 'd/m/Y'); ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?php echo $com['nb_clients']; ?> clients</span>
                                </td>
                                <td>
                                    <span class="badge bg-warning"><?php echo $com['nb_commandes']; ?> cmd</span>
                                </td>
                                <td>
                                    <strong><?php echo number_format($com['ca_total'] ?? 0, 0, ',', ' '); ?> DT</strong>
                                </td>
                                <td>
                                    <?php if ($com['actif'] == 1): ?>
                                        <span class="badge bg-success">Actif</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Inactif</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-primary btn-details" 
                                                data-code="<?php echo $com['SSAL']; ?>"
                                                data-nom="<?php echo htmlspecialchars($com['SNAME']); ?>"
                                                data-clients="<?php echo $com['nb_clients']; ?>"
                                                data-commandes="<?php echo $com['nb_commandes']; ?>"
                                                data-ca="<?php echo $com['ca_total'] ?? 0; ?>"
                                                data-actif="<?php echo $com['actif']; ?>"
                                                data-date="<?php echo formatDate($com['date_creation'], 'd/m/Y H:i'); ?>"
                                                title="Détails">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        
                                        <button type="button" class="btn btn-outline-warning btn-modifier"
                                                data-code="<?php echo $com['SSAL']; ?>"
                                                data-nom="<?php echo htmlspecialchars($com['SNAME']); ?>"
                                                title="Modifier">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        
                                        <button type="button" class="btn btn-toggle-actif 
                                                <?php echo $com['actif'] == 1 ? 'btn-outline-danger' : 'btn-outline-success'; ?>"
                                                data-code="<?php echo $com['SSAL']; ?>"
                                                data-nom="<?php echo htmlspecialchars($com['SNAME']); ?>"
                                                data-actif="<?php echo $com['actif']; ?>"
                                                title="<?php echo $com['actif'] == 1 ? 'Désactiver' : 'Activer'; ?>">
                                            <i class="bi <?php echo $com['actif'] == 1 ? 'bi-person-x' : 'bi-person-check'; ?>"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-danger btn-supprimer-commercial"
                                                data-code="<?php echo $com['SSAL']; ?>"
                                                data-nom="<?php echo htmlspecialchars($com['SNAME']); ?>"
                                                title="Supprimer">
                                            <i class="bi bi-trash"></i>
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
    
    <div class="modal fade" id="modalAjouter" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="formAjouterCommercial" method="POST" action="traitement_commercial.php">
                    <div class="modal-header">
                        <h5 class="modal-title">Nouveau commercial</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Code commercial *</label>
                            <input type="text" name="code" class="form-control" required 
                                   placeholder="Ex: 220014" maxlength="10">
                            <small class="text-muted">Code unique (6 chiffres)</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nom complet *</label>
                            <input type="text" name="nom" class="form-control" required 
                                   placeholder="Ex: SOFIENE NAIMI">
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
    
    <div class="modal fade" id="modalDetails" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Détails du commercial</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Code commercial</label>
                        <input type="text" id="details-code" class="form-control" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nom complet</label>
                        <input type="text" id="details-nom" class="form-control" readonly>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Nombre de clients</label>
                            <input type="text" id="details-clients" class="form-control" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nombre de commandes</label>
                            <input type="text" id="details-commandes" class="form-control" readonly>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Chiffre d'affaires</label>
                        <input type="text" id="details-ca" class="form-control" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Statut</label>
                        <div id="details-statut"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Date de création</label>
                        <input type="text" id="details-date" class="form-control" readonly>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>
    
    <div class="modal fade" id="modalModifier" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="formModifierCommercial" method="POST" action="traitement_commercial.php">
                    <input type="hidden" id="modifier-code" name="code">
                    <div class="modal-header">
                        <h5 class="modal-title">Modifier commercial</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Code commercial</label>
                            <input type="text" id="modifier-code-display" class="form-control" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nom complet *</label>
                            <input type="text" id="modifier-nom" name="nom" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Statut</label>
                            <select id="modifier-actif" name="actif" class="form-select">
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
        document.querySelectorAll('.btn-details').forEach(function(btn) {
            btn.addEventListener('click', function() {
                document.getElementById('details-code').value = this.getAttribute('data-code');
                document.getElementById('details-nom').value = this.getAttribute('data-nom');
                document.getElementById('details-clients').value = this.getAttribute('data-clients') + ' clients';
                document.getElementById('details-commandes').value = this.getAttribute('data-commandes') + ' commandes';
                document.getElementById('details-ca').value = formatMontant(this.getAttribute('data-ca')) + ' DT';
                document.getElementById('details-date').value = this.getAttribute('data-date');
                
                var actif = this.getAttribute('data-actif');
                var statutHTML = actif == 1 ? 
                    '<span class="badge bg-success">Actif</span>' : 
                    '<span class="badge bg-danger">Inactif</span>';
                document.getElementById('details-statut').innerHTML = statutHTML;
                
                new bootstrap.Modal(document.getElementById('modalDetails')).show();
            });
        });
        
        document.querySelectorAll('.btn-modifier').forEach(function(btn) {
            btn.addEventListener('click', function() {
                document.getElementById('modifier-code').value = this.getAttribute('data-code');
                document.getElementById('modifier-code-display').value = this.getAttribute('data-code');
                document.getElementById('modifier-nom').value = this.getAttribute('data-nom');
                
                var row = this.closest('tr');
                var actifBtn = row.querySelector('.btn-toggle-actif');
                if (actifBtn) {
                    var actifValue = actifBtn.getAttribute('data-actif');
                    document.getElementById('modifier-actif').value = actifValue;
                }
                
                new bootstrap.Modal(document.getElementById('modalModifier')).show();
            });
        });
        
        document.querySelectorAll('.btn-toggle-actif').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var code = this.getAttribute('data-code');
                var nom = this.getAttribute('data-nom');
                var actif = this.getAttribute('data-actif');
                var action = actif == 1 ? 'désactiver' : 'activer';
                
                if (confirm('Voulez-vous vraiment ' + action + ' le commercial "' + nom + '" ?')) {
                    var formData = new FormData();
                    formData.append('action', 'toggle_actif');
                    formData.append('code', code);
                    
                    fetch('traitement_commercial.php', {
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
        
        document.querySelectorAll('.btn-supprimer-commercial').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var code = this.getAttribute('data-code');
                var nom = this.getAttribute('data-nom');
                
                if (confirm('ATTENTION ! Supprimer définitivement le commercial "' + nom + '" ?\n\n❌ Cette action est irréversible !')) {
                    var formData = new FormData();
                    formData.append('action', 'supprimer');
                    formData.append('code', code);
                    
                    fetch('traitement_commercial.php', {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: formData
                    })
                    .then(function(response) {
                        var contentType = response.headers.get("content-type");
                        if (contentType && contentType.includes("application/json")) {
                            return response.json();
                        } else {
                            return response.text().then(function(text) {
                                console.error('Réponse non JSON:', text);
                                throw new Error('Réponse non JSON');
                            });
                        }
                    })
                    .then(function(data) {
                        if (data.success) {
                            var row = this.closest('tr');
                            row.style.backgroundColor = '#ffebee';
                            row.style.transition = 'all 0.5s';
                            
                            var self = this;
                            setTimeout(function() {
                                row.remove();
                                showNotification('success', data.message);
                            }, 300);
                        } else {
                            alert('❌ ' + data.message);
                        }
                    }.bind(this))
                    .catch(function(error) {
                        console.error('Erreur:', error);
                        alert('⚠️ Une erreur est survenue. Rafraîchissez la page.');
                    });
                }
            });
        });
        
        function showNotification(type, message) {
            var notification = document.createElement('div');
            notification.className = 'alert alert-' + type + ' alert-dismissible fade show position-fixed';
            notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
            notification.innerHTML = message +
                '<button type="button" class="btn-close" onclick="this.parentElement.remove()"></button>';
            
            document.body.appendChild(notification);
            
            setTimeout(function() {
                if (notification.parentNode) {
                    notification.remove();
                }
            }, 5000);
        }
        
        function formatMontant(montant) {
            return Number(montant).toLocaleString('fr-FR');
        }
        
        document.getElementById('formAjouterCommercial').addEventListener('submit', function(e) {
            var code = this.querySelector('input[name="code"]').value;
            var nom = this.querySelector('input[name="nom"]').value;
            
            if (!code || !nom) {
                e.preventDefault();
                alert('Veuillez remplir tous les champs obligatoires');
                return false;
            }
            
            if (!/^\d{6}$/.test(code)) {
                e.preventDefault();
                alert('Le code commercial doit contenir 6 chiffres');
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>