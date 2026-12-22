=== PressShot ===
Contributors: dhansondesigns
Tags: screenshots, screen recording, media library, sharing, team
Requires at least: 7.1
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.8
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Your Mac screenshots and recordings, kept and shared on your own WordPress site. A Library at /shots with folders, tags, share links, and Trash.

== Description ==

I wanted my screenshots to live on a site I own, not in someone else's cloud. PressShot is a free, open-source Mac app for screenshots and screen recordings, and this plugin gives everything it uploads a home on your WordPress site.

You get a Library at `/shots` where you can browse, search, file shots into folders, tag them, share them, and bring them back from Trash. Your WordPress account is your sign-in, so there's no separate account and nothing to configure.

**You'll need the Mac app.** Get PressShot at [get-pressshot.space.fast](https://get-pressshot.space.fast/). It captures, marks up, and records, then uploads to your site and copies a share link.

**A team site is shared.** Everyone with upload access sees every shot, and folders and tags belong to the whole team. WordPress administrators can see every upload in wp-admin, so the plugin doesn't pretend otherwise.

**A personal site is private.** Install the same plugin on a site only you use.

= What's in the Library =

* All shots and My shots, with filters by person and type, search, and grid or list views.
* Nested folders and tags, shared across the site.
* Share links at `/s/…` for one shot or a whole folder, with an optional expiry date. Revoke a link any time. Share pages don't need a sign-in and stay out of search engines.
* Paste a share link into Slack, iMessage, or anywhere else that shows link previews, and the preview shows the shot with its name and your site's name. Slack shows the shot as a thumbnail beside the name.
* Trash that keeps shots for 30 days.
* Recordings on VideoPress play through the VideoPress player.

Who can do what follows WordPress's own roles. Authors can share and delete their own shots. Editors and Administrators can share and delete anyone's shots, and share whole folders.

= For developers =

