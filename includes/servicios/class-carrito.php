<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Servicio de carrito de la compra.
 *
 * Almacena los ítems del carrito del usuario actual en user_meta,
 * con una línea por combinación (type, id). La qty se suma al añadir
 * el mismo ítem varias veces.
 *
 * Formato almacenado (user_meta '_cc_cart'):
 *   [
 *     'menu_12' => ['type' => 'menu',  'id' => 12, 'qty' => 3],
 *     'plato_7' => ['type' => 'plato', 'id' => 7,  'qty' => 5],
 *   ]
 *
 * El precio NO se guarda en el carrito: se consulta al vuelo desde
 * CC_Utils. El snapshot de precio y título solo ocurrirá al confirmar
 * el pedido (paso 4 del plan), para que el historial no se rompa si
 * luego se borra un plato o cambia el precio.
 */
class CC_Carrito
{
    const META_KEY   = '_cc_cart';
    const TYPE_MENU  = 'menu';
    const TYPE_PLATO = 'plato';

    /**
     * Devuelve los ítems del carrito enriquecidos con título y precio actual.
     * Las líneas cuyo post ya no exista o no sea visible para el usuario
     * se descartan (y se limpian del almacenamiento de forma silenciosa).
     *
     * @return array Lista de arrays con keys:
     *               key, type, id, qty, title, unit_price, line_total.
     */
    public static function get()
    {
        $raw = self::get_raw();
        if (empty($raw)) {
            return [];
        }

        $out     = [];
        $changed = false;

        foreach ($raw as $key => $line) {
            $type = isset($line['type']) ? $line['type'] : '';
            $id   = isset($line['id']) ? (int) $line['id'] : 0;
            $qty  = isset($line['qty']) ? max(1, (int) $line['qty']) : 1;

            if (!self::is_visible($type, $id)) {
                // Limpiar silenciosamente ítems que ya no son válidos
                $changed = true;
                continue;
            }

            $post = get_post($id);
            $unit = ($type === self::TYPE_MENU)
                ? CC_Utils::calculate_menu_price($id)
                : CC_Utils::get_dish_price($id);

            $out[] = [
                'key'        => $key,
                'type'       => $type,
                'id'         => $id,
                'qty'        => $qty,
                'title'      => $post->post_title,
                'unit_price' => (float) $unit,
                'line_total' => (float) $unit * $qty,
            ];
        }

        if ($changed) {
            // Reconstruir el raw con las keys que sobrevivieron
            $new_raw = [];
            foreach ($out as $line) {
                $new_raw[$line['key']] = [
                    'type' => $line['type'],
                    'id'   => $line['id'],
                    'qty'  => $line['qty'],
                ];
            }
            self::set_raw($new_raw);
        }

        return $out;
    }

    /**
     * Añadir qty al ítem. Si ya existe la línea, suma; si no, la crea.
     *
     * @param string $type 'menu' o 'plato'.
     * @param int    $id   ID del post.
     * @param int    $qty  Cantidad a añadir (se fuerza a >= 1).
     * @return bool true si se añadió, false si la validación falló.
     */
    public static function add($type, $id, $qty = 1)
    {
        if (!is_user_logged_in()) {
            return false;
        }

        $type = self::normalize_type($type);
        $id   = (int) $id;
        $qty  = max(1, (int) $qty);

        if (!$type || !$id || !self::is_visible($type, $id)) {
            return false;
        }

        $raw = self::get_raw();
        $key = self::make_key($type, $id);

        if (isset($raw[$key])) {
            $raw[$key]['qty'] = (int) $raw[$key]['qty'] + $qty;
        } else {
            $raw[$key] = ['type' => $type, 'id' => $id, 'qty' => $qty];
        }

        self::set_raw($raw);
        return true;
    }

    /**
     * Fijar la cantidad exacta de una línea. Si qty <= 0, elimina la línea.
     *
     * @return bool true si la operación se aplicó (incluida la eliminación).
     */
    public static function update_qty($type, $id, $qty)
    {
        if (!is_user_logged_in()) {
            return false;
        }

        $type = self::normalize_type($type);
        $id   = (int) $id;

        if (!$type || !$id) {
            return false;
        }

        $raw = self::get_raw();
        $key = self::make_key($type, $id);

        if (!isset($raw[$key])) {
            return false;
        }

        $qty = (int) $qty;
        if ($qty <= 0) {
            unset($raw[$key]);
        } else {
            $raw[$key]['qty'] = $qty;
        }

        self::set_raw($raw);
        return true;
    }

    /**
     * Eliminar una línea del carrito.
     *
     * @return bool true si existía y se eliminó.
     */
    public static function remove($type, $id)
    {
        return self::update_qty($type, $id, 0);
    }

    /**
     * Vaciar el carrito del usuario actual.
     */
    public static function clear()
    {
        if (!is_user_logged_in()) {
            return;
        }
        delete_user_meta(get_current_user_id(), self::META_KEY);
    }

    /**
     * Totales del carrito.
     *
     * @return array ['subtotal' => float, 'item_count' => int]
     *   - subtotal:   suma de qty * unit_price de todas las líneas válidas.
     *   - item_count: suma de qty (total de unidades, útil para badge).
     */
    public static function get_totals()
    {
        $items = self::get();

        $subtotal   = 0.0;
        $item_count = 0;

        foreach ($items as $line) {
            $subtotal   += $line['line_total'];
            $item_count += $line['qty'];
        }

        return [
            'subtotal'   => $subtotal,
            'item_count' => $item_count,
        ];
    }

    // ------------------------------------------------------------------
    // Helpers internos
    // ------------------------------------------------------------------

    /**
     * Datos crudos (type, id, qty) indexados por key. Sin enriquecer.
     */
    private static function get_raw()
    {
        if (!is_user_logged_in()) {
            return [];
        }
        $raw = get_user_meta(get_current_user_id(), self::META_KEY, true);
        return is_array($raw) ? $raw : [];
    }

    /**
     * Persistir el carrito. Si queda vacío, borra el meta.
     */
    private static function set_raw($raw)
    {
        if (!is_user_logged_in()) {
            return;
        }
        if (empty($raw)) {
            delete_user_meta(get_current_user_id(), self::META_KEY);
            return;
        }
        update_user_meta(get_current_user_id(), self::META_KEY, $raw);
    }

    /**
     * Clave estable para una línea del carrito.
     */
    private static function make_key($type, $id)
    {
        return $type . '_' . (int) $id;
    }

    /**
     * Normaliza y valida el tipo.
     *
     * @return string|false Tipo válido o false.
     */
    private static function normalize_type($type)
    {
        $type = is_string($type) ? strtolower($type) : '';
        if ($type === self::TYPE_MENU || $type === self::TYPE_PLATO) {
            return $type;
        }
        return false;
    }

    /**
     * ¿El post es visible/seleccionable por el usuario actual?
     *   - Platos: publicados.
     *   - Menús: publicados (todos), o privados del propio usuario.
     *
     * Coherente con CC_Utils::get_visible_menus_for_current_user().
     */
    private static function is_visible($type, $id)
    {
        $post = get_post($id);
        if (!$post) {
            return false;
        }

        if ($type === self::TYPE_PLATO) {
            return $post->post_type === 'cc_plato'
                && $post->post_status === 'publish';
        }

        if ($type === self::TYPE_MENU) {
            if ($post->post_type !== 'cc_menu') {
                return false;
            }
            if ($post->post_status === 'publish') {
                return true;
            }
            if ($post->post_status === 'private') {
                return (int) $post->post_author === get_current_user_id();
            }
        }

        return false;
    }
}
