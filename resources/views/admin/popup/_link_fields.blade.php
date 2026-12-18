@php
    $internalLinks = \App\Models\Popup::internalLinks();
    $linkType = $linkType ?? \App\Models\Popup::LINK_NONE;
    $link = $link ?? '';
    $linkText = $linkText ?? '';
@endphp

<div class="col-md-8">
    <div class="mb-3">
        <label for="link_type">Link Type</label>
        <select name="link_type" id="link_type" class="form-select">
            <option value="" {{ $linkType === '' ? 'selected' : '' }}>No link</option>
            <option value="internal" {{ $linkType === 'internal' ? 'selected' : '' }}>Internal page</option>
            <option value="custom" {{ $linkType === 'custom' ? 'selected' : '' }}>Custom URL</option>
        </select>
        <small class="text-muted">Optional. Leave as "No link" to show the popup without a link.</small>
    </div>

    <div class="mb-3" id="internal_link_wrap" style="display: none;">
        <label for="internal_link_choice">Internal Page</label>
        <select id="internal_link_choice" class="form-select">
            @foreach ($internalLinks as $label => $path)
                <option value="{{ $path }}" {{ $link === $path ? 'selected' : '' }}>{{ $label }} ({{ $path }})</option>
            @endforeach
        </select>
    </div>

    <div class="mb-3" id="custom_link_wrap" style="display: none;">
        <label for="custom_link_value">Custom URL</label>
        <input type="text" id="custom_link_value" class="form-control"
            placeholder="https://example.com/page" value="{{ $link }}">
        <small class="text-muted">Use a full http(s) URL or a local path starting with /.</small>
    </div>

    <div class="mb-3" id="link_text_wrap" style="display: none;">
        <label for="popup_link_text">Button text (optional)</label>
        <input type="text" name="link_text" id="popup_link_text" class="form-control" maxlength="100"
            value="{{ $linkText }}" placeholder="Leave empty for automatic text">
        <small class="text-muted">Shown on the popup button. Leave empty to use destination-based text automatically.</small>
    </div>

    <input type="hidden" name="link" id="popup_link" value="">
</div>

<script>
    (function () {
        var typeSelect = document.getElementById('link_type');
        var internalWrap = document.getElementById('internal_link_wrap');
        var customWrap = document.getElementById('custom_link_wrap');
        var textWrap = document.getElementById('link_text_wrap');
        var textInput = document.getElementById('popup_link_text');
        var internalSelect = document.getElementById('internal_link_choice');
        var customInput = document.getElementById('custom_link_value');
        var hidden = document.getElementById('popup_link');

        function sync() {
            var type = typeSelect.value;
            internalWrap.style.display = type === 'internal' ? '' : 'none';
            customWrap.style.display = type === 'custom' ? '' : 'none';
            textWrap.style.display = type === '' ? 'none' : '';
            textInput.disabled = type === '';

            if (type === 'internal') {
                hidden.value = internalSelect.value;
            } else if (type === 'custom') {
                hidden.value = customInput.value.trim();
            } else {
                hidden.value = '';
            }
        }

        typeSelect.addEventListener('change', sync);
        internalSelect.addEventListener('change', sync);
        customInput.addEventListener('input', sync);
        sync();
    })();
</script>
