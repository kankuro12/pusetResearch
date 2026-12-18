# Management Change Log

**Release date:** 18 December 2026

## Summary

This release makes the journal easier to manage and safer for authors. The admin workspace and author portal have a new, consistent look that works on desktop, tablet, and phone. Manuscript files are now kept private, DOI links work properly on article pages, and an optional secure connection is available for AI assistants used by the editorial team.

## What is new for the editorial team

- **A modern admin workspace.** Clearer navigation, a simpler dashboard, and grouped menus make daily tasks faster to find.
- **Tablet and mobile support.** The admin panel now works properly on smaller screens with a slide-out menu and readable tables.
- **An admin manual.** A new Manual page lists every action an administrator can perform, grouped by area, with a quick reference for the optional AI assistant tools.
- **Built-in guidance for popups.** Popup links can now point to an internal page or a custom website address. The default is "No link", and invalid or unsafe links are rejected.
- **Cleaner article DOIs.** DOI links now open the correct public DOI page instead of a broken relative link.

## What is new for authors

- **A refreshed author portal.** Authors get a proper dashboard showing recent submissions, their review status, and a simple summary of total, pending, on-review, and accepted manuscripts.
- **Easy access to profile and submissions.** Author profile details, submission history, file viewing, and password changes use the same clear layout across all pages.
- **Clear private-file messaging.** Authors are told that uploaded files are private and can only be accessed by them and the journal administrators.

## Privacy and security improvements

- **Submission files are stored privately.** Manuscript files are no longer kept in a publicly accessible folder. They are kept in private storage and only served through secure, logged-in pages.
- **Only the uploader and administrators can open a submission.** An author can view and manage only their own submissions. Administrators keep full access for review.
- **Safer file handling.** Download links reject unsafe or manipulated file paths, and replacing a submission file removes the old private copy.
- **Secure AI assistant access.** A new optional connection lets approved AI tools help with admin tasks. Access is controlled by secure tokens that are shown only once, stored in encrypted form, and can be switched off or deleted at any time from the admin panel.
- **Token management page.** The editorial team can create, revoke, reactivate, or delete access tokens from **System → MCP Tokens**. The page also shows when a token was last used and when it expires.

## Reliability and data

- **Journal data imported and checked.** The current journal content (issue, articles, authors, and settings) was imported and verified.
- **Automated checks completed.** 11 automated tests passed, covering DOI links, admin features, the author portal, private file access, and permission rules.
- **Both interfaces tested visually.** The admin panel and author portal were checked in a real browser for layout, navigation, file access, and page errors.

## What management should know

- No change is required for day-to-day editorial work; existing content and workflows are preserved.
- Any server running this release should have the latest database changes applied by the technical team.
- For the AI assistant feature, generate tokens only for trusted people and systems, use a short expiry date where possible, and remove tokens that are no longer needed. Use HTTPS whenever the admin panel is accessed outside the local network.
- A test author account was created for evaluation and can be removed or changed at any time.

## Suggested next steps

1. Ask editorial staff to review the new **Admin manual** page.
2. Review active users and remove any accounts that are no longer needed.
3. Check active AI assistant tokens and revoke any that are not in use.
4. Confirm the site is served over HTTPS before allowing remote access.
