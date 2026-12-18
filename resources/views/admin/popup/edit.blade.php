@extends('admin.layout.app')
@section('header-Links')
    <a href="{{ route('admin.popup.index') }}">PopUps</a>
    <a href="#">Edit Popup</a>
@endsection
@section('active', 'popup')

@section('content')
<div class="card admin-card">
    <div class="card-body">
        @php
            $effectiveType = $popup->effectiveLinkType();
            $currentLink = trim((string) ($popup->link ?? ''));
            $linkType = old('link_type', $effectiveType);
            $link = old('link', $currentLink);
            $linkText = old('link_text', $popup->link_text ?? '');
            if ($linkType === 'internal' && !in_array($link, array_values(\App\Models\Popup::internalLinks()), true)) {
                $link = '';
            }
        @endphp
        <form action="{{ route('admin.popup.edit', ['popup_id' => $popup->id]) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Desktop Image</label>
                        <input type="file" name="desktop_image" class="form-control photo" accept="image/*"  data-default-file="{{ asset($popup->desktop_image) }}" />
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Mobile Image</label>
                        <input type="file" name="mobile_image" class="form-control photo" accept="image/*" data-default-file="{{ asset($popup->mobile_image) }}" />
                    </div>
                </div>

                @include('admin.popup._link_fields', ['linkType' => $linkType, 'link' => $link, 'linkText' => $linkText])

                <div class="col-md-4">
                    <div class="form-group">
                        <label class="d-block">Status</label>
                        <div class="form-check">
                            <input type="checkbox" name="active" class="form-check-input" id="popup_active" {{ $popup->active ? 'checked' : '' }} />
                            <label class="form-check-label" for="popup_active">Active</label>
                        </div>
                    </div>
                </div>
            </div>
            @if (isset($errors) && $errors->any())
                <div class="alert alert-danger mt-3 mb-0">
                    <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            <div class="mt-3 d-flex gap-2">
                <button class="btn btn-primary">Save</button>
                <a href="{{ route('admin.popup.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
