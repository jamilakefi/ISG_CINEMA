<?php
// header.php — inclure en haut de chaque page
// Nécessite que session_start(), db.php et auth.php soient déjà chargés
// $page_title peut être défini avant l'include pour personnaliser le <title>
$page_title = $page_title ?? 'ISGcinéma';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,300&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <a href="index.php" class="logo">
        <span class="logo-icon">▶</span>
        <span class="logo-text">ISG<em>cinéma</em></span>
    </a>
    <nav>
        <a href="index.php">Produits</a>
        <a href="panier.php">
            <i class="fa-solid fa-cart-shopping"></i> Panier
            <?php if (!empty($_SESSION['panier'])): ?>
                <span class="badge"><?= array_sum($_SESSION['panier']) ?></span>
            <?php endif; ?>
        </a>
        <?php if (estConnecte()): ?>
            <a href="profile.php" style="color:#e8b84b;">
                <i class="fa-solid fa-user"></i> <?= htmlspecialchars($_SESSION['user_nom']) ?>
            </a>
        <?php else: ?>
            <a href="login.php">
                <i class="fa-solid fa-right-to-bracket"></i> Connexion
            </a>
        <?php endif; ?>
    </nav>
</header>