/**
 * AI Content Signals AyudaWP - Admin JavaScript
 * Handles dynamic custom bot management in the settings page
 * @package AIContentSignals
 * @since 1.0.0
 */

(function($) {
    'use strict';

    $(document).ready(function() {
        
        // Add custom bot
        $('#ayudawp-acs-add-bot').on('click', function() {
            var index = Date.now();
            var html = '<div class="ayudawp-acs-custom-bot-row">' +
                '<input type="text" name="ayudawp_acs_settings[custom_bots][' + index + '][name]" placeholder="' + ayudawpAcsL10n.botUserAgentPlaceholder + '">' +
                '<select name="ayudawp_acs_settings[custom_bots][' + index + '][search]">' +
                '<option value="">' + ayudawpAcsL10n.searchGlobal + '</option>' +
                '<option value="yes">' + ayudawpAcsL10n.searchYes + '</option>' +
                '<option value="no">' + ayudawpAcsL10n.searchNo + '</option>' +
                '</select>' +
                '<select name="ayudawp_acs_settings[custom_bots][' + index + '][ai_input]">' +
                '<option value="">' + ayudawpAcsL10n.aiInputGlobal + '</option>' +
                '<option value="yes">' + ayudawpAcsL10n.aiInputYes + '</option>' +
                '<option value="no">' + ayudawpAcsL10n.aiInputNo + '</option>' +
                '</select>' +
                '<select name="ayudawp_acs_settings[custom_bots][' + index + '][ai_train]">' +
                '<option value="">' + ayudawpAcsL10n.aiTrainGlobal + '</option>' +
                '<option value="yes">' + ayudawpAcsL10n.aiTrainYes + '</option>' +
                '<option value="no">' + ayudawpAcsL10n.aiTrainNo + '</option>' +
                '</select>' +
                '<button type="button" class="button ayudawp-acs-remove-bot">' + ayudawpAcsL10n.remove + '</button>' +
                '</div>';
            $('#ayudawp-acs-custom-bots').append(html);
        });

        // Remove custom bot
        $(document).on('click', '.ayudawp-acs-remove-bot', function() {
            $(this).closest('.ayudawp-acs-custom-bot-row').remove();
        });

        // Confirm restore defaults
        $('#ayudawp-acs-restore-form').on('submit', function(e) {
            if ( ! confirm( ayudawpAcsL10n.confirmRestore ) ) {
                e.preventDefault();
            }
        });
        
    });

})(jQuery);