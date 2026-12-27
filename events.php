
<?php

require_once __DIR__.'/includes/functions.php';

// Retrieve upcoming events.
$events = get_events($pdo, true);

// Retrieve event categories.
$categories = $pdo->query(
    "SELECT DISTINCT category
     FROM events
     ORDER BY category"
)->fetchAll(PDO::FETCH_COLUMN);

// Prepare event data for AngularJS.
$eventData = [];

foreach ($events as $event) {

    $eventData[] = [

        'title' => $event['title'],

        'description' => $event['description'] ?? '',

        'venue' => $event['venue'],

        'category' => $event['category']

    ];
}

$pageTitle = 'Explore events';

require __DIR__.'/includes/header.php';

?>

<script type="application/json" id="eventData">
<?= json_encode(
    [
        'events' => $eventData,
        'categories' => $categories
    ],
    JSON_HEX_TAG |
    JSON_HEX_AMP |
    JSON_HEX_APOS |
    JSON_HEX_QUOT |
    JSON_INVALID_UTF8_SUBSTITUTE
) ?>
</script>

<div class="content-container"
     ng-app="campusBloomApp"
     ng-controller="EventSearchController">

    <div class="page-heading">

        <span class="eyebrow">
            A LITTLE SOMETHING FOR EVERYONE
        </span>

        <h1>

            Explore campus events

            <span style="color:#e58ab0">
                &#9825;
            </span>

        </h1>

        <p>
            Search and discover upcoming campus events.
        </p>

    </div>

    <!-- Search and category filter -->
    <div class="d-flex flex-wrap gap-3 mb-4">

        <input type="search"
               class="form-control search-box"
               ng-model="searchText"
               placeholder="Search events, venues..."
               aria-label="Search events">

        <select class="form-select"
                style="max-width:220px"
                ng-model="category"
                ng-options="c for c in categories"
                aria-label="Filter by category">

        </select>

        <button type="button"
                class="btn btn-soft"
                ng-click="clearFilters()">

            Clear filters

        </button>

    </div>

    <!-- Search result count -->
    <p class="text-muted mb-3"
       ng-cloak>

        Showing {{ resultCount() }} of
        {{ events.length }} events

    </p>

    <div class="row g-4">

        <?php foreach ($events as $index => $event): ?>

            <div class="col-md-6 col-xl-4"
                 ng-show="matches(<?= (int)$index ?>)">

                <div ng-non-bindable>

                    <?php render_event_card($event); ?>

                </div>

            </div>

        <?php endforeach; ?>

        <?php if (empty($events)): ?>

            <div class="col-12">

                <div class="empty-state">

                    <div class="empty-icon">
                        &#10047;
                    </div>

                    <h3>No events yet</h3>

                    <p>
                        Please check again soon.
                    </p>

                </div>

            </div>

        <?php else: ?>

            <!-- Display when search has no results -->
            <div class="col-12"
                 ng-if="resultCount() === 0"
                 ng-cloak>

                <div class="empty-state">

                    <div class="empty-icon">

                        <i class="bi bi-search"></i>

                    </div>

                    <h3>No matching events found</h3>

                    <p>
                        Try a different keyword or category.
                    </p>

                    <button type="button"
                            class="btn btn-primary"
                            ng-click="clearFilters()">

                        Show all events

                    </button>

                </div>

            </div>

        <?php endif; ?>

    </div>

</div>

<?php require __DIR__.'/includes/footer.php'; ?>
