@php
    $adminGeneral = getGeneralLayout();
    $isAdminCurrent = request()->routeIs('admin.index');
@endphp
<aside id="adminSidebar" class="admin-sidebar" aria-label="Admin navigation">
    <div class="admin-sidebar-header">
        <a href="{{ route('admin.index') }}" class="admin-brand">
            @if(!empty($adminGeneral->logo))
                <img src="{{ asset($adminGeneral->logo) }}" alt="Logo" class="admin-brand-logo">
            @else
                <span class="admin-brand-badge">J</span>
            @endif
            <span class="admin-brand-text">
                <strong>Journal Admin</strong>
                <small>Management Panel</small>
            </span>
        </a>
        <button type="button" class="btn-close btn-close-white admin-sidebar-close d-lg-none" id="adminSidebarClose" aria-label="Close navigation"></button>
    </div>

    <div class="admin-sidebar-body">
        <div class="admin-nav-label">Overview</div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link {{ $isAdminCurrent ? 'active' : '' }}" id="dashboard" href="{{ route('admin.index') }}">Dashboard</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="submission" href="{{ route('admin.submission.index') }}">Submissions</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="users" href="{{ route('admin.users.index') }}">Users</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="unverified_users" href="{{ route('admin.users.unverified') }}">Unverified Users</a>
            </li>
        </ul>

        <div class="admin-nav-label">Content</div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" id="book" href="{{ route('admin.book.index') }}">Issues</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="authors" href="{{ route('admin.author.index') }}">Authors</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="team" href="{{ route('admin.team.index') }}">Editorial</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="faq" href="{{ route('admin.faq.index') }}">FAQ</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="message" href="{{ route('admin.message.index') }}">Messages</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="popup" href="{{ route('admin.popup.index') }}">Popups</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="guideline" href="{{ route('admin.guideline.index') }}">Guidelines</a>
            </li>
        </ul>

        <div class="admin-nav-label">System</div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" id="manual" href="{{ route('admin.manual.index') }}">Manual</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="setting" href="{{ route('admin.setting.index') }}">Settings</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="mcp_tokens" href="{{ route('admin.mcp-tokens.index') }}">MCP Tokens</a>
            </li>
            <li class="nav-item">
                <a class="nav-link admin-logout-link" href="{{ route('admin.logout') }}" onclick="return confirm('Logout?')">Logout</a>
            </li>
        </ul>
    </div>
    <div class="admin-sidebar-footer">
        <a href="{{ route('index') }}" target="_blank" rel="noopener">
            <span>Open journal site</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg>
        </a>
    </div>
</aside>
