<?php
/**
 * Déconnexion
 */
session_start();
session_destroy();
header('Location: inscription.html');
exit;
?>

