<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Laraloop\Actions\DeleteAction;
use Laraloop\Actions\ForceDeleteAction;
use Laraloop\Actions\RestoreAction;
use Laraloop\Tests\DeletionTestCase;
use Laraloop\Tests\Fixtures\DeletionRecord;
use Laraloop\Tests\Fixtures\DeletionResource;
use PHPUnit\Framework\Attributes\DataProvider;

class BulkRecordDeletionTest extends DeletionTestCase
{
    public static function operations(): array
    {
        return [[DeleteAction::class, false], [RestoreAction::class, true], [ForceDeleteAction::class, true]];
    }

    private function bulk(array $selection): array
    {
        return ['target' => ['kind' => 'bulk', 'selection' => $selection], 'origin' => ['page' => 'index', 'query' => ['filters' => json_encode([$this->stateFilter('all')]), 'page' => 2, 'per_page' => 10]]];
    }

    #[DataProvider('operations')]
    public function test_global_selection_across_pages_keeps_exclusions_scope_and_ignores_other_states(string $class, bool $trashed): void
    {
        DeletionResource::$definitions = [$class::make('run')->bulk()];
        for ($i = 0; $i < 24; $i++) {
            $this->deletionRecord('record-'.$i, $i % 2 === 0);
        }
        $foreign = $this->deletionRecord('foreign', $trashed, ['user_id' => 9]);
        $hidden = $this->deletionRecord('hidden', $trashed, ['status' => 'hidden']);
        $global = $this->deletionRecord('global', $trashed, ['is_featured' => true]);
        $excluded = $this->deletionRecord('excluded', $trashed);
        $checked = [];
        Gate::before(function ($user, $ability, $arguments) use (&$checked) {
            if (in_array($ability, ['delete', 'restore', 'forceDelete'])) {
                $checked[] = $arguments[0]->title;
            }
        });
        $events = [];
        $event = $class === RestoreAction::class ? 'restored' : ($class === ForceDeleteAction::class ? 'forceDeleted' : 'deleted');
        DeletionRecord::{$event}(function ($record) use (&$events) {
            $events[] = $record->title;
        });
        $this->post('/deletion/records/_actions/run', $this->bulk(['mode' => 'all', 'excluded' => ['excluded']]))->assertSessionDoesntHaveErrors(errorBag: 'laraloopAction')->assertRedirect();
        $this->assertCount(12, $checked);
        $this->assertEqualsCanonicalizing($checked, $events);
        $this->assertArrayNotHasKey('banner', Inertia::getFlashed()['laraloop']);
        foreach ([$foreign, $hidden, $global, $excluded] as $record) {
            $this->assertSame($trashed, $record->fresh()->trashed());
        }
        $visible = DeletionRecord::withTrashed()->where('title', 'like', 'record-%');
        $this->assertSame($class === ForceDeleteAction::class ? 12 : 24, $visible->count());
        if ($class !== ForceDeleteAction::class) {
            $this->assertSame($class === DeleteAction::class ? 24 : 0, (clone $visible)->whereNotNull('removed_at')->count());
        }
    }

    #[DataProvider('operations')]
    public function test_ids_are_verified_before_states_and_denials_and_skip_counts_only_denials(string $class, bool $trashed): void
    {
        DeletionResource::$definitions = [$class::make('run')->bulk()];
        $allowed = $this->deletionRecord('allowed', $trashed);
        $denied = $this->deletionRecord('denied-target', $trashed);
        $other = $this->deletionRecord('denied-other-state', ! $trashed);
        $foreign = $this->deletionRecord('foreign', ! $trashed, ['user_id' => 9]);
        $selection = ['mode' => 'ids', 'ids' => ['allowed', 'denied-target', 'denied-other-state']];
        $this->post('/deletion/records/_actions/run', $this->bulk($selection))->assertSessionHasErrors('_action', errorBag: 'laraloopAction');
        $this->assertSame($trashed, $allowed->fresh()->trashed());
        DeletionResource::$definitions[0]->skipUnauthorizedRecords();
        foreach (['foreign', 'missing'] as $key) {
            $this->post('/deletion/records/_actions/run', $this->bulk(['mode' => 'ids', 'ids' => ['allowed', $key]]))->assertNotFound();
            $this->assertSame($trashed, $allowed->fresh()->trashed());
        }
        $this->post('/deletion/records/_actions/run', $this->bulk($selection))->assertSessionDoesntHaveErrors(errorBag: 'laraloopAction');
        $this->assertSame('1 records excluded by authorization.', Inertia::getFlashed()['laraloop']['banner']['message']);
        $this->assertSame($trashed, $denied->fresh()->trashed());
        $this->assertSame(! $trashed, $other->fresh()->trashed());
        $this->assertSame(! $trashed, $foreign->fresh()->trashed());
        Inertia::pullFlashed();
        foreach ([['denied-other-state'], ['denied-target'], []] as $keys) {
            $this->post('/deletion/records/_actions/run', $this->bulk(['mode' => 'ids', 'ids' => $keys]))->assertSessionHasErrors('_action', errorBag: 'laraloopAction');
            $this->assertArrayNotHasKey('laraloop', Inertia::getFlashed());
        }
    }

    public function test_bulk_failure_keeps_prior_model_effects_without_false_global_success(): void
    {
        DeletionResource::$definitions = [DeleteAction::make('run')->bulk()];
        $first = $this->deletionRecord('first');
        $second = $this->deletionRecord('second');
        DeletionRecord::deleting(fn ($record) => $record->title !== 'second');
        $this->post('/deletion/records/_actions/run', $this->bulk(['mode' => 'ids', 'ids' => ['first', 'second']]))->assertSessionHasErrors('_action', errorBag: 'laraloopAction');
        $this->assertTrue($first->fresh()->trashed());
        $this->assertFalse($second->fresh()->trashed());
        $this->assertArrayNotHasKey('laraloop', Inertia::getFlashed());
    }
}
