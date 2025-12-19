<?php
require_once '../config.php';

try {
    $pdo = getDB();
    
    // Récupérer les commandes avec les informations utilisateur et produits
    $stmt = $pdo->query("
        SELECT 
            c.id as commande_id,
            c.date_commande,
            c.statut,
            c.total,
            c.adresse_livraison,
            u.id as user_id,
            u.nom as user_nom,
            u.prenom as user_prenom,
            u.email as user_email,
            u.telephone as user_telephone
        FROM commandes c
        INNER JOIN users u ON c.user_id = u.id
        ORDER BY c.date_commande DESC
    ");
    
    $commandes = $stmt->fetchAll();
    
    // Récupérer les produits pour chaque commande
    foreach ($commandes as &$commande) {
        $stmt = $pdo->prepare("
            SELECT 
                cp.id,
                cp.quantite,
                cp.prix_unitaire,
                p.id as produit_id,
                p.nom as produit_nom,
                p.description as produit_description,
                cat.nom as categorie_nom
            FROM commande_produits cp
            INNER JOIN produits p ON cp.produit_id = p.id
            INNER JOIN categories cat ON p.categorie_id = cat.id
            WHERE cp.commande_id = ?
        ");
        $stmt->execute([$commande['commande_id']]);
        $commande['produits'] = $stmt->fetchAll();
    }
    
    jsonResponse([
        'success' => true,
        'count' => count($commandes),
        'commandes' => $commandes
    ]);
    
} catch (PDOException $e) {
    jsonResponse([
        'success' => false,
        'error' => 'Erreur lors de la récupération des commandes : ' . $e->getMessage()
    ], 500);
}
?>

