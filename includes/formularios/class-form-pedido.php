<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Clase para manejar el formulario de pedidos.
 *
 * El pedido se construye leyendo CC_Carrito::get() en el momento de
 * confirmar. Se guarda un snapshot de cada línea (title, unit_price,
 * line_total) dentro de _cc_order_data.items para que el historial no
 * se rompa si luego se borra un plato o cambia el precio.
 *
 * num_people es INFORMATIVO: el catering lo usa para dimensionar,
 * pero NO multiplica el precio. Cada línea tiene su propia qty.
 */
class CC_Form_Pedido
{
    private static $instance = null;

    public static function instance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
        add_action('admin_post_cc_create_pedido', [$this, 'handle_create']);
        add_action('admin_post_nopriv_cc_create_pedido', [$this, 'handle_create']);
        add_action('wp_ajax_cc_order_set_status', [$this, 'handle_set_status']);
    }

    /**
     * Manejar crear pedido
     */
    public function handle_create()
    {
        CC_Utils::require_login();
        CC_Utils::require_nonce('cc_create_pedido');

        $redirect = esc_url_raw($_POST['cc_redirect'] ?? home_url('/'));

        // Snapshot del carrito al momento de confirmar.
        // Si el usuario abrió el checkout y luego vació el carrito en otra
        // pestaña, aquí se captura y se bloquea el submit.
        $items = CC_Carrito::get();
        if (empty($items)) {
            wp_safe_redirect(add_query_arg('cc_error', 'empty_cart', $redirect));
            exit;
        }

        // Obtener y sanitizar datos del formulario
        $name          = sanitize_text_field($_POST['name'] ?? '');
        $phone         = sanitize_text_field($_POST['phone'] ?? '');
        $email         = sanitize_email($_POST['email'] ?? '');
        $address       = sanitize_textarea_field($_POST['address'] ?? '');
        $delivery_date = sanitize_text_field($_POST['delivery_date'] ?? '');
        $num_people    = (int) ($_POST['num_people'] ?? 1);
        $notes         = sanitize_textarea_field($_POST['notes'] ?? '');
        $lat           = sanitize_text_field($_POST['lat'] ?? '');
        $lng           = sanitize_text_field($_POST['lng'] ?? '');

        // Validaciones
        $errors = [];
        if (empty($name))                         { $errors[] = 'name'; }
        if (empty($phone))                        { $errors[] = 'phone'; }
        if (empty($email) || !is_email($email))   { $errors[] = 'email'; }
        if (empty($address))                      { $errors[] = 'address'; }
        if (empty($delivery_date))                { $errors[] = 'delivery_date'; }
        if ($num_people < 1)                      { $errors[] = 'num_people'; }

        if (!empty($errors)) {
            wp_safe_redirect(add_query_arg('cc_error', implode(',', $errors), $redirect));
            exit;
        }

        // Total = suma de line_totals. Cada línea ya trae qty * unit_price
        // calculado por CC_Carrito::get(). No se multiplica por num_people.
        $total_price = 0.0;
        foreach ($items as $line) {
            $total_price += (float) $line['line_total'];
        }

        // Crear título del pedido
        $title = sprintf('Pedido #%s - %s - %s',
            wp_date('YmdHis'),
            $name,
            wp_date('d/m/Y', strtotime($delivery_date))
        );

        // Datos del pedido (formato nuevo con items[])
        $order_data = [
            'name'          => $name,
            'phone'         => $phone,
            'email'         => $email,
            'address'       => $address,
            'delivery_date' => $delivery_date,
            'num_people'    => $num_people,
            'notes'         => $notes,
            'lat'           => $lat,
            'lng'           => $lng,
            'user_id'       => get_current_user_id(),
            'created_at'    => current_time('mysql'),
            'status'        => 'pending',
            'items'         => $items,
            'total_price'   => $total_price,
        ];

        // Crear pedido
        $pedido_id = wp_insert_post([
            'post_type'   => 'cc_pedido',
            'post_title'  => $title,
            'post_status' => 'publish',
            'post_author' => get_current_user_id(),
        ], true);

        if (is_wp_error($pedido_id)) {
            wp_safe_redirect(add_query_arg('cc_error', 'save_failed', $redirect));
            exit;
        }

        // Guardar datos del pedido
        update_post_meta($pedido_id, '_cc_order_data', $order_data);
        update_post_meta($pedido_id, '_cc_order_status', 'pending');

        // Arrancar el historial con el evento de creación
        update_post_meta($pedido_id, '_cc_order_history', [
            [
                'timestamp' => current_time('mysql'),
                'user_id'   => get_current_user_id(),
                'user_name' => wp_get_current_user()->display_name,
                'from'      => null,
                'to'        => 'pending',
            ],
        ]);

        // Vaciar carrito una vez el pedido se guardó correctamente
        CC_Carrito::clear();

        // Enviar notificaciones
        $this->send_order_notifications($pedido_id, $order_data);

        // Redirigir a la pantalla de resolución del pedido.
        // add_query_arg sobrescribe 'view' si ya estaba en $redirect.
        wp_safe_redirect(add_query_arg([
            'view'      => 'pedido-ok',
            'pedido_id' => $pedido_id,
        ], remove_query_arg(['cc_error', 'cc_success'], $redirect)));
        exit;
    }

    /**
     * Enviar notificaciones de pedido
     */
    private function send_order_notifications($pedido_id, $order_data)
    {
        $summary = $this->build_order_summary($pedido_id, $order_data);

        // Email al cliente
        $client_subject = 'Pedido Confirmado - MyCatering';
        $client_message = "Hola {$order_data['name']},\n\n" .
                          "Tu pedido ha sido recibido correctamente.\n\n" .
                          $summary . "\n\n" .
                          "Gracias por confiar en nosotros.\n\n" .
                          "Saludos,\nMyCatering";

        CC_Utils::send_email($order_data['email'], $client_subject, $client_message);

        // Email al catering
        $catering_email = get_option('cc_catering_email', get_option('admin_email'));
        $catering_subject = 'Nuevo Pedido Recibido - MyCatering';
        $catering_message = "Se ha recibido un nuevo pedido:\n\n" . $summary;

        CC_Utils::send_email($catering_email, $catering_subject, $catering_message);
    }

    /**
     * Construir resumen del pedido para el email.
     *
     * Soporta el formato nuevo (items[]) y el viejo (mode/menu_id/custom_dishes)
     * para que los pedidos anteriores al refactor sigan notificándose si se
     * reenvían manualmente.
     */
    private function build_order_summary($pedido_id, $order_data)
    {
        $summary  = "DETALLES DEL PEDIDO\n";
        $summary .= "ID: #{$pedido_id}\n";
        $summary .= str_repeat('-', 50) . "\n\n";

        $summary .= "DATOS DEL CLIENTE:\n";
        $summary .= "Nombre: {$order_data['name']}\n";
        $summary .= "Teléfono: {$order_data['phone']}\n";
        $summary .= "Email: {$order_data['email']}\n";
        $summary .= "Dirección: {$order_data['address']}\n";

        if (!empty($order_data['lat']) && !empty($order_data['lng'])) {
            $summary .= "Ubicación: {$order_data['lat']}, {$order_data['lng']}\n";
        }

        $summary .= "\nFecha de entrega: " . wp_date('d/m/Y', strtotime($order_data['delivery_date'])) . "\n";
        $summary .= "Comensales estimados: {$order_data['num_people']}\n\n";

        $summary .= "CONTENIDO DEL PEDIDO:\n";

        if (!empty($order_data['items'])) {
            // Formato nuevo: líneas del carrito con snapshot
            foreach ($order_data['items'] as $line) {
                $type_label = ($line['type'] === 'menu') ? 'Menú' : 'Plato';
                $summary .= sprintf("  - %s (%s) × %d = %s\n",
                    $line['title'],
                    $type_label,
                    (int) $line['qty'],
                    CC_Utils::format_price($line['line_total'])
                );
            }
        } elseif (isset($order_data['mode']) && $order_data['mode'] === 'menu' && !empty($order_data['menu_id'])) {
            // Formato viejo: menú único
            $menu = get_post($order_data['menu_id']);
            $summary .= "Menú: " . ($menu ? $menu->post_title : 'N/A') . "\n";

            $dishes = CC_Utils::get_menu_dishes($order_data['menu_id']);
            foreach ($dishes as $dish) {
                $price = CC_Utils::get_dish_price($dish->ID);
                $summary .= "  - {$dish->post_title} (" . CC_Utils::format_price($price) . ")\n";
            }

            $allergens = CC_Alergenos::get_from_menu($order_data['menu_id']);
            if (!empty($allergens)) {
                $summary .= "\nAlérgenos: " . implode(', ', $allergens) . "\n";
            }
        } elseif (!empty($order_data['custom_dishes'])) {
            // Formato viejo: platos personalizados
            $summary .= "Platos personalizados:\n";
            foreach ($order_data['custom_dishes'] as $dish_id) {
                $dish = get_post($dish_id);
                if ($dish) {
                    $price = CC_Utils::get_dish_price($dish_id);
                    $summary .= "  - {$dish->post_title} (" . CC_Utils::format_price($price) . ")\n";
                }
            }
        }

        $summary .= "\nPRECIO TOTAL: " . CC_Utils::format_price($order_data['total_price']) . "\n";

        if (!empty($order_data['notes'])) {
            $summary .= "\nNOTAS:\n{$order_data['notes']}\n";
        }

        return $summary;
    }

    /**
     * Renderizar formulario de pedido (checkout).
     *
     * Muestra el resumen del carrito arriba y los campos de contacto/entrega
     * abajo. Si el carrito está vacío, invita a añadir ítems.
     */
    public static function render_form()
    {
        if (!is_user_logged_in()) {
            echo '<p class="cc-notice">Debes <a href="' . wp_login_url(get_permalink()) . '">iniciar sesión</a> para realizar un pedido.</p>';
            return;
        }

        $items = CC_Carrito::get();

        if (empty($items)) {
            ?>
            <p class="cc-notice cc-cart-empty">
                Tu carrito está vacío. Añade menús desde
                <a href="?view=menus">Menús Disponibles</a>
                o platos sueltos desde <a href="?view=platos">Platos Sueltos</a>
                antes de realizar el pedido.
            </p>
            <?php
            return;
        }

        $user        = wp_get_current_user();
        $current_url = CC_Utils::get_current_url();
        $totals      = CC_Carrito::get_totals();
        ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="cc-form cc-pedido-form">
            <?php wp_nonce_field('cc_create_pedido', 'cc_nonce'); ?>
            <input type="hidden" name="action" value="cc_create_pedido">
            <input type="hidden" name="cc_redirect" value="<?php echo esc_url($current_url); ?>">
            <input type="hidden" id="cc-lat" name="lat" value="">
            <input type="hidden" id="cc-lng" name="lng" value="">

            <h3>Resumen del pedido</h3>

            <div class="cc-pedido-summary">
                <table class="cc-table">
                    <thead>
                        <tr>
                            <th>Ítem</th>
                            <th>Cantidad</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $line) : ?>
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
                            <td><strong><?php echo CC_Utils::format_price($totals['subtotal']); ?></strong></td>
                        </tr>
                    </tfoot>
                </table>
                <p class="cc-pedido-summary-link">
                    <a href="?view=carrito">← Volver al carrito para modificar</a>
                </p>
            </div>

            <h3>Datos de contacto</h3>

            <div class="cc-form-row">
                <div class="cc-form-field">
                    <label for="name">Nombre completo *</label>
                    <input type="text" id="name" name="name"
                           value="<?php echo esc_attr($user->display_name); ?>" required>
                </div>

                <div class="cc-form-field">
                    <label for="phone">Teléfono *</label>
                    <input type="tel" id="phone" name="phone"
                           value="<?php echo esc_attr(get_user_meta($user->ID, 'cc_telefono', true)); ?>" required>
                </div>
            </div>

            <div class="cc-form-row">
                <div class="cc-form-field">
                    <label for="email">Email *</label>
                    <input type="email" id="email" name="email"
                           value="<?php echo esc_attr($user->user_email); ?>" required>
                </div>

                <div class="cc-form-field">
                    <label for="num_people">Comensales estimados *</label>
                    <input type="number" id="num_people" name="num_people" min="1" value="1" required>
                    <small>Informativo, para que el catering dimensione el servicio. No multiplica el precio.</small>
                </div>
            </div>

            <h3>Entrega</h3>

            <div class="cc-form-field">
                <label for="address">Dirección de entrega *</label>
                <textarea id="address" name="address" rows="2" required></textarea>
                <button type="button" class="cc-button-small" id="cc-use-geolocation">
                    📍 Usar mi ubicación
                </button>
            </div>

            <div class="cc-form-field">
                <label for="delivery_date">Fecha de entrega *</label>
                <input type="date" id="delivery_date" name="delivery_date"
                       min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
            </div>

            <div class="cc-form-field">
                <label for="notes">Notas adicionales</label>
                <textarea id="notes" name="notes" rows="3"
                          placeholder="Instrucciones especiales, alergias, preferencias..."></textarea>
            </div>

            <div class="cc-form-actions">
                <button type="submit" class="cc-button cc-button-primary cc-button-large">
                    Confirmar pedido
                </button>
            </div>
        </form>

        <script>
        jQuery(document).ready(function($) {
            // Geolocalización
            $('#cc-use-geolocation').on('click', function() {
                if (navigator.geolocation) {
                    navigator.geolocation.getCurrentPosition(function(position) {
                        $('#cc-lat').val(position.coords.latitude);
                        $('#cc-lng').val(position.coords.longitude);
                        alert('Ubicación capturada correctamente');
                    }, function() {
                        alert('No se pudo obtener la ubicación');
                    });
                } else {
                    alert('Tu navegador no soporta geolocalización');
                }
            });
        });
        </script>
        <?php
    }

    // ------------------------------------------------------------------
    // Cambio de estado + historial (paso 5)
    // ------------------------------------------------------------------

    /**
     * Etiquetas de estado. Fuente única de verdad para usar en UI y emails.
     *
     * @return array<string,string>
     */
    public static function status_labels()
    {
        return [
            'pending'    => 'Pendiente',
            'processing' => 'En proceso',
            'completed'  => 'Completado',
            'cancelled'  => 'Cancelado',
        ];
    }

    /**
     * Handler AJAX para cambiar el estado de un pedido.
     *
     * Permisos: solo catering. Transición a mismo estado rechazada
     * (no tiene sentido loggear "Pendiente → Pendiente").
     *
     * POST: pedido_id, new_status, nonce (cc_ajax_nonce).
     */
    public function handle_set_status()
    {
        check_ajax_referer('cc_ajax_nonce', 'nonce');

        if (!CC_Utils::is_catering()) {
            wp_send_json_error(['message' => 'No tienes permisos para cambiar el estado.'], 403);
        }

        $pedido_id  = isset($_POST['pedido_id']) ? (int) $_POST['pedido_id'] : 0;
        $new_status = isset($_POST['new_status']) ? sanitize_key($_POST['new_status']) : '';

        $labels = self::status_labels();
        if (!isset($labels[$new_status])) {
            wp_send_json_error(['message' => 'Estado inválido.'], 400);
        }

        $pedido = get_post($pedido_id);
        if (!$pedido || $pedido->post_type !== 'cc_pedido') {
            wp_send_json_error(['message' => 'Pedido no encontrado.'], 404);
        }

        $current_status = get_post_meta($pedido_id, '_cc_order_status', true) ?: 'pending';
        if ($current_status === $new_status) {
            wp_send_json_error(['message' => 'El pedido ya está en ese estado.'], 400);
        }

        // Añadir entrada al historial
        $history = get_post_meta($pedido_id, '_cc_order_history', true);
        if (!is_array($history)) {
            $history = [];
        }

        $user  = wp_get_current_user();
        $entry = [
            'timestamp' => current_time('mysql'),
            'user_id'   => $user->ID,
            'user_name' => $user->display_name,
            'from'      => $current_status,
            'to'        => $new_status,
        ];
        $history[] = $entry;

        update_post_meta($pedido_id, '_cc_order_status', $new_status);
        update_post_meta($pedido_id, '_cc_order_history', $history);

        // Notificar al cliente solo en transiciones relevantes (respuesta 2C).
        if (in_array($new_status, ['completed', 'cancelled'], true)) {
            $order_data = get_post_meta($pedido_id, '_cc_order_data', true);
            if (is_array($order_data)) {
                $this->send_status_notification($pedido_id, $order_data, $new_status);
            }
        }

        wp_send_json_success([
            'status'             => $new_status,
            'status_label'       => $labels[$new_status],
            'history_entry_html' => self::render_history_entry($entry),
        ]);
    }

    /**
     * Email al cliente cuando su pedido pasa a 'completed' o 'cancelled'.
     * Deliberadamente breve: el cliente ya recibió el resumen completo al
     * confirmar el pedido. Aquí solo notificamos el cambio.
     */
    private function send_status_notification($pedido_id, $order_data, $new_status)
    {
        $name  = $order_data['name'] ?? '';
        $email = $order_data['email'] ?? '';
        if (!$email) {
            return;
        }

        if ($new_status === 'completed') {
            $subject = "Pedido #{$pedido_id} completado - MyCatering";
            $message = "Hola {$name},\n\n" .
                       "Tu pedido #{$pedido_id} ha sido completado.\n\n" .
                       "Gracias por confiar en nosotros.\n\n" .
                       "Saludos,\nMyCatering";
        } else { // cancelled
            $subject = "Pedido #{$pedido_id} cancelado - MyCatering";
            $message = "Hola {$name},\n\n" .
                       "Tu pedido #{$pedido_id} ha sido cancelado.\n\n" .
                       "Si tienes cualquier duda, ponte en contacto con nosotros.\n\n" .
                       "Saludos,\nMyCatering";
        }

        CC_Utils::send_email($email, $subject, $message);
    }

    /**
     * Render de una entrada del historial. Se usa desde la plantilla del
     * panel catering (al pintar toda la línea de tiempo) y desde el handler
     * AJAX (para devolver el HTML de la nueva entrada y que el JS la inserte
     * sin recargar).
     *
     * @param array $event  Array con timestamp, user_name, from, to.
     * @return string HTML sanitizado.
     */
    public static function render_history_entry($event)
    {
        $labels   = self::status_labels();
        $when     = !empty($event['timestamp']) ? wp_date('d/m/Y H:i', strtotime($event['timestamp'])) : '';
        $who      = !empty($event['user_name']) ? $event['user_name'] : 'Sistema';
        $from_raw = $event['from'] ?? null;
        $to_raw   = $event['to'] ?? '';

        ob_start();
        ?>
        <li class="cc-history-event">
            <span class="cc-history-date"><?php echo esc_html($when); ?></span>
            <span class="cc-history-user"><?php echo esc_html($who); ?></span>
            <span class="cc-history-transition">
                <?php if ($from_raw === null) : ?>
                    <em>Pedido creado</em>
                    <?php if (isset($labels[$to_raw])) : ?>
                        <span class="cc-status-badge cc-status-<?php echo esc_attr($to_raw); ?>">
                            <?php echo esc_html($labels[$to_raw]); ?>
                        </span>
                    <?php endif; ?>
                <?php else : ?>
                    <?php if (isset($labels[$from_raw])) : ?>
                        <span class="cc-status-badge cc-status-<?php echo esc_attr($from_raw); ?>">
                            <?php echo esc_html($labels[$from_raw]); ?>
                        </span>
                    <?php endif; ?>
                    <span class="cc-history-arrow">→</span>
                    <?php if (isset($labels[$to_raw])) : ?>
                        <span class="cc-status-badge cc-status-<?php echo esc_attr($to_raw); ?>">
                            <?php echo esc_html($labels[$to_raw]); ?>
                        </span>
                    <?php endif; ?>
                <?php endif; ?>
            </span>
        </li>
        <?php
        return ob_get_clean();
    }
}
