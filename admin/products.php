<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/lang.php';

requireAdmin();

// Ensure uploads folder exists
if (!is_dir(__DIR__ . '/../assets/uploads')) {
    mkdir(__DIR__ . '/../assets/uploads', 0775, true);
}

$msg = '';

// Delete product
if (isset($_GET['delete'])) {
    $pdo->prepare("UPDATE products SET status='inactive' WHERE id=?")->execute([intval($_GET['delete'])]);
    header('Location: products.php?lang='.$lang.'&msg=deleted');
    exit;
}

// Get product for edit
$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id=?");
    $stmt->execute([intval($_GET['edit'])]);
    $edit = $stmt->fetch();
}

// Save product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_product'])) {
    $data = [
        'category_id'    => intval($_POST['category_id']),
        'name_en'        => trim($_POST['name_en']),
        'name_fr'        => trim($_POST['name_fr']),
        'description_en' => trim($_POST['description_en']),
        'description_fr' => trim($_POST['description_fr']),
        'price'          => floatval($_POST['price']),
        'stock'          => intval($_POST['stock']),
        'sizes'          => trim($_POST['sizes']),
        'colors'         => trim($_POST['colors']),
        'status'         => $_POST['status'],
    ];

    // Handle image upload
    $image = $_POST['old_image'] ?? null;
    if (!empty($_FILES['image']['name'])) {
        $ext  = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $fname = uniqid('prod_') . '.' . $ext;
        move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/../assets/uploads/' . $fname);
        $image = $fname;
    }

    if (isset($_POST['product_id']) && $_POST['product_id']) {
        $sql = "UPDATE products SET category_id=:category_id,name_en=:name_en,name_fr=:name_fr,description_en=:description_en,description_fr=:description_fr,price=:price,stock=:stock,sizes=:sizes,colors=:colors,status=:status,image=:image WHERE id=:id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_merge($data, ['image' => $image, 'id' => intval($_POST['product_id'])]));
        $msg = 'updated';
    } else {
        $sql = "INSERT INTO products (category_id,name_en,name_fr,description_en,description_fr,price,stock,sizes,colors,status,image) VALUES (:category_id,:name_en,:name_fr,:description_en,:description_fr,:price,:stock,:sizes,:colors,:status,:image)";
        $pdo->prepare($sql)->execute(array_merge($data, ['image' => $image]));
        $msg = 'added';
    }
    header('Location: products.php?lang='.$lang.'&msg='.$msg);
    exit;
}

// List
$products = $pdo->query("SELECT p.*, c.name_en as cat_en FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.status != 'inactive' ORDER BY p.created_at DESC")->fetchAll();
$categories = $pdo->query("SELECT * FROM categories ORDER BY name_en")->fetchAll();
$display_msg = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $lang==='fr'?'Produits':'Products' ?> – Admin NG Business</title>
<link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<div class="admin-layout">
<aside class="admin-sidebar">
    <h2>⚙️ NG Business Admin</h2>
    <ul class="admin-nav">
        <li><a href="dashboard.php">📊 Dashboard</a></li>
        <li><a href="products.php" class="active">👗 <?= $lang==='fr'?'Produits':'Products' ?></a></li>
        <li><a href="orders.php">📦 <?= $lang==='fr'?'Commandes':'Orders' ?></a></li>
        <li><a href="users.php">👥 <?= $lang==='fr'?'Clients':'Customers' ?></a></li>
        <li style="margin-top:2rem;"><a href="../index.php">🏠 <?= $lang==='fr'?'Voir la boutique':'View Shop' ?></a></li>
        <li><a href="../logout.php">🚪 <?= t('logout') ?></a></li>
    </ul>
</aside>

