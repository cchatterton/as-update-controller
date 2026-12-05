# AS Update Controller

The AlphaSys-led fork of [TN Update Controller](https://github.com/cchatterton/tn-update-controller). It uses the same Collections workflow, with its own repository, release ZIP, collection registry, AlphaSys release feed, namespace and saved WordPress state. Install the [latest AS release ZIP](https://github.com/cchatterton/as-update-controller/releases/latest/download/as-update-controller.zip), not GitHub's source archive.

WordPress 6.5+ and PHP 7.4+ are required. On multisite, network activate it. Open **Plugins → Collections** to choose releases; **Plugins → AlphaSys Plugins** is the default collection. AlphaSys 26 is selected on a new site. Partner releases 25, 26 and 27 (Techn-authored), Fusion 27, Premium 27 and GF Addon 27 are also available. At least one AlphaSys release containing this controller must remain selected.

Each selected collection has **Collection Health**, **Updates available** and **Plugins** tabs. An authorised **Check for updates** fetches this repository's collection registry, AlphaSys release feed and published activity snapshot, plus the Techn and Fusion feeds when selected. Package metadata comes from the owning published source. The health view shows releases in the last 12 completed weeks, their average per week, this week so far and the latest release; Fusion release activity describes mirrors, not upstream development. The Other Plugins health table shows elapsed days since each known update. Ordinary page rendering uses local state and makes no metadata HTTP requests. New plugin installs remain inactive, updates preserve activation state, and the controller updates itself last. Checks are manual; no discovery or publication scan is scheduled on the site.

At the bottom of **Plugins → Collections**, below the collection table, a two-option **Dev/Staging | Production** control determines whether trusted installed plugins in selected hosted collections appear in native WordPress plugin lists and update counts. Production hides those hosted plugins; Dev/Staging shows them. Mirrored and Other plugins remain visible in both modes. **Save collections** saves the choice with the selected releases. The controller itself stays visible for recovery. This changes display only; collection management and manual checks remain available.

## Independence and crossover

Fusion 27 contains the general mirror plugins; Premium 27 and GF Addon 27 contain the specified premium and Gravity Forms add-ons. Existing Fusion 26 selections map to Fusion 27. The current Fusion mirror index does not publish packages for the ten Premium and GF Addon plugins, so updates for those installed plugins depend on their native vendor providers until mirror releases are published.

The AS registry and feed are published from this repository. They may diverge from TN's registry over time. Its `asuc_` functions and options remain separate from TN's `tnuc_` functions and options. Verified repository rows use the compatible shared `github-cchatterton` table and writer lock.

Only one controller should lead a site in normal operation. During a brief crossover with both plugins active, TN retains its collection menus and update hooks; AS suppresses reviewed AlphaSys legacy updaters but does not present duplicate screens or project duplicate updates. When TN is deactivated, AS takes over on the next request using its own saved collection selection. This behavior does not change the TN plugin or TN's published catalogue.

## Publishing

Every stable AlphaSys plugin release must refresh this repository's `catalogue.json` after its ZIP is verified. Run `python3 scripts/publish-catalogue.py --repo <repo> --expect-version <version>`, then `python3 scripts/publish-activity.py`; commit and push both results, then verify the public raw JSON. Also rerun the activity publisher after a Techn or Fusion release when those collection timelines need to reflect it. Collection membership is edited independently in `catalogue-registry.json`; run `python3 scripts/render-catalogs.py` and commit the generated readable lists. Registry and catalogue publication are manual.

For controller releases, update the plugin header, readme and changelog version, run `bash scripts/build-plugin-zip.sh`, commit the root ZIP, publish the matching tagged GitHub release asset, then publish its verified catalogue entry. See [validation](docs/VALIDATION.md), [collection registry](docs/CATALOGUE-REGISTRY.md), and [client integration](docs/CLIENT-API.md).
