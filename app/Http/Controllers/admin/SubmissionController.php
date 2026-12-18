<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\File;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SubmissionController extends Controller
{
    public function index()
    {
        $submissions = DB::table('submissions')
            ->join('clients', 'clients.user_id', '=', 'submissions.user_id')
            ->join('files', 'files.id', '=', 'submissions.file_id')
            ->select(
                'submissions.id',
                'submissions.user_id as uid',
                'submissions.title as t',
                'submissions.status as s',
                'submissions.description as d',
                'submissions.file_id as f',
                'submissions.created_at as c',
                'submissions.updated_at as u',
                'clients.name as n',
                'clients.affiliation as a',
                'files.path as p',
            )
            ->get();
        return view('admin.submission.index', compact('submissions'));
    }

    public function list()
    {
    }

    public function add(Request $request)
    {
        if ($request->getMethod() == "GET") {
            return view('admin.submission.add');
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'file' => 'required|file|mimes:pdf,doc,docx|max:2048',
            'status' => 'nullable|integer|min:0|max:5',
        ]);

        // Private disk only: storage_path('submissions'), never public/uploads.
        $path = $request->file('file')->store('', 'sub');
        $userId = $request->filled('user_id') ? (int) $request->input('user_id') : Auth::id();

        $file = new File();
        $file->path = $path;
        $file->user_id = $userId;
        $file->save();

        $submission = new Submission();
        $submission->title = $request->title;
        $submission->description = $request->description ?? '';
        $submission->file = '';
        $submission->file_id = $file->id;
        $submission->status = (int) ($request->input('status') ?? 0);
        $submission->user_id = $userId;
        $submission->canceled = 0;
        $submission->save();

        return redirect()->back()->with('success', 'successfully added');
    }

    public function edit(Request $request)
    {
        $request->validate([
            'id' => 'required|integer|exists:submissions,id',
            'status' => 'required|integer|min:0|max:5',
        ]);

        Submission::where('id', $request->id)->update(['status' => $request->status]);
    }
}
