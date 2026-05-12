<?php
/**
 * Sub-plantilla: Formulario de Pedido
 */
if (!defined('ABSPATH')) {
    exit;
}

echo '<div class="cc-pedido-container">';
echo '<h3>Realizar Pedido</h3>';
CC_Form_Pedido::render_form();
echo '</div>';
