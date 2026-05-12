<?php
/**
 * Plantilla: Dashboard del Catering — MyCatering v2
 */
if (!defined('ABSPATH')) {
    exit;
}

$user   = wp_get_current_user();
$view   = isset($_GET['view'])   ? sanitize_key($_GET['view'])   : 'pedidos';
$action = isset($_GET['action']) ? sanitize_key($_GET['action']) : '';
$success = isset($_GET['cc_success']) ? sanitize_key($_GET['cc_success']) : '';
$error   = isset($_GET['cc_error'])   ? sanitize_key($_GET['cc_error'])   : '';

// Logo SVG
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
            <span class="cc-sidebar-since">Panel Admin</span>
        </div>

        <div class="cc-sidebar-section">
            <span class="cc-sidebar-section-label">Gestión</span>

            <a href="?view=pedidos"
               class="cc-sidebar-item <?php echo $view === 'pedidos' ? 'active' : ''; ?>">
                <span class="cc-sidebar-dot"></span>
                Pedidos
            </a>

            <a href="?view=ingredientes"
               class="cc-sidebar-item <?php echo $view === 'ingredientes' ? 'active' : ''; ?>">
                <span class="cc-sidebar-dot"></span>
                Ingredientes
            </a>

            <a href="?view=platos"
               class="cc-sidebar-item <?php echo $view === 'platos' ? 'active' : ''; ?>">
                <span class="cc-sidebar-dot"></span>
                Platos
            </a>

            <a href="?view=menus"
               class="cc-sidebar-item <?php echo $view === 'menus' ? 'active' : ''; ?>">
                <span class="cc-sidebar-dot"></span>
                Menús
            </a>

            <a href="?view=menus-clientes"
               class="cc-sidebar-item <?php echo $view === 'menus-clientes' ? 'active' : ''; ?>">
                <span class="cc-sidebar-dot"></span>
                Menús de clientes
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
            'ingrediente_saved' => '✓ Ingrediente guardado correctamente',
            'plato_saved'       => '✓ Plato guardado correctamente',
            'menu_saved'        => '✓ Menú guardado correctamente',
            'deleted'           => '✓ Elemento eliminado correctamente',
        ];

        if ($success && isset($success_messages[$success])) :
        ?>
            <div class="cc-message cc-message-success">
                <?php echo esc_html($success_messages[$success]); ?>
            </div>
        <?php endif; ?>

        <?php if ($error) : ?>
            <div class="cc-message cc-message-error">
                Error: por favor, revisa los datos e inténtalo de nuevo.
            </div>
        <?php endif; ?>

        <?php
        switch ($view) {
            case 'pedidos':
                include __DIR__ . '/parts/catering-pedidos.php';
                break;
            case 'ingredientes':
                include __DIR__ . '/parts/catering-ingredientes.php';
                break;
            case 'platos':
                include __DIR__ . '/parts/catering-platos.php';
                break;
            case 'menus':
                include __DIR__ . '/parts/catering-menus.php';
                break;
            case 'menus-clientes':
                include __DIR__ . '/parts/catering-menus-clientes.php';
                break;
            default:
                include __DIR__ . '/parts/catering-pedidos.php';
        }
        ?>

    </main>
</div><!-- .cc-dashboard-layout -->
