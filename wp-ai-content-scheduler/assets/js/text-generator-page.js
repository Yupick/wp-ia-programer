(function($){
    'use strict';

    const TextGen = {
        init(){
            $('#wpai-btn-generate-text').on('click', () => this.generate());
        },
        generate(){
            const prompt = ($('#wpai-text-prompt').val() || '').trim();
            const model = $('#wpai-text-model').val();
            const temperature = parseFloat($('#wpai-text-temperature').val() || '0.7');

            if(!prompt){
                this.showMessage(wpaiTextGen.i18n.promptRequired, 'error');
                return;
            }

            this.showMessage(wpaiTextGen.i18n.generating, 'info');
            $('#wpai-btn-generate-text').prop('disabled', true);

            $.ajax({
                url: wpaiTextGen.ajaxurl,
                type: 'POST',
                data: {
                    action: 'wpai_generate_text',
                    nonce: wpaiTextGen.nonce,
                    prompt: prompt,
                    model: model,
                    temperature: temperature
                },
                success: (response) => {
                    if(response.success){
                        $('#wpai-text-output').val(response.data.text);
                        this.showMessage(wpaiTextGen.i18n.success, 'success');
                    } else {
                        this.showMessage(response.data?.message || wpaiTextGen.i18n.error, 'error');
                    }
                },
                error: () => this.showMessage(wpaiTextGen.i18n.error, 'error'),
                complete: () => $('#wpai-btn-generate-text').prop('disabled', false)
            });
        },
        showMessage(msg, type){
            const $bar = $('#wpai-text-msg');
            if(!$bar.length){
                $('<div id="wpai-text-msg" class="notice"></div>').insertBefore('.wpai-generator-container');
            }
            $('#wpai-text-msg')
                .removeClass('notice-error notice-success notice-info')
                .addClass(type === 'error' ? 'notice-error' : type === 'success' ? 'notice-success' : 'notice-info')
                .text(msg)
                .show();
        }
    };

    $(function(){ TextGen.init(); });
})(jQuery);
