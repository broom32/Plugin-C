<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Clase para la administración del plugin en WordPress + exportaciones
 */
class CC_Admin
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
        add_action('admin_menu',  [$this, 'add_settings_page']);
        add_action('admin_init',  [$this, 'register_settings']);
        // Escuchar exports desde el dashboard catering (GET en wp-admin/admin-post.php)
        add_action('admin_post_cc_export_pedidos',        [$this, 'handle_export']);
        add_action('admin_post_nopriv_cc_export_pedidos', [$this, 'handle_export']);
        // También escuchar el export disparado desde el dashboard frontend via ?export=
        add_action('template_redirect', [$this, 'maybe_export_frontend']);
    }

    /* ------------------------------------------------------------------ */
    /* AJUSTES                                                              */
    /* ------------------------------------------------------------------ */

    public function add_settings_page()
    {
        add_options_page(
            'MyCatering',
            'MyCatering',
            'manage_options',
            'cc-settings',
            [$this, 'render_settings_page']
        );
    }

    public function register_settings()
    {
        register_setting('cc_settings', 'cc_catering_email');
        register_setting('cc_settings', 'cc_enable_geolocation');
        register_setting('cc_settings', 'cc_min_order_amount');
        register_setting('cc_settings', 'cc_page_cliente');
        register_setting('cc_settings', 'cc_page_catering');
    }

    public function render_settings_page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        if (isset($_POST['cc_settings_nonce']) && wp_verify_nonce($_POST['cc_settings_nonce'], 'cc_save_settings')) {
            $email      = sanitize_email($_POST['cc_catering_email'] ?? '');
            $enable_geo = isset($_POST['cc_enable_geolocation']) ? 1 : 0;
            $min_amount = (float) ($_POST['cc_min_order_amount'] ?? 0);
            $page_cli   = (int) ($_POST['cc_page_cliente'] ?? 0);
            $page_cat   = (int) ($_POST['cc_page_catering'] ?? 0);

            if ($email) update_option('cc_catering_email', $email);
            update_option('cc_enable_geolocation', $enable_geo);
            update_option('cc_min_order_amount', $min_amount);
            if ($page_cli)  update_option('cc_page_cliente', $page_cli);
            if ($page_cat)  update_option('cc_page_catering', $page_cat);

            echo '<div class="notice notice-success"><p>Ajustes guardados correctamente.</p></div>';
        }

        $email      = get_option('cc_catering_email', get_option('admin_email'));
        $enable_geo = get_option('cc_enable_geolocation', 1);
        $min_amount = get_option('cc_min_order_amount', 0);
        $page_cli   = get_option('cc_page_cliente', 0);
        $page_cat   = get_option('cc_page_catering', 0);

        $pages = get_pages(['post_status' => 'publish']);
        ?>
        <div class="wrap">
            <h1>MyCatering — Configuración</h1>

            <form method="post">
                <?php wp_nonce_field('cc_save_settings', 'cc_settings_nonce'); ?>

                <h2 class="title">General</h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th><label for="cc_catering_email">Email del Catering</label></th>
                        <td>
                            <input type="email" id="cc_catering_email" name="cc_catering_email"
                                   value="<?php echo esc_attr($email); ?>" class="regular-text">
                            <p class="description">Email donde se recibirán las notificaciones de pedidos.</p>
                        </td>
                    </tr>
                    <tr>
                        <th>Geolocalización</th>
                        <td>
                            <label>
                                <input type="checkbox" name="cc_enable_geolocation" value="1"
                                       <?php checked($enable_geo, 1); ?>>
                                Permitir geolocalización en pedidos
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="cc_min_order_amount">Pedido mínimo (€)</label></th>
                        <td>
                            <input type="number" id="cc_min_order_amount" name="cc_min_order_amount"
                                   step="0.01" min="0"
                                   value="<?php echo esc_attr($min_amount); ?>" class="small-text"> €
                            <p class="description">0 = sin mínimo.</p>
                        </td>
                    </tr>
                </table>

                <h2 class="title">Páginas del Plugin</h2>
                <p>Asigna las páginas donde están los shortcodes para que los redirects funcionen correctamente.</p>
                <table class="form-table" role="presentation">
                    <tr>
                        <th><label for="cc_page_cliente">Dashboard cliente</label></th>
                        <td>
                            <select id="cc_page_cliente" name="cc_page_cliente">
                                <option value="0">— Sin asignar —</option>
                                <?php foreach ($pages as $p) : ?>
                                    <option value="<?php echo $p->ID; ?>" <?php selected($page_cli, $p->ID); ?>>
                                        <?php echo esc_html($p->post_title); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description">Página con <code>[cc_client_dashboard]</code></p>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="cc_page_catering">Dashboard catering</label></th>
                        <td>
                            <select id="cc_page_catering" name="cc_page_catering">
                                <option value="0">— Sin asignar —</option>
                                <?php foreach ($pages as $p) : ?>
                                    <option value="<?php echo $p->ID; ?>" <?php selected($page_cat, $p->ID); ?>>
                                        <?php echo esc_html($p->post_title); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description">Página con <code>[cc_catering_dashboard]</code></p>
                        </td>
                    </tr>
                </table>

                <?php submit_button('Guardar Configuración'); ?>
            </form>

            <hr>
            <h2>Shortcodes disponibles</h2>
            <table class="widefat striped">
                <tr><td><code>[cc_inicio]</code></td><td>Página de inicio con hero + login/registro + footer</td></tr>
                <tr><td><code>[cc_registro]</code></td><td>Formulario de registro independiente</td></tr>
                <tr><td><code>[cc_client_dashboard]</code></td><td>Dashboard del cliente</td></tr>
                <tr><td><code>[cc_catering_dashboard]</code></td><td>Dashboard del catering/admin</td></tr>
            </table>

            <hr>
            <h2>Estadísticas</h2>
            <?php
            $clientes_data = count_users();
            ?>
            <table class="widefat striped">
                <tr><td><strong>Ingredientes</strong></td><td><?php echo wp_count_posts('cc_ingrediente')->publish; ?></td></tr>
                <tr><td><strong>Platos</strong></td><td><?php echo wp_count_posts('cc_plato')->publish; ?></td></tr>
                <tr><td><strong>Menús</strong></td><td><?php echo wp_count_posts('cc_menu')->publish; ?></td></tr>
                <tr><td><strong>Pedidos</strong></td><td><?php echo wp_count_posts('cc_pedido')->publish; ?></td></tr>
                <tr><td><strong>Clientes registrados</strong></td><td><?php echo $clientes_data['avail_roles']['cc_cliente'] ?? 0; ?></td></tr>
            </table>
        </div>
        <?php
    }

    /* ------------------------------------------------------------------ */
    /* EXPORTACIONES                                                        */
    /* ------------------------------------------------------------------ */

    /**
     * Escuchar ?export=excel|pdf desde el dashboard frontend del catering.
     */
    public function maybe_export_frontend()
    {
        if (!isset($_GET['export']) || !isset($_GET['view'])) {
            return;
        }
        if ($_GET['view'] !== 'pedidos') {
            return;
        }
        if (!CC_Utils::is_catering()) {
            return;
        }
        $format = sanitize_key($_GET['export']);
        if (!in_array($format, ['excel', 'pdf'], true)) {
            return;
        }
        $this->do_export($format);
        exit;
    }

    /**
     * Handler via admin-post.php (alternativo)
     */
    public function handle_export()
    {
        CC_Utils::require_catering();
        CC_Utils::require_nonce('cc_export_pedidos');
        $format = sanitize_key($_GET['format'] ?? 'excel');
        $this->do_export($format);
        exit;
    }

    /**
     * Generar y descargar el archivo de exportación.
     * Excel: CSV con BOM UTF-8 (abre correctamente en Excel/LibreOffice).
     * PDF:   HTML imprimible simple con estilos inline.
     */
    private function do_export(string $format)
    {
        $status        = isset($_GET['status'])        ? sanitize_key($_GET['status'])        : '';
        $delivery_from = isset($_GET['delivery_from']) ? sanitize_text_field($_GET['delivery_from']) : '';
        $delivery_to   = isset($_GET['delivery_to'])   ? sanitize_text_field($_GET['delivery_to'])   : '';
        $q             = isset($_GET['q'])             ? sanitize_text_field($_GET['q'])             : '';

        $args = [
            'post_type'      => 'cc_pedido',
            'posts_per_page' => -1,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ];

        if ($status) {
            $args['meta_query'] = [['key' => '_cc_order_status', 'value' => $status]];
        }

        $raw_pedidos = get_posts($args);

        // Filtros PHP
        $pedidos = [];
        $q_lower = $q !== '' ? mb_strtolower($q) : '';

        foreach ($raw_pedidos as $p) {
            $od = get_post_meta($p->ID, '_cc_order_data', true);
            if (!is_array($od)) $od = [];

            if ($delivery_from || $delivery_to) {
                $dd = $od['delivery_date'] ?? '';
                if (!$dd) continue;
                if ($delivery_from && $dd < $delivery_from) continue;
                if ($delivery_to   && $dd > $delivery_to)   continue;
            }

            if ($q_lower !== '') {
                $hay = (string) $p->ID . ' ' . ($od['name'] ?? '') . ' ' . ($od['email'] ?? '');
                foreach ($od['items'] ?? [] as $line) {
                    $hay .= ' ' . ($line['title'] ?? '');
                }
                if (mb_strpos(mb_strtolower($hay), $q_lower) === false) continue;
            }

            $pedidos[] = ['post' => $p, 'data' => $od];
        }

        $labels = CC_Form_Pedido::status_labels();
        $date   = date('Y-m-d');

        if ($format === 'excel') {
            $filename = "mycatering-pedidos-{$date}.csv";
            header('Content-Type: text/csv; charset=UTF-8');
            header("Content-Disposition: attachment; filename=\"{$filename}\"");
            header('Cache-Control: no-cache, no-store, must-revalidate');

            $out = fopen('php://output', 'w');
            // BOM para Excel
            fputs($out, "\xEF\xBB\xBF");

            fputcsv($out, ['ID', 'Fecha pedido', 'Cliente', 'Email', 'Teléfono', 'Dirección', 'Fecha entrega', 'Comensales', 'Ítems', 'Total (€)', 'Estado'], ';');

            foreach ($pedidos as $row) {
                $p  = $row['post'];
                $od = $row['data'];

                $items_txt = '';
                foreach ($od['items'] ?? [] as $line) {
                    $items_txt .= sprintf('%s ×%d (%.2f€)  ', $line['title'] ?? '', $line['qty'] ?? 1, $line['line_total'] ?? 0);
                }

                fputcsv($out, [
                    '#' . $p->ID,
                    get_the_date('d/m/Y H:i', $p),
                    $od['name']          ?? '',
                    $od['email']         ?? '',
                    $od['phone']         ?? '',
                    $od['address']       ?? '',
                    !empty($od['delivery_date']) ? date('d/m/Y', strtotime($od['delivery_date'])) : '',
                    $od['num_people']    ?? '',
                    trim($items_txt),
                    number_format($od['total_price'] ?? 0, 2, ',', '.'),
                    $labels[get_post_meta($p->ID, '_cc_order_status', true)] ?? 'Pendiente',
                ], ';');
            }

            fclose($out);

        } else {
            // PDF — HTML imprimible
            $filename = "mycatering-pedidos-{$date}.pdf";
            header('Content-Type: text/html; charset=UTF-8');
            header("Content-Disposition: attachment; filename=\"{$filename}\"");
            ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>MyCatering — Pedidos <?php echo esc_html($date); ?></title>
<style>
  body { font-family: Arial, sans-serif; font-size: 11px; color: #2F3542; margin: 20px; }
  h1   { font-size: 18px; color: #2F3542; margin-bottom: 4px; }
  p.sub{ color: #555B66; margin: 0 0 16px; font-size: 10px; }
  table{ width: 100%; border-collapse: collapse; }
  th   { background: #2F3542; color: #fff; padding: 7px 8px; text-align: left; font-size: 10px; }
  td   { padding: 6px 8px; border-bottom: 1px solid #D9D9D9; vertical-align: top; }
  tr:nth-child(even) td { background: #F5F5F5; }
  .badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 9px; font-weight: bold; }
  .b-pending    { background: #fff8e1; color: #8a6200; }
  .b-processing { background: #e3f2fd; color: #1565c0; }
  .b-completed  { background: #e8f5e9; color: #2e7d32; }
  .b-cancelled  { background: #ffebee; color: #c62828; }
  @media print { body { margin: 0; } }
</style>
</head>
<body>
<h1>MyCatering — Registro de Pedidos</h1>
<p class="sub">Exportado el <?php echo date('d/m/Y H:i'); ?> · <?php echo count($pedidos); ?> pedidos</p>
<table>
  <thead>
    <tr>
      <th>ID</th><th>Fecha</th><th>Cliente</th><th>Email / Tel.</th>
      <th>Dirección</th><th>Entrega</th><th>Ítems</th><th>Total</th><th>Estado</th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($pedidos as $row) :
        $p  = $row['post'];
        $od = $row['data'];
        $st = get_post_meta($p->ID, '_cc_order_status', true) ?: 'pending';
        $items_html = '';
        foreach ($od['items'] ?? [] as $line) {
            $items_html .= esc_html($line['title'] ?? '') . ' ×' . (int)($line['qty'] ?? 1) . '<br>';
        }
    ?>
    <tr>
      <td><strong>#<?php echo $p->ID; ?></strong></td>
      <td><?php echo get_the_date('d/m/Y', $p); ?></td>
      <td><?php echo esc_html($od['name'] ?? ''); ?></td>
      <td><?php echo esc_html($od['email'] ?? ''); ?><br><small><?php echo esc_html($od['phone'] ?? ''); ?></small></td>
      <td><?php echo esc_html($od['address'] ?? ''); ?></td>
      <td><?php echo !empty($od['delivery_date']) ? date('d/m/Y', strtotime($od['delivery_date'])) : '—'; ?></td>
      <td><?php echo $items_html ?: '—'; ?></td>
      <td><strong><?php echo number_format($od['total_price'] ?? 0, 2, ',', '.'); ?>€</strong></td>
      <td><span class="badge b-<?php echo esc_attr($st); ?>"><?php echo esc_html($labels[$st] ?? $st); ?></span></td>
    </tr>
    <?php endforeach; ?>
  </tbody>
</table>
<script>window.onload=function(){window.print();}</script>
</body>
</html>
            <?php
        }
    }
}
