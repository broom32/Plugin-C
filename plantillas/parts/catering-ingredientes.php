<?php
/**
 * Sub-plantilla: Gestión de Ingredientes (Catering)
 */
if (!defined('ABSPATH')) {
    exit;
}

$action = isset($_GET['action']) ? sanitize_key($_GET['action']) : '';
$edit_id = isset($_GET['edit_id']) ? (int) $_GET['edit_id'] : 0;

// Obtener todos los ingredientes
$ingredientes = get_posts([
    'post_type' => 'cc_ingrediente',
    'posts_per_page' => -1,
    'orderby' => 'title',
    'order' => 'ASC',
]);
?>

<div class="cc-ingredientes-manager">
    <?php if ($action === 'new' || $action === 'edit') : ?>
        <div class="cc-section-header">
            <h3><?php echo $edit_id ? 'Editar Ingrediente' : 'Nuevo Ingrediente'; ?></h3>
            <a href="?view=ingredientes" class="cc-button cc-button-secondary">← Volver a la lista</a>
        </div>
        
        <?php CC_Form_Ingrediente::render_form($edit_id); ?>
        
    <?php else : ?>
        <div class="cc-section-header">
            <h3>Ingredientes</h3>
            <a href="?view=ingredientes&action=new" class="cc-button cc-button-primary">+ Nuevo Ingrediente</a>
        </div>
        
        <?php if (empty($ingredientes)) : ?>
            <p class="cc-notice">No hay ingredientes. <a href="?view=ingredientes&action=new">Crear el primero</a></p>
        <?php else : ?>
            <div class="cc-table-container">
                <table class="cc-table">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Alérgenos</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ingredientes as $ingrediente) : ?>
                            <?php
                            $terms = get_the_terms($ingrediente->ID, 'cc_alergeno');
                            $allergen_names = [];
                            if ($terms && !is_wp_error($terms)) {
                                $allergen_names = wp_list_pluck($terms, 'name');
                            }
                            ?>
                            <tr>
                                <td><strong><?php echo esc_html($ingrediente->post_title); ?></strong></td>
                                <td>
                                    <?php 
                                    if (!empty($allergen_names)) {
                                        echo CC_Alergenos::render_badges($allergen_names);
                                    } else {
                                        echo '<span class="cc-no-allergens">Sin alérgenos</span>';
                                    }
                                    ?>
                                </td>
                                <td class="cc-table-actions">
                                    <a href="?view=ingredientes&action=edit&edit_id=<?php echo $ingrediente->ID; ?>" 
                                       class="cc-button-small">Editar</a>
                                    <a href="<?php echo CC_Utils::get_delete_url($ingrediente->ID, CC_Utils::get_current_url()); ?>" 
                                       class="cc-button-small cc-button-danger"
                                       onclick="return confirm('¿Eliminar este ingrediente?');">Eliminar</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
