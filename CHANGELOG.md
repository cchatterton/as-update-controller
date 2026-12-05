# Changelog

## 1.1.14 - 2026-12-05

- Rename the Collections page setting to Controller Mode.
- Remove the redundant Production and footer explanations from that page.
- Place Save collections and Check for updates side by side as separate actions.

## 1.1.13 - 2026-12-05

- Hide Installed Plugins, Add Plugin and Plugin File Editor from the Plugins submenu in Production mode. Restore those links in Dev/Staging mode.
- Add direct native Installed Plugins and Add Plugins links below every Updates available tab.
- Add a separate Check for updates button after Save collections on the Collections page; it checks all saved selected collections in one click.
- Remove the redundant saved-mode label from the segmented control.

## 1.1.12 - 2026-12-05

- Add numbered red update badges to collection submenus, using the same available update counts as their Updates available tabs.
- Refresh submenu badges after manual checks and update operations without making metadata requests when rendering the menu.

## 1.1.11 - 2026-12-05

- Show AlphaSys above the other collections in the Collections table and Plugins submenu.

## 1.1.10 - 2026-12-05

- Move the collection name and selected release below the installed and updates count in the banner, at the same text size and weight.
- Remove the visible page heading above the banner while retaining an accessible heading for screen readers.
- Restyle the mode selector as a segmented control with a raised selected button and move the saved-mode caption below it.
- Move Font Awesome from Fusion 27 to Premium 27.
- Add All in One SEO, Index WP MySQL For Speed, Site Kit by Google, WP-Optimize and Yoast Duplicate Post to Fusion 27; add WP All Import to Premium 27. These use native WordPress installation and updates until mirror packages are available.

## 1.1.9 - 2026-12-05

- Rename the collection Health check and Catalog tabs to Collection Health and Plugins. Their contents and URLs remain the same.

## 1.1.8 - 2026-12-05

- Show Partner as the collection name for the Techn-authored 27, 26 and 25 releases, with release numbers only in the Release column.
- Label the grouped submenu Partner Plugins once. Preserve AlphaSys, Partner collection IDs and TN controller behaviour.
- Split the Fusion mirrors into Fusion 27, Premium 27 and GF Addon 27, with ten requested plugins moved out of Fusion and saved Fusion 26 selections mapped to Fusion 27.
- Show the saved Dev/Staging or Production mode next to a clearer selected mode control.

## 1.1.7 - 2026-12-05

- Rename the Techn 25, 26 and 27 collection display labels to Partner 25, 26 and 27 Plugins in the AlphaSys controller.
- Use the newest selected Partner edition for the grouped submenu and page heading while keeping AlphaSys and Fusion labels unchanged.
- Keep `techn-*` registry identities, Techn authorship, source feeds and TN controller behaviour unchanged.

## 1.1.6 - 2026-12-01

- Show elapsed days since last update in the Other Plugins health table instead of a date.
- Omit the unavailable next-release window and estimate disclaimer text; show a historical window only when recent release timing supports one.

## 1.1.5 - 2026-12-01

- Limit Production native-screen hiding to trusted installed plugins in selected hosted collections. Mirrored and Other plugins remain visible in native plugin lists and update counts.
- Clarify the Production mode explanation on the Collections page.

## 1.1.4 - 2026-12-01

- Replace the native plugin visibility checkbox with a two-option Dev/Staging or Production control on Plugins → Collections.
- Production hides plugins managed by selected collections from native WordPress plugin lists and update counts; Dev/Staging shows them. Existing saved checkbox choices map to the corresponding mode.

## 1.1.3 - 2026-12-01

- Restore the native plugin visibility checkbox to the bottom of Plugins → Collections after the unnecessary move in 1.1.2.
- Keep the 12-week health summary introduced in 1.1.1.

## 1.1.2 - 2026-12-01

- Move the native plugin visibility checkbox to the bottom of each collection's Catalog tab, where collection managers expect it.
- Save visibility independently from the selected release choices and return to the same Catalog tab with confirmation.

## 1.1.1 - 2026-12-01

- Align the Health check tiles with the chart's 12 completed weeks: total releases, average releases per week, this week so far, and latest release.
- Use the WordPress site's week start and timezone for weekly counts so a partial current week does not lower the 12-week average.

## 1.1.0 - 2026-12-01

- Add a primary Health check tab with collection-level stable release counts, cadence, latest release, a weekly timeline and a cautious next-release estimate. Manual checks refresh a published activity snapshot.
- Add a red count badge to Updates available and a declaration on AlphaSys and Techn collection pages.
- Add an opt-in setting to hide managed collection plugins from native WordPress installed-plugin lists and update counts while preserving the controller's recovery path.
- Show owned collection cards as feature names without redundant TN, Techn, AS or AlphaSys prefixes.

