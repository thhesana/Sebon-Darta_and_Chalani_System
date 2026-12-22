{{-- Shared report scripts: BS date pickers, searchable dropdowns, CSV export, submit feedback --}}
<script src="{{ asset('vendor/nepali-datepicker/5.0.6/nepali.datepicker.v5.0.6.min.js') }}"></script>
<script src="{{ asset('js/bs-date.js') }}?v={{ filemtime(public_path('js/bs-date.js')) }}"></script>
<script src="{{ asset('vendor/jquery/3.7.1/jquery.min.js') }}"></script>
<script src="{{ asset('vendor/select2/4.1.0-rc.0/select2.min.js') }}"></script>
<script>
(function ($) {
    'use strict';

    // Searchable dropdowns
    $('.rpt select.rpt-select').each(function () {
        var $s = $(this);
        var opts = { placeholder: $s.data('placeholder') || '— All —', allowClear: true, width: '100%' };

        // Office list: English name with Nepali name underneath; search both
        if ($s.is('[data-bilingual]')) {
            opts.templateResult = function (d) {
                if (!d.id) return d.text;
                var eng = $(d.element).data('eng') || '', nep = $(d.element).data('nep') || '';
                var w = $('<div style="line-height:1.35;padding:2px 0"></div>');
                if (eng) $('<div style="font-weight:500"></div>').text(eng).appendTo(w);
                if (nep) $('<div class="nep" style="font-size:12px;color:#64748b"></div>').text(nep).appendTo(w);
                return w;
            };
            opts.templateSelection = function (d) {
                if (!d.id) return d.text;
                var eng = $(d.element).data('eng') || d.text, nep = $(d.element).data('nep') || '';
                return nep ? eng + ' — ' + nep : eng;
            };
            opts.matcher = function (params, d) {
                if (!params.term || !params.term.trim()) return d;
                var t = params.term.toLowerCase();
                var hay = [($(d.element).data('eng') || ''), ($(d.element).data('nep') || ''), (d.text || '')].join(' ').toLowerCase();
                return hay.indexOf(t) > -1 ? d : null;
            };
        }
        $s.select2(opts);
    });

    // Submit feedback (prevents double submit, shows progress)
    $('.rpt form[data-rpt-form]').on('submit', function () {
        var $b = $(this).find('button[type=submit]');
        $b.prop('disabled', true).html('⏳ Searching…');
    });

    // Export visible report table to CSV (opens in Excel, keeps Nepali text)
    $('[data-export-csv]').on('click', function () {
        var table = document.querySelector('.rpt-table');
        if (!table) return;
        var lines = [];
        table.querySelectorAll('tr').forEach(function (tr) {
            var cells = [];
            tr.querySelectorAll('th, td').forEach(function (c) {
                if (c.hasAttribute('data-no-export')) return;
                var v = c.hasAttribute('data-csv') ? c.getAttribute('data-csv') : c.innerText;
                v = (v || '').replace(/\s*\n\s*/g, ' ').trim();
                cells.push('"' + v.replace(/"/g, '""') + '"');
            });
            if (cells.length) lines.push(cells.join(','));
        });
        var blob = new Blob(['﻿' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8' });
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = this.getAttribute('data-export-csv') || 'report.csv';
        document.body.appendChild(a);
        a.click();
        setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
    });
})(jQuery.noConflict(true));
</script>
