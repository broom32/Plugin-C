<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Shortcode para la página de inicio de MyCatering
 * Uso: [cc_inicio]
 */
class CC_SC_Inicio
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
        add_shortcode('cc_inicio', [$this, 'render']);
    }

    public function render($atts)
    {
        // Si ya está logueado, redirigir al dashboard correspondiente
        if (is_user_logged_in()) {
            $user = wp_get_current_user();
            if (CC_Utils::is_catering()) {
                $catering_page = get_option('cc_page_catering');
                if ($catering_page) {
                    wp_safe_redirect(get_permalink($catering_page));
                    exit;
                }
            } else {
                $cliente_page = get_option('cc_page_cliente');
                if ($cliente_page) {
                    wp_safe_redirect(get_permalink($cliente_page));
                    exit;
                }
            }
        }

        ob_start();
        $path = CC_PLUGIN_DIR . 'plantillas/inicio.php';
        if (file_exists($path)) {
            include $path;
        }
        return ob_get_clean();
    }
}
