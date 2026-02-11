<?php
require_once '../includes/config.php';
checkRole('admin');

$pdo = getPDO();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $code_client = cleanInput($_POST['code_client']);
    $action = cleanInput($_POST['action']);
    
    if ($action === 'activer') {
        $stmt = $pdo->prepare("UPDATE client SET actif = 1 WHERE CCUST = ?");
        $stmt->execute([$code_client]);
        
        $stmt_user = $pdo->prepare("UPDATE utilisateurs SET actif = 1 WHERE code_client = ?");
        $stmt_user->execute([$code_client]);
        
        setFlashMessage('success', 'Client activé avec succès!');
    } elseif ($action === 'refuser') {
        
        $pdo->prepare("DELETE FROM utilisateurs WHERE code_client = ?")->execute([$code_client]);
        $pdo->prepare("DELETE FROM client WHERE CCUST = ?")->execute([$code_client]);
        setFlashMessage('success', 'Inscription refusée et supprimée!');
    }
    
    header("Location: validation_clients.php");
    exit();
}

$clients_en_attente = $pdo->query("
    SELECT c.*, u.email, u.nom, u.prenom, u.date_creation as date_inscription,
           com.SNAME as commercial_nom
    FROM client c
    JOIN utilisateurs u ON c.CCUST = u.code_client
    LEFT JOIN commercial com ON c.CSAL = com.SSAL
    WHERE c.actif = 0
    ORDER BY u.date_creation DESC
")->fetchAll();

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validation Clients - Administration</title>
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
        .badge-attente {
            background: #ffc107;
            color: #000;
        }
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 15px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            border-left: 4px solid;
            text-align: center;
        }
        .stat-card.attente { border-left-color: #ffc107; }
        .stat-value {
            font-size: 24px;
            font-weight: bold;
            margin: 5px 0;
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
        <a href="validation_clients.php" class="active">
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
            <i class="bi bi-shield-check text-warning me-2"></i>
            Validation des Clients
        </h2>
        
        <?php if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show">
                <?php echo htmlspecialchars($flash['message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="stat-card attente">
                    <div class="stat-value"><?php echo count($clients_en_attente); ?></div>
                    <div class="text-muted">Clients en attente</div>
                </div>
            </div>
        </div>
        
        <div class="alert alert-info mb-4">
            <h6><i class="bi bi-info-circle me-2"></i> Information</h6>
            <p class="mb-0">Cette page permet de valider ou refuser les inscriptions des clients. Une fois validé, le client pourra se connecter à son espace.</p>
        </div>
        
        <div class="table-container">
            <?php if (empty($clients_en_attente)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-check-circle display-1 text-success mb-3"></i>
                    <h4>Aucun client en attente</h4>
                    <p class="text-muted">Tous les clients ont été validés.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Société</th>
                                <th>Contact</th>
                                <th>Email</th>
                                <th>Commercial</th>
                                <th>Type</th>
                                <th>Téléphone</th>
                                <th>Date Inscription</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($clients_en_attente as $client): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($client['CCUST']); ?></strong></td>
                                <td><?php echo htmlspecialchars($client['CNME']); ?></td>
                                <td>
                                    <?php echo htmlspecialchars($client['prenom'] . ' ' . $client['nom']); ?>
                                </td>
                                <td><?php echo htmlspecialchars($client['email']); ?></td>
                                <td>
                                    <?php if ($client['commercial_nom']): ?>
                                        <span class="badge bg-info"><?php echo htmlspecialchars($client['commercial_nom']); ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Non assigné</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($client['type_client']); ?></span>
                                </td>
                                <td><?php echo htmlspecialchars($client['CREF05'] ?: 'Non renseigné'); ?></td>
                                <td><?php echo formatDate($client['date_inscription'], 'd/m/Y H:i'); ?></td>
                                <td><span class="badge badge-attente">En attente</span></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="code_client" value="<?php echo $client['CCUST']; ?>">
                                            <input type="hidden" name="action" value="activer">
                                            <button type="submit" class="btn btn-success" 
                                                    onclick="return confirm('Valider l\\'inscription de <?php echo addslashes($client['CNME']); ?> ?')">
                                                <i class="bi bi-check-circle"></i> Valider
                                            </button>
                                        </form>
                                        
                                        <form method="POST" class="d-inline ms-1">
                                            <input type="hidden" name="code_client" value="<?php echo $client['CCUST']; ?>">
                                            <input type="hidden" name="action" value="refuser">
                                            <button type="submit" class="btn btn-danger" 
                                                    onclick="return confirm('Refuser et supprimer l\\'inscription de <?php echo addslashes($client['CNME']); ?> ?')">
                                                <i class="bi bi-x-circle"></i> Refuser
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="mt-3 text-muted">
                    <small><i class="bi bi-info-circle me-1"></i> <?php echo count($clients_en_attente); ?> client(s) en attente de validation</small>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>