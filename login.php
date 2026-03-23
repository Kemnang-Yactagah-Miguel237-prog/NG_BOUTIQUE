<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/lang.php';

if (isLoggedIn()) { header('Location: index.php'); exit; }

$mode   = $_GET['mode'] ?? 'login';
$errors = [];
$redirect = $_GET['redirect'] ?? 'index.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['login'])) {
        $email = trim($_POST['email'] ?? '');
        $pass  = $_POST['password'] ?? '';

        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($pass, $user['password'])) {
            loginUser($user);
            header('Location: ' . $redirect . '?lang=' . $lang);
            exit;
        } else {
            $errors[] = $lang==='fr' ? 'Email ou mot de passe incorrect.' : 'Invalid email or password.';
        }
    }

    if (isset($_POST['register'])) {
        $name  = trim($_POST['name']  ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $pass  = $_POST['password']         ?? '';
        $pass2 = $_POST['confirm_password'] ?? '';

        if (!$name)  $errors[] = $lang==='fr'?'Nom requis.':'Name required.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = $lang==='fr'?'Email invalide.':'Invalid email.';
        if (strlen($pass) < 6) $errors[] = $lang==='fr'?'Mot de passe min. 6 caractères.':'Password min. 6 chars.';
        if ($pass !== $pass2)  $errors[] = $lang==='fr'?'Les mots de passe ne correspondent pas.':'Passwords do not match.';

        if (empty($errors)) {
            $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $check->execute([$email]);
            if ($check->fetch()) {
                $errors[] = $lang==='fr'?'Email déjà utilisé.':'Email already in use.';
            } else {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $ins  = $pdo->prepare("INSERT INTO users (name,email,phone,password) VALUES (?,?,?,?)");
                $ins->execute([$name,$email,$phone,$hash]);
                $user = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                $user->execute([$pdo->lastInsertId()]);
                loginUser($user->fetch());
                header('Location: ' . $redirect . '?lang=' . $lang);
                exit;
            }
        }
        $mode = 'register';
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $mode==='login' ? t('login_title') : t('register_title') ?> – NG Business</title>
<link rel="stylesheet" href="assets/style.css">
<style>
.auth-page { min-height: 100vh; display: flex; flex-direction: column; }
.auth-wrap { flex: 1; display: flex; align-items: center; justify-content: center; padding: 2rem; background: var(--light); }
.tabs { display: flex; margin-bottom: 1.5rem; border-bottom: 2px solid var(--border); }
.tab { flex: 1; text-align: center; padding: 0.7rem; font-weight: 600; cursor: pointer; color: var(--gray); font-size: 0.9rem; transition: color 0.2s; border-bottom: 3px solid transparent; margin-bottom: -2px; }
.tab.active { color: var(--primary); border-bottom-color: var(--gold); }
</style>
</head>
<body class="auth-page">

<nav class="navbar">
    <a href="index.php" class="navbar-brand">NG <span>Business</span></a>
    <ul class="navbar-nav">
        <li><a href="index.php">← <?= t('home') ?></a></li>
    </ul>
    <div class="lang-switcher">
        <a href="?mode=<?= $mode ?>&lang=en" class="<?= $lang==='en'?'active':'' ?>">EN</a>
        <a href="?mode=<?= $mode ?>&lang=fr" class="<?= $lang==='fr'?'active':'' ?>">FR</a>
    </div>
</nav>

<div class="auth-wrap">
    <div class="form-card" style="width:100%;max-width:440px;">
        <h2 style="font-family:var(--font-display);text-align:center;margin-bottom:0.3rem;">NG <span style="color:var(--gold)">Business</span></h2>
        <p style="text-align:center;color:var(--gray);font-size:0.85rem;margin-bottom:1.5rem;"><?= t('footer_tagline') ?></p>

        <!-- TABS -->
        <div class="tabs">
            <a href="login.php?mode=login&lang=<?= $lang ?>" class="tab <?= $mode==='login'?'active':'' ?>"><?= t('login') ?></a>
            <a href="login.php?mode=register&lang=<?= $lang ?>" class="tab <?= $mode==='register'?'active':'' ?>"><?= t('register') ?></a>
        </div>

        <?php foreach($errors as $e): ?>
            <div class="alert alert-error">❌ <?= $e ?></div>
        <?php endforeach; ?>

        <?php if($mode === 'login'): ?>
        <!-- LOGIN FORM -->
        <form method="POST">
            <div class="form-group">
                <label class="form-label"><?= t('email') ?></label>
                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus>
            </div>
            <div class="form-group">
                <label class="form-label"><?= t('password') ?></label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" name="login" class="btn btn-primary btn-block" style="padding:0.9rem;">
                <?= t('login') ?> →
            </button>
        </form>
        <p style="text-align:center;margin-top:1.2rem;font-size:0.85rem;color:var(--gray);">
            <?= t('no_account') ?> <a href="login.php?mode=register&lang=<?= $lang ?>" style="color:var(--gold);font-weight:600;"><?= t('register') ?></a>
        </p>

        <?php else: ?>
        <!-- REGISTER FORM -->
        <form method="POST">
            <div class="form-group">
                <label class="form-label"><?= t('name') ?> *</label>
                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required autofocus>
            </div>
            <div class="form-group">
                <label class="form-label"><?= t('email') ?> *</label>
                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label"><?= t('phone') ?></label>
                <input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" placeholder="6XX XXX XXX">
            </div>
            <div class="form-group">
                <label class="form-label"><?= t('password') ?> *</label>
                <input type="password" name="password" class="form-control" required minlength="6">
            </div>
            <div class="form-group">
                <label class="form-label"><?= t('confirm_pass') ?> *</label>
                <input type="password" name="confirm_password" class="form-control" required minlength="6">
            </div>
            <button type="submit" name="register" class="btn btn-gold btn-block" style="padding:0.9rem;">
                <?= t('register') ?> →
            </button>
        </form>
        <p style="text-align:center;margin-top:1.2rem;font-size:0.85rem;color:var(--gray);">
            <?= t('have_account') ?> <a href="login.php?mode=login&lang=<?= $lang ?>" style="color:var(--gold);font-weight:600;"><?= t('login') ?></a>
        </p>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
