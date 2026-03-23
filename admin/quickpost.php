<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/lang.php';

requireAdmin();

$msg     = '';
$parsed  = null;
$errors  = [];

// Ensure uploads folder exists
if (!is_dir(__DIR__ . '/../assets/uploads')) {
    mkdir(__DIR__ . '/../assets/uploads', 0775, true);
}

// Auto-parse the WhatsApp message
function parseWhatsAppMessage($text) {
    $data = [
        'name_fr'        => '',
        'name_en'        => '',
        'description_fr' => '',
        'description_en' => '',
        'price'          => '',
        'sizes'          => '',
        'colors'         => '',
        'stock'          => 10,
    ];

    $lines = array_map('trim', explode("\n", trim($text)));

    foreach ($lines as $line) {
        $clean = preg_replace('/^[\p{So}\p{Sm}\p{Sc}\p{Sk}\p{Po}\s]+/u', '', $line);
        $lower = strtolower($clean);

        // Price
        if (preg_match('/prix\s*[:\-]?\s*([\d\s]+)/ui', $line, $m)) {
            $data['price'] = preg_replace('/\s+/', '', $m[1]);
        } elseif (preg_match('/price\s*[:\-]?\s*([\d\s]+)/ui', $line, $m)) {
            $data['price'] = preg_replace('/\s+/', '', $m[1]);
        } elseif (preg_match('/([\d\s]{4,})\s*(fcfa|xaf|cdf)?/ui', $line, $m) && !$data['price']) {
            $data['price'] = preg_replace('/\s+/', '', $m[1]);
        }

        // Size
        if (preg_match('/taille\s*[:\-]?\s*(.+)/ui', $line, $m)) {
            $data['sizes'] = trim($m[1]);
        } elseif (preg_match('/size\s*[:\-]?\s*(.+)/ui', $line, $m)) {
            $data['sizes'] = trim($m[1]);
        } elseif (preg_match('/pointure\s*[:\-]?\s*(.+)/ui', $line, $m)) {
            $data['sizes'] = trim($m[1]);
        }

        // Color
        if (preg_match('/couleur\s*[:\-]?\s*(.+)/ui', $line, $m)) {
            $data['colors'] = trim($m[1]);
        } elseif (preg_match('/color\s*[:\-]?\s*(.+)/ui', $line, $m)) {
            $data['colors'] = trim($m[1]);
        }

        // Stock
        if (preg_match('/stock\s*[:\-]?\s*(\d+)/ui', $line, $m)) {
            $data['stock'] = intval($m[1]);
        } elseif (preg_match('/quantit[eé]\s*[:\-]?\s*(\d+)/ui', $line, $m)) {
            $data['stock'] = intval($m[1]);
        }

        // Description
        if (preg_match('/desc[a-z]*\s*[:\-]?\s*(.+)/ui', $line, $m)) {
            $data['description_fr'] = trim($m[1]);
            $data['description_en'] = trim($m[1]);
        }
    }

    // Product name = first non-empty line that isn't a field
    foreach ($lines as $line) {
        $l = trim($line);
        if (!$l) continue;
        $llow = strtolower($l);
        if (preg_match('/prix|price|taille|size|couleur|color|stock|quantit|desc/i', $l)) continue;
        // Strip emojis from name
        $name = trim(preg_replace('/[\x{1F000}-\x{1FFFF}]|[\x{2600}-\x{27BF}]/u', '', $l));
        $name = trim(preg_replace('/^[\s\-\*\#]+/', '', $name));
        if (strlen($name) > 2) {
            $data['name_fr'] = $name;
            $data['name_en'] = $name;
            break;
        }
    }

    return $data;
}

// Handle parse preview
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['preview'])) {
    $parsed = parseWhatsAppMessage($_POST['message'] ?? '');
}

