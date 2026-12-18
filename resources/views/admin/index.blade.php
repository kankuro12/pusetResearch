@extends('admin.layout.app')
@section('active', 'dashboard')
@section('content')
    @php $statuses = submissionStatues(); @endphp

    <div class="admin-page-head">
        <h1>Journal desk</h1>
        <p>Overview of issues, articles, submissions, and team access for {{ config('app.name') }}.</p>
    </div>

    <div class="admin-stat-grid">
        <a href="{{ route('admin.book.index') }}" class="admin-stat-card">
            <span class="admin-stat-value">{{ $stats['books'] }}</span>
            <span class="admin-stat-label">Issues</span>
        </a>
        <a href="{{ route('admin.book.index') }}" class="admin-stat-card">
            <span class="admin-stat-value">{{ $stats['articles'] }}</span>
            <span class="admin-stat-label">Articles</span>
        </a>
        <a href="{{ route('admin.author.index') }}" class="admin-stat-card">
            <span class="admin-stat-value">{{ $stats['authors'] }}</span>
            <span class="admin-stat-label">Authors</span>
        </a>
        <a href="{{ route('admin.submission.index') }}" class="admin-stat-card">
            <span class="admin-stat-value">{{ $stats['submissions'] }}</span>
            <span class="admin-stat-label">Submissions</span>
            <span class="admin-stat-note">{{ $stats['pending_submissions'] }} pending</span>
        </a>
        <a href="{{ route('admin.users.index') }}" class="admin-stat-card">
            <span class="admin-stat-value">{{ $stats['users'] }}</span>
            <span class="admin-stat-label">Users</span>
        </a>
        <a href="{{ route('admin.team.index') }}" class="admin-stat-card">
            <span class="admin-stat-value">{{ $stats['team'] }}</span>
            <span class="admin-stat-label">Editorial teams</span>
        </a>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card admin-card h-100">
                <div class="card-body">
                    <h5 class="mb-3">Quick actions</h5>
                    <div class="admin-quick-links">
                        <a href="{{ route('admin.book.add') }}" class="btn btn-primary">Add issue</a>
                        <a href="{{ route('admin.author.add') }}" class="btn btn-outline-primary">Add author</a>
                        <a href="{{ route('admin.submission.index') }}" class="btn btn-outline-primary">Review submissions</a>
                        <a href="{{ route('admin.users.create') }}" class="btn btn-outline-primary">Create user</a>
                        <a href="{{ route('admin.popup.add') }}" class="btn btn-outline-primary">Add popup</a>
                        <a href="{{ route('admin.message.add') }}" class="btn btn-outline-primary">Add message</a>
                        <a href="{{ route('admin.guideline.add') }}" class="btn btn-outline-primary">Add guideline</a>
                        <a href="{{ route('admin.mcp-tokens.index') }}" class="btn btn-outline-primary">MCP tokens</a>
                        <a href="{{ route('admin.manual.index') }}" class="btn btn-outline-primary">Admin manual</a>
                        <a href="{{ route('admin.setting.index') }}" class="btn btn-light">Settings</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card admin-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="mb-0">Recent submissions</h5>
                        <a href="{{ route('admin.submission.index') }}" class="small text-decoration-none">View all</a>
                    </div>
                    @if(count($recentSubmissions))
                        <div class="list-group list-group-flush">
                            @foreach($recentSubmissions as $submission)
                                <div class="list-group-item px-0 d-flex justify-content-between align-items-start gap-2 admin-recent-item">
                                    <div class="min-w-0" style="min-width:0;">
                                        <div class="admin-recent-title">{{ $submission->title }}</div>
                                        <small class="text-muted">{{ $submission->created_at }}</small>
                                    </div>
                                    <span class="badge bg-secondary flex-shrink-0">{{ $statuses[$submission->status] ?? 'Unknown' }}</span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-muted mb-0">No submissions have been received yet.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
