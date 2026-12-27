# Community administration in the CMS: implementation plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or
> superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Manage the community from the CMS admin panel, with a small, limited panel for moderators inside the community.

**Architecture:** One set of functions in `community/include/manage/` holds every rule, permission check and log entry.
The CMS pages (`cms/admin/community_*.php`) and the moderator panel (`community/moderate/`) only call those functions.

**Tech stack:** PHP 8, PDO/MariaDB 12.3, Twig 3 (community), jQuery (CMS admin). No new libraries.

**Spec:** `docs/superpowers/specs/2026-12-24-community-admin-in-cms-design.md`

## Global constraints

- Work only in `F:\development\steam\stmsrvemu-public\emulator\files\webroot`. Never edit `F:\development\steam\stmsrv-dev`.
- No `git add`, commit or push unless the user asks. `community/` is its own repository. Before changing a file, copy it to the
  scratch folder; at the end of each task, record its changed files in `community/docs/ERA_PLAN.md`.
- Database changes only add things. No JSON columns. Everything keeps working while the new tables are missing.
- Admin pages: add/edit in a pop-up that closes on outside click over a dark overlay; AJAX for save, add and remove; paging
  shows Prev/Next, the previous five pages, `...` and the last five; drag-and-drop where rows have an order; image picker with
  thumbnails and upload. Must work in all five admin themes.
- Longest moderator restriction: 30 days, setting `moderator_max_days`.
- Changes need POST and a CSRF token. Prepared statements, escaped output, no raw database messages.
- Live site: at least 1.2 s between requests. Tests use the scratch database `community_manage_test` or clearly named test
  accounts that are removed afterwards. Never end processes by image name.
- PHP: `F:\development\steam\stmsrvemu-public\emulator\files\Apache24\php\php.exe`

## Review focus

1. **A moderator is removed while their panel is open:** the next click is refused. (Task 6)
2. **A CMS administrator has no linked Steam account:** everything works except actions that need an identity, which say so. (Task 9)
3. **A muted or suspended member uses an old open page, an AJAX call or an XML/JSON address:** refused in the format that was asked
   for, with the reason and end date. (Task 4)
4. **The same item is hidden twice, or restored after it was deleted:** no error page and no second record. (Task 5)
5. **The community folder or its database is unavailable:** the CMS panel still opens and hides the Community menu. (Task 7)

## Files

| File | Responsibility |
|---|---|
| `community/include/manage/load.php` | Loads the files below; defines `ManageError` |
| `.../manage/actor.php` | Who is acting and what they may do |
| `.../manage/schema.php` | Creates the new tables and columns |
| `.../manage/run.php` | Permission check, transaction and log entry around every change |
| `.../manage/restrictions.php`, `content.php`, `moderators.php`, `members.php`, `groups.php`, `reports.php`, `site.php` | One area each |
| `community/include/participation.php` | Stops muted and suspended members on community pages |
| `community/moderate/index.php`, `community/include/moderate/*.php`, admin-independent Twig templates | Moderator panel |
| `cms/community_bridge.php` | Connection, actor and links for the CMS |
| `cms/admin/community_*.php`, `cms/admin/js/community.js` | CMS pages |
| `community/tests/manage/*.php` | Tests, run from the command line |

---

## Part 1: shared functions

### Task 1: Tables and test base

**Files:** create `manage/load.php`, `manage/schema.php`, `community/tests/manage/base.php`, `community/tests/manage/schema_test.php`;
modify `community/include/schema.php`, `community/install.php`.

**Produces:**
- `ManageEnsureSchema(PDO $db): void`, safe to repeat. Called outside transactions, because it changes tables.
- `community_member_restrictions(RestrictionID PK, AccountID, Kind ENUM('mute','suspend'), Reason VARCHAR(500), StartsAt, EndsAt NULL,
  ActorType ENUM('steam','cms'), ActorID, LiftedAt NULL, LiftedByType NULL, LiftedByID NULL, LiftReason NULL)`, index `(AccountID, LiftedAt, EndsAt)`.
  `EndsAt NULL` means until lifted.
