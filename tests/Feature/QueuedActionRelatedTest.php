<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Laraloop\Actions\Action;
use Laraloop\Actions\DeleteAction;
use Laraloop\Actions\ForceDeleteAction;
use Laraloop\Actions\RestoreAction;
use Laraloop\Relations\HasMany;
use Laraloop\Tests\Fixtures\QueuedRelatedProvider;
use Laraloop\Tests\Fixtures\RelatedParentResource;
use Laraloop\Tests\Fixtures\RelatedProvider;
use Laraloop\Tests\Fixtures\RelatedResource;
use Laraloop\Tests\Fixtures\SoftRelatedComment;
use Laraloop\Tests\Fixtures\SoftRelatedResource;
use Laraloop\Tests\QueuedActionsTestCase;

class QueuedActionRelatedTest extends QueuedActionsTestCase
{
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), RelatedProvider::class, QueuedRelatedProvider::class];
    }

    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('lookup_comments', function (Blueprint $table) {
            $table->id();
            $table->string('slug');
            $table->integer('tenant');
            $table->string('parent_title');
            $table->string('body');
            $table->boolean('approved')->default(true);
            $table->softDeletes();
        });
        $this->record(['title' => '0007', 'status' => 'published']);
        $this->record(['title' => '0008', 'status' => 'published']);
        RelatedParentResource::$definitions = [HasMany::make('softComments')->resource(SoftRelatedResource::class)];
    }

    private function child(string $slug, string $parent = '0007'): SoftRelatedComment
    {
        return SoftRelatedComment::create(['slug' => $slug, 'tenant' => 1, 'parent_title' => $parent, 'body' => 'Existing']);
    }

    private function relatedInput(?string $key = null): array
    {
        return ['target' => $key === null ? ['kind' => 'bulk', 'selection' => ['mode' => 'all', 'excluded' => []]] : ['kind' => 'record', 'recordKey' => $key], 'origin' => ['page' => 'index', 'query' => ['filters' => '[]', 'page' => 1]]];
    }

    public function test_related_record_and_bulk_retain_parent_constraints_and_current_registration(): void
    {
        $a = $this->child('001');
        $foreign = $this->child('002', '0008');
        $calls = [];
        RelatedResource::$rows = [Action::make('run')->authorize('update')->queue('operations')->action(function ($post) use (&$calls) {
            $calls[] = $post->slug;
        })];
        $job = $this->accept($this->relatedInput('001'), '/queued-related/parents/0007/softComments/_actions/run');
        $this->assertNull($this->execute($job));
        $this->assertSame(['001'], $calls);
        $moved = $this->accept($this->relatedInput('001'), '/queued-related/parents/0007/softComments/_actions/run');
        $a->update(['parent_title' => '0008']);
        $this->assertNotNull($this->execute($moved));
        $a->update(['parent_title' => '0007']);
        RelatedResource::$bulk = [Action::make('run')->authorize('update')->queue('operations')->action(function ($posts) use (&$calls) {
            $calls[] = $posts->pluck('slug')->all();
        })];
        $bulk = $this->accept($this->relatedInput(), '/queued-related/parents/0007/softComments/_actions/run');
        $this->assertNull($this->execute($bulk));
        $this->assertSame(['001'], end($calls));
        $changed = $this->accept($this->relatedInput(), '/queued-related/parents/0007/softComments/_actions/run');
        RelatedParentResource::$definitions = [HasMany::make('softComments')->resource(RelatedResource::class)];
        $this->assertNotNull($this->execute($changed));
        $this->assertCount(2, $calls);
    }

    public function test_native_delete_restore_force_delete_preserve_active_and_trashed_semantics(): void
    {
        foreach (['delete', 'restore', 'forceDelete'] as $ability) {
            Gate::define($ability, fn ($user, $record) => $user->id === $record->tenant);
        }
        $child = $this->child('001');
        foreach ([DeleteAction::make('run'), RestoreAction::make('run'), ForceDeleteAction::make('run')] as $index => $action) {
            RelatedResource::$rows = [$action->queue('operations')];
            $job = $this->accept($this->relatedInput('001'), '/queued-related/parents/0007/softComments/_actions/run');
            $this->assertNull($this->execute($job));
            if ($index === 0) {
                $this->assertTrue($child->fresh()->trashed());
            } elseif ($index === 1) {
                $this->assertFalse($child->fresh()->trashed());
                $child->delete();
            } else {
                $this->assertNull(SoftRelatedComment::withTrashed()->find($child->id));
            }
        }
    }
}
