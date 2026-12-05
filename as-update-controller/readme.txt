=== AS Update Controller ===
Contributors:
Tags: updates, plugins, catalog, alphasys
Requires at least: 6.5
Tested up to: 7.1.2
Stable tag: 1.1.14
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

An AlphaSys-led Collections controller with guided plugin updates.

== Description ==

AS Update Controller is an AlphaSys-branded fork of TN Update Controller's Collections workflow. It publishes its own collection registry and AlphaSys release feed. AlphaSys 26 is selected on new sites; Partner releases 25, 26 and 27 (Techn-authored), Fusion 27, Premium 27 and GF Addon 27 are available. At least one AlphaSys release containing this controller must remain selected.

Each selected collection has Collection Health, Updates available and Plugins tabs. An explicit Check for updates reads the AlphaSys registry, release and activity feeds, selected Techn and Fusion feeds, and WordPress's existing plugin update providers. The activity snapshot shows releases across 12 completed weeks, the average per week, this week so far and the latest release; Fusion shows mirror package releases rather than upstream development. Normal page rendering makes no metadata requests. GitHub packages are checked against their published SHA-256 and ZIP root before installation. New installs remain inactive; updates preserve activation state. Checks are manual only.

The Dev/Staging and Production control at the bottom of Plugins > Collections sets whether hosted plugins in selected collections appear in native WordPress plugin lists and update counts. Production hides hosted plugins and the Installed Plugins, Add Plugin and Plugin File Editor submenu links; Dev/Staging shows them. Mirrored and Other plugins remain visible in both modes. Save collections applies the choice. A separate Check for updates button beside it checks all saved selected collections. Every Updates available tab ends with direct links to the native Installed Plugins and Add Plugins pages. The controller remains visible for recovery. This presentation option does not uninstall plugins or stop collection updates.

Fusion 27 contains 18 general mirrors, including the five added WordPress.org plugins. Premium 27 contains seven mirrors, including Font Awesome and WP All Import, and GF Addon 27 contains five. Existing Fusion 26 selections map to Fusion 27. The current mirror index does not yet publish packages for the ten vendor plugins in Premium and GF Addon, so those installed plugins use their native update providers where available. The six new WordPress.org entries use native WordPress installation and updates until mirror packages are published.

On a short crossover with both controllers active, TN retains the collection menus and update hooks. AS does not add duplicate screens or update projections. When TN is deactivated, AS takes over with its own saved collection selection. The controllers have separate state and published registries.

== Installation ==

1. Upload the as-update-controller.zip release asset through Plugins > Add Plugin > Upload Plugin.
2. Activate it, or Network Activate on multisite.
3. Open Plugins > Collections and select the releases this site uses.
4. Open AlphaSys Plugins and choose Check for updates, then review and apply selected updates.

Use the published release ZIP, not GitHub's source code archive. Installing or activating this controller does not automatically install or update other plugins.

== External services ==

An explicit check requests this repository's collection registry, AlphaSys release feed and collection activity snapshot from raw.githubusercontent.com. If selected, it also requests the Techn release feed and Fusion mirror index. GitHub receives the site's server IP and ordinary connection metadata, but no site inventory or token. WordPress native update providers may receive normal plugin update information. Package installation downloads its ZIP from the verified provider.

Terms: https://docs.github.com/en/site-policy/github-terms/github-terms-of-service
Privacy: https://docs.github.com/en/site-policy/privacy-policies/github-general-privacy-statement

== Changelog ==

= 1.1.14 =
* Rename the collection setting to Controller Mode, remove redundant explanatory copy and place Save collections beside Check for updates.

= 1.1.13 =
* Hide the three native Installed Plugins, Add Plugin and Plugin File Editor submenu links in Production mode. Restore them in Dev/Staging.
* Add direct native Installed Plugins and Add Plugins links below every Updates available tab.
* Add a separate Check for updates button after Save collections to check all saved selected collections in one click.
* Remove the redundant saved-mode label from the segmented control.

= 1.1.12 =
* Show each collection's available update count as a red badge in its Plugins submenu, and refresh submenu counts after checks and updates.

= 1.1.11 =
* Show AlphaSys before the other collections in the Collections table and Plugins submenu.

= 1.1.10 =
* Move the collection name and selected release beneath the installed and updates count in the banner, using the same text styling. Remove the visible heading above the banner.
* Use a raised inner button for the selected Dev/Staging or Production mode. Move Font Awesome and WP All Import into Premium 27, and add five WordPress.org plugins to Fusion 27.

= 1.1.9 =
* Rename the collection tabs to Collection Health and Plugins for clearer navigation.

= 1.1.8 =
* Show Partner as the collection name for releases 25, 26 and 27, with one Partner Plugins submenu. Keep the release numbers in their own column.
* Split Fusion mirrors into Fusion 27, Premium 27 and GF Addon 27 without duplicate entries, and map existing Fusion 26 selections to Fusion 27.
* Clearly show the saved native plugin screen mode and mark the selected mode.

= 1.1.7 =
* Display Techn editions as Partner 25, 26 and 27 Plugins in the AlphaSys Collections list and label the grouped submenu with the newest selected Partner edition. Keep collection IDs and Techn authorship intact.

= 1.1.6 =
* Show elapsed days since the last update in the Other Plugins health table and omit unavailable next-release forecast messages.

= 1.1.5 =
* Limit Production native-screen hiding to hosted collection plugins and clarify the mode explanation. Mirrored and Other plugins remain visible.

= 1.1.4 =
* Replace the native plugin visibility checkbox with a Dev/Staging or Production control and clarify the Production behaviour.

= 1.1.3 =
* Restore the native plugin visibility checkbox to the bottom of Plugins > Collections.

= 1.1.2 =
* Move the native plugin visibility checkbox to the bottom of each collection's Catalog tab, with a separate Save visibility button.

= 1.1.1 =
* Align Health check totals and average with the 12 completed weeks in the chart, and show this week so far separately.

= 1.1.0 =
* Add a primary collection health tab with a release timeline refreshed by Check for updates.
* Add an update-count badge, a collection declaration and shorter feature labels on collection cards.
* Add an opt-in setting to hide managed collection plugins from native installed and update lists and counts.

= 1.0.0 =
* Replace the older AlphaSys interface with the TN 0.10.9 Collections engine, adapted for an independent AlphaSys-led controller.
* Publish an AlphaSys-owned collection registry with the same initial collection choices.
* During a crossover, yield collection menus and update hooks to an active TN controller.
