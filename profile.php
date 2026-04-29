<?php
// Ce script gère l’espace profil utilisateur : afficher les informations du compte
// consulter l’historique et les détails des commandes
// changer le mot de passe
// et permettre l’accès aux options du compte
session_start();
include 'db.php';
include 'auth.php';

connexionRequise();   // Redirige vers login si non connecté

$user = utilisateurCourant();
$errors  = [];
$success = '';

// ── Changement de mot de passe ──────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['changer_mdp'])) {
    $ancien = $_POST['ancien_mdp'] ?? '';
    $new    = $_POST['nouveau_mdp'] ?? '';
    $new2   = $_POST['nouveau_mdp2'] ?? '';

    $stmt = $pdo->prepare("SELECT mot_de_passe FROM utilisateurs WHERE id = ?");
    $stmt->execute([$user['id']]);
    $hash_actuel = $stmt->fetchColumn();

    if (!password_verify($ancien, $hash_actuel)) {
        $errors[] = "Mot de passe actuel incorrect.";
    } elseif (strlen($new) < 8) {
        $errors[] = "Nouveau mot de passe trop court (8 car. min).";
    } elseif ($new !== $new2) {
        $errors[] = "Les nouveaux mots de passe ne correspondent pas.";
    } else {
        $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?")
            ->execute([password_hash($new, PASSWORD_BCRYPT), $user['id']]);
        $success = "Mot de passe modifié avec succès !";
    }
}

