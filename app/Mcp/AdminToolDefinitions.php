<?php

namespace App\Mcp;

class AdminToolDefinitions
{
    public static function all(): array
    {
        return [
            self::tool(
                'dashboard',
                'Get admin dashboard counts (issues, articles, authors, users, submissions, teams, popups) and recent submissions.',
                [],
                [],
                ['readOnlyHint' => true]
            ),
            self::tool(
                'books',
                'Manage journal issues (books). Actions: list, get, create, update, delete. Fields: id, title, eng_title, volume, issn, doi, website, issue_name, language_of_publication, issue, published_date, description, s_description, iscurrent, image_base64 (+ image_filename ext).',
                [
                    'action' => self::enum('Action to perform', ['list', 'get', 'create', 'update', 'delete']),
                    'id' => self::integer('Issue id (get/update/delete)'),
                    'title' => self::string('Issue title'),
                    'eng_title' => self::string('English title'),
                    'volume' => self::string('Volume'),
                    'issn' => self::string('ISSN'),
                    'doi' => self::string('DOI prefix/value'),
                    'website' => self::string('Website'),
                    'issue_name' => self::string('Issue name'),
                    'language_of_publication' => self::string('Language of publication'),
                    'issue' => self::string('Issue date (YYYY-MM-DD)'),
                    'published_date' => self::string('Published date (YYYY-MM-DD)'),
                    'description' => self::string('Description'),
                    's_description' => self::string('Short description'),
                    'iscurrent' => self::boolean('Mark as current issue'),
                    'image_base64' => self::string('Cover image as base64 (required on create)'),
                    'image_filename' => self::string('Cover image original filename for extension'),
                ],
                ['action']
            ),
            self::tool(
                'articles',
                'Manage articles and their authors. Actions: list (optional book_id), get, create, update, delete, authors_list, authors_add, authors_remove, authors_set (replace all authors with author_ids). Fields: id, book_id, title, doi, tags, abstract, artical_type_id, starting_page, ending_page, file_base64 (+ file_filename), author_ids, author_id, article_author_id.',
                [
                    'action' => self::enum('Action to perform', ['list', 'get', 'create', 'update', 'delete', 'authors_list', 'authors_add', 'authors_remove', 'authors_set']),
                    'id' => self::integer('Article id'),
                    'book_id' => self::integer('Issue/book id'),
                    'title' => self::string('Article title'),
                    'doi' => self::string('DOI'),
                    'tags' => self::string('Searchable tags, comma separated'),
                    'abstract' => self::string('Abstract'),
                    'artical_type_id' => self::integer('Article type id'),
                    'starting_page' => self::integer('Starting page number'),
                    'ending_page' => self::integer('Ending page number'),
                    'file_base64' => self::string('Article PDF/file as base64'),
                    'file_filename' => self::string('File original filename for extension'),
                    'author_ids' => ['type' => 'array', 'items' => ['type' => 'integer'], 'description' => 'List of author ids'],
                    'author_id' => self::integer('Author id for authors_add'),
                    'article_author_id' => self::integer('book_artical_authors row id for authors_remove'),
                ],
                ['action']
            ),
            self::tool(
                'authors',
                'Manage authors. Actions: list, get, create, update, delete. Fields: id, name, designation, organization, link, user_id.',
                [
                    'action' => self::enum('Action to perform', ['list', 'get', 'create', 'update', 'delete']),
                    'id' => self::integer('Author id'),
                    'name' => self::string('Name'),
                    'designation' => self::string('Designation'),
                    'organization' => self::string('Organization'),
                    'link' => self::string('Profile/website link'),
                    'user_id' => self::integer('Linked user id'),
                ],
                ['action']
            ),
            self::tool(
                'teams',
                'Manage editorial teams. Actions: list, get, create, update, delete. Fields: id, title, desc.',
                [
                    'action' => self::enum('Action to perform', ['list', 'get', 'create', 'update', 'delete']),
                    'id' => self::integer('Team id'),
                    'title' => self::string('Team title'),
                    'desc' => self::string('Description'),
                ],
                ['action']
            ),
            self::tool(
                'team_members',
                'Manage members of editorial teams. Actions: list (optional team_id), get, create, update, delete. Fields: id, team_id, name, team_designation, designation, organization, address, detail, phone, email.',
                [
                    'action' => self::enum('Action to perform', ['list', 'get', 'create', 'update', 'delete']),
                    'id' => self::integer('Team member id'),
                    'team_id' => self::integer('Team id'),
                    'name' => self::string('Name'),
                    'team_designation' => self::string('Team designation'),
                    'designation' => self::string('Designation'),
                    'organization' => self::string('Organization'),
                    'address' => self::string('Address'),
                    'detail' => self::string('Detail/bio'),
                    'phone' => self::string('Phone'),
                    'email' => self::string('Email'),
                ],
                ['action']
            ),
            self::tool(
                'messages',
                'Manage board messages. Actions: list, get, create, update, delete. Fields: id, title, desc, slug, image_base64, image_filename.',
                [
                    'action' => self::enum('Action to perform', ['list', 'get', 'create', 'update', 'delete']),
                    'id' => self::integer('Message id'),
                    'title' => self::string('Title'),
                    'desc' => self::string('Description/content'),
                    'image_base64' => self::string('Image as base64'),
                    'image_filename' => self::string('Image original filename for extension'),
                ],
                ['action']
            ),
            self::tool(
                'guidelines',
                'Manage author guidelines. Actions: list, get, create, update, delete. Fields: id, title, description.',
                [
                    'action' => self::enum('Action to perform', ['list', 'get', 'create', 'update', 'delete']),
                    'id' => self::integer('Guideline id'),
                    'title' => self::string('Title'),
                    'description' => self::string('Description (HTML allowed)'),
                ],
                ['action']
            ),
            self::tool(
                'faqs',
                'Manage FAQs. Actions: list, get, create, update, delete. Fields: id, title, answer.',
                [
                    'action' => self::enum('Action to perform', ['list', 'get', 'create', 'update', 'delete']),
                    'id' => self::integer('FAQ id'),
                    'title' => self::string('Question/title'),
                    'answer' => self::string('Answer (HTML allowed)'),
                ],
                ['action']
            ),
            self::tool(
                'popups',
                'Manage front-site popups. Actions: list, get, create, update, delete, link_options. Link type is empty (no link) by default, "internal" (use one of the internal paths), or "custom" (http(s) URL or /path). Fields: id, desktop_image_base64, desktop_image_filename, mobile_image_base64, mobile_image_filename, link, link_type, active.',
                [
                    'action' => self::enum('Action to perform', ['list', 'get', 'create', 'update', 'delete', 'link_options']),
                    'id' => self::integer('Popup id'),
                    'desktop_image_base64' => self::string('Desktop image as base64'),
                    'desktop_image_filename' => self::string('Desktop image original filename for extension'),
                    'mobile_image_base64' => self::string('Mobile image as base64'),
                    'mobile_image_filename' => self::string('Mobile image original filename for extension'),
                    'link' => self::string('Link value (internal path or custom URL), empty for no link'),
                    'link_type' => self::enum('Link type', ['', 'internal', 'custom']),
                    'active' => self::boolean('Whether popup is active'),
                ],
                ['action']
            ),
            self::tool(
                'submissions',
                'Manage manuscript submissions. Actions: list, get, create, update_status, delete. Status: 0 Pending, 1 On Review, 2 Reviewed, 3 Accepted, 4 Rejected, 5 On Hold.',
                [
                    'action' => self::enum('Action to perform', ['list', 'get', 'create', 'update_status', 'delete']),
                    'id' => self::integer('Submission id'),
                    'user_id' => self::integer('Submitter user id (required on create)'),
                    'title' => self::string('Submission title'),
                    'description' => self::string('Submission description'),
                    'status' => self::integer('Status code 0-5'),
                    'file_base64' => self::string('Submission file as base64 (required on create)'),
                    'file_filename' => self::string('File original filename for extension'),
                ],
                ['action']
            ),
            self::tool(
                'policies',
                'Manage policy pages. Actions: list, get, create, update, delete. Fields: id, title, description.',
                [
                    'action' => self::enum('Action to perform', ['list', 'get', 'create', 'update', 'delete']),
                    'id' => self::integer('Policy id'),
                    'title' => self::string('Title'),
                    'description' => self::string('Description (HTML allowed)'),
                ],
                ['action']
            ),
            self::tool(
                'abouts',
                'Manage about pages. Actions: list, get, create, update, delete. Fields: id, title, sub_title, description.',
                [
                    'action' => self::enum('Action to perform', ['list', 'get', 'create', 'update', 'delete']),
                    'id' => self::integer('About id'),
                    'title' => self::string('Title'),
                    'sub_title' => self::string('Sub title'),
                    'description' => self::string('Description (HTML allowed)'),
                ],
                ['action']
            ),
            self::tool(
                'general_layout',
                'Manage site general layout settings. Actions: get, update. Fields: copy_right_name, content, short_desc, long_desc, logo_base64, logo_filename, fav_base64, fav_filename.',
                [
                    'action' => self::enum('Action to perform', ['get', 'update']),
                    'copy_right_name' => self::string('Copyright name'),
                    'content' => self::string('Top header content'),
                    'short_desc' => self::string('Short description of logo'),
                    'long_desc' => self::string('Long description of logo'),
                    'logo_base64' => self::string('Logo image as base64'),
                    'logo_filename' => self::string('Logo original filename for extension'),
                    'fav_base64' => self::string('Favicon image as base64'),
                    'fav_filename' => self::string('Favicon original filename for extension'),
                ],
                ['action']
            ),
            self::tool(
                'contacts',
                'Manage main contact details and individual contacts. Actions: get, update, list_individual, add_individual, update_individual, delete_individual. Main fields: name, address, phone, po_box, email. Individual fields: id, name, post, phone, email.',
                [
                    'action' => self::enum('Action to perform', ['get', 'update', 'list_individual', 'add_individual', 'update_individual', 'delete_individual']),
                    'id' => self::integer('Individual contact id'),
                    'name' => self::string('Contact name'),
                    'address' => self::string('Main contact address'),
                    'phone' => self::string('Phone'),
                    'po_box' => self::string('P.O. Box'),
                    'email' => self::string('Email'),
                    'post' => self::string('Post/position (individual contact)'),
                ],
                ['action']
            ),
            self::tool(
                'article_types',
                'Manage article types. Actions: list, get, create, update, delete. Fields: id, name.',
                [
                    'action' => self::enum('Action to perform', ['list', 'get', 'create', 'update', 'delete']),
                    'id' => self::integer('Article type id'),
                    'name' => self::string('Article type name'),
                ],
                ['action']
            ),
            self::tool(
                'associates',
                'Manage sidebar associates and the associate title. Actions: list, get, add, update, delete, get_title, update_title. Associate fields: id, link, image_base64, image_filename. Title field: title.',
                [
                    'action' => self::enum('Action to perform', ['list', 'get', 'add', 'update', 'delete', 'get_title', 'update_title']),
                    'id' => self::integer('Associate id'),
                    'link' => self::string('Associate link'),
                    'image_base64' => self::string('Associate image as base64'),
                    'image_filename' => self::string('Image original filename for extension'),
                    'title' => self::string('Associates section title'),
                ],
                ['action']
            ),
            self::tool(
                'users',
                'Manage users. Actions: list (optional role), get, create, verify, unverify, block, unblock, toggle_block, change_password. Fields: id, name, email, password, role (0 admin, 1 client), verified.',
                [
                    'action' => self::enum('Action to perform', ['list', 'get', 'create', 'verify', 'unverify', 'block', 'unblock', 'toggle_block', 'change_password']),
                    'id' => self::integer('User id'),
                    'name' => self::string('Name'),
                    'email' => self::string('Email'),
                    'password' => self::string('Password (min 6 chars)'),
                    'role' => self::integer('Role: 0 admin, 1 client'),
                    'verified' => self::boolean('Email verified (create)'),
                ],
                ['action']
            ),
            self::tool(
                'crossref',
                'Publish/check article DOIs with Crossref. Actions: deposit (article_id), status (article_id).',
                [
                    'action' => self::enum('Action to perform', ['deposit', 'status']),
                    'article_id' => self::integer('Article id'),
                ],
                ['action']
            ),
            self::tool(
                'cache',
                'Rebuild all cached front pages. Actions: rerender (uses APP_URL from .env or url param), clear_views.',
                [
                    'action' => self::enum('Action to perform', ['rerender', 'clear_views']),
                    'url' => self::string('Optional base URL override for cached page assets'),
                ],
                ['action']
            ),
        ];
    }

    private static function tool(string $name, string $description, array $properties, array $required = [], array $annotations = []): array
    {
        $schema = [
            'type' => 'object',
            'properties' => (object) $properties,
        ];

        if ($required !== []) {
            $schema['required'] = $required;
        }

        $tool = [
            'name' => $name,
            'description' => $description,
            'inputSchema' => $schema,
        ];

        if ($annotations !== []) {
            $tool['annotations'] = (object) $annotations;
        }

        return $tool;
    }

    private static function string(string $description): array
    {
        return ['type' => 'string', 'description' => $description];
    }

    private static function integer(string $description): array
    {
        return ['type' => 'integer', 'description' => $description];
    }

    private static function boolean(string $description): array
    {
        return ['type' => 'boolean', 'description' => $description];
    }

    private static function enum(string $description, array $values): array
    {
        return ['type' => 'string', 'description' => $description, 'enum' => $values];
    }
}
