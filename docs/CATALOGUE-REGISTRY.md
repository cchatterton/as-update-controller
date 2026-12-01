# AlphaSys Collections registry

`catalogue-registry.json` belongs to the AS controller repository. Its bundled copy in `as-update-controller/data/catalogue-registry.json` lets a new site render all collection choices without HTTP. The first release starts with AlphaSys 26, Techn 25, 26 and 27, and Fusion 26. These are initial choices shared with TN; subsequent membership, notices and release status may diverge independently.

The registry records collection membership, source, type, status and last updated date. It does not duplicate package versions. AlphaSys package versions and checksums come from this repository's `catalogue.json`; Techn versions come from TN's public feed; Fusion mirror versions come from its index. The AS controller is included in AlphaSys 26 and must remain in at least one selected AlphaSys release. The TN controller is not a member of this registry.

A new site selects the current AlphaSys release. Saved selections persist through controller upgrades. Selecting a collection does not install or delete plugins. If both controllers are temporarily active, TN remains the site lead until deactivated; AS then resumes its own saved choices.

For a membership edit, update the root registry and increment `revision`. Update the bundled copy when releasing a new controller ZIP. Run `python3 scripts/render-catalogs.py` to refresh `catalogs/*.md`, then commit and publish the root registry and readable lists together. `python3 scripts/render-catalogs.py --check` verifies their consistency. These publication steps are manual.
