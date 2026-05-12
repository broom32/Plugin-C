<?php
/**
 * Sub-plantilla: Historial de Pedidos del Cliente
 */
if (!defined('ABSPATH')) {
    exit;
}

$user_id = get_current_user_id();

// Obtener pedidos del usuario
$pedidos = get_posts([
    'post_type' => 'cc_pedido',
    'author' => $user_id,
    'posts_per_page' => -1,
    'orderby' => 'date',
    'order' => 'DESC',
]);
?>

<div class="cc-mis-pedidos">
    <h3>Mis Pedidos</h3>
    
    <?php if (empty($pedidos)) : ?>
        <p class="cc-notice">Aún no has realizado ningún pedido. <a href="?view=pedido">Realizar primer pedido</a></p>
    <?php else : ?>
        <div class="cc-pedidos-list">
            <?php foreach ($pedidos as $pedido) : ?>
                <?php
                $order_data = get_post_meta($pedido->ID, '_cc_order_data', true);
                $status = get_post_meta($pedido->ID, '_cc_order_status', true) ?: 'pending';
                
                $status_labels = [
                    'pending' => 'Pendiente',
                    'processing' => 'En proceso',
                    'completed' => 'Completado',
                    'cancelled' => 'Cancelado',
                ];
                
                $status_label = isset($status_labels[$status]) ? $status_labels[$status] : 'Desconocido';
                ?>
                <div class="cc-pedido-item cc-pedido-status-<?php echo esc_attr($status); ?>">
                    <div class="cc-pedido-header">
                        <div class="cc-pedido-id">
                            <strong>Pedido #<?php echo $pedido->ID; ?></strong>
                            <span class="cc-pedido-date"><?php echo get_the_date('d/m/Y H:i', $pedido); ?></span>
                        </div>
                        <div class="cc-pedido-status">
                            <span class="cc-status-badge cc-status-<?php echo esc_attr($status); ?>">
                                <?php echo esc_html($status_label); ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="cc-pedido-details">
                        <?php if (isset($order_data['delivery_date'])) : ?>
                            <p><strong>Fecha de entrega:</strong> <?php echo esc_html(wp_date('d/m/Y', strtotime($order_data['delivery_date']))); ?></p>
                        <?php endif; ?>
                        
                        <?php if (isset($order_data['address'])) : ?>
                            <p><strong>Dirección:</strong> <?php echo esc_html($order_data['address']); ?></p>
                        <?php endif; ?>
                        
                        <?php if (isset($order_data['num_people'])) : ?>
                            <p><strong>Personas:</strong> <?php echo esc_html($order_data['num_people']); ?></p>
                        <?php endif; ?>
                        
                        <?php if (!empty($order_data['items'])) : ?>
                            <p><strong>Ítems del pedido:</strong></p>
                            <ul>
                                <?php foreach ($order_data['items'] as $line) : ?>
                                    <li>
                                        <?php echo esc_html($line['title']); ?>
                                        <small>(<?php echo $line['type'] === 'menu' ? 'Menú' : 'Plato'; ?>)</small>
                                        × <?php echo (int) $line['qty']; ?>
                                        — <?php echo CC_Utils::format_price($line['line_total']); ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php elseif (isset($order_data['mode']) && $order_data['mode'] === 'menu' && isset($order_data['menu_id'])) : ?>
                            <?php
                            $menu = get_post($order_data['menu_id']);
                            if ($menu) :
                            ?>
                                <p><strong>Menú:</strong> <?php echo esc_html($menu->post_title); ?></p>
                            <?php endif; ?>
                        <?php elseif (isset($order_data['custom_dishes']) && !empty($order_data['custom_dishes'])) : ?>
                            <p><strong>Platos personalizados:</strong></p>
                            <ul>
                                <?php foreach ($order_data['custom_dishes'] as $dish_id) : ?>
                                    <?php
                                    $dish = get_post($dish_id);
                                    if ($dish) :
                                    ?>
                                        <li><?php echo esc_html($dish->post_title); ?></li>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        
                        <?php if (isset($order_data['total_price'])) : ?>
                            <p class="cc-pedido-total"><strong>Total:</strong> <?php echo CC_Utils::format_price($order_data['total_price']); ?></p>
                        <?php endif; ?>
                        
                        <?php if (isset($order_data['notes']) && !empty($order_data['notes'])) : ?>
                            <p><strong>Notas:</strong> <?php echo esc_html($order_data['notes']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
