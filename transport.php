<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/lang.php';

$agencies = $pdo->query("SELECT * FROM transport_agencies WHERE status='active' ORDER BY city")->fetchAll();

$city_icons = [
    'Kinshasa'   => '🏙️',
    'Lubumbashi' => '⛏️',
    'Goma'       => '🌋',
    'Kisangani'  => '🌿',
    'Bukavu'     => '🏔️',
];
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $lang==='fr' ? 'Agences de Transport' : 'Transport Agencies' ?> – NG Business</title>
<link rel="stylesheet" href="assets/style.css">
<style>
.agency-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 1.5rem;
    margin-top: 2rem;
}
.agency-card {
    background: white;
    border-radius: var(--radius);
    overflow: hidden;
    box-shadow: var(--shadow);
    transition: transform 0.2s, box-shadow 0.2s;
    border-top: 4px solid var(--gold);
}
.agency-card:hover {
    transform: translateY(-4px);
    box-shadow: var(--shadow-lg);
}
.agency-header {
    background: linear-gradient(135deg, var(--primary), #16213e);
    color: white;
    padding: 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
}
.agency-icon {
    font-size: 2.5rem;
    line-height: 1;
}
.agency-city {
    font-family: var(--font-display);
    font-size: 1.3rem;
    font-weight: 700;
    color: var(--gold);
}
.agency-airport {
    font-size: 0.82rem;
    color: rgba(255,255,255,0.7);
    margin-top: 0.2rem;
}
.iata-badge {
    margin-left: auto;
    background: var(--gold);
    color: var(--primary);
    font-weight: 800;
    font-size: 1rem;
    padding: 0.4rem 0.8rem;
    border-radius: var(--radius-sm);
    letter-spacing: 2px;
}
.agency-body {
    padding: 1.5rem;
}
.agency-name {
    font-weight: 700;
    font-size: 1rem;
    margin-bottom: 0.5rem;
    color: var(--primary);
}
.agency-desc {
    color: var(--gray);
    font-size: 0.85rem;
    line-height: 1.6;
    margin-bottom: 1rem;
}
.agency-contacts {
    display: flex;
    flex-direction: column;
    gap: 0.4rem;
}
.agency-contact-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.85rem;
    color: var(--primary);
}
.agency-contact-item a {
    color: var(--accent);
    font-weight: 500;
}
.agency-contact-item a:hover {
    text-decoration: underline;
}
.hero-transport {
    background: linear-gradient(135deg, var(--primary) 0%, #16213e 60%, #0f3460 100%);
    color: white;
    padding: 4rem 2rem;
    text-align: center;
    position: relative;
    overflow: hidden;
}
.hero-transport::before {
    content: '';
    position: absolute;
    inset: 0;
    background: radial-gradient(ellipse at 30% 50%, rgba(201,168,76,0.12) 0%, transparent 60%);
}
.hero-transport h1 {
    font-family: var(--font-display);
    font-size: clamp(1.8rem, 4vw, 3rem);
    font-weight: 700;
    margin-bottom: 1rem;
    position: relative;
}
.hero-transport h1 span { color: var(--gold); }
.hero-transport p { opacity: 0.8; max-width: 500px; margin-inline: auto; position: relative; }
.stats-bar {
    background: var(--gold);
    color: var(--primary);
    padding: 1rem 2rem;
    display: flex;
    justify-content: center;
    gap: 3rem;
    flex-wrap: wrap;
}
.stat-item { text-align: center; }
.stat-item strong { display: block; font-size: 1.5rem; font-weight: 800; }
.stat-item span { font-size: 0.8rem; font-weight: 600; }
</style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
    <a href="index.php" class="navbar-brand">NG <span>Business</span></a>
    <ul class="navbar-nav">
        <li><a href="index.php">🏠 <?= t('home') ?></a></li>
        <li><a href="transport.php" class="active">✈️ <?= $lang==='fr'?'Transport':'Transport' ?></a></li>
        <li><a href="cart.php">🛒 <?= t('cart') ?><?php if(cartCount()): ?><span class="cart-badge"><?= cartCount() ?></span><?php endif; ?></a></li>
        <?php if(isLoggedIn()): ?>
            <li><a href="orders.php">📦 <?= t('my_orders') ?></a></li>
            <?php if(isAdmin()): ?><li><a href="admin/dashboard.php">⚙️ <?= t('admin') ?></a></li><?php endif; ?>
            <li><a href="logout.php">👤 <?= t('logout') ?></a></li>
        <?php else: ?>
            <li><a href="login.php">👤 <?= t('login') ?></a></li>
        <?php endif; ?>
    </ul>
    <div class="lang-switcher">
        <a href="?lang=en" class="<?= $lang==='en'?'active':'' ?>">EN</a>
        <a href="?lang=fr" class="<?= $lang==='fr'?'active':'' ?>">FR</a>
    </div>
</nav>

<!-- HERO -->
<div class="hero-transport">
    <h1>✈️ <?= $lang==='fr' ? 'Nos Agences de <span>Transport</span>' : 'Our <span>Transport</span> Agencies' ?></h1>
    <p><?= $lang==='fr'
        ? 'Nous livrons vos commandes dans toute la République Démocratique du Congo via nos agences partenaires.'
        : 'We deliver your orders across the Democratic Republic of Congo through our partner agencies.' ?>
    </p>
</div>

<!-- STATS BAR -->
<div class="stats-bar">
    <div class="stat-item">
        <strong><?= count($agencies) ?></strong>
        <span><?= $lang==='fr'?'Agences':'Agencies' ?></span>
    </div>
    <div class="stat-item">
        <strong>5</strong>
        <span><?= $lang==='fr'?'Aéroports':'Airports' ?></span>
    </div>
    <div class="stat-item">
        <strong>RDC</strong>
        <span><?= $lang==='fr'?'Couverture nationale':'National Coverage' ?></span>
    </div>
    <div class="stat-item">
        <strong>24/7</strong>
        <span><?= $lang==='fr'?'Disponible':'Available' ?></span>
    </div>
</div>

<!-- AGENCIES -->
<div class="container section">
    <h2 class="section-title"><?= $lang==='fr' ? 'Nos points de livraison' : 'Our delivery points' ?></h2>
    <p class="section-subtitle"><?= $lang==='fr'
        ? 'Choisissez l\'agence la plus proche de chez vous pour recevoir votre commande.'
        : 'Choose the agency closest to you to receive your order.' ?>
    </p>

    <div class="agency-grid">
        <?php foreach($agencies as $a): ?>
        <div class="agency-card">
            <div class="agency-header">
                <div class="agency-icon"><?= $city_icons[$a['city']] ?? '✈️' ?></div>
                <div>
                    <div class="agency-city"><?= htmlspecialchars($a['city']) ?></div>
                    <div class="agency-airport"><?= htmlspecialchars($a['airport']) ?></div>
                </div>
                <div class="iata-badge"><?= htmlspecialchars($a['iata_code']) ?></div>
            </div>
            <div class="agency-body">
                <div class="agency-name">🏢 <?= htmlspecialchars($a['name']) ?></div>
                <div class="agency-desc">
                    <?= htmlspecialchars($lang==='fr' ? $a['description_fr'] : $a['description_en']) ?>
                </div>
                <div class="agency-contacts">
                    <?php if($a['phone']): ?>
                    <div class="agency-contact-item">
                        📞 <a href="tel:<?= htmlspecialchars($a['phone']) ?>"><?= htmlspecialchars($a['phone']) ?></a>
                    </div>
                    <?php endif; ?>
                    <?php if($a['email']): ?>
                    <div class="agency-contact-item">
                        📧 <a href="mailto:<?= htmlspecialchars($a['email']) ?>"><?= htmlspecialchars($a['email']) ?></a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- INFO BOX -->
    <div style="background:white;border-radius:var(--radius);padding:2rem;box-shadow:var(--shadow);margin-top:3rem;border-left:4px solid var(--gold);">
        <h3 style="font-family:var(--font-display);margin-bottom:1rem;">
            📦 <?= $lang==='fr' ? 'Comment fonctionne la livraison ?' : 'How does delivery work?' ?>
        </h3>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:1.5rem;">
            <?php
            $steps_fr = [
                ['🛒', 'Passez votre commande', 'Choisissez vos articles et finalisez la commande en ligne.'],
                ['💳', 'Payez via Mobile Money', 'Orange Money, MTN MoMo ou Airtel Money.'],
                ['✈️', 'Expédition aérienne', 'Votre colis est expédié via l\'aéroport le plus proche.'],
                ['📬', 'Récupération en agence', 'Récupérez votre colis à l\'agence de votre ville.'],
            ];
            $steps_en = [
                ['🛒', 'Place your order', 'Choose your items and complete the order online.'],
                ['💳', 'Pay via Mobile Money', 'Orange Money, MTN MoMo or Airtel Money.'],
                ['✈️', 'Air shipping', 'Your parcel is shipped via the nearest airport.'],
                ['📬', 'Agency pickup', 'Pick up your parcel at the agency in your city.'],
            ];
            $steps = $lang==='fr' ? $steps_fr : $steps_en;
            foreach($steps as $i => $step):
            ?>
            <div style="text-align:center;">
                <div style="font-size:2rem;margin-bottom:0.5rem;"><?= $step[0] ?></div>
                <div style="font-weight:700;margin-bottom:0.3rem;font-size:0.9rem;"><?= $step[1] ?></div>
                <div style="color:var(--gray);font-size:0.82rem;"><?= $step[2] ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- FOOTER -->
<footer class="footer">
    <div class="footer-brand">NG Business</div>
    <div class="footer-tagline"><?= t('footer_tagline') ?></div>
    <div class="footer-links">
        <a href="index.php"><?= t('home') ?></a>
        <a href="transport.php">✈️ Transport</a>
        <a href="cart.php"><?= t('cart') ?></a>
        <a href="login.php"><?= t('login') ?></a>
    </div>
    <div class="footer-copy">&copy; <?= date('Y') ?> NG Business. <?= $lang==='fr'?'Tous droits réservés.':'All rights reserved.' ?></div>
</footer>

</body>
</html>
