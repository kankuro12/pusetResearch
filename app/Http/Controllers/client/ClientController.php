<?php

namespace App\Http\Controllers\client;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ClientController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $client = Client::where('user_id', $user->id)->first();

        $base = fn () => DB::table('submissions')
            ->where('user_id', $user->id)
            ->where('canceled', 0);

        $stats = [
            'total' => $base()->count(),
            'pending' => $base()->where('status', 0)->count(),
            'review' => $base()->where('status', 1)->count(),
            'accepted' => $base()->where('status', 3)->count(),
        ];

        $submissions = $base()
            ->orderByDesc('created_at')
            ->limit(5)
            ->get(['id', 'title', 'status', 'description', 'file_id', 'created_at']);

        return view('client.index', compact('user', 'client', 'submissions', 'stats'));
    }

    /**
     * Private submission file for the uploader only.
     * Route is protected by role:1 middleware; ownership is checked below.
     */
    public function file($id)
    {
        $file = DB::table('files')
            ->where('id', $id)
            ->where('user_id', Auth::id())
            ->first();

        if ($file == null) {
            abort(404);
        }

        $path = $this->safePath($file->path);
        if ($path === null || !Storage::disk('sub')->exists($path)) {
            abort(404);
        }

        $fullPath = Storage::disk('sub')->path($path);
        $mimeType = Storage::disk('sub')->mimeType($path) ?: 'application/octet-stream';
        $filename = basename($path);

        return response()->file($fullPath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    private function safePath(?string $path): ?string
    {
        $path = ltrim((string) $path, '/\\');
        if ($path === '' || str_contains($path, '..') || str_contains($path, "\0")) {
            return null;
        }
        return $path;
    }
}