## 1.0.0 - 2026-12-01

- Replace the older AlphaSys controller implementation with the TN 0.10.9 Collections engine adapted for AlphaSys ownership.
- Publish a separate AlphaSys collection registry with the same initial Techn, AlphaSys and Fusion choices, replacing the TN controller entry with the AS controller entry.
- Keep AlphaSys release metadata, namespace, state, ZIP and publication independent. During crossover, yield collection menus and update hooks to an active TN controller until it is deactivated.

## 0.9.5 - 2026-11-14

- Remove the redundant Manual checks only label from the controller status line.

## 0.9.4 - 2026-11-14

- Remove the redundant GitHub column from Updates available. The available version still links to release notes.

## 0.9.3 - 2026-11-14

- Remove the unused Settings tab.

## 0.9.2 - 2026-10-10

- Mark AS Managed Services Reporting and AS Transcript Themes exclusive and remove their controller domain restrictions.
- Support exclusive plugins: hide uninstalled entries and require manual first installation; preserve installed lifecycle and update management.
- Publish and validate the boolean exclusive exception independently of domain restrictions and readiness.

## 0.9.1 - 2026-10-04

- Close the check dialog after a successful check, including controller-first results, and focus the refreshed Updates available tab.
- Keep incomplete checks and errors visible.

## 0.9.0 - 2026-10-04

- Restore public JSON catalogue checking: one download per click, no GitHub API/token or per-repository scanning on WordPress.
- Evaluate the controller entry first and stop for its update; otherwise process all entries from the same JSON.
- Preserve shared local released/installed versions, installed state and alpha/beta; retain previous records on failed checks.
- Make catalogue publication mandatory for every stable feature-plugin/controller release.
- Add targeted publisher verification with --repo and --expect-version, preserving other verified entries.

## 0.8.1 - 2026-10-04

- Check the initiating controller’s stable release first on every manual check.
- If newer, verify and list only that controller update, then stop before listing or checking other repositories.
- Continue to shared repository discovery only when the controller is current; failed controller verification stops with previous metadata retained.
- Keep updates explicit: update the controller, then click Check for updates again.

## 0.8.0 - 2026-10-04

- Share one `github-cchatterton` table across both controllers, recording repository, author, released version, local version, installed state and alpha/beta.
- Check fresh GitHub API metadata on every click; remove cooldowns, timed ignore lists, stored backoff and the separate full-audit control.
- Batch up to 100 repositories and release versions per authenticated GraphQL request; retain public REST support without a token.
- Reuse unchanged verified package metadata across brands; inspect only new or changed release assets and retain last-good results on failures.
- Synchronise local installation state after checks and native plugin actions; preserve manual-only operation and separate branded catalogues.

## 0.7.1 - 2026-10-04

- Persist learned other-author/non-plugin exclusions for 24 hours, with rule-change invalidation and an explicit full recheck.
- Use the canonical public stable-release tag for known identities; reuse verified immutable releases without downloading unchanged ZIPs.
- Verify only new versions and keep installed/library checks working independently of new-repository API quotas.
- Process up to five short transitions per browser request to reduce WordPress bootstrap overhead.
- Cover fifteen rapid releases and quota-exhausted discovery with regression tests.

## 0.7.0 - 2026-10-04

- Check for updates now enumerates GitHub releases directly; new plugins and releases no longer wait for catalogue publication.
- Inspect released ZIPs without executing code; verify brand, identity, version, domain policy and checksum.
- Refresh the library and installed update notices as each package verifies, preserving previous results on failure.
- Add bounded progress steps, interruption recovery, quota retry timing and an optional server-side GitHub token.
- Keep all scans explicitly user-driven, including row actions; no cron, background polling or navigation-triggered scan.
- Retain static catalogue publishing for older controller versions and release audits.

## 0.6.0 - 2026-10-04

- Discover public stable plugins from verified owner and package authorship without per-plugin registration; keep reviewed exceptions and identity pins.
- Make checks strictly manual, remove old schedules on upgrade, and disable generic force-check and background discovery paths.
- Refresh available capabilities and installed update status together while respecting cooldowns, locks, backoff and last-good metadata.
- Withdraw excluded capabilities and their controller-owned stale update notices without touching unrelated providers.
- Add publisher and WordPress regression tests and document the explicit publication workflow.

## 0.5.7 - 2026-10-03

- Clarify active catalogue cards by showing the installed plugin version and the latest catalogue version separately.

## 0.5.6 - 2026-10-03

- Read the catalogue through GitHub's contents API and decode the verified catalogue payload so manual checks are not blocked by stale raw-file caches.

## 0.5.5 - 2026-10-03

- Refresh the AlphaSys catalogue during WordPress native forced update checks so newly published plugin releases appear in the standard update flow.

## 0.5.4 - 2026-10-01

