(function($) {
    'use strict';

    const WPAISettings = {
        init() {
            // Inicializar estado visual según valores guardados
            this.initToggleStates();
            // Vincular eventos de cambio
            this.bindProviderChange();
        },

        /**
         * Inicializar el estado de visibilidad de campos según valores actuales
         */
        initToggleStates() {
            this.toggleProviderSettings();
            this.toggleImageProvider();
        },

        /**
         * Mostrar/ocultar configuración según proveedor de IA seleccionado
         */
        toggleProviderSettings() {
            const provider = $('#wpai-ai-provider').val();
            console.log('toggleProviderSettings - provider:', provider);
            
            if (provider === 'groq') {
                // Groq seleccionado: ocultar OpenAI, mostrar Groq
                $('#wpai-openai-settings').addClass('wpai-hidden');
                $('#wpai-groq-settings').removeClass('wpai-hidden');
            } else {
                // OpenAI seleccionado: mostrar OpenAI, ocultar Groq
                $('#wpai-openai-settings').removeClass('wpai-hidden');
                $('#wpai-groq-settings').addClass('wpai-hidden');
            }
        },

        /**
         * Mostrar/ocultar API key según proveedor de imágenes seleccionado
         */
        toggleImageProvider() {
            const provider = $('#wpai-image-provider').val();
            console.log('toggleImageProvider - provider:', provider);
            
            // Mostrar API Key de Unsplash solo si está seleccionado
            if (provider === 'unsplash') {
                $('#wpai-unsplash-settings').removeClass('wpai-hidden');
            } else {
                $('#wpai-unsplash-settings').addClass('wpai-hidden');
            }
        },

        /**
         * Manejar cambio de proveedor de IA - actualizar modelos dinámicamente
         */
        bindProviderChange() {
            const self = this;
            
            // Evento al cambiar el selector de proveedor de IA
            $('#wpai-ai-provider').on('change', function() {
                console.log('Proveedor IA cambiado a:', $(this).val());
                
                // Primero: mostrar/ocultar campos de API key
                self.toggleProviderSettings();
                
                // Esperar un pequeño delay para que los campos se hayan actualizado
                setTimeout(() => {
                    // Segundo: obtener la API key del campo ahora visible
                    self.updateAvailableModels();
                }, 300);
            });

            // Evento al cambiar el proveedor de imágenes
            $('#wpai-image-provider').on('change', function() {
                console.log('Proveedor imagen cambiado a:', $(this).val());
                self.toggleImageProvider();
            });

            // Evento cuando se cambia el valor de las API keys - también actualizar modelos
            $('#wpai-openai-key, #wpai-groq-key').on('change', function() {
                const provider = $('#wpai-ai-provider').val();
                const apiKey = $(this).val();
                
                // Solo actualizar si la API key que cambió es la del proveedor actual
                if ((provider === 'groq' && $(this).attr('id') === 'wpai-groq-key') ||
                    (provider === 'openai' && $(this).attr('id') === 'wpai-openai-key')) {
                    self.updateAvailableModels();
                }
            });
        },

        /**
         * Actualizar dinámicamente la lista de modelos disponibles
         */
        updateAvailableModels() {
            const provider = $('#wpai-ai-provider').val();
            
            // Obtener la API key del campo visible actual
            let apiKey = '';
            if (provider === 'groq') {
                apiKey = $('#wpai-groq-key').val();
            } else {
                apiKey = $('#wpai-openai-key').val();
            }
            
            console.log('updateAvailableModels - provider:', provider, 'apiKey:', apiKey ? '***' : 'sin API Key');
            
            // Si no hay API key, no actualizar (los modelos por defecto ya están)
            if (!apiKey) {
                console.log('Sin API Key configurada, usando modelos por defecto');
                return;
            }

            $.ajax({
                url: wpaiAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'wpai_get_available_models',
                    nonce: wpaiAdmin.nonce,
                    provider: provider,
                    api_key: apiKey
                },
                success: (response) => {
                    console.log('Respuesta AJAX modelos:', response);
                    if (response.success && response.data && response.data.models) {
                        this.updateModelSelect(response.data.models, response.data.current);
                    }
                },
                error: (error) => {
                    console.error('Error actualizando modelos:', error);
                }
            });
        },

        /**
         * Actualizar el dropdown de modelos
         */
        updateModelSelect(models, currentModel) {
            const $select = $('#wpai-ai-model');
            const currentValue = $select.val();
            
            console.log('updateModelSelect - modelos recibidos:', models);
            
            // Limpiar opciones anteriores
            $select.empty();
            
            // Agregar nuevas opciones
            for (const [key, label] of Object.entries(models)) {
                const isSelected = currentModel === key || currentValue === key;
                $select.append(`<option value="${key}" ${isSelected ? 'selected' : ''}>${label}</option>`);
            }
            
            console.log('Modelos actualizados en dropdown');
        }
    };

    $(document).ready(function() {
        WPAISettings.init();
    });

})(jQuery);
