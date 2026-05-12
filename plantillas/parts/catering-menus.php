<?php
/**
 * Sub-plantilla: Gestión de Menús (Catering)
 */
if (!defined('ABSPATH')) {
    exit;
}

$action = isset($_GET['action']) ? sanitize_key($_GET['action']) : '';
$edit_id = isset($_GET['edit_id']) ? (int) $_GET['edit_id'] : 0;

// Obtener todos los menús
$menus = get_posts([
    'post_type' => 'cc_menu',
    'posts_per_page' => -1,
    'orderby' => 'title',
    'order' => 'ASC',
]);
?>

<div class="cc-menus-manager">
    <?php if ($action === 'new' || $action === 'edit') : ?>
        <div class="cc-section-header">
            <h3><?php echo $edit_id ? 'Editar Menú' : 'Nuevo Menú'; ?></h3>
            <a href="?view=menus" class="cc-button cc-button-secondary">← Volver a la lista</a>
        </div>
        
        <?php CC_Form_Menu::render_form($edit_id); ?>
        
    <?php else : ?>
        <div class="cc-section-header">
            <h3>Menús</h3>
            <a href="?view=menus&action=new" class="cc-button cc-button-primary">+ Nuevo Menú</a>
        </div>
        
        <?php if (empty($menus)) : ?>
            <p class="cc-notice">No hay menús. <a href="?view=menus&action=new">Crear el primero</a></p>
        <?php else : ?>
            <div class="cc-menus-grid-admin">
                <?php foreach ($menus as $menu) : ?>
                    <?php
                    $dishes = CC_Utils::get_menu_dishes($menu->ID);
                    $total_price = CC_Utils::calculate_menu_price($menu->ID);
                    $allergens = CC_Alergenos::get_from_menu($menu->ID);
                    ?>
                    <div class="cc-menu-card-admin">
                        <div class="cc-menu-header">
                            <h4><?php echo esc_html($menu->post_title); ?></h4>
                            <div class="cc-menu-price-badge">
                                <?php echo CC_Utils::format_price($total_price); ?>
                            </div>
                        </div>
                        
                        <?php if ($menu->post_content) : ?>
                            <div class="cc-menu-description">
                                <?php echo esc_html(wp_trim_words($menu->post_content, 20)); ?>
                            </div>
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
                        
                        <div class="cc-menu-actions">
                            <a href="?view=menus&action=edit&edit_id=<?php echo $menu->ID; ?>" 
                               class="cc-button cc-button-small cc-button-primary">Editar</a>
                            <a href="<?php echo CC_Utils::get_delete_url($menu->ID, CC_Utils::get_current_url()); ?>" 
                               class="cc-button cc-button-small cc-button-danger"
                               onclick="return confirm('¿Eliminar este menú?');">Eliminar</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
