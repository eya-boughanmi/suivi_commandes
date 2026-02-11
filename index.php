<?php
require_once 'includes/config.php';


redirectIfLoggedIn();

$error = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = cleanInput($_POST['email']);
    $password = $_POST['password'];
    
    $pdo = getPDO();
    
    $sql = "SELECT u.*, c.SSAL as code_commercial, cl.CCUST as code_client 
            FROM utilisateurs u
            LEFT JOIN commercial c ON u.code_commercial = c.SSAL
            LEFT JOIN client cl ON u.code_client = cl.CCUST
            WHERE u.email = ? AND u.actif = 1";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && verifyPassword($password, $user['mot_de_passe'])) {
        $_SESSION['user_id'] = $user['id_utilisateur'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_nom'] = $user['nom'];
        $_SESSION['user_prenom'] = $user['prenom'];
        $_SESSION['user_email'] = $user['email'];
        
        if ($user['role'] == 'commercial') {
            $_SESSION['code_commercial'] = $user['code_commercial'];
        } elseif ($user['role'] == 'client') {
            $_SESSION['code_client'] = $user['code_client'];
        }
        
        // Redirection selon le rôle
        if ($user['role'] == 'admin') {
            header("Location: admin/index.php");
        } elseif ($user['role'] == 'commercial') {
            header("Location: commercial/index.php");
        } elseif ($user['role'] == 'client') {
            header("Location: client/index.php");
        }
        exit();
    } else {
        $error = "Email ou mot de passe incorrect!";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Tunisie Porcelaine</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Animate.css -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        
        * {
            font-family: 'Poppins', sans-serif;
        }
        
        .gradient-bg {
            background: linear-gradient(135deg, #000000 0%, #161625 25%, #151d34 50%, #0d071f 75%, #340e00 100%);
            background-size: 400% 400%;
            animation: gradientAnimation 15s ease infinite;
        }
        
        @keyframes gradientAnimation {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        
        .card-hover {
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            transform-style: preserve-3d;
        }
        
        .card-hover:hover {
            transform: translateY(-10px) rotateX(5deg);
            box-shadow: 0 20px 40px rgba(233, 69, 96, 0.3);
        }
        
        .floating {
            animation: floating 3s ease-in-out infinite;
        }
        
        @keyframes floating {
            0% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-15px) rotate(5deg); }
            100% { transform: translateY(0px) rotate(0deg); }
        }
        
        .pulse {
            animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        
        .logo-glow {
            filter: drop-shadow(0 0 10px rgba(233, 69, 96, 0.7));
        }
        
        .glass-effect {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .slide-in {
            animation: slideIn 0.8s ease-out;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .typewriter {
            overflow: hidden;
            border-right: .15em solid #e94560;
            white-space: nowrap;
            margin: 0 auto;
            letter-spacing: .15em;
            animation: typing 3.5s steps(40, end), blink-caret .75s step-end infinite;
        }
        
        @keyframes typing {
            from { width: 0 }
            to { width: 100% }
        }
        
        @keyframes blink-caret {
            from, to { border-color: transparent }
            50% { border-color: #e94560; }
        }
        
        .vasele-icon {
            filter: drop-shadow(0 0 8px rgba(255, 255, 255, 0.5));
            transition: all 0.5s ease;
        }
        
        .vasele-icon:hover {
            transform: scale(1.1) rotate(10deg);
            filter: drop-shadow(0 0 12px rgba(233, 69, 96, 0.8));
        }
    </style>
</head>
<body class="gradient-bg min-h-screen flex items-center justify-center p-4">
    <!-- Icônes de vaisselle flottantes -->
    <div class="absolute inset-0 overflow-hidden">
        
        
        
        <!-- Tasse -->
        <div class="absolute floating vasele-icon"
             style="width: 10px; height: 10px; bottom: 20%; left: 90%; animation-delay: 1.2s;">
            <i class="fas fa-mug-hot text-cyan-300 text-5xl"></i>
        </div>
        
        <!-- Bol -->
        <div class="absolute floating vasele-icon"
             style="width: 10px; height: 70px; bottom: 15%; right: 95%; animation-delay: 1.5s;">
            <i class="fas fa-bowl-rice text-emerald-300 text-6xl"></i>
        </div>
        
        <!-- Verre -->
        <div class="absolute floating vasele-icon"
             style="width: 40px; height: 40px; top: 20%; left: 93%; animation-delay: 1.8s;">
            <i class="fas fa-wine-glass-alt text-blue-300 text-3xl"></i>
        </div>
        
        
        
        
        
        
    </div>
    
    <div class="container mx-auto max-w-6xl relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 items-center">
            <!-- Section gauche - Présentation -->
            <div class="slide-in">
                <!-- Logo Tunisie Porcelaine -->
                <div class="flex flex-col items-center mb-8">
                    
                    <img 
        src="images/logo.png" 
        alt="Logo Tunisie Porcelaine"
        class="w-70 h-auto mb-2 "
    >
                    
                
                    
                </div>
                
                <!-- Texte d'accroche -->
                <div class="glass-effect rounded-2xl p-6 mb-6">
                    <h2 class="text-2xl font-bold text-white mb-4">
                        <i class="fas fa-award text-yellow-400 mr-2"></i>
                        Excellence Artisanale
                    </h2>
                    <p class="text-gray-300 mb-4">
                        Depuis près de 40 ans, Tunisie Porcelaine maîtrise l'art de créer 
                        des pièces d'exception. Notre porcelaine fine allie tradition 
                        artisanale et innovation technologique pour des produits 
                        d'une qualité inégalée.
                    </p>
                    <div class="flex items-center space-x-4">
                        <div class="flex items-center space-x-2">
                            <div class="w-3 h-3 bg-green-400 rounded-full pulse"></div>
                            <span class="text-green-300 font-medium">Made in Tunisia</span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <div class="w-3 h-3 bg-blue-400 rounded-full pulse" style="animation-delay: 0.5s"></div>
                            <span class="text-blue-300 font-medium">Export mondial</span>
                        </div>
                    </div>
                </div>
                
                <!-- Cartes d'information animées -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
                    <!-- Carte 1 -->
                    <div class="card-hover glass-effect rounded-xl p-4 flex items-center space-x-3">
                        <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-cyan-400 rounded-lg flex items-center justify-center">
                            <i class="fas fa-industry text-white text-xl"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-white">Production</h3>
                            <p class="text-sm text-gray-300">100% Tunisienne</p>
                        </div>
                    </div>
                    
                    <!-- Carte 2 -->
                    <div class="card-hover glass-effect rounded-xl p-4 flex items-center space-x-3">
                        <div class="w-12 h-12 bg-gradient-to-br from-green-500 to-emerald-400 rounded-lg flex items-center justify-center">
                            <i class="fas fa-leaf text-white text-xl"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-white">Écologique</h3>
                            <p class="text-sm text-gray-300">Matériaux naturels</p>
                        </div>
                    </div>
                    
                    <!-- Carte 3 -->
                    <div class="card-hover glass-effect rounded-xl p-4 flex items-center space-x-3">
                        <div class="w-12 h-12 bg-gradient-to-br from-purple-500 to-pink-400 rounded-lg flex items-center justify-center">
                            <i class="fas fa-truck text-white text-xl"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-white">Livraison</h3>
                            <p class="text-sm text-gray-300">Dans 50+ pays</p>
                        </div>
                    </div>
                </div>
                
                <!-- Statistiques -->
                <div class="glass-effect rounded-2xl p-6">
                    <h3 class="text-xl font-bold text-white mb-4">Notre Chiffres Clés</h3>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div class="text-center">
                            <div class="text-3xl font-bold text-orange-400">500+</div>
                            <div class="text-sm text-gray-300">Clients</div>
                        </div>
                        <div class="text-center">
                            <div class="text-3xl font-bold text-red-400">10K+</div>
                            <div class="text-sm text-gray-300">Commandes/mois</div>
                        </div>
                        <div class="text-center">
                            <div class="text-3xl font-bold text-pink-400">40</div>
                            <div class="text-sm text-gray-300">Ans d'expérience</div>
                        </div>
                        <div class="text-center">
                            <div class="text-3xl font-bold text-cyan-400">50+</div>
                            <div class="text-sm text-gray-300">Pays</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Section droite - Formulaire de connexion -->
            <div class="slide-in animate__animated animate__fadeInRight">
                <div class="bg-white/90 backdrop-blur-lg rounded-3xl shadow-2xl p-8">
                    <div class="text-center mb-8">
                        <h2 class="text-3xl font-bold text-gray-800 mb-2">
                            <span class="bg-clip-text text-transparent bg-gradient-to-r from-orange-600 via-red-600 to-pink-600">
                                Accès au Système
                            </span>
                        </h2>
                        <p class="text-gray-600">Connectez-vous à votre espace dédié</p>
                    </div>
                    
                    <?php if ($error): ?>
                        <div class="mb-6 p-4 bg-gradient-to-r from-red-50 to-red-100 border-l-4 border-red-500 rounded-lg animate__animated animate__shakeX">
                            <div class="flex items-center">
                                <i class="fas fa-exclamation-triangle text-red-500 text-xl mr-3"></i>
                                <span class="text-red-700 font-medium"><?php echo htmlspecialchars($error); ?></span>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" class="space-y-6">
                        <!-- Champ Email -->
                        <div>
                            <label class="block text-gray-700 text-sm font-medium mb-2" for="email">
                                <i class="fas fa-envelope mr-2 text-orange-500"></i>
                                Adresse Email
                            </label>
                            <div class="relative">
                                <input type="email" id="email" name="email" required
                                       class="w-full px-4 py-3 pl-12 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent transition-all duration-300"
                                       placeholder="votre@email.com">
                                <i class="fas fa-user absolute left-4 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                            </div>
                        </div>
                        
                        <!-- Champ Mot de passe -->
                        <div>
                            <label class="block text-gray-700 text-sm font-medium mb-2" for="password">
                                <i class="fas fa-lock mr-2 text-red-500"></i>
                                Mot de passe
                            </label>
                            <div class="relative">
                                <input type="password" id="password" name="password" required
                                       class="w-full px-4 py-3 pl-12 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent transition-all duration-300"
                                       placeholder="Votre mot de passe">
                                <i class="fas fa-key absolute left-4 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                            </div>
                        </div>
                        
                        <!-- Bouton Connexion -->
                        <button type="submit" 
                                class="w-full bg-gradient-to-r from-orange-500 via-red-500 to-pink-600 text-white py-3 px-4 rounded-xl font-medium hover:shadow-lg transform hover:-translate-y-1 transition-all duration-300 hover:from-orange-600 hover:via-red-600 hover:to-pink-700">
                            <i class="fas fa-sign-in-alt mr-2"></i>
                            Se Connecter
                        </button>
                        
                        <!-- Séparateur -->
                        <div class="relative my-6">
                            <div class="absolute inset-0 flex items-center">
                                <div class="w-full border-t border-gray-300"></div>
                            </div>
                            <div class="relative flex justify-center text-sm">
                                <span class="px-2 bg-white text-gray-500">OU</span>
                            </div>
                        </div>
                        
                        <!-- Bouton Nouveau Client -->
                        <a href="register.php" 
                           class="block w-full bg-gradient-to-r from-gray-800 to-black text-white py-3 px-4 rounded-xl font-medium hover:shadow-lg transform hover:-translate-y-1 transition-all duration-300 text-center">
                            <i class="fas fa-user-plus mr-2"></i>
                            Nouveau Client ? S'inscrire
                        </a>
                    </form>
                    
                    
                    <!-- Liens rapides -->
                    <div class="mt-6 flex flex-col sm:flex-row justify-center space-y-3 sm:space-y-0 sm:space-x-6">
                        <a href="https://www.tunisie-porcelaine.com" target="_blank" 
                           class="text-gray-600 hover:text-orange-500 transition-colors duration-300 flex items-center justify-center">
                            <i class="fas fa-globe mr-2"></i>
                            <span>Site Officiel</span>
                        </a>
                        <a href="mailto:contact@tunisie-porcelaine.com" 
                           class="text-gray-600 hover:text-red-500 transition-colors duration-300 flex items-center justify-center">
                            <i class="fas fa-envelope mr-2"></i>
                            <span>Email: contact@tunisie-porcelaine.com</span>
                        </a>
                        <a href="tel:+21612345678" 
                           class="text-gray-600 hover:text-pink-500 transition-colors duration-300 flex items-center justify-center">
                            <i class="fas fa-phone-alt mr-2"></i>
                            <span>+216 12 345 678</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="mt-12 text-center">
            <p class="text-gray-400 text-sm">
                © 2026 Tunisie Porcelaine SARL - Tous droits réservés
                <span class="mx-2">•</span>
                <a href="https://www.tunisie-porcelaine.com" target="_blank" class="text-orange-300 hover:text-orange-200 transition-colors">
                    www.tunisie-porcelaine.com
                </a>
            </p>
            <div class="mt-2 flex justify-center space-x-4">
                <a href="#" class="text-gray-400 hover:text-white transition-colors">
                    <i class="fab fa-facebook"></i>
                </a>
                <a href="#" class="text-gray-400 hover:text-white transition-colors">
                    <i class="fab fa-instagram"></i>
                </a>
                <a href="#" class="text-gray-400 hover:text-white transition-colors">
                    <i class="fab fa-linkedin"></i>
                </a>
                <a href="#" class="text-gray-400 hover:text-white transition-colors">
                    <i class="fab fa-youtube"></i>
                </a>
            </div>
        </div>
    </div>
    
    <!-- Script pour les animations -->
    <script>
        // Animation au chargement
        document.addEventListener('DOMContentLoaded', function() {
            // Effet de saisie pour le mot de passe
            const passwordInput = document.getElementById('password');
            passwordInput.addEventListener('focus', function() {
                this.parentElement.classList.add('ring-2', 'ring-red-500');
            });
            passwordInput.addEventListener('blur', function() {
                this.parentElement.classList.remove('ring-2', 'ring-red-500');
            });
            
            // Effet de saisie pour l'email
            const emailInput = document.getElementById('email');
            emailInput.addEventListener('focus', function() {
                this.parentElement.classList.add('ring-2', 'ring-orange-500');
            });
            emailInput.addEventListener('blur', function() {
                this.parentElement.classList.remove('ring-2', 'ring-orange-500');
            });
            
            // Animation des cartes au survol
            const cards = document.querySelectorAll('.card-hover');
            cards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-10px) rotateX(5deg)';
                });
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) rotateX(0)';
                });
            });
            
            // Animation des icônes de vaisselle au survol
            const vaseleIcons = document.querySelectorAll('.vasele-icon');
            vaseleIcons.forEach(icon => {
                icon.addEventListener('mouseenter', function() {
                    this.style.transform = 'scale(1.1) rotate(10deg)';
                    this.style.filter = 'drop-shadow(0 0 12px rgba(233, 69, 96, 0.8))';
                });
                icon.addEventListener('mouseleave', function() {
                    this.style.transform = '';
                    this.style.filter = 'drop-shadow(0 0 8px rgba(255, 255, 255, 0.5))';
                });
            });
            
            // Effet de particules interactives
            document.addEventListener('mousemove', function(e) {
                const vaseleIcons = document.querySelectorAll('.vasele-icon');
                vaseleIcons.forEach(icon => {
                    const rect = icon.getBoundingClientRect();
                    const x = e.clientX - rect.left - rect.width/2;
                    const y = e.clientY - rect.top - rect.height/2;
                    
                    const distance = Math.sqrt(x*x + y*y);
                    const maxDistance = 300;
                    
                    if (distance < maxDistance) {
                        const moveX = (x / distance) * (maxDistance - distance) * 0.1;
                        const moveY = (y / distance) * (maxDistance - distance) * 0.1;
                        
                        icon.style.transform = `translate(${moveX}px, ${moveY}px)`;
                    }
                });
            });
        });
    </script>
</body>
</html>