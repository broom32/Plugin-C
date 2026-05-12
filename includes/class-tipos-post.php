<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Clase para registrar Custom Post Types y Taxonomías
 */
class CC_Tipos_Post
{
    /**
     * Registrar todos los tipos de post y taxonomías
     */
    public static function register()
    {
        self::register_taxonomy();
        self::register_ingredientes();
        self::register_platos();
        self::register_menus();
        self::register_pedidos();
    }

    /**
     * Registrar taxonomía de alérgenos
     */
    private static function register_taxonomy()
    {
        register_taxonomy('cc_alergeno', ['cc_ingrediente'], [
            'label' => 'Alérgenos',
            'labels' => [
                'name' => 'Alérgenos',
                'singular_name' => 'Alérgeno',
                'search_items' => 'Buscar alérgenos',
                'all_items' => 'Todos los alérgenos',
                'edit_item' => 'Editar alérgeno',
                'update_item' => 'Actualizar alérgeno',
                'add_new_item' => 'Añadir nuevo alérgeno',
                'new_item_name' => 'Nuevo alérgeno',
                'menu_name' => 'Alérgenos',
            ],
            'public' => false,
            'show_ui' => true,
            'show_in_rest' => false,
            'hierarchical' => false,
            'show_admin_column' => true,
        ]);
    }

    /**
     * Registrar post type Ingredientes
     */
    private static function register_ingredientes()
    {
        register_post_type('cc_ingrediente', [
            'label' => 'Ingredientes',
            'labels' => [
                'name' => 'Ingredientes',
                'singular_name' => 'Ingrediente',
                'add_new' => 'Añadir nuevo',
                'add_new_item' => 'Añadir nuevo ingrediente',
                'edit_item' => 'Editar ingrediente',
                'new_item' => 'Nuevo ingrediente',
                'view_item' => 'Ver ingrediente',
                'search_items' => 'Buscar ingredientes',
                'not_found' => 'No se encontraron ingredientes',
                'not_found_in_trash' => 'No se encontraron ingredientes en la papelera',
            ],
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => true,
            'menu_icon' => 'dashicons-carrot',
            'supports' => ['title'],
            'capability_type' => ['cc_ingrediente', 'cc_ingredientes'],
            'map_meta_cap' => true,
        ]);
    }

    /**
     * Registrar post type Platos
     */
    private static function register_platos()
    {
        register_post_type('cc_plato', [
            'label' => 'Platos',
            'labels' => [
                'name' => 'Platos',
                'singular_name' => 'Plato',
                'add_new' => 'Añadir nuevo',
                'add_new_item' => 'Añadir nuevo plato',
                'edit_item' => 'Editar plato',
                'new_item' => 'Nuevo plato',
                'view_item' => 'Ver plato',
                'search_items' => 'Buscar platos',
                'not_found' => 'No se encontraron platos',
                'not_found_in_trash' => 'No se encontraron platos en la papelera',
            ],
            'public' => true,
            'has_archive' => false,
            'show_ui' => true,
            'show_in_menu' => true,
            'menu_icon' => 'dashicons-food',
            'supports' => ['title', 'editor', 'thumbnail'],
            'capability_type' => ['cc_plato', 'cc_platos'],
            'map_meta_cap' => true,
            'rewrite' => ['slug' => 'plato'],
        ]);
    }

    /**
     * Registrar post type Menús
     */
    private static function register_menus()
    {
        register_post_type('cc_menu', [
            'label' => 'Menús',
            'labels' => [
                'name' => 'Menús',
                'singular_name' => 'Menú',
                'add_new' => 'Añadir nuevo',
                'add_new_item' => 'Añadir nuevo menú',
                'edit_item' => 'Editar menú',
                'new_item' => 'Nuevo menú',
                'view_item' => 'Ver menú',
                'search_items' => 'Buscar menús',
                'not_found' => 'No se encontraron menús',
                'not_found_in_trash' => 'No se encontraron menús en la papelera',
            ],
            'public' => true,
            'has_archive' => false,
            'show_ui' => true,
            'show_in_menu' => true,
            'menu_icon' => 'dashicons-list-view',
            'supports' => ['title', 'editor', 'thumbnail'],
            'capability_type' => ['cc_menu', 'cc_menus'],
            'map_meta_cap' => true,
            'rewrite' => ['slug' => 'menu'],
        ]);
    }

    /**
     * Registrar post type Pedidos
     */
    private static function register_pedidos()
    {
        register_post_type('cc_pedido', [
            'label' => 'Pedidos',
            'labels' => [
                'name' => 'Pedidos',
                'singular_name' => 'Pedido',
                'add_new' => 'Añadir nuevo',
                'add_new_item' => 'Añadir nuevo pedido',
                'edit_item' => 'Editar pedido',
                'new_item' => 'Nuevo pedido',
                'view_item' => 'Ver pedido',
                'search_items' => 'Buscar pedidos',
                'not_found' => 'No se encontraron pedidos',
                'not_found_in_trash' => 'No se encontraron pedidos en la papelera',
            ],
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => true,
            'menu_icon' => 'dashicons-cart',
            'supports' => ['title'],
            'capability_type' => ['cc_pedido', 'cc_pedidos'],
            'map_meta_cap' => true,
        ]);
    }
}
