@extends('admin.layout.app')
@section('header-Links')
    <a href="{{ route('admin.book.index') }}">Issues</a>
    <a href="#">{{ucwords($book->title)}}</a>
    <a href="{{ route('admin.book.article.indexArticle', ['book_id' => $book->id]) }}">Articles</a>
@endsection
@section('toolbar')
    <a href="{{ route('admin.book.article.addArticle', ['book_id' => $book->id]) }}" class="btn btn-primary btn-sm">Add Article</a>
@endsection
@section('active', 'book')
@section('content')
    <div class="shadow p-3 mt-3  br-3 bg-white rounded">
        <div class="table-responsive">
            <table class="table table-bordered" id="articles">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Artical Type</th>
                        <th>DOI</th>
                        <th>Crossref DOI</th>
                        <th>Tags</th>
                        <th>Abstract</th>
                        <th>manage</th>
                    </tr>
                </thead>
                <tbody>

                </tbody>
            </table>
        </div>
    </div>
@endsection
@section('js')
    @include('admin.layout.datatable')
    <script>
        var table;
        $(document).ready(function() {
            table = $('#articles').DataTable({
                columnDefs: [{
                        targets: [0, 1],
                        searchable: true
                    },
                    {
                        targets: [2, 3, 4, 5],
                        searchable: false
                    },
                    {
                        targets: [6],
                        orderable: false
                    }
                ],
                ajax: {
                    url: "{{ route('admin.book.article.listArticle') }}?book_id={{$book->id}}",
                    dataSrc: ''
                },
                columns: [
                    {
                        data:'title'
                    },
                    {
                        data: 'artical_type_name'
                    },
                    {
                        data: 'doi'
                    },
                    {
                        data: null,
                        render: function(data, type, row) {
                            let statusBadge = '';
                            let actionButton = '';
                            
                            const status = data.crossref_status || 'not_submitted';
                            const errorMsg = data.crossref_error ? data.crossref_error.replace(/"/g, '&quot;') : '';

                            if (status === 'success') {
                                statusBadge = '<span class="badge bg-success">Registered</span>';
                            } else if (status === 'queued') {
                                statusBadge = '<span class="badge bg-warning text-dark">Queued</span>';
                                const statusURL = "{{ route('admin.crossref.status', ['article_id' => 'xxx']) }}".replace('xxx', data.id);
                                actionButton = `<a href="${statusURL}" class="btn btn-sm btn-info ms-1">Check Status</a>`;
                            } else if (status === 'failed') {
                                statusBadge = `<span class="badge bg-danger" title="${errorMsg}" style="cursor:help" data-bs-toggle="tooltip">Failed</span>`;
                                actionButton = `<button onclick="depositDoi(${data.id})" class="btn btn-sm btn-warning ms-1">Retry</button>`;
                            } else {
                                statusBadge = '<span class="badge bg-secondary">Not Registered</span>';
                                actionButton = `<button onclick="depositDoi(${data.id})" class="btn btn-sm btn-success ms-1">Deposit DOI</button>`;
                            }
                            
                            return `<div class="d-flex align-items-center">${statusBadge} ${actionButton}</div>`;
                        }
                    },
                    {
                        data: 'tags'
                    },
                    {
                        data: null,
                        render: function(data, type, row) {

                            return `<div style="max-width:150px">${data.abstract.substr(0,160)}</div>`;
                        }
                    },
                    {
                        data: null,
                        render: function(data, type, row) {
                            console.log(data);
                            return getUrls(data.id, data.book_id);
                        }
                    }
                ],
            })
        });

        function depositDoi(id) {
            if (confirm('Are you sure you want to deposit this article to Crossref?')) {
                var form = $('<form>', {
                    'action': "{{ route('admin.crossref.deposit', ['article_id' => 'xxx']) }}".replace('xxx', id),
                    'method': 'POST'
                }).append($('<input>', {
                    'name': '_token',
                    'value': "{{ csrf_token() }}",
                    'type': 'hidden'
                }));
                $('body').append(form);
                form.submit();
            }
        }

        function getUrls(id, book_id) {
            const editURL = "{{ route('admin.book.article.editArticle', ['book_id' => 'xxx_id', 'article_id' => 'xyz']) }}";
            const delURL = "{{ route('admin.book.article.delArticle', ['article_id' => 'xxx_id']) }}";
            const authorURL = "{{ route('admin.book.article.articleAuthor.indexAuthor', ['book_id' => 'xxx_id', 'article_id' => 'abc']) }}";

            return '<a href="' + editURL.replace('xxx_id', book_id).replace('xyz', id) +'" class="btn btn-sm btn-primary">Edit</a> ' +
                '<a onclick="return yes()" href="' + delURL.replace('xxx_id', id) +'" class="btn btn-sm btn-danger">Delete</a> ' +
                '<a href="' + authorURL.replace('xxx_id', book_id).replace('abc', id) +'" class="btn btn-sm btn-success"> Manage Author</a> ';
        }
    </script>
@endsection
