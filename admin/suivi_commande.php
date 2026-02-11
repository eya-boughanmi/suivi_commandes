<?php
require_once '../includes/config.php';
checkRole('admin');

$pdo = getPDO();

// Récupérer la commande spécifique si demandée
$commande_id = isset($_GET['commande']) ? cleanInput($_GET['commande']) : '';
$commande_filter = $commande_id ? "WHERE ce.HORD = :commande_id" : "";

// Récupérer toutes les commandes
$sql_commandes = "SELECT DISTINCT ce.HORD, ce.HNAME, cl.CNME 
                  FROM commande_entete ce
                  JOIN client cl ON ce.HCUST = cl.CCUST
                  ORDER BY ce.HEDTE DESC";
$commandes = $pdo->query($sql_commandes)->fetchAll();

// Récupérer les lignes de commande pour le tableau
$sql = "SELECT 
            ce.HORD as numero_commande,
            ce.HNAME as nom_commande,
            ce.HEDTE as date_commande,
            cl.CNME as client,
            com.SNAME as commercial,
            cd.ligne,
            cd.code_article,
            cd.designation,
            cd.gamme,
            cd.qte_commande,
            cd.qte_blanc_10,
            cd.qte_dec_20,
            cd.qte_magasin_30,
            cd.qte_decoration_35,
            cd.qte_filet_65,
            cd.qte_lust_45,
            cd.qte_putois_40,
            cd.qte_four_70,
            cd.qte_retirage_80,
            cd.qte_emballage_85,
            cd.qte_pal_90
        FROM commande_entete ce
        JOIN client cl ON ce.HCUST = cl.CCUST
        JOIN commercial com ON ce.HSAL = com.SSAL
        JOIN commande_detail cd ON ce.HORD = cd.HORD
        $commande_filter
        ORDER BY ce.HEDTE DESC, cd.ligne";