// ── Récupérer l'historique des commandes ────────────────────
$stmt = $pdo->prepare("
    SELECT c.id, c.date_cmd, c.total,
           COUNT(lc.id) AS nb_articles
    FROM commandes c
    JOIN lignes_commande lc ON lc.commande_id = c.id
    WHERE c.utilisateur_id = ?
    GROUP BY c.id, c.date_cmd, c.total
    ORDER BY c.date_cmd DESC
");
$stmt->execute([$user['id']]);
$commandes = $stmt->fetchAll();

// ── Détail d'une commande si demandé ────────────────────────
$detail_id = filter_input(INPUT_GET, 'commande', FILTER_VALIDATE_INT);
$detail_lignes = [];
if ($detail_id) {
    // Vérifier que la commande appartient bien à cet utilisateur
    $check = $pdo->prepare("SELECT id FROM commandes WHERE id = ? AND utilisateur_id = ?");
    $check->execute([$detail_id, $user['id']]);
    if ($check->fetch()) {
        $stmt2 = $pdo->prepare("
            SELECT lc.quantite, lc.prix_unit, p.nom, p.image_url
            FROM lignes_commande lc
            JOIN produits p ON p.id = lc.produit_id
            WHERE lc.commande_id = ?
        ");
        $stmt2->execute([$detail_id]);
        $detail_lignes = $stmt2->fetchAll();
    }
}

// Définir le titre de la page pour le header
$page_title = 'Mon profil — ISGcinéma';

// Inclure le header partagé
include 'header.php';
?>

<main>
    <div class="profile-layout">

        <!-- ── Sidebar ── -->
        <aside class="profile-sidebar">
            <div class="profile-avatar">
                <div class="avatar-circle">
                    <?= strtoupper(mb_substr($user['nom'], 0, 1)) ?>
                </div>
                <div class="profile-name"><?= htmlspecialchars($user['nom']) ?></div>
                <div class="profile-email"><?= htmlspecialchars($user['email']) ?></div>
            </div>
            <nav class="profile-nav">
                <a href="profile.php" class="<?= !$detail_id && !isset($_GET['mdp']) ? 'active' : '' ?>">
                    <i class="fa-solid fa-bag-shopping"></i> Mes commandes
                    <?php if ($commandes): ?>
                        <span class="cmd-badge" style="margin-left:auto"><?= count($commandes) ?></span>
                    <?php endif; ?>
                </a>
                <a href="profile.php?mdp=1" class="<?= isset($_GET['mdp']) ? 'active' : '' ?>">
                    <i class="fa-solid fa-lock"></i> Changer mon mot de passe
                </a>
                <hr>
                <a href="index.php">
                    <i class="fa-solid fa-store"></i> Retour à la boutique
                </a>
                <a href="logout.php" class="logout-link">
                    <i class="fa-solid fa-right-from-bracket"></i> Se déconnecter
                </a>
            </nav>
        </aside>

        <!-- ── Contenu principal ── -->
        <div>
            <?php if (isset($_GET['mdp'])): ?>
            <!-- Changer mot de passe -->
            <div class="profile-panel">
                <div class="panel-title"><i class="fa-solid fa-lock"></i> Changer mon mot de passe</div>

                <?php if ($errors): ?>
                <ul class="auth-errors"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
                <?php endif; ?>
                <?php if ($success): ?>
                <div class="auth-success">✅ <?= htmlspecialchars($success) ?></div>
                <?php endif; ?>

                <form method="POST" style="max-width:420px">
                    <div class="form-group">
                        <label>Mot de passe actuel</label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" id="p0" name="ancien_mdp" placeholder="••••••••" required>
                            <button type="button" class="toggle-pw" onclick="togglePw('p0',this)"><i class="fa-solid fa-eye"></i></button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Nouveau mot de passe <span style="color:#aaa;font-weight:400">(8 car. min.)</span></label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-key"></i>
                            <input type="password" id="p1" name="nouveau_mdp" placeholder="••••••••" required minlength="8">
                            <button type="button" class="toggle-pw" onclick="togglePw('p1',this)"><i class="fa-solid fa-eye"></i></button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Confirmer</label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-key"></i>
                            <input type="password" id="p2" name="nouveau_mdp2" placeholder="••••••••" required>
                            <button type="button" class="toggle-pw" onclick="togglePw('p2',this)"><i class="fa-solid fa-eye"></i></button>
                        </div>
                    </div>
                    <button type="submit" name="changer_mdp" class="btn btn-primary" style="padding:12px 24px;font-size:.95rem;">
                        <i class="fa-solid fa-check"></i> Enregistrer
                    </button>
                </form>
            </div>

            <?php elseif ($detail_id && $detail_lignes): ?>
            <!-- Détail d'une commande -->
            <div class="profile-panel">
                <div class="detail-header">
                    <a href="profile.php">← Mes commandes</a>
                </div>
                <div class="panel-title"><i class="fa-solid fa-receipt"></i> Commande #<?= $detail_id ?></div>
                <div class="detail-grid">
                    <?php foreach ($detail_lignes as $l): ?>
                    <div class="detail-item">
                        <?php if ($l['image_url']): ?>
                        <img src="<?= htmlspecialchars($l['image_url']) ?>" alt="">
                        <?php endif; ?>
                        <div>
                            <div class="di-nom"><?= htmlspecialchars($l['nom']) ?></div>
                            <div class="di-meta">Qté : <?= $l['quantite'] ?> × <?= number_format($l['prix_unit'], 2, ',', ' ') ?> €</div>
                        </div>
                        <div class="di-prix"><?= number_format($l['quantite'] * $l['prix_unit'], 2, ',', ' ') ?> €</div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php
                    $total_detail = array_reduce($detail_lignes, fn($c, $l) => $c + $l['quantite'] * $l['prix_unit'], 0);
                ?>
                <div class="panier-total" style="margin-top:20px;">
                    <span>Total :</span>
                    <strong><?= number_format($total_detail, 2, ',', ' ') ?> €</strong>
                </div>
            </div>

            <?php else: ?>
            <!-- Liste des commandes -->
            <div class="profile-panel">
                <div class="panel-title"><i class="fa-solid fa-bag-shopping"></i> Mes commandes</div>

                <?php if ($commandes): ?>
                <div class="commandes-list">
                    <?php foreach ($commandes as $cmd): ?>
                    <a href="profile.php?commande=<?= $cmd['id'] ?>" class="commande-card">
                        <div>
                            <div class="cmd-id">#<?= $cmd['id'] ?></div>
                            <div class="cmd-date"><?= date('d/m/Y à H:i', strtotime($cmd['date_cmd'])) ?></div>
                        </div>
                        <div class="cmd-articles">
                            <span class="cmd-badge"><?= $cmd['nb_articles'] ?> article<?= $cmd['nb_articles'] > 1 ? 's' : '' ?></span>
                        </div>
                        <div class="cmd-total"><?= number_format($cmd['total'], 2, ',', ' ') ?> €</div>
                        <i class="fa-solid fa-chevron-right" style="color:#ccc"></i>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <i class="fa-solid fa-film"></i>
                    <p>Vous n'avez pas encore passé de commande.</p>
                    <a href="index.php" class="btn btn-primary">Découvrir nos films</a>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>

    </div>
</main>

<style>
    .profile-layout {
        display: grid;
        grid-template-columns: 260px 1fr;
        gap: 28px;
        align-items: start;
    }
    @media (max-width: 768px) {
        .profile-layout { grid-template-columns: 1fr; }
    }

    /* Sidebar */
    .profile-sidebar {
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.08);
        overflow: hidden;
    }
    .profile-avatar {
        background: #1a1a2e;
        padding: 28px 20px 24px;
        text-align: center;
    }
    .avatar-circle {
        width: 72px; height: 72px;
        border-radius: 50%;
        background: #e8b84b;
        color: #1a1a2e;
        font-family: 'Bebas Neue', sans-serif;
        font-size: 2rem;
        display: flex; align-items: center; justify-content: center;
        margin: 0 auto 12px;
    }
    .profile-name {
        color: #f2f0ec;
        font-size: 1rem;
        font-weight: 600;
    }
    .profile-email {
        color: rgba(255,255,255,0.45);
        font-size: 0.78rem;
        margin-top: 4px;
        word-break: break-all;
    }
    .profile-nav {
        padding: 12px 0;
    }
    .profile-nav a {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 11px 20px;
        font-size: 0.9rem;
        color: #444;
        text-decoration: none;
        transition: background 0.15s, color 0.15s;
    }
    .profile-nav a:hover, .profile-nav a.active {
        background: #f7f4ef;
        color: #1a1a2e;
    }
    .profile-nav a.active { font-weight: 600; border-left: 3px solid #e8b84b; }
    .profile-nav a i { width: 16px; text-align: center; color: #e8b84b; }
    .profile-nav .logout-link { color: #c0392b; }
    .profile-nav .logout-link i { color: #c0392b; }
    .profile-nav hr { border: none; border-top: 1px solid #eee; margin: 6px 0; }

    /* Main panels */
    .profile-panel {
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.08);
        padding: 28px;
    }
    .panel-title {
        font-size: 1.15rem;
        font-weight: 700;
        color: #1a1a2e;
        margin-bottom: 22px;
        padding-bottom: 14px;
        border-bottom: 2px solid #f0f0f0;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .panel-title i { color: #e8b84b; }

    /* Commandes liste */
    .commandes-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .commande-card {
        border: 1.5px solid #eee;
        border-radius: 10px;
        padding: 14px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        transition: border-color 0.2s, box-shadow 0.2s;
        text-decoration: none;
        color: inherit;
    }
    .commande-card:hover {
        border-color: #e8b84b;
        box-shadow: 0 2px 12px rgba(232,184,75,0.15);
    }
    .commande-card .cmd-id {
        font-family: 'Bebas Neue', sans-serif;
        font-size: 1.1rem;
        color: #1a1a2e;
        min-width: 60px;
    }
    .commande-card .cmd-date {
        font-size: 0.82rem;
        color: #888;
    }
    .commande-card .cmd-articles {
        font-size: 0.82rem;
        color: #555;
    }
    .commande-card .cmd-total {
        font-weight: 700;
        color: #e8b84b;
        font-size: 1rem;
        white-space: nowrap;
    }
    .cmd-badge {
        background: #f0f0f0;
        border-radius: 20px;
        padding: 3px 10px;
        font-size: 0.78rem;
        color: #555;
    }

    /* Détail commande */
    .detail-header {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 20px;
    }
    .detail-header a {
        font-size: 0.85rem;
        color: #888;
        text-decoration: none;
    }
    .detail-header a:hover { color: #1a1a2e; }
    .detail-grid {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .detail-item {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 12px;
        border: 1px solid #eee;
        border-radius: 8px;
    }
    .detail-item img {
        width: 44px; height: 66px;
        object-fit: cover;
        border-radius: 4px;
        flex-shrink: 0;
    }
    .detail-item .di-nom { font-weight: 500; font-size: 0.92rem; }
    .detail-item .di-meta { font-size: 0.82rem; color: #888; margin-top: 3px; }
    .detail-item .di-prix { margin-left: auto; font-weight: 700; color: #e8b84b; white-space: nowrap; }

    /* Formulaire mdp */
    .form-group { margin-bottom: 18px; }
    .form-group label { display:block; font-size:.82rem; font-weight:600; color:#555; margin-bottom:6px; text-transform:uppercase; letter-spacing:.05em; }
    .form-group .input-wrap { position:relative; }
    .form-group .input-wrap i { position:absolute; left:12px; top:50%; transform:translateY(-50%); color:#bbb; font-size:.9rem; }
    .form-group input { width:100%; padding:11px 12px 11px 36px; border:1.5px solid #e0e0e0; border-radius:8px; font-size:.95rem; font-family:inherit; transition:border-color .2s; background:#fafafa; color:#222; }
    .form-group input:focus { outline:none; border-color:#e8b84b; background:#fff; }
    .toggle-pw { position:absolute; right:12px; top:50%; transform:translateY(-50%); background:none; border:none; cursor:pointer; color:#bbb; font-size:.85rem; }

    .auth-errors { background:#ffeaea; border:1px solid #f5c6c6; border-radius:8px; padding:12px 16px; margin-bottom:20px; }
    .auth-errors li { list-style:none; font-size:.88rem; color:#c0392b; padding:2px 0; }
    .auth-errors li::before { content:"⚠ "; }
    .auth-success { background:#d4edda; border:1px solid #c3e6cb; border-radius:8px; padding:12px 16px; margin-bottom:20px; color:#155724; font-size:.9rem; }

    .empty-state {
        text-align: center; padding: 48px 20px; color: #aaa;
    }
    .empty-state i { font-size: 2.5rem; margin-bottom: 12px; display: block; }
    .empty-state p { margin-bottom: 16px; }
</style>

<script>
function togglePw(id,btn){
    const input=document.getElementById(id),icon=btn.querySelector('i');
    input.type=input.type==='password'?'text':'password';
    icon.classList.toggle('fa-eye'); icon.classList.toggle('fa-eye-slash');
}
</script>

</body>
</html>