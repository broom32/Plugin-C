<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Shortcode para el formulario de registro
 * Uso: [cc_register]
 */
class CC_SC_Registro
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
        add_shortcode('cc_register', [$this, 'render']);
    }

    /**
     * Renderizar el shortcode
     */
    public function render($atts)
    {
        // Si el usuario ya está logueado, redirigir al dashboard
        if (is_user_logged_in()) {
            $user = wp_get_current_user();
            if (CC_Utils::is_catering()) {
                return '<p>Ya estás logueado como Catering. <a href="' . esc_url(home_url('/dashboard-catering/')) . '">Ir al Dashboard</a></p>';
            } else {
                return '<p>Ya estás logueado. <a href="' . esc_url(home_url('/dashboard-cliente/')) . '">Ir al Dashboard</a></p>';
            }
        }

        ob_start();
        include CC_PLUGIN_DIR . 'plantillas/registro.php';
        return ob_get_clean();
    }
}
