@props(['id', 'name', 'value' => ''])

@php
    $wireModel = $attributes->wire('model')->value();
    $uniqueId  = 'sn_' . preg_replace('/[^a-z0-9]/i', '_', $id) . '_' . substr(md5($id . $name), 0, 6);
@endphp

{{-- Hidden input submitted with the form --}}
<input type="hidden"
       name="{{ $name }}"
       id="{{ $id }}_input"
       @if($wireModel) wire:model="{{ $wireModel }}" @else value="{{ old($name, $value) }}" @endif>

{{-- Summernote editor container --}}
<div id="{{ $uniqueId }}">{{ old($name, $value) }}</div>

<script>
(function () {
    var edId  = '{{ $uniqueId }}';
    var inId  = '{{ $id }}_input';
    var wm    = {{ $wireModel ? 'true' : 'false' }};

    function init() {
        if (typeof jQuery === 'undefined' || typeof jQuery.fn.summernote === 'undefined') {
            return setTimeout(init, 100);
        }
        var $ed  = $('#' + edId);
        var $inp = $('#' + inId);

        if ($ed.data('sn-ready')) return;
        $ed.data('sn-ready', true);

        $ed.summernote({
            placeholder: 'Type here...',
            tabsize: 2,
            height: 250,
            toolbar: [
                ['style',  ['style']],
                ['font',   ['bold', 'underline', 'italic', 'clear']],
                ['para',   ['ul', 'ol', 'paragraph']],
                ['table',  ['table']],
                ['insert', ['link']],
                ['view',   ['fullscreen', 'codeview']],
            ],
            callbacks: {
                onChange: function (contents) {
                    $inp.val(contents);
                    if (wm) {
                        var el = document.getElementById(inId);
                        if (el) el.dispatchEvent(new Event('input'));
                    }
                }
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
