<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handlers AJAX para acciones del carrito.
 *
 * Todas las acciones requieren usuario logueado y nonce válido.
 * El nonce es el genérico 'cc_ajax_nonce' expuesto en ccData.nonce
 * por catering-clientes.php::enqueue_assets().
 *
 * No se registra wp_ajax_nopriv_*: el carrito es por usuario.
 */
class CC_Form_Carrito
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
        add_action('wp_ajax_cc_cart_add',    [$this, 'handle_add']);
        add_action('wp_ajax_cc_cart_update', [$this, 'handle_update']);
        add_action('wp_ajax_cc_cart_remove', [$this, 'handle_remove']);
        add_action('wp_ajax_cc_cart_clear',  [$this, 'handle_clear']);
    }

    /**
     * Añadir una línea al carrito.
     *
     * POST: type, id, qty (opcional, default 1), nonce.
     */
    public function handle_add()
    {
        $this->require_auth();

        $type = isset($_POST['type']) ? sanitize_key($_POST['type']) : '';
        $id   = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $qty  = isset($_POST['qty']) ? (int) $_POST['qty'] : 1;

        if (!CC_Carrito::add($type, $id, $qty)) {
            wp_send_json_error(['message' => 'No se pudo añadir el ítem al carrito.'], 400);
        }

        $this->send_state();
    }

    /**
     * Cambiar la cantidad de una línea existente. Si qty <= 0, la elimina.
     *
     * POST: type, id, qty, nonce.
     */
    public function handle_update()
    {
        $this->require_auth();

        $type = isset($_POST['type']) ? sanitize_key($_POST['type']) : '';
        $id   = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $qty  = isset($_POST['qty']) ? (int) $_POST['qty'] : 0;

        if (!CC_Carrito::update_qty($type, $id, $qty)) {
            wp_send_json_error(['message' => 'No se pudo actualizar la cantidad.'], 400);
        }

        $this->send_state();
    }

    /**
     * Eliminar una línea del carrito.
     *
     * POST: type, id, nonce.
     */
    public function handle_remove()
    {
        $this->require_auth();

        $type = isset($_POST['type']) ? sanitize_key($_POST['type']) : '';
        $id   = isset($_POST['id']) ? (int) $_POST['id'] : 0;

        if (!CC_Carrito::remove($type, $id)) {
            wp_send_json_error(['message' => 'No se pudo eliminar el ítem.'], 400);
        }

        $this->send_state();
    }

    /**
     * Vaciar el carrito entero.
     *
     * POST: nonce.
     */
    public function handle_clear()
    {
        $this->require_auth();

        CC_Carrito::clear();
        $this->send_state();
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    /**
     * Verificar nonce y login. Aborta la petición si algo falla.
     */
    private function require_auth()
    {
        check_ajax_referer('cc_ajax_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => 'Debes iniciar sesión.'], 401);
        }
    }

    /**
     * Enviar el estado completo del carrito como respuesta de éxito.
     * Usado por todas las acciones para que el cliente pueda refrescar
     * la UI con una sola respuesta sin hacer un GET adicional.
     */
    private function send_state()
    {
        $totals = CC_Carrito::get_totals();
        wp_send_json_success([
            'items'      => CC_Carrito::get(),
            'item_count' => $totals['item_count'],
            'subtotal'   => $totals['subtotal'],
        ]);
    }
}
