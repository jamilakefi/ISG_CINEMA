<?php
// Ce script affiche la confirmation de commande après un achat
// récupère les détails des produits commandés depuis la base de données
// calcule et affiche le total payé
// puis propose à l’utilisateur de voir ses commandes ou revenir à la boutique
session_start();
include 'db.php';
include 'auth.php';

if (empty($_SESSION['commande_success'])) {
    header("Location: index.php"); exit;
}

$commande_id    = $_SESSION['commande_id'];
$commande_total = $_SESSION['commande_total'];
unset($_SESSION['commande_success'], $_SESSION['commande_id'], $_SESSION['commande_total']);

$stmt = $pdo->prepare("
    SELECT lc.quantite, lc.prix_unit, p.nom
    FROM lignes_commande lc
    JOIN produits p ON p.id = lc.produit_id
    WHERE lc.commande_id = ?
    ORDER BY lc.id
");
$stmt->execute([$commande_id]);
$lignes = $stmt->fetchAll();

$page_title = 'Commande confirmée — ISGcinéma';
include 'header.php';
?>

<main>
    <div class="confirmation">
        <div class="confirmation-icon">🎉</div>
        <h2>Commande confirmée !</h2>
        <p>Merci pour votre commande. Référence : <strong>#<?= $commande_id ?></strong></p>

        <table class="panier-table" style="max-width:500px; margin: 24px auto;">
            <thead>
                <tr><th>Produit</th><th>Qté</th><th>Prix unit.</th><th>Sous-total</th></tr>
            </thead>
            <tbody>
                <?php foreach ($lignes as $l): ?>
                <tr>
                    <td><?= htmlspecialchars($l['nom']) ?></td>
                    <td><?= $l['quantite'] ?></td>
                    <td><?= number_format($l['prix_unit'], 2, ',', ' ') ?> DT</td>
                    <td><?= number_format($l['quantite'] * $l['prix_unit'], 2, ',', ' ') ?> DT</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="panier-total">
            <span>Total payé :</span>
            <strong><?= number_format($commande_total, 2, ',', ' ') ?> DT</strong>
        </div>

        <div style="display:flex;gap:12px;justify-content:center;margin-top:24px;">
            <a href="profile.php" class="btn btn-outline">📋 Voir mes commandes</a>
            <a href="index.php" class="btn btn-primary">← Retour à la boutique</a>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>