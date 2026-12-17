---
name: bump-version
description: Use when the user wants to bump the plugin version (e.g. "bump version", "/bump-version").
---

# Bump Version Skill

Use this skill when the user wants to bump the plugin version (e.g. "bump version", "/bump-version").

Version bumps go through a pull request, because `master` only accepts changes via PRs.

- `bin/bump-version.sh <version>` updates `rs-csv-importer-media-addon.php`, `README.md`, and `package.json`.
- When a PR from a `release/*` branch is merged, CI (`.github/workflows/draft-release.yml`) creates a
  draft GitHub release targeting the merge commit, with the changelog section as its notes.
- Publishing the draft in the GitHub web UI creates the tag on that merge commit and triggers the
  release job (`.github/workflows/release.yml`), which runs lint and tests, then builds the plugin
  zip and attaches it to the release. It deploys to WordPress.org only when the `WPORG_DEPLOY`
  repository variable is `true`.

## Steps

1. **Make sure the changelog is ready**

   Check that `README.md` has unreleased changes recorded under the `### Unreleased` heading in the
   `## Changelog` section. If recent merged PRs aren't reflected yet, add entries there first,
   creating the `### Unreleased` heading above the latest version if it doesn't exist:

   ```bash
   gh pr list --state merged --limit 10 --repo torounit/rs-csv-importer-media-addon
   ```

   Entry format:

   ```markdown
   ### Unreleased

   * Change description 1
   * Change description 2
   ```

2. **Create a release branch from the latest `master`**

   Choose the version following [Semantic Versioning](https://semver.org/).

   ```bash
   git switch master && git pull --ff-only
   git switch -c release/<version>
   ```

3. **Bump the version**

   ```bash
   bash bin/bump-version.sh <version>
   ```

   This updates:
   - `rs-csv-importer-media-addon.php`: the `Version:` header
   - `README.md`: `Stable tag:`, and the `### Unreleased` heading becomes
     `### <version>`. No empty `### Unreleased` heading is left behind, since it would ship to
     WordPress.org.
   - `package.json`: the `version` field

   Review the diff, and check it with `bin/check-version.sh <version>`, before committing.

4. **Commit, push, and open a PR**

   ```bash
   git commit -am "Release <version>"
   git push -u origin release/<version>
   gh pr create --base master --title "Release <version>"
   ```

5. **Publish the draft release**

   After the PR is merged, CI creates a draft release `<version>`. Ask the user to review and publish
   it in the GitHub web UI (https://github.com/torounit/rs-csv-importer-media-addon/releases). Publishing it tags
   the merge commit on `master` and attaches the plugin zip (and deploys to WordPress.org once
   `WPORG_DEPLOY` is set).

## Notes

- Write Changelog entries in English, based on PR titles and descriptions.
- `bin/bump-version.sh` checks everything before changing a file, so a failed run can be repeated:
  the version must be `1.2.3` (prereleases are not supported), and `README.md` needs a
  `### Unreleased` section with entries.
- `bin/check-version.sh <version>` checks that the files and the changelog are ready, and that no
  `### Unreleased` heading is left. CI runs it on the release PR
  ("Check Release Version") and when drafting with `--untagged`, which also refuses a version
  whose tag already exists, and when publishing. Run it locally after bumping.
- Do not edit version numbers in `rs-csv-importer-media-addon.php`, `package.json`, or the `Stable tag:` field
  by hand — use `bin/bump-version.sh`, so the files don't drift apart.
