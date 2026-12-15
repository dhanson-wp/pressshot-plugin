=== PressShot ===
Contributors: dhansondesigns
Tags: screenshots, screen recording, media library, sharing, team
Requires at least: 7.1
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A Library for PressShot screenshots and recordings at /shots, with folders, tags, share links, and Trash. Your WordPress account is your sign-in.

== Description ==

PressShot is a Mac app for screenshots and screen recordings. This plugin gives the shots it uploads a home on your WordPress site: a Library at `/shots` where you can browse, search, file shots into folders, tag them, share them, and recover them from Trash.

Everyone on the site who can upload files gets the Library. There's no separate account and nothing to configure.

**A team site is shared.** Everyone with upload access sees every shot, and folders and tags belong to the whole team. There's no manager view and no per-shot privacy inside a team site. WordPress administrators can see every upload in wp-admin, so the plugin doesn't pretend otherwise.

**A personal site is private.** Install the same plugin on a site only you use.

Features:

* All shots and My shots, with filters by person and type, search, and grid or list views.
* Nested folders and tags, shared across the site.
* Anyone-with-link share pages at `/s/…` for a shot or a whole folder, with optional expiry and revocation. Share pages don't need sign-in and are marked `noindex`.
* Trash that keeps shots for 30 days by default.
* VideoPress recordings play through the VideoPress player.

Who can do what follows WordPress's own roles. Authors can share and delete their own shots. Editors and Administrators can share and delete anyone's shots, and share whole folders.

Only attachments registered as shots appear in the Library. Capture apps register a shot with one REST request after uploading; see `docs/shot-marker.md` in the plugin for the contract. By default only the PressShot app is accepted. Sites can allow more with the `pressshot_shot_sources` filter.

== Installation ==

1. Upload the plugin ZIP in **Plugins → Add New → Upload Plugin** and activate it.
2. Make sure **Settings → Permalinks** is set to anything except Plain, and click **Save Changes**.
3. Add teammates as users who can upload files (Author or above).
4. Each person connects the PressShot Mac app with **Connect a site directly** and approves it on the site's Approve page.
5. Visit `/shots`.

== Frequently Asked Questions ==

= Does it work with plain permalinks? =

No. `/shots` and the share pages at `/s/…` need pretty permalinks.

= Can I use a page cache? =

Yes, but never serve `/shots` from a shared page cache. The Library page carries a REST nonce that belongs to the person viewing it. Most caches skip signed-in visitors already; if yours doesn't, exclude `/shots` and `/s/`.

= Can I change the /shots address? =

Yes, with the `pressshot_shots_path` filter. Save **Settings → Permalinks** afterward.

= Are shots private? =

On a team site, every shot is visible to everyone who can upload, and to site administrators in wp-admin. For private shots, use a site only you're on.

= Are the files themselves private? =

Not on their own. The plugin hides shots from WordPress's public listings, and its own routes check who's asking. But each image or video still lives at a normal uploads address, and that address isn't secret. Anyone who has the exact address can open the file, and revoking a link doesn't change that. Only a private WordPress.com site or server rules that block the uploads folder protect the files themselves. A private site also blocks the `/s/` share pages unless an administrator turns on **Settings → PressShot → Let share links open while this site is Private**; once it's on, every live link on the site opens for anyone who has it. The guide [Share links from a private WordPress.com site](https://github.com/dhanson-wp/pressshot-plugin/blob/main/docs/guides/private-site-sharing.md) explains when to turn it on and which links to revoke first.

= Does revoking a link stop a VideoPress video? =

We're still checking. Revoking a link closes its share page. Whether it also stops the VideoPress video from playing for someone who already has its VideoPress address hasn't been verified yet, so don't count on it.

= Does it need WordPress.com? =

No. It works on self-hosted WordPress and on WordPress.com plans that allow plugins.

== Changelog ==

= 1.1.1 =
* The readme is ready for the WordPress.org directory: it names the plugin's contributor, says it's tested up to WordPress 7.2, and the first three releases now have full changelog entries.
* Passes WordPress.org's Plugin Check with no errors. Nothing changes for you: one file gained a guard against being loaded on its own, the shared-folder `?shot=` value is unslashed before it's read, and the streaming code explains why it reads files directly.

= 1.1.0 =
* Paste a share link into Slack, iMessage, or anywhere else that shows link previews, and the shot itself shows up inline with its name and your site's name. A recording shows its VideoPress still, and a folder link shows the folder's name.
* Chat apps keep their own copy of a preview once a link is pasted, so stopping sharing ends the link but can't take back a preview someone already saw.
* Revoked, expired, and unknown links get no preview at all, and share pages still aren't cached or indexed.
* Share pages turn off Jetpack's and Yoast's own preview tags, so the preview describes the shot instead of the site.

= 1.0.4 =
* Settings → PressShot has a checkbox that lets share links open while a WordPress.com site is Private, so an administrator no longer needs WP-CLI. It shows up only while the site is Private, warns that every live link opens at once, and links to the Library so you can revoke links first. When the `pressshot_share_on_private_site` filter decides, the checkbox shows what the site does and can't be changed.
* A new guide, Share links from a private WordPress.com site, covers when to turn sharing on and what it opens.
* The REST index (`/wp-json/`) has a `pressshot` object saying whether the site is Private and whether share links open on it, for the Mac app to read.
* Filing a shot into a folder with a live share link, or moving a folder under one, now takes the same permission making that link does. The Library's Move and Delete folder dialogs say what to do when it's refused. Thanks to Chandler Weiner for finding this.
* Signed-out views of a shared recording reuse a VideoPress viewing pass for a few minutes instead of asking for a new one every time, and revoked or expired links still get none.
* Shared images stop streaming after 30 seconds or when the visitor disconnects, so a slow visitor can't tie up the site. Recordings aren't capped, and the `pressshot_link_media_time_limit` filter changes either.

= 1.0.3 =
* A WordPress.com site set to Private can let share links open for signed-out visitors. It's off until you turn it on (`wp option update pressshot_share_on_private_site 1`, or the `pressshot_share_on_private_site` filter). Only a live link's page and media get through, the page is shown without the theme's header and footer, and revoked, expired, and unknown links still see the site's private screen.

= 1.0.2 =
* Recording tiles on a shared folder page show the still VideoPress made, with a play badge, instead of a plain "Recording" tile. If the still can't load, the tile goes back to the plain one, and recordings that aren't on VideoPress keep the plain tile.
* A private video's still loads only while the share link is live. The page asks for a viewing pass only when a tile loads, so a revoked or expired link shows nothing.

= 1.0.1 =
* Recordings in the Library grid and table show the still VideoPress made instead of an empty tile, even on private sites.

= 1.0.0 =
* The first public release: a Library for PressShot screenshots and recordings that runs on your WordPress site, with your WordPress account as your sign-in.
* A Library at `/shots` with all shots, screenshots, recordings, and just yours, plus folders, tags, search, a sort menu, and grid or table views.
* Trash that keeps shots for 30 days, so you can restore one you deleted.
* Anyone-with-the-link share pages at `/s/…` for a shot or a whole folder, with an optional expiry, and you can revoke a link any time.
* The Library fits inside your theme's header and footer, or you can place the PressShot Library block on any page. Turn on "Fill the window" for an app-like layout.
* Recordings from the PressShot Mac app play through VideoPress in the Library and on share pages on sites that have it.
* Dialogs, menus, and buttons follow your theme's colors in light and dark when it defines them, and keep WordPress's look when it doesn't.
