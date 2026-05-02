/**
 * JavaScript para WP AI Content Scheduler
 * Maneja la interacción del usuario y llamadas AJAX
 */

(function($) {
    'use strict';

    const WPAI = {
        previewSignature: null,
        previewToken: null,
        previewServerSignature: null,
        previewRequestId: 0,
        
        /**
         * Inicializar el plugin
         */
        init: function() {
            console.log('WPAI: Plugin inicializado');
            console.log('WPAI: jQuery version:', $.fn.jquery);
            console.log('WPAI: Formulario existe:', $('#wpai-campaign-form').length);
            console.log('WPAI: Botón existe:', $('#wpai-generate-campaign').length);
            console.log('WPAI: wpaiAdmin disponible:', typeof wpaiAdmin !== 'undefined');
            
            if (typeof wpaiAdmin === 'undefined') {
                console.error('WPAI: ❌ wpaiAdmin NO está definido - los scripts no se cargaron correctamente');
                return;
            }
            
            console.log('WPAI: AJAX URL:', wpaiAdmin.ajaxUrl);
            console.log('WPAI: Nonce:', wpaiAdmin.nonce ? 'Presente' : 'Ausente');
            
            this.bindEvents();
            this.initProgressTracking();
            this.initScheduleSelector();
        },

        /**
         * Inicializar selector de días
         */
        initScheduleSelector: function() {
            console.log('WPAI: Inicializando selector de días...');
            
            // Manejar cambio de checkboxes de días
            $(document).on('change', '.wpai-day-checkbox', function() {
                const dayInput = $(this).closest('.wpai-day-selector').find('.wpai-day-time');
                if (this.checked) {
                    dayInput.prop('disabled', false);
                } else {
                    dayInput.prop('disabled', true);
                }
            });
        },

        /**
         * Vincular eventos
         */
        bindEvents: function() {
            console.log('WPAI: Vinculando eventos...');
            
            const $form = $('#wpai-campaign-form');
            const $button = $('#wpai-generate-campaign');
            const $previewButton = $('#wpai-preview-campaign');
            
            if ($form.length) {
                console.log('WPAI: Formulario encontrado, vinculando submit');
                $form.on('submit', this.generateCampaign.bind(this));
                $form.on('input change', 'input, textarea, select', this.invalidatePreview.bind(this));
            } else {
                console.warn('WPAI: ⚠️ Formulario #wpai-campaign-form NO encontrado');
            }
            
            if ($button.length) {
                console.log('WPAI: Botón encontrado, vinculando click');
                $button.on('click', function(e) {
                    console.log('WPAI: Click en botón detectado');
                    e.preventDefault();
                    if ($form.length) {
                        $form.trigger('submit');
                    } else {
                        console.error('WPAI: No se puede enviar formulario, no existe');
                    }
                });
            } else {
                console.warn('WPAI: ⚠️ Botón #wpai-generate-campaign NO encontrado');
            }

            if ($previewButton.length) {
                $previewButton.on('click', this.previewCampaign.bind(this));
            }
            
            // Eventos de gestión de campañas
            $(document).on('click', '.wpai-delete-campaign', this.deleteCampaign.bind(this));
            $(document).on('click', '.wpai-pause-campaign', this.pauseCampaign.bind(this));
            $(document).on('click', '.wpai-resume-campaign', this.resumeCampaign.bind(this));
            $(document).on('click', '.wpai-approve-post', this.approvePendingPost.bind(this));
            $(document).on('click', '.wpai-reject-post', this.rejectPendingPost.bind(this));
            $(document).on('click', '.wpai-delete-pending-post', this.deletePendingPost.bind(this));
            $(document).on('click', '.wpai-edit-post', this.editPendingPost.bind(this));
            
            $('#wpai-prompt').on('input', this.updatePromptStats.bind(this));
            $('.wpai-example-prompt').on('click', this.loadExamplePrompt.bind(this));
            $('#wpai-posts-per-day, #wpai-duration').on('change', this.calculateTotals.bind(this));
            
            console.log('WPAI: Eventos vinculados');
        },

        /**
         * Generar campaña
         */
        generateCampaign: function(e) {
            console.log('WPAI: ✅ generateCampaign() llamado');
            e.preventDefault();

            const formData = this.collectCampaignFormData('wpai_generate_campaign');

            console.log('WPAI: 📤 Enviando datos:', formData);
            console.log('WPAI: 🌐 AJAX URL:', wpaiAdmin.ajaxUrl);
            console.log('WPAI: Días seleccionados:', JSON.parse(formData.publishing_days || '[]'));
            console.log('WPAI: Horarios:', JSON.parse(formData.publishing_times || '{}'));
            console.log('WPAI: Require approval:', formData.require_approval);
            console.log('WPAI: Generate images:', formData.generate_images);

            // Validar formulario
            if (!this.validateForm(formData)) {
                console.warn('WPAI: ⚠️ Validación de formulario falló');
                return;
            }

            if (!this.hasCurrentPreview(formData)) {
                console.log('WPAI: 👁️ Se requiere previsualización antes de guardar');
                this.previewCampaign(null, {
                    formData: this.collectCampaignFormData('wpai_preview_campaign'),
                    requestedByGenerate: true
                });
                return;
            }

            console.log('WPAI: ✅ Validación pasada, mostrando loading...');

            // Mostrar loading
            this.showLoading();

            console.log('WPAI: 🚀 Iniciando petición AJAX...');

            // Llamada AJAX
            $.ajax({
                url: wpaiAdmin.ajaxUrl,
                type: 'POST',
                data: formData,
                success: this.handleGenerateSuccess.bind(this),
                error: this.handleGenerateError.bind(this),
                complete: function() {
                    console.log('WPAI: 🏁 Petición AJAX completada');
                }
            });
        },

        /**
         * Recolectar datos del formulario de campaña.
         */
        collectCampaignFormData: function(action) {
            const selectedDays = {};
            const publishingDaysList = [];

            $('.wpai-day-checkbox:checked').each(function() {
                const dayKey = $(this).val();
                const timeValue = $(this).closest('.wpai-day-selector').find('.wpai-day-time').val();
                selectedDays[dayKey] = timeValue || '09:00';
                publishingDaysList.push(dayKey);
            });

            return {
                action: action,
                nonce: wpaiAdmin.nonce,
                campaign_name: $('#wpai-campaign-name').val(),
                prompt: $('#wpai-prompt').val(),
                posts_per_day: $('#wpai-posts-per-day').val(),
                duration: $('#wpai-duration').val(),
                start_date: $('#wpai-start-date').val(),
                publishing_days: JSON.stringify(publishingDaysList),
                publishing_times: JSON.stringify(selectedDays),
                require_approval: $('#wpai-require-approval').is(':checked') ? 1 : 0,
                generate_images: $('#wpai-generate-images').is(':checked') ? 1 : 0,
                ai_model: $('#wpai-ai-model').val() || 'gpt-4',
                preview_token: this.previewToken || '',
                preview_signature: this.previewServerSignature || ''
            };
        },

        /**
         * Obtener firma estable del formulario para validar que la preview siga vigente.
         */
        getPreviewSignature: function(formData) {
            return JSON.stringify({
                campaign_name: formData.campaign_name || '',
                prompt: formData.prompt || '',
                posts_per_day: formData.posts_per_day || '',
                duration: formData.duration || '',
                start_date: formData.start_date || '',
                publishing_days: formData.publishing_days || '[]',
                publishing_times: formData.publishing_times || '{}',
                require_approval: formData.require_approval || 0,
                generate_images: formData.generate_images || 0,
                ai_model: formData.ai_model || ''
            });
        },

        /**
         * Invalidar preview previa cuando cambia el formulario.
         */
        invalidatePreview: function() {
            this.previewSignature = null;
            this.previewToken = null;
            this.previewServerSignature = null;
            $('#wpai-campaign-preview-panel').addClass('wpai-hidden');
            $('#wpai-campaign-preview-meta').empty();
            $('#wpai-campaign-preview-results').empty();
        },

        /**
         * Comprobar si la preview actual coincide con los datos vigentes del formulario.
         */
        hasCurrentPreview: function(formData) {
            return this.previewSignature === this.getPreviewSignature(formData);
        },

        /**
         * Previsualizar campaña sin persistir datos.
         */
        previewCampaign: function(e, options) {
            if (e && typeof e.preventDefault === 'function') {
                e.preventDefault();
            }

            const previewOptions = options || {};
            const formData = previewOptions.formData || this.collectCampaignFormData('wpai_preview_campaign');

            if (!this.validateForm(formData)) {
                return;
            }

            const $button = $('#wpai-preview-campaign');
            $button.prop('disabled', true).text('⏳ Previsualizando...');

            this.previewRequestId += 1;
            const currentRequestId = this.previewRequestId;

            $('#wpai-campaign-preview-panel').addClass('wpai-hidden');
            $('#wpai-campaign-preview-meta').empty();
            $('#wpai-campaign-preview-results').empty();

            $.ajax({
                url: wpaiAdmin.ajaxUrl,
                type: 'POST',
                data: formData,
                success: (response) => {
                    if (currentRequestId !== this.previewRequestId) {
                        return;
                    }

                    if (response.success && response.data && response.data.preview) {
                        this.previewSignature = this.getPreviewSignature(formData);
                        this.previewToken = response.data.preview_token || null;
                        this.previewServerSignature = response.data.preview_signature || null;
                        this.renderCampaignPreview(response.data.preview);

                        if (previewOptions.requestedByGenerate) {
                            this.showNotification('success', 'Vista previa generada. Revisa la campaña y pulsa nuevamente Generar Contenido para guardarla.');
                            const $panel = $('#wpai-campaign-preview-panel');
                            if ($panel.length) {
                                $('html, body').animate({
                                    scrollTop: Math.max($panel.offset().top - 20, 0)
                                }, 200);
                            }
                        } else {
                            this.showNotification('success', response.data.message || 'Previsualización generada');
                        }
                    } else {
                        this.previewToken = null;
                        this.previewServerSignature = null;
                        const errorMessage = (response.data && response.data.message)
                            ? response.data.message
                            : 'No se pudo generar la previsualización';
                        this.showNotification('error', errorMessage);
                    }
                },
                error: () => {
                    if (currentRequestId !== this.previewRequestId) {
                        return;
                    }

                    this.previewToken = null;
                    this.previewServerSignature = null;
                    this.showNotification('error', 'Error al generar la previsualización');
                },
                complete: () => {
                    if (currentRequestId === this.previewRequestId) {
                        $button.prop('disabled', false).text('👁️ Previsualizar Campaña');
                    }
                }
            });
        },

        /**
         * Renderizar resultados de previsualización.
         */
        renderCampaignPreview: function(preview) {
            const $panel = $('#wpai-campaign-preview-panel');
            const $meta = $('#wpai-campaign-preview-meta');
            const $results = $('#wpai-campaign-preview-results');
            if (!$panel.length || !$results.length) {
                return;
            }

            const total = preview.total_posts || 0;
            const meta = preview.meta || {};
            const startDate = meta.start_date || '-';
            const postsPerDay = meta.posts_per_day || '-';
            const duration = meta.duration || '-';
            $meta.text(`Total: ${total} posts | Inicio: ${startDate} | Posts/día: ${postsPerDay} | Duración: ${duration} días`);

            if (!Array.isArray(preview.posts) || preview.posts.length === 0) {
                $results.html('<p class="wpai-form-help">No se generaron items para previsualizar.</p>');
                $panel.removeClass('wpai-hidden');
                return;
            }

            const cards = preview.posts.map((post) => {
                const keywords = Array.isArray(post.keywords) ? post.keywords.slice(0, 5) : [];
                const tagsHtml = keywords.map((kw) => `<span class="wpai-tag">${kw}</span>`).join(' ');
                const dateText = post.scheduled_date || 'Sin fecha';
                const category = post.category || 'Sin categoría';
                return `
                    <div class="wpai-pending-post-card" style="margin-bottom:12px;">
                        <div class="wpai-post-header">
                            <h3>${post.index}. ${post.title || 'Sin título'}</h3>
                            <small style="color:#8c8f94;">📅 ${dateText} | 🗂️ ${category}</small>
                        </div>
                        <div class="wpai-post-content-preview">${post.excerpt || ''}</div>
                        <details class="wpai-post-full-preview">
                            <summary>Ver detalle</summary>
                            <p>${post.description || ''}</p>
                            <p><strong>Imagen:</strong> ${post.image_prompt || 'N/A'}</p>
                        </details>
                        <div class="wpai-post-keywords">${tagsHtml}</div>
                    </div>
                `;
            }).join('');

            $results.html(cards);
            $panel.removeClass('wpai-hidden');
        },

        /**
         * Validar formulario
         */
        validateForm: function(data) {
            if (!data.prompt || data.prompt.trim().length < 50) {
                this.showNotification('error', 'El prompt debe tener al menos 50 caracteres');
                return false;
            }

            if (data.posts_per_day < 1 || data.posts_per_day > 10) {
                this.showNotification('error', 'Posts por día debe estar entre 1 y 10');
                return false;
            }

            if (data.duration < 1 || data.duration > 365) {
                this.showNotification('error', 'Duración debe estar entre 1 y 365 días');
                return false;
            }

            return true;
        },

        /**
         * Manejar éxito de generación
         */
        handleGenerateSuccess: function(response) {
            console.log('WPAI: 📥 Respuesta recibida:', response);
            console.log('WPAI: Tipo de respuesta:', typeof response);
            console.log('WPAI: response.success:', response.success);
            
            this.hideLoading();

            if (response.success) {
                console.log('WPAI: ✅ Respuesta exitosa!');
                console.log('WPAI: Campaign ID:', response.data.campaign_id);
                console.log('WPAI: Mensaje:', response.data.message);
                
                this.showNotification('success', response.data.message);
                
                // Redirigir al dashboard de la campaña después de un breve delay
                console.log('WPAI: 🔄 Redirigiendo en 1.5 segundos...');
                setTimeout(() => {
                    const redirectUrl = `admin.php?page=wp-ai-content&campaign_id=${response.data.campaign_id}`;
                    console.log('WPAI: ➡️ Redirigiendo a:', redirectUrl);
                    window.location.href = redirectUrl;
                }, 1500);
            } else {
                console.error('WPAI: ❌ Respuesta con error del servidor');
                console.error('WPAI: Error data:', response.data);
                
                const errorMsg = response.data && response.data.message 
                    ? response.data.message 
                    : 'Error al generar campaña';
                    
                console.error('WPAI: Mensaje de error:', errorMsg);
                this.showNotification('error', errorMsg);
            }
        },

        /**
         * Manejar error de generación
         */
        handleGenerateError: function(xhr, status, error) {
            console.error('WPAI: 🔥 Error AJAX!');
            console.error('WPAI: XHR:', xhr);
            console.error('WPAI: Status:', status);
            console.error('WPAI: Error:', error);
            console.error('WPAI: Response Text:', xhr.responseText);
            console.error('WPAI: Status Code:', xhr.status);
            
            this.hideLoading();
            
            let errorMessage = 'Error de conexión. Por favor, intenta de nuevo.';
            
            if (xhr.status === 404) {
                errorMessage = 'Endpoint no encontrado (404). Verifica que el plugin esté activo.';
            } else if (xhr.status === 500) {
                errorMessage = 'Error del servidor (500). Revisa los logs de WordPress.';
            } else if (xhr.status === 403) {
                errorMessage = 'Acceso denegado (403). Verifica tus permisos.';
            }
            
            this.showNotification('error', errorMessage);
        },

        /**
         * Inicializar seguimiento de progreso
         */
        initProgressTracking: function() {
            const campaignId = this.getCampaignIdFromUrl();
            
            if (campaignId) {
                this.startProgressPolling(campaignId);
            }
        },

        /**
         * Iniciar polling de progreso
         */
        startProgressPolling: function(campaignId) {
            this.progressInterval = setInterval(() => {
                this.checkProgress(campaignId);
            }, 5000); // Cada 5 segundos
        },

        /**
         * Verificar progreso
         */
        checkProgress: function(campaignId) {
            $.ajax({
                url: wpaiAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wpai_get_campaign_progress',
                    nonce: wpaiAdmin.nonce,
                    campaign_id: campaignId
                },
                success: (response) => {
                    if (response.success) {
                        this.updateProgressUI(response.data);
                        
                        // Detener polling si está completo
                        if (response.data.status === 'completed') {
                            clearInterval(this.progressInterval);
                            this.showNotification('success', '¡Campaña completada!');
                        }
                    }
                }
            });
        },

        /**
         * Actualizar UI de progreso
         */
        updateProgressUI: function(data) {
            const percentage = data.progress;
            
            // Actualizar barra de progreso
            $('.wpai-progress-fill').css('width', percentage + '%')
                                    .text(Math.round(percentage) + '%');
            
            // Actualizar estadísticas
            $('.wpai-stat-total').text(data.total_posts);
            $('.wpai-stat-generated').text(data.posts_generated);
            $('.wpai-stat-published').text(data.posts_published);
            $('.wpai-stat-pending').text(data.total_posts - data.posts_generated);

            // Actualizar lista de posts si está disponible
            if (data.recent_posts) {
                this.updatePostsList(data.recent_posts);
            }
        },

        /**
         * Actualizar lista de posts
         */
        updatePostsList: function(posts) {
            const $list = $('.wpai-posts-list');
            
            posts.forEach(post => {
                const existingPost = $list.find(`[data-post-id="${post.id}"]`);
                
                if (existingPost.length) {
                    // Actualizar post existente
                    existingPost.find('.post-status').removeClass().addClass('post-status status-' + post.status)
                               .text(this.getStatusLabel(post.status));
                } else {
                    // Agregar nuevo post
                    $list.prepend(this.createPostItem(post));
                }
            });
        },

        /**
         * Crear item de post
         */
        createPostItem: function(post) {
            return `
                <div class="post-item" data-post-id="${post.id}">
                    <div class="post-info">
                        <div class="post-title">${post.title}</div>
                        <div class="post-meta">
                            📅 ${post.scheduled_date || 'Generando...'} | 
                            🏷️ ${post.category || 'Sin categoría'} | 
                            🖼️ ${post.has_image ? 'Imagen generada' : 'Sin imagen'}
                        </div>
                    </div>
                    <span class="post-status status-${post.status}">
                        ${this.getStatusLabel(post.status)}
                    </span>
                </div>
            `;
        },

        /**
         * Obtener etiqueta de estado
         */
        getStatusLabel: function(status) {
            const labels = {
                'pending': 'Pendiente',
                'generating': 'Generando',
                'scheduled': 'Programado',
                'published': 'Publicado',
                'failed': 'Error'
            };
            return labels[status] || status;
        },

        /**
         * Actualizar estadísticas de prompt
         */
        updatePromptStats: function() {
            const prompt = $('#wpai-prompt').val();
            const charCount = prompt.length;
            const wordCount = prompt.trim().split(/\s+/).length;

            $('#wpai-char-count').text(charCount);
            $('#wpai-word-count').text(wordCount);

            // Validación visual
            if (charCount < 50) {
                $('#wpai-prompt').addClass('invalid');
            } else {
                $('#wpai-prompt').removeClass('invalid');
            }
        },

        /**
         * Cargar prompt de ejemplo
         */
        loadExamplePrompt: function(e) {
            e.preventDefault();
            const exampleText = $(e.currentTarget).text();
            $('#wpai-prompt').val(exampleText).trigger('input');
        },

        /**
         * Calcular totales
         */
        calculateTotals: function() {
            const postsPerDay = parseInt($('#wpai-posts-per-day').val()) || 0;
            const duration = parseInt($('#wpai-duration').val()) || 0;
            const total = postsPerDay * duration;

            $('#wpai-total-posts').text(total);

            // Calcular costo estimado
            this.calculateEstimatedCost(total);
        },

        /**
         * Calcular costo estimado
         */
        calculateEstimatedCost: function(totalPosts) {
            const model = $('#wpai-ai-model').val();
            const imageGen = $('#wpai-image-generator').val();

            // Costos aproximados por post
            const costs = {
                'gpt-4': 0.15,
                'gpt-3.5-turbo': 0.03,
                'claude-3-sonnet': 0.10
            };

            const imageCosts = {
                'dalle-3': 0.040,
                'dalle-2': 0.020,
                'stable-diffusion': 0.015,
                'unsplash': 0
            };

            const textCost = (costs[model] || 0.10) * totalPosts;
            const imageCost = (imageCosts[imageGen] || 0) * totalPosts;
            const totalCost = textCost + imageCost;

            $('#wpai-estimated-cost').text('$' + totalCost.toFixed(2));
        },

        /**
         * Mostrar loading
         */
        showLoading: function() {
            console.log('WPAI: ⏳ Mostrando loading...');
            const $button = $('#wpai-generate-campaign');
            if ($button.length) {
                $button.prop('disabled', true)
                       .html('⏳ Generando...');
                console.log('WPAI: ✅ Botón deshabilitado');
            } else {
                console.warn('WPAI: ⚠️ No se encontró botón para deshabilitar');
            }
        },

        /**
         * Ocultar loading
         */
        hideLoading: function() {
            console.log('WPAI: ✅ Ocultando loading...');
            const $button = $('#wpai-generate-campaign');
            if ($button.length) {
                $button.prop('disabled', false)
                       .html('🚀 Generar Contenido');
            }
        },

        /**
         * Mostrar notificación
         */
        showNotification: function(type, message) {
            const $notification = $('<div>')
                .addClass('wpai-notification wpai-notification-' + type)
                .html(`
                    <span class="icon">${type === 'success' ? '✓' : '⚠'}</span>
                    <span class="message">${message}</span>
                    <button class="close">&times;</button>
                `)
                .appendTo('body')
                .hide()
                .fadeIn();

            $notification.find('.close').on('click', function() {
                $notification.fadeOut(function() {
                    $(this).remove();
                });
            });

            // Auto-ocultar después de 5 segundos
            setTimeout(() => {
                $notification.fadeOut(function() {
                    $(this).remove();
                });
            }, 5000);
        },

        /**
         * Obtener ID de campaña de URL
         */
        getCampaignIdFromUrl: function() {
            const urlParams = new URLSearchParams(window.location.search);
            return urlParams.get('id');
        },

        /**
         * Exportar calendario
         */
        exportCalendar: function(campaignId) {
            window.location.href = `admin-ajax.php?action=wpai_export_calendar&campaign_id=${campaignId}&nonce=${wpaiAdmin.nonce}`;
        },

        /**
         * Reprogramar post
         */
        reschedulePost: function(postId, newDate) {
            $.ajax({
                url: wpaiAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wpai_reschedule_post',
                    nonce: wpaiAdmin.nonce,
                    post_id: postId,
                    new_date: newDate
                },
                success: (response) => {
                    if (response.success) {
                        this.showNotification('success', 'Post reprogramado exitosamente');
                        location.reload();
                    } else {
                        this.showNotification('error', 'Error al reprogramar post');
                    }
                }
            });
        },

        /**
         * Eliminar campaña
         */
        deleteCampaign: function(e) {
            e.preventDefault();
            const $button = $(e.currentTarget);
            const campaignId = $button.data('campaign-id');

            if ($button.data('deleting')) {
                return;
            }
            
            if (!confirm('¿Estás seguro de que quieres eliminar esta campaña y todos sus posts asociados?')) {
                return;
            }

            $button.data('deleting', true).prop('disabled', true);
            
            $.ajax({
                url: wpaiAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wpai_delete_campaign',
                    nonce: wpaiAdmin.nonce,
                    campaign_id: campaignId
                },
                success: (response) => {
                    if (response.success) {
                        this.showNotification('success', response.data.message);
                        window.setTimeout(() => {
                            window.location.reload();
                        }, 600);
                    } else {
                        $button.data('deleting', false).prop('disabled', false);
                        this.showNotification('error', response.data.message);
                    }
                },
                error: () => {
                    $button.data('deleting', false).prop('disabled', false);
                    this.showNotification('error', 'Error al eliminar la campaña');
                }
            });
        },

        /**
         * Pausar campaña
         */
        pauseCampaign: function(e) {
            e.preventDefault();
            const campaignId = $(e.currentTarget).data('campaign-id');
            
            $.ajax({
                url: wpaiAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wpai_pause_campaign',
                    nonce: wpaiAdmin.nonce,
                    campaign_id: campaignId
                },
                success: (response) => {
                    if (response.success) {
                        this.showNotification('success', response.data.message);
                        location.reload();
                    } else {
                        this.showNotification('error', response.data.message);
                    }
                },
                error: () => {
                    this.showNotification('error', 'Error al pausar la campaña');
                }
            });
        },

        /**
         * Reanudar campaña
         */
        resumeCampaign: function(e) {
            e.preventDefault();
            const campaignId = $(e.currentTarget).data('campaign-id');
            
            $.ajax({
                url: wpaiAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wpai_resume_campaign',
                    nonce: wpaiAdmin.nonce,
                    campaign_id: campaignId
                },
                success: (response) => {
                    if (response.success) {
                        this.showNotification('success', response.data.message);
                        location.reload();
                    } else {
                        this.showNotification('error', response.data.message);
                    }
                },
                error: () => {
                    this.showNotification('error', 'Error al reanudar la campaña');
                }
            });
        },
        
        /**
         * Aprobar post pendiente
         */
        approvePendingPost: function(e) {
            e.preventDefault();
            const postId = $(e.currentTarget).data('post-id');
            
            $.ajax({
                url: wpaiAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wpai_approve_pending_post',
                    nonce: wpaiAdmin.nonce,
                    post_id: postId
                },
                success: (response) => {
                    if (response.success) {
                        this.showNotification('success', response.data.message);
                        $(e.currentTarget).closest('.wpai-pending-post-card').fadeOut(400, function() {
                            $(this).remove();
                        });
                    } else {
                        this.showNotification('error', response.data.message);
                    }
                },
                error: () => {
                    this.showNotification('error', 'Error al aprobar el post');
                }
            });
        },
        
        /**
         * Rechazar post pendiente
         */
        rejectPendingPost: function(e) {
            e.preventDefault();
            const postId = $(e.currentTarget).data('post-id');
            
            if (!confirm('¿Estás seguro de que quieres rechazar este post?')) {
                return;
            }
            
            $.ajax({
                url: wpaiAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wpai_reject_pending_post',
                    nonce: wpaiAdmin.nonce,
                    post_id: postId
                },
                success: (response) => {
                    if (response.success) {
                        this.showNotification('success', response.data.message);
                        $(e.currentTarget).closest('.wpai-pending-post-card').fadeOut(400, function() {
                            $(this).remove();
                        });
                    } else {
                        this.showNotification('error', response.data.message);
                    }
                },
                error: () => {
                    this.showNotification('error', 'Error al rechazar el post');
                }
            });
        },
        
        /**
         * Eliminar post pendiente
         */
        deletePendingPost: function(e) {
            e.preventDefault();
            const postId = $(e.currentTarget).data('post-id');
            
            if (!confirm('¿Estás seguro de que quieres eliminar este post?')) {
                return;
            }
            
            $.ajax({
                url: wpaiAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wpai_delete_pending_post',
                    nonce: wpaiAdmin.nonce,
                    post_id: postId
                },
                success: (response) => {
                    if (response.success) {
                        this.showNotification('success', response.data.message);
                        $(e.currentTarget).closest('.wpai-pending-post-card').fadeOut(400, function() {
                            $(this).remove();
                        });
                    } else {
                        this.showNotification('error', response.data.message);
                    }
                },
                error: () => {
                    this.showNotification('error', 'Error al eliminar el post');
                }
            });
        },
        
        /**
         * Editar post pendiente (crea borrador y redirige al editor)
         */
        editPendingPost: function(e) {
            e.preventDefault();
            const postId = $(e.currentTarget).data('post-id');
            const $btn = $(e.currentTarget);
            
            $btn.prop('disabled', true).html('⏳ Creando borrador...');
            
            $.ajax({
                url: wpaiAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wpai_edit_pending_post',
                    nonce: wpaiAdmin.nonce,
                    post_id: postId
                },
                success: (response) => {
                    if (response.success && response.data.edit_url) {
                        this.showNotification('success', 'Redirigiendo al editor...');
                        // Redirigir al editor de WordPress
                        window.location.href = response.data.edit_url;
                    } else {
                        this.showNotification('error', response.data.message || 'Error al crear borrador');
                        $btn.prop('disabled', false).html('✏️ Editar');
                    }
                },
                error: () => {
                    this.showNotification('error', 'Error al crear borrador');
                    $btn.prop('disabled', false).html('✏️ Editar');
                }
            });
        }
    };

    // Inicializar cuando el documento esté listo
    if (typeof jQuery !== 'undefined') {
        jQuery(document).ready(function($) {
            console.log('WPAI: DOM listo, iniciando plugin...');
            WPAI.init();
        });
    } else {
        console.error('WPAI: ❌ jQuery NO está disponible');
        // Reintentar en 500ms
        setTimeout(function() {
            if (typeof jQuery !== 'undefined') {
                jQuery(document).ready(function($) {
                    console.log('WPAI: DOM listo (retry), iniciando plugin...');
                    WPAI.init();
                });
            } else {
                console.error('WPAI: ❌ jQuery sigue sin estar disponible después del reintento');
            }
        }, 500);
    }

    // Event listeners para posts pendientes
    $(document).on('click', '.wpai-approve-post', WPAI.approvePendingPost.bind(WPAI));
    $(document).on('click', '.wpai-reject-post', WPAI.rejectPendingPost.bind(WPAI));
    $(document).on('click', '.wpai-delete-pending-post', WPAI.deletePendingPost.bind(WPAI));
    $(document).on('click', '.wpai-edit-post', WPAI.editPendingPost.bind(WPAI));

    // Exportar para uso global
    window.WPAI = WPAI;

})(jQuery);
