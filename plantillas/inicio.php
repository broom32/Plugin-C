<?php
/**
 * Plantilla: Página de Inicio de MyCatering
 */
if (!defined('ABSPATH')) {
    exit;
}

// Detectar tab activo (login/registro)
$auth_tab = isset($_GET['tab']) ? sanitize_key($_GET['tab']) : 'login';
if (!in_array($auth_tab, ['login', 'registro'], true)) {
    $auth_tab = 'login';
}

// Datos recuperados tras error de registro
$reg_nombre    = isset($_GET['cc_nombre'])    ? urldecode($_GET['cc_nombre'])    : '';
$reg_apellidos = isset($_GET['cc_apellidos']) ? urldecode($_GET['cc_apellidos']) : '';
$reg_empresa   = isset($_GET['cc_empresa'])   ? urldecode($_GET['cc_empresa'])   : '';
$reg_telefono  = isset($_GET['cc_telefono'])  ? urldecode($_GET['cc_telefono'])  : '';
$reg_email_val = isset($_GET['cc_email'])     ? urldecode($_GET['cc_email'])     : '';

// Mensajes de registro
$reg_errors  = [];
$reg_success = isset($_GET['cc_success']) && $_GET['cc_success'] === 'registered';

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
            $reg_errors[] = $error_map[$code];
        }
    }
    // Si hay error de registro, mostrar pestaña de registro
    if (!empty($reg_errors)) {
        $auth_tab = 'registro';
    }
}

// URL actual para redirigir después de acciones
$current_url = CC_Utils::get_current_url();
$login_url   = wp_login_url($current_url);
?>