if ($commande_id) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':commande_id' => $commande_id]);
} else {
    $stmt = $pdo->prepare(str_replace('WHERE ce.HORD = :commande_id', '', $sql));
    $stmt->execute();
}
$lignes = $stmt->fetchAll();

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suivi Commande - Administration</title>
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
        .table-gamme th {
            background: #f8f9fa;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        .table-gamme td {
            vertical-align: middle;
        }
        .quantite-input {
            width: 70px;
            text-align: center;
            padding: 4px 8px;
            border: 1px solid #dee2e6;
            border-radius: 4px;
        }
        .quantite-input:focus {
            border-color: #86b7fe;
            outline: 0;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        }
        .etape-header {
            writing-mode: vertical-lr;
            transform: rotate(180deg);
            text-align: center;
            white-space: nowrap;
            height: 150px;
            width: 30px;
            font-size: 12px;
            font-weight: 600;
        }
        .etape-blanc { background-color: #f8f9fa; color: #212529; }
        .etape-decal { background-color: #d1ecf1; color: #0c5460; }
        .etape-magasin { background-color: #e2e3e5; color: #383d41; }
        .etape-decoration { background-color: #fff3cd; color: #856404; }
        .etape-filet { background-color: #d4edda; color: #155724; }
        .etape-lust { background-color: #cce5ff; color: #004085; }
        .etape-putois { background-color: #d1ecf1; color: #0c5460; }
        .etape-four { background-color: #f8d7da; color: #721c24; }
        .etape-retirage { background-color: #f5c6cb; color: #721c24; }
        .etape-emballage { background-color: #e2d9f3; color: #2d1b69; }
        .etape-pal { background-color: #c3e6cb; color: #155724; }
        .filter-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }
        .commande-info {
            background: #e9ecef;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .total-row {
            background: #f8f9fa;
            font-weight: bold;
        }
        .btn-update {
            padding: 2px 8px;
            font-size: 12px;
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
        <a href="validation_clients.php">
    <i class="bi bi-shield-check me-2"></i> Validation Clients
</a>
        <a href="commandes.php">
            <i class="bi bi-clipboard-data me-2"></i> Commandes
        </a>
        <a href="suivi_commande.php" class="active">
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
            <i class="bi bi-table text-success me-2"></i>
            Suivi des Commandes
        </h2>
        
        <?php if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show">
                <?php echo htmlspecialchars($flash['message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- Filtre de commande -->
        <div class="filter-card">
            <form method="GET" class="row g-3">
                <div class="col-md-8">
                    <label class="form-label">Sélectionner une commande</label>
                    <select name="commande" class="form-select" onchange="this.form.submit()">
                        <option value="">Toutes les commandes</option>
                        <?php foreach ($commandes as $cmd): ?>
                            <option value="<?php echo htmlspecialchars($cmd['HORD']); ?>" 
                                    <?php echo ($commande_id == $cmd['HORD']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cmd['HORD'] . ' - ' . $cmd['CNME'] . ' - ' . $cmd['HNAME']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <?php if ($commande_id): ?>
                        <a href="suivi_commande.php" class="btn btn-outline-secondary w-100">
                            <i class="bi bi-x-circle me-1"></i> Effacer le filtre
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <?php if ($commande_id && !empty($lignes)): ?>
            <!-- Information de la commande -->
            <div class="commande-info">
                <h5>Commande: <?php echo htmlspecialchars($lignes[0]['numero_commande']); ?></h5>
                <p class="mb-1"><strong>Client:</strong> <?php echo htmlspecialchars($lignes[0]['client']); ?></p>
                <p class="mb-1"><strong>Commercial:</strong> <?php echo htmlspecialchars($lignes[0]['commercial']); ?></p>
                <p class="mb-1"><strong>Date commande:</strong> <?php echo formatDate($lignes[0]['date_commande']); ?></p>
                <div class="mt-2">
                    <a href="details_commande.php?id=<?php echo $commande_id; ?>" class="btn btn-sm btn-primary me-2">
                        <i class="bi bi-eye me-1"></i> Voir détails
                    </a>
                    <a href="commandes.php" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i> Retour aux commandes
                    </a>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Tableau de suivi -->
        <div class="table-container">
            <?php if (empty($lignes)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-inbox display-1 text-muted mb-3"></i>
                    <h4>Aucune donnée à afficher</h4>
                    <p class="text-muted">
                        <?php echo $commande_id ? 'Aucune ligne trouvée pour cette commande.' : 'Sélectionnez une commande pour afficher le suivi.'; ?>
                    </p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-gamme table-bordered table-hover">
                        <thead>
                            <tr>
                                <th rowspan="2">#</th>
                                <th rowspan="2">Article</th>
                                <th rowspan="2">Désignation</th>
                                <th rowspan="2">Gamme</th>
                                <th rowspan="2">Qté<br>Commandée</th>
                                <th colspan="11" class="text-center">ÉTAPES DE PRODUCTION</th>
                                <th rowspan="2">Total<br>Réalisé</th>
                                <th rowspan="2">Reste</th>
                            </tr>
                            <tr>
                                <th class="etape-header etape-blanc">Blanc 10</th>
                                <th class="etape-header etape-decal">Décal 20</th>
                                <th class="etape-header etape-magasin">Magasin 30</th>
                                <th class="etape-header etape-decoration">Décoration 35</th>
                                <th class="etape-header etape-filet">Filet 65</th>
                                <th class="etape-header etape-lust">Lustrage 45</th>
                                <th class="etape-header etape-putois">Putoisage 40</th>
                                <th class="etape-header etape-four">Four 70</th>
                                <th class="etape-header etape-retirage">Retirage 80</th>
                                <th class="etape-header etape-emballage">Emballage 85</th>
                                <th class="etape-header etape-pal">P.A.L 90</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $totals = [
                                'commande' => 0,
                                'blanc_10' => 0,
                                'dec_20' => 0,
                                'magasin_30' => 0,
                                'decoration_35' => 0,
                                'filet_65' => 0,
                                'lust_45' => 0,
                                'putois_40' => 0,
                                'four_70' => 0,
                                'retirage_80' => 0,
                                'emballage_85' => 0,
                                'pal_90' => 0,
                                'realise' => 0
                            ];
                            ?>
                            
                            <?php foreach ($lignes as $ligne): 
                                $total_realise = $ligne['qte_blanc_10'] + $ligne['qte_dec_20'] + $ligne['qte_magasin_30'] + 
                                                $ligne['qte_decoration_35'] + $ligne['qte_filet_65'] + $ligne['qte_lust_45'] + 
                                                $ligne['qte_putois_40'] + $ligne['qte_four_70'] + $ligne['qte_retirage_80'] + 
                                                $ligne['qte_emballage_85'] + $ligne['qte_pal_90'];
                                $reste = $ligne['qte_commande'] - $total_realise;
                                
                                // Mettre à jour les totaux
                                $totals['commande'] += $ligne['qte_commande'];
                                $totals['blanc_10'] += $ligne['qte_blanc_10'];
                                $totals['dec_20'] += $ligne['qte_dec_20'];
                                $totals['magasin_30'] += $ligne['qte_magasin_30'];
                                $totals['decoration_35'] += $ligne['qte_decoration_35'];
                                $totals['filet_65'] += $ligne['qte_filet_65'];
                                $totals['lust_45'] += $ligne['qte_lust_45'];
                                $totals['putois_40'] += $ligne['qte_putois_40'];
                                $totals['four_70'] += $ligne['qte_four_70'];
                                $totals['retirage_80'] += $ligne['qte_retirage_80'];
                                $totals['emballage_85'] += $ligne['qte_emballage_85'];
                                $totals['pal_90'] += $ligne['qte_pal_90'];
                                $totals['realise'] += $total_realise;
                            ?>
                            <tr>
                                <td><?php echo $ligne['ligne']; ?></td>
                                <td><strong><?php echo htmlspecialchars($ligne['code_article']); ?></strong></td>
                                <td><?php echo htmlspecialchars($ligne['designation']); ?></td>
                                <td><span class="badge bg-secondary"><?php echo htmlspecialchars($ligne['gamme']); ?></span></td>
                                <td class="text-center"><strong><?php echo $ligne['qte_commande']; ?></strong></td>
                                
                                <!-- Colonnes des étapes -->
                                <!-- Colonnes des étapes -->
                                <td class="text-center">
                                    <span><?php echo (int)$ligne['qte_blanc_10']; ?></span>

                                </td>
                                
                                <td class="text-center">
                                    <span><?php echo (int)$ligne['qte_dec_20']; ?></span>
                                </td>
                                
                                <td class="text-center">
                                    <span><?php echo (int)$ligne['qte_magasin_30']; ?></span>
                                </td>
                                
                                <td class="text-center">
                                    <span><?php echo (int)$ligne['qte_decoration_35']; ?></span>
                                </td>
                                
                                <td class="text-center">
                                    <span><?php echo (int)$ligne['qte_filet_65']; ?></span>
                                </td>
                                
                                <td class="text-center">
                                    <span><?php echo (int)$ligne['qte_lust_45']; ?></span>
                                </td>
                                
                                <td class="text-center">
                                    <span><?php echo (int)$ligne['qte_putois_40']; ?></span>
                                </td>
                                
                                <td class="text-center">
                                    <span><?php echo (int)$ligne['qte_four_70']; ?></span>
                                </td>
                                
                                <td class="text-center">
                                    <span><?php echo (int)$ligne['qte_retirage_80']; ?></span>
                                </td>
                                
                                <td class="text-center">
                                    <span><?php echo (int)$ligne['qte_emballage_85']; ?></span>
                                </td>
                                
                                <td class="text-center">
                                    <span><?php echo (int)$ligne['qte_pal_90']; ?></span>
                                </td>
                                
                                <td class="text-center">
                                    <span class="badge bg-info"><?php echo $total_realise; ?></span>
                                </td>
                                
                                <td class="text-center">
                                    <span class="badge <?php echo $reste > 0 ? 'bg-warning' : 'bg-success'; ?>">
                                        <?php echo $reste; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            
                            <!-- Ligne des totaux -->
                            <tr class="total-row">
                                <td colspan="4" class="text-end"><strong>TOTAUX</strong></td>
                                <td class="text-center"><strong><?php echo $totals['commande']; ?></strong></td>
                                <td class="text-center"><strong><?php echo $totals['blanc_10']; ?></strong></td>
                                <td class="text-center"><strong><?php echo $totals['dec_20']; ?></strong></td>
                                <td class="text-center"><strong><?php echo $totals['magasin_30']; ?></strong></td>
                                <td class="text-center"><strong><?php echo $totals['decoration_35']; ?></strong></td>
                                <td class="text-center"><strong><?php echo $totals['filet_65']; ?></strong></td>
                                <td class="text-center"><strong><?php echo $totals['lust_45']; ?></strong></td>
                                <td class="text-center"><strong><?php echo $totals['putois_40']; ?></strong></td>
                                <td class="text-center"><strong><?php echo $totals['four_70']; ?></strong></td>
                                <td class="text-center"><strong><?php echo $totals['retirage_80']; ?></strong></td>
                                <td class="text-center"><strong><?php echo $totals['emballage_85']; ?></strong></td>
                                <td class="text-center"><strong><?php echo $totals['pal_90']; ?></strong></td>
                                <td class="text-center"><strong><?php echo $totals['realise']; ?></strong></td>
                                <td class="text-center">
                                    <strong class="<?php echo ($totals['commande'] - $totals['realise']) > 0 ? 'text-warning' : 'text-success'; ?>">
                                        <?php echo $totals['commande'] - $totals['realise']; ?>
                                    </strong>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <!-- Légende -->
                <div class="mt-4">
                    <h6><i class="bi bi-info-circle me-2"></i> Légende des étapes:</h6>
                    <div class="row">
                        <div class="col-auto mb-2">
                            <span class="badge etape-blanc">Blanc 10</span> <small>Blanc</small>
                        </div>
                        <div class="col-auto mb-2">
                            <span class="badge etape-decal">Décal 20</span> <small>Décalcomanie</small>
                        </div>
                        <div class="col-auto mb-2">
                            <span class="badge etape-magasin">Magasin 30</span> <small>Magasin</small>
                        </div>
                        <div class="col-auto mb-2">
                            <span class="badge etape-decoration">Décoration 35</span> <small>Décoration</small>
                        </div>
                        <div class="col-auto mb-2">
                            <span class="badge etape-filet">Filet 65</span> <small>Filet</small>
                        </div>
                        <div class="col-auto mb-2">
                            <span class="badge etape-lust">Lustrage 45</span> <small>Lustrage</small>
                        </div>
                        <div class="col-auto mb-2">
                            <span class="badge etape-putois">Putoisage 40</span> <small>Putoisage</small>
                        </div>
                        <div class="col-auto mb-2">
                            <span class="badge etape-four">Four 70</span> <small>Four</small>
                        </div>
                        <div class="col-auto mb-2">
                            <span class="badge etape-retirage">Retirage 80</span> <small>Retirage</small>
                        </div>
                        <div class="col-auto mb-2">
                            <span class="badge etape-emballage">Emballage 85</span> <small>Emballage</small>
                        </div>
                        <div class="col-auto mb-2">
                            <span class="badge etape-pal">P.A.L 90</span> <small>Prêt à livrer</small>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Validation des quantités
        document.querySelectorAll('.quantite-input').forEach(input => {
            input.addEventListener('change', function() {
                const max = parseInt(this.getAttribute('max'));
                const value = parseInt(this.value);
                
                if (value > max) {
                    alert('La quantité ne peut pas dépasser la quantité commandée (' + max + ')');
                    this.value = max;
                }
                
                if (value < 0) {
                    alert('La quantité ne peut pas être négative');
                    this.value = 0;
                }
            });
        });
    </script>
</body>
</html>