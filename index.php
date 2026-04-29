<?php
session_start();
include 'db.php';
include 'auth.php';

$page_title = 'ISGcinéma — Nos produits';
$stmt = $pdo->query("SELECT * FROM produits ORDER BY id");
$produits = $stmt->fetchAll();

include 'header.php';
?>

<main>
    <h2>Nos produits</h2>

    <?php if (!empty($_SESSION['message'])): ?>
        <div class="alert"><?= htmlspecialchars($_SESSION['message']) ?></div>
        <?php unset($_SESSION['message']); ?>
    <?php endif; ?>

    <?php if (!estConnecte()): ?>
    <div class="alert" style="background:#fff3cd;border-color:#ffc107;color:#856404;">
        <i class="fa-solid fa-circle-info"></i>
        <a href="login.php" style="color:#856404;font-weight:600;">Connectez-vous</a> pour ajouter des films à votre panier et passer commande.
    </div>
    <?php endif; ?>

    <div class="produits-grid">
        <?php foreach ($produits as $p): ?>
        <div class="carte-produit">
            <?php if ($p['image_url']): ?>
            <img src="<?= htmlspecialchars($p['image_url']) ?>" alt="<?= htmlspecialchars($p['nom']) ?>">
            <?php endif; ?>
            <div class="carte-body">
                <h3><?= htmlspecialchars($p['nom']) ?></h3>
                <p class="prix"><?= number_format($p['prix'], 2, ',', ' ') ?> DT</p>
                <p class="stock">
                    <?php if ($p['stock'] > 0): ?>
                        En stock (<?= $p['stock'] ?>)
                    <?php else: ?>
                        <span class="rupture">Rupture de stock</span>
                    <?php endif; ?>
                </p>
                <?php if ($p['stock'] <= 0): ?>
                    <button class="btn btn-disabled" disabled>Indisponible</button>
                <?php elseif (!estConnecte()): ?>
                    <a href="login.php" class="btn btn-outline">
                        <i class="fa-solid fa-lock"></i> Se connecter pour acheter
                    </a>
                <?php else: ?>
                    <a href="panier.php?action=ajouter&id=<?= $p['id'] ?>" class="btn btn-primary">
                        + Ajouter au panier
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</main>

<?php include 'footer.php'; ?>