<?php
/**
 * Sub-plantilla: Menús de Clientes (lectura para catering).
 *
 * Lista los menús privados creados por los clientes. El catering
 * NO puede editarlos ni borrarlos desde aquí (son del cliente).
 */
if (!defined('ABSPATH')) {
    exit;
}

// Solo catering puede ver esta pestaña
if (!CC_Utils::is_catering()) {
    wp_die('Acceso denegado.');
}

$menus = get_posts([
    'post_type'      => 'cc_menu',
    'post_status'    => 'private',
    'posts_per_page' => -1,
    'orderby'        => 'title',
    'order'          => 'ASC',
]);
?>

<div class="cc-menus-manager">
    <div class="cc-section-header">
        <h3>Menús Personalizados de Clientes</h3>
        <span class="cc-readonly-note">Vista de solo lectura</span>
    </div>

    <?php if (empty($menus)) : ?>
        <p class="cc-notice">Ningún cliente ha creado un menú personalizado todavía.</p>
    <?php else : ?>
        <div class="cc-menus-grid-admin">
            <?php foreach ($menus as $menu) : ?>
                <?php
                $dishes      = CC_Utils::get_menu_dishes($menu->ID);
                $total_price = CC_Utils::calculate_menu_price($menu->ID);
                $allergens   = CC_Alergenos::get_from_menu($menu->ID);
                $author      = get_userdata($menu->post_author);
                $author_name = $author ? $author->display_name : 'Desconocido';

                $source_id = (int) get_post_meta($menu->ID, '_cc_cloned_from', true);
                $source    = $source_id ? get_post($source_id) : null;
                ?>
                <div class="cc-menu-card-admin">
                    <div class="cc-menu-header">
                        <h4>
                            <?php echo esc_html($menu->post_title); ?>
                            <span class="cc-badge cc-badge-owner">
                                de <?php echo esc_html($author_name); ?>
                            </span>
                        </h4>
                        <div class="cc-menu-price-badge">
                            <?php echo CC_Utils::format_price($total_price); ?>
                        </div>
                    </div>

                    <div class="cc-menu-content">
                        <?php if ($menu->post_content) : ?>
                            <div class="cc-menu-description">
                                <?php echo esc_html(wp_trim_words($menu->post_content, 20)); ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($source) : ?>
                            <p class="cc-readonly-note">
                                Basado en:
                                <em><?php echo esc_html($source->post_title); ?></em>
                            </p>
                        <?php endif; ?>

                        <div class="cc-menu-dishes-list">
                            <strong>Platos (<?php echo count($dishes); ?>):</strong>
                            <ul>
                                <?php foreach ($dishes as $dish) : ?>
                                    <li><?php echo esc_html($dish->post_title); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>

                        <?php if (!empty($allergens)) : ?>
                            <div class="cc-menu-allergens-compact">
                                <strong>Alérgenos:</strong>
                                <?php echo CC_Alergenos::render_badges($allergens); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
