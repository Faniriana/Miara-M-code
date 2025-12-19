<?php
require_once '../config.php';

try {
    $pdo = getDB();
    
    // Récupérer les catégories avec le nombre de produits et le stock total
    $stmt = $pdo->query("
        SELECT 
            c.id,
            c.nom,
            c.description,
            COUNT(p.id) as nombre_produits,
            COALESCE(SUM(p.stock), 0) as stock_total,
            c.date_creation
        FROM categories c
        LEFT JOIN produits p ON c.id = p.categorie_id
        GROUP BY c.id, c.nom, c.description, c.date_creation
        ORDER BY c.nom
    ");
    
    $categories = $stmt->fetchAll();
    
    // Récupérer les détails des produits par catégorie
    foreach ($categories as &$categorie) {
        $stmt = $pdo->prepare("
            SELECT 
                id,
                nom,
                description,
                prix,
                stock,
                image
            FROM produits
            WHERE categorie_id = ?
            ORDER BY nom
        ");
        $stmt->execute([$categorie['id']]);
        $categorie['produits'] = $stmt->fetchAll();
    }
    
    jsonResponse([
        'success' => true,
        'count' => count($categories),
        'categories' => $categories
    ]);
    
} catch (PDOException $e) {
    jsonResponse([
        'success' => false,
        'error' => 'Erreur lors de la récupération des catégories : ' . $e->getMessage()
    ], 500);
}
?>

