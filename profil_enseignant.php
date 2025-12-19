<?php
require_once 'auth.php';
require_once 'config.php';

// Récupérer les données de l'enseignant connecté
$pdo = getDB();
$stmt = $pdo->prepare("SELECT * FROM enseignants WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$enseignant = $stmt->fetch();

if (!$enseignant) {
    header('Location: inscription.html');
    exit;
}

// Récupérer les statistiques
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM cours WHERE enseignant_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$nbCours = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->prepare("SELECT COUNT(DISTINCT e.id) as total FROM exercices e INNER JOIN cours c ON e.cours_id = c.id WHERE c.enseignant_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$nbExercices = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM soumissions s INNER JOIN exercices e ON s.exercice_id = e.id INNER JOIN cours c ON e.cours_id = c.id WHERE c.enseignant_id = ? AND s.correction IS NULL");
$stmt->execute([$_SESSION['user_id']]);
$nbACorriger = $stmt->fetch()['total'] ?? 0;

// Récupérer les cours
$stmt = $pdo->prepare("SELECT * FROM cours WHERE enseignant_id = ? ORDER BY date_creation DESC LIMIT 5");
$stmt->execute([$_SESSION['user_id']]);
$cours = $stmt->fetchAll();

// Récupérer les exercices
$stmt = $pdo->prepare("SELECT e.*, c.titre as cours_titre FROM exercices e INNER JOIN cours c ON e.cours_id = c.id WHERE c.enseignant_id = ? ORDER BY e.date_creation DESC LIMIT 5");
$stmt->execute([$_SESSION['user_id']]);
$exercices = $stmt->fetchAll();

// Récupérer les soumissions à corriger
$stmt = $pdo->prepare("SELECT s.*, e.titre as exercice_titre, u.nom as etudiant_nom FROM soumissions s INNER JOIN exercices e ON s.exercice_id = e.id INNER JOIN cours c ON e.cours_id = c.id INNER JOIN etudiants u ON s.etudiant_id = u.id WHERE c.enseignant_id = ? AND s.correction IS NULL ORDER BY s.date_soumission DESC LIMIT 5");
$stmt->execute([$_SESSION['user_id']]);
$soumissions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <title>Profil Enseignant - <?php echo htmlspecialchars($enseignant['nom']); ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <!-- mêmes fontes et feuilles de style que index.html -->
    <link href="https://fonts.googleapis.com/css?family=Poppins:300,400,500,600,700&display=swap" rel="stylesheet">
    <link href="https://cityshops.fr/themes/foogra/css/bootstrap_customized.css?v=1604657945" rel="stylesheet">
    <link href="https://cityshops.fr/themes/foogra/css/home.css" rel="stylesheet">
    <link href="https://cityshops.fr/themes/foogra/css/detail-page-delivery.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cityshops.fr/themes/foogra/css/magnific-popup.css">
    <link href="https://cityshops.fr/themes/foogra/css/custom.css?v=1605863991" rel="stylesheet">
    <link href="https://cityshops.fr/themes/foogra/css/style_v2.css?v=1750350327" rel="stylesheet">
    <link href="https://cityshops.fr/themes/foogra/css/custom_v2.css?v=1607500957" rel="stylesheet">

    <style>
        body {
            background-color: #e8e8e8;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            color: #333;
            padding-top: 0;
        }

        /* Alignement du logo et du menu comme sur la page d'accueil */
        .logo_normal {
            object-fit: cover;
            height: 79px;
        }

        .main-menu {
            height: 70px;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .header.sticky #logo img {
            height: 60px !important;
            width: auto !important;
        }

        /* Changement de background-color du navbar au scroll */
        .header {
            background-color: transparent;
            transition: background-color 0.3s ease;
        }

        .header.sticky {
            background-color: #121921 !important;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .profil-container {
            padding: 100px 0 60px;
            margin-top: 0;
        }

        .profil-card {
            background: #fff;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.06);
            margin-bottom: 25px;
            border: 1px solid #e6e6e6;
        }

        .profil-card h3 {
            font-size: 22px;
            margin-bottom: 20px;
            font-weight: 600;
            color: #121921;
            border-bottom: 2px solid #ff9327;
            padding-bottom: 10px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .stat-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 6px;
            text-align: center;
            border-left: 4px solid #ff9327;
        }

        .stat-card .number {
            font-size: 32px;
            font-weight: 700;
            color: #ff9327;
            margin-bottom: 5px;
        }

        .stat-card .label {
            color: #666;
            font-size: 14px;
        }

        .btn-action {
            background-color: #ff9327;
            border-color: #ff9327;
            color: #fff;
            border-radius: 4px;
            padding: 10px 20px;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 13px;
            letter-spacing: 0.5px;
            margin-right: 10px;
            margin-bottom: 10px;
        }

        .btn-action:hover {
            background-color: #ff7b00;
            border-color: #ff7b00;
            color: #fff;
        }

        .btn-secondary-action {
            background-color: #2196f3;
            border-color: #2196f3;
            color: #fff;
        }

        .btn-secondary-action:hover {
            background-color: #1976d2;
            border-color: #1976d2;
        }

        .cours-list, .exercices-list {
            list-style: none;
            padding: 0;
        }

        .cours-item, .exercice-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-left: 4px solid #2196f3;
        }

        .cours-item h4, .exercice-item h4 {
            margin: 0;
            font-size: 16px;
            color: #121921;
        }

        .cours-item p, .exercice-item p {
            margin: 5px 0 0 0;
            color: #666;
            font-size: 14px;
        }

        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-success {
            background-color: #4caf50;
            color: #fff;
        }

        .badge-warning {
            background-color: #ff9800;
            color: #fff;
        }

        .tabs-menu {
            display: flex;
            border-bottom: 2px solid #e6e6e6;
            margin-bottom: 20px;
        }

        .tab-btn {
            padding: 12px 24px;
            background: none;
            border: none;
            font-weight: 600;
            color: #666;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
        }

        .tab-btn.active {
            color: #121921;
            border-bottom-color: #ff9327;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }
    </style>
</head>

<body>
    <!-- Header copié à l'identique depuis index.html -->
    <header class="header clearfix element_to_stick">
    
<div class="container container-cus">
<div id="logo">
	<a href="/">
		<img src="https://i.imgur.com/9wJ3TPY.png" height="200px" width="200px" alt="" class="logo_normal">
		<img src="https://i.imgur.com/9wJ3TPY.png" height="200px" width="200px" alt="" class="logo_sticky">
	</a>
</div>
<ul id="top_menu">
	<li><a href="/panier" style="font-size: 20px;">🛒</a></li>
</ul>
<!-- /top_menu -->
<a href="#0" class="open_close">
	<i class="icon_menu"></i><span>Menu</span>
</a>
<nav class="main-menu" data-nav="1">
	<div id="header_menu" style="background-color: #121921;">
		<a href="#0" class="open_close">
			<i class="icon_close"></i><span>Menu</span>
		</a>
	</div>
	<ul>
		<li><a href="index.html">Accueil</a></li>
		<li class="submenu">
			<a href="#0" class="show-submenu">Catégories</a>
			<ul><li><a href="https://cityshops.fr/alimentation">Alimentation &amp; Produits locaux</a></li><li><a href="https://cityshops.fr/restaurants">Restaurants &amp; Traiteurs</a></li><li><a href="https://cityshops.fr/habillement">Habillement &amp; Bijoux</a></li><li><a href="https://cityshops.fr/sports">Sport</a></li><li><a href="https://cityshops.fr/jouets">Loisirs &amp; jeux</a></li><li><a href="https://cityshops.fr/soin-beaute">Soin &amp; Beauté</a></li><li><a href="https://cityshops.fr/maison-jardin">Maison / Déco &amp; Jardin</a></li><li><a href="https://cityshops.fr/high-tech">High-Tech</a></li><li><a href="https://cityshops.fr/librairies">Librairies</a></li><li><a href="https://cityshops.fr/services">Services</a></li></ul>
		</li>
		<li><a href="inscription.html">Cours</a></li>
		<li><a href="profil_enseignant.php" style="background-color: #ff9327; color: white; padding: 5px 12px; border-radius: 4px; font-size: 14px;"><?php echo htmlspecialchars($enseignant['nom']); ?></a></li>
		<li><a href="logout.php" style="background-color: #e74c3c; color: white; padding: 5px 12px; border-radius: 4px; font-size: 14px;">Déconnexion</a></li>
	</ul>
</nav>
</div>
</header>


    <!-- Contenu principal -->
    <main class="profil-container">
        <div class="container">
            <div class="row">
                <!-- Colonne principale -->
                <div class="col-lg-9">
                    <!-- Menu des onglets -->
                    <div class="profil-card">
                        <div class="tabs-menu">
                            <button class="tab-btn active" data-tab="cours">Mes Cours</button>
                            <button class="tab-btn" data-tab="exercices">Mes Exercices</button>
                            <button class="tab-btn" data-tab="corrections">Corrections</button>
                        </div>

                        <!-- Onglet Mes Cours -->
                        <div id="tab-cours" class="tab-content active">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                                <h3>Mes Cours</h3>
                                <button class="btn btn-action">+ Nouveau Cours</button>
                            </div>
                            <ul class="cours-list">
                                <?php if (empty($cours)): ?>
                                    <li class="cours-item">
                                        <div>
                                            <h4>Aucun cours créé</h4>
                                            <p>Créez votre premier cours pour commencer</p>
                                        </div>
                                    </li>
                                <?php else: ?>
                                    <?php foreach ($cours as $c): ?>
                                        <li class="cours-item">
                                            <div>
                                                <h4><?php echo htmlspecialchars($c['titre']); ?></h4>
                                                <p>Créé le <?php echo date('d/m/Y', strtotime($c['date_creation'])); ?></p>
                                            </div>
                                            <div>
                                                <span class="badge badge-success">Actif</span>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </ul>
                        </div>

                        <!-- Onglet Mes Exercices -->
                        <div id="tab-exercices" class="tab-content">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                                <h3>Mes Exercices</h3>
                                <button class="btn btn-action">+ Nouvel Exercice</button>
                            </div>
                            <ul class="exercices-list">
                                <?php if (empty($exercices)): ?>
                                    <li class="exercice-item">
                                        <div>
                                            <h4>Aucun exercice créé</h4>
                                            <p>Créez votre premier exercice</p>
                                        </div>
                                    </li>
                                <?php else: ?>
                                    <?php foreach ($exercices as $ex): ?>
                                        <li class="exercice-item">
                                            <div>
                                                <h4><?php echo htmlspecialchars($ex['titre']); ?></h4>
                                                <p>Cours : <?php echo htmlspecialchars($ex['cours_titre']); ?></p>
                                            </div>
                                            <div>
                                                <span class="badge badge-warning">En attente</span>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </ul>
                        </div>

                        <!-- Onglet Corrections -->
                        <div id="tab-corrections" class="tab-content">
                            <h3>Corrections en attente</h3>
                            <ul class="exercices-list">
                                <?php if (empty($soumissions)): ?>
                                    <li class="exercice-item">
                                        <div>
                                            <h4>Aucune soumission à corriger</h4>
                                            <p>Toutes les corrections sont à jour</p>
                                        </div>
                                    </li>
                                <?php else: ?>
                                    <?php foreach ($soumissions as $s): ?>
                                        <li class="exercice-item">
                                            <div>
                                                <h4>Étudiant : <?php echo htmlspecialchars($s['etudiant_nom']); ?></h4>
                                                <p>Exercice : <?php echo htmlspecialchars($s['exercice_titre']); ?> | Soumis le <?php echo date('d/m/Y', strtotime($s['date_soumission'])); ?></p>
                                            </div>
                                            <div>
                                                <button class="btn btn-action btn-secondary-action">Corriger</button>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Colonne latérale -->
                <div class="col-lg-3">
                    <!-- Statistiques -->
                    <div class="profil-card">
                        <h3>Statistiques</h3>
                        <div class="stats-grid">
                            <div class="stat-card">
                                <div class="number"><?php echo $nbCours; ?></div>
                                <div class="label">Cours créés</div>
                            </div>
                            <div class="stat-card">
                                <div class="number">0</div>
                                <div class="label">Étudiants</div>
                            </div>
                            <div class="stat-card">
                                <div class="number"><?php echo $nbExercices; ?></div>
                                <div class="label">Exercices</div>
                            </div>
                            <div class="stat-card">
                                <div class="number"><?php echo $nbACorriger; ?></div>
                                <div class="label">À corriger</div>
                            </div>
                        </div>
                    </div>

                    <!-- Actions rapides -->
                    <div class="profil-card">
                        <h3>Actions rapides</h3>
                        <button class="btn btn-action btn-block">Envoyer un cours</button>
                        <button class="btn btn-action btn-secondary-action btn-block">Créer un exercice</button>
                        <button class="btn btn-action btn-secondary-action btn-block">Voir mes étudiants</button>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="footer" style="border-top: 1px solid #e0e0e0; padding: 25px 0; font-size: 13px; color: #777; margin-top: 40px; background-color: #fff;">
        <div class="container text-center">
            <div>© 2025 Plateforme IA & Éducation en Afrique - Jeunesse, Intelligence Artificielle et Numérique pour une éducation critique, inclusive et responsable</div>
        </div>
    </footer>

    <script src="js/jquery-3.6.0.min.js"></script>
    <script src="js/bootstrap.bundle.min.js"></script>
    <script>
        // Comportement similaire à index.html : navbar sticky qui change de style au scroll
        document.addEventListener('DOMContentLoaded', function () {
            var header = document.querySelector('.header.element_to_stick');
            if (!header) return;

            function onScroll() {
                if (window.scrollY > 50) {
                    header.classList.add('sticky');
                } else {
                    header.classList.remove('sticky');
                }
            }

            onScroll();
            window.addEventListener('scroll', onScroll);

            // Gestion des onglets
            var tabButtons = document.querySelectorAll('.tab-btn');
            var tabContents = document.querySelectorAll('.tab-content');
            
            tabButtons.forEach(function(btn) {
                btn.addEventListener('click', function() {
                    var targetTab = this.getAttribute('data-tab');
                    
                    // Retirer la classe active de tous les boutons et contenus
                    tabButtons.forEach(function(b) { b.classList.remove('active'); });
                    tabContents.forEach(function(c) { c.classList.remove('active'); });
                    
                    // Ajouter la classe active au bouton cliqué et son contenu
                    this.classList.add('active');
                    document.getElementById('tab-' + targetTab).classList.add('active');
                });
            });
        });
    </script>
</body>

</html>

