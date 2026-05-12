<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Shortcode para el dashboard del cliente
 * Uso: [cc_client_dashboard]
 */
class CC_SC_Dashboard_Cliente
{
    private static $instance = null;

    public static function instance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
        add_shortcode('cc_client_dashboard', [$this, 'render']);
    }

    /**
     * Renderizar el shortcode
     */
    public function render($atts)
    {
        if (!is_user_logged_in()) {
            return '<p class="cc-notice">Debes <a href="' . wp_login_url(get_permalink()) . '">iniciar sesión</a> para acceder.</p>';
        }

        ob_start();
        include CC_PLUGIN_DIR . 'plantillas/dashboard-cliente.php';
        return ob_get_clean();
    }
}
