@extends('admin.layout.app')
@section('header-Links')
    <a href="{{ route('admin.manual.index') }}">Manual</a>
@endsection
@section('active', 'manual')

@section('content')
    <div class="admin-page-head">
        <h1>Admin manual</h1>
        <p>Every action available in the admin panel, grouped by area. Use the contents to jump to a section.</p>
    </div>

    <nav class="manual-toc" aria-label="Manual contents">
        @foreach ($sections as $section)
            <a href="#{{ $section['id'] }}">{{ $section['title'] }}</a>
        @endforeach
        <a href="#mcp-tools">MCP tool reference</a>
    </nav>

    @foreach ($sections as $section)
        <section class="card admin-card manual-section" id="{{ $section['id'] }}">
            <div class="card-body">
                <h2>{{ $section['title'] }}</h2>
                <p class="manual-lede">{{ $section['description'] }}</p>
                <div class="manual-action-list">
                    @foreach ($section['actions'] as $action)
                        <div class="manual-action">
                            <strong>{{ $action[0] }}</strong>
                            <span>{{ $action[1] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        @if ($section['id'] === 'mcp')
            <section class="card admin-card manual-section" id="mcp-tools">
                <div class="card-body">
                    <h2>MCP tool reference</h2>
                    <p class="manual-lede">Remote endpoint: <code>POST {{ url('/mcp') }}</code>. Authenticate with <code>Authorization: Bearer &lt;token&gt;</code>.</p>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th style="width: 220px;">Tool</th>
                                    <th>Available actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($mcpTools as $tool)
                                    <tr>
                                        <td><code>{{ $tool[0] }}</code></td>
                                        <td>{{ $tool[1] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        @endif
    @endforeach
@endsection
