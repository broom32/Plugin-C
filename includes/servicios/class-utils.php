<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Clase de utilidades generales
 */
class CC_Utils
{
    /**
     * Verificar si el usuario actual es catering
     * 
     * @return bool
     */
    public static function is_catering()
    {
        return is_user_logged_in() && current_user_can('edit_cc_platos');
    }

    /**
     * Verificar si el usuario actual es cliente
     * 
     * @return bool
     */
    public static function is_cliente()
    {
        $user = wp_get_current_user();
        return is_user_logged_in() && in_array('cc_cliente', $user->roles);
    }

    /**
     * Requerir que el usuario sea catering (o admin)
     * Termina la ejecución si no tiene permisos
     */
    public static function require_catering()
    {
        if (!self::is_catering()) {
            wp_die('Acceso denegado. Se requieren permisos de Catering.');
        }
    }

    /**
     * Requerir que el usuario esté logueado
     * Termina la ejecución si no está logueado
     */
    public static function require_login()
    {
        if (!is_user_logged_in()) {
            wp_die('Debes iniciar sesión para acceder a esta función.');
        }
    }

    /**
     * Verificar nonce
     * 
     * @param string $action Acción del nonce
     * @param string $nonce_name Nombre del campo nonce (por defecto 'cc_nonce')
     * @return bool
     */
    public static function verify_nonce($action, $nonce_name = 'cc_nonce')
    {
        if (!isset($_REQUEST[$nonce_name])) {
            return false;
        }

        return wp_verify_nonce($_REQUEST[$nonce_name], $action);
    }

    /**
     * Requerir nonce válido
     * Termina la ejecución si el nonce no es válido
     * 
     * @param string $action Acción del nonce
     * @param string $nonce_name Nombre del campo nonce
     */
    public static function require_nonce($action, $nonce_name = 'cc_nonce')
    {
        if (!self::verify_nonce($action, $nonce_name)) {
            wp_die('Nonce inválido o expirado.');
        }
    }

    /**
     * Obtener URL actual
     * 
     * @return string
     */
    public static function get_current_url()
    {
        global $wp;
        return home_url(add_query_arg([], $wp->request));
    }

    /**
     * Sanitizar array de enteros
     * 
     * @param mixed $data Datos a sanitizar
     * @return array
     */
    public static function sanitize_int_array($data)
    {
        if (!is_array($data)) {
            return [];
        }

        return array_filter(array_map('intval', $data));
    }

    /**
     * Formatear precio
     * 
     * @param float $price Precio
     * @return string Precio formateado
     */
    public static function format_price($price)
    {
        return number_format((float) $price, 2, ',', '.') . "\u{00A0}€";
    }

    /**
     * Obtener precio de un plato
     * 
     * @param int $dish_id ID del plato
     * @return float
     */
    public static function get_dish_price($dish_id)
    {
        return (float) get_post_meta($dish_id, '_cc_price', true);
    }

    /**
     * Calcular precio total de un menú
     * 
     * @param int $menu_id ID del menú
     * @return float
     */
    public static function calculate_menu_price($menu_id)
    {
        $dishes = get_post_meta($menu_id, '_cc_dishes', true);
        
        if (!$dishes || !is_array($dishes)) {
            return 0;
        }

        $total = 0;
        foreach ($dishes as $dish_id) {
            $total += self::get_dish_price($dish_id);
        }

        return $total;
    }

    /**
     * Borrar un post de forma segura
     * Solo borra si el usuario actual es el autor
     * 
     * @param int $post_id ID del post
     * @return bool
     */
    public static function delete_post_safe($post_id)
    {
        $post = get_post($post_id);
        
        if (!$post) {
            return false;
        }

        // Solo permitir borrar si es el autor o es catering
        if ((int) $post->post_author !== get_current_user_id() && !self::is_catering()) {
            return false;
        }

        return wp_trash_post($post_id) !== false;
    }

