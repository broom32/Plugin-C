/**
 * Catering Clientes - JavaScript
 * Version: 1.0.0
 */

(function($) {
    'use strict';

    /**
     * Inicialización al cargar el DOM
     */
    $(document).ready(function() {
        // Inicializar componentes
        CC.init();
    });

    /**
     * Objeto principal del plugin
     */
    window.CC = {
        /**
         * Inicializar todos los componentes
         */
        init: function() {
            this.forms.init();
            this.pedidos.init();
            this.validation.init();
            this.cart.init();
            this.orders.init();
        },

        /**
         * Gestión de formularios
         */
        forms: {
            init: function() {
                this.passwordToggle();
                this.autoSave();
            },

            /**
             * Toggle de visualización de contraseña
             */
            passwordToggle: function() {
                $('.cc-password-toggle').on('click', function() {
                    var input = $(this).prev('input');
                    var type = input.attr('type') === 'password' ? 'text' : 'password';
                    input.attr('type', type);
                    $(this).text(type === 'password' ? '👁️' : '🔒');
                });
            },

            /**
             * Auto-guardar drafts (si se implementa)
             */
            autoSave: function() {
                // Placeholder para funcionalidad futura
            }
        },

        /**
         * Gestión de pedidos
         */
        pedidos: {
            init: function() {
                this.setupModeToggle();
                this.setupMenuSelector();
                this.setupCustomDishes();
                this.setupTotalCalculation();
            },

            /**
             * Configurar cambio de modo (menú vs personalizado)
             */
            setupModeToggle: function() {
                $('input[name="mode"]').on('change', function() {
                    var mode = $(this).val();
                    
                    if (mode === 'menu') {
                        $('#cc-menu-selector').slideDown();
                        $('#cc-custom-selector').slideUp();
                        $('#menu_id').prop('required', true);
                    } else {
                        $('#cc-menu-selector').slideUp();
                        $('#cc-custom-selector').slideDown();
                        $('#menu_id').prop('required', false);
                    }
                    
                    CC.pedidos.updateTotal();
                });
            },

            /**
             * Configurar selector de menú
             */
            setupMenuSelector: function() {
                $('#menu_id').on('change', function() {
                    var menuId = $(this).val();
                    
                    if (menuId) {
                        // Aquí se podría hacer AJAX para cargar detalles del menú
                        // Por ahora solo actualizamos el total
                    }
                    
                    CC.pedidos.updateTotal();
                });
            },

            /**
             * Configurar selección de platos personalizados
             */
            setupCustomDishes: function() {
                $('#cc-custom-selector input[type="checkbox"]').on('change', function() {
                    CC.pedidos.updateTotal();
                });
            },

            /**
             * Configurar cálculo de total
             */
            setupTotalCalculation: function() {
                $('#num_people').on('change input', function() {
                    CC.pedidos.updateTotal();
                });
            },

            /**
             * Actualizar total del pedido
             */
            updateTotal: function() {
                var total = 0;
                var numPeople = parseInt($('#num_people').val()) || 1;
                var mode = $('input[name="mode"]:checked').val();

                if (mode === 'menu') {
                    var selectedMenu = $('#menu_id option:selected');
                    if (selectedMenu.val()) {
                        total = parseFloat(selectedMenu.data('price')) || 0;
                    }
                } else {
                    $('#cc-custom-selector input[type="checkbox"]:checked').each(function() {
                        total += parseFloat($(this).data('price')) || 0;
                    });
                }

                total = total * numPeople;
                
                $('#cc-order-total').text(CC.utils.formatPrice(total));
            }
        },

        /**
         * Validación de formularios
         */
        validation: {
            init: function() {
                this.setupFormValidation();
            },

            /**
             * Configurar validación de formularios
             */
            setupFormValidation: function() {
                $('.cc-form').on('submit', function(e) {
                    var form = $(this);
                    var isValid = true;

                    // Limpiar errores previos
                    form.find('.cc-field-error').remove();
                    form.find('.cc-error').removeClass('cc-error');

                    // Validar campos requeridos
                    form.find('[required]').each(function() {
                        if (!$(this).val()) {
                            isValid = false;
                            CC.validation.showError($(this), 'Este campo es obligatorio');
                        }
                    });

                    // Validar emails
                    form.find('input[type="email"]').each(function() {
                        if ($(this).val() && !CC.validation.isValidEmail($(this).val())) {
                            isValid = false;
                            CC.validation.showError($(this), 'Email no válido');
                        }
                    });

                    // Validar confirmación de contraseña
                    var password = form.find('input[name="password"]');
                    var passwordConfirm = form.find('input[name="password_confirm"]');
                    
                    if (password.length && passwordConfirm.length) {
                        if (password.val() !== passwordConfirm.val()) {
                            isValid = false;
                            CC.validation.showError(passwordConfirm, 'Las contraseñas no coinciden');
                        }
                    }

                    if (!isValid) {
                        e.preventDefault();
                        $('html, body').animate({
                            scrollTop: form.find('.cc-error').first().offset().top - 100
                        }, 500);
                    }

                    return isValid;
                });
            },

            /**
             * Mostrar error en campo
             */
            showError: function(field, message) {
                field.addClass('cc-error');
                field.after('<span class="cc-field-error">' + message + '</span>');
            },

            /**
             * Validar email
             */
            isValidEmail: function(email) {
                var re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                return re.test(email);
            }
        },

        /**
         * Utilidades generales
         */
        utils: {
            /**
             * Formatear precio
             */
            formatPrice: function(price) {
                return price.toFixed(2).replace('.', ',') + '\u00A0€';
            },

            /**
             * Mostrar notificación
             */
            notify: function(message, type) {
                type = type || 'success';
                var className = 'cc-message-' + type;
                
                var notification = $('<div class="cc-message ' + className + '">' + message + '</div>');
                
                $('.cc-dashboard-container, .cc-registro-container').prepend(notification);
                
                setTimeout(function() {
                    notification.fadeOut(function() {
                        $(this).remove();
                    });
                }, 5000);
            },

            /**
             * Confirmar acción
             */
            confirm: function(message, callback) {
                if (confirm(message)) {
                    callback();
                }
            }
        },

        /**
         * Geolocalización
         */
        geolocation: {
            /**
             * Obtener ubicación actual
             */
            getCurrentPosition: function(successCallback, errorCallback) {
                if (!navigator.geolocation) {
                    if (errorCallback) {
                        errorCallback('Tu navegador no soporta geolocalización');
                    }
                    return;
                }

                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        if (successCallback) {
                            successCallback({
                                lat: position.coords.latitude,
                                lng: position.coords.longitude
                            });
                        }
                    },
                    function(error) {
                        var message = 'No se pudo obtener tu ubicación';
                        
                        switch(error.code) {
                            case error.PERMISSION_DENIED:
                                message = 'Permiso de ubicación denegado';
                                break;
                            case error.POSITION_UNAVAILABLE:
                                message = 'Ubicación no disponible';
                                break;
                            case error.TIMEOUT:
                                message = 'Tiempo de espera agotado';
                                break;
                        }
                        
                        if (errorCallback) {
                            errorCallback(message);
                        }
                    }
                );
            }
        },

        /**
         * Carrito. Acciones disponibles:
         *   - add:    click en .cc-add-to-cart (listados).
         *   - update: input en .cc-qty-input o click en .cc-qty-plus/.cc-qty-minus
         *             (vista carrito). Con debounce de 400ms para no spammear
         *             el backend cuando el usuario hace varios clicks seguidos.
         *   - remove: click en .cc-cart-remove.
         *   - clear:  click en .cc-cart-clear.
         *
         * Tras cualquier mutación, el backend devuelve el estado completo
         * (items, item_count, subtotal) y la UI se refresca sin recargar.
         */
        cart: {
            /**
             * Map type+id -> setTimeout id, para poder cancelar el debounce
             * pendiente de una línea cuando llega otro cambio de la misma.
             */
            _debounceTimers: {},
            _debounceDelay: 400,

            init: function() {
                var self = this;
                $(document).on('click',  '.cc-add-to-cart',                        $.proxy(self.handleAdd, self));
                $(document).on('click',  '.cc-cart-remove',                        $.proxy(self.handleRemove, self));
                $(document).on('click',  '.cc-cart-clear',                         $.proxy(self.handleClear, self));
                $(document).on('click',  '.cc-qty-plus, .cc-qty-minus',            $.proxy(self.handleQtyButton, self));
                $(document).on('input',  '.cc-qty-input',                          $.proxy(self.handleQtyInput, self));
            },

            // --------------------------------------------------------------
            // Acciones
            // --------------------------------------------------------------

            handleAdd: function(e) {
                e.preventDefault();
                var $btn = $(e.currentTarget);
                if ($btn.prop('disabled')) {
                    return;
                }

                var type = $btn.data('type');
                var id   = $btn.data('id');
                if (!type || !id) {
                    return;
                }

                var originalText = $btn.text();
                $btn.prop('disabled', true).text('Añadiendo...');

                this.post('cc_cart_add', { type: type, id: id, qty: 1 })
                    .done($.proxy(function(response) {
                        if (response && response.success) {
                            $btn.text('✓ Añadido');
                            this.refreshBadge(response.data);
                            setTimeout(function() {
                                $btn.text(originalText).prop('disabled', false);
                            }, 1500);
                        } else {
                            alert(this.errorMessage(response, 'Error al añadir al carrito'));
                            $btn.text(originalText).prop('disabled', false);
                        }
                    }, this))
                    .fail(function() {
                        alert('Error de conexión al añadir al carrito.');
                        $btn.text(originalText).prop('disabled', false);
                    });
            },

            handleQtyButton: function(e) {
                e.preventDefault();
                var $btn    = $(e.currentTarget);
                var $row    = $btn.closest('.cc-cart-row');
                var $input  = $row.find('.cc-qty-input');
                var current = parseInt($input.val(), 10) || 0;
                var next    = $btn.hasClass('cc-qty-plus') ? current + 1 : current - 1;
                if (next < 1) {
                    next = 1;
                }
                $input.val(next);
                this.scheduleUpdate($row, next);
            },

            handleQtyInput: function(e) {
                var $input = $(e.currentTarget);
                var $row   = $input.closest('.cc-cart-row');
                var qty    = parseInt($input.val(), 10);
                if (isNaN(qty) || qty < 1) {
                    return; // dejar que el usuario siga tecleando; si queda inválido al perder foco, lo corregimos
                }
                this.scheduleUpdate($row, qty);
            },

            handleRemove: function(e) {
                e.preventDefault();
                var $btn = $(e.currentTarget);
                var $row = $btn.closest('.cc-cart-row');
                var type = $row.data('type');
                var id   = $row.data('id');
                if (!type || !id) {
                    return;
                }

                this.post('cc_cart_remove', { type: type, id: id })
                    .done($.proxy(function(response) {
                        if (response && response.success) {
                            $row.remove();
                            this.refreshBadge(response.data);
                            this.refreshSubtotal(response.data);
                            this.refreshEmpty(response.data);
                        } else {
                            alert(this.errorMessage(response, 'Error al eliminar el ítem.'));
                        }
                    }, this))
                    .fail(function() {
                        alert('Error de conexión al eliminar el ítem.');
                    });
            },

            handleClear: function(e) {
                e.preventDefault();
                if (!confirm('¿Vaciar todo el carrito?')) {
                    return;
                }
                this.post('cc_cart_clear', {})
                    .done($.proxy(function(response) {
                        if (response && response.success) {
                            // Recarga simple: la vista cambia mucho (pasa a estado vacío).
                            window.location.reload();
                        } else {
                            alert(this.errorMessage(response, 'Error al vaciar el carrito.'));
                        }
                    }, this));
            },

            // --------------------------------------------------------------
            // Debounce update
            // --------------------------------------------------------------

            /**
             * Programar update para la línea; si había otro pendiente, lo cancela.
             */
            scheduleUpdate: function($row, qty) {
                var type = $row.data('type');
                var id   = $row.data('id');
                var key  = type + '_' + id;

                if (this._debounceTimers[key]) {
                    clearTimeout(this._debounceTimers[key]);
                }
                var self = this;
                this._debounceTimers[key] = setTimeout(function() {
                    delete self._debounceTimers[key];
                    self.sendUpdate($row, type, id, qty);
                }, this._debounceDelay);
            },

            sendUpdate: function($row, type, id, qty) {
                var self = this;
                this.post('cc_cart_update', { type: type, id: id, qty: qty })
                    .done(function(response) {
                        if (response && response.success) {
                            self.refreshBadge(response.data);
                            self.refreshSubtotal(response.data);

                            // Actualizar subtotal de la línea desde la respuesta del backend,
                            // única fuente de verdad para precios.
                            var line = self.findLine(response.data.items, type, id);
                            if (line) {
                                $row.find('.cc-cart-line-total').html('<strong>' + self.formatPrice(line.line_total) + '</strong>');
                            } else {
                                // La línea ya no existe (qty = 0 → eliminada por el backend).
                                $row.remove();
                                self.refreshEmpty(response.data);
                            }
                        } else {
                            alert(self.errorMessage(response, 'Error al actualizar la cantidad.'));
                        }
                    })
                    .fail(function() {
                        alert('Error de conexión al actualizar la cantidad.');
                    });
            },

            // --------------------------------------------------------------
            // Refresh UI
            // --------------------------------------------------------------

            refreshBadge: function(data) {
                if (!data) {
                    return;
                }
                var $badge = $('.cc-cart-badge');
                var count  = parseInt(data.item_count, 10) || 0;

                if (count > 0) {
                    if ($badge.length) {
                        $badge.text(count);
                    } else {
                        $('a[href="?view=carrito"]').append(' <span class="cc-cart-badge">' + count + '</span>');
                    }
                } else {
                    $badge.remove();
                }
            },

            refreshSubtotal: function(data) {
                if (!data) {
                    return;
                }
                $('.cc-cart-subtotal').html('<strong>' + this.formatPrice(data.subtotal) + '</strong>');
            },

            /**
             * Si tras un remove el carrito quedó vacío, recargamos para que
             * se pinte el estado "carrito vacío" (cambia mucho el layout).
             */
            refreshEmpty: function(data) {
                if (!data) {
                    return;
                }
                if (parseInt(data.item_count, 10) === 0) {
                    window.location.reload();
                }
            },

            // --------------------------------------------------------------
            // Helpers
            // --------------------------------------------------------------

            post: function(action, params) {
                params.action = action;
                params.nonce  = ccData.nonce;
                return $.post(ccData.ajaxurl, params);
            },

            findLine: function(items, type, id) {
                if (!items || !items.length) {
                    return null;
                }
                for (var i = 0; i < items.length; i++) {
                    if (items[i].type === type && parseInt(items[i].id, 10) === parseInt(id, 10)) {
                        return items[i];
                    }
                }
                return null;
            },

            formatPrice: function(n) {
                var v = parseFloat(n) || 0;
                return v.toFixed(2).replace('.', ',') + '\u00A0€';
            },

            errorMessage: function(response, fallback) {
                return (response && response.data && response.data.message)
                    ? response.data.message
                    : fallback;
            }
        },

        /**
         * Gestión de pedidos desde el panel catering.
         *
         * Cambio de estado: POST a cc_order_set_status, y al recibir éxito
         * actualiza badge de la fila y prepone la nueva entrada al historial
         * sin recargar. El HTML de la entrada lo devuelve el backend para
         * evitar duplicar el render en JS.
         */
        orders: {
            init: function() {
                $(document).on('click', '.cc-order-set-status', $.proxy(this.handleSetStatus, this));
                $(document).on('click', '.cc-pedido-toggle-details', this.handleToggleDetails);
            },

            /**
             * Toggle de la fila de detalles. Delegado para que funcione aunque
             * el partial se re-renderice o tarde en inyectarse.
             */
            handleToggleDetails: function(e) {
                e.preventDefault();
                var pedidoId = $(this).data('pedido-id');
                if (!pedidoId) {
                    return;
                }
                $('#details-' + pedidoId).toggle();
            },

            handleSetStatus: function(e) {
                e.preventDefault();
                var $btn      = $(e.currentTarget);
                var $control  = $btn.closest('.cc-pedido-status-control');
                var $form     = $btn.closest('.cc-status-form');
                var $feedback = $form.find('.cc-status-feedback');
                var pedidoId  = parseInt($control.data('pedido-id'), 10);
                var newStatus = $form.find('.cc-status-select').val();

                if (!pedidoId || !newStatus) {
                    return;
                }

                $btn.prop('disabled', true);
                $feedback.removeClass('cc-status-feedback-ok cc-status-feedback-err').text('');

                $.post(ccData.ajaxurl, {
                    action:     'cc_order_set_status',
                    nonce:      ccData.nonce,
                    pedido_id:  pedidoId,
                    new_status: newStatus
                })
                .done($.proxy(function(response) {
                    if (response && response.success) {
                        var data = response.data;

                        // Actualizar badge de la fila principal
                        var $badge = $('.cc-order-status-badge[data-pedido-id="' + pedidoId + '"]');
                        $badge.text(data.status_label);
                        $badge.attr('class', 'cc-status-badge cc-order-status-badge cc-status-' + data.status);
                        $badge.attr('data-pedido-id', pedidoId);

                        // Prepend del nuevo evento en la timeline
                        var $timeline = $control.siblings('.cc-pedido-history').find('.cc-history-timeline');
                        if (!$timeline.length) {
                            // Si antes no había historial, sustituir el "Sin cambios registrados"
                            var $history = $control.siblings('.cc-pedido-history');
                            $history.find('.cc-text-muted').remove();
                            $history.append('<ul class="cc-history-timeline"></ul>');
                            $timeline = $history.find('.cc-history-timeline');
                        }
                        $timeline.prepend(data.history_entry_html);

                        $feedback.addClass('cc-status-feedback-ok').text('✓ Actualizado');
                    } else {
                        $feedback.addClass('cc-status-feedback-err').text(
                            this.cartErrorMessage(response, 'Error al actualizar el estado.')
                        );
                    }
                }, this))
                .fail($.proxy(function() {
                    $feedback.addClass('cc-status-feedback-err').text('Error de conexión.');
                }, this))
                .always(function() {
                    $btn.prop('disabled', false);
                    setTimeout(function() {
                        $feedback.removeClass('cc-status-feedback-ok cc-status-feedback-err').text('');
                    }, 2500);
                });
            },

            cartErrorMessage: function(response, fallback) {
                return (response && response.data && response.data.message)
                    ? response.data.message
                    : fallback;
            }
        }
    };

    /**
     * Botón de geolocalización
     */
    $(document).on('click', '#cc-use-geolocation', function(e) {
        e.preventDefault();
        
        var button = $(this);
        var originalText = button.text();
        
        button.text('Obteniendo ubicación...').prop('disabled', true);
        
        CC.geolocation.getCurrentPosition(
            function(coords) {
                $('#cc-lat').val(coords.lat);
                $('#cc-lng').val(coords.lng);
                button.text('✓ Ubicación capturada');
                
                setTimeout(function() {
                    button.text(originalText).prop('disabled', false);
                }, 2000);
            },
            function(error) {
                alert(error);
                button.text(originalText).prop('disabled', false);
            }
        );
    });

    /**
     * Ver detalles de pedido (Dashboard Catering)
     */
    $(document).on('click', '.cc-view-details', function() {
        var pedidoId = $(this).data('pedido-id');
        $('#details-' + pedidoId).toggle();
        
        var text = $('#details-' + pedidoId).is(':visible') ? 'Ocultar Detalles' : 'Ver Detalles';
        $(this).text(text);
    });

})(jQuery);
