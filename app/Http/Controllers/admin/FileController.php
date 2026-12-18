<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FileController extends Controller
{
    /**
     * Admin-only download/preview for private submission files.
     * Route is protected by role:0 middleware.
     */
    public function index($id)
    {
        $file = DB::table('files')->where('id', $id)->first();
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
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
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
