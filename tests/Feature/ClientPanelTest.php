<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClientPanelTest extends TestCase
{
    private array $userIds = [];
    private array $fileIds = [];
    private array $filePaths = [];

    private function makeUser(string $suffix): User
    {
        $email = 'panel-test-' . $suffix . '-' . uniqid() . '@example.test';
        $id = DB::table('users')->insertGetId([
            'name' => 'Panel Test ' . $suffix,
            'email' => $email,
            'password' => Hash::make('TestPass123!'),
            'role' => 1,
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->userIds[] = $id;

        DB::table('clients')->insert([
            'user_id' => $id,
            'name' => 'Panel Test ' . $suffix,
            'affiliation' => 'Test Affiliation',
            'country' => 'Nepal',
            'remember_token' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::findOrFail($id);
    }

    protected function tearDown(): void
    {
        foreach ($this->userIds as $id) {
            $subs = DB::table('submissions')->where('user_id', $id)->get();
            foreach ($subs as $sub) {
                $fileId = $sub->file_id;
                DB::table('submissions')->where('id', $sub->id)->delete();
                if ($fileId) {
                    $file = DB::table('files')->where('id', $fileId)->first();
                    if ($file) {
                        $this->filePaths[] = $file->path;
                        DB::table('files')->where('id', $file->id)->delete();
                    }
                }
            }
            DB::table('files')->where('user_id', $id)->delete();
            DB::table('clients')->where('user_id', $id)->delete();
            DB::table('users')->where('id', $id)->delete();
        }

        foreach (array_unique($this->filePaths) as $path) {
            try {
                Storage::disk('sub')->delete($path);
            } catch (\Throwable $e) {
            }
        }

        parent::tearDown();
    }

    public function test_user_panel_pages_and_private_submission_access(): void
    {
        $userA = $this->makeUser('A');
        $userB = $this->makeUser('B');
        $admin = User::where('role', 0)->firstOrFail();

        // Client dashboard and pages load for an authenticated client.
        $this->actingAs($userA)->get(route('client.index'))->assertOk()->assertSee('My Submissions');
        $this->actingAs($userA)->get(route('client.submission.index'))->assertOk()->assertSee('Add New Submission');
        $this->actingAs($userA)->get(route('client.submission.add'))->assertOk()->assertSee('Your file is stored privately');
        $this->actingAs($userA)->get(route('client.info.index'))->assertOk()->assertSee('Panel Test A');
        $this->actingAs($userA)->get(route('client.info.password'))->assertOk();

        // Upload a submission as user A.
        $upload = UploadedFile::fake()->create('paper.pdf', 50, 'application/pdf');
        $response = $this->actingAs($userA)->post(route('client.submission.add'), [
            'title' => 'Private Panel Test Submission',
            'description' => 'Private storage test.',
            'file' => $upload,
        ]);
        $response->assertRedirect();

        $submission = DB::table('submissions')->where('user_id', $userA->id)->where('title', 'Private Panel Test Submission')->first();
        $this->assertNotNull($submission, 'submission should be created');
        $this->assertSame(0, (int) $submission->canceled);
        $this->assertSame((int) $userA->id, (int) $submission->user_id);

        $file = DB::table('files')->where('id', $submission->file_id)->first();
        $this->assertNotNull($file);
        $this->assertSame((int) $userA->id, (int) $file->user_id);
        $this->fileIds[] = $file->id;
        $this->filePaths[] = $file->path;

        // File is on private disk, not in public web root.
        $this->assertTrue(Storage::disk('sub')->exists($file->path), 'file should exist on private sub disk');
        $privateRoot = realpath(Storage::disk('sub')->path(''));
        $publicRoot = realpath(public_path());
        $this->assertStringStartsWith($privateRoot, realpath(Storage::disk('sub')->path($file->path)), 'file must resolve under private root');
        $this->assertFalse(str_starts_with(realpath(Storage::disk('sub')->path($file->path)), $publicRoot), 'file must not be under public root');
        $this->assertFileDoesNotExist(public_path($file->path), 'file must not exist under public path');
        $this->assertFileDoesNotExist(public_path('uploads/submission/' . basename($file->path)), 'file must not exist in public submission uploads');

        // Owner sees it in submission list.
        $this->actingAs($userA)->get(route('client.submission.index'))->assertOk()->assertSee('Private Panel Test Submission');

        // Owner can access own file through authenticated route.
        $ownFile = $this->actingAs($userA)->get(route('client.file', ['id' => $file->id]));
        $ownFile->assertOk();
        $this->assertStringContainsString('attachment;', (string) $ownFile->headers->get('content-disposition'));

        // Another client cannot access file, edit, or delete it.
        $this->actingAs($userB)->get(route('client.file', ['id' => $file->id]))->assertNotFound();
        $this->actingAs($userB)->get(route('client.submission.edit', ['id' => $submission->id]))->assertNotFound();
        $this->actingAs($userB)->post(route('client.submission.edit', ['id' => $submission->id]), [
            'title' => 'Hijacked title',
            'description' => 'Not allowed',
        ])->assertNotFound();
        $this->actingAs($userB)->get(route('client.submission.del', ['id' => $submission->id]))->assertNotFound();
        $this->assertSame('Private Panel Test Submission', DB::table('submissions')->where('id', $submission->id)->value('title'));
        $this->assertSame(0, (int) DB::table('submissions')->where('id', $submission->id)->value('canceled'));
        $this->actingAs($userB)->get(route('client.submission.index'))->assertOk()->assertDontSee('Private Panel Test Submission');

        // Owner can open edit page and replace file with a new private file.
        $this->actingAs($userA)->get(route('client.submission.edit', ['id' => $submission->id]))->assertOk()->assertSee('Private Panel Test Submission');
        $oldPath = $file->path;
        $newUpload = UploadedFile::fake()->create('revised.pdf', 60, 'application/pdf');
        $this->actingAs($userA)->post(route('client.submission.edit', ['id' => $submission->id]), [
            'title' => 'Private Panel Test Submission Updated',
            'description' => 'Updated private storage test.',
            'file' => $newUpload,
        ])->assertRedirect();

        $updatedFile = DB::table('files')->where('id', $submission->file_id)->first();
        $this->assertNotNull($updatedFile);
        $this->filePaths[] = $updatedFile->path;
        $this->assertNotSame($oldPath, $updatedFile->path);
        $this->assertFalse(Storage::disk('sub')->exists($oldPath), 'old private file should be deleted after replacement');
        $this->assertTrue(Storage::disk('sub')->exists($updatedFile->path));
        $this->assertFileDoesNotExist(public_path($updatedFile->path));
        $this->assertSame('Private Panel Test Submission Updated', DB::table('submissions')->where('id', $submission->id)->value('title'));

        // Admin can access the private file via admin route.
        $adminFile = $this->actingAs($admin)->get(route('admin.file', ['id' => $updatedFile->id]));
        $adminFile->assertOk();
        $this->assertStringContainsString('inline;', (string) $adminFile->headers->get('content-disposition'));
        $this->actingAs($admin)->get(route('admin.submission.index'))->assertOk()->assertSee('Private Panel Test Submission Updated');

        // Client is redirected away from admin file route.
        $this->actingAs($userA)->get(route('admin.file', ['id' => $updatedFile->id]))->assertRedirect(route('client.index'));

        // Traversal path row is rejected by file controllers.
        $badFileId = DB::table('files')->insertGetId([
            'path' => '../.env',
            'user_id' => $userA->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->fileIds[] = $badFileId;
        $this->actingAs($userA)->get(route('client.file', ['id' => $badFileId]))->assertNotFound();
        $this->actingAs($admin)->get(route('admin.file', ['id' => $badFileId]))->assertNotFound();

        // Owner can delete (soft cancel) only own submission; then it disappears from list.
        $this->actingAs($userA)->get(route('client.submission.del', ['id' => $submission->id]))->assertRedirect(route('client.submission.index'));
        $this->assertSame(1, (int) DB::table('submissions')->where('id', $submission->id)->value('canceled'));
        $this->actingAs($userA)->get(route('client.submission.index'))->assertOk()->assertDontSee('Private Panel Test Submission Updated');
    }
}
