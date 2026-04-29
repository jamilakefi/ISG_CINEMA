<?php
// Ce script gère l’authentification des utilisateurs : inscription, connexion et déconnexion
// vérifie les informations saisies, sécurise les mots de passe
// enregistre/récupère les utilisateurs depuis la base de données
// puis affiche les formulaires de connexion et d’inscription
session_start();
include 'db.php';
include 'auth.php';

// Déjà connecté → rediriger
if (estConnecte() && !(isset($_GET["action"]) && $_GET["action"] === "logout")) {
    header("Location: index.php");
    exit;
}

$tab    = $_GET['tab'] ?? 'login';   // 'login' | 'register'
$errors = [];
$success = '';

// ── Déconnexion ──────────────────────────────────────────────
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    deconnecter();
    header("Location: login.php?tab=login");
    exit;
}

// ── Traitement INSCRIPTION ───────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $tab  = 'register';
    $nom  = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $mdp  = $_POST['mot_de_passe'] ?? '';
    $mdp2 = $_POST['mot_de_passe2'] ?? '';

    if (!$nom)                       
        { $errors[] = "Le nom est requis.";}
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) 
        {$errors[] = "Email invalide.";}
    if (strlen($mdp) < 8)             
        {$errors[] = "Mot de passe trop court (8 car. min).";}
    if ($mdp !== $mdp2)               
        {$errors[] = "Les mots de passe ne correspondent pas.";}

    if (!$errors) {
        // Vérifier unicité
        $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = "Cet email est déjà utilisé.";
        } else {
            $hash = password_hash($mdp, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO utilisateurs (nom, email, mot_de_passe) VALUES (?, ?, ?) RETURNING id");
            $stmt->execute([$nom, $email, $hash]);
            $id = $stmt->fetchColumn();

            $_SESSION['user_id']    = $id;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_nom']   = $nom;

            $redirect = $_SESSION['redirect_after_login'] ?? 'index.php';
            unset($_SESSION['redirect_after_login']);
            header("Location: $redirect");
            exit;
        }
    }
}

// ── Traitement CONNEXION ─────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $tab   = 'login';
    $email = trim($_POST['email'] ?? '');
    $mdp   = $_POST['mot_de_passe'] ?? '';

    if (!$email || !$mdp) {
        $errors[] = "Veuillez remplir tous les champs.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($mdp, $user['mot_de_passe'])) {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_nom']   = $user['nom'];

            $redirect = $_SESSION['redirect_after_login'] ?? 'index.php';
            unset($_SESSION['redirect_after_login']);
            header("Location: $redirect");
            exit;
        } else {
            $errors[] = "Email ou mot de passe incorrect.";
        }
    }
}

// Définir le titre de la page pour le header
$page_title = $tab === 'login' ? 'Connexion — ISGcinéma' : 'Inscription — ISGcinéma';

// Inclure le header partagé
include 'header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card">

        <div class="auth-banner">
            <div class="auth-logo"><span>▶</span> ISG<em>cinéma</em></div>
            <div class="auth-subtitle">Votre cinémathèque en ligne</div>
        </div>

        <div class="auth-tabs">
            <a href="?tab=login"    class="auth-tab <?= $tab === 'login'    ? 'active' : '' ?>">Connexion</a>
            <a href="?tab=register" class="auth-tab <?= $tab === 'register' ? 'active' : '' ?>">Inscription</a>
        </div>

        <!-- ── CONNEXION ── -->
        <?php if ($tab === 'login'): ?>
        <form class="auth-form" method="POST" action="?tab=login">
            <?php if ($errors): ?>
            <ul class="auth-errors">
                <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
            </ul>
            <?php endif; ?>
            <?php if (!empty($_GET['registered'])): ?>
            <div class="auth-success">✅ Compte créé ! Connectez-vous dès maintenant.</div>
            <?php endif; ?>
            <?php if (!empty($_GET['reset'])): ?>
            <div class="auth-success">✅ Mot de passe réinitialisé avec succès.</div>
            <?php endif; ?>

            <div class="form-group">
                <label for="l-email">Email</label>
                <div class="input-wrap">
                    <i class="fa-solid fa-envelope"></i>
                    <input type="email" id="l-email" name="email" placeholder="vous@exemple.com"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label for="l-mdp">Mot de passe</label>
                <div class="input-wrap">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" id="l-mdp" name="mot_de_passe" placeholder="••••••••" required>
                    <button type="button" class="toggle-pw" onclick="togglePw('l-mdp',this)">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" name="login" class="btn-auth">
                <i class="fa-solid fa-right-to-bracket"></i> Se connecter
            </button>
            <p class="divider">Pas encore de compte ? <a href="?tab=register" style="color:#e8b84b;">S'inscrire</a></p>
        </form>

        <!-- ── INSCRIPTION ── -->
        <?php else: ?>
        <form class="auth-form" method="POST" action="?tab=register">
            <?php if ($errors): ?>
            <ul class="auth-errors">
                <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
            </ul>
            <?php endif; ?>

            <div class="form-group">
                <label for="r-nom">Nom complet</label>
                <div class="input-wrap">
                    <i class="fa-solid fa-user"></i>
                    <input type="text" id="r-nom" name="nom" placeholder="Jean Dupont"
                           value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label for="r-email">Email</label>
                <div class="input-wrap">
                    <i class="fa-solid fa-envelope"></i>
                    <input type="email" id="r-email" name="email" placeholder="vous@exemple.com"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label for="r-mdp">Mot de passe <span style="color:#aaa;font-weight:400">(8 car. min.)</span></label>
                <div class="input-wrap">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" id="r-mdp" name="mot_de_passe" placeholder="••••••••" required minlength="8">
                    <button type="button" class="toggle-pw" onclick="togglePw('r-mdp',this)">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </div>
            </div>

            <div class="form-group">
                <label for="r-mdp2">Confirmer le mot de passe</label>
                <div class="input-wrap">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" id="r-mdp2" name="mot_de_passe2" placeholder="••••••••" required>
                    <button type="button" class="toggle-pw" onclick="togglePw('r-mdp2',this)">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" name="register" class="btn-auth">
                <i class="fa-solid fa-user-plus"></i> Créer mon compte
            </button>
            <p class="divider">Déjà inscrit ? <a href="?tab=login" style="color:#e8b84b;">Se connecter</a></p>
        </form>
        <?php endif; ?>

    </div>
</div>

<style>
    /* ── Page auth ── */
    .auth-wrapper {
        min-height: calc(100vh - 70px);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 40px 20px;
        background: #f4f6f9;
    }

    .auth-card {
        background: #fff;
        border-radius: 16px;
        box-shadow: 0 8px 40px rgba(0,0,0,0.12);
        width: 100%;
        max-width: 440px;
        overflow: hidden;
    }

    .auth-banner {
        background: #1a1a2e;
        padding: 32px 32px 28px;
        text-align: center;
        position: relative;
        overflow: hidden;
    }
    .auth-banner::before {
        content: '';
        position: absolute;
        top: -40px; right: -40px;
        width: 150px; height: 150px;
        border-radius: 50%;
        background: rgba(232,184,75,0.08);
    }
    .auth-banner::after {
        content: '';
        position: absolute;
        bottom: -30px; left: -20px;
        width: 100px; height: 100px;
        border-radius: 50%;
        background: rgba(232,184,75,0.06);
    }
    .auth-logo {
        font-family: 'Bebas Neue', sans-serif;
        font-size: 2rem;
        color: #f2f0ec;
        letter-spacing: 0.06em;
        position: relative;
        z-index: 1;
    }
    .auth-logo em { color: #e8b84b; font-style: normal; }
    .auth-logo span { font-size: 1.4rem; margin-right: 6px; }
    .auth-subtitle {
        color: rgba(255,255,255,0.5);
        font-size: 0.85rem;
        margin-top: 6px;
        position: relative;
        z-index: 1;
    }

    /* Tabs */
    .auth-tabs {
        display: flex;
        border-bottom: 2px solid #eee;
    }
    .auth-tab {
        flex: 1;
        padding: 16px;
        text-align: center;
        font-weight: 600;
        font-size: 0.9rem;
        cursor: pointer;
        color: #999;
        background: none;
        border: none;
        border-bottom: 3px solid transparent;
        margin-bottom: -2px;
        transition: color 0.2s, border-color 0.2s;
        text-decoration: none;
        display: block;
    }
    .auth-tab.active {
        color: #1a1a2e;
        border-bottom-color: #e8b84b;
    }
    .auth-tab:hover { color: #1a1a2e; }

    /* Form */
    .auth-form {
        padding: 28px 32px 32px;
    }

    .form-group {
        margin-bottom: 18px;
    }
    .form-group label {
        display: block;
        font-size: 0.82rem;
        font-weight: 600;
        color: #555;
        margin-bottom: 6px;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }
    .form-group .input-wrap {
        position: relative;
    }
    .form-group .input-wrap i {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #bbb;
        font-size: 0.9rem;
    }
    .form-group input {
        width: 100%;
        padding: 11px 12px 11px 36px;
        border: 1.5px solid #e0e0e0;
        border-radius: 8px;
        font-size: 0.95rem;
        font-family: inherit;
        transition: border-color 0.2s, box-shadow 0.2s;
        background: #fafafa;
        color: #222;
    }
    .form-group input:focus {
        outline: none;
        border-color: #e8b84b;
        box-shadow: 0 0 0 3px rgba(232,184,75,0.15);
        background: #fff;
    }

    .btn-auth {
        width: 100%;
        padding: 13px;
        background: #1a1a2e;
        color: #e8b84b;
        border: none;
        border-radius: 8px;
        font-size: 1rem;
        font-weight: 700;
        font-family: inherit;
        cursor: pointer;
        letter-spacing: 0.03em;
        transition: opacity 0.2s, transform 0.1s;
    }
    .btn-auth:hover { opacity: 0.88; }
    .btn-auth:active { transform: scale(0.98); }

    .auth-errors {
        background: #ffeaea;
        border: 1px solid #f5c6c6;
        border-radius: 8px;
        padding: 12px 16px;
        margin-bottom: 20px;
    }
    .auth-errors li {
        list-style: none;
        font-size: 0.88rem;
        color: #c0392b;
        padding: 2px 0;
    }
    .auth-errors li::before { content: "⚠ "; }

    .auth-success {
        background: #d4edda;
        border: 1px solid #c3e6cb;
        border-radius: 8px;
        padding: 12px 16px;
        margin-bottom: 20px;
        color: #155724;
        font-size: 0.9rem;
    }

    .divider {
        text-align: center;
        margin: 20px 0 0;
        font-size: 0.82rem;
        color: #aaa;
    }

    /* Toggle password */
    .toggle-pw {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        cursor: pointer;
        color: #bbb;
        font-size: 0.85rem;
        padding: 0;
    }
    .toggle-pw:hover { color: #666; }
</style>

<script>
function togglePw(id, btn) {
    const input = document.getElementById(id);
    const icon  = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
</script>
</body>
</html>