<?php
/**
 * Plugin Name: MyCatering
 * Description: Gestión de ingredientes/alérgenos, platos, menús y pedidos con roles Catering/Cliente. Incluye página de inicio con login y registro.
 * Version: 2.0.0
 * Author: 2º DAW - 
 * Text Domain: catering-clientes
 * Update URI: https://github.com/broom32/Plugin-C
*/

if (!defined('ABSPATH')) {
    exit;
}

define('CC_PLUGIN_VERSION', '2.0.0');
define('CC_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('CC_PLUGIN_URL', plugin_dir_url(__FILE__));

// Clases principales
require_once CC_PLUGIN_DIR . 'includes/class-activator.php';
require_once CC_PLUGIN_DIR . 'includes/class-tipos-post.php';
require_once CC_PLUGIN_DIR . 'includes/class-admin.php';

// Servicios
require_once CC_PLUGIN_DIR . 'includes/servicios/class-alergenos.php';
require_once CC_PLUGIN_DIR . 'includes/servicios/class-utils.php';
require_once CC_PLUGIN_DIR . 'includes/servicios/class-carrito.php';

require_once CC_PLUGIN_DIR . 'includes/github-updater.php';

new MyCatering_GitHub_Updater(
    __FILE__,
    CC_PLUGIN_VERSION,
    'broom32/Plugin-C'
);

// Formularios
require_once CC_PLUGIN_DIR . 'includes/formularios/class-form-registro.php';
require_once CC_PLUGIN_DIR . 'includes/formularios/class-form-ingrediente.php';
require_once CC_PLUGIN_DIR . 'includes/formularios/class-form-plato.php';
require_once CC_PLUGIN_DIR . 'includes/formularios/class-form-menu.php';
require_once CC_PLUGIN_DIR . 'includes/formularios/class-form-pedido.php';
require_once CC_PLUGIN_DIR . 'includes/formularios/class-form-carrito.php';

// Shortcodes
require_once CC_PLUGIN_DIR . 'includes/shortcodes/class-sc-inicio.php';
require_once CC_PLUGIN_DIR . 'includes/shortcodes/class-sc-registro.php';
require_once CC_PLUGIN_DIR . 'includes/shortcodes/class-sc-dashboard-cliente.php';
require_once CC_PLUGIN_DIR . 'includes/shortcodes/class-sc-dashboard-catering.php';

// Hooks de activación
register_activation_hook(__FILE__, ['CC_Activator', 'activate']);
register_deactivation_hook(__FILE__, ['CC_Activator', 'deactivate']);

/**
 * Clase principal del plugin
 */
class CC_Plugin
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
        add_action('init', ['CC_Tipos_Post', 'register']);

        CC_Admin::instance();

        // Formularios
        CC_Form_Registro::instance();
        CC_Form_Ingrediente::instance();
        CC_Form_Plato::instance();
        CC_Form_Menu::instance();
        CC_Form_Pedido::instance();
        CC_Form_Carrito::instance();

        // Shortcodes
        CC_SC_Inicio::instance();
        CC_SC_Registro::instance();
        CC_SC_Dashboard_Cliente::instance();
        CC_SC_Dashboard_Catering::instance();

        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);
    }

    public function enqueue_assets()
    {
        wp_enqueue_style(
            'cc-styles',
            CC_PLUGIN_URL . 'assets/cc.css',
            [],
            CC_PLUGIN_VERSION
        );
        wp_enqueue_script(
            'cc-scripts',
            CC_PLUGIN_URL . 'assets/cc.js',
            ['jquery'],
            CC_PLUGIN_VERSION,
            true
        );
        wp_localize_script('cc-scripts', 'ccData', [
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('cc_ajax_nonce'),
        ]);
    }
}

CC_Plugin::instance();
