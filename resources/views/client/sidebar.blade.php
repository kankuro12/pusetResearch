@php
    $clientGeneral = getGeneralLayout();
@endphp
<aside id="clientSidebar" class="client-sidebar" aria-label="Author portal navigation">
    <div class="client-sidebar-header">
        <a href="{{ route('client.index') }}" class="client-brand">
            @if(!empty($clientGeneral->logo))
                <img src="{{ asset($clientGeneral->logo) }}" alt="Logo" class="client-brand-logo">
            @else
                <span class="client-brand-badge">P</span>
            @endif
            <span class="client-brand-text">
                <strong>Author Portal</strong>
                <small>Manuscript submissions</small>
            </span>
        </a>
        <button type="button" class="btn-close btn-close-white client-sidebar-close d-lg-none" id="clientSidebarClose" aria-label="Close navigation"></button>
    </div>

    <div class="client-sidebar-body">
        <div class="client-sidebar-user">
            <span class="client-avatar" aria-hidden="true">{{ strtoupper(substr($user->name ?? 'U', 0, 1)) }}</span>
            <div class="client-user-text">
                <strong>{{ $user->name ?? 'Author' }}</strong>
                <small>{{ $user->email ?? '' }}</small>
            </div>
        </div>

        <div class="client-nav-label">Workspace</div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" id="dashboard" href="{{ route('client.index') }}">Dashboard</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="submission" href="{{ route('client.submission.index') }}">My Submissions</a>
            </li>
        </ul>

        <div class="client-nav-label">Account</div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" id="profile" href="{{ route('client.info.index') }}">My Profile</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="pass" href="{{ route('client.info.password') }}">Change Password</a>
            </li>
            <li class="nav-item">
                <a class="nav-link client-logout-link" href="{{ route('clientLogout') }}" onclick="return confirm('Logout?')">Logout</a>
            </li>
        </ul>
    </div>

    <div class="client-sidebar-footer">
        <a href="{{ route('index') }}" target="_blank" rel="noopener">
            <span>Open journal site</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg>
        </a>
    </div>
</aside>
