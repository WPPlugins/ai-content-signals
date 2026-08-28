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
            // Everything that lands inside an attribute goes through escAttr(),
            // everything that lands between tags through escHtml(). Uniform rule
            // on purpose: "all attributes are escaped" is auditable at a glance,
            // "all but this one, which I know is a number" is not. And escaped at
            // the point of output, not on assignment, so the guarantee is visible
            // on the line that writes the attribute.
            var index = Date.now();
            var html = '<div class="ayudawp-acs-custom-bot-row">' +
                '<input type="text" name="ayudawp_acs_settings[custom_bots][' + escAttr(index) + '][name]" placeholder="' + escAttr(ayudawpAcsL10n.botUserAgentPlaceholder) + '">' +
                '<select name="ayudawp_acs_settings[custom_bots][' + escAttr(index) + '][search]">' +
                '<option value="">' + escHtml(ayudawpAcsL10n.searchGlobal) + '</option>' +
                '<option value="yes">' + escHtml(ayudawpAcsL10n.searchYes) + '</option>' +
                '<option value="no">' + escHtml(ayudawpAcsL10n.searchNo) + '</option>' +
                '</select>' +
                '<select name="ayudawp_acs_settings[custom_bots][' + escAttr(index) + '][ai_input]">' +
                '<option value="">' + escHtml(ayudawpAcsL10n.aiInputGlobal) + '</option>' +
                '<option value="yes">' + escHtml(ayudawpAcsL10n.aiInputYes) + '</option>' +
                '<option value="no">' + escHtml(ayudawpAcsL10n.aiInputNo) + '</option>' +
                '</select>' +
                '<select name="ayudawp_acs_settings[custom_bots][' + escAttr(index) + '][ai_train]">' +
                '<option value="">' + escHtml(ayudawpAcsL10n.aiTrainGlobal) + '</option>' +
                '<option value="yes">' + escHtml(ayudawpAcsL10n.aiTrainYes) + '</option>' +
                '<option value="no">' + escHtml(ayudawpAcsL10n.aiTrainNo) + '</option>' +
                '</select>' +
                '<button type="button" class="button ayudawp-acs-remove-bot">' + escHtml(ayudawpAcsL10n.remove) + '</button>' +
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

    /* ============================
     * Escaping helpers
     * ============================ */

    /**
     * Escape for text position, between tags.
     *
     * Built on the DOM, which does NOT encode quotes. That is fine here and only
     * here: a quote between tags is just a quote. Never use this inside an
     * attribute, use escAttr() instead. That exact confusion was CVE-2026-81754
     * in Vigilante.
     */
    function escHtml(str) {
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }

    /**
     * Escape for attribute position, inside quotes.
     *
     * Encodes both quote characters, which is what lets a value sit inside
     * value="..." without being able to close it. String() first, so a number
     * (the row index) goes through the same door as everything else.
     */
    function escAttr(str) {
        return String(str).replace(/[&"'<>]/g, function(m) {
            return { '&': '&amp;', '"': '&quot;', "'": '&#39;', '<': '&lt;', '>': '&gt;' }[m];
        });
    }

})(jQuery);