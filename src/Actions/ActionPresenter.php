<?php

declare(strict_types=1);

namespace Laraloop\Actions;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Actions\Data\ActionData;
use Laraloop\Http\ResourceAccess;
use Laraloop\Http\ResourceContext;
use Laraloop\Panels\Panel;
use Laraloop\Relations\RelationContext;
use Laraloop\Resources\ResourceConfiguration;

final class ActionPresenter
{
    public function __construct(private readonly ResourceAccess $access, private readonly ResourceContext $context) {}

    /** @param array<string, Action> $definitions
     * @return list<ActionData> */
    public function present(array $definitions, Panel $panel, ResourceConfiguration $config, ?Model $record = null, ?RelationContext $relation = null): array
    {
        $definitions = RelatedActionRules::definitions($definitions, $relation);
        $result = [];
        foreach ($definitions as $action) {
            if ($record !== null && ! $action->appliesTo($record)) {
                continue;
            }
            $decision = match (true) {
                $relation !== null && $action instanceof CreateAction => $relation->createDecision(),
                $relation !== null && $action instanceof AssociateAction => $this->access->additionDecision($relation->parent, $config->resource->model()),
                $relation !== null && $record !== null && $action instanceof DetachAction => $this->access->relationshipDecision('detach', $relation->parent, $record),
                $action->target() === 'bulk', $action instanceof RecordPickerAction, $action instanceof DetachAction => null,
                default => $this->access->decision($action->ability($record), $record ?? $config->resource->model(), $action->usesDefaultAuthorization()),
            };
            $denied = $decision?->denied() ?? false;
            if ($denied && (! $action->showsUnauthorized() || $decision->status() !== null)) {
                continue;
            }
            $presentation = $action->presentation($record);
            // Record Forms are definitions only here; values and fields are prepared on demand.
            $hasForm = $record !== null ? $action->parameterForm($record) !== null : $action->hasForm();
            if ($action instanceof RecordPickerAction && $relation !== null) {
                $behavior = [
                    'kind' => 'record-picker',
                    'candidatesUrl' => $relation->url('actions.candidates', extra: ['action' => $action->name]),
                    'submitUrl' => $relation->url('actions.execute', extra: ['action' => $action->name]),
                    'dialog' => $action->dialogData(hasForm: true),
                ];
            } elseif ($relation?->isManyToMany() && $action instanceof ViewAction) {
                $behavior = ['kind' => 'link', 'url' => $this->context->url($panel, $config, 'show', $record), 'visit' => 'inertia'];
            } elseif ($action->isLink()) {
                $url = $action->navigation() === null ? $action->destination($record) : ($relation?->url($action->navigation(), $record) ?? $this->context->url($panel, $config, $action->navigation(), $record));
                $behavior = $action->resourcePresentation() !== 'page'
                    ? ($action->navigation() === 'show' ? ['presentation' => $action->resourcePresentation(), 'kind' => 'resource-detail', 'detailUrl' => $url] : ['presentation' => $action->resourcePresentation(), 'kind' => 'resource-form', 'formUrl' => $url])
                    : ['kind' => 'link', 'url' => $url, 'visit' => $action->navigation() === null ? 'document' : 'inertia'];
            } else {
                $behavior = [
                    'kind' => 'command',
                    'formUrl' => $hasForm ? ($relation?->url('actions.form', extra: ['action' => $action->name]) ?? $this->context->url($panel, $config, 'actions.form', action: $action->name)) : null,
                    'submitUrl' => ($relation?->url('actions.execute', extra: ['action' => $action->name]) ?? $this->context->url($panel, $config, 'actions.execute', action: $action->name)),
                    'dialog' => $action->dialogData($record, $hasForm, $presentation['label']),
                ];
            }
            $result[] = new ActionData($presentation, $behavior, $denied, $denied ? ResourceAccess::message($decision) : null, $record === null ? null : (string) $record->getRouteKey());
        }

        return $result;
    }
}
