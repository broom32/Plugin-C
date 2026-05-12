<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Shortcode para el dashboard del catering
 * Uso: [cc_catering_dashboard]
 */
class CC_SC_Dashboard_Catering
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
        add_shortcode('cc_catering_dashboard', [$this, 'render']);
    }

    /**
     * Renderizar el shortcode
     */
    public function render($atts)
    {
        if (!CC_Utils::is_catering()) {
            return '<p class="cc-notice">No tienes permisos para acceder a esta página.</p>';
        }

        ob_start();
        include CC_PLUGIN_DIR . 'plantillas/dashboard-catering.php';
        return ob_get_clean();
    }
}
