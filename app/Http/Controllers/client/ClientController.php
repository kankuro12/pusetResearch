<?php

namespace App\Http\Controllers\client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ClientController extends Controller
{
    public function index()
    {
        return view('client.index');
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
