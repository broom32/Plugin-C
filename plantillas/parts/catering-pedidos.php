<?php
/**
 * Sub-plantilla: Gestión de Pedidos (Catering)
 *
 * Filtros soportados (todos vía query params, stackeables):
 *   - status        : pending | processing | completed | cancelled
 *   - delivery_from : YYYY-MM-DD (inclusive)
 *   - delivery_to   : YYYY-MM-DD (inclusive)
 *   - q             : texto libre. Busca en ID, nombre, email y títulos de ítems.
 *
 * Estado y fecha de pedido se aplican en la query SQL.
 * Fecha de entrega y búsqueda se aplican en PHP porque delivery_date
 * e items viven dentro de _cc_order_data (array serializado).
 */
if (!defined('ABSPATH')) {
    exit;
}

// --- Lectura y sanitización de filtros ---------------------------------
$filter_status        = isset($_GET['status']) ? sanitize_key($_GET['status']) : '';
$filter_delivery_from = isset($_GET['delivery_from']) ? sanitize_text_field($_GET['delivery_from']) : '';
$filter_delivery_to   = isset($_GET['delivery_to']) ? sanitize_text_field($_GET['delivery_to']) : '';
$filter_q             = isset($_GET['q']) ? sanitize_text_field($_GET['q']) : '';

$status_labels = CC_Form_Pedido::status_labels();

// Solo aceptar status conocidos; cualquier otra cosa = sin filtro.
if ($filter_status && !isset($status_labels[$filter_status])) {
    $filter_status = '';
}

// Validación básica de fechas: YYYY-MM-DD o se ignora.
$date_re = '/^\d{4}-\d{2}-\d{2}$/';
if ($filter_delivery_from && !preg_match($date_re, $filter_delivery_from)) {
    $filter_delivery_from = '';
}
if ($filter_delivery_to && !preg_match($date_re, $filter_delivery_to)) {
    $filter_delivery_to = '';
}

// --- Query de base + filtros SQL ---------------------------------------
$query_args = [
    'post_type'      => 'cc_pedido',
    'posts_per_page' => -1,
    'orderby'        => 'date',
    'order'          => 'DESC',
];

if ($filter_status) {
    $query_args['meta_query'] = [[
        'key'   => '_cc_order_status',
        'value' => $filter_status,
    ]];
}

$pedidos_all = get_posts($query_args);

// --- Filtros en PHP (fecha entrega + búsqueda) -------------------------
$pedidos = [];
$q_lower = $filter_q !== '' ? mb_strtolower($filter_q) : '';

foreach ($pedidos_all as $pedido) {
    $order_data = get_post_meta($pedido->ID, '_cc_order_data', true);
    if (!is_array($order_data)) {
        $order_data = [];
    }

    // Filtro fecha entrega
    if ($filter_delivery_from || $filter_delivery_to) {
        $dd = $order_data['delivery_date'] ?? '';
        if (!$dd) {
            continue; // sin fecha → no puede cumplir rango
        }
        if ($filter_delivery_from && $dd < $filter_delivery_from) {
            continue;
        }
        if ($filter_delivery_to && $dd > $filter_delivery_to) {
            continue;
        }
    }

    // Filtro búsqueda
    if ($q_lower !== '') {
        $haystack = (string) $pedido->ID;
        $haystack .= ' ' . ($order_data['name'] ?? '');
        $haystack .= ' ' . ($order_data['email'] ?? '');
        if (!empty($order_data['items']) && is_array($order_data['items'])) {
            foreach ($order_data['items'] as $line) {
                $haystack .= ' ' . ($line['title'] ?? '');
            }
        }
        if (mb_strpos(mb_strtolower($haystack), $q_lower) === false) {
            continue;
        }
    }

    $pedidos[] = $pedido;
}

$total_all      = count($pedidos_all);
$total_filtered = count($pedidos);
$has_filters    = $filter_status || $filter_delivery_from || $filter_delivery_to || $filter_q !== '';
?>

