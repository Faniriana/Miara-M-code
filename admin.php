<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration E-Boutique</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        h1 {
            color: white;
            text-align: center;
            margin-bottom: 30px;
            font-size: 2.5em;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .tab-btn {
            padding: 12px 24px;
            background: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        
        .tab-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.3);
        }
        
        .tab-btn.active {
            background: #764ba2;
            color: white;
        }
        
        .tab-content {
            display: none;
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        
        .tab-content.active {
            display: block;
            animation: fadeIn 0.5s;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .section-title {
            font-size: 1.8em;
            margin-bottom: 20px;
            color: #333;
            border-bottom: 3px solid #667eea;
            padding-bottom: 10px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: white;
        }
        
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        th {
            background: #667eea;
            color: white;
            font-weight: 600;
            position: sticky;
            top: 0;
        }
        
        tr:hover {
            background: #f5f5f5;
        }
        
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .badge-success {
            background: #4caf50;
            color: white;
        }
        
        .badge-warning {
            background: #ff9800;
            color: white;
        }
        
        .badge-info {
            background: #2196f3;
            color: white;
        }
        
        .badge-danger {
            background: #f44336;
            color: white;
        }
        
        .stock-low {
            color: #f44336;
            font-weight: 600;
        }
        
        .stock-medium {
            color: #ff9800;
            font-weight: 600;
        }
        
        .stock-high {
            color: #4caf50;
            font-weight: 600;
        }
        
        .loading {
            text-align: center;
            padding: 40px;
            color: #666;
            font-size: 18px;
        }
        
        .error {
            background: #ffebee;
            color: #c62828;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            border-left: 4px solid #c62828;
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }
        
        .stat-card h3 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        
        .stat-card p {
            font-size: 1.1em;
            opacity: 0.9;
        }
        
        .produit-item {
            margin: 10px 0;
            padding: 10px;
            background: #f9f9f9;
            border-radius: 6px;
            border-left: 4px solid #667eea;
        }
        
        .produit-item strong {
            color: #667eea;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🏪 Administration E-Boutique</h1>
        
        <div class="tabs">
            <button class="tab-btn active" onclick="showTab('users')">👥 Utilisateurs</button>
            <button class="tab-btn" onclick="showTab('categories')">📦 Catégories & Stock</button>
            <button class="tab-btn" onclick="showTab('orders')">🛒 Commandes</button>
        </div>
        
        <!-- Onglet Utilisateurs -->
        <div id="users-tab" class="tab-content active">
            <h2 class="section-title">Comptes Utilisateurs</h2>
            <div id="users-stats" class="stats"></div>
            <div id="users-content">
                <div class="loading">Chargement des utilisateurs...</div>
            </div>
        </div>
        
        <!-- Onglet Catégories -->
        <div id="categories-tab" class="tab-content">
            <h2 class="section-title">Catégories de Produits & Stock</h2>
            <div id="categories-stats" class="stats"></div>
            <div id="categories-content">
                <div class="loading">Chargement des catégories...</div>
            </div>
        </div>
        
        <!-- Onglet Commandes -->
        <div id="orders-tab" class="tab-content">
            <h2 class="section-title">Commandes</h2>
            <div id="orders-stats" class="stats"></div>
            <div id="orders-content">
                <div class="loading">Chargement des commandes...</div>
            </div>
        </div>
    </div>
    
    <script>
        // Fonction pour changer d'onglet
        function showTab(tabName) {
            // Masquer tous les onglets
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Afficher l'onglet sélectionné
            document.getElementById(tabName + '-tab').classList.add('active');
            event.target.classList.add('active');
            
            // Charger les données si nécessaire
            if (tabName === 'users' && !window.usersLoaded) {
                loadUsers();
            } else if (tabName === 'categories' && !window.categoriesLoaded) {
                loadCategories();
            } else if (tabName === 'orders' && !window.ordersLoaded) {
                loadOrders();
            }
        }
        
        // Charger les utilisateurs
        async function loadUsers() {
            try {
                const response = await fetch('api/get_users.php');
                const data = await response.json();
                
                if (data.success) {
                    window.usersLoaded = true;
                    displayUsers(data.users);
                    displayUsersStats(data.users);
                } else {
                    document.getElementById('users-content').innerHTML = 
                        '<div class="error">Erreur: ' + data.error + '</div>';
                }
            } catch (error) {
                document.getElementById('users-content').innerHTML = 
                    '<div class="error">Erreur de connexion: ' + error.message + '</div>';
            }
        }
        
        // Afficher les statistiques utilisateurs
        function displayUsersStats(users) {
            const statsHtml = `
                <div class="stat-card">
                    <h3>${users.length}</h3>
                    <p>Total Utilisateurs</p>
                </div>
            `;
            document.getElementById('users-stats').innerHTML = statsHtml;
        }
        
        // Afficher les utilisateurs
        function displayUsers(users) {
            if (users.length === 0) {
                document.getElementById('users-content').innerHTML = 
                    '<p>Aucun utilisateur trouvé.</p>';
                return;
            }
            
            let html = '<table><thead><tr>';
            html += '<th>ID</th><th>Nom</th><th>Prénom</th><th>Email</th><th>Téléphone</th><th>Adresse</th><th>Ville</th><th>Code Postal</th><th>Date Création</th>';
            html += '</tr></thead><tbody>';
            
            users.forEach(user => {
                html += '<tr>';
                html += '<td>' + user.id + '</td>';
                html += '<td>' + user.nom + '</td>';
                html += '<td>' + user.prenom + '</td>';
                html += '<td>' + user.email + '</td>';
                html += '<td>' + (user.telephone || '-') + '</td>';
                html += '<td>' + (user.adresse || '-') + '</td>';
                html += '<td>' + (user.ville || '-') + '</td>';
                html += '<td>' + (user.code_postal || '-') + '</td>';
                html += '<td>' + new Date(user.date_creation).toLocaleString('fr-FR') + '</td>';
                html += '</tr>';
            });
            
            html += '</tbody></table>';
            document.getElementById('users-content').innerHTML = html;
        }
        
        // Charger les catégories
        async function loadCategories() {
            try {
                const response = await fetch('api/get_categories.php');
                const data = await response.json();
                
                if (data.success) {
                    window.categoriesLoaded = true;
                    displayCategories(data.categories);
                    displayCategoriesStats(data.categories);
                } else {
                    document.getElementById('categories-content').innerHTML = 
                        '<div class="error">Erreur: ' + data.error + '</div>';
                }
            } catch (error) {
                document.getElementById('categories-content').innerHTML = 
                    '<div class="error">Erreur de connexion: ' + error.message + '</div>';
            }
        }
        
        // Afficher les statistiques catégories
        function displayCategoriesStats(categories) {
            const totalProduits = categories.reduce((sum, cat) => sum + cat.nombre_produits, 0);
            const totalStock = categories.reduce((sum, cat) => sum + parseInt(cat.stock_total), 0);
            
            const statsHtml = `
                <div class="stat-card">
                    <h3>${categories.length}</h3>
                    <p>Catégories</p>
                </div>
                <div class="stat-card">
                    <h3>${totalProduits}</h3>
                    <p>Total Produits</p>
                </div>
                <div class="stat-card">
                    <h3>${totalStock}</h3>
                    <p>Stock Total</p>
                </div>
            `;
            document.getElementById('categories-stats').innerHTML = statsHtml;
        }
        
        // Afficher les catégories
        function displayCategories(categories) {
            if (categories.length === 0) {
                document.getElementById('categories-content').innerHTML = 
                    '<p>Aucune catégorie trouvée.</p>';
                return;
            }
            
            let html = '';
            
            categories.forEach(categorie => {
                html += '<div style="margin-bottom: 30px; padding: 20px; background: #f9f9f9; border-radius: 8px;">';
                html += '<h3 style="color: #667eea; margin-bottom: 15px;">📁 ' + categorie.nom + '</h3>';
                html += '<p style="margin-bottom: 15px; color: #666;">' + (categorie.description || 'Aucune description') + '</p>';
                html += '<p><strong>Nombre de produits:</strong> ' + categorie.nombre_produits + ' | ';
                html += '<strong>Stock total:</strong> <span class="stock-high">' + categorie.stock_total + '</span></p>';
                
                if (categorie.produits && categorie.produits.length > 0) {
                    html += '<table style="margin-top: 15px;"><thead><tr>';
                    html += '<th>ID</th><th>Nom</th><th>Prix</th><th>Stock</th><th>Description</th>';
                    html += '</tr></thead><tbody>';
                    
                    categorie.produits.forEach(produit => {
                        const stockClass = produit.stock < 10 ? 'stock-low' : 
                                         produit.stock < 30 ? 'stock-medium' : 'stock-high';
                        html += '<tr>';
                        html += '<td>' + produit.id + '</td>';
                        html += '<td><strong>' + produit.nom + '</strong></td>';
                        html += '<td>' + parseFloat(produit.prix).toFixed(2) + ' €</td>';
                        html += '<td><span class="' + stockClass + '">' + produit.stock + '</span></td>';
                        html += '<td>' + (produit.description || '-') + '</td>';
                        html += '</tr>';
                    });
                    
                    html += '</tbody></table>';
                } else {
                    html += '<p style="margin-top: 15px; color: #999;">Aucun produit dans cette catégorie.</p>';
                }
                
                html += '</div>';
            });
            
            document.getElementById('categories-content').innerHTML = html;
        }
        
        // Charger les commandes
        async function loadOrders() {
            try {
                const response = await fetch('api/get_orders.php');
                const data = await response.json();
                
                if (data.success) {
                    window.ordersLoaded = true;
                    displayOrders(data.commandes);
                    displayOrdersStats(data.commandes);
                } else {
                    document.getElementById('orders-content').innerHTML = 
                        '<div class="error">Erreur: ' + data.error + '</div>';
                }
            } catch (error) {
                document.getElementById('orders-content').innerHTML = 
                    '<div class="error">Erreur de connexion: ' + error.message + '</div>';
            }
        }
        
        // Afficher les statistiques commandes
        function displayOrdersStats(commandes) {
            const totalCommandes = commandes.length;
            const totalMontant = commandes.reduce((sum, cmd) => sum + parseFloat(cmd.total), 0);
            const livrees = commandes.filter(cmd => cmd.statut === 'livree').length;
            
            const statsHtml = `
                <div class="stat-card">
                    <h3>${totalCommandes}</h3>
                    <p>Total Commandes</p>
                </div>
                <div class="stat-card">
                    <h3>${totalMontant.toFixed(2)} €</h3>
                    <p>Chiffre d'Affaires</p>
                </div>
                <div class="stat-card">
                    <h3>${livrees}</h3>
                    <p>Commandes Livrées</p>
                </div>
            `;
            document.getElementById('orders-stats').innerHTML = statsHtml;
        }
        
        // Afficher les commandes
        function displayOrders(commandes) {
            if (commandes.length === 0) {
                document.getElementById('orders-content').innerHTML = 
                    '<p>Aucune commande trouvée.</p>';
                return;
            }
            
            let html = '';
            
            commandes.forEach(commande => {
                const statutClass = {
                    'livree': 'badge-success',
                    'en_cours': 'badge-info',
                    'en_attente': 'badge-warning'
                }[commande.statut] || 'badge-danger';
                
                html += '<div style="margin-bottom: 30px; padding: 20px; background: #f9f9f9; border-radius: 8px; border-left: 5px solid #667eea;">';
                html += '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">';
                html += '<h3 style="color: #667eea; margin: 0;">Commande #' + commande.commande_id + '</h3>';
                html += '<span class="badge ' + statutClass + '">' + commande.statut + '</span>';
                html += '</div>';
                
                html += '<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; margin-bottom: 15px;">';
                html += '<div><strong>Date:</strong> ' + new Date(commande.date_commande).toLocaleString('fr-FR') + '</div>';
                html += '<div><strong>Total:</strong> ' + parseFloat(commande.total).toFixed(2) + ' €</div>';
                html += '</div>';
                
                html += '<div style="background: white; padding: 15px; border-radius: 6px; margin-bottom: 15px;">';
                html += '<h4 style="color: #333; margin-bottom: 10px;">👤 Client</h4>';
                html += '<p><strong>Nom:</strong> ' + commande.user_prenom + ' ' + commande.user_nom + '</p>';
                html += '<p><strong>Email:</strong> ' + commande.user_email + '</p>';
                html += '<p><strong>Téléphone:</strong> ' + (commande.user_telephone || '-') + '</p>';
                html += '<p><strong>Adresse de livraison:</strong> ' + commande.adresse_livraison + '</p>';
                html += '</div>';
                
                if (commande.produits && commande.produits.length > 0) {
                    html += '<div style="background: white; padding: 15px; border-radius: 6px;">';
                    html += '<h4 style="color: #333; margin-bottom: 10px;">📦 Produits Commandés</h4>';
                    html += '<table><thead><tr>';
                    html += '<th>Produit</th><th>Catégorie</th><th>Quantité</th><th>Prix Unitaire</th><th>Total</th>';
                    html += '</tr></thead><tbody>';
                    
                    commande.produits.forEach(produit => {
                        const total = produit.quantite * parseFloat(produit.prix_unitaire);
                        html += '<tr>';
                        html += '<td><strong>' + produit.produit_nom + '</strong><br><small>' + (produit.produit_description || '') + '</small></td>';
                        html += '<td>' + produit.categorie_nom + '</td>';
                        html += '<td>' + produit.quantite + '</td>';
                        html += '<td>' + parseFloat(produit.prix_unitaire).toFixed(2) + ' €</td>';
                        html += '<td><strong>' + total.toFixed(2) + ' €</strong></td>';
                        html += '</tr>';
                    });
                    
                    html += '</tbody></table>';
                    html += '</div>';
                }
                
                html += '</div>';
            });
            
            document.getElementById('orders-content').innerHTML = html;
        }
        
        // Charger les utilisateurs au chargement de la page
        window.addEventListener('DOMContentLoaded', function() {
            loadUsers();
        });
    </script>
</body>
</html>

