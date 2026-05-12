<?php
/**
 * Sub-plantilla: Mis Menús (personalizados y privados del cliente).
 */
if (!defined('ABSPATH')) {
    exit;
}

$action  = isset($_GET['action']) ? sanitize_key($_GET['action']) : '';
$edit_id = isset($_GET['edit_id']) ? (int) $_GET['edit_id'] : 0;

// Verificación de autoría si edita
if ($action === 'edit' && $edit_id) {
    $target = get_post($edit_id);
    if (!$target
        || $target->post_type !== 'cc_menu'
        || (int) $target->post_author !== get_current_user_id()
    ) {
        wp_die('No tienes permisos para editar este menú.');
    }
}

// Obtener los menús privados del usuario actual
$mis_menus = get_posts([
    'post_type'      => 'cc_menu',
    'post_status'    => 'private',
    'author'         => get_current_user_id(),
    'posts_per_page' => -1,
    'orderby'        => 'title',
    'order'          => 'ASC',
]);
?>

<div class="cc-menus-manager">
    <?php if ($action === 'new' || $action === 'edit') : ?>

        <div class="cc-section-header">
            <h3><?php echo $edit_id ? 'Editar Mi Menú' : 'Nuevo Menú Personalizado'; ?></h3>
            <a href="?view=mis-menus" class="cc-button cc-button-secondary">← Volver a la lista</a>
        </div>

        <?php CC_Form_Menu::render_form($edit_id); ?>

    <?php else : ?>

        <div class="cc-section-header">
            <h3>Mis Menús Personalizados</h3>
            <a href="?view=mis-menus&action=new" class="cc-button cc-button-primary">+ Nuevo menú personalizado</a>
        </div>

        <?php if (empty($mis_menus)) : ?>
            <p class="cc-notice">
                Aún no tienes menús personalizados. Puedes
                <a href="?view=mis-menus&action=new">crear uno desde cero</a>
                o entrar en la pestaña "Menús Disponibles" y pulsar "Personalizar" sobre el que quieras usar como base.
            </p>
        <?php else : ?>
            <div class="cc-menus-grid">
                <?php foreach ($mis_menus as $menu) : ?>
                    <?php
                    $dishes      = CC_Utils::get_menu_dishes($menu->ID);
                    $total_price = CC_Utils::calculate_menu_price($menu->ID);
                    $allergens   = CC_Alergenos::get_from_menu($menu->ID);
                    ?>
                    <div class="cc-menu-card">
                        <div class="cc-menu-content">
                            <span class="cc-badge cc-badge-private">Privado</span>

                            <h4><?php echo esc_html($menu->post_title); ?></h4>

                            <?php if ($menu->post_content) : ?>
                                <div class="cc-menu-description">
                                    <?php echo wpautop(wp_kses_post($menu->post_content)); ?>
                                </div>
                            <?php endif; ?>

                            <div class="cc-menu-dishes">
                                <strong>Platos incluidos:</strong>
                                <ul>
                                    <?php foreach ($dishes as $dish) : ?>
                                        <li><?php echo esc_html($dish->post_title); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>

                            <?php if (!empty($allergens)) : ?>
                                <div class="cc-menu-allergens">
                                    <strong>Alérgenos:</strong>
                                    <?php echo CC_Alergenos::render_badges($allergens); ?>
                                </div>
                            <?php endif; ?>

                            <div class="cc-menu-price">
                                <strong>Precio:</strong> <?php echo CC_Utils::format_price($total_price); ?>
                            </div>

                            <div class="cc-menu-actions">
                                <a href="?view=pedido&menu_id=<?php echo $menu->ID; ?>"
                                   class="cc-button cc-button-primary">Pedir este menú</a>
                                <button type="button"
                                        class="cc-button cc-button-primary cc-add-to-cart"
                                        data-type="menu"
                                        data-id="<?php echo esc_attr($menu->ID); ?>">
                                    + Añadir al carrito
                                </button>
                                <a href="?view=mis-menus&action=edit&edit_id=<?php echo $menu->ID; ?>"
                                   class="cc-button cc-button-secondary">Editar</a>
                                <a href="<?php echo CC_Utils::get_delete_url($menu->ID, CC_Utils::get_current_url()); ?>"
                                   class="cc-button cc-button-small cc-button-danger"
                                   onclick="return confirm('¿Eliminar este menú personalizado?');">Eliminar</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    <?php endif; ?>
</div>
