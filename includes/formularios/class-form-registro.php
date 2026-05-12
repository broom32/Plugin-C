<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Clase para manejar el formulario de registro de clientes
 */
class CC_Form_Registro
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
        // Hook para manejar el registro (público y privado)
        add_action('admin_post_nopriv_cc_register', [$this, 'handle_register']);
        add_action('admin_post_cc_register', [$this, 'handle_register']);
    }

    /**
     * Manejar el formulario de registro
     */
    public function handle_register()
    {
        // Verificar nonce
        CC_Utils::require_nonce('cc_register');

        $redirect = isset($_POST['cc_redirect']) ? esc_url_raw($_POST['cc_redirect']) : home_url('/');

        // Obtener y sanitizar datos
        $nombre = sanitize_text_field($_POST['nombre'] ?? '');
        $apellidos = sanitize_text_field($_POST['apellidos'] ?? '');
        $empresa = sanitize_text_field($_POST['empresa'] ?? '');
        $telefono = sanitize_text_field($_POST['telefono'] ?? '');
        $email = sanitize_email($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';

        // Validaciones
        $errors = [];

        if (empty($nombre)) {
            $errors[] = 'nombre';
        }

        if (empty($apellidos)) {
            $errors[] = 'apellidos';
        }

        if (empty($email)) {
            $errors[] = 'email';
        } elseif (!is_email($email)) {
            $errors[] = 'email_invalid';
        } elseif (email_exists($email)) {
            $errors[] = 'email_exists';
        }

        if (empty($telefono)) {
            $errors[] = 'telefono';
        }

        if (empty($password)) {
            $errors[] = 'password';
        } elseif (strlen($password) < 6) {
            $errors[] = 'password_short';
        }

        if ($password !== $password_confirm) {
            $errors[] = 'password_mismatch';
        }

        // Si hay errores, redirigir con parámetros
        if (!empty($errors)) {
            $redirect_url = add_query_arg([
                'cc_error' => implode(',', $errors),
                'cc_nombre' => urlencode($nombre),
                'cc_apellidos' => urlencode($apellidos),
                'cc_empresa' => urlencode($empresa),
                'cc_telefono' => urlencode($telefono),
                'cc_email' => urlencode($email),
            ], $redirect);
            wp_safe_redirect($redirect_url);
            exit;
        }

        // Crear usuario
        $username = $this->generate_username($nombre, $apellidos);
        
        $user_id = wp_insert_user([
            'user_login' => $username,
            'user_pass' => $password,
            'user_email' => $email,
            'first_name' => $nombre,
            'last_name' => $apellidos,
            'display_name' => $nombre . ' ' . $apellidos,
            'role' => 'cc_cliente',
        ]);

        if (is_wp_error($user_id)) {
            wp_safe_redirect(add_query_arg('cc_error', 'user_creation', $redirect));
            exit;
        }

        // Guardar metadatos adicionales
        update_user_meta($user_id, 'cc_empresa', $empresa);
        update_user_meta($user_id, 'cc_telefono', $telefono);

        // Loguear automáticamente al usuario
        wp_set_current_user($user_id);
        wp_set_auth_cookie($user_id);

        // Enviar email de bienvenida
        $this->send_welcome_email($email, $nombre);

        // Redirigir con éxito
        wp_safe_redirect(add_query_arg('cc_success', 'registered', $redirect));
        exit;
    }

    /**
     * Generar nombre de usuario único
     */
    private function generate_username($nombre, $apellidos)
    {
        $base = sanitize_user(strtolower($nombre . $apellidos), true);
        $base = remove_accents($base);
        $username = $base;
        $counter = 1;

        while (username_exists($username)) {
            $username = $base . $counter;
            $counter++;
        }

        return $username;
    }

    /**
     * Enviar email de bienvenida
     */
    private function send_welcome_email($email, $nombre)
    {
        $subject = 'Bienvenido a MyCatering';
        $message = "Hola {$nombre},\n\n" .
                   "¡Gracias por registrarte en MyCatering!\n\n" .
                   "Ya puedes comenzar a realizar pedidos.\n\n" .
                   "Saludos,\n" .
                   "El equipo de MyCatering";

        CC_Utils::send_email($email, $subject, $message);
    }
}
