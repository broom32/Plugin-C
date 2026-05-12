<?php
/**
 * Plantilla: Formulario de Registro — MyCatering v2
 * (Se mantiene también como página independiente en caso de usarse con [cc_registro])
 */
if (!defined('ABSPATH')) {
    exit;
}

$nombre    = isset($_GET['cc_nombre'])    ? urldecode($_GET['cc_nombre'])    : '';
$apellidos = isset($_GET['cc_apellidos']) ? urldecode($_GET['cc_apellidos']) : '';
$empresa   = isset($_GET['cc_empresa'])   ? urldecode($_GET['cc_empresa'])   : '';
$telefono  = isset($_GET['cc_telefono'])  ? urldecode($_GET['cc_telefono'])  : '';
$email     = isset($_GET['cc_email'])     ? urldecode($_GET['cc_email'])     : '';

$errors  = [];
$success = isset($_GET['cc_success']) && $_GET['cc_success'] === 'registered';

if (isset($_GET['cc_error'])) {
    $error_map = [
        'nombre'           => 'El nombre es obligatorio',
        'apellidos'        => 'Los apellidos son obligatorios',
        'email'            => 'El email es obligatorio',
        'email_invalid'    => 'El email no es válido',
        'email_exists'     => 'Este email ya está registrado',
        'telefono'         => 'El teléfono es obligatorio',
        'password'         => 'La contraseña es obligatoria',
        'password_short'   => 'La contraseña debe tener al menos 6 caracteres',
        'password_mismatch'=> 'Las contraseñas no coinciden',
        'user_creation'    => 'Error al crear el usuario',
    ];
    foreach (explode(',', $_GET['cc_error']) as $code) {
        if (isset($error_map[$code])) {
            $errors[] = $error_map[$code];
        }
    }
}
?>

<div class="cc-registro-container">
    <div class="cc-registro-header">
        <h2>Crear cuenta</h2>
        <p>Regístrate para realizar pedidos de catering</p>
    </div>

    <?php if ($success) : ?>
        <div class="cc-message cc-message-success">
            ¡Registro completado! Ya puedes realizar pedidos.
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)) : ?>
        <div class="cc-message cc-message-error">
            <ul>
                <?php foreach ($errors as $err) : ?>
                    <li><?php echo esc_html($err); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post"
          action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
          class="cc-form">
        <?php wp_nonce_field('cc_register', 'cc_nonce'); ?>
        <input type="hidden" name="action" value="cc_register">
        <input type="hidden" name="cc_redirect" value="<?php echo esc_url(get_permalink()); ?>">

        <div class="cc-form-row">
            <div class="cc-form-field">
                <label for="nombre">Nombre *</label>
                <input type="text" id="nombre" name="nombre"
                       value="<?php echo esc_attr($nombre); ?>"
                       placeholder="Tu nombre" required>
            </div>
            <div class="cc-form-field">
                <label for="apellidos">Apellidos *</label>
                <input type="text" id="apellidos" name="apellidos"
                       value="<?php echo esc_attr($apellidos); ?>"
                       placeholder="Tus apellidos" required>
            </div>
        </div>

        <div class="cc-form-field">
            <label for="empresa">Empresa (opcional)</label>
            <input type="text" id="empresa" name="empresa"
                   value="<?php echo esc_attr($empresa); ?>"
                   placeholder="Tu empresa">
        </div>

        <div class="cc-form-row">
            <div class="cc-form-field">
                <label for="telefono">Teléfono *</label>
                <input type="tel" id="telefono" name="telefono"
                       value="<?php echo esc_attr($telefono); ?>"
                       placeholder="+34 600 000 000" required>
            </div>
            <div class="cc-form-field">
                <label for="email">Email *</label>
                <input type="email" id="email" name="email"
                       value="<?php echo esc_attr($email); ?>"
                       placeholder="tu@email.com" required>
            </div>
        </div>

        <div class="cc-form-row">
            <div class="cc-form-field">
                <label for="password">Contraseña *</label>
                <input type="password" id="password" name="password"
                       placeholder="Mínimo 6 caracteres" minlength="6" required>
                <small>Mínimo 6 caracteres</small>
            </div>
            <div class="cc-form-field">
                <label for="password_confirm">Confirmar contraseña *</label>
                <input type="password" id="password_confirm" name="password_confirm"
                       placeholder="Repite la contraseña" minlength="6" required>
            </div>
        </div>

        <div class="cc-form-actions">
            <button type="submit" class="cc-button cc-button-large">
                Registrarme
            </button>
        </div>

        <div class="cc-form-footer">
            <p>¿Ya tienes cuenta?
                <a href="<?php echo esc_url(wp_login_url(get_permalink())); ?>">
                    Inicia sesión
                </a>
            </p>
        </div>
    </form>
</div>
