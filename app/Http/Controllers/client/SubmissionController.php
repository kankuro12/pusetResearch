<?php

namespace App\Http\Controllers\client;

use App\Http\Controllers\Controller;
use App\Models\File;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SubmissionController extends Controller
{
    public function index()
    {
        $submissions = DB::table('submissions')
            ->where('canceled', 0)
            ->where('user_id', Auth::id())
            ->get(['id', 'title', 'status', 'description', 'file_id']);
        return view('client.submission.index', compact('submissions'));
    }

    public function add(Request $request)
    {
        if ($request->getMethod() == "GET") {
            return view('client.submission.add');
        }

        $request->validate([
            'title' => 'required|string',
            'description' => 'required|string',
            'file' => 'required|file|mimes:pdf,doc,docx|max:2048',
        ]);

        // Private disk only: storage_path('submissions'), never public/uploads.
        $path = $request->file('file')->store('', 'sub');

        $file = new File();
        $file->path = $path;
        $file->user_id = Auth::id();
        $file->save();

        $submission = new Submission();
        $submission->title = $request->title;
        $submission->description = $request->description;
        $submission->file = "";
        $submission->file_id = $file->id;
        $submission->status = 0;
        $submission->user_id = Auth::id();
        $submission->canceled = 0;
        $submission->save();

        return redirect()->back()->with('success', 'successfully added');
    }

    public function edit(Request $request, $id)
    {
        // Owners only: never expose another client's submission by id.
        $submission = Submission::where('id', $id)
            ->where('user_id', Auth::id())
            ->where('canceled', 0)
            ->first();

        if ($submission == null) {
            abort(404);
        }

        if ($request->getMethod() == "GET") {
            return view('client.submission.edit', compact('submission'));
        }

        if ($submission->status >= 2) {
            return redirect()->route('client.submission.index')
                ->with('error', 'The document ' . (submissionStatusMsg()[$submission->status] ?? '') . ' and cannot be edited.');
        }

        $request->validate([
            'title' => 'required|string',
            'description' => 'required|string',
            'file' => 'file|mimes:pdf,doc,docx|max:2048',
        ]);

        $submission->title = $request->title;
        $submission->description = $request->description;

        if ($request->hasFile('file')) {
            $newPath = $request->file('file')->store('', 'sub');

            $file = File::where('id', $submission->file_id)->first();
            if ($file == null) {
                $file = new File();
                $file->user_id = Auth::id();
                $oldPath = null;
            } else {
                $oldPath = $file->path;
            }

            $file->path = $newPath;
            $file->user_id = Auth::id();
            $file->save();
            $submission->file_id = $file->id;

            if (!empty($oldPath) && $oldPath !== $newPath) {
                try {
                    Storage::disk('sub')->delete($oldPath);
                } catch (\Throwable $e) {
                    // Old private file may already be missing; keep going.
                }
            }
        }

        $submission->save();

        return redirect()->back()->with('success', 'successfully updated');
    }

    public function del($id)
    {
        // Owners only.
        $submission = Submission::where('id', $id)
            ->where('user_id', Auth::id())
            ->where('canceled', 0)
            ->first();

        if ($submission == null) {
            abort(404);
        }

        if ($submission->status > 2) {
            return redirect()->route('client.submission.index')
                ->with('error', 'The document ' . (submissionStatusMsg()[$submission->status] ?? '') . ' and cannot be delete.');
        }

        Submission::where('id', $id)->update(['canceled' => 1]);

        return redirect()->route('client.submission.index')->with('success', 'successfully deleted');
    }
}
