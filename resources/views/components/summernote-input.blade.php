@props(['id', 'name', 'value' => '', 'height' => 200, 'placeholder' => 'Type here...'])

@php
    $uniqueId = 'sn_' . preg_replace('/[^a-z0-9]/i', '_', $id) . '_' . substr(md5($id . $name), 0, 6);
@endphp

{{-- Hidden input submitted with the form --}}
<input type="hidden" name="{{ $name }}" id="{{ $id }}_hidden" value="{{ old($name, $value) }}">

{{-- Summernote container --}}
<div id="{{ $uniqueId }}">{{ old($name, $value) }}</div>

<script>
(function () {
    var edId = '{{ $uniqueId }}';
    var inId = '{{ $id }}_hidden';
    var h    = {{ (int) $height }};
    var ph   = '{{ addslashes($placeholder) }}';

    function init() {
        if (typeof jQuery === 'undefined' || typeof jQuery.fn.summernote === 'undefined') {
            return setTimeout(init, 100);
        }
        var $ed  = $('#' + edId);
        var $inp = $('#' + inId);

        if ($ed.data('sn-ready')) return;
        $ed.data('sn-ready', true);

        $ed.summernote({
            placeholder: ph,
            tabsize: 2,
            height: h,
            toolbar: [
                ['style',  ['style']],
                ['font',   ['bold', 'underline', 'italic', 'clear']],
                ['para',   ['ul', 'ol', 'paragraph']],
                ['table',  ['table']],
                ['insert', ['link']],
                ['view',   ['fullscreen', 'codeview']],
            ],
            callbacks: {
                onChange: function (contents) { $inp.val(contents); }
            }
        });

        var initial = $inp.val() || $ed.text() || '';
        if (initial) $ed.summernote('code', initial);

        $ed.closest('form').off('submit.sn_' + edId)
           .on('submit.sn_' + edId, function () {
               $inp.val($ed.summernote('code'));
           });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        setTimeout(init, 50);
    }
})();
</script>
