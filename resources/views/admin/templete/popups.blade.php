@if(count($popups))
<style>
    .site-popup-modal .site-popup-dialog { max-height: calc(100vh - 1.5rem); margin: 0.75rem auto; }
    .site-popup-modal .modal-content { max-height: calc(100vh - 1.5rem); display: flex; flex-direction: column; overflow: hidden; border: 0; border-radius: 14px; background: #fffdf9; }
    .site-popup-modal .modal-header { flex-shrink: 0; padding: 12px 16px 0; border: 0; }
    .site-popup-modal .modal-body { flex: 1 1 auto; min-height: 0; overflow-y: auto; -webkit-overflow-scrolling: touch; padding: 8px 16px 16px; }
    .site-popup-modal .site-popup-footer { flex-shrink: 0; position: sticky; bottom: 0; z-index: 2; background: #fffdf9; border-top: 1px solid #dcd6cb; padding: 12px 16px; }
    .site-popup-modal .site-popup-btn { min-width: 180px; max-width: 100%; }
    .site-popup-modal .site-popup-img { max-width: 100%; height: auto; }
    @media (max-width: 575.98px) {
        .site-popup-modal .site-popup-dialog { margin: 0.5rem; max-height: calc(100vh - 1rem); }
        .site-popup-modal .modal-content { max-height: calc(100vh - 1rem); border-radius: 12px; }
        .site-popup-modal .site-popup-btn { width: 100%; }
    }
</style>
@endif
@foreach($popups as $popup)
    @php
        $popupLink = $popup->resolvedLink();
        $popupInternal = $popup->effectiveLinkType() === \App\Models\Popup::LINK_INTERNAL;
        $popupButtonLabel = $popup->buttonLabel();
    @endphp
    <!-- Bootstrap modal for popup {{ $popup->id }} -->
    <div class="modal fade site-popup-modal" id="sitePopupModal{{ $popup->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg site-popup-dialog">
            <div class="modal-content">
                <div class="modal-header border-0">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
                    <picture>
                        @if(!empty($popup->mobile_image))
                            <source media="(max-width:600px)" srcset="{{ asset($popup->mobile_image) }}">
                        @endif
                        @if(!empty($popup->desktop_image))
                            <img src="{{ asset($popup->desktop_image) }}" alt="popup" class="img-fluid site-popup-img" style="cursor:{{ $popupLink !== '' ? 'pointer' : 'default' }};" data-link="{{ $popupLink }}" data-internal="{{ $popupInternal ? '1' : '0' }}">
                        @else
                            @if(!empty($popup->mobile_image))
                                <img src="{{ asset($popup->mobile_image) }}" alt="popup" class="img-fluid site-popup-img" style="cursor:{{ $popupLink !== '' ? 'pointer' : 'default' }};" data-link="{{ $popupLink }}" data-internal="{{ $popupInternal ? '1' : '0' }}">
                            @endif
                        @endif
                    </picture>
                </div>
                @if($popupLink !== '' && $popupButtonLabel !== '')
                <div class="modal-footer site-popup-footer justify-content-center border-0">
                    <a href="{{ $popupLink }}" target="{{ $popupInternal ? '_self' : '_blank' }}" class="btn btn-primary site-popup-btn">{{ $popupButtonLabel }}</a>
                </div>
                @endif
            </div>
        </div>
    </div>
@endforeach

<script>
    document.addEventListener('DOMContentLoaded', function(){
        // If bootstrap is available, create Modal instances and show them sequentially
        if(typeof bootstrap !== 'undefined'){
            const modalEls = Array.from(document.querySelectorAll('.site-popup-modal'));
            const modals = modalEls.map(el => new bootstrap.Modal(el, {keyboard:true}));
            let idx = 0;
            function showNext(){
                if(idx >= modals.length) return;
                const el = modalEls[idx];
                const m = modals[idx];
                el.addEventListener('hidden.bs.modal', function handler(){
                    el.removeEventListener('hidden.bs.modal', handler);
                    idx++;
                    showNext();
                });
                m.show();
            }
            if(modals.length > 0) showNext();
        }

        // Click on popup image opens the configured link (same tab for internal, new tab for custom)
        document.addEventListener('click', function(e){
            const img = e.target.closest('.site-popup-img');
            if(img && img.dataset.link){
                const link = img.dataset.link;
                if(link && link.trim() !== ''){
                    if(img.dataset.internal === '1'){
                        window.location.href = link;
                    } else {
                        window.open(link, '_blank');
                    }
                }
            }
        });
    });
</script>
