<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Clase para gestión de alérgenos
 */
class CC_Alergenos
{
    /**
     * Obtener alérgenos de una lista de ingredientes
     * 
     * @param array $ingredient_ids IDs de ingredientes
     * @return array Array de nombres de alérgenos
     */
    public static function get_from_ingredients($ingredient_ids)
    {
        if (empty($ingredient_ids) || !is_array($ingredient_ids)) {
            return [];
        }

        $allergens = [];

        foreach ($ingredient_ids as $ing_id) {
            $ing_id = (int) $ing_id;
            if (!$ing_id) {
                continue;
            }

            // Obtener términos de alérgenos del ingrediente
            $terms = get_the_terms($ing_id, 'cc_alergeno');
            
            if ($terms && !is_wp_error($terms)) {
                foreach ($terms as $term) {
                    $allergens[$term->term_id] = $term->name;
                }
            }
        }

        // Ordenar alfabéticamente
        asort($allergens);
        
        return array_values($allergens);
    }

    /**
     * Obtener alérgenos de un plato
     * 
     * @param int $dish_id ID del plato
     * @return array Array de nombres de alérgenos
     */
    public static function get_from_dish($dish_id)
    {
        $dish_id = (int) $dish_id;
        if (!$dish_id) {
            return [];
        }

        // Primero intentar obtener del caché
        $cached = get_post_meta($dish_id, '_cc_allergens', true);
        if ($cached && is_array($cached)) {
            return $cached;
        }

        // Si no hay caché, calcular
        $ingredients = get_post_meta($dish_id, '_cc_ingredients', true);
        if (!$ingredients || !is_array($ingredients)) {
            return [];
        }

        return self::get_from_ingredients($ingredients);
    }

    /**
     * Obtener alérgenos de un menú
     * 
     * @param int $menu_id ID del menú
     * @return array Array de nombres de alérgenos únicos
     */
    public static function get_from_menu($menu_id)
    {
        $menu_id = (int) $menu_id;
        if (!$menu_id) {
            return [];
        }

        $dishes = get_post_meta($menu_id, '_cc_dishes', true);
        if (!$dishes || !is_array($dishes)) {
            return [];
        }

        $all_allergens = [];

        foreach ($dishes as $dish_id) {
            $dish_allergens = self::get_from_dish($dish_id);
            foreach ($dish_allergens as $allergen) {
                $all_allergens[$allergen] = true;
            }
        }

        $result = array_keys($all_allergens);
        sort($result);
        
        return $result;
    }

    /**
     * Actualizar caché de alérgenos de un plato
     * 
     * @param int $dish_id ID del plato
     * @param array $ingredient_ids IDs de ingredientes
     */
    public static function update_dish_cache($dish_id, $ingredient_ids)
    {
        $allergens = self::get_from_ingredients($ingredient_ids);
        update_post_meta($dish_id, '_cc_allergens', $allergens);
    }

    /**
     * Obtener todos los alérgenos disponibles
     * 
     * @return array Array de términos de alérgenos
     */
    public static function get_all()
    {
        $terms = get_terms([
            'taxonomy' => 'cc_alergeno',
            'hide_empty' => false,
            'orderby' => 'name',
            'order' => 'ASC',
        ]);

        if (is_wp_error($terms)) {
            return [];
        }

        return $terms;
    }

    /**
     * Renderizar badges de alérgenos
     * 
     * @param array $allergens Array de nombres de alérgenos
     * @return string HTML de los badges
     */
    public static function render_badges($allergens)
    {
        if (empty($allergens)) {
            return '<span class="cc-no-allergens">Sin alérgenos declarados</span>';
        }

        $html = '<div class="cc-allergens">';
        foreach ($allergens as $allergen) {
            $html .= '<span class="cc-allergen-badge">' . esc_html($allergen) . '</span>';
        }
        $html .= '</div>';

        return $html;
    }
}
