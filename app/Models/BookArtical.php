<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookArtical extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'doi',
        'abstract',
        'file',
        'tags',
        'artical_type_id',
        'book_id',
        'st_page_no',
        'en_page_no',
        'crossref_status',
        'crossref_batch_id',
        'crossref_error',
        'crossref_submitted_at',
    ];

    public function book()
    {
        return $this->belongsTo(Book::class, 'book_id');
    }

    public function articleAuthors()
    {
        return $this->hasMany(BookArticalAuthor::class, 'book_artical_id');
    }
}
