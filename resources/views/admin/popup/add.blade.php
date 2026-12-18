@extends('admin.layout.app')
@section('header-Links')
    <a href="{{ route('admin.popup.index') }}">PopUps</a>
    <a href="#">Add Popup</a>
@endsection
@section('active', 'popup')
@section('content')
<div class="card admin-card">
    <div class="card-body">
        <form action="{{ route('admin.popup.add') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Desktop Image</label>
                        <input type="file" name="desktop_image" class="form-control photo" accept="image/*" />
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Mobile Image</label>
                        <input type="file" name="mobile_image" class="form-control photo" accept="image/*" />
                    </div>
                </div>

                @include('admin.popup._link_fields', ['linkType' => old('link_type', ''), 'link' => old('link', ''), 'linkText' => old('link_text', '')])

                <div class="col-md-4">
                    <div class="form-group">
                        <label class="d-block">Status</label>
                        <div class="form-check">
                            <input type="checkbox" name="active" class="form-check-input" id="popup_active" />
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
