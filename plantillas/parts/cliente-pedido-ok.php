<?php
/**
 * Sub-plantilla: Resolución del pedido (pantalla "gracias, tu pedido está confirmado").
 *
 * Se llega aquí tras confirmar en el checkout: el form-pedido redirige
 * a ?view=pedido-ok&pedido_id=X una vez guardado el pedido y vaciado
 * el carrito.
 */
if (!defined('ABSPATH')) {
    exit;
}

$pedido_id = isset($_GET['pedido_id']) ? (int) $_GET['pedido_id'] : 0;
$pedido    = $pedido_id ? get_post($pedido_id) : null;

// Seguridad: el cliente solo puede ver SUS pedidos
if (
    !$pedido
    || $pedido->post_type !== 'cc_pedido'
    || (int) $pedido->post_author !== get_current_user_id()
) {
    echo '<p class="cc-notice">Pedido no encontrado.</p>';
    return;
}

$order_data = get_post_meta($pedido_id, '_cc_order_data', true);
if (!is_array($order_data)) {
    $order_data = [];
}
?>

<div class="cc-pedido-ok">
    <div class="cc-pedido-ok-header">
        <div class="cc-pedido-ok-icon">✓</div>
        <h2>¡Pedido confirmado!</h2>
        <p>Hemos recibido tu pedido correctamente. Te hemos enviado un email de confirmación.</p>
    </div>

    <div class="cc-pedido-ok-card">
        <div class="cc-pedido-ok-meta">
            <div><strong>Número de pedido:</strong> #<?php echo esc_html($pedido_id); ?></div>
            <div><strong>Fecha del pedido:</strong> <?php echo esc_html(get_the_date('d/m/Y H:i', $pedido)); ?></div>
        </div>

        <?php if (!empty($order_data['items'])) : ?>
            <h4>Resumen del pedido</h4>
            <table class="cc-table">
                <thead>
                    <tr>
                        <th>Ítem</th>
                        <th>Cantidad</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($order_data['items'] as $line) : ?>
                        <tr>
                            <td>
                                <?php echo esc_html($line['title']); ?>
                                <small>(<?php echo $line['type'] === 'menu' ? 'Menú' : 'Plato'; ?>)</small>
                            </td>
                            <td><?php echo (int) $line['qty']; ?></td>
                            <td><?php echo CC_Utils::format_price($line['line_total']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2"><strong>Total</strong></td>
                        <td><strong><?php echo CC_Utils::format_price($order_data['total_price'] ?? 0); ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        <?php endif; ?>

        <div class="cc-pedido-ok-delivery">
            <h4>Entrega</h4>
            <?php if (!empty($order_data['delivery_date'])) : ?>
                <p><strong>Fecha de entrega:</strong> <?php echo esc_html(wp_date('d/m/Y', strtotime($order_data['delivery_date']))); ?></p>
            <?php endif; ?>
            <?php if (!empty($order_data['address'])) : ?>
                <p><strong>Dirección:</strong> <?php echo esc_html($order_data['address']); ?></p>
            <?php endif; ?>
            <?php if (!empty($order_data['num_people'])) : ?>
                <p><strong>Comensales estimados:</strong> <?php echo (int) $order_data['num_people']; ?></p>
            <?php endif; ?>
        </div>
    </div>

    <div class="cc-pedido-ok-actions">
        <a href="?view=mis-pedidos" class="cc-button cc-button-primary">Ver mis pedidos</a>
        <a href="?view=menus" class="cc-button cc-button-secondary">Hacer otro pedido</a>
    </div>
</div>
