<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Clase para activación del plugin
 * Se ejecuta solo al activar el plugin
 */
class CC_Activator
{
    /**
     * Método principal de activación
     */
    public static function activate()
    {
        self::add_roles();
        self::register_post_types_and_tax();
        self::add_default_allergens();
        self::create_catering_user_if_missing();
        flush_rewrite_rules();
    }

    /**
     * Método de desactivación
     */
    public static function deactivate()
    {
        flush_rewrite_rules();
    }

    /**
     * Crear roles personalizados
     *
     * IMPORTANTE: se ejecuta remove_role antes de add_role para que al reactivar
     * el plugin se refresquen las capacidades si la definición ha cambiado
     * entre versiones. add_role() es no-op si el rol ya existe, por eso el remove.
     */
    private static function add_roles()
    {
        // Refrescar roles para que los cambios de capacidades entre versiones se apliquen
        remove_role('cc_catering');
        remove_role('cc_cliente');

        // Rol Catering (administrador del catering)
        add_role('cc_catering', 'Catering', [
            'read' => true,
            
            // Ingredientes
            'edit_cc_ingredientes' => true,
            'publish_cc_ingredientes' => true,
            'delete_cc_ingredientes' => true,
            'edit_others_cc_ingredientes' => true,
            'delete_others_cc_ingredientes' => true,
            'read_private_cc_ingredientes' => true,
            'edit_published_cc_ingredientes' => true,
            'delete_published_cc_ingredientes' => true,
            
            // Platos
            'edit_cc_platos' => true,
            'publish_cc_platos' => true,
            'delete_cc_platos' => true,
            'edit_others_cc_platos' => true,
            'delete_others_cc_platos' => true,
            'read_private_cc_platos' => true,
            'edit_published_cc_platos' => true,
            'delete_published_cc_platos' => true,
            
            // Menús
            'edit_cc_menus' => true,
            'publish_cc_menus' => true,
            'delete_cc_menus' => true,
            'edit_others_cc_menus' => true,
            'delete_others_cc_menus' => true,
            'read_private_cc_menus' => true,
            'edit_published_cc_menus' => true,
            'delete_published_cc_menus' => true,
            
            // Pedidos
            'read_cc_pedidos' => true,
            'edit_cc_pedidos' => true,
            'edit_others_cc_pedidos' => true,
            'read_private_cc_pedidos' => true,
            'edit_published_cc_pedidos' => true,
        ]);

        // Rol Cliente (usuario normal)
        // Puede crear/editar/borrar SUS PROPIOS menús (privados).
        // No incluimos *_others_* ni read_private_cc_menus: así solo tocan los suyos.
        add_role('cc_cliente', 'Cliente', [
            'read' => true,
            'read_cc_pedidos' => true,

            // Menús propios (privados)
            'edit_cc_menus' => true,
            'publish_cc_menus' => true,
            'delete_cc_menus' => true,
            'edit_published_cc_menus' => true,
            'delete_published_cc_menus' => true,
        ]);
    }

    /**
     * Registrar tipos de post y taxonomías
     * Necesario para crear términos durante la activación
     */
    public static function register_post_types_and_tax()
    {
        // Taxonomía alérgenos
        register_taxonomy('cc_alergeno', ['cc_ingrediente'], [
            'label' => 'Alérgenos',
            'public' => false,
            'show_ui' => true,
            'show_in_rest' => false,
            'hierarchical' => false,
        ]);

        // Ingredientes
        register_post_type('cc_ingrediente', [
            'label' => 'Ingredientes',
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => true,
            'supports' => ['title'],
            'capability_type' => ['cc_ingrediente', 'cc_ingredientes'],
            'map_meta_cap' => true,
        ]);

        // Platos
        register_post_type('cc_plato', [
            'label' => 'Platos',
            'public' => true,
            'has_archive' => false,
            'show_ui' => true,
            'show_in_menu' => true,
            'supports' => ['title', 'editor', 'thumbnail'],
            'capability_type' => ['cc_plato', 'cc_platos'],
            'map_meta_cap' => true,
            'rewrite' => ['slug' => 'plato'],
        ]);

        // Menús
        register_post_type('cc_menu', [
            'label' => 'Menús',
            'public' => true,
            'has_archive' => false,
            'show_ui' => true,
            'show_in_menu' => true,
            'supports' => ['title', 'editor', 'thumbnail'],
            'capability_type' => ['cc_menu', 'cc_menus'],
            'map_meta_cap' => true,
            'rewrite' => ['slug' => 'menu'],
        ]);

        // Pedidos
        register_post_type('cc_pedido', [
            'label' => 'Pedidos',
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => true,
            'supports' => ['title'],
            'capability_type' => ['cc_pedido', 'cc_pedidos'],
            'map_meta_cap' => true,
        ]);
    }

    /**
     * Añadir alérgenos por defecto
     */
    private static function add_default_allergens()
    {
        $defaults = [
            'Gluten',
            'Crustáceos',
            'Huevos',
            'Pescado',
            'Cacahuetes',
            'Soja',
            'Lácteos',
            'Frutos de cáscara',
            'Apio',
            'Mostaza',
            'Sésamo',
            'Dióxido de azufre y sulfitos',
            'Altramuces',
            'Moluscos'
        ];

        foreach ($defaults as $name) {
            if (!term_exists($name, 'cc_alergeno')) {
                wp_insert_term($name, 'cc_alergeno');
            }
        }
    }

    /**
     * Crear usuario catering automáticamente si no existe
     */
    private static function create_catering_user_if_missing()
    {
        $username = 'catering';
        
        // Si ya existe, no hacer nada
        if (username_exists($username)) {
            return;
        }

        // Generar email
        $host = parse_url(home_url(), PHP_URL_HOST);
        if (!$host || strpos($host, '.') === false) {
            $host = 'example.com';
        }
        $email = 'catering@' . $host;

        // Si el email ya existe, usar el email del admin
        if (email_exists($email)) {
            $email = get_option('admin_email');
        }

        // Generar contraseña segura
        $password = wp_generate_password(16, true, true);

        // Crear usuario
        $user_id = wp_insert_user([
            'user_login' => $username,
            'user_pass' => $password,
            'user_email' => $email,
            'role' => 'cc_catering',
            'display_name' => 'Catering',
        ]);

        if (!is_wp_error($user_id)) {
            // Guardar email en opciones
            update_option('cc_catering_email', $email);

            // Enviar credenciales al administrador
            $admin_email = get_option('admin_email');
            $subject = 'Credenciales del usuario Catering';
            $message = "Se ha creado el usuario Catering.\n\n" .
                       "Usuario: catering\n" .
                       "Contraseña: {$password}\n\n" .
                       "Puedes cambiar el email de catering en Ajustes > Catering Clientes.";
            
            wp_mail($admin_email, $subject, $message);
        }
    }
}