- `community_hidden_content(ContentType VARCHAR(32), ContentID BIGINT UNSIGNED, Reason, HiddenAt, ActorType, ActorID)`, primary key `(ContentType, ContentID)`.
- `community_admin_log` + `ActorType` (default `steam`), `CmsAdminID NULL`, `Reason NULL`.
- Test base: `TestDb(): PDO` creates `community_manage_test` by copying table structures from `stmserver`; `check(string $name, bool $ok): void`;
  the database is dropped at the end.

- [ ] Write `schema_test.php`: all columns above exist after one call; a second call changes nothing; an existing log row keeps its data and reads `ActorType = 'steam'`.
- [ ] Run `php community/tests/manage/schema_test.php`; expect failure (function missing).
- [ ] Implement; add the same definitions to the installer.
- [ ] Run again; expect every line `ok` and exit code 0. Confirm `stmserver` was not changed by the test.

### Task 2: Actor, permissions and logging

**Files:** create `manage/actor.php`, `manage/run.php`, `tests/manage/actor_test.php`.

**Produces:**
- `ManageActor::cms(int $adminId, string $permissions, ?int $steamAccountId): ManageActor` (`$permissions` as stored by the CMS: `all` or a comma list)
- `ManageActor::moderator(PDO $db, int $accountId): ?ManageActor`, null unless the account is an active role 3 in `community_administrators`
- `$actor->can(string $permission): bool`, properties `type`, `id`, `steamAccountId`
- `ManageRun(PDO $db, ManageActor $actor, string $permission, string $action, string $targetType, string $targetId, string $reason, callable $change): mixed`
- `ManageError` with a message that is safe to show.

A moderator has exactly `community_moderate`. Permission names: `community_moderate`, `community_members`, `community_ban_steam`,
`community_groups`, `community_appearance`, `community_settings`, `community_moderators`, `community_ip_log`.
`community_members` includes `community_moderate`.

- [ ] Tests: `all` can do everything; `community_groups` alone cannot moderate; an inactive or removed moderator gives null; roles 1 and 2 are not moderators;
  a refused call writes a log row `denied` and makes no change; an exception inside `$change` rolls back both change and log; moderators need a non-empty reason.
- [ ] Run, expect failure; implement; run, expect all `ok`.

### Task 3: Mute, suspend, Steam ban

**Files:** create `manage/restrictions.php`, `manage/members.php`, `tests/manage/restrictions_test.php`.

**Produces:**
- `ManageRestrict(PDO, ManageActor, int $accountId, string $kind, string $reason, ?int $days): int`
- `ManageLiftRestriction(PDO, ManageActor, int $restrictionId, string $reason): void`
- `ActiveRestriction(PDO, int $accountId): ?array` (`Kind`, `Reason`, `EndsAt`); suspend wins over mute
- `ManageSteamBan(PDO, ManageActor, int $accountId, bool $banned, string $reason): void`, needs `community_ban_steam`
- `ManageFindMembers(PDO, ManageActor, array $filters, int $page): array`; IP and email are included only for `community_ip_log` / `community_members`
- `ManageUpdateMember(PDO, ManageActor, int $accountId, array $fields, string $reason): void`

- [ ] Tests: a moderator's 31 days is refused and 30 accepted; `null` days is refused for a moderator, allowed for an admin; extending is limited to
  30 days from the first start of an unbroken restriction, also after lifting and setting it again within a day; a moderator cannot act on an active
  community administrator, another moderator or themselves; a moderator can lift only their own; an expired restriction is not active; suspending does not change
  `userregistry.Banned`; only `community_ban_steam` changes it.
- [ ] Run, expect failure; implement; run, expect all `ok`.

### Task 4: Enforce mutes and suspensions

**Files:** create `community/include/participation.php`, `tests/manage/participation_http_test.php`; modify `include/global.php` (after the maintenance check),
`comment.php`, `discussions.php`, `sharedfiles.php`, `group.php`, `profile.php`, `market.php`, `trade.php`, `gifts.php` and the `actions/*.php` that change something.

