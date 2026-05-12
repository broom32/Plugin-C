<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Clase para manejar el formulario de platos
 */
class CC_Form_Plato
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
        add_action('admin_post_cc_save_plato', [$this, 'handle_save']);
    }

    /**
     * Manejar guardar plato
     */
    public function handle_save()
    {
        CC_Utils::require_catering();
        CC_Utils::require_nonce('cc_save_plato');

        $post_id = isset($_POST['post_id']) ? (int) $_POST['post_id'] : 0;
        $title = sanitize_text_field($_POST['title'] ?? '');
        $content = wp_kses_post($_POST['content'] ?? '');
        $price = isset($_POST['price']) ? (float) $_POST['price'] : 0;
        $ingredients = CC_Utils::sanitize_int_array($_POST['ingredients'] ?? []);
        $redirect = esc_url_raw($_POST['cc_redirect'] ?? home_url('/'));

        // Validaciones
        if (empty($title)) {
            wp_safe_redirect(add_query_arg('cc_error', 'title_required', $redirect));
            exit;
        }

        if ($price < 0) {
            wp_safe_redirect(add_query_arg('cc_error', 'price_invalid', $redirect));
            exit;
        }

        // Crear o actualizar plato
        $data = [
            'post_type' => 'cc_plato',
            'post_title' => $title,
            'post_content' => $content,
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

        // Guardar metadatos
        update_post_meta($result, '_cc_price', $price);
        update_post_meta($result, '_cc_ingredients', $ingredients);

        // Actualizar caché de alérgenos
        CC_Alergenos::update_dish_cache($result, $ingredients);

        wp_safe_redirect(add_query_arg('cc_success', 'plato_saved', $redirect));
        exit;
    }

    /**
     * Renderizar formulario de plato
     */
    public static function render_form($post_id = 0)
    {
        $plato = null;
        $title = '';
        $content = '';
        $price = 0;
        $selected_ingredients = [];

        if ($post_id) {
            $plato = get_post($post_id);
            if ($plato) {
                $title = $plato->post_title;
                $content = $plato->post_content;
                $price = get_post_meta($post_id, '_cc_price', true);
                $selected_ingredients = get_post_meta($post_id, '_cc_ingredients', true);
                if (!is_array($selected_ingredients)) {
                    $selected_ingredients = [];
                }
            }
        }

        // Obtener todos los ingredientes
        $ingredientes = get_posts([
            'post_type' => 'cc_ingrediente',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
        ]);

        $current_url = CC_Utils::get_current_url();
        $button_text = $post_id ? 'Actualizar Plato' : 'Crear Plato';
        ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="cc-form">
            <?php wp_nonce_field('cc_save_plato', 'cc_nonce'); ?>
            <input type="hidden" name="action" value="cc_save_plato">
            <input type="hidden" name="post_id" value="<?php echo esc_attr($post_id); ?>">
            <input type="hidden" name="cc_redirect" value="<?php echo esc_url($current_url); ?>">

            <div class="cc-form-field">
                <label for="title">Nombre del Plato *</label>
                <input type="text" id="title" name="title" value="<?php echo esc_attr($title); ?>" required>
            </div>

            <div class="cc-form-field">
                <label for="content">Descripción</label>
                <textarea id="content" name="content" rows="4"><?php echo esc_textarea($content); ?></textarea>
            </div>

            <div class="cc-form-field">
                <label for="price">Precio (€) *</label>
                <input type="number" id="price" name="price" step="0.01" min="0" 
                       value="<?php echo esc_attr($price); ?>" required>
            </div>

            <div class="cc-form-field">
                <label>Ingredientes</label>
                <?php if (empty($ingredientes)) : ?>
                    <p class="cc-notice">No hay ingredientes disponibles. <a href="?action=new_ingrediente">Crear ingrediente</a></p>
                <?php else : ?>
                    <div class="cc-checkbox-group">
                        <?php foreach ($ingredientes as $ingrediente) : ?>
                            <?php
                            $allergens = CC_Alergenos::get_from_dish($ingrediente->ID);
                            $allergen_text = !empty($allergens) ? ' (' . implode(', ', $allergens) . ')' : '';
                            ?>
                            <label class="cc-checkbox-label">
                                <input type="checkbox" 
                                       name="ingredients[]" 
                                       value="<?php echo esc_attr($ingrediente->ID); ?>"
                                       <?php checked(in_array($ingrediente->ID, $selected_ingredients)); ?>>
                                <?php echo esc_html($ingrediente->post_title . $allergen_text); ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($post_id && !empty($selected_ingredients)) : ?>
                <div class="cc-form-field">
                    <label>Alérgenos del Plato</label>
                    <?php 
                    $dish_allergens = CC_Alergenos::get_from_dish($post_id);
                    echo CC_Alergenos::render_badges($dish_allergens);
                    ?>
                </div>
            <?php endif; ?>

            <div class="cc-form-actions">
                <button type="submit" class="cc-button cc-button-primary"><?php echo esc_html($button_text); ?></button>
                <a href="<?php echo esc_url($current_url); ?>" class="cc-button cc-button-secondary">Cancelar</a>
            </div>
        </form>
        <?php
    }
}
