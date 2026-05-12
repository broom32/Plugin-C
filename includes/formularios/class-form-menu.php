<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Clase para manejar el formulario de menús.
 *
 * Catering guarda menús en post_status = 'publish' (visibles a todo el mundo).
 * Cliente guarda menús en post_status = 'private' (solo los ve el propio
 * cliente y el rol catering, que tiene read_private_cc_menus).
 */
class CC_Form_Menu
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
        add_action('admin_post_cc_save_menu', [$this, 'handle_save']);
        add_action('admin_post_cc_clone_menu', [$this, 'handle_clone']);
    }

    /**
     * Guardar (crear o actualizar) un menú.
     *
     * Regla de autorización:
     *   - Usuario no logueado: bloqueado.
     *   - Al EDITAR un post existente:
     *       · Catering (edit_others_cc_menus) puede editar cualquiera.
     *       · Cliente solo puede editar los suyos.
     *   - Al CREAR uno nuevo:
     *       · Catering lo guarda como 'publish'.
     *       · Cliente lo guarda como 'private'.
     */
    public function handle_save()
    {
        CC_Utils::require_login();
        CC_Utils::require_nonce('cc_save_menu');

        $post_id  = isset($_POST['post_id']) ? (int) $_POST['post_id'] : 0;
        $title    = sanitize_text_field($_POST['title'] ?? '');
        $content  = wp_kses_post($_POST['content'] ?? '');
        $dishes   = CC_Utils::sanitize_int_array($_POST['dishes'] ?? []);
        $redirect = esc_url_raw($_POST['cc_redirect'] ?? home_url('/'));

        // Validaciones
        if (empty($title)) {
            wp_safe_redirect(add_query_arg('cc_error', 'title_required', $redirect));
            exit;
        }
        if (empty($dishes)) {
            wp_safe_redirect(add_query_arg('cc_error', 'dishes_required', $redirect));
            exit;
        }

        $is_catering = CC_Utils::is_catering();
        $is_cliente  = CC_Utils::is_cliente();

        if (!$is_catering && !$is_cliente) {
            wp_die('No tienes permisos para gestionar menús.');
        }

        // Resolver status según quién edita qué
        if ($post_id) {
            $existing = get_post($post_id);
            if (!$existing || $existing->post_type !== 'cc_menu') {
                wp_safe_redirect(add_query_arg('cc_error', 'not_found', $redirect));
                exit;
            }

            // Un cliente solo puede editar SUS menús
            if (!$is_catering && (int) $existing->post_author !== get_current_user_id()) {
                wp_die('No tienes permisos para editar este menú.');
            }

            // Mantener el status y autor originales: no degradar un público a privado
            // por accidente, ni elevar un privado a público si el que edita es el cliente.
            $post_status = $existing->post_status;
            $post_author = (int) $existing->post_author;
        } else {
            $post_status = $is_catering ? 'publish' : 'private';
            $post_author = get_current_user_id();
        }

        $data = [
            'post_type'    => 'cc_menu',
            'post_title'   => $title,
            'post_content' => $content,
            'post_status'  => $post_status,
            'post_author'  => $post_author,
        ];

        if ($post_id) {
            $data['ID'] = $post_id;
            $result = wp_update_post($data, true);
        } else {
            $result = wp_insert_post($data, true);
        }

        if (is_wp_error($result)) {
            wp_safe_redirect(add_query_arg('cc_error', 'save_failed', $redirect));
            exit;
        }

        // Guardar platos del menú
        update_post_meta($result, '_cc_dishes', $dishes);

        // Calcular y guardar precio total
        $total_price = CC_Utils::calculate_menu_price($result);
        update_post_meta($result, '_cc_total_price', $total_price);

        wp_safe_redirect(add_query_arg('cc_success', 'menu_saved', $redirect));
        exit;
    }

    /**
     * Clonar un menú público del catering a un menú privado del cliente.
     *
     * Idempotente: si el cliente ya clonó antes ese mismo menú, en lugar de
     * crear otra copia redirige a editar la que ya tenía (evita duplicados
     * por doble click o enlaces compartidos).
     */
    public function handle_clone()
    {
        CC_Utils::require_login();
        CC_Utils::require_nonce('cc_clone_menu');

        if (!CC_Utils::is_cliente()) {
            wp_die('Solo los clientes pueden personalizar menús.');
        }

        $source_id = isset($_GET['source_id']) ? (int) $_GET['source_id'] : 0;
        $redirect  = !empty($_GET['cc_redirect'])
            ? esc_url_raw(wp_unslash($_GET['cc_redirect']))
            : home_url('/');

        $source = $source_id ? get_post($source_id) : null;
        if (!$source || $source->post_type !== 'cc_menu' || $source->post_status !== 'publish') {
            wp_safe_redirect(add_query_arg('cc_error', 'clone_invalid', $redirect));
            exit;
        }

        $user_id = get_current_user_id();

        // ¿Ya existe una copia privada de este cliente para este menú?
        $existing = get_posts([
            'post_type'      => 'cc_menu',
            'post_status'    => 'private',
            'author'         => $user_id,
            'meta_key'       => '_cc_cloned_from',
            'meta_value'     => $source_id,
            'posts_per_page' => 1,
            'fields'         => 'ids',
        ]);

        if (!empty($existing)) {
            $clone_id = (int) $existing[0];
        } else {
            $clone_id = wp_insert_post([
                'post_type'    => 'cc_menu',
                'post_title'   => sprintf('%s (personalizado)', $source->post_title),
                'post_content' => $source->post_content,
                'post_status'  => 'private',
                'post_author'  => $user_id,
            ], true);

            if (is_wp_error($clone_id)) {
                wp_safe_redirect(add_query_arg('cc_error', 'clone_failed', $redirect));
                exit;
            }

            // Copiar platos del original
            $dishes = get_post_meta($source_id, '_cc_dishes', true);
            if (!is_array($dishes)) {
                $dishes = [];
            }
            update_post_meta($clone_id, '_cc_dishes', $dishes);
            update_post_meta($clone_id, '_cc_total_price', CC_Utils::calculate_menu_price($clone_id));
            update_post_meta($clone_id, '_cc_cloned_from', $source_id);
        }

        // Ir directamente a editar el nuevo menú privado en la pestaña "Mis menús"
        $edit_url = add_query_arg([
            'view'    => 'mis-menus',
            'action'  => 'edit',
            'edit_id' => $clone_id,
        ], $redirect);

        wp_safe_redirect($edit_url);
        exit;
    }

    /**
     * Renderizar formulario de menú
     */
    public static function render_form($post_id = 0)
    {
        $menu = null;
        $title = '';
        $content = '';
        $selected_dishes = [];

        if ($post_id) {
            $menu = get_post($post_id);
            if ($menu) {
                $title = $menu->post_title;
                $content = $menu->post_content;
                $selected_dishes = get_post_meta($post_id, '_cc_dishes', true);
                if (!is_array($selected_dishes)) {
                    $selected_dishes = [];
                }
            }
        }

        // Obtener todos los platos (siempre públicos y del catering)
        $platos = get_posts([
            'post_type'      => 'cc_plato',
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
        ]);

        $current_url = CC_Utils::get_current_url();
        $button_text = $post_id ? 'Actualizar Menú' : 'Crear Menú';
        ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="cc-form">
            <?php wp_nonce_field('cc_save_menu', 'cc_nonce'); ?>
            <input type="hidden" name="action" value="cc_save_menu">
            <input type="hidden" name="post_id" value="<?php echo esc_attr($post_id); ?>">
            <input type="hidden" name="cc_redirect" value="<?php echo esc_url($current_url); ?>">

            <div class="cc-form-field">
                <label for="title">Nombre del Menú *</label>
                <input type="text" id="title" name="title" value="<?php echo esc_attr($title); ?>" required>
                <small>Ejemplo: Menú Vegano, Menú Carne, Menú Pescado</small>
            </div>

            <div class="cc-form-field">
                <label for="content">Descripción</label>
                <textarea id="content" name="content" rows="4"><?php echo esc_textarea($content); ?></textarea>
            </div>

            <div class="cc-form-field">
                <label>Platos del Menú *</label>
                <?php if (empty($platos)) : ?>
                    <p class="cc-notice">No hay platos disponibles.</p>
                <?php else : ?>
                    <div class="cc-checkbox-group cc-dish-selector">
                        <?php foreach ($platos as $plato) : ?>
                            <?php
                            $price     = CC_Utils::get_dish_price($plato->ID);
                            $allergens = CC_Alergenos::get_from_dish($plato->ID);
                            ?>
                            <label class="cc-checkbox-label cc-dish-item">
                                <input type="checkbox"
                                       name="dishes[]"
                                       value="<?php echo esc_attr($plato->ID); ?>"
                                       data-price="<?php echo esc_attr($price); ?>"
                                       <?php checked(in_array($plato->ID, $selected_dishes)); ?>>
                                <span class="cc-dish-info">
                                    <strong><?php echo esc_html($plato->post_title); ?></strong>
                                    <span class="cc-dish-price"><?php echo CC_Utils::format_price($price); ?></span>
                                    <?php if (!empty($allergens)) : ?>
                                        <span class="cc-dish-allergens">
                                            <?php echo esc_html(implode(', ', $allergens)); ?>
                                        </span>
                                    <?php endif; ?>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="cc-form-field cc-menu-summary">
                <label>Resumen del Menú</label>
                <div class="cc-price-total">
                    Precio total: <span id="cc-total-price">0.00 €</span>
                </div>
                <?php if ($post_id) : ?>
                    <div class="cc-allergens-total">
                        <strong>Alérgenos del menú:</strong>
                        <?php
                        $menu_allergens = CC_Alergenos::get_from_menu($post_id);
                        echo CC_Alergenos::render_badges($menu_allergens);
                        ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="cc-form-actions">
                <button type="submit" class="cc-button cc-button-primary"><?php echo esc_html($button_text); ?></button>
                <a href="<?php echo esc_url($current_url); ?>" class="cc-button cc-button-secondary">Cancelar</a>
            </div>
        </form>

        <script>
        jQuery(document).ready(function($) {
            function updateTotal() {
                var total = 0;
                $('.cc-dish-selector input[type="checkbox"]:checked').each(function() {
                    total += parseFloat($(this).data('price')) || 0;
                });
                $('#cc-total-price').text(total.toFixed(2).replace('.', ',') + '\u00A0€');
            }

            $('.cc-dish-selector input[type="checkbox"]').on('change', updateTotal);
            updateTotal();
        });
        </script>
        <?php
    }
}
