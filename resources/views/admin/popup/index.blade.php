@extends('admin.layout.app')
@section('toolbar')
    <a href="{{ route('admin.popup.add') }}" class="btn btn-sm btn-success">Add Popup</a>
@endsection
@section('header-Links')
    <a href="#">PopUps</a>
@endsection
@section('active', 'popup')

@section('content')
    <div class="card admin-card">
        <div class="card-body">
            @if(isset($popups) && count($popups))
                <div class="table-responsive">
                    <table class="table table-striped align-middle">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Desktop Image</th>
                                <th>Mobile Image</th>
                                <th>Link</th>
                                <th>Active</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($popups as $popupRow)
                                @php
                                    $popupModel = new \App\Models\Popup((array) $popupRow);
                                    $linkType = $popupModel->effectiveLinkType();
                                    $resolved = $popupModel->resolvedLink();
                                @endphp
                                <tr>
                                    <td>{{ $popupRow->id }}</td>
                                    <td>
                                        @if($popupRow->desktop_image)
                                            <img src="{{ asset($popupRow->desktop_image) }}" class="admin-thumb" style="max-width:120px;height:auto;" />
                                        @endif
                                    </td>
                                    <td>
                                        @if($popupRow->mobile_image)
                                            <img src="{{ asset($popupRow->mobile_image) }}" class="admin-thumb" style="max-width:80px;height:auto;" />
                                        @endif
                                    </td>
                                    <td style="max-width:240px;word-break:break-word;">
                                        @if($resolved === '')
                                            <span class="badge bg-secondary">No link</span>
                                        @else
                                            @if($linkType === 'internal')
                                                <span class="badge bg-info text-dark">Internal</span>
                                            @else
                                                <span class="badge bg-primary">Custom</span>
                                            @endif
                                            <a href="{{ $resolved }}" target="_blank" rel="noopener" class="d-block mt-1">{{ $resolved }}</a>
                                            @if($popupModel->buttonLabel() !== '')
                                                <small class="text-muted d-block mt-1">Button: {{ $popupModel->buttonLabel() }}</small>
                                            @endif
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge {{ $popupRow->active ? 'bg-success' : 'bg-secondary' }}">{{ $popupRow->active ? 'Yes' : 'No' }}</span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="{{ route('admin.popup.edit', ['popup_id' => $popupRow->id]) }}" class="btn btn-sm btn-primary">Edit</a>
                                        <a href="{{ route('admin.popup.del', ['popup_id' => $popupRow->id]) }}" class="btn btn-sm btn-danger" onclick="return confirm('Delete this popup?')">Delete</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="alert alert-info mb-0">No popups found. <a href="{{ route('admin.popup.add') }}">Add one</a>.</div>
            @endif
        </div>
    </div>
@endsection