    /**
     * Generar URL de borrado
     * 
     * @param int $post_id ID del post
     * @param string $redirect URL de redirección
     * @return string
     */
    public static function get_delete_url($post_id, $redirect = '')
    {
        if (empty($redirect)) {
            $redirect = self::get_current_url();
        }

        $url = add_query_arg([
            'action' => 'cc_delete_post',
            'post_id' => $post_id,
            'cc_redirect' => urlencode($redirect),
        ], admin_url('admin-post.php'));

        return wp_nonce_url($url, 'cc_delete_post', 'cc_nonce');
    }

    /**
     * Renderizar mensaje de éxito/error
     * 
     * @param string $type 'success' o 'error'
     * @param string $message Mensaje
     * @return string HTML del mensaje
     */
    public static function render_message($type, $message)
    {
        $class = $type === 'success' ? 'cc-message-success' : 'cc-message-error';
        return '<div class="cc-message ' . esc_attr($class) . '">' . esc_html($message) . '</div>';
    }

    /**
     * Obtener ingredientes de un plato
     * 
     * @param int $dish_id ID del plato
     * @return array Array de objetos WP_Post
     */
    public static function get_dish_ingredients($dish_id)
    {
        $ingredient_ids = get_post_meta($dish_id, '_cc_ingredients', true);
        
        if (!$ingredient_ids || !is_array($ingredient_ids)) {
            return [];
        }

        $ingredients = [];
        foreach ($ingredient_ids as $ing_id) {
            $ing = get_post($ing_id);
            if ($ing && $ing->post_type === 'cc_ingrediente') {
                $ingredients[] = $ing;
            }
        }

        return $ingredients;
    }

    /**
     * Obtener platos de un menú
     * 
     * @param int $menu_id ID del menú
     * @return array Array de objetos WP_Post
     */
    public static function get_menu_dishes($menu_id)
    {
        $dish_ids = get_post_meta($menu_id, '_cc_dishes', true);
        
        if (!$dish_ids || !is_array($dish_ids)) {
            return [];
        }

        $dishes = [];
        foreach ($dish_ids as $dish_id) {
            $dish = get_post($dish_id);
            if ($dish && $dish->post_type === 'cc_plato') {
                $dishes[] = $dish;
            }
        }

        return $dishes;
    }

    /**
     * Obtener menús visibles para el usuario actual:
     *   - Todos los publicados (catering).
     *   - Más los privados cuyo autor sea el usuario actual.
     *
     * Pensado para el selector del formulario de pedido y otros listados
     * donde un cliente debe ver lo público + lo suyo.
     *
     * @return WP_Post[] Array de menús ordenados por título.
     */
    public static function get_visible_menus_for_current_user()
    {
        $public = get_posts([
            'post_type'      => 'cc_menu',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
        ]);

        $private = [];
        if (is_user_logged_in()) {
            $private = get_posts([
                'post_type'      => 'cc_menu',
                'post_status'    => 'private',
                'author'         => get_current_user_id(),
                'posts_per_page' => -1,
                'orderby'        => 'title',
                'order'          => 'ASC',
            ]);
        }

        return array_merge($public, $private);
    }

    /**
     * ¿El post pertenece al usuario actual?
     *
     * @param int|WP_Post $post ID o post.
     * @return bool
     */
    public static function is_owner($post)
    {
        $post = get_post($post);
        if (!$post) {
            return false;
        }
        return (int) $post->post_author === get_current_user_id();
    }

    /**
     * Enviar email de notificación
     * 
     * @param string $to Email destinatario
     * @param string $subject Asunto
     * @param string $message Mensaje
     * @return bool
     */
    public static function send_email($to, $subject, $message)
    {
        $headers = [
            'Content-Type: text/plain; charset=UTF-8',
            'From: MyCatering <' . get_option('admin_email') . '>'
        ];

        return wp_mail($to, $subject, $message, $headers);
    }
}
