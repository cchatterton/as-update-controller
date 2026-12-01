#!/usr/bin/env python3
"""Publish a bounded, auditable collection release timeline. Run manually."""
import concurrent.futures
import datetime
import json
import subprocess
import time
from pathlib import Path
from urllib.parse import quote

ROOT = Path(__file__).resolve().parent.parent
OWNER = "cchatterton"
WINDOW_DAYS = 365


def releases(repo, cutoff):
    records = []
    for page in range(1, 6):
        endpoint = f"repos/{OWNER}/{quote(repo, safe='')}/releases?per_page=100&page={page}"
        for attempt in range(3):
            result = subprocess.run(["gh", "api", endpoint], capture_output=True, text=True, timeout=45)
            if result.returncode == 0:
                break
            if attempt < 2:
                time.sleep(2 ** attempt)
        else:
            raise RuntimeError(f"GitHub release request failed for {repo}: {result.stderr.strip()}")
        batch = json.loads(result.stdout)
        if not isinstance(batch, list):
            raise ValueError(f"Invalid GitHub releases response for {repo}")
        for entry in batch:
            if entry.get("draft") or entry.get("prerelease") or not entry.get("published_at"):
                continue
            when = datetime.datetime.fromisoformat(entry["published_at"].replace("Z", "+00:00"))
            if when >= cutoff:
                records.append({"tag": entry["tag_name"], "published_at": entry["published_at"]})
        if len(batch) < 100 or all(
            datetime.datetime.fromisoformat((item.get("published_at") or "1970-01-01T00:00:00Z").replace("Z", "+00:00")) < cutoff
            for item in batch
        ):
            break
    else:
        raise ValueError(f"Release history for {repo} exceeds five pages; increase the publication bound")
    return records


def main():
    registry = json.loads((ROOT / "catalogue-registry.json").read_text())
    repos = {p["repo"] for c in registry["catalogs"] for p in c["plugins"] if p.get("source") == "github" and p.get("owner") == OWNER}
    repos.add("fusion-controller")
    now = datetime.datetime.now(datetime.timezone.utc)
    cutoff = now - datetime.timedelta(days=WINDOW_DAYS)
    with concurrent.futures.ThreadPoolExecutor(max_workers=8) as pool:
        futures = {pool.submit(releases, repo, cutoff): repo for repo in repos}
        data = {OWNER + "/" + futures[future]: future.result() for future in concurrent.futures.as_completed(futures)}
    output = {"schema": 1, "published_at": now.isoformat().replace("+00:00", "Z"), "window_days": WINDOW_DAYS, "repositories": dict(sorted(data.items()))}
    target = ROOT / "collection-activity.json"
    target.write_text(json.dumps(output, indent=2) + "\n")
    print(f"Published {sum(map(len, data.values()))} stable release events from {len(data)} repositories to {target.name}")


if __name__ == "__main__":
    main()