<div class="cc-pedidos-catering">

    <!-- Stats rápidas -->
    <?php
    $all_pedidos_count = count(get_posts(['post_type'=>'cc_pedido','posts_per_page'=>-1,'fields'=>'ids']));
    $pending_count     = count(get_posts(['post_type'=>'cc_pedido','posts_per_page'=>-1,'fields'=>'ids','meta_query'=>[['key'=>'_cc_order_status','value'=>'pending']]]));
    $completed_count   = count(get_posts(['post_type'=>'cc_pedido','posts_per_page'=>-1,'fields'=>'ids','meta_query'=>[['key'=>'_cc_order_status','value'=>'completed']]]));
    ?>
    <div class="cc-stats-row">
        <div class="cc-stat-card">
            <div class="cc-stat-label">Total pedidos</div>
            <div class="cc-stat-value"><?php echo $all_pedidos_count; ?></div>
            <div class="cc-stat-meta">Histórico</div>
        </div>
        <div class="cc-stat-card">
            <div class="cc-stat-label">Pendientes</div>
            <div class="cc-stat-value"><?php echo $pending_count; ?></div>
            <div class="cc-stat-meta">Por gestionar</div>
        </div>
        <div class="cc-stat-card">
            <div class="cc-stat-label">Completados</div>
            <div class="cc-stat-value"><?php echo $completed_count; ?></div>
            <div class="cc-stat-meta">Entregados</div>
        </div>
    </div>

    <div class="cc-section-header">
        <h3>Pedidos Recibidos</h3>
        <?php if ($has_filters) : ?>
            <span class="cc-filters-count">
                Mostrando <strong><?php echo (int) $total_filtered; ?></strong> de <?php echo (int) $total_all; ?>
            </span>
        <?php else : ?>
            <span class="cc-filters-count">
                <?php echo (int) $total_all; ?> pedidos
            </span>
        <?php endif; ?>
    </div>

    <form method="get" class="cc-pedidos-filters">
        <input type="hidden" name="view" value="pedidos">

        <div class="cc-filter-field">
            <label for="cc-filter-status">Estado</label>
            <select id="cc-filter-status" name="status">
                <option value="">Todos</option>
                <?php foreach ($status_labels as $value => $label) : ?>
                    <option value="<?php echo esc_attr($value); ?>" <?php selected($filter_status, $value); ?>>
                        <?php echo esc_html($label); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="cc-filter-field">
            <label for="cc-filter-delivery-from">Entrega desde</label>
            <input type="date" id="cc-filter-delivery-from" name="delivery_from"
                   value="<?php echo esc_attr($filter_delivery_from); ?>">
        </div>

        <div class="cc-filter-field">
            <label for="cc-filter-delivery-to">Entrega hasta</label>
            <input type="date" id="cc-filter-delivery-to" name="delivery_to"
                   value="<?php echo esc_attr($filter_delivery_to); ?>">
        </div>

        <div class="cc-filter-field cc-filter-field-search">
            <label for="cc-filter-q">Buscar</label>
            <input type="search" id="cc-filter-q" name="q"
                   value="<?php echo esc_attr($filter_q); ?>"
                   placeholder="ID, nombre, email o ítem...">
        </div>

        <div class="cc-filter-actions">
            <button type="submit" class="cc-button cc-button-primary">Aplicar</button>
            <?php if ($has_filters) : ?>
                <a href="?view=pedidos" class="cc-button cc-button-secondary">Limpiar</a>
            <?php endif; ?>
        </div>
    </form>

    <!-- Exportar -->
    <div style="display:flex;gap:8px;margin-bottom:16px;justify-content:flex-end">
        <?php
        $export_base = add_query_arg([
            'view'          => 'pedidos',
            'export'        => 'excel',
            'status'        => $filter_status,
            'delivery_from' => $filter_delivery_from,
            'delivery_to'   => $filter_delivery_to,
            'q'             => $filter_q,
        ], CC_Utils::get_current_url());
        ?>
        <a href="<?php echo esc_url(str_replace('export=excel', 'export=excel', $export_base)); ?>"
           class="cc-button cc-button-secondary cc-button-small">
            📊 Exportar Excel
        </a>
        <a href="<?php echo esc_url(str_replace('export=excel', 'export=pdf', $export_base)); ?>"
           class="cc-button cc-button-secondary cc-button-small">
            📄 Exportar PDF
        </a>
    </div>

    <?php if (empty($pedidos_all)) : ?>
        <p class="cc-notice">No se han recibido pedidos todavía.</p>
    <?php elseif (empty($pedidos)) : ?>
        <p class="cc-notice">Ningún pedido coincide con los filtros. <a href="?view=pedidos">Limpiar filtros</a>.</p>
    <?php else : ?>
        <div class="cc-table-container">
            <table class="cc-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Cliente</th>
                        <th>Fecha Pedido</th>
                        <th>Fecha Entrega</th>
                        <th>Personas</th>
                        <th>Total</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pedidos as $pedido) : ?>
                        <?php
                        $order_data = get_post_meta($pedido->ID, '_cc_order_data', true);
                        $status = get_post_meta($pedido->ID, '_cc_order_status', true) ?: 'pending';
                        ?>
                        <tr>
                            <td><strong>#<?php echo $pedido->ID; ?></strong></td>
                            <td><?php echo esc_html($order_data['name'] ?? 'N/A'); ?></td>
                            <td><?php echo get_the_date('d/m/Y H:i', $pedido); ?></td>
                            <td>
                                <?php
                                echo isset($order_data['delivery_date']) 
                                    ? esc_html(wp_date('d/m/Y', strtotime($order_data['delivery_date']))) 
                                    : 'N/A';
                                ?>
                            </td>
                            <td><?php echo esc_html($order_data['num_people'] ?? 'N/A'); ?></td>
                            <td>
                                <strong>
                                    <?php 
                                    echo isset($order_data['total_price']) 
                                        ? CC_Utils::format_price($order_data['total_price']) 
                                        : 'N/A';
                                    ?>
                                </strong>
                            </td>
                            <td>
                                <?php $labels = CC_Form_Pedido::status_labels(); ?>
                                <span class="cc-status-badge cc-order-status-badge cc-status-<?php echo esc_attr($status); ?>"
                                      data-pedido-id="<?php echo (int) $pedido->ID; ?>">
                                    <?php echo esc_html($labels[$status] ?? $status); ?>
                                </span>
                            </td>
                            <td>
                                <button type="button" class="cc-button-small cc-pedido-toggle-details" data-pedido-id="<?php echo $pedido->ID; ?>">
                                    Ver Detalles
                                </button>
                            </td>
                        </tr>
                        
                        <!-- Detalles del pedido (ocultos por defecto) -->
                        <tr class="cc-pedido-details-row" id="details-<?php echo $pedido->ID; ?>" style="display: none;">
                            <td colspan="8">
                                <div class="cc-pedido-full-details">
                                    <h4>Detalles del Pedido #<?php echo $pedido->ID; ?></h4>
                                    
                                    <div class="cc-details-grid">
                                        <div class="cc-detail-section">
                                            <h5>Datos del Cliente</h5>
                                            <p><strong>Nombre:</strong> <?php echo esc_html($order_data['name'] ?? ''); ?></p>
                                            <p><strong>Teléfono:</strong> <?php echo esc_html($order_data['phone'] ?? ''); ?></p>
                                            <p><strong>Email:</strong> <?php echo esc_html($order_data['email'] ?? ''); ?></p>
                                            <p><strong>Dirección:</strong> <?php echo esc_html($order_data['address'] ?? ''); ?></p>
                                            <?php if (!empty($order_data['lat']) && !empty($order_data['lng'])) : ?>
                                                <p><strong>Ubicación:</strong> 
                                                    <a href="https://www.google.com/maps?q=<?php echo $order_data['lat']; ?>,<?php echo $order_data['lng']; ?>" target="_blank">
                                                        Ver en mapa
                                                    </a>
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="cc-detail-section">
                                            <h5>Contenido del Pedido</h5>
                                            <?php if (!empty($order_data['items'])) : ?>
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
                                                    $dishes = CC_Utils::get_menu_dishes($menu->ID);
                                                ?>
                                                    <p><strong>Menú:</strong> <?php echo esc_html($menu->post_title); ?></p>
                                                    <ul>
                                                        <?php foreach ($dishes as $dish) : ?>
                                                            <li><?php echo esc_html($dish->post_title); ?></li>
                                                        <?php endforeach; ?>
                                                    </ul>
                                                <?php endif; ?>
                                            <?php elseif (isset($order_data['custom_dishes'])) : ?>
                                                <p><strong>Platos Personalizados:</strong></p>
                                                <ul>
                                                    <?php foreach ($order_data['custom_dishes'] as $dish_id) : ?>
                                                        <?php $dish = get_post($dish_id); ?>
                                                        <li><?php echo $dish ? esc_html($dish->post_title) : 'N/A'; ?></li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php endif; ?>

                                            <?php if (!empty($order_data['notes'])) : ?>
                                                <p><strong>Notas:</strong><br><?php echo nl2br(esc_html($order_data['notes'])); ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="cc-pedido-status-control" data-pedido-id="<?php echo (int) $pedido->ID; ?>">
                                        <h5>Cambiar estado</h5>
                                        <div class="cc-status-form">
                                            <select class="cc-status-select">
                                                <?php foreach ($labels as $value => $label) : ?>
                                                    <option value="<?php echo esc_attr($value); ?>"
                                                        <?php selected($status, $value); ?>>
                                                        <?php echo esc_html($label); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="button" class="cc-button cc-button-small cc-button-primary cc-order-set-status">
                                                Actualizar
                                            </button>
                                            <span class="cc-status-feedback" aria-live="polite"></span>
                                        </div>
                                    </div>

                                    <div class="cc-pedido-history">
                                        <h5>Historial</h5>
                                        <?php
                                        $history = get_post_meta($pedido->ID, '_cc_order_history', true);
                                        if (!is_array($history) || empty($history)) :
                                        ?>
                                            <p class="cc-text-muted">Sin cambios registrados.</p>
                                        <?php else : ?>
                                            <ul class="cc-history-timeline">
                                                <?php
                                                // Más reciente primero
                                                foreach (array_reverse($history) as $event) {
                                                    echo CC_Form_Pedido::render_history_entry($event);
                                                }
                                                ?>
                                            </ul>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
