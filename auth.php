<?php
// auth.php — Fonctions utilitaires d'authentification
// Ce fichier gère l’authentification des utilisateurs 
// vérifier si un utilisateur est connecté
// récupérer ses informations
// protéger les pages nécessitant une connexion
// et permettre la déconnexion
function estConnecte(): bool {
    return !empty($_SESSION['user_id']);
}

function utilisateurCourant(): ?array {
    if (!estConnecte()) return null;
    return [
        'id'    => $_SESSION['user_id'],
        'email' => $_SESSION['user_email'],
        'nom'   => $_SESSION['user_nom'],
    ];
}

function connexionRequise(): void {
    if (!estConnecte()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header("Location: login.php");
        exit;
    }
}

function deconnecter(): void {
    unset($_SESSION['user_id'], $_SESSION['user_email'], $_SESSION['user_nom']);
}
