/**
 * JavaScript para Generador de Imágenes IA
 */
(function($) {
    'use strict';
    
    const Generator = {
        init: function() {
            this.bindEvents();
            this.loadHistory();
        },
        
        bindEvents: function() {
            $('#wpai-btn-generate').on('click', () => this.generateImages());
            $('#wpai-btn-clear-history').on('click', () => this.clearHistory());
            $(document).on('click', '.wpai-history-item', (e) => this.loadPromptFromHistory(e));
            $(document).on('click', '.wpai-btn-save', (e) => this.saveImage(e));
            $(document).on('click', '.wpai-btn-download', (e) => this.downloadImage(e));
            $(document).on('click', '.wpai-change-provider', (e) => this.confirmProviderChange(e));
        },

        confirmProviderChange: function(e) {
            const prompt = ($('#wpai-prompt').val() || '').trim();
            if (!prompt) return; // Nada escrito, continuar sin bloquear
            const proceed = window.confirm(wpaiGenerator.i18n.promptLossWarning);
            if (!proceed) {
                e.preventDefault();
            }
        },
        
        generateImages: function() {
            const prompt = $('#wpai-prompt').val().trim();
            const quantity = parseInt($('#wpai-quantity').val());
            const size = $('#wpai-size').val();
            
            if (!prompt) {
                this.showMessage(wpaiGenerator.i18n.promptRequired, 'error');
                return;
            }
            
            // Limpiar resultados previos
            $('#wpai-results').html('');
            
            // Mostrar progreso
            $('#wpai-btn-generate').prop('disabled', true);
            $('#wpai-progress').addClass('active');
            $('.wpai-progress-text').text(wpaiGenerator.i18n.generating);
            
            let progress = 0;
            const progressInterval = setInterval(() => {
                progress += 5;
                if (progress >= 90) {
                    clearInterval(progressInterval);
                }
                $('.wpai-progress-fill').css('width', progress + '%');
            }, 200);
            
            $.ajax({
                url: wpaiGenerator.ajaxurl,
                type: 'POST',
                data: {
                    action: 'wpai_generate_images_bulk',
                    nonce: wpaiGenerator.nonce,
                    prompt: prompt,
                    quantity: quantity,
                    size: size
                },
                success: (response) => {
                    clearInterval(progressInterval);
                    $('.wpai-progress-fill').css('width', '100%');
                    
                    if (response.success && response.data.images) {
                        this.displayResults(response.data.images);
                        this.showMessage(wpaiGenerator.i18n.success + ' (' + response.data.total + ')', 'success');
                        this.loadHistory();
                    } else {
                        this.showMessage(response.data.message || wpaiGenerator.i18n.error, 'error');
                    }
                },
                error: (xhr, status, error) => {
                    clearInterval(progressInterval);
                    console.error('WPAI Error:', error);
                    this.showMessage(wpaiGenerator.i18n.error, 'error');
                },
                complete: () => {
                    setTimeout(() => {
                        $('#wpai-btn-generate').prop('disabled', false);
                        $('#wpai-progress').removeClass('active');
                        $('.wpai-progress-fill').css('width', '0%');
                    }, 500);
                }
            });
        },
        
        displayResults: function(images) {
            const $results = $('#wpai-results');
            $results.empty();
            
            images.forEach((image, index) => {
                const $card = $(`
                    <div class="wpai-result-card" style="animation-delay: ${index * 0.1}s">
                        <div class="wpai-result-image">
                            <img src="${image.thumb || image.url}" alt="Generated image" data-full="${image.url}">
                        </div>
                        <div class="wpai-result-actions">
                            <button class="button button-small wpai-btn-save" data-url="${image.url}" data-provider="${image.provider || ''}" data-prompt="${$('#wpai-prompt').val()}">
                                <span class="dashicons dashicons-yes"></span>
                                Guardar
                            </button>
                            <button class="button button-small wpai-btn-download" data-url="${image.url}">
                                <span class="dashicons dashicons-download"></span>
                                Descargar
                            </button>
                        </div>
                    </div>
                `);
                
                $results.append($card);
            });
        },
        
        saveImage: function(e) {
            const $btn = $(e.currentTarget);
            const imageUrl = $btn.data('url');
            const provider = $btn.data('provider') || '';
            const prompt = $btn.data('prompt') || '';

            if (!imageUrl) {
                this.showMessage(wpaiGenerator.i18n.error, 'error');
                return;
            }

            $btn.prop('disabled', true).html('<span class="dashicons dashicons-update spin"></span> Guardando...');

            $.ajax({
                url: wpaiGenerator.ajaxurl,
                type: 'POST',
                data: {
                    action: 'wpai_save_generated_image',
                    nonce: wpaiGenerator.nonce,
                    url: imageUrl,
                    provider: provider,
                    prompt: prompt
                },
                success: (response) => {
                    if (response.success) {
                        $btn.html('<span class="dashicons dashicons-yes"></span> ✓ Guardada')
                            .css('background', '#00a32a')
                            .css('color', '#fff');
                        this.showMessage(wpaiGenerator.i18n.saved, 'success');
                    } else {
                        $btn.prop('disabled', false).html('<span class="dashicons dashicons-yes"></span> Guardar');
                        this.showMessage(response.data?.message || wpaiGenerator.i18n.error, 'error');
                    }
                },
                error: () => {
                    $btn.prop('disabled', false).html('<span class="dashicons dashicons-yes"></span> Guardar');
                    this.showMessage(wpaiGenerator.i18n.error, 'error');
                }
            });
        },
        
        downloadImage: function(e) {
            const $btn = $(e.currentTarget);
            const imageUrl = $btn.data('url');
            
            // Crear link temporal para descarga
            const link = document.createElement('a');
            link.href = imageUrl;
            link.download = 'wpai-generated-' + Date.now() + '.png';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            $btn.html('<span class="dashicons dashicons-yes"></span> ✓ Descargada')
                .prop('disabled', true)
                .css('opacity', '0.6');
            
            this.showMessage(wpaiGenerator.i18n.downloaded, 'success');
        },
        
        loadHistory: function() {
            $.ajax({
                url: wpaiGenerator.ajaxurl,
                type: 'POST',
                data: {
                    action: 'wpai_get_prompt_history',
                    nonce: wpaiGenerator.nonce
                },
                success: (response) => {
                    if (response.success && response.data.history) {
                        this.displayHistory(response.data.history);
                    }
                }
            });
        },
        
        displayHistory: function(history) {
            const $list = $('#wpai-history-list');
            
            if (history.length === 0) {
                $list.html('<p class="wpai-history-empty">No hay prompts en el historial</p>');
                return;
            }
            
            $list.empty();
            
            history.forEach(item => {
                const date = new Date(item.timestamp * 1000);
                const dateStr = date.toLocaleDateString('es-ES', { 
                    day: '2-digit', 
                    month: 'short',
                    hour: '2-digit',
                    minute: '2-digit'
                });
                
                const $item = $(`
                    <div class="wpai-history-item" data-prompt="${this.escapeHtml(item.prompt)}">
                        <div class="wpai-history-item-prompt">${this.escapeHtml(item.prompt)}</div>
                        <div class="wpai-history-item-meta">
                            <span>📅 ${dateStr}</span>
                            <span>🖼️ ${item.image_count}</span>
                        </div>
                    </div>
                `);
                
                $list.append($item);
            });
        },
        
        loadPromptFromHistory: function(e) {
            const prompt = $(e.currentTarget).data('prompt');
            $('#wpai-prompt').val(prompt).focus();
        },
        
        clearHistory: function() {
            if (!confirm(wpaiGenerator.i18n.confirmClear)) {
                return;
            }
            
            $.ajax({
                url: wpaiGenerator.ajaxurl,
                type: 'POST',
                data: {
                    action: 'wpai_clear_prompt_history',
                    nonce: wpaiGenerator.nonce
                },
                success: (response) => {
                    if (response.success) {
                        this.showMessage(wpaiGenerator.i18n.historyCleared, 'success');
                        this.loadHistory();
                    }
                }
            });
        },
        
        showMessage: function(message, type) {
            // Usar notificaciones nativas de WordPress si está disponible
            if (window.wp && wp.data && wp.data.dispatch) {
                wp.data.dispatch('core/notices').createNotice(
                    type === 'error' ? 'error' : 'success',
                    message,
                    { isDismissible: true, type: 'snackbar' }
                );
            } else {
                // Fallback: mostrar en consola
                console.log(`[WPAI ${type.toUpperCase()}]`, message);
                alert(message);
            }
        },
        
        escapeHtml: function(text) {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return text.replace(/[&<>"']/g, m => map[m]);
        }
    };
    
    // Inicializar cuando el DOM esté listo
    $(document).ready(() => Generator.init());
    
})(jQuery);
