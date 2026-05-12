<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Clase para manejar el formulario de ingredientes
 */
class CC_Form_Ingrediente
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
        add_action('admin_post_cc_save_ingrediente', [$this, 'handle_save']);
        add_action('admin_post_cc_delete_post', [$this, 'handle_delete']);
    }

    /**
     * Manejar guardar ingrediente
     */
    public function handle_save()
{
    CC_Utils::require_catering();
    CC_Utils::require_nonce('cc_save_ingrediente');

    $post_id   = isset($_POST['post_id']) ? (int) $_POST['post_id'] : 0;
    $title     = sanitize_text_field($_POST['title'] ?? '');
    $allergens = CC_Utils::sanitize_int_array($_POST['allergens'] ?? []);

    $fallback_redirect = home_url('/dashboard-catering/');
    $redirect_raw = isset($_POST['cc_redirect']) ? wp_unslash($_POST['cc_redirect']) : '';
    $redirect = wp_validate_redirect(esc_url_raw($redirect_raw), $fallback_redirect);

    if (empty($title)) {
        wp_safe_redirect(add_query_arg('cc_error', 'title_required', $redirect));
        exit;
    }

    $data = [
        'post_type'   => 'cc_ingrediente',
        'post_title'  => $title,
        'post_status' => 'publish',
        'post_author' => get_current_user_id(),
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

    wp_set_object_terms($result, $allergens, 'cc_alergeno');

    wp_safe_redirect(add_query_arg('cc_success', 'ingrediente_saved', $redirect));
    exit;
}

    /**
     * Manejar borrar post (ingrediente, plato, menú)
     *
     * La autorización fina la hace CC_Utils::delete_post_safe(), que solo
     * permite borrar si el usuario es el autor o tiene rol catering.
     * Aquí basta con exigir login para que un cliente pueda borrar sus
     * propios menús privados sin que se le cuelen ingredientes o platos
     * ajenos (delete_post_safe los rechaza por autor).
     */
    public function handle_delete()
    {
        CC_Utils::require_login();
        CC_Utils::require_nonce('cc_delete_post');

        $post_id = isset($_GET['post_id']) ? (int) $_GET['post_id'] : 0;

        // 🔥 fallback inteligente
        $redirect = !empty($_GET['cc_redirect'])
        ? esc_url_raw($_GET['cc_redirect'])
        : (wp_get_referer() ?: home_url('/'));

        if ($post_id && CC_Utils::delete_post_safe($post_id)) {
            wp_safe_redirect(add_query_arg('cc_success', 'deleted', $redirect));
        } else {
            wp_safe_redirect(add_query_arg('cc_error', 'delete_failed', $redirect));
        }
        exit;
    }

    /**
     * Renderizar formulario de ingrediente
     */
    public static function render_form($post_id = 0)
    {
        $ingrediente = null;
        $title = '';
        $selected_allergens = [];

        if ($post_id) {
            $ingrediente = get_post($post_id);
            $title = $ingrediente ? $ingrediente->post_title : '';
            $terms = get_the_terms($post_id, 'cc_alergeno');
            if ($terms && !is_wp_error($terms)) {
                $selected_allergens = wp_list_pluck($terms, 'term_id');
            }
        }

        $all_allergens = CC_Alergenos::get_all();
        $current_url = CC_Utils::get_current_url();
        $button_text = $post_id ? 'Actualizar Ingrediente' : 'Crear Ingrediente';
        ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="cc-form">
            <?php wp_nonce_field('cc_save_ingrediente', 'cc_nonce'); ?>
            <input type="hidden" name="action" value="cc_save_ingrediente">
            <input type="hidden" name="post_id" value="<?php echo esc_attr($post_id); ?>">
            <input type="hidden" name="cc_redirect" value="<?php echo esc_url($current_url); ?>">

            <div class="cc-form-field">
                <label for="title">Nombre del Ingrediente *</label>
                <input type="text" id="title" name="title" value="<?php echo esc_attr($title); ?>" required>
            </div>

            <div class="cc-form-field">
                <label>Alérgenos</label>
                <div class="cc-checkbox-group">
                    <?php foreach ($all_allergens as $allergen) : ?>
                        <label class="cc-checkbox-label">
                            <input type="checkbox" 
                                   name="allergens[]" 
                                   value="<?php echo esc_attr($allergen->term_id); ?>"
                                   <?php checked(in_array($allergen->term_id, $selected_allergens)); ?>>
                            <?php echo esc_html($allergen->name); ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="cc-form-actions">
                <button type="submit" class="cc-button cc-button-primary"><?php echo esc_html($button_text); ?></button>
                <a href="<?php echo esc_url($current_url); ?>" class="cc-button cc-button-secondary">Cancelar</a>
            </div>
        </form>
        <?php
    }
}