- Recognise audited pre-controller WP Pattern Import installs so they can be updated into the AlphaSys-managed package instead of being shown as an identity conflict.
- Treat active feature-plugin client registration as a valid local identity signal when it matches the approved repository.

## 0.5.3 - 2026-10-01

- Add a cache-busting parameter to forced manual catalogue checks so newly published catalogue entries are visible immediately through GitHub raw content.

## 0.5.2 - 2026-10-01

- Force an immediate remote catalogue refresh when an authorised user clicks Check for updates, while still respecting in-progress checks and remote retry backoff.
- Keep newly published catalogue items discoverable without requiring a controller package release.
- Identify catalogue requests with the AS Update Controller User-Agent.

## 0.5.1 - 2026-10-01

- Bundle WP Pattern Import in the approved AlphaSys registry so refreshed catalogues and installed controller packages recognise the production plugin identity.
- Republish the verified catalogue with WP Pattern Import 0.13.0.

## 0.5.0 - 2026-09-26

- Read domain restrictions from plugin release headers via the verified catalogue. Show all catalogue plugins on localhost. Accept new approved same-brand catalogue entries without controller releases; keep executable legacy trust bundled.

## 0.4.5 - 2026-09-26

- Support exact localhost allowlist entries alongside domain/subdomain restrictions. Restrict Transcript Themes to alphasys.com.au, its subdomains and localhost.

## 0.4.4 - 2026-09-26

- Remove the redundant Update discovery heading and introductory text from Settings.

## 0.4.3 - 2026-09-26

- Promote the controller to Alpha following standards and single-site/multisite verification.
- Set bundled catalogue readiness to non-beta; retain the 0.4.2 card cleanup and 0.4.1 lifecycle grouping fixes.

## 0.4.2 - 2026-09-26

- Remove the catalogue heading/search toolbar.
- Remove redundant catalogue card status strips, including Not installed, Active and Installed/inactive. Group headings and state-specific actions already convey lifecycle state.
- Retain version requirements, Beta chips and compatibility warnings.

## 0.4.1 - 2026-09-26

- Add Installed between Active and Available; keep beta installed plugins in Installed and retain their chip.
- Active cards offer Deactivate; Installed cards offer Activate and Delete; uninstalled Available/Beta cards offer Install. Updates remain on Updates available.
- Render refreshed state through authenticated AJAX instead of fetching potentially cached page HTML. Preserve successful action feedback if the refresh fails.

## 0.4.0 - 2026-09-26

- Replace the Installed tab with Updates available; retain the full catalogue.
- Add card activation/deactivation and confirmed deletion, with network scope and active-site deletion protection.
- Enforce configured domain allowlists for catalogue visibility and managed downloads.
- Remove Manage plugin and place small Beta chips at the bottom-right of cards.

## 0.3.0 - 2026-09-26

- Group catalogue cards into Active plugins, inactive/non-installed Available plugins, and inactive/non-installed Beta plugins.
- Keep active beta plugins in Active and show a Beta chip in cards and the installed list.
- Add explicit boolean beta metadata, validate published values and use bundled defaults for older cached catalogues.
- Mark the ten migrated Techn plugins non-beta; all other Techn entries and all AlphaSys entries except the migrated AS Local CSS remain beta until reviewed against the new standards.
- Keep search working across groups and hide sections with no matching cards.
- Preserve PHP 7.4 compatibility and existing installation/update behaviour.

## 0.2.0 - 2026-09-26

- Split installed and available versions into separate columns; link available versions to release notes and add a GitHub column.
- Remove per-row checks, update-management text, setup notices, persistent success/history panels and settings recovery/status sections.
- Simplify catalogue cards by removing repeated brand banners and author labels.
- Add modal checking feedback and animated, per-plugin update progress with concise completion results and expandable failures.
- Refresh lists in place; retain interruption recovery and compact access to unresolved results.
- Add keyboard focus handling, reduced-motion styling, disabled selection explanations and selection-aware update controls.
- Preserve PHP 7.4 compatibility, separate brand catalogues and network-free metadata rendering.

## 0.1.1 - 2026-09-26

- Support PHP 7.4 to match the minimum PHP version for WordPress 7.0.
- Replace PHP 8-only union return declarations with equivalent PHPDoc types without changing updater behaviour.
- Align the client installation contract with PHP 7.4 compatibility.

## 0.1.0 - 2026-09-26

- Add a AlphaSys-only verified plugin catalogue with Installed, Catalogue and Settings views.
- Add background/manual discovery with durable metadata, atomic locking and retry backoff.
- Integrate native WordPress updates, inactive plugins, checksummed packages and resumable batches.
- Add audited legacy-updater suppression and migration status without replacing feature plugins on activation.
- Publish the version 1 client bootstrap contract and controller recovery instructions.
