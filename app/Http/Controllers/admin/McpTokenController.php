<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\McpToken;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class McpTokenController extends Controller
{
    public function index()
    {
        $tokens = McpToken::orderByDesc('id')->get();

        return view('admin.mcp_tokens.index', compact('tokens'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:100',
            'expires_at' => 'nullable|date|after:now',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $expiresAt = $request->filled('expires_at')
            ? Carbon::parse($request->input('expires_at'))
            : null;

        [$token, $plain] = McpToken::generate(
            $request->input('name'),
            $expiresAt,
            Auth::id()
        );

        return redirect()
            ->route('admin.mcp-tokens.index')
            ->with('success', 'MCP token generated. Copy it now — it will not be shown again.')
            ->with('new_token', $plain)
            ->with('new_token_name', $token->name);
    }

    public function revoke($id)
    {
        $token = McpToken::findOrFail($id);
        $token->active = false;
        $token->save();

        return redirect()->route('admin.mcp-tokens.index')->with('success', 'Token revoked.');
    }

    public function activate($id)
    {
        $token = McpToken::findOrFail($id);

        if ($token->isExpired()) {
            return redirect()->route('admin.mcp-tokens.index')->with('error', 'Token is expired. Create a new token instead.');
        }

        $token->active = true;
        $token->save();

        return redirect()->route('admin.mcp-tokens.index')->with('success', 'Token activated.');
    }

    public function destroy($id)
    {
        $token = McpToken::findOrFail($id);
        $token->delete();

        return redirect()->route('admin.mcp-tokens.index')->with('success', 'Token deleted.');
    }
}
