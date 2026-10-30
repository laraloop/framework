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
                'recordNavigation' => __('Record navigation'),
                'relationEmpty' => __('No related records'),
                'relationEmptyDescription' => __('There are no records in this relation.'),
                'relationInvalidDescription' => __('Reset sorting and pagination to display this relation.'),
                'colorMode' => __('Color mode'),
                'lightMode' => __('Light'),
                'darkMode' => __('Dark'),
                'systemMode' => __('System'),
                'bulkActions' => __('Bulk actions'),
                'selectAllMatching' => __('Select all matching'),
                'clearSelection' => __('Clear selection'),
                'advanced' => __('Advanced'),
                'viewingResults' => __(':from–:to of :total'),
                'stickyUnavailable' => __('Sticky column is unavailable'),
                'pageSize' => __('Rows per page'),
                'yes' => __('Yes'),
                'no' => __('No'),
                'empty' => __('No records yet'),
                'emptyDescription' => __('Records will appear here when they are available.'),
                'noResults' => __('No results'),
                'noResultsDescription' => __('No records match the current view.'),
                'invalidCriteriaDescription' => __('Review the search and filters, or reset criteria to start again.'),
                'clearFilters' => __('Clear filters'),
                'resetCriteria' => __('Reset criteria'),
                'invalidCriteria' => __('Correct the criteria to display records.'),
                'index' => __('All records'),
                'create' => __('Create'),
                'edit' => __('Edit'),
                'view' => __('View'),
                'save' => __('Save'), 'tabErrors' => __('Contains errors'), 'formSections' => __('Form sections'),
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
                'formLoadFailed' => __('Unable to load this form.'),
                'detailLoadFailed' => __('Unable to load this detail.'),
                'recordPanel' => __('Record panel'),
                'resizePanel' => __('Resize record panel'),
                'discardChanges' => __('Discard changes'),
                'continueEditing' => __('Continue editing'),
                'unsavedChanges' => __('You have unsaved changes. Discard them to continue?'),
                'advancedSearch' => __('Advanced search'),
                'advancedFilters' => __(':count advanced filters'),
                'openFullPage' => __('Open full page'),
                'formSaveFailed' => __('Unable to confirm the save. Check the record before submitting again.'),
                'cancel' => __('Cancel'),
                'sessionExpired' => __('Your session has expired. Sign in again to continue.'),
                'processing' => __('Processing…'),
                'selected' => __(':count selected'),
                'allSelected' => __('All selected'),
                'excluded' => __(':count excluded'),
                'excludedByPolicy' => __(':count records excluded by authorization.'),
                'selectAll' => __('Select all'),
                'unselectAll' => __('Unselect all'),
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
