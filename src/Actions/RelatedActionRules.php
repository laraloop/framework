<?php

declare(strict_types=1);

namespace Laraloop\Actions;

use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;
use Laraloop\Relations\RelationContext;

/** @internal Shared declaration eligibility, independent of record authorization. */
final class RelatedActionRules
{
    /** @param array<string, Action> $actions
     * @return array<string, Action> */
    public static function definitions(array $actions, ?RelationContext $relation): array
    {
        foreach ($actions as $action) {
            self::assertContext($action, $relation);
        }

        return $relation === null ? $actions : self::filter($actions, $relation);
    }

    /** @param array<string, Action> $actions
     * @return array<string, Action> */
    public static function filter(array $actions, ?RelationContext $relation): array
    {
        if ($relation?->isManyToMany()) {
            return array_filter($actions, fn (Action $action) => $action instanceof AttachAction || $action instanceof DetachAction || $action instanceof ViewAction);
        }

        return array_filter($actions, fn (Action $action) => $action instanceof AssociateAction || $action->navigation() !== null || (! $action->isLink() && in_array($action->target(), ['record', 'bulk'], true)));
    }

    public static function assertContext(Action $action, ?RelationContext $relation): void
    {
        if ($relation?->isHasOne() && ! (
            ($action instanceof CreateAction && $action->group() === 'HasOne.createAction')
            || ($action instanceof EditAction && in_array($action->group(), ['Detail.actions', 'Form.actions'], true))
        )) {
            self::invalid($action, 'HasOne supports only its Create action and Detail/Form Edit navigation.');
        }
        if (($action instanceof AttachAction || $action instanceof DetachAction) && ! $relation?->isManyToMany()) {
            self::invalid($action, 'Attach/Detach require a BelongsToMany Related context.');
        }
        if (($action instanceof AssociateAction || $action instanceof DissociateAction) && ! ($relation?->relationship instanceof HasMany)) {
            self::invalid($action, 'Associate/Dissociate require a HasMany Related context.');
        }
    }

    private static function invalid(Action $action, string $reason): never
    {
        throw new InvalidArgumentException('Invalid action configuration in '.$action->group().': '.$action->name.'. '.$reason);
    }
}