**Produces:** `StopIfSuspended(): void` (called once in `global.php`; login, logout and the client's session setup stay open) and
`RequireParticipation(): void` at the start of every action that posts, comments, uploads, votes, invites or creates. Answers use `RequestedFormat()`
from `maintenance.php`: page, XML or JSON, status 403, with reason and end date in the era's error page.

- [ ] List every file that handles POST or changes data on GET; put the list in the test, so that a missing check fails the test.
- [ ] HTTP tests with test accounts: a muted member can read and log in, but each listed action is refused and changes no row; a suspended member gets the notice on
  every page; an expired restriction ends by itself; a visitor and a normal member notice nothing.
- [ ] Confirm that the emulator's login check does not read the new table, so Steam still works.
- [ ] Implement, run on port 80 and 443, expect all `ok`.

### Task 5: Hidden content, reports and groups

**Files:** create `manage/content.php`, `manage/groups.php`, `manage/reports.php`, `tests/manage/content_test.php`; modify the readers found with
`grep -rlE "community_(profile|group|file)_comments|community_discussion_|community_group_(announcements|events)|ucmpublishedfiles|ucmscreenshots|community_videos" community`.

**Produces:**
- Content types: `profile_comment`, `group_comment`, `file_comment`, `topic`, `post`, `announcement`, `event`, `screenshot`, `video`, `file`, `group`
- `ManageHideContent(PDO, ManageActor, string $type, int $id, string $reason): void`, `ManageRestoreContent(...)` same parameters,
  `ManageDeleteContent(...)` needs `community_members` (groups: `community_groups`)
- `HiddenFilter(string $type, string $idColumn, string $authorColumn): string`, the SQL condition used by every reader; administrators and moderators see all, authors their own
- `ManageListReports(PDO, ManageActor, string $status, int $page): array`, `ManageResolveReport(PDO, ManageActor, int $id, string $status, string $reason): void`
- `ManageUpdateGroup`, `ManageSetOfficial`, `ManageGroupMembers`, `ManageDeleteGroup`

- [ ] Tests per type: hide removes it for a visitor from page, list, count, RSS, XML and JSON; the author and moderators see it with the note; restore brings it back unchanged;
  hiding twice gives one row; restoring a deleted item gives a clear message; a moderator cannot delete; a member can no longer comment on a hidden item.
- [ ] Repeat the 276-address check from `ERA_PLAN.md` and compare with the result before this task; expect no differences without hidden content.
- [ ] Implement, run, expect all `ok`.

### Task 6: Moderators, settings and appearance

**Files:** create `manage/moderators.php`, `manage/site.php`, `tests/manage/moderators_test.php`.

**Produces:** `ManageSetModerator(PDO, ManageActor, int $accountId, string $reason): void`, `ManageRemoveModerator(...)`, `ManageListModerators(PDO, ManageActor): array`;
`ManageSetSettings(PDO, ManageActor, array $values): void` (only known keys, checked by type), and functions for themes, game art, game avatars, widgets and the
maintenance schedule taken over from `include/admin/*.php`.

- [ ] Tests: only `community_moderators` can assign; after removal, `ManageActor::moderator()` is null on the next call; an unknown setting key is refused;
  a widget query can only be chosen from the built-in list, never typed in.
- [ ] Run, expect failure; implement; run, expect all `ok`.

## Part 2: CMS pages

### Task 7: Bridge, permissions and menu

**Files:** create `cms/community_bridge.php`, `tests/CommunityBridgeTest.php`; modify `cms/db.php` (`cms_all_permissions`, `cms_has_permission` parents),
`cms/admin/admin_header.php`, `cms/admin/admin_users.php`, `sql/install_admin_nav_links.php`, `install.php`.

**Produces:** `cms_community_available(): bool`, `cms_community_db(): PDO`, `cms_community_actor(): ManageActor`, `cms_community_url(string $path): string`;
column `admin_users.steam_account_id INT NULL`; menu parent `community_management` with the pages below.

- [ ] Tests: a role with `all` has all eight permissions; an existing limited role gets none; menu items without permission are hidden; the menu disappears when `community/` is
  renamed in a scratch copy or the database is unreachable, and other admin pages still open; the link uses `community_domainname` when set, otherwise `/community`.
- [ ] Implement, run, expect all `ok`. Run the menu script twice on a copy of the setting; the second run adds 0 entries.

### Task 8: Dashboard, members and moderators

**Files:** create `cms/admin/community_dashboard.php`, `community_members.php`, `community_moderators.php`, `cms/admin/js/community.js`.

- [ ] Dashboard: open reports, current restrictions, latest moderator actions, member and group counts.
- [ ] Members: search, details, edit, mute, suspend, lift, and Steam ban behind a separate warning: "This person will not be able to log in to Steam at all."
- [ ] Moderators: assign by account search, remove, and the list of former community administrators with "Link to a CMS account" and "Make moderator".
- [ ] Check as super admin, as a role with one permission, and logged out; send each request without a CSRF token and expect it to be refused.
- [ ] Screenshots in all five admin themes; look at each one.

### Task 9: Groups, reports, content and log

**Files:** create `cms/admin/community_groups.php`, `community_reports.php`, `community_content.php`, `community_log.php`.

- [ ] Groups: edit, members, official status and game, delete with confirmation. Creating an official group without a linked Steam account shows
  "Link your Steam account first" and a link to the place to do it.
- [ ] Reports: queue with the reported item shown beside it, and hide, mute, suspend or dismiss from there.
- [ ] Content: search and filter by type, restore, delete permanently.
- [ ] Log: CMS administrators and moderators together, filter, undo where possible, CSV export with cells starting with `=`, `+`, `-` or `@` made harmless.
  IP addresses only with `community_ip_log`.
- [ ] Same access, CSRF and screenshot checks as Task 8.

### Task 10: Appearance, settings and maintenance

**Files:** create `cms/admin/community_appearance.php`, `community_widgets.php`, `community_settings.php`.

- [ ] Themes, blob-date choice, index picture, game art and avatars with the thumbnail picker; widgets with drag-and-drop order.
- [ ] Settings, feature switches, moderator limit, maintenance switch and schedule, statistics and IP log.
- [ ] Compare every old screen with its replacement on the same data. The checklist is the `switch` in `community/admin/index.php`; every case has a new place or a written reason why not.

## Part 3: moderator panel and switch-over

### Task 11: Moderator panel

**Files:** create `community/moderate/index.php`, `community/include/moderate/{reports,content,members,groups,activity}.php`, Twig templates, `tests/manage/moderate_http_test.php`;
modify `community/.htaccess`, `include/maintenance.php` (moderators keep access).

- [ ] HTTP tests: a moderator sees five screens; a normal member and a visitor get the normal "not found" page; requests sent directly for delete, Steam ban, settings, 31 days, or against an
  administrator are refused and logged; no email or IP address appears in any response; POST with only a matching referrer is refused; removal applies to the next request.
- [ ] Implement with relative paths only; test on `/community/moderate/` and on port 443.
- [ ] Add "Hide" and "Report" links on content for moderators, in each era's style.

### Task 12: Switch over

**Files:** modify `community/admin/index.php`, `community/.htaccess`, `community/actions/admin/*.php`, `community/install.php`, `install.php`, `community/docs/ERA_PLAN.md`.

- [ ] The old panel sends moderators to `/moderate/` and everyone else to the CMS login. Old admin actions answer 410. The old files stay until the user agrees to delete them.
- [ ] Installer test on empty scratch databases, with and without the community.
- [ ] Run every test from Tasks 1 to 11 again, the 276-address check, and the private-profile checks including the administrator case.
- [ ] Remove test accounts and scratch databases; confirm that maintenance mode is off.
- [ ] Fresh review of the whole change, with extra attention to permission checks and hidden content.
