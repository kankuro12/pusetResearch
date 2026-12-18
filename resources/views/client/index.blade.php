@extends('client.layout.app')
@section('active', 'dashboard')
@section('title', 'Dashboard')
@section('content')
    @php
        $statuses = submissionStatues();
    @endphp

    <div class="client-page-head-row">
        <div class="client-page-head">
            <h1>Welcome back, {{ $user->name }}</h1>
            <p>Track your manuscript submissions and keep your author profile up to date.</p>
        </div>
        <div class="client-page-actions">
            <a href="{{ route('client.submission.add') }}" class="btn btn-primary">New submission</a>
            <a href="{{ route('client.submission.index') }}" class="btn btn-outline-primary">View all submissions</a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <section class="card client-card h-100">
                <div class="card-body">
                    <div class="client-card-head">
                        <h2>Recent submissions</h2>
                        <a href="{{ route('client.submission.index') }}" class="client-link">View all</a>
                    </div>

                    @if($submissions->count())
                        <div class="client-submission-list">
                            @foreach($submissions as $submission)
                                <div class="client-submission-item">
                                    <div class="client-min-0">
                                        <div class="client-submission-title">{{ $submission->title }}</div>
                                        <div class="client-submission-meta">
                                            Submitted {{ date('M j, Y', strtotime($submission->created_at)) }}
                                        </div>
                                        @if(!empty($submission->description))
                                            <div class="client-submission-desc">{{ \Illuminate\Support\Str::limit($submission->description, 120) }}</div>
                                        @endif
                                    </div>
                                    <div class="client-submission-side">
                                        <span class="client-status status-{{ $submission->status }}">
                                            {{ $statuses[$submission->status] ?? 'Unknown' }}
                                        </span>
                                        <div class="client-submission-actions">
                                            @if($submission->file_id)
                                                <a href="{{ route('client.file', ['id' => $submission->file_id]) }}" target="_blank" class="btn btn-sm btn-light">View file</a>
                                            @endif
                                            @if($submission->status < 2)
                                                <a href="{{ route('client.submission.edit', ['id' => $submission->id]) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="client-empty">
                            <strong>No submissions yet</strong>
                            Your uploaded manuscripts will appear here with their review status. Submit a PDF or Word document to get started.
                            <div class="mt-3">
                                <a href="{{ route('client.submission.add') }}" class="btn btn-primary">Submit a manuscript</a>
                            </div>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        <div class="col-lg-4">
            <div class="d-flex flex-column gap-3 h-100">
                <section class="card client-card">
                    <div class="card-body">
                        <h2>Submission summary</h2>
                        <div class="client-summary-list">
                            <div class="client-summary-row">
                                <span>Total submissions</span>
                                <strong>{{ $stats['total'] }}</strong>
                            </div>
                            <div class="client-summary-row">
                                <span>Pending</span>
                                <strong>{{ $stats['pending'] }}</strong>
                            </div>
                            <div class="client-summary-row">
                                <span>On review</span>
                                <strong>{{ $stats['review'] }}</strong>
                            </div>
                            <div class="client-summary-row">
                                <span>Accepted</span>
                                <strong>{{ $stats['accepted'] }}</strong>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="card client-card flex-grow-1">
                    <div class="card-body">
                        <div class="client-card-head">
                            <h2>Author profile</h2>
                            <a href="{{ route('client.info.index') }}" class="client-link">Edit</a>
                        </div>
                        <div class="client-account-list">
                            <div>
                                <span>Name</span>
                                <strong>{{ $user->name }}</strong>
                            </div>
                            <div>
                                <span>Email</span>
                                <strong>{{ $user->email }}</strong>
                            </div>
                            <div>
                                <span>Affiliation</span>
                                <strong>{{ $client->affiliation ?? 'Not set' }}</strong>
                            </div>
                            <div>
                                <span>Country</span>
                                <strong>{{ $client->country ?? 'Not set' }}</strong>
                            </div>
                        </div>
                        <div class="mt-3 d-flex gap-2 flex-wrap">
                            <a href="{{ route('client.info.password') }}" class="btn btn-light btn-sm">Change password</a>
                            <a href="{{ route('clientLogout') }}" class="btn btn-light btn-sm" onclick="return confirm('Logout?')">Logout</a>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection
