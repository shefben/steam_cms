# Community administration in the CMS admin panel

Date: 2026-12-24. Status: approved by the user on 2026-12-24.

## Intent

Manage the community from the CMS admin panel, and give moderators a small panel of their own for keeping
the community clean. This is the first step towards a fully integrated CMS and community. The community
stays in `community/` and keeps working on its own domain or virtual host.

## Goals

- A CMS administrator can do everything the current community panel does, without a second login.
- An administrator can make a Steam account a moderator, and take that away with immediate effect.
- Moderators can deal with bad content and behaviour, and nothing else.
- Every action is logged with who did it and why, and an administrator can undo what a moderator did.

## Not part of this step

- One login for CMS visitors and community members, shared headers or shared themes. Those come later.
- New community features.

## It has failed if

- a moderator can lock someone out of Steam, see IP addresses or email addresses, or act on an administrator;
- the community stops working when it runs on its own domain;
- the same action behaves differently in the CMS and in the moderator panel.

## How it works today

- `community/admin/` has about 35 screens (`community/include/admin/*.php`) with their own look. Administrators
  are Steam accounts in `stmserver.community_administrators`: 1 super admin, 2 admin, 3 moderator.
- Role 3 passes the same `isAdmin()` check as role 2, so a moderator can use most of the panel today.
- **"Ban" sets `userregistry.Banned`, the emulator's account ban. The person can then no longer log in to
  Steam. The community pages themselves do not check it.**
- Deleting content removes the row for good. Only discussions have a `Deleted` column.
- CMS administrators are in `steamcms.admin_users`, with roles and a permission list
  (`cms_all_permissions()`, `cms_require_permission()`). The menu is the `nav_items` setting.
- Both databases are on the same MariaDB server, and the CMS already reads `stmserver`.

## Approaches

- **A. Shared functions, two front ends (chosen).** One set of community management functions is used by the
  CMS pages and the moderator panel. Rules and logging exist once.
- **B. CMS pages with their own SQL.** Quicker to start, but the rules exist twice and drift apart.
- **C. Old panel shown inside the CMS.** Least work, but two styles and two logins, so no integration.

## Design

### 1. Shared functions: `community/include/manage/`

- Plain functions that receive a database connection and an *actor*. They do not use the session, Twig or
  `global.php`, so the CMS can load them without starting the community site.
- The actor is a CMS administrator (`cms`, admin id, permissions) or a moderator (`steam`, account id).
- Every function checks what the actor may do, makes the change and writes the log entry in one transaction.
  The pages only show forms and results.

### 2. Database (all additive, in `stmserver`)

- `community_member_restrictions`: account, kind (`mute` or `suspend`), reason, start, end, who set it, who lifted it.
- `community_hidden_content`: content type, id, reason, who hid it and when, who restored it. One table for
  all content types, so the emulator's own tables stay as they are.
- `community_admin_log` gets `ActorType` (`steam` or `cms`), `CmsAdminID` and `Reason`.
- In `steamcms`: `admin_users.steam_account_id`, the optional linked Steam account.
- Created by the installer and by the existing upgrade path; everything keeps working while they are missing.

### 3. Mute, suspend and Steam ban are three different things

| Action | Effect | Who |
|---|---|---|
| Mute | Can log in and read, cannot post, comment, upload or invite | Moderator (up to 30 days), admin |
| Suspend | Cannot use the community while logged in. Steam and games keep working | Moderator (up to 30 days), admin |
| Steam account ban | Cannot log in to Steam at all | Admin with "Ban Steam accounts" only, with a clear warning |

The community checks mutes and suspensions on every action that changes something, on the server, including
actions from the Steam client's web pages. The member sees the reason and the end date.

### 4. CMS admin panel: a "Community" menu

Dashboard; Members; Groups and official groups; Reports; Content; Moderators; Themes and game art; Widgets;
Settings and maintenance; Activity log. The pages use the CMS panel's own style, tables, CSRF token and
translations, and work in all admin themes.

They follow the project's admin rules: add and edit in a pop-up window that closes on an outside click over a dark
overlay; save, add and remove without reloading the page; Prev/Next paging with the previous five pages, `...` and the
last five; drag-and-drop where rows have an order; image choices as a thumbnail grid with upload and a preview of the
current choice. New tables are normalised, without JSON columns. The code goes in `cms/admin/`, and database changes also
go in the installer.

New permissions: `community_moderate`, `community_members`, `community_ban_steam`, `community_groups`,
`community_appearance`, `community_settings`, `community_moderators`, `community_ip_log`. Roles with "all" get
them automatically; other roles get none until someone ticks them.

Actions that need a Steam identity, such as owning an official group, use the linked account. Without one, the
page says so and links to where it can be set.

### 5. Moderator panel: `community/moderate/`

- Logs in with the normal community (Steam) login. The moderator check runs on every request, so removal works at once.
- Screens: Reports, Content, Members (search, mute, suspend), Groups (hide), My activity.
- Every action asks for a reason.
- Not possible: permanent deletion, Steam bans, profile or group edits, IP and email addresses, settings,
  restrictions over 30 days, and anything against an administrator or another moderator.
- A moderator can undo their own actions. Administrators can undo all of them.
- Stacking is not possible: a moderator cannot extend a restriction beyond 30 days from when it was first set.

### 6. Hidden content

Hidden items disappear for everyone except their author, moderators and administrators, who see a "hidden by a
moderator" note. This applies to pages, lists, counts, RSS, XML and JSON. Covered: profile, group and file comments,
discussions, announcements, events, screenshots, videos, Workshop files and artwork, and groups. Only an
administrator can delete permanently.

### 7. The old panel and existing accounts

- The old panel keeps working until every screen has its CMS replacement. Then `community/admin/` sends
  moderators to `/moderate/` and everyone else to the CMS login.
- Roles 1 and 2 are listed on the CMS "Moderators" page as former community administrators, so an administrator can
  link them to a CMS account or make them moderators. No one is given CMS access automatically.
- Existing Steam bans stay as they are.

### 8. Separate domain

- The CMS works through the database and the shared functions on disk, never through the community's web address.
- Links from the CMS to the community use its configured address (`community_domainname`, otherwise `/community`).
- The moderator panel uses only relative community paths. The two sites never share a login cookie.
- If the community folder is missing, the CMS hides the menu instead of showing errors.

### 9. Security

- Permission checks are inside the shared functions, not only in the pages.
- Changes need POST with a CSRF token. The moderator panel requires the session token; a matching referrer alone is not enough.
- Prepared statements, escaped output, no raw database messages. Failed permission checks are logged.

## Order of work

1. Shared functions, tables, permissions, and checking mutes, suspensions and hidden content across the community.
2. The CMS pages, a group of screens at a time, each compared with the old screen.
3. The moderator panel.
4. Redirect the old panel and update the installer.

Work starts when the running community job is finished, because both change the same files.

## Testing

- Every action as: super admin, limited CMS admin, moderator, former moderator, normal member, logged out.
- Moderator limits, tested by sending requests directly as well as through the pages.
- Hidden, muted and suspended states on every page, feed and API, on `/community` and on the separate address.
- A suspended member can still log in to Steam (checked against the emulator's own login check).
- Old and new screens compared on the same data; screenshots in every admin theme; installer on an empty database.
- Test accounts are removed afterwards.

## My calls, please correct

- 30 days as the longest moderator restriction, changeable in Settings.
- Hidden content stays visible to its author with a note, instead of vanishing without explanation.
- Moderators can hide a whole group, but only an administrator can delete one.
- IP logs get a separate permission, because they are personal data.

## Left to the builder

File names inside `manage/`, page layout within the CMS style, paging sizes and exact wording.
