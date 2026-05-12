<?php
/**
 * Sub-plantilla: Carrito del cliente.
 *
 * Muestra las líneas del carrito con qty editable, eliminar por línea,
 * vaciar todo y botón para ir al checkout (formulario de pedido).
 *
 * Las mutaciones (qty +/-, eliminar, vaciar) se hacen por AJAX desde
 * assets/cc.js → CC.cart. Esta plantilla solo pinta el estado inicial.
 */
if (!defined('ABSPATH')) {
    exit;
}

$items      = CC_Carrito::get();
$totals     = CC_Carrito::get_totals();
$is_empty   = empty($items);
$pedido_url = esc_url(add_query_arg('view', 'pedido', CC_Utils::get_current_url()));
?>

<div class="cc-cart-container">
    <div class="cc-section-header">
        <h3>Mi carrito</h3>
        <?php if (!$is_empty) : ?>
            <button type="button" class="cc-button cc-button-secondary cc-cart-clear">
                Vaciar carrito
            </button>
        <?php endif; ?>
    </div>

    <?php if ($is_empty) : ?>
        <p class="cc-notice cc-cart-empty">
            Tu carrito está vacío. Añade menús desde
            <a href="?view=menus">Menús Disponibles</a>
            o platos sueltos desde <a href="?view=platos">Platos Sueltos</a>.
        </p>
    <?php else : ?>

        <div class="cc-table-container">
            <table class="cc-table cc-cart-table">
                <thead>
                    <tr>
                        <th>Ítem</th>
                        <th>Tipo</th>
                        <th>Precio</th>
                        <th>Cantidad</th>
                        <th>Subtotal</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $line) : ?>
                        <tr class="cc-cart-row"
                            data-type="<?php echo esc_attr($line['type']); ?>"
                            data-id="<?php echo esc_attr($line['id']); ?>">
                            <td>
                                <strong><?php echo esc_html($line['title']); ?></strong>
                            </td>
                            <td>
                                <?php echo $line['type'] === 'menu' ? 'Menú' : 'Plato'; ?>
                            </td>
                            <td class="cc-price-cell">
                                <?php echo CC_Utils::format_price($line['unit_price']); ?>
                            </td>
                            <td>
                                <div class="cc-qty-control">
                                    <button type="button" class="cc-qty-btn cc-qty-minus" aria-label="Restar">−</button>
                                    <input type="number"
                                           class="cc-qty-input"
                                           value="<?php echo esc_attr($line['qty']); ?>"
                                           min="1"
                                           step="1">
                                    <button type="button" class="cc-qty-btn cc-qty-plus" aria-label="Sumar">+</button>
                                </div>
                            </td>
                            <td class="cc-price-cell cc-cart-line-total">
                                <strong><?php echo CC_Utils::format_price($line['line_total']); ?></strong>
                            </td>
                            <td class="cc-table-actions">
                                <button type="button"
                                        class="cc-button-small cc-button-danger cc-cart-remove"
                                        aria-label="Eliminar">
                                    Eliminar
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" class="cc-cart-total-label">
                            <strong>Total</strong>
                        </td>
                        <td class="cc-price-cell cc-cart-subtotal">
                            <strong><?php echo CC_Utils::format_price($totals['subtotal']); ?></strong>
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="cc-cart-actions">
            <a href="<?php echo $pedido_url; ?>" class="cc-button cc-button-primary cc-button-large">
                Ir al checkout →
            </a>
        </div>

    <?php endif; ?>
</div>
