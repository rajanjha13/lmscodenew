/**
 * Theme options page: Spectrum color pickers with hex input (inputs use .theme-spectrum-input).
 * Safe on other admin pages: no matching elements, no-op.
 */
(function ($) {
    var compactPalette = [
        ['#000000', '#444444', '#666666', '#999999', '#cccccc', '#eeeeee', '#f7f7fb', '#ffffff'],
        ['#ff0000', '#ff9900', '#ffff00', '#00ff00', '#00ffff', '#0000ff', '#9900ff', '#ff00ff'],
        ['#4d4a81', '#5fc5ff', '#3ac0da', '#f62d51', '#38761d', '#0b5394', '#674ea7', '#e69138']
    ];

    function bindThemeSpectrum($input) {
        if (!$input.length || typeof $.fn.spectrum !== 'function') {
            return;
        }
        var initial = ($input.val() || '').trim() || ($input.data('default') || '#4d4a81');
        $input.spectrum({
            color: initial,
            preferredFormat: 'hex',
            showInput: true,
            allowEmpty: false,
            showPalette: true,
            showPaletteOnly: false,
            palette: compactPalette,
            change: function (c) {
                if (c) {
                    $input.val(c.toHexString());
                }
            },
            move: function (c) {
                if (c) {
                    $input.val(c.toHexString());
                }
            }
        });
    }

    $(function () {
        $('.theme-spectrum-input').each(function () {
            bindThemeSpectrum($(this));
        });
    });

    window.nexSyncThemeSpectrumHex = function () {
        $('.theme-spectrum-input').each(function () {
            var $el = $(this);
            try {
                var tc = $el.spectrum('get');
                if (tc) {
                    $el.val(tc.toHexString());
                }
            } catch (e) {}
        });
    };
})(jQuery);
