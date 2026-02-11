<?php
require_once '../includes/config.php';

// Vérifier que l'utilisateur est bien un client
if ($_SESSION['user_role'] !== 'client' || !isset($_SESSION['code_client'])) {
    header("Location: ../index.php");
    exit();
}

$pdo = getPDO();
$code_client = $_SESSION['code_client'];

// Récupérer les infos du client
$stmt_client = $pdo->prepare("SELECT c.*, com.SNAME as commercial_nom 
                               FROM client c 
                               LEFT JOIN commercial com ON c.CSAL = com.SSAL 
                               WHERE c.CCUST = ?");
$stmt_client->execute([$code_client]);
$client_info = $stmt_client->fetch();

if (!$client_info) {
    header("Location: ../logout.php");
    exit();
}

// CORRECTION ICI : Statistiques du client - Bien préparer et exécuter les requêtes
$stats = [];

// Total commandes
$stmt_total = $pdo->prepare("SELECT COUNT(*) FROM commande_entete WHERE HCUST = ?");
$stmt_total->execute([$code_client]);
$stats['total_commandes'] = $stmt_total->fetchColumn();

// En attente
$stmt_attente = $pdo->prepare("SELECT COUNT(*) FROM commande_entete WHERE HCUST = ? AND statut = 'En attente'");
$stmt_attente->execute([$code_client]);
$stats['en_attente'] = $stmt_attente->fetchColumn();

// En production
$stmt_production = $pdo->prepare("SELECT COUNT(*) FROM commande_entete WHERE HCUST = ? AND statut = 'En production'");
$stmt_production->execute([$code_client]);
$stats['en_production'] = $stmt_production->fetchColumn();

// Terminées
$stmt_terminees = $pdo->prepare("SELECT COUNT(*) FROM commande_entete WHERE HCUST = ? AND statut = 'Terminée'");
$stmt_terminees->execute([$code_client]);
$stats['terminees'] = $stmt_terminees->fetchColumn();

// Livrées
$stmt_livrees = $pdo->prepare("SELECT COUNT(*) FROM commande_entete WHERE HCUST = ? AND statut = 'Livrée'");
$stmt_livrees->execute([$code_client]);
$stats['livrees'] = $stmt_livrees->fetchColumn();

// CORRECTION ICI : Dernières commandes
$stmt_recentes = $pdo->prepare("
    SELECT ce.HORD, ce.HNAME, ce.statut, ce.HEDTE, ce.HSDTE, ce.HDTOT,
           (SELECT SUM(qte_commande) FROM commande_detail cd WHERE cd.HORD = ce.HORD) as total_pieces
    FROM commande_entete ce
    WHERE ce.HCUST = ?
    ORDER BY ce.HEDTE DESC 
    LIMIT 5
");
$stmt_recentes->execute([$code_client]);
$commandes_recentes = $stmt_recentes->fetchAll();

$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Espace Client - Suivi Commandes</title>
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
  #d4804f 100%
  );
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
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            border-left: 5px solid;
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-card.total { border-left-color: #3498db; }
        .stat-card.attente { border-left-color: #ffc107; }
        .stat-card.production { border-left-color: #0dcaf0; }
        .stat-card.termine { border-left-color: #2ecc71; }
        .stat-card.livre { border-left-color: #6f42c1; }
        .stat-value {
            font-size: 32px;
            font-weight: 700;
            margin: 10px 0;
        }
        .client-info {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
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

    <small>
        <strong>Société:</strong> <?php echo htmlspecialchars($client_info['CNME']); ?><br>
        <strong>Code:</strong> <?php echo htmlspecialchars($client_info['CCUST']); ?>
    </small>

</div>

        
        <!-- Menu client -->
        <a href="index.php" class="active">
            <i class="bi bi-speedometer2 me-2"></i> Dashboard
        </a>
        <a href="commandes.php">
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
        
        <!-- Informations client -->
        <div class="client-info mb-4">
            <div class="row">
                <div class="col-md-6">
                    <h5>Informations Société</h5>
                    <p class="mb-1"><strong>Nom:</strong> <?php echo htmlspecialchars($client_info['CNME']); ?></p>
                    <p class="mb-1"><strong>Code client:</strong> <?php echo htmlspecialchars($client_info['CCUST']); ?></p>
                    <p class="mb-1"><strong>Type client:</strong> <span class="badge bg-info"><?php echo htmlspecialchars($client_info['type_client']); ?></span></p>
                </div>
                <div class="col-md-6">
                    <h5>Commercial assigné</h5>
                    <?php if ($client_info['commercial_nom']): ?>
                        <p class="mb-1"><strong>Nom:</strong> <?php echo htmlspecialchars($client_info['commercial_nom']); ?></p>
                        <p class="mb-1"><strong>Code:</strong> <?php echo htmlspecialchars($client_info['CSAL']); ?></p>
                    <?php else: ?>
                        <p class="text-muted">Aucun commercial assigné</p>
                    <?php endif; ?>
                    <p class="mb-1"><strong>Téléphone:</strong> <?php echo htmlspecialchars($client_info['CREF05'] ?: 'Non renseigné'); ?></p>
                </div>
            </div>
        </div>
        
        <!-- Stats Cards -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="stat-card total">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="bi bi-clipboard-data text-primary" style="font-size: 28px;"></i>
                        </div>
                        <div>
                            <div class="stat-value"><?php echo $stats['total_commandes']; ?></div>
                            <div class="text-muted">Total commandes</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="stat-card attente">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="bi bi-clock-history text-warning" style="font-size: 28px;"></i>
                        </div>
                        <div>
                            <div class="stat-value"><?php echo $stats['en_attente']; ?></div>
                            <div class="text-muted">En attente</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="stat-card production">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="bi bi-gear text-info" style="font-size: 28px;"></i>
                        </div>
                        <div>
                            <div class="stat-value"><?php echo $stats['en_production']; ?></div>
                            <div class="text-muted">En production</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 mb-3">
                <div class="stat-card termine">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="bi bi-check-circle text-success" style="font-size: 28px;"></i>
                        </div>
                        <div>
                            <div class="stat-value"><?php echo $stats['terminees'] + $stats['livrees']; ?></div>
                            <div class="text-muted">Terminées/Livrées</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Dernières Commandes -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="bi bi-clock-history me-2"></i>
                    Dernières Commandes
                </h5>
                <a href="commandes.php" class="btn btn-sm btn-primary">
                    <i class="bi bi-list-ul me-1"></i> Toutes mes commandes
                </a>
            </div>
            <div class="card-body">
                <?php if (empty($commandes_recentes)): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-inbox display-4 text-muted mb-3"></i>
                        <h5>Aucune commande</h5>
                        <p class="text-muted">Vous n'avez pas encore passé de commande.</p>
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
                                <?php foreach ($commandes_recentes as $cmd): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($cmd['HORD']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($cmd['HNAME']); ?></td>
                                    <td><?php echo formatDate($cmd['HEDTE']); ?></td>
                                    <td><?php echo formatDate($cmd['HSDTE']); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo $cmd['total_pieces'] ?: 0; ?> pièces</span></td>
                                    <td><strong><?php echo number_format($cmd['HDTOT'], 0, ',', ' '); ?> DT</strong></td>
                                    <td>
                                        <?php
                                        $badge_class = 'bg-warning';
                                        if ($cmd['statut'] == 'En production') $badge_class = 'bg-info';
                                        if ($cmd['statut'] == 'Terminée') $badge_class = 'bg-success';
                                        if ($cmd['statut'] == 'Livrée') $badge_class = 'bg-primary';
                                        ?>
                                        <span class="badge <?php echo $badge_class; ?>">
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
  
<!-- Bouton Chat -->
<button id="chatBtn" class="btn btn-warning rounded-circle position-fixed" style="bottom:20px; right:20px; width:60px; height:60px; font-size:24px;">
  💬
</button>

<!-- Chatbox -->
<div id="chatBox" class="card position-fixed" style="bottom:90px; right:20px; width:350px; display:none; z-index:9999;">
  <div class="card-header bg-warning text-white">Assistant</div>
  <div class="alert alert-light border rounded shadow-sm mb-2">
    👋 <strong>Bonjour et bienvenue !</strong><br>
    Je suis là pour vous aider concernant :<br>
    📦 le suivi de vos commandes<br>
    🛒 vos commandes<br>
    🫖 nos produits<br>
    <small class="text-muted">❗ Merci de poser uniquement des questions liées à ces services.</small>
</div>


  <div id="messages" class="card-body" style="height:250px; overflow-y:auto;"></div>
  <div id="quickQuestions" style="display:flex; flex-wrap:wrap; gap:6px; margin-bottom:6px;">
        <div class="quick-bubble" onclick="quickAsk('Mes commandes')">Mes commandes</div>
        <div class="quick-bubble" onclick="quickAsk('Combien de commandes')">Combien🛒 ?</div>
        <div class="quick-bubble" onclick="quickAsk('Suivi commandes')">Suivi📦</div>
        <div class="quick-bubble" onclick="quickAsk('Produits')">Produits🫖</div>
    </div>
  <div class="card-footer">
     
    <div class="input-group">
      <input type="text" id="userMessage" class="form-control" placeholder="Posez votre question...">
      <button class="btn btn-primary" onclick="sendMessage()"><i class="bi bi-send-fill"></i></button>
    </div>
  </div>
  
</div>
</div>

</div>
        </div>
    </div>
    <style>
.quick-bubble {
    background-color: #ffffff; /* لون الفقاعة أبيض مثل الرسائل */
    color: #212529;
    border-radius: 15px;
    padding: 8px 14px;
    font-size: 0.9rem;
    cursor: pointer;
    border: 1px solid #dee2e6; /* حدود خفيفة */
    box-shadow: 0 1px 2px rgba(0,0,0,0.1);
    transition: all 0.2s ease;
}
.quick-bubble:hover {
    background-color: #f1f3f5; /* ظل خفيف عند المرور */
    transform: translateY(-1px);
}
.quick-bubble:active {
    transform: translateY(0);
    background-color: #e9ecef;
}
</style>
    
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.getElementById("chatBtn").onclick = () => {
  let box = document.getElementById("chatBox");
  box.style.display = box.style.display === "none" ? "block" : "none";
};

function sendMessage() {
  let msg = document.getElementById("userMessage").value;
  if(msg.trim() === "") return;

  document.getElementById("messages").innerHTML += 
    "<p><b>Vous:</b> " + msg + "</p>";

  fetch("chatbot.php", {
    method: "POST",
    headers: {"Content-Type": "application/x-www-form-urlencoded"},
    body: "message=" + encodeURIComponent(msg)
  })
  .then(res => res.text())
  .then(data => {
    document.getElementById("messages").innerHTML += 
      "<p><b>Chat:</b> " + data + "</p>";

    let messages = document.getElementById("messages");
    messages.scrollTop = messages.scrollHeight;
  });

  document.getElementById("userMessage").value = "";
}

/* ✅ هذي اللي تخليك تبعث بالـ Enter */
document.getElementById("userMessage").addEventListener("keydown", function(e){
  if(e.key === "Enter"){
    e.preventDefault();
    sendMessage();
  }
});
function quickAsk(text){
    document.getElementById("userMessage").value = text;
    sendMessage();
    document.getElementById("quickQuestions").style.display = "none"; // يختفي بعد أول سؤال
}
</script>


</body>
</html>