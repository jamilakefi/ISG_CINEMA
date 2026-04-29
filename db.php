<?php
// Connexion à la base de données PostgreSQL avec PDO
// Ce script établit une connexion à la base de données PostgreSQL avec PDO
// configure la gestion des erreurs et le mode de récupération des données
// puis affiche un message d’erreur si la connexion échoue
$host   = 'localhost';
$dbname = 'mydb';
$user   = 'postgres';
$pass   = 'admin'; 

try {
    $pdo = new PDO(
        "pgsql:host=$host;dbname=$dbname",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
