<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashbordController extends Controller
{
    public function index()
    {
        $stats = [
            'books' => DB::table('books')->count(),
            'articles' => DB::table('book_articals')->count(),
            'authors' => DB::table('authors')->count(),
            'users' => DB::table('users')->where('role', 1)->count(),
            'submissions' => DB::table('submissions')->count(),
            'pending_submissions' => DB::table('submissions')->where('status', 0)->count(),
            'team' => DB::table('teams')->count(),
            'popups' => DB::table('popups')->where('active', 1)->count(),
        ];

        $recentSubmissions = DB::table('submissions')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get(['id', 'title', 'status', 'created_at']);

        return view('admin.index', compact('stats', 'recentSubmissions'));
    }
}