// Handle final save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_product'])) {
    $name_fr        = trim($_POST['name_fr']        ?? '');
    $name_en        = trim($_POST['name_en']        ?? '');
    $description_fr = trim($_POST['description_fr'] ?? '');
    $description_en = trim($_POST['description_en'] ?? '');
    $price          = floatval($_POST['price']       ?? 0);
    $stock          = intval($_POST['stock']         ?? 0);
    $sizes          = trim($_POST['sizes']           ?? '');
    $colors         = trim($_POST['colors']          ?? '');
    $category_id    = intval($_POST['category_id']  ?? 0);

    if (!$name_fr) $errors[] = 'Nom du produit requis.';
    if (!$price)   $errors[] = 'Prix requis.';

    // Handle image upload
    $image = null;
    if (!empty($_FILES['image']['name'])) {
        $ext   = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $fname = uniqid('prod_') . '.' . $ext;
        move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/../assets/uploads/' . $fname);
        $image = $fname;
    }

    if (empty($errors)) {
        $sql = "INSERT INTO products (category_id,name_en,name_fr,description_en,description_fr,price,stock,sizes,colors,image,status)
                VALUES (?,?,?,?,?,?,?,?,?,?,'active')";
        $pdo->prepare($sql)->execute([$category_id, $name_en, $name_fr, $description_en, $description_fr, $price, $stock, $sizes, $colors, $image]);
        $msg = 'success';
    }
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name_fr")->fetchAll();
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Quick Post – Admin NG Business</title>
<link rel="stylesheet" href="../assets/style.css">
<style>
.qp-layout { display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; align-items: start; }
.qp-box { background: white; border-radius: var(--radius); padding: 1.8rem; box-shadow: var(--shadow); }
.qp-box h3 { font-family: var(--font-display); font-size: 1.2rem; margin-bottom: 1.2rem; display: flex; align-items: center; gap: 0.5rem; }
textarea.message-box {
    width: 100%;
    min-height: 200px;
    padding: 1rem;
    border: 2px dashed var(--gold);
    border-radius: var(--radius);
    font-family: var(--font-body);
    font-size: 0.95rem;
    line-height: 1.7;
    resize: vertical;
    background: #fdf9f0;
    outline: none;
    transition: border-color 0.2s;
}
textarea.message-box:focus { border-color: var(--accent); background: white; }
.example-box {
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    border-radius: var(--radius-sm);
    padding: 1rem;
    font-size: 0.85rem;
    line-height: 1.8;
    margin-bottom: 1.2rem;
    color: #166534;
}
.example-box strong { display: block; margin-bottom: 0.5rem; color: #14532d; }
.parsed-badge { display: inline-block; background: #d1fae5; color: #065f46; padding: 2px 8px; border-radius: 4px; font-size: 0.78rem; font-weight: 600; margin-left: 0.5rem; }
@media(max-width:768px){ .qp-layout{ grid-template-columns:1fr; } }
</style>
</head>
<body>
<div class="admin-layout">
<aside class="admin-sidebar">
    <h2>⚙️ NG Business Admin</h2>
    <ul class="admin-nav">
        <li><a href="dashboard.php">📊 Dashboard</a></li>
        <li><a href="products.php">👗 Produits</a></li>
        <li><a href="orders.php">📦 Commandes</a></li>
        <li><a href="users.php">👥 Clients</a></li>
        <li><a href="quickpost.php" class="active">⚡ Quick Post</a></li>
        <li style="margin-top:2rem;"><a href="../index.php">🏠 Voir la boutique</a></li>
        <li><a href="../logout.php">🚪 Déconnexion</a></li>
    </ul>
</aside>

<main class="admin-content">
    <h1 style="font-family:var(--font-display);font-size:1.8rem;margin-bottom:0.3rem;">⚡ Quick Post</h1>
    <p style="color:var(--gray);margin-bottom:2rem;">Copiez votre message WhatsApp et publiez instantanément sur la boutique.</p>

    <?php if($msg === 'success'): ?>
        <div class="alert alert-success">✅ Produit publié avec succès sur la boutique ! <a href="../index.php" target="_blank" style="font-weight:600;">Voir la boutique →</a></div>
    <?php endif; ?>
    <?php foreach($errors as $e): ?>
        <div class="alert alert-error">❌ <?= $e ?></div>
    <?php endforeach; ?>

    <div class="qp-layout">
        <!-- LEFT: PASTE MESSAGE -->
        <div>
            <div class="qp-box">
                <h3>📱 Coller le message WhatsApp</h3>

                <div class="example-box">
                    <strong>📌 Format recommandé :</strong>
                    👗 Robe Élégante Ankara<br>
                    💰 Prix: 35000 FCFA<br>
                    📏 Taille: S, M, L, XL<br>
                    🎨 Couleur: Black, Red, Blue<br>
                    📦 Stock: 20<br>
                    📝 Description: Belle robe en tissu Ankara
                </div>

                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <textarea name="message" class="message-box" placeholder="Collez votre message WhatsApp ici..."><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" name="preview" class="btn btn-gold btn-block">
                        🔍 Analyser le message
                    </button>
                </form>
            </div>
        </div>

        <!-- RIGHT: PARSED RESULT / FORM -->
        <div>
            <?php if($parsed || isset($_POST['save_product'])): ?>
            <?php $d = $parsed ?? $_POST; ?>
            <div class="qp-box">
                <h3>✅ Produit détecté <span class="parsed-badge">Vérifiez et corrigez</span></h3>

                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="message" value="<?= htmlspecialchars($_POST['message'] ?? '') ?>">

                    <div class="form-group">
                        <label class="form-label">Nom du produit (FR) *</label>
                        <input type="text" name="name_fr" class="form-control" value="<?= htmlspecialchars($d['name_fr'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nom du produit (EN)</label>
                        <input type="text" name="name_en" class="form-control" value="<?= htmlspecialchars($d['name_en'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Prix (FCFA) *</label>
                        <input type="number" name="price" class="form-control" value="<?= htmlspecialchars($d['price'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Taille (séparées par virgule)</label>
                        <input type="text" name="sizes" class="form-control" value="<?= htmlspecialchars($d['sizes'] ?? '') ?>" placeholder="S,M,L,XL">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Couleur (séparées par virgule)</label>
                        <input type="text" name="colors" class="form-control" value="<?= htmlspecialchars($d['colors'] ?? '') ?>" placeholder="Black,White,Red">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Stock</label>
                        <input type="number" name="stock" class="form-control" value="<?= htmlspecialchars($d['stock'] ?? 10) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Catégorie</label>
                        <select name="category_id" class="form-control form-select">
                            <option value="">– Choisir –</option>
                            <?php foreach($categories as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name_fr']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea name="description_fr" class="form-control" rows="2"><?= htmlspecialchars($d['description_fr'] ?? '') ?></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">📷 Photo du produit</label>
                        <input type="file" name="image" class="form-control" accept="image/*">
                    </div>

                    <button type="submit" name="save_product" class="btn btn-primary btn-block" style="padding:0.9rem;font-size:1rem;">
                        🚀 Publier sur la boutique
                    </button>
                </form>
            </div>
            <?php else: ?>
            <div class="qp-box" style="text-align:center;padding:3rem 1.5rem;">
                <div style="font-size:4rem;margin-bottom:1rem;">📋</div>
                <h3 style="font-family:var(--font-display);margin-bottom:0.5rem;">Comment ça marche</h3>
                <ol style="text-align:left;color:var(--gray);font-size:0.9rem;line-height:2;padding-left:1.2rem;">
                    <li>Copiez votre message WhatsApp</li>
                    <li>Collez-le dans la zone de texte</li>
                    <li>Cliquez sur <strong>Analyser</strong></li>
                    <li>Vérifiez les infos détectées</li>
                    <li>Ajoutez une photo</li>
                    <li>Cliquez sur <strong>Publier</strong> ✅</li>
                </ol>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- RECENT POSTS -->
    <div style="margin-top:2rem;">
        <h2 style="font-family:var(--font-display);margin-bottom:1rem;">🕐 Derniers produits ajoutés</h2>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Produit</th>
                    <th>Prix</th>
                    <th>Stock</th>
                    <th>Date</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php
                $recent = $pdo->query("SELECT * FROM products WHERE status='active' ORDER BY created_at DESC LIMIT 8")->fetchAll();
                foreach($recent as $p):
                ?>
                <tr>
                    <td><strong><?= htmlspecialchars($p['name_fr']) ?></strong></td>
                    <td><?= number_format($p['price'],0,',',' ') ?> FCFA</td>
                    <td><?= $p['stock'] ?></td>
                    <td style="color:var(--gray);font-size:0.82rem;"><?= date('d/m/Y H:i', strtotime($p['created_at'])) ?></td>
                    <td>
                        <a href="products.php?edit=<?= $p['id'] ?>" class="btn btn-outline btn-sm">✏️</a>
                        <a href="../product.php?id=<?= $p['id'] ?>" target="_blank" class="btn btn-outline btn-sm">👁️</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>
</div>
</body>
</html>
