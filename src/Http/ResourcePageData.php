<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Laraloop\Panels\Panel;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Resources\ResourceConfiguration;

/** @internal Request-scoped presentation shared by Resource pages. */
final class ResourcePageData
{
    public function __construct(
        private readonly PanelRegistry $panels,
        private readonly ResourceAccess $access,
        private readonly ResourceContext $context,
    ) {}

    /** @return array<string, mixed> */
    public function forResource(Panel $panel, ResourceConfiguration $config): array
    {
        $navigation = [];
        foreach ($this->panels->resources($panel->key()) as $item) {
            if ($this->access->allows('viewAny', $item->resource->model())) {
                $navigation[] = [
                    'key' => $item->key(),
                    'label' => $item->resource->label(),
                    'icon' => $item->resource->icon(),
                    'url' => $this->context->url($panel, $item, 'index'),
                ];
            }
        }

        return [
            'panel' => ['key' => $panel->key(), 'label' => $panel->label(), 'navigation' => $navigation],
            'resource' => ['key' => $config->key(), 'label' => $config->resource->label()],
            'ui' => [
                'colorMode' => __('Color mode'),
                'lightMode' => __('Light'),
                'darkMode' => __('Dark'),
                'systemMode' => __('System'),
                'pageSize' => __('Rows per page'),
                'yes' => __('Yes'),
                'no' => __('No'),
                'empty' => __('No records yet'),
                'emptyDescription' => __('Records will appear here when they are available.'),
                'noResults' => __('No results'),
                'noResultsDescription' => __('No records match the current view.'),
                'emptySelection' => __('No selected records'),
                'emptySelectionDescription' => __('No selected records are available in this view.'),
                'invalidCriteriaDescription' => __('Review the search and filters, or reset criteria to start again.'),
                'clearFilters' => __('Clear filters'),
                'resetCriteria' => __('Reset criteria'),
                'invalidCriteria' => __('Correct the criteria to display records.'),
                'index' => __('All records'),
                'create' => __('Create'),
                'edit' => __('Edit'),
                'view' => __('View'),
                'save' => __('Save'),
                'saved' => __('Saved'),
                'errors' => __('Please check the highlighted fields.'),
                'moreActions' => __('More actions'),
                'actions' => __('Actions'),
                'more' => __('More'),
                'filters' => __('Filters'),
                'showFilters' => __('Show filters'),
                'hideFilters' => __('Hide filters'),
                'close' => __('Close'),
                'retry' => __('Retry'),
                'recoverSession' => __('Sign in again'),
                'loadFailed' => __('Unable to load this action.'),
                'sessionExpired' => __('Your session has expired. Sign in again to continue.'),
                'processing' => __('Processing…'),
                'selected' => __(':count selected'),
                'allSelected' => __('All results selected'),
                'excluded' => __(':count excluded'),
                'excludedByPolicy' => __(':count records excluded by authorization.'),
                'selectAllResults' => __('Select all matching'),
                'showSelected' => __('Show selected'),
                'showAllRows' => __('Show all rows'),
                'allAndPreviousSelected' => __('All results and previous selection'),
                'clearSelection' => __('Clear'),
                'pageActions' => __('Page actions'),
                'tableActions' => __('Table actions'),
                'viewOptions' => __('View options'),
                'columns' => __('Columns'),
                'density' => __('Density'),
                'compact' => __('Compact'),
                'balanced' => __('Balanced'),
                'spacious' => __('Spacious'),
                'stickyColumns' => __('Sticky columns'),
                'startColumn' => __('Start column'),
                'endColumn' => __('End column'),
                'moveUp' => __('Move :column up'),
                'moveDown' => __('Move :column down'),
            ],
        ];
    }
}
