<?php

namespace App\Mcp;

use App\Http\Controllers\admin\BoardMessageController;
use App\Http\Controllers\admin\BookController;
use App\Http\Controllers\admin\ContactController;
use App\Http\Controllers\admin\FaqController;
use App\Http\Controllers\admin\GuidelineController;
use App\Http\Controllers\admin\PopupController;
use App\Http\Controllers\admin\SettingController;
use App\Http\Controllers\admin\TeamController;
use App\Models\Book;
use App\Models\BookArtical;
use App\Models\BookArticalAuthor;
use App\Models\File;
use App\Models\Popup;
use App\Models\Submission;
use App\Services\CrossrefClient;
use App\Services\CrossrefXmlGenerator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class AdminMcpService
{
    public function call(string $tool, array $args): array
    {
        return match ($tool) {
            'dashboard' => $this->dashboard(),
            'books' => $this->books($args),
            'articles' => $this->articles($args),
            'authors' => $this->authors($args),
            'teams' => $this->teams($args),
            'team_members' => $this->teamMembers($args),
            'messages' => $this->messages($args),
            'guidelines' => $this->guidelines($args),
            'faqs' => $this->faqs($args),
            'popups' => $this->popups($args),
            'submissions' => $this->submissions($args),
            'policies' => $this->policies($args),
            'abouts' => $this->abouts($args),
            'general_layout' => $this->generalLayout($args),
            'contacts' => $this->contacts($args),
            'article_types' => $this->articleTypes($args),
            'associates' => $this->associates($args),
            'users' => $this->users($args),
            'crossref' => $this->crossref($args),
            'cache' => $this->cache($args),
            default => throw new \InvalidArgumentException("Unknown tool: {$tool}"),
        };
    }

    // ---------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------

    private function action(array $args, string $default = 'list'): string
    {
        return strtolower(trim((string) ($args['action'] ?? $default)));
    }

    private function requireId(array $args, string $key = 'id'): int
    {
        if (!isset($args[$key]) || !is_numeric($args[$key])) {
            throw new \InvalidArgumentException("{$key} is required and must be numeric.");
        }
        return (int) $args[$key];
    }

    private function validate(array $data, array $rules): array
    {
        $validator = Validator::make($data, $rules);
        if ($validator->fails()) {
            throw new \InvalidArgumentException(implode('; ', $validator->errors()->all()));
        }
        return $validator->validated();
    }

    private function row(string $table, int $id, string $label = 'Record'): object
    {
        $row = DB::table($table)->where('id', $id)->first();
        if ($row === null) {
            throw new \InvalidArgumentException("{$label} {$id} not found.");
        }
        return $row;
    }

    private function validateId(string $table, ?int $id, string $label): void
    {
        if ($id === null) {
            throw new \InvalidArgumentException("{$label} id is required.");
        }
        if (DB::table($table)->where('id', $id)->doesntExist()) {
            throw new \InvalidArgumentException("{$label} {$id} not found.");
        }
    }

    private function storeBase64(string $base64, string $folder = '', ?string $filename = null, string $disk = 'local'): string
    {
        $base64 = trim($base64);
        if (preg_match('#^data:[^;]+;base64,#i', $base64, $m)) {
            $base64 = substr($base64, strlen($m[0]));
        }
        $base64 = preg_replace('/\s+/', '', $base64);
        $bytes = base64_decode($base64, true);
        if ($bytes === false || $bytes === '') {
            throw new \InvalidArgumentException('Invalid base64 file data.');
        }
        if (strlen($bytes) > 30 * 1024 * 1024) {
            throw new \InvalidArgumentException('File is too large (max 30 MB).');
        }

        $ext = strtolower(pathinfo((string) $filename, PATHINFO_EXTENSION));
        if ($ext === '' || !preg_match('/^[a-z0-9]{1,10}$/', $ext)) {
            $ext = 'bin';
            if (function_exists('finfo_open')) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = $finfo ? finfo_buffer($finfo, $bytes) : null;
                if ($finfo) {
                    finfo_close($finfo);
                }
                $map = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/gif' => 'gif',
                    'image/webp' => 'webp',
                    'application/pdf' => 'pdf',
                ];
                $ext = $map[$mime] ?? 'bin';
            }
        }

        $name = \Illuminate\Support\Str::random(40) . '.' . $ext;

        if ($disk === 'sub') {
            $ok = Storage::disk('sub')->put($name, $bytes);
            if (!$ok) {
                throw new \RuntimeException('Failed to store submission file.');
            }
            return $name;
        }

        $path = trim($folder, '/') . '/' . $name;
        $ok = Storage::disk($disk)->put($path, $bytes);
        if (!$ok) {
            throw new \RuntimeException('Failed to store uploaded file.');
        }
        return $path;
    }

    private function item(string $table, int $id): array
    {
        $row = DB::table($table)->where('id', $id)->first();
        return ['item' => $row];
    }

    // ---------------------------------------------------------------------
    // Dashboard
    // ---------------------------------------------------------------------

    private function dashboard(): array
    {
        $stats = [
            'books' => DB::table('books')->count(),
            'articles' => DB::table('book_articals')->count(),
            'authors' => DB::table('authors')->count(),
            'users' => DB::table('users')->where('role', 1)->count(),
            'submissions' => DB::table('submissions')->count(),
            'pending_submissions' => DB::table('submissions')->where('status', 0)->count(),
            'teams' => DB::table('teams')->count(),
            'active_popups' => DB::table('popups')->where('active', 1)->count(),
        ];

        $recent = DB::table('submissions')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get(['id', 'title', 'status', 'created_at']);

        return ['stats' => $stats, 'recent_submissions' => $recent];
    }

    // ---------------------------------------------------------------------
    // Books / issues
    // ---------------------------------------------------------------------

    private function decorateBook(object $book): array
    {
        $arr = (array) $book;
        $arr['is_current'] = (bool) ($book->iscurrent ?? false);
        $arr['image_url'] = !empty($book->image) ? asset($book->image) : null;
        return $arr;
    }

    private function books(array $args): array
    {
        $action = $this->action($args);
        $fields = ['title', 'eng_title', 'volume', 'issn', 'doi', 'website', 'issue_name', 'language_of_publication', 'issue', 'published_date', 'description', 's_description', 'iscurrent'];

        switch ($action) {
            case 'list':
                $items = DB::table('books')->orderByDesc('id')->get()->map(fn ($b) => $this->decorateBook($b))->all();
                return ['count' => count($items), 'items' => $items];

            case 'get':
                $id = $this->requireId($args);
                return ['item' => $this->decorateBook($this->row('books', $id, 'Book'))];

            case 'create':
                $v = $this->validate($args, [
                    'title' => 'required|string|max:255',
                    'volume' => 'required|string|max:255',
                    'image_base64' => 'required|string',
                    'image_filename' => 'nullable|string',
                    'eng_title' => 'nullable|string',
                    'issn' => 'nullable|string',
                    'doi' => 'nullable|string',
                    'website' => 'nullable|string',
                    'issue_name' => 'nullable|string',
                    'language_of_publication' => 'nullable|string',
                    'issue' => 'nullable|date',
                    'published_date' => 'nullable|date',
                    'description' => 'nullable|string',
                    's_description' => 'nullable|string',
                    'iscurrent' => 'nullable|boolean',
                ]);

                $book = new Book();
                $book->title = $v['title'];
                $book->eng_title = $args['eng_title'] ?? $v['title'];
                $book->volume = $v['volume'];
                $book->slug = (new BookController())->getSlug('books', $book->title . ', ' . $book->volume, null);
                $book->issn = $args['issn'] ?? '';
                $book->doi = $args['doi'] ?? '';
                $book->website = $args['website'] ?? '';
                $book->issue_name = $args['issue_name'] ?? '';
                $book->language_of_publication = $args['language_of_publication'] ?? 'English';
                $book->issue = !empty($args['issue']) ? $args['issue'] : now()->toDateString();
                $book->published_date = !empty($args['published_date']) ? $args['published_date'] : now()->toDateString();
                $book->description = $args['description'] ?? '';
                $book->s_description = $args['s_description'] ?? '';
                $book->image = $this->storeBase64($args['image_base64'], 'uploads/image', $args['image_filename'] ?? null);
                $book->file = '';
                $book->iscurrent = !empty($args['iscurrent']);
                $book->save();

                if ($book->iscurrent) {
                    Book::where('id', '<>', $book->id)->update(['iscurrent' => 0]);
                }

                (new BookController())->render();
                return ['item' => $this->decorateBook(DB::table('books')->where('id', $book->id)->first())];

            case 'update':
                $id = $this->requireId($args);
                $book = Book::where('id', $id)->first();
                if ($book === null) {
                    throw new \InvalidArgumentException("Book {$id} not found.");
                }
                $this->validate($args, [
                    'title' => 'sometimes|required|string|max:255',
                    'volume' => 'sometimes|required|string|max:255',
                    'eng_title' => 'sometimes|nullable|string',
                    'issn' => 'sometimes|nullable|string',
                    'doi' => 'sometimes|nullable|string',
                    'website' => 'sometimes|nullable|string',
                    'issue_name' => 'sometimes|nullable|string',
                    'language_of_publication' => 'sometimes|nullable|string',
                    'issue' => 'sometimes|nullable|date',
                    'published_date' => 'sometimes|nullable|date',
                    'description' => 'sometimes|nullable|string',
                    's_description' => 'sometimes|nullable|string',
                    'iscurrent' => 'sometimes|nullable|boolean',
                    'image_base64' => 'sometimes|nullable|string',
                    'image_filename' => 'sometimes|nullable|string',
                ]);

                foreach (['title', 'eng_title', 'volume', 'issn', 'doi', 'website', 'issue_name', 'language_of_publication', 'description', 's_description'] as $field) {
                    if (array_key_exists($field, $args)) {
                        $book->{$field} = $args[$field] ?? '';
                    }
                }
                foreach (['issue', 'published_date'] as $dateField) {
                    if (array_key_exists($dateField, $args)) {
                        $value = trim((string) ($args[$dateField] ?? ''));
                        if ($value !== '') {
                            $book->{$dateField} = $value;
                        }
                    }
                }
                if (array_key_exists('title', $args) || array_key_exists('volume', $args)) {
                    $book->slug = (new BookController())->getSlug('books', $book->title . ', ' . $book->volume, $book->id);
                }
                if (!empty($args['image_base64'])) {
                    $book->image = $this->storeBase64($args['image_base64'], 'uploads/image', $args['image_filename'] ?? null);
                }
                if (array_key_exists('iscurrent', $args)) {
                    $book->iscurrent = !empty($args['iscurrent']);
                }
                $book->save();

                if ($book->iscurrent) {
                    Book::where('id', '<>', $book->id)->update(['iscurrent' => 0]);
                }

                (new BookController())->render();
                return ['item' => $this->decorateBook(DB::table('books')->where('id', $book->id)->first())];

            case 'delete':
                $id = $this->requireId($args);
                $this->row('books', $id, 'Book');
                $articles = BookArtical::where('book_id', $id)->get();
                if ($articles->count() > 0) {
                    DB::table('book_artical_authors')->whereIn('book_artical_id', $articles->pluck('id'))->delete();
                    DB::table('book_articals')->where('book_id', $id)->delete();
                }
                DB::table('books')->where('id', $id)->delete();
                (new BookController())->render();
                return ['deleted' => true, 'id' => $id];

            default:
                throw new \InvalidArgumentException("Unsupported action for books: {$action}");
        }
    }

    // ---------------------------------------------------------------------
    // Articles
    // ---------------------------------------------------------------------

    private function articleListQuery(?int $bookId = null)
    {
        $query = DB::table('book_articals as a')
            ->leftJoin('artical_types as t', 't.id', '=', 'a.artical_type_id')
            ->select('a.*', 't.name as artical_type_name')
            ->orderByDesc('a.id');

        if ($bookId !== null) {
            $query->where('a.book_id', $bookId);
        }
        return $query;
    }

    private function decorateArticle(object $row): array
    {
        $arr = (array) $row;
        $arr['authors'] = DB::table('book_artical_authors')
            ->where('book_artical_id', $row->id)
            ->orderBy('id')
            ->get(['id', 'author_id', 'author_name'])
            ->all();
        $arr['doi_url'] = !empty($row->doi) ? doiUrl($row->doi) : '';
        return $arr;
    }

    private function syncArticleAuthors(int $articleId, int $bookId, array $authorIds, bool $replace): array
    {
        $authorIds = array_values(array_unique(array_map('intval', $authorIds)));
        foreach ($authorIds as $authorId) {
            $this->validateId('authors', $authorId, 'Author');
        }

        if ($replace) {
            DB::table('book_artical_authors')->where('book_artical_id', $articleId)->delete();
        }

        $existing = DB::table('book_artical_authors')->where('book_artical_id', $articleId)->pluck('author_id')->map(fn ($v) => (int) $v)->all();

        foreach ($authorIds as $authorId) {
            if (in_array($authorId, $existing, true)) {
                continue;
            }
            $author = DB::table('authors')->where('id', $authorId)->first();
            $row = new BookArticalAuthor();
            $row->book_artical_id = $articleId;
            $row->book_id = $bookId;
            $row->author_id = $authorId;
            $row->author_name = $author->name;
            $row->save();
        }

        return DB::table('book_artical_authors')->where('book_artical_id', $articleId)->orderBy('id')->get()->all();
    }

    private function articles(array $args): array
    {
        $action = $this->action($args);

        switch ($action) {
            case 'list':
                $bookId = isset($args['book_id']) && $args['book_id'] !== '' ? (int) $args['book_id'] : null;
                $items = $this->articleListQuery($bookId)->get()->map(fn ($r) => $this->decorateArticle($r))->all();
                return ['count' => count($items), 'items' => $items];

            case 'get':
                $id = $this->requireId($args);
                $row = $this->articleListQuery()->where('a.id', $id)->first();
                if ($row === null) {
                    throw new \InvalidArgumentException("Article {$id} not found.");
                }
                return ['item' => $this->decorateArticle($row)];

            case 'create':
                $this->validate($args, [
                    'book_id' => 'required|integer|exists:books,id',
                    'title' => 'required|string|max:255',
                    'artical_type_id' => 'required|integer|exists:artical_types,id',
                    'doi' => 'nullable|string',
                    'tags' => 'nullable|string',
                    'abstract' => 'nullable|string',
                    'starting_page' => 'nullable|integer',
                    'ending_page' => 'nullable|integer',
                    'file_base64' => 'nullable|string',
                    'file_filename' => 'nullable|string',
                    'author_ids' => 'nullable|array',
                    'author_ids.*' => 'integer|exists:authors,id',
                ]);

                $article = new BookArtical();
                $article->title = $args['title'];
                $article->slug = (new BookController())->getSlug('book_articals', $article->title, null);
                $article->doi = $args['doi'] ?? '';
                $article->tags = $args['tags'] ?? '';
                $article->abstract = $args['abstract'] ?? '';
                $article->st_page_no = (int) ($args['starting_page'] ?? 0);
                $article->en_page_no = (int) ($args['ending_page'] ?? 0);
                $article->book_id = (int) $args['book_id'];
                $article->artical_type_id = (int) $args['artical_type_id'];
                $article->file = !empty($args['file_base64'])
                    ? $this->storeBase64($args['file_base64'], 'uploads/artical', $args['file_filename'] ?? null)
                    : '';
                $article->save();

                if (!empty($args['author_ids'])) {
                    $this->syncArticleAuthors($article->id, (int) $article->book_id, $args['author_ids'], true);
                }

                (new BookController())->render();
                $row = $this->articleListQuery()->where('a.id', $article->id)->first();
                return ['item' => $this->decorateArticle($row)];

            case 'update':
                $id = $this->requireId($args);
                $article = BookArtical::where('id', $id)->first();
                if ($article === null) {
                    throw new \InvalidArgumentException("Article {$id} not found.");
                }
                $this->validate($args, [
                    'title' => 'sometimes|required|string|max:255',
                    'artical_type_id' => 'sometimes|required|integer|exists:artical_types,id',
                    'doi' => 'sometimes|nullable|string',
                    'tags' => 'sometimes|nullable|string',
                    'abstract' => 'sometimes|nullable|string',
                    'starting_page' => 'sometimes|nullable|integer',
                    'ending_page' => 'sometimes|nullable|integer',
                    'file_base64' => 'sometimes|nullable|string',
                    'file_filename' => 'sometimes|nullable|string',
                    'author_ids' => 'sometimes|nullable|array',
                    'author_ids.*' => 'integer|exists:authors,id',
                ]);

                if (array_key_exists('title', $args)) {
                    $article->title = $args['title'];
                    $article->slug = (new BookController())->getSlug('book_articals', $article->title, $article->id);
                }
                if (array_key_exists('doi', $args)) {
                    $article->doi = $args['doi'] ?? '';
                }
                if (array_key_exists('tags', $args)) {
                    $article->tags = $args['tags'] ?? '';
                }
                if (array_key_exists('abstract', $args)) {
                    $article->abstract = $args['abstract'] ?? '';
                }
                if (array_key_exists('artical_type_id', $args)) {
                    $article->artical_type_id = (int) $args['artical_type_id'];
                }
                if (array_key_exists('starting_page', $args)) {
                    $article->st_page_no = (int) $args['starting_page'];
                }
                if (array_key_exists('ending_page', $args)) {
                    $article->en_page_no = (int) $args['ending_page'];
                }
                if (!empty($args['file_base64'])) {
                    $article->file = $this->storeBase64($args['file_base64'], 'uploads/artical', $args['file_filename'] ?? null);
                }
                $article->save();

                if (array_key_exists('author_ids', $args) && is_array($args['author_ids'])) {
                    $this->syncArticleAuthors($article->id, (int) $article->book_id, $args['author_ids'], true);
                }

                (new BookController())->render();
                $row = $this->articleListQuery()->where('a.id', $article->id)->first();
                return ['item' => $this->decorateArticle($row)];

            case 'delete':
                $id = $this->requireId($args);
                $this->row('book_articals', $id, 'Article');
                DB::table('book_artical_authors')->where('book_artical_id', $id)->delete();
                DB::table('book_articals')->where('id', $id)->delete();
                (new BookController())->render();
                return ['deleted' => true, 'id' => $id];

            case 'authors_list':
                $id = $this->requireId($args);
                $this->row('book_articals', $id, 'Article');
                $items = DB::table('book_artical_authors')
                    ->where('book_artical_id', $id)
                    ->orderBy('id')
                    ->get()
                    ->all();
                return ['count' => count($items), 'items' => $items];

            case 'authors_add':
                $id = $this->requireId($args);
                $article = $this->row('book_articals', $id, 'Article');
                $authorId = $this->requireId($args, 'author_id');
                $this->validateId('authors', $authorId, 'Author');
                $rows = $this->syncArticleAuthors($id, (int) $article->book_id, [$authorId], false);
                (new BookController())->render();
                return ['items' => $rows];

            case 'authors_remove':
                $rowId = $this->requireId($args, 'article_author_id');
                $row = $this->row('book_artical_authors', $rowId, 'Article author');
                if (isset($args['id']) && is_numeric($args['id']) && (int) $row->book_artical_id !== (int) $args['id']) {
                    throw new \InvalidArgumentException('Author row does not belong to the given article.');
                }
                DB::table('book_artical_authors')->where('id', $rowId)->delete();
                (new BookController())->render();
                return ['deleted' => true, 'article_author_id' => $rowId];

            case 'authors_set':
                $id = $this->requireId($args);
                $article = $this->row('book_articals', $id, 'Article');
                $authorIds = $args['author_ids'] ?? [];
                if (!is_array($authorIds)) {
                    throw new \InvalidArgumentException('author_ids must be an array of author ids.');
                }
                $rows = $this->syncArticleAuthors($id, (int) $article->book_id, $authorIds, true);
                (new BookController())->render();
                return ['items' => $rows];

            default:
                throw new \InvalidArgumentException("Unsupported action for articles: {$action}");
        }
    }

    // ---------------------------------------------------------------------
    // Authors
    // ---------------------------------------------------------------------

    private function authors(array $args): array
    {
        $action = $this->action($args);

        switch ($action) {
            case 'list':
                $items = DB::table('authors')->orderBy('id')->get()->all();
                return ['count' => count($items), 'items' => $items];

            case 'get':
                return ['item' => $this->row('authors', $this->requireId($args), 'Author')];

            case 'create':
                $this->validate($args, [
                    'name' => 'required|string|max:255',
                    'designation' => 'nullable|string',
                    'organization' => 'nullable|string',
                    'link' => 'nullable|string',
                    'user_id' => 'nullable|integer|exists:users,id',
                ]);
                $id = DB::table('authors')->insertGetId([
                    'name' => $args['name'],
                    'designation' => $args['designation'] ?? '',
                    'organization' => $args['organization'] ?? '',
                    'link' => $args['link'] ?? '',
                    'user_id' => $args['user_id'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                (new BookController())->render();
                return $this->item('authors', $id);

            case 'update':
                $id = $this->requireId($args);
                $this->row('authors', $id, 'Author');
                $this->validate($args, [
                    'name' => 'sometimes|required|string|max:255',
                    'designation' => 'sometimes|nullable|string',
                    'organization' => 'sometimes|nullable|string',
                    'link' => 'sometimes|nullable|string',
                    'user_id' => 'sometimes|nullable|integer|exists:users,id',
                ]);
                $data = [];
                foreach (['name', 'designation', 'organization', 'link', 'user_id'] as $field) {
                    if (array_key_exists($field, $args)) {
                        $data[$field] = $args[$field];
                    }
                }
                $data['updated_at'] = now();
                DB::table('authors')->where('id', $id)->update($data);
                (new BookController())->render();
                return $this->item('authors', $id);

            case 'delete':
                $id = $this->requireId($args);
                $this->row('authors', $id, 'Author');
                DB::table('authors')->where('id', $id)->delete();
                (new BookController())->render();
                return ['deleted' => true, 'id' => $id];

            default:
                throw new \InvalidArgumentException("Unsupported action for authors: {$action}");
        }
    }

    // ---------------------------------------------------------------------
    // Teams & team members
    // ---------------------------------------------------------------------

    private function teams(array $args): array
    {
        $action = $this->action($args);

        switch ($action) {
            case 'list':
                $items = DB::table('teams')->orderBy('id')->get()->all();
                return ['count' => count($items), 'items' => $items];

            case 'get':
                return ['item' => $this->row('teams', $this->requireId($args), 'Team')];

            case 'create':
                $this->validate($args, ['title' => 'required|string|max:255', 'desc' => 'nullable|string']);
                $id = DB::table('teams')->insertGetId([
                    'title' => $args['title'],
                    'desc' => $args['desc'] ?? '',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                TeamController::render();
                return $this->item('teams', $id);

            case 'update':
                $id = $this->requireId($args);
                $this->row('teams', $id, 'Team');
                $this->validate($args, ['title' => 'sometimes|required|string|max:255', 'desc' => 'sometimes|nullable|string']);
                $data = [];
                foreach (['title', 'desc'] as $field) {
                    if (array_key_exists($field, $args)) {
                        $data[$field] = $args[$field];
                    }
                }
                $data['updated_at'] = now();
                DB::table('teams')->where('id', $id)->update($data);
                TeamController::render();
                return $this->item('teams', $id);

            case 'delete':
                $id = $this->requireId($args);
                $this->row('teams', $id, 'Team');
                DB::table('team_members')->where('team_id', $id)->delete();
                DB::table('teams')->where('id', $id)->delete();
                TeamController::render();
                return ['deleted' => true, 'id' => $id];

            default:
                throw new \InvalidArgumentException("Unsupported action for teams: {$action}");
        }
    }

    private function teamMembers(array $args): array
    {
        $action = $this->action($args);
        $memberFields = ['team_id', 'name', 'team_designation', 'designation', 'organization', 'address', 'detail', 'phone', 'email'];

        switch ($action) {
            case 'list':
                $query = DB::table('team_members')->orderBy('id');
                if (isset($args['team_id']) && is_numeric($args['team_id'])) {
                    $query->where('team_id', (int) $args['team_id']);
                }
                $items = $query->get()->all();
                return ['count' => count($items), 'items' => $items];

            case 'get':
                return ['item' => $this->row('team_members', $this->requireId($args), 'Team member')];

            case 'create':
                $this->validate($args, [
                    'team_id' => 'required|integer|exists:teams,id',
                    'name' => 'required|string|max:255',
                    'team_designation' => 'nullable|string',
                    'designation' => 'nullable|string',
                    'organization' => 'nullable|string',
                    'address' => 'nullable|string',
                    'detail' => 'nullable|string',
                    'phone' => 'nullable|string',
                    'email' => 'nullable|string',
                ]);
                $data = ['created_at' => now(), 'updated_at' => now()];
                foreach ($memberFields as $field) {
                    $data[$field] = $args[$field] ?? '';
                }
                $data['team_id'] = (int) $args['team_id'];
                $id = DB::table('team_members')->insertGetId($data);
                TeamController::render();
                return $this->item('team_members', $id);

            case 'update':
                $id = $this->requireId($args);
                $this->row('team_members', $id, 'Team member');
                $this->validate($args, [
                    'team_id' => 'sometimes|required|integer|exists:teams,id',
                    'name' => 'sometimes|required|string|max:255',
                    'team_designation' => 'sometimes|nullable|string',
                    'designation' => 'sometimes|nullable|string',
                    'organization' => 'sometimes|nullable|string',
                    'address' => 'sometimes|nullable|string',
                    'detail' => 'sometimes|nullable|string',
                    'phone' => 'sometimes|nullable|string',
                    'email' => 'sometimes|nullable|string',
                ]);
                $data = ['updated_at' => now()];
                foreach ($memberFields as $field) {
                    if (array_key_exists($field, $args)) {
                        $data[$field] = $args[$field];
                    }
                }
                DB::table('team_members')->where('id', $id)->update($data);
                TeamController::render();
                return $this->item('team_members', $id);

            case 'delete':
                $id = $this->requireId($args);
                $this->row('team_members', $id, 'Team member');
                DB::table('team_members')->where('id', $id)->delete();
                TeamController::render();
                return ['deleted' => true, 'id' => $id];

            default:
                throw new \InvalidArgumentException("Unsupported action for team_members: {$action}");
        }
    }

    // ---------------------------------------------------------------------
    // Board messages, guidelines, FAQs
    // ---------------------------------------------------------------------

    private function messages(array $args): array
    {
        $action = $this->action($args);

        switch ($action) {
            case 'list':
                $items = DB::table('board_messages')->orderByDesc('id')->get()->all();
                return ['count' => count($items), 'items' => $items];

            case 'get':
                return ['item' => $this->row('board_messages', $this->requireId($args), 'Message')];

            case 'create':
                $this->validate($args, [
                    'title' => 'required|string|max:255',
                    'desc' => 'nullable|string',
                    'image_base64' => 'nullable|string',
                    'image_filename' => 'nullable|string',
                ]);
                $controller = new BoardMessageController();
                $title = $args['title'];
                $image = !empty($args['image_base64'])
                    ? $this->storeBase64($args['image_base64'], 'uploads/image', $args['image_filename'] ?? null)
                    : '';
                $id = DB::table('board_messages')->insertGetId([
                    'title' => $title,
                    'slug' => $controller->getSlug('board_messages', $title, null),
                    'desc' => $args['desc'] ?? '',
                    'image' => $image,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $controller->render();
                return $this->item('board_messages', $id);

            case 'update':
                $id = $this->requireId($args);
                $this->row('board_messages', $id, 'Message');
                $this->validate($args, [
                    'title' => 'sometimes|required|string|max:255',
                    'desc' => 'sometimes|nullable|string',
                    'image_base64' => 'sometimes|nullable|string',
                    'image_filename' => 'sometimes|nullable|string',
                ]);
                $controller = new BoardMessageController();
                $data = ['updated_at' => now()];
                if (array_key_exists('title', $args)) {
                    $data['title'] = $args['title'];
                    $data['slug'] = $controller->getSlug('board_messages', $args['title'], $id);
                }
                if (array_key_exists('desc', $args)) {
                    $data['desc'] = $args['desc'] ?? '';
                }
                if (!empty($args['image_base64'])) {
                    $data['image'] = $this->storeBase64($args['image_base64'], 'uploads/image', $args['image_filename'] ?? null);
                }
                DB::table('board_messages')->where('id', $id)->update($data);
                $controller->render();
                return $this->item('board_messages', $id);

            case 'delete':
                $id = $this->requireId($args);
                $this->row('board_messages', $id, 'Message');
                DB::table('board_messages')->where('id', $id)->delete();
                (new BoardMessageController())->render();
                return ['deleted' => true, 'id' => $id];

            default:
                throw new \InvalidArgumentException("Unsupported action for messages: {$action}");
        }
    }

    private function guidelines(array $args): array
    {
        $action = $this->action($args);

        switch ($action) {
            case 'list':
                $items = DB::table('guidelines')->orderBy('id')->get()->all();
                return ['count' => count($items), 'items' => $items];

            case 'get':
                return ['item' => $this->row('guidelines', $this->requireId($args), 'Guideline')];

            case 'create':
                $this->validate($args, ['title' => 'required|string|max:255', 'description' => 'nullable|string']);
                $id = DB::table('guidelines')->insertGetId([
                    'title' => $args['title'],
                    'description' => $args['description'] ?? '',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                GuidelineController::cache();
                return $this->item('guidelines', $id);

            case 'update':
                $id = $this->requireId($args);
                $this->row('guidelines', $id, 'Guideline');
                $this->validate($args, ['title' => 'sometimes|required|string|max:255', 'description' => 'sometimes|nullable|string']);
                $data = ['updated_at' => now()];
                foreach (['title', 'description'] as $field) {
                    if (array_key_exists($field, $args)) {
                        $data[$field] = $args[$field] ?? '';
                    }
                }
                DB::table('guidelines')->where('id', $id)->update($data);
                GuidelineController::cache();
                return $this->item('guidelines', $id);

            case 'delete':
                $id = $this->requireId($args);
                $this->row('guidelines', $id, 'Guideline');
                DB::table('guidelines')->where('id', $id)->delete();
                GuidelineController::cache();
                return ['deleted' => true, 'id' => $id];

            default:
                throw new \InvalidArgumentException("Unsupported action for guidelines: {$action}");
        }
    }

    private function faqs(array $args): array
    {
        $action = $this->action($args);

        switch ($action) {
            case 'list':
                $items = DB::table('faqs')->orderBy('id')->get()->all();
                return ['count' => count($items), 'items' => $items];

            case 'get':
                return ['item' => $this->row('faqs', $this->requireId($args), 'FAQ')];

            case 'create':
                $this->validate($args, ['title' => 'required|string|max:255', 'answer' => 'nullable|string']);
                $id = DB::table('faqs')->insertGetId([
                    'title' => $args['title'],
                    'answer' => $args['answer'] ?? '',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                (new FaqController())->render();
                return $this->item('faqs', $id);

            case 'update':
                $id = $this->requireId($args);
                $this->row('faqs', $id, 'FAQ');
                $this->validate($args, ['title' => 'sometimes|required|string|max:255', 'answer' => 'sometimes|nullable|string']);
                $data = ['updated_at' => now()];
                foreach (['title', 'answer'] as $field) {
                    if (array_key_exists($field, $args)) {
                        $data[$field] = $args[$field] ?? '';
                    }
                }
                DB::table('faqs')->where('id', $id)->update($data);
                (new FaqController())->render();
                return $this->item('faqs', $id);

            case 'delete':
                $id = $this->requireId($args);
                $this->row('faqs', $id, 'FAQ');
                DB::table('faqs')->where('id', $id)->delete();
                (new FaqController())->render();
                return ['deleted' => true, 'id' => $id];

            default:
                throw new \InvalidArgumentException("Unsupported action for faqs: {$action}");
        }
    }

    // ---------------------------------------------------------------------
    // Popups
    // ---------------------------------------------------------------------

    private function decoratePopup(object $popup): array
    {
        $model = new Popup((array) $popup);
        $arr = (array) $popup;
        $arr['link_type'] = $model->effectiveLinkType();
        $arr['resolved_link'] = $model->resolvedLink();
        $arr['desktop_image_url'] = !empty($popup->desktop_image) ? asset($popup->desktop_image) : null;
        $arr['mobile_image_url'] = !empty($popup->mobile_image) ? asset($popup->mobile_image) : null;
        return $arr;
    }

    private function normalizePopupLink(string $type, string $link): array
    {
        $allowedTypes = [Popup::LINK_NONE, Popup::LINK_INTERNAL, Popup::LINK_CUSTOM];
        if (!in_array($type, $allowedTypes, true)) {
            throw new \InvalidArgumentException('link_type must be empty, "internal" or "custom".');
        }
        $link = trim($link);
        if ($type === Popup::LINK_INTERNAL && $link !== '' && !in_array($link, array_values(Popup::internalLinks()), true)) {
            throw new \InvalidArgumentException('Invalid internal link. Use popups link_options to list valid internal paths.');
        }
        if ($type === Popup::LINK_CUSTOM && $link !== '') {
            $scheme = strtolower((string) parse_url($link, PHP_URL_SCHEME));
            $isHttp = filter_var($link, FILTER_VALIDATE_URL) && in_array($scheme, ['http', 'https'], true);
            if (!$isHttp && !str_starts_with($link, '/')) {
                throw new \InvalidArgumentException('custom link must be a valid http(s) URL or start with /.');
            }
        }
        if ($type === Popup::LINK_NONE || $link === '') {
            return [Popup::LINK_NONE, ''];
        }
        return [$type, $link];
    }

    private function popups(array $args): array
    {
        $action = $this->action($args);

        switch ($action) {
            case 'link_options':
                return [
                    'link_types' => [
                        Popup::LINK_NONE => 'No link',
                        Popup::LINK_INTERNAL => 'Internal page',
                        Popup::LINK_CUSTOM => 'Custom URL',
                    ],
                    'internal_links' => Popup::internalLinks(),
                ];

            case 'list':
                $items = DB::table('popups')->orderByDesc('id')->get()->map(fn ($p) => $this->decoratePopup($p))->all();
                return ['count' => count($items), 'items' => $items];

            case 'get':
                return ['item' => $this->decoratePopup($this->row('popups', $this->requireId($args), 'Popup'))];

            case 'create':
                $this->validate($args, [
                    'desktop_image_base64' => 'nullable|string',
                    'desktop_image_filename' => 'nullable|string',
                    'mobile_image_base64' => 'nullable|string',
                    'mobile_image_filename' => 'nullable|string',
                    'active' => 'nullable|boolean',
                ]);
                [$type, $link] = $this->normalizePopupLink((string) ($args['link_type'] ?? ''), (string) ($args['link'] ?? ''));

                $popup = new Popup();
                $popup->link_type = $type;
                $popup->link = $link;
                if (!empty($args['desktop_image_base64'])) {
                    $popup->desktop_image = $this->storeBase64($args['desktop_image_base64'], 'uploads/popup', $args['desktop_image_filename'] ?? null);
                }
                if (!empty($args['mobile_image_base64'])) {
                    $popup->mobile_image = $this->storeBase64($args['mobile_image_base64'], 'uploads/popup', $args['mobile_image_filename'] ?? null);
                }
                $popup->active = !empty($args['active']) ? 1 : 0;
                $popup->save();

                PopupController::cache();
                return ['item' => $this->decoratePopup(DB::table('popups')->where('id', $popup->id)->first())];

            case 'update':
                $id = $this->requireId($args);
                $existing = $this->row('popups', $id, 'Popup');
                $this->validate($args, [
                    'desktop_image_base64' => 'sometimes|nullable|string',
                    'desktop_image_filename' => 'sometimes|nullable|string',
                    'mobile_image_base64' => 'sometimes|nullable|string',
                    'mobile_image_filename' => 'sometimes|nullable|string',
                    'active' => 'sometimes|nullable|boolean',
                ]);

                $existingModel = new Popup((array) $existing);
                $type = array_key_exists('link_type', $args) ? (string) ($args['link_type'] ?? '') : $existingModel->effectiveLinkType();
                $link = array_key_exists('link', $args) ? trim((string) ($args['link'] ?? '')) : trim((string) ($existing->link ?? ''));

                if (array_key_exists('link', $args) && !array_key_exists('link_type', $args) && $existingModel->effectiveLinkType() === Popup::LINK_NONE) {
                    if ($link !== '') {
                        $type = in_array($link, array_values(Popup::internalLinks()), true) ? Popup::LINK_INTERNAL : Popup::LINK_CUSTOM;
                    }
                }
                [$type, $link] = $this->normalizePopupLink($type, $link);

                $popup = Popup::where('id', $id)->firstOrFail();
                $popup->link_type = $type;
                $popup->link = $link;
                if (!empty($args['desktop_image_base64'])) {
                    $popup->desktop_image = $this->storeBase64($args['desktop_image_base64'], 'uploads/popup', $args['desktop_image_filename'] ?? null);
                }
                if (!empty($args['mobile_image_base64'])) {
                    $popup->mobile_image = $this->storeBase64($args['mobile_image_base64'], 'uploads/popup', $args['mobile_image_filename'] ?? null);
                }
                if (array_key_exists('active', $args)) {
                    $popup->active = !empty($args['active']) ? 1 : 0;
                }
                $popup->save();

                PopupController::cache();
                return ['item' => $this->decoratePopup(DB::table('popups')->where('id', $popup->id)->first())];

            case 'delete':
                $id = $this->requireId($args);
                $this->row('popups', $id, 'Popup');
                DB::table('popups')->where('id', $id)->delete();
                PopupController::cache();
                return ['deleted' => true, 'id' => $id];

            default:
                throw new \InvalidArgumentException("Unsupported action for popups: {$action}");
        }
    }

    // ---------------------------------------------------------------------
    // Submissions
    // ---------------------------------------------------------------------

    private function submissions(array $args): array
    {
        $action = $this->action($args);

        switch ($action) {
            case 'list':
                $items = DB::table('submissions as s')
                    ->leftJoin('clients as c', 'c.user_id', '=', 's.user_id')
                    ->leftJoin('files as f', 'f.id', '=', 's.file_id')
                    ->select('s.*', 'c.name as client_name', 'c.affiliation as client_affiliation', 'f.path as file_path')
                    ->orderByDesc('s.id')
                    ->get()
                    ->all();
                return ['count' => count($items), 'items' => $items];

            case 'get':
                $id = $this->requireId($args);
                $row = DB::table('submissions as s')
                    ->leftJoin('clients as c', 'c.user_id', '=', 's.user_id')
                    ->leftJoin('files as f', 'f.id', '=', 's.file_id')
                    ->select('s.*', 'c.name as client_name', 'c.affiliation as client_affiliation', 'f.path as file_path')
                    ->where('s.id', $id)
                    ->first();
                if ($row === null) {
                    throw new \InvalidArgumentException("Submission {$id} not found.");
                }
                return ['item' => $row];

            case 'create':
                $this->validate($args, [
                    'user_id' => 'required|integer|exists:users,id',
                    'title' => 'required|string|max:255',
                    'description' => 'nullable|string',
                    'status' => 'nullable|integer|min:0|max:5',
                    'file_base64' => 'required|string',
                    'file_filename' => 'nullable|string',
                ]);

                $path = $this->storeBase64($args['file_base64'], '', $args['file_filename'] ?? null, 'sub');
                $file = new File();
                $file->path = $path;
                $file->user_id = (int) $args['user_id'];
                $file->save();

                $submission = new Submission();
                $submission->title = $args['title'];
                $submission->description = $args['description'] ?? '';
                $submission->file = '';
                $submission->file_id = $file->id;
                $submission->status = (int) ($args['status'] ?? 0);
                $submission->user_id = (int) $args['user_id'];
                $submission->canceled = 0;
                $submission->save();

                return $this->submissions(['action' => 'get', 'id' => $submission->id]);

            case 'update_status':
                $id = $this->requireId($args);
                $this->row('submissions', $id, 'Submission');
                $this->validate($args, ['status' => 'required|integer|min:0|max:5']);
                DB::table('submissions')->where('id', $id)->update([
                    'status' => (int) $args['status'],
                    'updated_at' => now(),
                ]);
                return $this->submissions(['action' => 'get', 'id' => $id]);

            case 'delete':
                $id = $this->requireId($args);
                $submission = $this->row('submissions', $id, 'Submission');
                $fileId = $submission->file_id;
                // Delete the submission first: submissions.file_id has an FK to files.id.
                DB::table('submissions')->where('id', $id)->delete();
                if (!empty($fileId)) {
                    $file = DB::table('files')->where('id', $fileId)->first();
                    if ($file !== null) {
                        try {
                            Storage::disk('sub')->delete($file->path);
                        } catch (\Throwable $e) {
                            // File may already be missing; continue with row cleanup.
                        }
                        DB::table('files')->where('id', $file->id)->delete();
                    }
                }
                return ['deleted' => true, 'id' => $id];

            default:
                throw new \InvalidArgumentException("Unsupported action for submissions: {$action}");
        }
    }

    // ---------------------------------------------------------------------
    // Policies, about, general layout, contacts, article types, associates
    // ---------------------------------------------------------------------

    private function policies(array $args): array
    {
        $action = $this->action($args);

        switch ($action) {
            case 'list':
                $items = DB::table('policies')->orderBy('id')->get()->all();
                return ['count' => count($items), 'items' => $items];

            case 'get':
                return ['item' => $this->row('policies', $this->requireId($args), 'Policy')];

            case 'create':
                $this->validate($args, ['title' => 'required|string|max:255', 'description' => 'nullable|string']);
                $id = DB::table('policies')->insertGetId([
                    'title' => $args['title'],
                    'description' => $args['description'] ?? '',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                SettingController::policyRender();
                return $this->item('policies', $id);

            case 'update':
                $id = $this->requireId($args);
                $this->row('policies', $id, 'Policy');
                $this->validate($args, ['title' => 'sometimes|required|string|max:255', 'description' => 'sometimes|nullable|string']);
                $data = ['updated_at' => now()];
                foreach (['title', 'description'] as $field) {
                    if (array_key_exists($field, $args)) {
                        $data[$field] = $args[$field] ?? '';
                    }
                }
                DB::table('policies')->where('id', $id)->update($data);
                SettingController::policyRender();
                return $this->item('policies', $id);

            case 'delete':
                $id = $this->requireId($args);
                $this->row('policies', $id, 'Policy');
                DB::table('policies')->where('id', $id)->delete();
                SettingController::policyRender();
                return ['deleted' => true, 'id' => $id];

            default:
                throw new \InvalidArgumentException("Unsupported action for policies: {$action}");
        }
    }

    private function abouts(array $args): array
    {
        $action = $this->action($args);

        switch ($action) {
            case 'list':
                $items = DB::table('abouts')->orderBy('id')->get()->all();
                return ['count' => count($items), 'items' => $items];

            case 'get':
                return ['item' => $this->row('abouts', $this->requireId($args), 'About')];

            case 'create':
                $this->validate($args, [
                    'title' => 'required|string|max:255',
                    'sub_title' => 'nullable|string',
                    'description' => 'nullable|string',
                ]);
                $id = DB::table('abouts')->insertGetId([
                    'title' => $args['title'],
                    'sub_title' => $args['sub_title'] ?? '',
                    'description' => $args['description'] ?? '',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                SettingController::aboutRender();
                return $this->item('abouts', $id);

            case 'update':
                $id = $this->requireId($args);
                $this->row('abouts', $id, 'About');
                $this->validate($args, [
                    'title' => 'sometimes|required|string|max:255',
                    'sub_title' => 'sometimes|nullable|string',
                    'description' => 'sometimes|nullable|string',
                ]);
                $data = ['updated_at' => now()];
                foreach (['title', 'sub_title', 'description'] as $field) {
                    if (array_key_exists($field, $args)) {
                        $data[$field] = $args[$field] ?? '';
                    }
                }
                DB::table('abouts')->where('id', $id)->update($data);
                SettingController::aboutRender();
                return $this->item('abouts', $id);

            case 'delete':
                $id = $this->requireId($args);
                $this->row('abouts', $id, 'About');
                DB::table('abouts')->where('id', $id)->delete();
                SettingController::aboutRender();
                return ['deleted' => true, 'id' => $id];

            default:
                throw new \InvalidArgumentException("Unsupported action for abouts: {$action}");
        }
    }

    private function generalLayout(array $args): array
    {
        $action = $this->action($args, 'get');

        switch ($action) {
            case 'get':
                $layout = DB::table('generallayouts')->first();
                if ($layout !== null) {
                    $arr = (array) $layout;
                    $arr['logo_url'] = !empty($layout->logo) ? asset($layout->logo) : null;
                    $arr['fav_url'] = !empty($layout->fav) ? asset($layout->fav) : null;
                    return ['item' => $arr];
                }
                return ['item' => [
                    'copy_right_name' => '', 'content' => '', 'short_desc' => '', 'long_desc' => '', 'logo' => '', 'fav' => '',
                ]];

            case 'update':
                $this->validate($args, [
                    'copy_right_name' => 'sometimes|nullable|string',
                    'content' => 'sometimes|nullable|string',
                    'short_desc' => 'sometimes|nullable|string',
                    'long_desc' => 'sometimes|nullable|string',
                    'logo_base64' => 'sometimes|nullable|string',
                    'logo_filename' => 'sometimes|nullable|string',
                    'fav_base64' => 'sometimes|nullable|string',
                    'fav_filename' => 'sometimes|nullable|string',
                ]);

                $layout = \App\Models\Generallayout::first();
                if ($layout === null) {
                    $layout = new \App\Models\Generallayout();
                    $layout->logo = '';
                    $layout->fav = '';
                }
                foreach (['copy_right_name', 'content', 'short_desc', 'long_desc'] as $field) {
                    if (array_key_exists($field, $args)) {
                        $layout->{$field} = $args[$field] ?? '';
                    }
                }
                if (!empty($args['logo_base64'])) {
                    $layout->logo = $this->storeBase64($args['logo_base64'], 'uploads/setting', $args['logo_filename'] ?? null);
                }
                if (!empty($args['fav_base64'])) {
                    $layout->fav = $this->storeBase64($args['fav_base64'], 'uploads/setting', $args['fav_filename'] ?? null);
                }
                $layout->save();
                Cache::forget('generallayouts');
                SettingController::metaRender();
                return ['item' => DB::table('generallayouts')->where('id', $layout->id)->first()];

            default:
                throw new \InvalidArgumentException("Unsupported action for general_layout: {$action}");
        }
    }

    private function contacts(array $args): array
    {
        $action = $this->action($args);
        $render = fn () => (new ContactController())->render();

        switch ($action) {
            case 'get':
                $contact = DB::table('contacts')->first();
                return ['item' => $contact];

            case 'update':
                $this->validate($args, [
                    'name' => 'sometimes|nullable|string',
                    'address' => 'sometimes|nullable|string',
                    'phone' => 'sometimes|nullable|string',
                    'po_box' => 'sometimes|nullable|string',
                    'email' => 'sometimes|nullable|string',
                ]);
                $contact = \App\Models\Contact::first();
                if ($contact === null) {
                    $contact = new \App\Models\Contact();
                }
                foreach (['name', 'address', 'phone', 'po_box', 'email'] as $field) {
                    if (array_key_exists($field, $args)) {
                        $contact->{$field} = $args[$field] ?? '';
                    }
                }
                $contact->save();
                $render();
                return ['item' => DB::table('contacts')->where('id', $contact->id)->first()];

            case 'list_individual':
                $items = DB::table('individual_contacts')->orderBy('id')->get()->all();
                return ['count' => count($items), 'items' => $items];

            case 'add_individual':
                $this->validate($args, [
                    'name' => 'nullable|string',
                    'post' => 'nullable|string',
                    'email' => 'nullable|string',
                    'phone' => 'nullable|string',
                ]);
                $id = DB::table('individual_contacts')->insertGetId([
                    'name' => $args['name'] ?? '',
                    'post' => $args['post'] ?? '',
                    'email' => $args['email'] ?? '',
                    'phone' => $args['phone'] ?? '',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $render();
                return $this->item('individual_contacts', $id);

            case 'update_individual':
                $id = $this->requireId($args);
                $this->row('individual_contacts', $id, 'Individual contact');
                $this->validate($args, [
                    'name' => 'sometimes|nullable|string',
                    'post' => 'sometimes|nullable|string',
                    'email' => 'sometimes|nullable|string',
                    'phone' => 'sometimes|nullable|string',
                ]);
                $data = ['updated_at' => now()];
                foreach (['name', 'post', 'email', 'phone'] as $field) {
                    if (array_key_exists($field, $args)) {
                        $data[$field] = $args[$field] ?? '';
                    }
                }
                DB::table('individual_contacts')->where('id', $id)->update($data);
                $render();
                return $this->item('individual_contacts', $id);

            case 'delete_individual':
                $id = $this->requireId($args);
                $this->row('individual_contacts', $id, 'Individual contact');
                DB::table('individual_contacts')->where('id', $id)->delete();
                $render();
                return ['deleted' => true, 'id' => $id];

            default:
                throw new \InvalidArgumentException("Unsupported action for contacts: {$action}");
        }
    }

    private function articleTypes(array $args): array
    {
        $action = $this->action($args);
        $render = fn () => (new BookController())->render();

        switch ($action) {
            case 'list':
                $items = DB::table('artical_types')->orderBy('id')->get()->all();
                return ['count' => count($items), 'items' => $items];

            case 'get':
                return ['item' => $this->row('artical_types', $this->requireId($args), 'Article type')];

            case 'create':
                $this->validate($args, ['name' => 'required|string|max:255']);
                $id = DB::table('artical_types')->insertGetId([
                    'name' => $args['name'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $render();
                return $this->item('artical_types', $id);

            case 'update':
                $id = $this->requireId($args);
                $this->row('artical_types', $id, 'Article type');
                $this->validate($args, ['name' => 'required|string|max:255']);
                DB::table('artical_types')->where('id', $id)->update([
                    'name' => $args['name'],
                    'updated_at' => now(),
                ]);
                $render();
                return $this->item('artical_types', $id);

            case 'delete':
                $id = $this->requireId($args);
                $this->row('artical_types', $id, 'Article type');
                DB::table('artical_types')->where('id', $id)->delete();
                $render();
                return ['deleted' => true, 'id' => $id];

            default:
                throw new \InvalidArgumentException("Unsupported action for article_types: {$action}");
        }
    }

    private function associates(array $args): array
    {
        $action = $this->action($args);
        $render = fn () => (new SettingController())->render();

        switch ($action) {
            case 'list':
                $items = DB::table('associates')->orderBy('id')->get()->all();
                return ['count' => count($items), 'items' => $items];

            case 'get':
                return ['item' => $this->row('associates', $this->requireId($args), 'Associate')];

            case 'add':
                $this->validate($args, [
                    'link' => 'nullable|string',
                    'image_base64' => 'nullable|string',
                    'image_filename' => 'nullable|string',
                ]);
                $image = !empty($args['image_base64'])
                    ? $this->storeBase64($args['image_base64'], 'uploads/associate/image', $args['image_filename'] ?? null)
                    : '';
                $id = DB::table('associates')->insertGetId([
                    'link' => $args['link'] ?? '',
                    'image' => $image,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $render();
                return $this->item('associates', $id);

            case 'update':
                $id = $this->requireId($args);
                $this->row('associates', $id, 'Associate');
                $this->validate($args, [
                    'link' => 'sometimes|nullable|string',
                    'image_base64' => 'sometimes|nullable|string',
                    'image_filename' => 'sometimes|nullable|string',
                ]);
                $data = ['updated_at' => now()];
                if (array_key_exists('link', $args)) {
                    $data['link'] = $args['link'] ?? '';
                }
                if (!empty($args['image_base64'])) {
                    $data['image'] = $this->storeBase64($args['image_base64'], 'uploads/associate/image', $args['image_filename'] ?? null);
                }
                DB::table('associates')->where('id', $id)->update($data);
                $render();
                return $this->item('associates', $id);

            case 'delete':
                $id = $this->requireId($args);
                $this->row('associates', $id, 'Associate');
                DB::table('associates')->where('id', $id)->delete();
                $render();
                return ['deleted' => true, 'id' => $id];

            case 'get_title':
                $title = DB::table('associatetitles')->first();
                return ['item' => $title ?? ['id' => null, 'title' => '']];

            case 'update_title':
                $this->validate($args, ['title' => 'required|string|max:255']);
                $existing = DB::table('associatetitles')->first();
                if ($existing === null) {
                    $id = DB::table('associatetitles')->insertGetId([
                        'title' => $args['title'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    $id = $existing->id;
                    DB::table('associatetitles')->where('id', $id)->update([
                        'title' => $args['title'],
                        'updated_at' => now(),
                    ]);
                }
                $render();
                return ['item' => DB::table('associatetitles')->where('id', $id)->first()];

            default:
                throw new \InvalidArgumentException("Unsupported action for associates: {$action}");
        }
    }

    // ---------------------------------------------------------------------
    // Users
    // ---------------------------------------------------------------------

    private function users(array $args): array
    {
        $action = $this->action($args);

        switch ($action) {
            case 'list':
                $query = DB::table('users')->orderByDesc('id');
                if (isset($args['role']) && $args['role'] !== '' && is_numeric($args['role'])) {
                    $query->where('role', (int) $args['role']);
                }
                $items = $query->get()->map(function ($user) {
                    $arr = (array) $user;
                    unset($arr['password'], $arr['remember_token']);
                    $arr['verified'] = !empty($user->email_verified_at);
                    $arr['submissions_count'] = DB::table('submissions')->where('user_id', $user->id)->count();
                    return $arr;
                })->all();
                return ['count' => count($items), 'items' => $items];

            case 'get':
                $id = $this->requireId($args);
                $user = $this->row('users', $id, 'User');
                $arr = (array) $user;
                unset($arr['password'], $arr['remember_token']);
                $arr['verified'] = !empty($user->email_verified_at);
                $arr['submissions_count'] = DB::table('submissions')->where('user_id', $user->id)->count();
                return ['item' => $arr];

            case 'create':
                $this->validate($args, [
                    'name' => 'required|string|max:191',
                    'email' => 'required|email|unique:users,email',
                    'password' => 'required|string|min:6',
                    'role' => 'nullable|integer|in:0,1',
                    'verified' => 'nullable|boolean',
                ]);
                $verified = array_key_exists('verified', $args) ? (bool) $args['verified'] : true;
                $id = DB::table('users')->insertGetId([
                    'name' => $args['name'],
                    'email' => $args['email'],
                    'password' => Hash::make($args['password']),
                    'role' => (int) ($args['role'] ?? 1),
                    'email_verified_at' => $verified ? now() : null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                return ['item' => $this->users(['action' => 'get', 'id' => $id])['item']];

            case 'verify':
            case 'unblock':
                $id = $this->requireId($args);
                $this->row('users', $id, 'User');
                DB::table('users')->where('id', $id)->update(['email_verified_at' => now(), 'updated_at' => now()]);
                return ['item' => $this->users(['action' => 'get', 'id' => $id])['item']];

            case 'unverify':
            case 'block':
                $id = $this->requireId($args);
                $this->row('users', $id, 'User');
                DB::table('users')->where('id', $id)->update(['email_verified_at' => null, 'updated_at' => now()]);
                return ['item' => $this->users(['action' => 'get', 'id' => $id])['item']];

            case 'toggle_block':
                $id = $this->requireId($args);
                $user = $this->row('users', $id, 'User');
                $newValue = $user->email_verified_at ? null : now();
                DB::table('users')->where('id', $id)->update(['email_verified_at' => $newValue, 'updated_at' => now()]);
                return ['item' => $this->users(['action' => 'get', 'id' => $id])['item']];

            case 'change_password':
                $id = $this->requireId($args);
                $this->row('users', $id, 'User');
                $this->validate($args, ['password' => 'required|string|min:6']);
                DB::table('users')->where('id', $id)->update([
                    'password' => Hash::make($args['password']),
                    'updated_at' => now(),
                ]);
                return ['updated' => true, 'id' => $id];

            default:
                throw new \InvalidArgumentException("Unsupported action for users: {$action}");
        }
    }

    // ---------------------------------------------------------------------
    // Crossref & cache
    // ---------------------------------------------------------------------

    private function crossref(array $args): array
    {
        $action = $this->action($args);
        $articleId = $this->requireId($args, 'article_id');
        $article = BookArtical::with(['book', 'articleAuthors'])->find($articleId);
        if ($article === null) {
            throw new \InvalidArgumentException("Article {$articleId} not found.");
        }

        $generator = new CrossrefXmlGenerator();
        $client = new CrossrefClient();

        if ($action === 'deposit') {
            $book = $article->book;
            if (!$book) {
                throw new \InvalidArgumentException('Article is not associated with any Issue.');
            }
            if (empty($article->doi)) {
                $prefix = config('crossref.doi_prefix');
                if (empty($prefix)) {
                    throw new \InvalidArgumentException('Article has no DOI and no DOI prefix is configured.');
                }
                $article->doi = trim($prefix, '/') . '/' . ($article->slug ?: $article->id);
                $article->save();
            }

            $result = $generator->generate($book, collect([$article]));
            $depositResult = $client->deposit($result['xml'], $result['batch_id'] . '.xml');

            if ($depositResult['success']) {
                $article->update([
                    'crossref_status' => 'queued',
                    'crossref_batch_id' => $depositResult['submission_id'],
                    'crossref_submitted_at' => now(),
                    'crossref_error' => null,
                ]);
                return [
                    'status' => 'queued',
                    'submission_id' => $depositResult['submission_id'],
                    'article' => DB::table('book_articals')->where('id', $article->id)->first(),
                ];
            }

            $article->update([
                'crossref_status' => 'failed',
                'crossref_error' => $depositResult['error'],
            ]);
            throw new \RuntimeException('Crossref deposit failed: ' . $depositResult['error']);
        }

        if ($action === 'status') {
            if (!$article->crossref_batch_id) {
                throw new \InvalidArgumentException('No Crossref submission ID found for this article.');
            }
            $statusResult = $client->checkStatus($article->crossref_batch_id);
            if ($statusResult['status'] === 'success') {
                $article->update(['crossref_status' => 'success', 'crossref_error' => null]);
            } elseif ($statusResult['status'] === 'failed') {
                $article->update(['crossref_status' => 'failed', 'crossref_error' => $statusResult['message']]);
            }
            return [
                'status' => $statusResult['status'],
                'message' => $statusResult['message'] ?? null,
                'article' => DB::table('book_articals')->where('id', $article->id)->first(),
            ];
        }

        throw new \InvalidArgumentException("Unsupported action for crossref: {$action}");
    }

    private function cache(array $args): array
    {
        $action = $this->action($args, 'rerender');

        if ($action === 'rerender') {
            $params = [];
            if (!empty($args['url'])) {
                $params['--url'] = $args['url'];
            }
            $exitCode = Artisan::call('cache:rerender', $params);
            return [
                'exit_code' => $exitCode,
                'output' => Artisan::output(),
            ];
        }

        if ($action === 'clear_views') {
            $exitCode = Artisan::call('view:clear');
            return [
                'exit_code' => $exitCode,
                'output' => Artisan::output(),
            ];
        }

        throw new \InvalidArgumentException("Unsupported action for cache: {$action}");
    }
}
