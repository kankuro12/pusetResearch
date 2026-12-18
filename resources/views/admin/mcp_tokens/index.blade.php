@extends('admin.layout.app')
@section('header-Links')
    <a href="{{ route('admin.mcp-tokens.index') }}">MCP Tokens</a>
@endsection
@section('active', 'mcp_tokens')

@section('content')
    @php
        $endpoint = url('/mcp');
    @endphp

    <div class="admin-page-head">
        <h1>MCP access</h1>
        <p>Create bearer tokens for the remote MCP endpoint. Each token can run admin tools and is shown only once.</p>
    </div>

    @if (session('new_token'))
        <section class="token-reveal" aria-live="polite">
            <div class="token-reveal-head">
                <h2>Copy your new token</h2>
                <span class="badge bg-warning">Shown once</span>
            </div>
            <p>
                This is the only time the token is displayed. The database keeps only its encrypted version, so it cannot be recovered later.
                @if (session('new_token_name'))
                    Generated for <strong>{{ session('new_token_name') }}</strong>.
                @endif
            </p>
            <div class="token-copy-row">
                <input type="text" id="newTokenValue" class="form-control" readonly value="{{ session('new_token') }}" aria-label="New MCP token">
                <button type="button" id="copyTokenBtn" class="btn btn-primary">Copy token</button>
            </div>
            <div class="token-meta">
                <div>
                    <span>Endpoint</span>
                    <code>POST {{ $endpoint }}</code>
                </div>
                <div>
                    <span>Authorization header</span>
                    <code>Bearer &lt;token&gt;</code>
                </div>
                <div>
                    <span>Content type</span>
                    <code>application/json</code>
                </div>
            </div>
        </section>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-lg-5">
            <section class="card admin-card h-100">
                <div class="card-body">
                    <h5 class="mb-3">Create a token</h5>
                    @if (isset($errors) && $errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <form action="{{ route('admin.mcp-tokens.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label for="name">Token name</label>
                            <input type="text" name="name" id="name" value="{{ old('name') }}" class="form-control"
                                placeholder="e.g. Claude Desktop, CI automation" required>
                        </div>
                        <div class="mb-3">
                            <label for="expires_at">Expires at (optional)</label>
                            <input type="datetime-local" name="expires_at" id="expires_at" value="{{ old('expires_at') }}"
                                class="form-control">
                            <small class="text-muted">Leave empty for no expiry. Expired tokens stop working automatically.</small>
                        </div>
                        <button type="submit" class="btn btn-primary">Generate token</button>
                    </form>
                </div>
            </section>
        </div>

        <div class="col-lg-7">
            <section class="card admin-card h-100">
                <div class="card-body">
                    <h5 class="mb-3">Endpoint</h5>
                    <div class="endpoint-url mb-3">
                        <span class="endpoint-method">POST</span>
                        <span>{{ $endpoint }}</span>
                    </div>
                    <p class="text-muted mb-3">
                        Remote MCP Streamable HTTP endpoint. It accepts JSON-RPC requests and requires a bearer token from this page.
                    </p>
                    <div class="endpoint-block">
                        <pre>Authorization: Bearer &lt;your-token&gt;
Content-Type: application/json

{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2025-11-25","capabilities":{},"clientInfo":{"name":"my-client","version":"1.0"}}}</pre>
                    </div>
                    <p class="text-muted mt-3 mb-0">
                        Use HTTPS whenever the application is reachable beyond localhost. Treat tokens like passwords and revoke the ones you no longer use.
                    </p>
                </div>
            </section>
        </div>
    </div>

    <section class="card admin-card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h5 class="mb-0">Tokens</h5>
                <span class="text-muted small">{{ count($tokens) }} {{ count($tokens) === 1 ? 'token' : 'tokens' }}</span>
            </div>
            @if (count($tokens))
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Token</th>
                                <th>Status</th>
                                <th>Expires</th>
                                <th>Last used</th>
                                <th>Created</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($tokens as $token)
                                <tr>
                                    <td class="fw-semibold">{{ $token->name }}</td>
                                    <td class="font-monospace small">mcp_••••{{ $token->token_hint }}</td>
                                    <td>
                                        @if (!$token->active)
                                            <span class="badge bg-secondary">Revoked</span>
                                        @elseif ($token->isExpired())
                                            <span class="badge bg-warning">Expired</span>
                                        @else
                                            <span class="badge bg-success">Active</span>
                                        @endif
                                    </td>
                                    <td>{{ $token->expires_at ? $token->expires_at->format('Y-m-d H:i') : 'Never' }}</td>
                                    <td>{{ $token->last_used_at ? $token->last_used_at->format('Y-m-d H:i') : 'Never' }}</td>
                                    <td>{{ $token->created_at ? $token->created_at->format('Y-m-d H:i') : '' }}</td>
                                    <td class="text-end text-nowrap">
                                        @if ($token->active)
                                            <form action="{{ route('admin.mcp-tokens.revoke', ['id' => $token->id]) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-warning" onclick="return confirm('Revoke this token?')">Revoke</button>
                                            </form>
                                        @else
                                            <form action="{{ route('admin.mcp-tokens.activate', ['id' => $token->id]) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success">Activate</button>
                                            </form>
                                        @endif
                                        <form action="{{ route('admin.mcp-tokens.destroy', ['id' => $token->id]) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Delete this token permanently?')">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="admin-empty">
                    <strong>No tokens yet</strong>
                    Create a token above to connect an AI client to <code>{{ $endpoint }}</code>.
                </div>
            @endif
        </div>
    </section>
@endsection

@section('js')
    <script>
        (function () {
            var btn = document.getElementById('copyTokenBtn');
            var input = document.getElementById('newTokenValue');
            if (!btn || !input) return;
            btn.addEventListener('click', function () {
                input.select();
                input.setSelectionRange(0, input.value.length);
                var done = function () {
                    var original = btn.textContent;
                    btn.textContent = 'Copied';
                    setTimeout(function () { btn.textContent = original; }, 1600);
                };
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(input.value).then(done).catch(function () {
                        document.execCommand('copy');
                        done();
                    });
                } else {
                    document.execCommand('copy');
                    done();
                }
            });
        })();
    </script>
@endsection