<main class="admin-content">
    <?php if($display_msg === 'added'): ?>
        <div class="alert alert-success">✅ <?= $lang==='fr'?'Produit ajouté.':'Product added.' ?></div>
    <?php elseif($display_msg === 'updated'): ?>
        <div class="alert alert-success">✅ <?= $lang==='fr'?'Produit mis à jour.':'Product updated.' ?></div>
    <?php elseif($display_msg === 'deleted'): ?>
        <div class="alert alert-warning">🗑️ <?= $lang==='fr'?'Produit supprimé.':'Product deleted.' ?></div>
    <?php endif; ?>

    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;">
        <h1 style="font-family:var(--font-display);font-size:1.8rem;">👗 <?= $lang==='fr'?'Produits':'Products' ?></h1>
        <a href="products.php?add=1&lang=<?= $lang ?>" class="btn btn-primary">+ <?= $lang==='fr'?'Ajouter un produit':'Add Product' ?></a>
    </div>

    <!-- ADD/EDIT FORM -->
    <?php if(isset($_GET['add']) || $edit): ?>
    <div style="background:white;border-radius:var(--radius);padding:2rem;box-shadow:var(--shadow);margin-bottom:2rem;">
        <h2 style="font-family:var(--font-display);margin-bottom:1.5rem;">
            <?= $edit ? ($lang==='fr'?'Modifier le produit':'Edit Product') : ($lang==='fr'?'Nouveau produit':'New Product') ?>
        </h2>
        <form method="POST" enctype="multipart/form-data">
            <?php if($edit): ?><input type="hidden" name="product_id" value="<?= $edit['id'] ?>">
            <input type="hidden" name="old_image" value="<?= $edit['image'] ?>"><?php endif; ?>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                <div class="form-group">
                    <label class="form-label">Name (EN) *</label>
                    <input type="text" name="name_en" class="form-control" value="<?= htmlspecialchars($edit['name_en'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Nom (FR) *</label>
                    <input type="text" name="name_fr" class="form-control" value="<?= htmlspecialchars($edit['name_fr'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Description (EN)</label>
                    <textarea name="description_en" class="form-control" rows="2"><?= htmlspecialchars($edit['description_en'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Description (FR)</label>
                    <textarea name="description_fr" class="form-control" rows="2"><?= htmlspecialchars($edit['description_fr'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label"><?= t('category') ?></label>
                    <select name="category_id" class="form-control form-select">
                        <option value="">–</option>
                        <?php foreach($categories as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= ($edit['category_id'] ?? '') == $c['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['name_en']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label"><?= t('price') ?> (FCFA) *</label>
                    <input type="number" name="price" class="form-control" value="<?= $edit['price'] ?? '' ?>" step="500" min="0" required>
                </div>
                <div class="form-group">
                    <label class="form-label"><?= t('in_stock') ?></label>
                    <input type="number" name="stock" class="form-control" value="<?= $edit['stock'] ?? 0 ?>" min="0">
                </div>
                <div class="form-group">
                    <label class="form-label"><?= t('size') ?> (<?= $lang==='fr'?'séparées par virgule':'comma separated' ?>)</label>
                    <input type="text" name="sizes" class="form-control" value="<?= htmlspecialchars($edit['sizes'] ?? '') ?>" placeholder="S,M,L,XL">
                </div>
                <div class="form-group">
                    <label class="form-label"><?= t('color') ?> (<?= $lang==='fr'?'séparées par virgule':'comma separated' ?>)</label>
                    <input type="text" name="colors" class="form-control" value="<?= htmlspecialchars($edit['colors'] ?? '') ?>" placeholder="Black,White,Red">
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-control form-select">
                        <option value="active" <?= ($edit['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= ($edit['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label"><?= $lang==='fr'?'Image produit':'Product Image' ?></label>
                    <input type="file" name="image" class="form-control" accept="image/*">
                    <?php if(!empty($edit['image'])): ?>
                    <small style="color:var(--gray);"><?= $lang==='fr'?'Image actuelle:':'Current:' ?> <?= $edit['image'] ?></small>
                    <?php endif; ?>
                </div>
            </div>

            <div style="display:flex;gap:1rem;margin-top:1rem;">
                <button type="submit" name="save_product" class="btn btn-primary"><?= t('save') ?></button>
                <a href="products.php?lang=<?= $lang ?>" class="btn btn-outline"><?= t('cancel') ?></a>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <!-- PRODUCTS TABLE -->
    <table class="data-table">
        <thead>
            <tr>
                <th>ID</th>
                <th><?= $lang==='fr'?'Produit':'Product' ?></th>
                <th><?= t('category') ?></th>
                <th><?= t('price') ?></th>
                <th><?= t('in_stock') ?></th>
                <th>Status</th>
                <th><?= $lang==='fr'?'Actions':'Actions' ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($products as $p): ?>
            <tr>
                <td style="color:var(--gray);font-size:0.82rem;">#<?= $p['id'] ?></td>
                <td><strong><?= htmlspecialchars($p['name_en']) ?></strong><br><small style="color:var(--gray);"><?= htmlspecialchars($p['name_fr']) ?></small></td>
                <td><?= htmlspecialchars($p['cat_en'] ?? '–') ?></td>
                <td><?= number_format($p['price'],0,',',' ') ?> FCFA</td>
                <td><?= $p['stock'] ?></td>
                <td><span class="badge" style="background:<?= $p['status']==='active'?'#d1fae5':'#fee2e2' ?>;color:<?= $p['status']==='active'?'#065f46':'#991b1b' ?>;"><?= $p['status'] ?></span></td>
                <td style="display:flex;gap:0.5rem;">
                    <a href="products.php?edit=<?= $p['id'] ?>&lang=<?= $lang ?>" class="btn btn-outline btn-sm"><?= t('edit') ?></a>
                    <a href="products.php?delete=<?= $p['id'] ?>&lang=<?= $lang ?>" class="btn btn-danger btn-sm" onclick="return confirm('<?= $lang==='fr'?'Supprimer ?':'Delete?' ?>')"><?= t('delete') ?></a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</main>
</div>
</body>
</html>
