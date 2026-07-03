=== Tainacan Restrictive Taxonomy ===
Contributors: wetah, tainacan
Tags: tainacan, taxonomy, access control, permissions
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.0
Stable tag: 0.0.3
Requires Plugins: tainacan
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Restrict Tainacan item editing by taxonomy terms assigned to each user profile.

== Description ==

[Tainacan](https://tainacan.org/) is an open-source, powerful and flexible digital repository platform for WordPress.

**Tainacan Restrictive Taxonomy** extends [Tainacan](https://wordpress.org/plugins/tainacan/) by letting you choose one taxonomy as the basis for per-user access control. Assign taxonomy terms to each user, and they will only be able to edit items that share at least one of those terms in the restrictive taxonomy.

This is useful for large repositories where different teams, departments, or curators should manage only their own subset of items — for example, by institution, collection unit, or geographic region.

= Key features =

* **Restrictive taxonomy setting** — Pick which Tainacan taxonomy drives access rules under **Tainacan → Others → Settings → Tainacan Restrictive Taxonomy**
* **Per-user term assignment** — Select allowed terms on each user's WordPress profile
* **Capability-based editing limits** — Users without a matching term on an item cannot edit, publish, or delete it
* **Optional admin item filtering** — Optionally hide items the user cannot edit from the Tainacan admin listing (editing restrictions still apply when disabled)
* **Automatic term on new items** — When a user creates an item without terms in the restrictive taxonomy, their assigned terms are applied automatically

= How it works =

1. Install and activate **Tainacan** and **Tainacan Restrictive Taxonomy**
2. In **Tainacan → Others → Settings**, open **Tainacan Restrictive Taxonomy** and select the taxonomy to use
3. Edit each user's profile and choose the taxonomy terms they are allowed to work with
4. Users will only be able to edit items that include at least one of their assigned terms

If no terms are assigned to a user, no restriction is applied for that user.

= Settings =

Under **Tainacan → Others → Settings → Tainacan Restrictive Taxonomy**:

* **Restrictive Taxonomy** — The taxonomy used to evaluate access
* **Filter items in admin** — When enabled, the Tainacan admin only lists items the user can edit; when disabled, all items are listed but editing restrictions still apply

== Installation ==

= Automatic installation =

1. Go to **Plugins → Add New** in your WordPress admin
2. Search for "Tainacan Restrictive Taxonomy"
3. Click **Install Now**, then **Activate**
4. Configure the plugin under **Tainacan → Others → Settings**

= Manual installation =

1. Upload the `tainacan-restrictive-taxonomy` folder to `/wp-content/plugins/`
2. Activate the plugin through the **Plugins** menu in WordPress
3. Make sure [Tainacan](https://wordpress.org/plugins/tainacan/) is installed and active
4. Open **Tainacan → Others → Settings** and select your restrictive taxonomy

= Requirements =

* WordPress 6.0 or higher
* PHP 7.0 or higher
* [Tainacan](https://wordpress.org/plugins/tainacan/) plugin active

== Frequently Asked Questions ==

= Do I need the Tainacan plugin? =

Yes. This plugin requires Tainacan to be installed and active. It will not work on its own.

= Which taxonomy should I use? =

Use any Tainacan taxonomy that meaningfully divides your items — for example, institution, department, or project. The taxonomy should be attached to the collections whose items you want to restrict.

= What happens if a user has no terms selected? =

No restriction is applied for that user. They keep their normal Tainacan capabilities.

= Can users still see items they cannot edit? =

By default, the admin item list is filtered so they only see items they can edit. You can disable **Filter items in admin** in settings to show all items while still blocking edits on items without matching terms.

= Are new items automatically tagged? =

Yes. When a user creates an item that does not yet have terms in the restrictive taxonomy, the plugin assigns the user's configured terms automatically.

= Does this affect the public site or REST API? =

The optional admin listing filter uses Tainacan's `tainacan-fetch-args` hook and affects item queries in contexts where that filter runs (including the admin REST API). Capability checks apply when users attempt to edit items. Review your setup if you expose Tainacan data publicly.

== Changelog ==

= 0.0.4 =
* Adds a permission check to prevent users from managing other users' restrictive taxonomy terms
* Bump plugin version

= 0.0.3 =
* Add **Filter items in admin** setting to optionally hide non-editable items from the Tainacan admin listing
* Bump plugin version

= 0.0.2 =
* Plugin structure and settings integration improvements

= 0.0.1 =
* Initial release
* Restrictive taxonomy selection in Tainacan settings
* Per-user taxonomy term assignment on user profiles
* Capability-based item editing restrictions
* Automatic term assignment on new items

== Upgrade Notice ==

= 0.0.4 =
* Adds a permission check to prevent users from managing other users' restrictive taxonomy terms
* Bump plugin version

== Development ==

* **Source code**: [https://github.com/tainacan/tainacan-restrictive-taxonomy](https://github.com/tainacan/tainacan-restrictive-taxonomy)
* **License**: GPLv3 or later
