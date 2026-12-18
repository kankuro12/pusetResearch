<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;

class ManualController extends Controller
{
    public function index()
    {
        $sections = [
            [
                'id' => 'getting-started',
                'title' => 'Getting started',
                'description' => 'Access and navigation basics for the admin panel.',
                'actions' => [
                    ['Sign in', 'Open /admin/login, enter your email and password, complete reCAPTCHA, then press Login.'],
                    ['Open navigation', 'Use the sidebar on desktop, or the menu button in the top bar on tablet and mobile.'],
                    ['Open the journal site', 'Use "Open journal site" at the bottom of the sidebar to view the public site in a new tab.'],
                    ['Use breadcrumbs and tables', 'Breadcrumbs show your current location. Searchable tables support sorting, searching, and pagination.'],
                    ['Sign out', 'System → Logout. You will be asked to confirm before the session ends.'],
                ],
            ],
            [
                'id' => 'dashboard',
                'title' => 'Dashboard',
                'description' => 'Journal overview and shortcuts.',
                'actions' => [
                    ['View journal totals', 'See counts for issues, articles, authors, submissions (with pending count), users, and editorial teams.'],
                    ['Use quick actions', 'Shortcuts to add an issue, add an author, review submissions, create a user, add a popup, add a message, add a guideline, open MCP tokens, or open Settings.'],
                    ['Review recent submissions', 'See the latest five submissions with status; use "View all" to open the submissions page.'],
                    ['Open the manual', 'System → Manual opens this page.'],
                ],
            ],
            [
                'id' => 'issues',
                'title' => 'Issues (Books)',
                'description' => 'Create and maintain journal issues and their articles.',
                'actions' => [
                    ['View issues', 'See all issues with title, current marker, volume, issue date, and published date.'],
                    ['Add issue', 'Add a cover image, title, volume, ISSN, DOI, language, issue date, published date, short description, and mark it as current issue.'],
                    ['Edit issue', 'Change issue metadata, replace the cover image, or change which issue is current. Marking an issue current unsets the previous current issue.'],
                    ['Delete issue', 'Deletes the issue. Any articles and article-author links belonging to that issue are also removed.'],
                    ['Manage issue articles', 'Use the Articles button on an issue row to open its article list.'],
                ],
            ],
            [
                'id' => 'articles',
                'title' => 'Articles and Crossref DOI',
                'description' => 'Manage issue articles, their authors, PDFs, and DOI registration.',
                'actions' => [
                    ['View articles', 'See each article title, article type, DOI, Crossref status, tags, abstract preview, and available actions.'],
                    ['Add article', 'Upload the article file, choose article type, enter title, tags, DOI, starting and ending pages, abstract, and select authors. Create a new author from the modal without leaving the article form (Alt+N opens the modal).'],
                    ['Edit article', 'Update article metadata, replace the uploaded file, or change authors.'],
                    ['Delete article', 'Removes the article and its author links.'],
                    ['Manage authors on an article', 'Open Manage Author to view linked authors, add authors, remove a single author, or remove all authors.'],
                    ['Deposit DOI to Crossref', 'On the article list, press Deposit DOI (or Retry when failed). A DOI is generated from the configured prefix if the article has none. The article becomes Queued.'],
                    ['Check Crossref DOI status', 'For queued articles, press Check Status to poll Crossref and update to Registered or Failed with error details.'],
                ],
            ],
            [
                'id' => 'authors',
                'title' => 'Authors',
                'description' => 'Maintain the reusable author directory.',
                'actions' => [
                    ['View authors', 'Search and sort authors by name, link, designation, or organization.'],
                    ['Add author', 'Create an author with name, profile link, designation, and organization.'],
                    ['Edit author', 'Update any author field. Author changes rerender cached article pages.'],
                    ['Delete author', 'Remove an author from the directory and refresh cached article pages.'],
                    ['Quick-add author from an article', 'Use Add New Author inside the article form to create and select an author immediately.'],
                ],
            ],
            [
                'id' => 'editorial',
                'title' => 'Editorial',
                'description' => 'Manage editorial teams shown on the public team page.',
                'actions' => [
                    ['View teams', 'See all editorial teams with search and sorting.'],
                    ['Add team', 'Create a team with a title and description.'],
                    ['Edit team', 'Update team title or description.'],
                    ['Delete team', 'Delete a team and its members.'],
                    ['Team member management', 'Team member CRUD is available through the MCP team_members tool; dedicated admin routes are disabled.'],
                ],
            ],
            [
                'id' => 'submissions',
                'title' => 'Submissions',
                'description' => 'Review and move submitted manuscripts through the workflow.',
                'actions' => [
                    ['View submissions', 'See submission title, submitter, affiliation, status, and submitted date.'],
                    ['Filter by status', 'Use the Submission Status dropdown to show All, Pending, On Review, Reviewed, Accepted, Rejected, or On Hold.'],
                    ['Open submission detail', 'Click Detail to open the side panel with metadata, download link, and inline PDF preview when the file is a PDF.'],
                    ['Update submission status', 'Choose a status in the detail panel and press Update Status; confirm the prompt to save.'],
                    ['Download submission file', 'Use Download File in the detail panel. Non-PDF files show a Download To View fallback.'],
                    ['Private submission files', 'Submission attachments are stored in private storage outside the public web root. Only the uploading client and admins can access them through authenticated routes.'],
                ],
            ],
            [
                'id' => 'messages',
                'title' => 'Messages',
                'description' => 'Manage board messages and notices.',
                'actions' => [
                    ['View messages', 'See image, title, and actions in a searchable table.'],
                    ['Add message', 'Upload an image, enter title and description; slug is generated automatically.'],
                    ['Edit message', 'Update title/description and optionally replace the image; slug stays unique.'],
                    ['Delete message', 'Remove the message and refresh cached message pages.'],
                ],
            ],
            [
                'id' => 'guidelines',
                'title' => 'Guidelines',
                'description' => 'Manage author submission guidelines.',
                'actions' => [
                    ['View guidelines', 'See all guideline entries in a searchable table.'],
                    ['Add guideline', 'Create a guideline with title and description.'],
                    ['Edit guideline', 'Update guideline title or description.'],
                    ['Delete guideline', 'Remove the guideline and rerender the public guidelines cache.'],
                ],
            ],
            [
                'id' => 'faqs',
                'title' => 'FAQ',
                'description' => 'Manage frequently asked questions.',
                'actions' => [
                    ['View FAQs', 'See all FAQ entries with their answers.'],
                    ['Add FAQ', 'Create an FAQ with a title and rich-text answer.'],
                    ['Update FAQ', 'Edit the title or rich-text answer inline and press Update.'],
                    ['Delete FAQ', 'Remove the FAQ and refresh the public FAQ cache.'],
                ],
            ],
            [
                'id' => 'popups',
                'title' => 'Popups',
                'description' => 'Manage promotional popups shown on the public site.',
                'actions' => [
                    ['View popups', 'See desktop/mobile images, link type badge, resolved link, and active status.'],
                    ['Add popup', 'Upload desktop and mobile images, choose link type (No link by default, Internal page, or Custom URL), enter the link if needed, and set Active.'],
                    ['Internal popup links', 'Choose from Home, About, Policy, Contact, Guidelines, Archive, Team, Login, or Register. Internal links open in the same tab.'],
                    ['Custom popup links', 'Enter a valid http(s) URL or a local path starting with /. Custom links open in a new tab.'],
                    ['Popup button text', 'Optionally enter custom button text when adding or editing a popup. If left empty, the button text follows the destination automatically: internal pages use descriptive labels (for example Create an account or Read author guidelines), and custom URLs show Visit followed by the website address.'],
                    ['Popup button placement', 'The popup call-to-action stays pinned to the bottom of the popup while a tall image scrolls inside the popup, so it remains visible on all screen sizes.'],
                    ['Edit popup', 'Change images, link type/value, button text, or active state.'],
                    ['Delete popup', 'Remove the popup and rerender the cached popups.'],
                ],
            ],
            [
                'id' => 'settings',
                'title' => 'Settings and public pages',
                'description' => 'Manage site-wide content and front-page sections.',
                'actions' => [
                    ['General layout', 'Update copyright name, top header content, short and long logo descriptions, upload logo and favicon. Saves clear the general layout cache.'],
                    ['Policies', 'List policies; add a policy with title and description; edit a policy; delete a policy.'],
                    ['About pages', 'List about entries; add an about entry with title and rich-text description; edit title, subtitle, and description; delete an entry.'],
                    ['Article types', 'List article types; add a type by name; edit a type name inline; delete a type.'],
                    ['Associations', 'Save the section title; add an associate with required image and URL; update an associate image/link; delete an associate.'],
                    ['General settings links', 'Open Policy, About, Guidelines, Associations, General Layout, Contact, and Manage Popup from Settings.'],
                ],
            ],
            [
                'id' => 'contact',
                'title' => 'Contact',
                'description' => 'Manage contact details shown on the public contact page.',
                'actions' => [
                    ['Update main contact', 'Edit name, address, phone, P.O. Box, and email, then press Save Contact.'],
                    ['Add individual contact', 'Add a person with post, name, phone, and email.'],
                    ['Update individual contact', 'Edit an existing person’s fields and press Update.'],
                    ['Delete individual contact', 'Use Del on an individual contact row. Contact page and footer caches are refreshed.'],
                ],
            ],
            [
                'id' => 'users',
                'title' => 'Users',
                'description' => 'Manage client accounts and verification.',
                'actions' => [
                    ['View users', 'See ID, name, email, submission count, verified status, created date, and actions.'],
                    ['Create user', 'Create a client account with name, email, password and confirmation. Accounts created by an admin are verified automatically and assigned the client role.'],
                    ['View user details', 'See user profile and their submissions.'],
                    ['Verify user', 'Verify an unverified account with the Verify button, or from Unverified Users.'],
                    ['Change password', 'Open Change Password, enter and confirm a new password, then save.'],
                    ['Block or unblock user', 'Toggle Block/Unblock for a verified user. Blocking clears verification; unblocking restores it.'],
                    ['Unverified users', 'View users awaiting verification from Overview → Unverified Users.'],
                ],
            ],
            [
                'id' => 'mcp',
                'title' => 'MCP tokens and endpoint',
                'description' => 'Control AI client access to the admin operations over HTTP.',
                'actions' => [
                    ['Open MCP access', 'System → MCP Tokens shows the endpoint, request format, token creation form, and token list.'],
                    ['Create token', 'Give the token a name and optional expiry, then press Generate token. The plaintext token is shown once only.'],
                    ['Copy endpoint details', 'Endpoint is POST /mcp with Authorization: Bearer <token> and Content-Type: application/json.'],
                    ['Manage tokens', 'Revoke active tokens, re-activate revoked tokens (if not expired), or delete tokens permanently. Last used time and expiry are shown.'],
                    ['Token storage', 'Only the encrypted token and a masked last-4 hint are stored; the plaintext cannot be recovered later.'],
                    ['MCP tools', 'Tools cover dashboard, books, articles, authors, teams, team members, messages, guidelines, FAQs, popups, submissions, policies, abouts, general layout, contacts, article types, associates, users, Crossref, and cache.'],
                ],
            ],
            [
                'id' => 'maintenance',
                'title' => 'Cache maintenance',
                'description' => 'Front-end pages are cached as Blade files and refreshed when content changes.',
                'actions' => [
                    ['Automatic cache refresh', 'Editing or deleting issues, articles, authors, teams, messages, guidelines, FAQs, popups, policies, about pages, article types, associates, general layout, and contact details updates the affected front caches.'],
                    ['Manual rerender (CLI)', 'Run php artisan cache:rerender. It uses APP_URL from .env for asset links; pass --url=https://example.com to override.'],
                    ['MCP cache tool', 'Use action rerender (optional url) or clear_views through the MCP cache tool.'],
                    ['Clear compiled views', 'Run php artisan view:clear or MCP cache action clear_views after template changes.'],
                ],
            ],
        ];

        $mcpTools = [
            ['dashboard', 'Get dashboard stats and recent submissions'],
            ['books', 'list, get, create, update, delete'],
            ['articles', 'list, get, create, update, delete, authors_list, authors_add, authors_remove, authors_set'],
            ['authors', 'list, get, create, update, delete'],
            ['teams', 'list, get, create, update, delete'],
            ['team_members', 'list, get, create, update, delete'],
            ['messages', 'list, get, create, update, delete'],
            ['guidelines', 'list, get, create, update, delete'],
            ['faqs', 'list, get, create, update, delete'],
            ['popups', 'list, get, create, update, delete, link_options'],
            ['submissions', 'list, get, create, update_status, delete'],
            ['policies', 'list, get, create, update, delete'],
            ['abouts', 'list, get, create, update, delete'],
            ['general_layout', 'get, update'],
            ['contacts', 'get, update, list_individual, add_individual, update_individual, delete_individual'],
            ['article_types', 'list, get, create, update, delete'],
            ['associates', 'list, get, add, update, delete, get_title, update_title'],
            ['users', 'list, get, create, verify, unverify, block, unblock, toggle_block, change_password'],
            ['crossref', 'deposit, status'],
            ['cache', 'rerender, clear_views'],
        ];

        return view('admin.manual.index', compact('sections', 'mcpTools'));
    }
}
