<?php
// Ce script gère le panier d’achat : ajouter, modifier ou supprimer des produits,
// vérifier le stock, calculer le total, valider la commande,
// enregistrer la commande dans la base de données et afficher le contenu du panier.
session_start();
include 'db.php';
include 'auth.php';

if (!isset($_SESSION['panier'])) $_SESSION['panier'] = [];

$action = $_GET['action'] ?? '';
$id     = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($action === 'ajouter' && $id) {
    if (!estConnecte()) {
        $_SESSION['redirect_after_login'] = 'panier.php?action=ajouter&id=' . $id;
        header("Location: login.php"); exit;
    }
    $stmt = $pdo->prepare("SELECT id, stock FROM produits WHERE id = ?");
    $stmt->execute([$id]);
    $produit = $stmt->fetch();
    if ($produit && $produit['stock'] > 0) {
        $qte_actuelle = $_SESSION['panier'][$id] ?? 0;
        if ($qte_actuelle < $produit['stock']) {
            $_SESSION['panier'][$id] = $qte_actuelle + 1;
            $_SESSION['message'] = "Produit ajouté au panier.";
        } else {
            $_SESSION['message'] = "Stock insuffisant.";
        }
    }
    header("Location: panier.php"); exit;
}

if ($action === 'modifier' && $id && isset($_POST['quantite'])) {
    $nouvelle_qte = (int) $_POST['quantite'];
    if ($nouvelle_qte <= 0) {
        unset($_SESSION['panier'][$id]);
    } else {
        $stmt = $pdo->prepare("SELECT stock FROM produits WHERE id = ?");
        $stmt->execute([$id]);
        $produit = $stmt->fetch();
        if ($produit) $_SESSION['panier'][$id] = min($nouvelle_qte, $produit['stock']);
    }
    header("Location: panier.php"); exit;
}

if ($action === 'supprimer' && $id) {
    unset($_SESSION['panier'][$id]);
    header("Location: panier.php"); exit;
}

if ($action === 'vider') {
    $_SESSION['panier'] = [];
    header("Location: panier.php"); exit;
}

if ($action === 'valider' && !empty($_SESSION['panier'])) {
    if (!estConnecte()) {
        $_SESSION['redirect_after_login'] = 'panier.php?action=valider';
        header("Location: login.php"); exit;
    }
    $ids  = array_keys($_SESSION['panier']);
    $in   = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM produits WHERE id IN ($in)");
    $stmt->execute($ids);
    $produits_cmd = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $produits_index = [];
    foreach ($produits_cmd as $p) $produits_index[$p['id']] = $p;

    $stock_suffisant = true;
    foreach ($_SESSION['panier'] as $pid => $qte) {
        if (isset($produits_index[$pid]) && $produits_index[$pid]['stock'] < $qte) {
            $stock_suffisant = false;
            $_SESSION['message'] = "Stock insuffisant pour : " . htmlspecialchars($produits_index[$pid]['nom']);
            break;
        }
    }
    if (!$stock_suffisant) { header("Location: panier.php"); exit; }

    $total = 0;
    foreach ($_SESSION['panier'] as $pid => $qte) {
        if (isset($produits_index[$pid])) $total += $produits_index[$pid]['prix'] * $qte;
    }

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO commandes (total, utilisateur_id) VALUES (?, ?) RETURNING id");
        $stmt->execute([$total, $_SESSION['user_id']]);
        $commande_id = $stmt->fetchColumn();

        $stmt_ligne = $pdo->prepare("INSERT INTO lignes_commande (commande_id, produit_id, quantite, prix_unit) VALUES (?, ?, ?, ?)");
        $stmt_stock = $pdo->prepare("UPDATE produits SET stock = stock - ? WHERE id = ?");

        foreach ($_SESSION['panier'] as $pid => $qte) {
            if (isset($produits_index[$pid])) {
                $stmt_ligne->execute([$commande_id, $pid, $qte, $produits_index[$pid]['prix']]);
                $stmt_stock->execute([$qte, $pid]);
            }
        }
        $pdo->commit();
        $_SESSION['panier'] = [];
        $_SESSION['commande_id']      = $commande_id;
        $_SESSION['commande_total']   = $total;
        $_SESSION['commande_success'] = true;
        header("Location: confirmation.php"); exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['message'] = "Erreur lors de la commande : " . $e->getMessage();
        header("Location: panier.php"); exit;
    }
}

$articles = []; $total = 0;
if (!empty($_SESSION['panier'])) {
    $ids  = array_keys($_SESSION['panier']);
    $in   = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM produits WHERE id IN ($in)");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $p) {
        $qte = $_SESSION['panier'][$p['id']];
        $sous_total = $p['prix'] * $qte;
        $total += $sous_total;
        $articles[] = array_merge($p, ['quantite' => $qte, 'sous_total' => $sous_total]);
    }
}

$page_title = 'Mon Panier — ISGcinéma';
include 'header.php';
?>

<main>
    <h2>🛒 Mon Panier</h2>

    <?php if (!empty($_SESSION['message'])): ?>
        <div class="alert"><?= htmlspecialchars($_SESSION['message']) ?></div>
        <?php unset($_SESSION['message']); ?>
    <?php endif; ?>

    <?php if ($articles): ?>
    <table class="panier-table">
        <thead>
            <tr><th>Produit</th><th>Prix unit.</th><th>Quantité</th><th>Sous-total</th><th>Action</th></tr>
        </thead>
        <tbody>
            <?php foreach ($articles as $a): ?>
            <tr>
                <td>
                    <?php if ($a['image_url']): ?>
                    <img src="<?= htmlspecialchars($a['image_url']) ?>" alt="" class="mini-img">
                    <?php endif; ?>
                    <?= htmlspecialchars($a['nom']) ?>
                </td>
                <td><?= number_format($a['prix'], 2, ',', ' ') ?> DT</td>
                <td>
                    <form method="POST" action="panier.php?action=modifier&id=<?= $a['id'] ?>" class="form-qte">
                        <input type="number" name="quantite" value="<?= $a['quantite'] ?>" min="0" max="<?= $a['stock'] ?>" class="input-qte">
                        <button type="submit" class="btn btn-small">Mettre à jour</button>
                    </form>
                </td>
                <td><strong><?= number_format($a['sous_total'], 2, ',', ' ') ?> DT</strong></td>
                <td>
                    <a href="panier.php?action=supprimer&id=<?= $a['id'] ?>" class="btn btn-danger btn-small"
                       onclick="return confirm('Supprimer cet article ?')">✕ Supprimer</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="panier-total">
        <span>Total :</span>
        <strong><?= number_format($total, 2, ',', ' ') ?> DT</strong>
    </div>

    <div class="panier-actions">
        <a href="panier.php?action=vider" class="btn btn-outline" onclick="return confirm('Vider tout le panier ?')">🗑 Vider le panier</a>
        <a href="index.php" class="btn btn-outline">← Continuer mes achats</a>
        <?php if (!estConnecte()): ?>
            <a href="login.php" class="btn btn-primary"><i class="fa-solid fa-lock"></i> Se connecter pour commander</a>
        <?php else: ?>
            <a href="panier.php?action=valider" class="btn btn-primary">✅ Valider la commande</a>
        <?php endif; ?>
    </div>

    <?php else: ?>
    <div class="panier-vide">
        <p>Votre panier est vide.</p>
        <a href="index.php" class="btn btn-primary">Découvrir les produits</a>
    </div>
    <?php endif; ?>
</main>

<?php include 'footer.php'; ?>