Only attachments registered as shots appear in the Library. A capture app registers a shot with one REST request after uploading; the [shot marker contract](https://github.com/dhanson-wp/pressshot-plugin/blob/main/docs/shot-marker.md) has the details. By default only the PressShot app is accepted, and the `pressshot_shot_sources` filter allows more. The source is on [GitHub](https://github.com/dhanson-wp/pressshot-plugin), including the uncompiled Library app in `src/`. The plugin ships with the uncompiled source in `src/` too. To rebuild the compiled Library app in `build/`, run `npm install` and then `npm run build`.

= External services =

PressShot doesn't send anything anywhere on its own. It connects to one outside service, VideoPress, and only for recordings that were uploaded to VideoPress through Jetpack. Screenshots, and recordings stored on your own site, never leave it.

* **VideoPress player (videopress.com).** When someone opens a VideoPress recording, in the Library or on a share page, the page embeds the VideoPress player from videopress.com. The player loads the video using its VideoPress ID.
* **Recording stills (videos.files.wordpress.com and videos.videopress.com).** The Library and share pages show a VideoPress recording's still image. The browser loads it from VideoPress's file servers, using the video's VideoPress ID and, for a private video, a playback pass.
* **Playback passes (WordPress.com, through Jetpack).** A private VideoPress video only plays or shows its still with a short-lived playback pass. When someone with access opens one, the plugin asks Jetpack to request a pass from WordPress.com, which sends the video's VideoPress ID. The pass is kept for a few minutes so it isn't requested on every view.

VideoPress is provided by WordPress.com: [Terms of Service](https://wordpress.com/tos/) and [Privacy Policy](https://automattic.com/privacy/).

== Installation ==

1. In **Plugins → Add New**, search for PressShot, then install and activate it.
2. Make sure **Settings → Permalinks** is set to anything except Plain, and click **Save Changes**.
3. Add teammates as users who can upload files (Author or above).
4. Each person connects the PressShot Mac app with **Connect a site directly** and approves it on the site's Approve page.
5. Visit `/shots`.

== Screenshots ==

1. The Library at /shots: every screenshot and recording on your site, with folders and tags in the sidebar.
2. A folder of shots in grid view.
3. Share any shot with a link, and give it an expiry date if you like.
4. What someone sees when they open a share link: the shot, with Download and Copy link.

== Frequently Asked Questions ==

= Does it work with plain permalinks? =

No. `/shots` and the share pages at `/s/…` need pretty permalinks.

= Can I use a page cache? =

Yes. Share pages and their files at `/s/…` tell page caches not to keep a copy, so a revoked link stops working right away. That covers WordPress.com's own page cache and any cache that honors `DONOTCACHEPAGE`; if yours ignores both, exclude `/s/`. Never serve `/shots` from a shared page cache either: the Library page carries a REST nonce that belongs to the person viewing it. Most caches skip signed-in visitors already; if yours doesn't, exclude `/shots`.

= Can I change the /shots address? =

Yes, with the `pressshot_shots_path` filter. Save **Settings → Permalinks** afterward.

= Are shots private? =

On a team site, every shot is visible to everyone who can upload, and to site administrators in wp-admin. For private shots, use a site only you're on.

= Are the files themselves private? =

Not on their own. The plugin hides shots from WordPress's public listings, and its own routes check who's asking. But each image or video still lives at a normal uploads address, and that address isn't secret. Anyone who has the exact address can open the file, and revoking a link doesn't change that. Only a private WordPress.com site or server rules that block the uploads folder protect the files themselves. A private site also blocks the `/s/` share pages unless an administrator turns on **Settings → PressShot → Let share links open while this site is Private**; once it's on, every live link on the site opens for anyone who has it. The guide [Share links from a private WordPress.com site](https://github.com/dhanson-wp/pressshot-plugin/blob/main/docs/guides/private-site-sharing.md) explains when to turn it on and which links to revoke first.

= Does revoking a link stop a VideoPress video? =

We're still checking. Revoking a link closes its share page. Whether it also stops the VideoPress video from playing for someone who already has its VideoPress address hasn't been verified yet, so don't count on it.

= What happens to my shots if I delete the plugin? =

They stay. Shots are ordinary files in your Media Library, and their folders and tags are kept, so reinstalling brings the Library back as it was. Deleting the plugin removes its settings, every share link, and its cached VideoPress passes, so old share links stop working.

= Does it need WordPress.com? =

No. It works on self-hosted WordPress and on WordPress.com plans that allow plugins.

== Changelog ==

= 1.1.8 =
* Only the person who uploaded a VideoPress recording can add it to the Library as theirs. VideoPress files every upload under the site's own account, and the plugin used to go by the video's ID, which other people on the site can see. It now signs a filename for each recording before the upload and checks it afterward.
* Recordings sent to VideoPress need a PressShot for Mac release newer than 1.0.10 to join the Library. With an older app the recording still uploads and you still get its link, but it isn't added to the Library. Screenshots, and recordings that go to the Media Library, work as before.

= 1.1.7 =
* Share links open again on a WordPress.com site set to Private. WordPress.com started turning away signed-out REST requests on private sites before any plugin could answer, so a share page loaded without its image or video. Share pages now load their files from the link's own address (`/s/…?media=` and `?poster=`), which opens wherever the page itself does, and they don't use the REST API at all.
* Link previews in Slack and other chat apps use the same addresses, so a shot shared from a private site shows up inline too.
* The REST routes under `/pressshot/v1/links/` still answer on sites that let visitors use the REST API.
* A revoked or expired share link stops working right away on WordPress.com. Its page cache could keep showing a share page, and the link's details, for up to five minutes after the link ended, whatever the page's headers said. Share pages, their files, and the link routes now tell it not to keep a copy, along with any other page cache that honors `DONOTCACHEPAGE`.

= 1.1.6 =
* Nothing changes in the plugin itself. The source now has one-line scripts for checking, packaging, and releasing it to WordPress.org.

= 1.1.5 =
* Deleting the plugin now cleans up after itself: its settings, every share link, and its cached VideoPress passes go. Your shots stay in the Media Library with their folders and tags, so reinstalling brings the Library back.
* The External services section now names every place VideoPress is used: the player in the Library and on share pages, recording stills, and the playback passes for private videos.
* The sign-in link on `/shots` always points back to your own site's address, whatever address the visitor's browser sent.
* Ready for WordPress.org review: input from the server is sanitized, the public share-link routes say why they're public, REST settings have types, every message uses the plugin's text domain, and rewrite rules are rebuilt from wp-admin instead of on every request after an update.
* A recording's still that fails to load still falls back to the Recording tile, now without inline script.

= 1.1.4 =
* The plugin page now says how Slack shows a share link: as a preview card with the shot as a thumbnail beside its name. Nothing changes in the plugin itself.

= 1.1.3 =
* New screenshots for the plugin page, taken on a clean demo site: every shot has a real title, and the share dialog shows a real web address instead of a local one. Nothing changes in the plugin itself.

= 1.1.2 =
* The plugin page is ready for the WordPress.org directory: a new description, screenshots with captions, and an External services section that says exactly what the VideoPress player sends to WordPress.com and when. Nothing changes in the plugin itself.
* The plugin ZIP now includes the built Library app and leaves out development-only files.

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
