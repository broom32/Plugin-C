# MyCatering — Plugin WordPress v2.0.0

Plugin de gestión de catering para WordPress. Desarrollado por 2º DAW.

## Autores
Daniel Lago Palmeiro · Saray Beltrán Vázquez · Óscar Elechi Oluy

## Shortcodes

| Shortcode | Descripción |
|-----------|-------------|
| `[cc_inicio]` | Página de inicio con hero, login/registro en tabs y footer |
| `[cc_registro]` | Formulario de registro independiente |
| `[cc_client_dashboard]` | Panel del cliente (menús, carrito, pedido, historial) |
| `[cc_catering_dashboard]` | Panel del catering/admin (pedidos, platos, menús, ingredientes) |

## Instalación

1. Sube la carpeta `mycatering` a `/wp-content/plugins/`
2. Activa el plugin desde **Plugins → Plugins instalados**
3. Crea 3 páginas en WordPress y asigna los shortcodes:
   - **Inicio** → `[cc_inicio]`
   - **Mi cuenta** → `[cc_client_dashboard]`
   - **Admin Catering** → `[cc_catering_dashboard]`
4. Ve a **Ajustes → MyCatering** y configura:
   - Email del catering
   - Páginas asignadas (para redirects)
5. Al activar el plugin se crea automáticamente el usuario `catering` (recibe las credenciales en el email del admin).

## Paleta de Colores

- Navy (principal): `#2F3542`
- Slate (secundario): `#555B66`
- Gray (bordes): `#D9D9D9`
- Off-white (fondos): `#F5F5F5`

## Roles

- `cc_catering` — Admin del catering (CRUD platos, menús, ingredientes; gestión de pedidos)
- `cc_cliente` — Cliente registrado (ver menús, carrito, pedidos, crear menús privados)

## Exportación de pedidos

Desde el panel catering → Pedidos: botones **Exportar Excel** (CSV UTF-8) y **Exportar PDF** (HTML imprimible).

## Estructura de archivos

```
mycatering/
├── catering-clientes.php          # Cerebro del plugin
├── assets/
│   ├── cc.css                     # Estilos (Playfair Display + DM Sans)
│   └── cc.js                      # AJAX carrito + cambio de estado
├── includes/
│   ├── class-activator.php        # Roles, CPTs, alérgenos por defecto
│   ├── class-tipos-post.php       # Custom Post Types
│   ├── class-admin.php            # Settings + exportaciones
│   ├── shortcodes/
│   │   ├── class-sc-inicio.php
│   │   ├── class-sc-registro.php
│   │   ├── class-sc-dashboard-cliente.php
│   │   └── class-sc-dashboard-catering.php
│   ├── formularios/
│   │   ├── class-form-registro.php
│   │   ├── class-form-ingrediente.php
│   │   ├── class-form-plato.php
│   │   ├── class-form-menu.php
│   │   ├── class-form-pedido.php
│   │   └── class-form-carrito.php
│   └── servicios/
│       ├── class-alergenos.php
│       ├── class-carrito.php
│       └── class-utils.php
└── plantillas/
    ├── inicio.php                  # Hero + auth + servicios + footer
    ├── registro.php
    ├── dashboard-cliente.php       # Layout sidebar
    ├── dashboard-catering.php      # Layout sidebar
    └── parts/
        ├── cliente-menus.php
        ├── cliente-mis-menus.php
        ├── cliente-platos.php
        ├── cliente-carrito.php
        ├── cliente-pedido.php
        ├── cliente-pedido-ok.php
        ├── cliente-mis-pedidos.php
        ├── catering-pedidos.php
        ├── catering-platos.php
        ├── catering-menus.php
        ├── catering-menus-clientes.php
        └── catering-ingredientes.php
```
"# Plugin-C" 
