<?php
require_once 'includes/config.php';

// Si déjà connecté, rediriger
if (isLoggedIn()) {
    header("Location: " . ($_SESSION['user_role'] == 'client' ? "client/index.php" : "index.php"));
    exit();
}

$message = "";
$message_type = "";
$form_data = $_POST ?? [];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register'])) {
    // Récupérer données essentielles seulement (basées sur votre table)
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $telephone = trim($_POST['telephone']);
    $societe = trim($_POST['societe']);
    
    // Ces champs sont optionnels si votre table les supporte
    $ville = trim($_POST['ville'] ?? '');
    
    $pdo = getPDO();
    
    // Validation simple
    $errors = [];
    
    if (empty($nom)) $errors[] = "Le nom est requis";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Email invalide";
    if (empty($password) || strlen($password) < 6) $errors[] = "Le mot de passe doit avoir au moins 6 caractères";
    if ($password !== $confirm_password) $errors[] = "Les mots de passe ne correspondent pas";
    if (empty($telephone)) $errors[] = "Le téléphone est requis";
    if (empty($societe)) $errors[] = "Le nom de la société est requis";
    
    if (empty($errors)) {
        try {
            // Vérifier email unique
            $check = $pdo->prepare("SELECT id_utilisateur FROM utilisateurs WHERE email = ?");
            $check->execute([$email]);
            
            if ($check->fetch()) {
                $message = "Cet email est déjà utilisé!";
                $message_type = "danger";
            } else {
                // COMMENCER LA TRANSACTION
                $pdo->beginTransaction();
                
                // 1. D'ABORD générer le code client
                $last_num = $pdo->query("
    SELECT MAX(CAST(SUBSTRING(CCUST, 5) AS UNSIGNED)) 
    FROM client
")->fetchColumn();

$new_num = $last_num ? $last_num + 1 : 1;

$code_client = 'CLI-' . str_pad($new_num, 4, '0', STR_PAD_LEFT);

                
                $code_client = 'CLI-' . str_pad($new_num, 4, '0', STR_PAD_LEFT);
                
                // 2. D'ABORD insérer le client (avec seulement les colonnes qui existent)
                $com = $pdo->query("SELECT SSAL FROM commercial WHERE actif = 1 LIMIT 1")->fetch();
                $code_com = $com ? $com['SSAL'] : '999999';
                
                // REQUÊTE SIMPLIFIÉE - Adaptée à votre table
                $sql_client = "INSERT INTO client (CCUST, CNME, CSAL, CREF05, type_client, actif, date_creation) 
                              VALUES (?, ?, ?, ?, 'LOCM', 0, NOW())";
                
                $stmt_client = $pdo->prepare($sql_client);
                $client_inserted = $stmt_client->execute([
                    $code_client, $societe, $code_com, $telephone
                ]);
                
                if (!$client_inserted) {
                    throw new Exception("Erreur lors de la création du client");
                }
                
                // 3. ENSUITE insérer l'utilisateur avec le code_client
                $hashed_pwd = hashPassword($password);
                
                $sql_user = "INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role, actif, code_client, date_creation) 
                            VALUES (?, ?, ?, ?, 'client', 0, ?, NOW())";
                
                $stmt_user = $pdo->prepare($sql_user);
                $user_inserted = $stmt_user->execute([
                    $nom, $prenom, $email, $hashed_pwd, $code_client
                ]);
                
                if (!$user_inserted) {
                    throw new Exception("Erreur lors de la création de l'utilisateur");
                }
                
                // VALIDER LA TRANSACTION
                $pdo->commit();
                
                $message = "🎉 Inscription réussie ! Votre compte (code: $code_client) est en attente de validation par l'administrateur.";
                $message_type = "success";
                
                // Réinitialiser le formulaire
                $form_data = [];
            }
        } catch (Exception $e) {
            // ANNULER LA TRANSACTION EN CAS D'ERREUR
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            
            $message = "Erreur lors de l'inscription: " . $e->getMessage();
            $message_type = "danger";
            
            // DEBUG - Afficher l'erreur SQL
            error_log("Erreur inscription: " . $e->getMessage());
        }
    } else {
        $message = implode("<br>", $errors);
        $message_type = "danger";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - Tunisie Porcelaine</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        
        * {
            font-family: 'Poppins', sans-serif;
        }
        
        .gradient-bg {
            background: linear-gradient(135deg, #000000 0%, #1a1a2e 25%, #16213e 50%, #0f3460 75%, #e94560 100%);
            background-size: 400% 400%;
            animation: gradientAnimation 15s ease infinite;
        }
        
        @keyframes gradientAnimation {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        
        .glass-effect {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.15);
        }
        
        .input-focus:focus {
            box-shadow: 0 0 0 3px rgba(233, 69, 96, 0.2);
            border-color: #e94560;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #e94560, #f97316);
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(233, 69, 96, 0.3);
        }
        
        .floating {
            animation: floating 3s ease-in-out infinite;
        }
        
        @keyframes floating {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
            100% { transform: translateY(0px); }
        }
    </style>
</head>
<body class="gradient-bg min-h-screen flex items-center justify-center p-4">
    <!-- Effets décoratifs -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <?php for($i = 0; $i < 10; $i++): ?>
        <div class="absolute rounded-full floating"
             style="width: <?php echo rand(30, 80); ?>px; 
                    height: <?php echo rand(30, 80); ?>px;
                    background: rgba(233, 69, 96, <?php echo rand(5, 15)/100; ?>);
                    top: <?php echo rand(0, 100); ?>%;
                    left: <?php echo rand(0, 100); ?>%;
                    animation-delay: <?php echo $i * 0.3; ?>s;"></div>
        <?php endfor; ?>
    </div>
    
    <div class="container mx-auto max-w-4xl relative z-10">
        <!-- Carte principale -->
        <div class="glass-effect rounded-3xl shadow-2xl overflow-hidden">
            <div class="grid grid-cols-1 lg:grid-cols-2">
                <!-- Colonne gauche - Présentation -->
                <div class="p-8 lg:p-10 bg-gradient-to-br from-gray-900 to-black">
                    
                        <!-- Logo -->
                        
                    <div class="flex flex-col items-center text-center mb-8">
                        
                        <img 
        src="images/logooo.jpeg" 
        alt="Logo Tunisie Porcelaine"
        class="w-70 h-70 mb-4 rounded-2xl bg-white/80 p-2 shadow-lg
object-contain logo-glow ">
                        <p class="text-gray-400">Inscription Client</p>
                    </div>
                    
                    <!-- Avantages -->
                    <div class="space-y-4">
                        <div class="flex items-center">
                            <div class="w-10 h-10 rounded-full bg-green-600/20 flex items-center justify-center mr-3">
                                <i class="fas fa-check text-green-400"></i>
                            </div>
                            <div>
                                <h4 class="font-medium text-white">Validation rapide</h4>
                                <p class="text-sm text-gray-400">Sous 48h maximum</p>
                            </div>
                        </div>
                        
                        <div class="flex items-center">
                            <div class="w-10 h-10 rounded-full bg-blue-600/20 flex items-center justify-center mr-3">
                                <i class="fas fa-shield-alt text-blue-400"></i>
                            </div>
                            <div>
                                <h4 class="font-medium text-white">Compte sécurisé</h4>
                                <p class="text-sm text-gray-400">Données cryptées</p>
                            </div>
                        </div>
                        
                        <div class="flex items-center">
                            <div class="w-10 h-10 rounded-full bg-purple-600/20 flex items-center justify-center mr-3">
                                <i class="fas fa-headset text-purple-400"></i>
                            </div>
                            <div>
                                <h4 class="font-medium text-white">Support dédié</h4>
                                <p class="text-sm text-gray-400">Assistance 6j/7</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Information -->
                    <div class="mt-8 p-4 bg-gray-800/50 rounded-lg">
                        <p class="text-sm text-gray-300">
                            <i class="fas fa-info-circle text-orange-400 mr-2"></i>
                            Votre compte sera activé après validation par l'administrateur.
                        </p>
                    </div>
                </div>
                
                <!-- Colonne droite - Formulaire -->
                <div class="p-8 lg:p-10 bg-white">
                    <h2 class="text-2xl font-bold text-gray-800 mb-2">Créer un compte</h2>
                    <p class="text-gray-600 mb-6">Remplissez le formulaire ci-dessous</p>
                    
                    <?php if ($message): ?>
                        <div class="mb-6 p-4 rounded-lg 
                            <?php echo $message_type == 'success' ? 
                                'bg-green-50 border border-green-200 text-green-700' : 
                                'bg-red-50 border border-red-200 text-red-700'; ?>">
                            <div class="flex items-center">
                                <i class="<?php echo $message_type == 'success' ? 
                                    'fas fa-check-circle' : 
                                    'fas fa-exclamation-triangle'; ?> mr-3"></i>
                                <span><?php echo $message; ?></span>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" class="space-y-6" id="registrationForm">
                        <input type="hidden" name="register" value="1">
                        
                        <!-- Nom et Prénom -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-gray-700 text-sm font-medium mb-2">
                                    Nom <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="nom" required
                                       class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-lg 
                                              input-focus focus:outline-none focus:border-orange-500 transition-all duration-300"
                                       value="<?php echo htmlspecialchars($form_data['nom'] ?? ''); ?>"
                                       placeholder="Votre nom">
                            </div>
                            
                            <div>
                                <label class="block text-gray-700 text-sm font-medium mb-2">
                                    Prénom
                                </label>
                                <input type="text" name="prenom"
                                       class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-lg 
                                              input-focus focus:outline-none focus:border-orange-500 transition-all duration-300"
                                       value="<?php echo htmlspecialchars($form_data['prenom'] ?? ''); ?>"
                                       placeholder="Votre prénom">
                            </div>
                        </div>
                        
                        <!-- Email -->
                        <div>
                            <label class="block text-gray-700 text-sm font-medium mb-2">
                                Email <span class="text-red-500">*</span>
                            </label>
                            <input type="email" name="email" required
                                   class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-lg 
                                          input-focus focus:outline-none focus:border-orange-500 transition-all duration-300"
                                   value="<?php echo htmlspecialchars($form_data['email'] ?? ''); ?>"
                                   placeholder="votre@email.com">
                        </div>
                        
                        <!-- Mot de passe -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-gray-700 text-sm font-medium mb-2">
                                    Mot de passe <span class="text-red-500">*</span>
                                </label>
                                <input type="password" name="password" required minlength="6"
                                       class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-lg 
                                              input-focus focus:outline-none focus:border-red-500 transition-all duration-300"
                                       placeholder="●●●●●●●●"
                                       id="password">
                                <p class="text-gray-500 text-xs mt-1">Minimum 6 caractères</p>
                            </div>
                            
                            <div>
                                <label class="block text-gray-700 text-sm font-medium mb-2">
                                    Confirmer <span class="text-red-500">*</span>
                                </label>
                                <input type="password" name="confirm_password" required minlength="6"
                                       class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-lg 
                                              input-focus focus:outline-none focus:border-red-500 transition-all duration-300"
                                       placeholder="●●●●●●●●"
                                       id="confirm_password">
                            </div>
                        </div>
                        
                        <!-- Société -->
                        <div>
                            <label class="block text-gray-700 text-sm font-medium mb-2">
                                Nom de la société <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="societe" required
                                   class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-lg 
                                          input-focus focus:outline-none focus:border-blue-500 transition-all duration-300"
                                   value="<?php echo htmlspecialchars($form_data['societe'] ?? ''); ?>"
                                   placeholder="Ex: CARREFOUR MARKET">
                        </div>
                        
                        <!-- Téléphone et Ville -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-gray-700 text-sm font-medium mb-2">
                                    Téléphone <span class="text-red-500">*</span>
                                </label>
                                <input type="tel" name="telephone" required
                                       class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-lg 
                                              input-focus focus:outline-none focus:border-blue-500 transition-all duration-300"
                                       value="<?php echo htmlspecialchars($form_data['telephone'] ?? ''); ?>"
                                       placeholder="+216 12 345 678">
                            </div>
                            
                            <div>
                                <label class="block text-gray-700 text-sm font-medium mb-2">
                                    Ville
                                </label>
                                <input type="text" name="ville"
                                       class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-lg 
                                              input-focus focus:outline-none focus:border-blue-500 transition-all duration-300"
                                       value="<?php echo htmlspecialchars($form_data['ville'] ?? ''); ?>"
                                       placeholder="Votre ville">
                            </div>
                        </div>
                        
                        <!-- Bouton d'inscription -->
                        <button type="submit" 
                                class="w-full btn-primary text-white py-3 px-4 rounded-lg font-medium">
                            <i class="fas fa-user-plus mr-2"></i>
                            S'inscrire maintenant
                        </button>
                        
                        <!-- Lien vers login -->
                        <div class="text-center pt-4 border-t border-gray-200">
                            <p class="text-gray-600">
                                Déjà un compte ? 
                                <a href="index.php" class="text-orange-600 hover:text-orange-700 font-medium">
                                    Se connecter
                                </a>
                            </p>
                        </div>
                    </form>
                    
                    <!-- Contact -->
                    <div class="mt-8 p-4 bg-gray-50 rounded-lg">
                        <h4 class="font-medium text-gray-800 mb-3">
                            <i class="fas fa-headset text-orange-500 mr-2"></i>
                            Besoin d'aide ?
                        </h4>
                        <div class="space-y-2">
                            <p class="text-sm text-gray-600">
                                <i class="fas fa-phone-alt text-gray-400 mr-2"></i>
                                <strong>Support:</strong> +216 70 123 456
                            </p>
                            <p class="text-sm text-gray-600">
                                <i class="fas fa-envelope text-gray-400 mr-2"></i>
                                <strong>Email:</strong> contact@tunisie-porcelaine.com
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="mt-6 text-center">
            <p class="text-gray-400 text-sm">
                © 2026 Tunisie Porcelaine - 
                <a href="https://www.tunisie-porcelaine.com" target="_blank" 
                   class="text-orange-400 hover:text-orange-300 transition-colors">
                    www.tunisie-porcelaine.com
                </a>
            </p>
        </div>
    </div>
    
    <!-- Scripts -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Validation des mots de passe en temps réel
            const password = document.getElementById('password');
            const confirmPassword = document.getElementById('confirm_password');
            
            function validatePasswords() {
                if (password.value && confirmPassword.value) {
                    if (password.value !== confirmPassword.value) {
                        confirmPassword.style.borderColor = '#ef4444';
                        confirmPassword.style.boxShadow = '0 0 0 3px rgba(239, 68, 68, 0.1)';
                        return false;
                    } else {
                        confirmPassword.style.borderColor = '#10b981';
                        confirmPassword.style.boxShadow = '0 0 0 3px rgba(16, 185, 129, 0.1)';
                        return true;
                    }
                }
                return true;
            }
            
            password.addEventListener('input', validatePasswords);
            confirmPassword.addEventListener('input', validatePasswords);
            
            // Validation avant soumission
            const form = document.getElementById('registrationForm');
            form.addEventListener('submit', function(e) {
                if (!validatePasswords()) {
                    e.preventDefault();
                    alert('Les mots de passe ne correspondent pas.');
                    confirmPassword.focus();
                    return false;
                }
                
                // Vérifier les champs obligatoires
                const requiredFields = form.querySelectorAll('[required]');
                let missingFields = [];
                
                requiredFields.forEach(field => {
                    if (!field.value.trim()) {
                        missingFields.push(field.name);
                    }
                });
                
                if (missingFields.length > 0) {
                    e.preventDefault();
                    alert('Veuillez remplir tous les champs obligatoires (*).');
                    return false;
                }
                
                return true;
            });
        });
    </script>
</body>
</html>