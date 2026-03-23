<?php
// includes/lang.php - Bilingual strings (EN/FR)

if (session_status() === PHP_SESSION_NONE) session_start();

// Set language
if (isset($_GET['lang']) && in_array($_GET['lang'], ['en','fr'])) {
    $_SESSION['lang'] = $_GET['lang'];
}
$lang = $_SESSION['lang'] ?? 'fr';

$strings = [
    'en' => [
        // Nav
        'home'          => 'Home',
        'shop'          => 'Shop',
        'cart'          => 'Cart',
        'login'         => 'Login',
        'register'      => 'Register',
        'logout'        => 'Logout',
        'my_orders'     => 'My Orders',
        'admin'         => 'Admin',
        'search'        => 'Search products...',

        // Product
        'add_to_cart'   => 'Add to Cart',
        'out_of_stock'  => 'Out of Stock',
        'price'         => 'Price',
        'size'          => 'Size',
        'color'         => 'Color',
        'category'      => 'Category',
        'in_stock'      => 'In Stock',
        'products'      => 'Products',
        'view'          => 'View',

        // Cart
        'your_cart'     => 'Your Cart',
        'empty_cart'    => 'Your cart is empty.',
        'quantity'      => 'Quantity',
        'remove'        => 'Remove',
        'subtotal'      => 'Subtotal',
        'total'         => 'Total',
        'checkout'      => 'Checkout',
        'continue_shop' => 'Continue Shopping',

        // Checkout
        'checkout_title'=> 'Checkout',
        'full_name'     => 'Full Name',
        'phone'         => 'Phone',
        'address'       => 'Delivery Address',
        'payment'       => 'Payment Method',
        'orange_money'  => 'Orange Money',
        'mtn_momo'      => 'MTN MoMo',
        'airtel_money'  => 'Airtel Money',
        'payment_ref'   => 'Payment Reference / Transaction ID',
        'place_order'   => 'Place Order',
        'order_note'    => 'Order Note (Optional)',

        // Orders
        'order_number'  => 'Order #',
        'order_date'    => 'Date',
        'order_status'  => 'Status',
        'order_total'   => 'Total',
        'track_order'   => 'Track Order',
        'order_details' => 'Order Details',
        'no_orders'     => 'You have no orders yet.',
        'pending'       => 'Pending',
        'confirmed'     => 'Confirmed',
        'processing'    => 'Processing',
        'shipped'       => 'Shipped',
        'delivered'     => 'Delivered',
        'cancelled'     => 'Cancelled',

        // Auth
        'email'         => 'Email',
        'password'      => 'Password',
        'confirm_pass'  => 'Confirm Password',
        'name'          => 'Name',
        'login_title'   => 'Login to your account',
        'register_title'=> 'Create an account',
        'no_account'    => 'Don\'t have an account?',
        'have_account'  => 'Already have an account?',

        // General
        'save'          => 'Save',
        'cancel'        => 'Cancel',
        'delete'        => 'Delete',
        'edit'          => 'Edit',
        'add'           => 'Add',
        'back'          => 'Back',
        'success'       => 'Success!',
        'error'         => 'Error',
        'fcfa'          => 'FCFA',
        'currency'      => 'FCFA',
        'all_categories'=> 'All Categories',
        'welcome'       => 'Welcome',
        'footer_tagline'=> 'Fashion for every style.',
    ],
    'fr' => [
        // Nav
        'home'          => 'Accueil',
        'shop'          => 'Boutique',
        'cart'          => 'Panier',
        'login'         => 'Connexion',
        'register'      => 'S\'inscrire',
        'logout'        => 'Déconnexion',
        'my_orders'     => 'Mes Commandes',
        'admin'         => 'Admin',
        'search'        => 'Rechercher des produits...',

        // Product
        'add_to_cart'   => 'Ajouter au Panier',
        'out_of_stock'  => 'Rupture de Stock',
        'price'         => 'Prix',
        'size'          => 'Taille',
        'color'         => 'Couleur',
        'category'      => 'Catégorie',
        'in_stock'      => 'En Stock',
        'products'      => 'Produits',
        'view'          => 'Voir',

        // Cart
        'your_cart'     => 'Votre Panier',
        'empty_cart'    => 'Votre panier est vide.',
        'quantity'      => 'Quantité',
        'remove'        => 'Supprimer',
        'subtotal'      => 'Sous-total',
        'total'         => 'Total',
        'checkout'      => 'Commander',
        'continue_shop' => 'Continuer les achats',

        // Checkout
        'checkout_title'=> 'Finaliser la commande',
        'full_name'     => 'Nom complet',
        'phone'         => 'Téléphone',
        'address'       => 'Adresse de livraison',
        'payment'       => 'Moyen de paiement',
        'orange_money'  => 'Orange Money',
        'mtn_momo'      => 'MTN MoMo',
        'airtel_money'  => 'Airtel Money',
        'payment_ref'   => 'Référence / ID de transaction',
        'place_order'   => 'Passer la commande',
        'order_note'    => 'Note de commande (Optionnel)',

        // Orders
        'order_number'  => 'Commande #',
        'order_date'    => 'Date',
        'order_status'  => 'Statut',
        'order_total'   => 'Total',
        'track_order'   => 'Suivre',
        'order_details' => 'Détails de la commande',
        'no_orders'     => 'Vous n\'avez pas encore de commandes.',
        'pending'       => 'En attente',
        'confirmed'     => 'Confirmée',
        'processing'    => 'En traitement',
        'shipped'       => 'Expédiée',
        'delivered'     => 'Livrée',
        'cancelled'     => 'Annulée',

        // Auth
        'email'         => 'Email',
        'password'      => 'Mot de passe',
        'confirm_pass'  => 'Confirmer le mot de passe',
        'name'          => 'Nom',
        'login_title'   => 'Connectez-vous à votre compte',
        'register_title'=> 'Créer un compte',
        'no_account'    => 'Pas encore de compte ?',
        'have_account'  => 'Déjà un compte ?',

        // General
        'save'          => 'Enregistrer',
        'cancel'        => 'Annuler',
        'delete'        => 'Supprimer',
        'edit'          => 'Modifier',
        'add'           => 'Ajouter',
        'back'          => 'Retour',
        'success'       => 'Succès !',
        'error'         => 'Erreur',
        'fcfa'          => 'FCFA',
        'currency'      => 'FCFA',
        'all_categories'=> 'Toutes les catégories',
        'welcome'       => 'Bienvenue',
        'footer_tagline'=> 'La mode pour tous les styles.',
    ],
];

function t($key) {
    global $strings, $lang;
    return $strings[$lang][$key] ?? $key;
}

function productName($p) {
    global $lang;
    return $lang === 'fr' ? $p['name_fr'] : $p['name_en'];
}

function productDesc($p) {
    global $lang;
    return $lang === 'fr' ? $p['description_fr'] : $p['description_en'];
}

function catName($c) {
    global $lang;
    return $lang === 'fr' ? $c['name_fr'] : $c['name_en'];
}
