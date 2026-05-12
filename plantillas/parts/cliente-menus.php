<?php
/**
 * Sub-plantilla: Lista de Menús Disponibles — MyCatering v2
 */
if (!defined('ABSPATH')) {
    exit;
}

$menus = get_posts([
    'post_type'      => 'cc_menu',
    'posts_per_page' => -1,
    'orderby'        => 'title',
    'order'          => 'ASC',
]);
?>

<div class="cc-page-header">
    <h1 class="cc-page-title">Menús disponibles</h1>
    <p class="cc-page-subtitle">Selecciona los menús que deseas añadir a tu pedido.</p>
</div>

<?php if (empty($menus)) : ?>
    <p class="cc-notice">No hay menús disponibles en este momento. Vuelve pronto.</p>
<?php else : ?>
    <div class="cc-menus-grid">
        <?php foreach ($menus as $menu) : ?>
            <?php
            $dishes      = CC_Utils::get_menu_dishes($menu->ID);
            $total_price = CC_Utils::calculate_menu_price($menu->ID);
            $allergens   = CC_Alergenos::get_from_menu($menu->ID);
            // Tag personalizado guardado en meta (opcional)
            $tag = get_post_meta($menu->ID, '_cc_menu_tag', true);
            ?>
            <div class="cc-menu-card">

                <?php if (has_post_thumbnail($menu->ID)) : ?>
                    <div class="cc-menu-image">
                        <?php echo get_the_post_thumbnail($menu->ID, 'medium'); ?>
                    </div>
                <?php else : ?>
                    <div class="cc-menu-banner" style="background:var(--cc-off-white)">
                        🍽️
                        <?php if ($tag) : ?>
                            <span class="cc-menu-tag"><?php echo esc_html($tag); ?></span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <div class="cc-menu-content">
                    <h4><?php echo esc_html($menu->post_title); ?></h4>

                    <?php if ($menu->post_content) : ?>
                        <div class="cc-menu-description">
                            <?php echo wp_trim_words(wp_kses_post($menu->post_content), 20); ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($dishes)) : ?>
                        <div class="cc-menu-dishes">
                            <strong>Platos incluidos:</strong>
                            <ul>
                                <?php foreach ($dishes as $dish) : ?>
                                    <li><?php echo esc_html($dish->post_title); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($allergens)) : ?>
                        <div class="cc-menu-allergens" style="margin:10px 0">
                            <strong style="font-size:12px;color:var(--cc-slate)">Alérgenos:</strong><br>
                            <?php echo CC_Alergenos::render_badges($allergens); ?>
                        </div>
                    <?php else : ?>
                        <p class="cc-no-allergens" style="margin:8px 0">✓ Sin alérgenos declarados</p>
                    <?php endif; ?>

                    <div class="cc-menu-price">
                        <?php echo CC_Utils::format_price($total_price); ?>
                        <small>/persona</small>
                    </div>

                    <div class="cc-menu-actions">
                        <button type="button"
                                class="cc-button cc-add-to-cart"
                                data-type="menu"
                                data-id="<?php echo esc_attr($menu->ID); ?>">
                            + Añadir al carrito
                        </button>

                        <?php if (CC_Utils::is_cliente()) :
                            $clone_url = wp_nonce_url(
                                add_query_arg([
                                    'action'      => 'cc_clone_menu',
                                    'source_id'   => $menu->ID,
                                    'cc_redirect' => urlencode(CC_Utils::get_current_url()),
                                ], admin_url('admin-post.php')),
                                'cc_clone_menu',
                                'cc_nonce'
                            );
                        ?>
                            <a href="<?php echo esc_url($clone_url); ?>"
                               class="cc-button cc-button-secondary cc-button-small">
                                ✎ Personalizar
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