<div class="cc-inicio-container">

    <!-- ==================== HERO ==================== -->
    <section class="cc-hero">
        <!-- Izquierda: texto + features -->
        <div class="cc-hero-left">
            <div class="cc-hero-tag">Servicio profesional de catering</div>
            <h1 class="cc-hero-title">
                Deleita en cada<br>
                evento con <span>nuestra</span><br>
                cocina
            </h1>
            <p class="cc-hero-desc">
                En MyCatering nos encargamos de todo para que disfrutes de celebraciones únicas:
                desde reuniones íntimas hasta grandes eventos corporativos.
            </p>
            <div class="cc-hero-features">
                <div class="cc-hero-feature">
                    <div class="cc-hero-feature-icon">🍽️</div>
                    <div class="cc-hero-feature-label">Menús personalizados</div>
                </div>
                <div class="cc-hero-feature">
                    <div class="cc-hero-feature-icon">📅</div>
                    <div class="cc-hero-feature-label">Cualquier ocasión</div>
                </div>
                <div class="cc-hero-feature">
                    <div class="cc-hero-feature-icon">✅</div>
                    <div class="cc-hero-feature-label">Gestión fácil</div>
                </div>
            </div>
        </div>

        <!-- Derecha: formularios Auth -->
        <div class="cc-hero-right">
            <div class="cc-auth-card">

                <!-- Tabs -->
                <div class="cc-auth-tabs">
                    <a href="?tab=login"
                       class="cc-auth-tab <?php echo $auth_tab === 'login' ? 'active' : ''; ?>">
                        Iniciar sesión
                    </a>
                    <a href="?tab=registro"
                       class="cc-auth-tab <?php echo $auth_tab === 'registro' ? 'active' : ''; ?>">
                        Registrarse
                    </a>
                </div>

                <!-- ---- LOGIN ---- -->
                <?php if ($auth_tab === 'login') : ?>
                    <div class="cc-auth-body">
                        <div class="cc-auth-title">Iniciar sesión</div>
                        <p class="cc-auth-subtitle">Accede a tu cuenta para continuar.</p>

                        <?php
                        // Errores de login de WordPress
                        if (isset($_GET['login']) && $_GET['login'] === 'failed') :
                        ?>
                            <div class="cc-message cc-message-error">
                                Email o contraseña incorrectos.
                            </div>
                        <?php endif; ?>

                        <form method="post" action="<?php echo esc_url(wp_login_url()); ?>" class="cc-form" style="padding:0;border:none;box-shadow:none;background:transparent">
                            <input type="hidden" name="redirect_to" value="<?php
                                $redirect_to = '';
                                if (CC_Utils::is_catering()) {
                                    $p = get_option('cc_page_catering');
                                    if ($p) $redirect_to = get_permalink($p);
                                }
                                if (!$redirect_to) {
                                    $p = get_option('cc_page_cliente');
                                    if ($p) $redirect_to = get_permalink($p);
                                }
                                if (!$redirect_to) $redirect_to = home_url('/');
                                echo esc_url($redirect_to);
                            ?>">
                            <input type="hidden" name="testcookie" value="1">

                            <div class="cc-form-field">
                                <label for="cc-login-email">Email o usuario</label>
                                <input type="text" id="cc-login-email" name="log"
                                       placeholder="tu@email.com" autocomplete="username" required>
                            </div>

                            <div class="cc-form-field">
                                <label for="cc-login-pass">Contraseña</label>
                                <input type="password" id="cc-login-pass" name="pwd"
                                       placeholder="••••••••" autocomplete="current-password" required>
                            </div>

                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
                                <label style="display:flex;align-items:center;gap:6px;font-size:12px;color:var(--cc-slate);cursor:pointer">
                                    <input type="checkbox" name="rememberme" value="forever"> Recordarme
                                </label>
                                <a href="<?php echo esc_url(wp_lostpassword_url()); ?>"
                                   style="font-size:12px;color:var(--cc-slate);text-decoration:none;">
                                    ¿Olvidaste tu contraseña?
                                </a>
                            </div>

                            <button type="submit" name="wp-submit" class="cc-button cc-button-full cc-button-large">
                                Entrar
                            </button>
                        </form>
                    </div>

                <!-- ---- REGISTRO ---- -->
                <?php else : ?>
                    <div class="cc-auth-body">
                        <div class="cc-auth-title">Crear cuenta</div>
                        <p class="cc-auth-subtitle">Completa tus datos y empieza a organizar tus eventos.</p>

                        <?php if ($reg_success) : ?>
                            <div class="cc-message cc-message-success">
                                ¡Registro completado! Ya puedes realizar pedidos.
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($reg_errors)) : ?>
                            <div class="cc-message cc-message-error">
                                <ul>
                                    <?php foreach ($reg_errors as $err) : ?>
                                        <li><?php echo esc_html($err); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <form method="post"
                              action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
                              class="cc-form" style="padding:0;border:none;box-shadow:none;background:transparent">
                            <?php wp_nonce_field('cc_register', 'cc_nonce'); ?>
                            <input type="hidden" name="action" value="cc_register">
                            <input type="hidden" name="cc_redirect" value="<?php echo esc_url($current_url); ?>">

                            <div class="cc-form-row">
                                <div class="cc-form-field">
                                    <label for="cc-reg-nombre">Nombre *</label>
                                    <input type="text" id="cc-reg-nombre" name="nombre"
                                           value="<?php echo esc_attr($reg_nombre); ?>"
                                           placeholder="Tu nombre" required>
                                </div>
                                <div class="cc-form-field">
                                    <label for="cc-reg-apellidos">Apellidos *</label>
                                    <input type="text" id="cc-reg-apellidos" name="apellidos"
                                           value="<?php echo esc_attr($reg_apellidos); ?>"
                                           placeholder="Tus apellidos" required>
                                </div>
                            </div>

                            <div class="cc-form-row">
                                <div class="cc-form-field">
                                    <label for="cc-reg-empresa">Empresa</label>
                                    <input type="text" id="cc-reg-empresa" name="empresa"
                                           value="<?php echo esc_attr($reg_empresa); ?>"
                                           placeholder="Tu empresa (opcional)">
                                </div>
                                <div class="cc-form-field">
                                    <label for="cc-reg-tel">Teléfono *</label>
                                    <input type="tel" id="cc-reg-tel" name="telefono"
                                           value="<?php echo esc_attr($reg_telefono); ?>"
                                           placeholder="+34 600 000 000" required>
                                </div>
                            </div>

                            <div class="cc-form-field">
                                <label for="cc-reg-email">Email *</label>
                                <input type="email" id="cc-reg-email" name="email"
                                       value="<?php echo esc_attr($reg_email_val); ?>"
                                       placeholder="tu@email.com" required>
                            </div>

                            <div class="cc-form-row">
                                <div class="cc-form-field">
                                    <label for="cc-reg-pass">Contraseña *</label>
                                    <input type="password" id="cc-reg-pass" name="password"
                                           placeholder="Mínimo 6 caracteres" minlength="6" required>
                                </div>
                                <div class="cc-form-field">
                                    <label for="cc-reg-pass2">Confirmar *</label>
                                    <input type="password" id="cc-reg-pass2" name="password_confirm"
                                           placeholder="Repite la contraseña" minlength="6" required>
                                </div>
                            </div>

                            <button type="submit" class="cc-button cc-button-full cc-button-large">
                                Registrarme
                            </button>

                            <p style="font-size:11px;color:var(--cc-slate-light);text-align:center;margin:12px 0 0">
                                Al registrarte aceptas nuestros
                                <a href="#" style="color:var(--cc-navy)">Términos y Condiciones</a>
                            </p>
                        </form>
                    </div>
                <?php endif; ?>

            </div><!-- .cc-auth-card -->
        </div><!-- .cc-hero-right -->
    </section>

    <!-- ==================== SERVICIOS ==================== -->
    <section class="cc-servicios-section">
        <h2 class="cc-servicios-title">¿Qué ofrecemos?</h2>
        <p class="cc-servicios-sub">
            Todo lo que necesitas para organizar el catering perfecto en un solo lugar.
        </p>
        <div class="cc-servicios-grid">
            <div class="cc-servicio-card">
                <div class="cc-servicio-icon">🍽️</div>
                <div class="cc-servicio-name">Menús Personalizados</div>
                <p class="cc-servicio-desc">
                    Diseñamos propuestas a tu gusto, con ingredientes frescos y de calidad.
                    Menú vegano, de pescado, de carne y más.
                </p>
            </div>
            <div class="cc-servicio-card">
                <div class="cc-servicio-icon">📅</div>
                <div class="cc-servicio-name">Cualquier Ocasión</div>
                <p class="cc-servicio-desc">
                    Bodas, eventos de empresa, cumpleaños y celebraciones de todo tipo.
                    Nos adaptamos a tus necesidades.
                </p>
            </div>
            <div class="cc-servicio-card">
                <div class="cc-servicio-icon">📦</div>
                <div class="cc-servicio-name">Pedidos Sencillos</div>
                <p class="cc-servicio-desc">
                    Organiza tu evento online de forma rápida y sencilla.
                    Seguimiento del estado de tu pedido en tiempo real.
                </p>
            </div>
        </div>
    </section>

    <!-- ==================== FOOTER ==================== -->
    <footer class="cc-footer">
        <div class="cc-footer-grid">
            <div>
                <!-- Logo SVG inline -->
                <span class="cc-footer-brand">
                    <svg width="20" height="20" viewBox="0 0 36 36" fill="none"
                         xmlns="http://www.w3.org/2000/svg"
                         style="vertical-align:middle;margin-right:6px;opacity:0.7">
                        <circle cx="18" cy="18" r="17" stroke="rgba(255,255,255,0.5)"
                                stroke-width="1.5" fill="rgba(255,255,255,0.05)"/>
                        <ellipse cx="18" cy="21" rx="8" ry="2" fill="none"
                                 stroke="rgba(255,255,255,0.5)" stroke-width="1.2"/>
                        <path d="M10 21 Q8 16 18 13 Q28 16 26 21"
                              fill="rgba(255,255,255,0.1)" stroke="rgba(255,255,255,0.5)" stroke-width="1.2"/>
                        <ellipse cx="18" cy="13.5" rx="6" ry="3"
                                 fill="rgba(255,255,255,0.07)" stroke="rgba(255,255,255,0.5)" stroke-width="1"/>
                        <path d="M15 9 Q18 6 21 9" fill="none"
                              stroke="rgba(255,255,255,0.5)" stroke-width="1.2" stroke-linecap="round"/>
                        <line x1="18" y1="6" x2="18" y2="9"
                              stroke="rgba(255,255,255,0.5)" stroke-width="1" stroke-linecap="round"/>
                    </svg>
                    MYCATERING
                </span>
                <span class="cc-footer-brand-since">Since 2026</span>
                <p class="cc-footer-text">
                    Servicio profesional de catering para eventos y celebraciones.
                    Ingredientes frescos, platos deliciosos.
                </p>
            </div>
            <div>
                <div class="cc-footer-col-title">Menú</div>
                <ul class="cc-footer-links">
                    <li><a href="?tab=login">Iniciar sesión</a></li>
                    <li><a href="?tab=registro">Crear cuenta</a></li>
                    <?php
                    $cliente_page = get_option('cc_page_cliente');
                    if ($cliente_page) :
                    ?>
                        <li><a href="<?php echo esc_url(get_permalink($cliente_page)); ?>">Ver menús</a></li>
                    <?php endif; ?>
                </ul>
            </div>
            <div>
                <div class="cc-footer-col-title">Servicios</div>
                <ul class="cc-footer-links">
                    <li><a href="#">Menús personalizados</a></li>
                    <li><a href="#">Eventos corporativos</a></li>
                    <li><a href="#">Bodas y celebraciones</a></li>
                </ul>
            </div>
            <div>
                <div class="cc-footer-col-title">Contacto</div>
                <ul class="cc-footer-links">
                    <?php
                    $catering_email = get_option('cc_catering_email');
                    if ($catering_email) :
                    ?>
                        <li><a href="mailto:<?php echo esc_attr($catering_email); ?>">
                            <?php echo esc_html($catering_email); ?>
                        </a></li>
                    <?php else : ?>
                        <li><a href="mailto:info@mycatering.com">info@mycatering.com</a></li>
                    <?php endif; ?>
                    <li><a href="#">(+34) 900 000 000</a></li>
                </ul>
            </div>
        </div>
        <div class="cc-footer-bottom">
            <span>&copy; <?php echo date('Y'); ?> MyCatering — Todos los derechos reservados</span>
            <span>
                <a href="#" style="color:rgba(255,255,255,0.4);text-decoration:none;margin-left:16px">Privacidad</a>
                <a href="#" style="color:rgba(255,255,255,0.4);text-decoration:none;margin-left:16px">Términos</a>
            </span>
        </div>
    </footer>

</div><!-- .cc-inicio-container -->
