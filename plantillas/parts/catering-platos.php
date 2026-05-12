<?php
/**
 * Sub-plantilla: Gestión de Platos (Catering)
 */
if (!defined('ABSPATH')) {
    exit;
}

$action = isset($_GET['action']) ? sanitize_key($_GET['action']) : '';
$edit_id = isset($_GET['edit_id']) ? (int) $_GET['edit_id'] : 0;

// Obtener todos los platos
$platos = get_posts([
    'post_type' => 'cc_plato',
    'posts_per_page' => -1,
    'orderby' => 'title',
    'order' => 'ASC',
]);
?>

<div class="cc-platos-manager">
    <?php if ($action === 'new' || $action === 'edit'): ?>
        <div class="cc-section-header">
            <h3><?php echo $edit_id ? 'Editar Plato' : 'Nuevo Plato'; ?></h3>
            <a href="?view=platos" class="cc-button cc-button-secondary">← Volver a la lista</a>
        </div>

        <?php CC_Form_Plato::render_form($edit_id); ?>

    <?php else: ?>
        <div class="cc-section-header">
            <h3>Platos</h3>
            <a href="?view=platos&action=new" class="cc-button cc-button-primary">+ Nuevo Plato</a>
        </div>

        <?php if (empty($platos)): ?>
            <p class="cc-notice">No hay platos. <a href="?view=platos&action=new">Crear el primero</a></p>
        <?php else: ?>
            <div class="cc-table-container">
                <table class="cc-table">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Ingredientes</th>
                            <th>Alérgenos</th>
                            <th>Precio</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($platos as $plato): ?>
                            <?php
                            $price = CC_Utils::get_dish_price($plato->ID);
                            $ingredients = CC_Utils::get_dish_ingredients($plato->ID);
                            $allergens = CC_Alergenos::get_from_dish($plato->ID);
                            ?>
                            <tr>
                                <td>
                                    <strong><?php echo esc_html($plato->post_title); ?></strong>
                                    <?php if ($plato->post_content): ?>
                                        <br><small><?php echo esc_html(wp_trim_words($plato->post_content, 10)); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($ingredients)): ?>
                                        <div class="cc-ingredients">
                                            <?php foreach ($ingredients as $ingredient): ?>
                                                <span class="cc-ingredient-badge"><?php echo esc_html($ingredient->post_title); ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="cc-text-muted">Sin ingredientes</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    if (!empty($allergens)) {
                                        echo CC_Alergenos::render_badges($allergens);
                                    } else {
                                        echo '<span class="cc-no-allergens">Sin alérgenos</span>';
                                    }
                                    ?>
                                </td>
                                <td class="cc-price-cell"><strong><?php echo CC_Utils::format_price($price); ?></strong></td>
                                <td class="cc-table-actions">
                                    <a href="?view=platos&action=edit&edit_id=<?php echo $plato->ID; ?>"
                                        class="cc-button-small">Editar</a>
                                    <a href="<?php echo CC_Utils::get_delete_url($plato->ID, CC_Utils::get_current_url()); ?>"
                                        class="cc-button-small cc-button-danger"
                                        onclick="return confirm('¿Eliminar este plato?');">Eliminar</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>