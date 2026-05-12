<?php
/**
 * Sub-plantilla: Lista de Platos Sueltos (cliente).
 *
 * Muestra todos los platos publicados con opción de añadirlos
 * al carrito individualmente.
 */
if (!defined('ABSPATH')) {
    exit;
}

$platos = get_posts([
    'post_type'      => 'cc_plato',
    'post_status'    => 'publish',
    'posts_per_page' => -1,
    'orderby'        => 'title',
    'order'          => 'ASC',
]);
?>

<div class="cc-platos-list">
    <h3>Platos Sueltos</h3>

    <?php if (empty($platos)) : ?>
        <p class="cc-notice">No hay platos disponibles en este momento.</p>
    <?php else : ?>
        <div class="cc-menus-grid">
            <?php foreach ($platos as $plato) : ?>
                <?php
                $price     = CC_Utils::get_dish_price($plato->ID);
                $allergens = CC_Alergenos::get_from_dish($plato->ID);
                ?>
                <div class="cc-menu-card">
                    <?php if (has_post_thumbnail($plato->ID)) : ?>
                        <div class="cc-menu-image">
                            <?php echo get_the_post_thumbnail($plato->ID, 'medium'); ?>
                        </div>
                    <?php endif; ?>

                    <div class="cc-menu-content">
                        <h4><?php echo esc_html($plato->post_title); ?></h4>

                        <?php if ($plato->post_content) : ?>
                            <div class="cc-menu-description">
                                <?php echo wpautop(wp_kses_post($plato->post_content)); ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($allergens)) : ?>
                            <div class="cc-menu-allergens">
                                <strong>Alérgenos:</strong>
                                <?php echo CC_Alergenos::render_badges($allergens); ?>
                            </div>
                        <?php endif; ?>

                        <div class="cc-menu-price">
                            <strong>Precio:</strong> <?php echo CC_Utils::format_price($price); ?>
                        </div>

                        <div class="cc-menu-actions">
                            <button type="button"
                                    class="cc-button cc-button-primary cc-add-to-cart"
                                    data-type="plato"
                                    data-id="<?php echo esc_attr($plato->ID); ?>">
                                + Añadir al carrito
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
