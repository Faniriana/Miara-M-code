<?php
// Chemin vers le fichier PDF
$file = __DIR__ . '/cours/DECODE_2.pdf';

// Vérifie que le fichier existe
if (!file_exists($file)) {
    http_response_code(404);
    echo "Fichier non trouvé.";
    exit;
}

// Vérifie si l'utilisateur veut télécharger le fichier
$download = isset($_GET['download']) && $_GET['download'] == 1;

// Définir l'en-tête Content-Type
header('Content-Type: application/pdf');

// Définir l'en-tête Content-Disposition
if ($download) {
    header('Content-Disposition: attachment; filename="' . basename($file) . '"');
} else {
    header('Content-Disposition: inline; filename="' . basename($file) . '"');
}

// Indiquer la taille du fichier
header('Content-Length: ' . filesize($file));

// Lire et envoyer le fichier au navigateur
readfile($file);
exit;
?>
