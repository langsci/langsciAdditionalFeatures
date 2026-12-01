# Language Science Press Additional Features

A generic OMP 3.5 plugin bundling additional features. Each feature is a class
in `classes/features/` and is registered in `classes/FeatureRegistry.php`.
Features are enabled per press under Settings -> Workflow -> Submission ->
"Language Science Press Additional Features". Frontend display is left to a
(child) theme.

## Requirements

- OMP 3.5
- The queue and scheduled-task runner must be configured for jobs and
  background Hall of Fame snapshot rebuilds
- PHP SQLite and Node.js are required only to run the isolated test suites

## Installation

Install the plugin through OMP's plugin management page or deploy it under
`plugins/generic/langsciAdditionalFeatures`. Enable the container plugin for the
site or press, then enable individual features under **Settings -> Workflow ->
Submission -> Language Science Press Additional Features**.

## Features

### defaultPublicationFormats

When an editor with permission to edit publication metadata opens the format
grid, this feature initializes the selected, unpublished publication once. It
adds the legacy Datasets, PDF, Hardcover, Amazon and Paperhive formats that are
missing, after existing formats. Existing names, metadata and ordering are not
changed. Hardcover has width 180 and height 245, as in the old plugin; no
dimension units or remote URLs are assigned.

Later edits and deletions are respected. New versions inherit the initialization
marker and the formats copied by OMP, provided the container plugin is enabled
when the version is created. If the container plugin is disabled during
versioning, the marker cannot be copied; check the new version before enabling
the feature again. Publications with a nonempty legacy
`defaultPubFormatsCreated` setting are treated as already initialized; older
publications without it may receive missing defaults on their first visit.
Published versions are not initialized. Disabling the feature does not remove
formats or its marker. Disable the old defaultPublicationFormats plugin to
avoid competing behavior. If initialization fails, the transaction is rolled
back and OMP logs the hook error; opening the grid again retries it.

Run the isolated checks from the OMP root (requires PHP SQLite and the
installed OMP dependencies):

```bash
php plugins/generic/langsciAdditionalFeatures/tests/defaultPublicationFormats.php
```

These checks do not replace authenticated workflow and concurrent-request
tests on the target database.

### reviews

Enable Reviews per press; the active theme is responsible for displaying
review links. Managers and site administrators can manage them from Reviews ->
Manage reviews in the submission's editorial workflow. The editor and public
display list all reviews for the submission, including on previews and older
publication versions. New reviews are assigned to the submission's current
publication, regardless of the version selected in the workflow; edits preserve
the existing publication association. Dates are stored as YYYYMMDD and new or
changed links must use HTTP(S). Invalid legacy dates and links can be retained
unchanged while editing other fields.

The plugin installation migration creates `langsci_review_links` if absent or
validates and adopts the existing legacy table without copying its records. For
an installed plugin, use the OMP plugin upgrade process with a package containing
`upgrade.xml` so the migration runs; merely copying files or registering a new
version does not run that upgrade. Back up the database and plugin files before
upgrading. Incompatible schemas stop the migration with an error and must be
resolved before enabling the editor. Disable the old reviewsTab plugin after
migration to avoid competing editors.

Disabling the feature or plugin does not delete reviews. The migration does
not drop the table on rollback. Before uninstalling or rolling back, retain a
database backup and the existing table; restoring an older plugin version may
require restoring compatible files and database state. Do not remove the table
if legacy or public review data must be retained.

The `reviewsBySubmission` template variable contains `link`, `linkIsValid`,
`name`, `reviewer`, `date`, `dateIsValid`, and `money_quote` fields.
`linkIsValid` is true only for valid HTTP(S) URLs. Valid legacy YYYYMMDD
dates are provided as ISO dates with `dateIsValid` set to true;
invalid dates are provided unchanged with that flag set to false.
Disable the legacy bookPage plugin when using this feature and the LangSci
child theme to avoid duplicate reviews and its book-page template override.

To run the isolated migration, CRUD, workflow and theme integration checks
(requires Node.js, PHP SQLite and the installed OMP dependencies), from the
OMP root run:

```bash
php plugins/generic/langsciAdditionalFeatures/tests/reviewsBackend.php
node plugins/generic/langsciAdditionalFeatures/tests/reviewsWorkflow.cjs
php plugins/generic/langsciAdditionalFeatures/tests/reviews.php
```

These checks do not replace authenticated browser tests of the editor and its
authorization against the target installation.

### pubState

Adds a "Publication State" select (Forthcoming, Published, Superseded) before
the prefix field of the publication's Title & Abstract form. The value is stored
as publication setting `pubState` (1, 2, 3; default 1) and is available via the
API. Replaces the old PubState plugin; stored values are compatible.

Suggested theme CSS for the labels:

    .pubState_forthcoming, .pubState_superseded {
        color: black !important;
        vertical-align: super;
        font-size: 66%;
    }

### hallOfFame

Adds a cache-backed Hall of Fame for consenting users assigned to the
`Proofreader` user group in the current press. It preserves the achievement,
publication-status, percentile, recency, and series behavior. Individual
profile links are not added. Each contributor's bar is scaled against the
highest publication count across all medal groups.

The snapshot is rebuilt by a queued `HallOfFameSnapshotJob` and a daily
`HallOfFameScheduledTask`. The public `/halloffame` page reads only the cached
snapshot. The cache entry is context-specific and is replaced only after a
successful rebuild. No plugin-owned database table is used.

If no snapshot exists, the page dispatches a rebuild and shows a preparation
message. Legacy setting names are retained for the start date, percentile ranks,
recency period, minimum series count, and profile consent.

### remoteChapters

Adds remote galley URLs and labels to chapter definitions, with a configurable
chapter number offset and optional exclusion from numbering. Chapter numbers
are written permanently into eligible remote labels when a publication is
published. The existing chapter, publication, and press settings retain their
names and values.

The chapter form is an override of the OMP core template
`templates/controllers/grid/users/chapter/form/chapterForm.tpl`. Re-diff
`templates/controllers/grid/users/chapter/form/chapterForm.tpl` against the
core template on every OMP upgrade.

This feature replaces the standalone `remoteChapterGalleys` plugin; do not
enable or register the old plugin alongside this feature.

## Adding a feature

1. Extend `classes/features/Feature.php`.
2. Add the class to `FeatureRegistry::getFeatureClasses()`.
3. Add its settings label and strings to `locale/*/locale.po`.

## License

Copyright (c) 2026 Language Science Press. Distributed under the GNU GPL v3.
