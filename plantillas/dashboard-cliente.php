<?php
/**
 * Plantilla: Dashboard del Cliente — MyCatering v2
 */
if (!defined('ABSPATH')) {
    exit;
}

$user   = wp_get_current_user();
$view   = isset($_GET['view']) ? sanitize_key($_GET['view']) : 'menus';
$action = isset($_GET['action']) ? sanitize_key($_GET['action']) : '';

$success = isset($_GET['cc_success']) ? sanitize_key($_GET['cc_success']) : '';
$error   = isset($_GET['cc_error'])   ? sanitize_key($_GET['cc_error'])   : '';

$views = [
    'menus'       => 'cliente-menus.php',
    'mis-menus'   => 'cliente-mis-menus.php',
    'platos'      => 'cliente-platos.php',
    'carrito'     => 'cliente-carrito.php',
    'pedido'      => 'cliente-pedido.php',
    'pedido-ok'   => 'cliente-pedido-ok.php',
    'mis-pedidos' => 'cliente-mis-pedidos.php',
];

$cart_totals = CC_Carrito::get_totals();
$cart_count  = (int) $cart_totals['item_count'];

// Logo SVG inline
$logo_svg = '<svg width="32" height="32" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
    <circle cx="18" cy="18" r="17" stroke="rgba(255,255,255,0.6)" stroke-width="1.5" fill="rgba(255,255,255,0.06)"/>
    <ellipse cx="18" cy="21" rx="8" ry="2" fill="none" stroke="rgba(255,255,255,0.6)" stroke-width="1.2"/>
    <path d="M10 21 Q8 16 18 13 Q28 16 26 21" fill="rgba(255,255,255,0.1)" stroke="rgba(255,255,255,0.6)" stroke-width="1.2"/>
    <ellipse cx="18" cy="13.5" rx="6" ry="3" fill="rgba(255,255,255,0.07)" stroke="rgba(255,255,255,0.6)" stroke-width="1"/>
    <path d="M15 9 Q18 6 21 9" fill="none" stroke="rgba(255,255,255,0.6)" stroke-width="1.2" stroke-linecap="round"/>
    <line x1="18" y1="6" x2="18" y2="9" stroke="rgba(255,255,255,0.6)" stroke-width="1" stroke-linecap="round"/>
</svg>';
?>

<div class="cc-dashboard-layout">

    <!-- ===== SIDEBAR ===== -->
    <aside class="cc-sidebar">
        <div class="cc-sidebar-logo">
            <?php echo $logo_svg; ?>
            <span class="cc-sidebar-brand" style="margin-top:8px">MYCATERING</span>
            <span class="cc-sidebar-since">Panel Cliente</span>
        </div>

        <div class="cc-sidebar-section">
            <span class="cc-sidebar-section-label">Explorar</span>

            <a href="?view=menus"
               class="cc-sidebar-item <?php echo $view === 'menus' ? 'active' : ''; ?>">
                <span class="cc-sidebar-dot"></span>
                Tus Menús disponibles
            </a>

            <a href="?view=mis-menus"
               class="cc-sidebar-item <?php echo $view === 'mis-menus' ? 'active' : ''; ?>">
                <span class="cc-sidebar-dot"></span>
                Mis menús
            </a>

            <a href="?view=platos"
               class="cc-sidebar-item <?php echo $view === 'platos' ? 'active' : ''; ?>">
                <span class="cc-sidebar-dot"></span>
                Platos sueltos
            </a>
        </div>

        <div class="cc-sidebar-section">
            <span class="cc-sidebar-section-label">Pedido</span>

            <a href="?view=carrito"
               class="cc-sidebar-item <?php echo $view === 'carrito' ? 'active' : ''; ?>">
                <span class="cc-sidebar-dot"></span>
                Carrito
                <?php if ($cart_count > 0) : ?>
                    <span class="cc-sidebar-badge"><?php echo $cart_count; ?></span>
                <?php endif; ?>
            </a>

            <a href="?view=pedido"
               class="cc-sidebar-item <?php echo in_array($view, ['pedido','pedido-ok'], true) ? 'active' : ''; ?>">
                <span class="cc-sidebar-dot"></span>
                Realizar pedido
            </a>

            <a href="?view=mis-pedidos"
               class="cc-sidebar-item <?php echo $view === 'mis-pedidos' ? 'active' : ''; ?>">
                <span class="cc-sidebar-dot"></span>
                Mis pedidos
            </a>
        </div>

        <div class="cc-sidebar-section">
            <span class="cc-sidebar-section-label">Cuenta</span>
            <a href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>"
               class="cc-sidebar-item">
                <span class="cc-sidebar-dot"></span>
                Cerrar sesión
            </a>
        </div>
    </aside>

    <!-- ===== CONTENT ===== -->
    <main class="cc-dashboard-content-area">

        <?php
        $success_messages = [
            'menu_saved' => '✓ Menú guardado correctamente',
            'deleted'    => '✓ Elemento eliminado correctamente',
        ];
        if ($success && isset($success_messages[$success])) :
        ?>
            <div class="cc-message cc-message-success">
                <?php echo esc_html($success_messages[$success]); ?>
            </div>
        <?php endif; ?>

        <?php if ($error) :
            $error_messages = [
                'empty_cart' => 'Tu carrito está vacío. Añade ítems antes de confirmar el pedido.',
            ];
            $first_error = explode(',', $error)[0];
            $error_text  = $error_messages[$first_error] ?? 'Error al procesar la solicitud.';
        ?>
            <div class="cc-message cc-message-error">
                <?php echo esc_html($error_text); ?>
            </div>
        <?php endif; ?>

        <?php
        $part = $views[$view] ?? $views['menus'];
        $path = __DIR__ . '/parts/' . $part;
        if (file_exists($path)) {
            include $path;
        }
        ?>

    </main>
</div><!-- .cc-dashboard-layout -->
