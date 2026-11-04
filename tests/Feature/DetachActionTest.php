<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Auth\Access\Response;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Laraloop\Actions\DetachAction;
use Laraloop\Relations\BelongsToMany;
use Laraloop\Tests\Fixtures\RelatedManyTestCase;
use Laraloop\Tests\Fixtures\RelationFieldResource;
use Laraloop\Tests\Fixtures\RelationFieldsProvider;
use Laraloop\Tests\Fixtures\RelationTag;
use Laraloop\Tests\Fixtures\SoftRelationTag;
use Laraloop\Tests\Fixtures\SoftRelationTagResource;
use PHPUnit\Framework\Attributes\DataProvider;

class DetachActionTest extends RelatedManyTestCase
{
    private function detach($post, array $target)
    {
        return $this->post($this->url($post).'/_actions/detach', $this->invocation($target));
    }

    public function test_record_and_global_detach_keep_targets_other_parents_and_exclusions(): void
    {
        foreach (['a', 'b', 'c'] as $key) {
            $this->tag($key, ['active' => false]);
        }
        $post = $this->source();
        $other = $this->source(['title' => 'Other']);
        $post->tags()->attach(['a', 'b', 'c']);
        $other->tags()->attach('a');
        $this->detach($post, ['kind' => 'record', 'recordKey' => 'route-a'])->assertRedirect()->assertSessionHasNoErrors();
        $this->detach($post, ['kind' => 'bulk', 'selection' => ['mode' => 'all', 'excluded' => ['route-c']]])->assertSessionHasNoErrors();
        $this->assertSame(['c'], $post->tags()->pluck('code')->all());
        $this->assertSame(['a'], $other->tags()->pluck('code')->all());
        $this->assertSame(3, RelationTag::count());
        $this->detach($post, ['kind' => 'record', 'recordKey' => 'route-a'])->assertNotFound();
    }

    public function test_bulk_policy_blocks_or_skips_and_all_denied_is_error(): void
    {
        $post = $this->source();
        $this->tag('a');
        $this->tag('b');
        $post->tags()->attach(['a', 'b']);
        Gate::define('detachRelationTag', fn ($user, $parent, $tag) => $tag->code === 'a');
        $target = ['kind' => 'bulk', 'selection' => ['mode' => 'ids', 'ids' => ['route-a', 'route-b']]];
        $this->detach($post, $target)->assertSessionHasErrorsIn('laraloopAction', '_action');
        $this->assertSame(2, $post->tags()->count());
        RelationFieldResource::$related[0]->table($this->relatedTable()->bulkActions([DetachAction::make()->skipUnauthorizedRecords()]));
        $this->detach($post, $target)->assertSessionHasNoErrors();
        $this->assertSame(['b'], $post->tags()->pluck('code')->all());
        $this->detach($post, ['kind' => 'bulk', 'selection' => ['mode' => 'all', 'excluded' => []]])->assertSessionHasErrorsIn('laraloopAction', '_action');
    }

    public function test_detach_rolls_back_and_foreign_keys_do_not_enable_partial_commands(): void
    {
        $post = $this->source();
        $this->tag('a');
        $this->tag('b');
        $this->tag('c');
        $post->tags()->attach(['a', 'b']);
        $target = ['kind' => 'bulk', 'selection' => ['mode' => 'ids', 'ids' => ['route-a', 'route-c']]];
        $this->detach($post, $target)->assertNotFound();
        $this->assertSame(2, $post->tags()->count());
        DB::statement("CREATE TRIGGER fail_detach BEFORE DELETE ON relation_post_tag WHEN OLD.tag_code = 'b' BEGIN SELECT RAISE(ABORT, 'test failure'); END");
        $this->withoutExceptionHandling();
        try {
            $this->detach($post, ['kind' => 'bulk', 'selection' => ['mode' => 'all', 'excluded' => []]]);
            $this->fail('Expected failure');
        } catch (QueryException) {
        }
        $this->assertSame(2, $post->tags()->count());
    }

    private function softRecipients(): array
    {
        Schema::table('relation_tags', fn ($table) => $table->softDeletes());
        RelationFieldsProvider::$targetQuery = fn ($query) => $query->withTrashed();
        RelationFieldResource::$related = [BelongsToMany::make('softTags')->resource(SoftRelationTagResource::class)->table($this->relatedTable())];
        foreach (['a', 'b', 'c'] as $code) {
            $tag = SoftRelationTag::create(['code' => $code, 'slug' => 'route-'.$code, 'name' => 'Name '.$code]);
            if ($code !== 'a') {
                $tag->delete();
            }
        }
        $post = $this->source();
        $other = $this->source(['title' => 'Other']);
        foreach ([$post, $other] as $parent) {
            $parent->softTags()->attach(['a', 'b', 'c'], ['note' => 'Preserved']);
        }

        return [$post, $other, '/relations/posts/'.$post->id.'/softTags'];
    }

    public function test_row_detach_presentation_uses_included_trashed_recipients_and_pair_policy(): void
    {
        [$post, $other, $url] = $this->softRecipients();
        $page = $this->page($url)->assertOk()->assertJsonPath('props.table.rows.1.key', 'route-b');
        $this->assertSame(['view', 'detach'], array_column($page->json('props.table.rows.1.actions'), 'key'));
        $page->assertJsonPath('props.table.rows.1.actions.1.disabled', false);
        Gate::define('detachSoftRelationTag', fn ($user, $parent, $tag) => $tag->code !== 'b');
        $page = $this->page($url)->assertOk();
        $this->assertSame(['view'], array_column($page->json('props.table.rows.1.actions'), 'key'));
        RelationFieldResource::$related[0]->table($this->relatedTable()->rowActions([DetachAction::make()->disabledWhenUnauthorized()]));
        $this->page($url)->assertOk()->assertJsonPath('props.table.rows.1.actions.0.key', 'detach')->assertJsonPath('props.table.rows.1.actions.0.disabled', true);
    }

    public function test_single_detach_preserves_the_local_query_that_includes_trashed(): void
    {
        [$post, $other, $url] = $this->softRecipients();
        RelationFieldsProvider::$targetQuery = null;
        RelationFieldResource::$related[0]->query(fn ($query) => $query->withTrashed());
        $this->post($url.'/_actions/detach', $this->invocation(['kind' => 'record', 'recordKey' => 'route-b']))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(['a', 'c'], $post->softTags()->withTrashed()->orderBy('code')->pluck('code')->all());
        $this->assertSame(['a', 'b', 'c'], $other->softTags()->withTrashed()->orderBy('code')->pluck('code')->all());
        $this->assertTrue(SoftRelationTag::withTrashed()->where('code', 'b')->firstOrFail()->trashed());
        $this->assertSame('Preserved', $other->softTags()->withTrashed()->where('code', 'b')->firstOrFail()->pivot->note);
    }

    public static function includedSelections(): array
    {
        return [
            'trashed only, explicit' => [['mode' => 'ids', 'ids' => ['route-b', 'route-c']], false, ['a']],
            'trashed only, all' => [['mode' => 'all', 'excluded' => []], true, ['a']],
            'mixed, explicit' => [['mode' => 'ids', 'ids' => ['route-a', 'route-b']], false, ['c']],
            'mixed, all with exclusion' => [['mode' => 'all', 'excluded' => ['route-c']], false, ['c']],
        ];
    }

    #[DataProvider('includedSelections')]
    public function test_bulk_detach_preserves_included_trashed_recipients(array $selection, bool $onlyTrashed, array $remaining): void
    {
        [$post, $other, $url] = $this->softRecipients();
        if ($onlyTrashed) {
            RelationFieldsProvider::$targetQuery = fn ($query) => $query->onlyTrashed();
        }
        $this->post($url.'/_actions/detach', $this->invocation(['kind' => 'bulk', 'selection' => $selection]))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($remaining, $post->softTags()->withTrashed()->orderBy('code')->pluck('code')->all());
        $this->assertSame(['a', 'b', 'c'], $other->softTags()->withTrashed()->orderBy('code')->pluck('code')->all());
        $this->assertSame(3, SoftRelationTag::withTrashed()->count());
        $this->assertSame(2, SoftRelationTag::onlyTrashed()->count());
        $this->assertSame(['Preserved'], $other->softTags()->withTrashed()->get()->pluck('pivot.note')->unique()->values()->all());
    }

    public static function excludingQueries(): array
    {
        return [['default scope'], ['local query'], ['global scope']];
    }

    #[DataProvider('excludingQueries')]
    public function test_detach_does_not_widen_a_dataset_that_excludes_trashed(string $scope): void
    {
        [$post, $other, $url] = $this->softRecipients();
        if ($scope === 'default scope') {
            RelationFieldsProvider::$targetQuery = null;
        } elseif ($scope === 'local query') {
            RelationFieldResource::$related[0]->query(fn ($query) => $query->whereNull('relation_tags.deleted_at'));
        } else {
            SoftRelationTag::addGlobalScope('active-only', fn ($query) => $query->whereNull('relation_tags.deleted_at'));
        }
        $this->page($url)->assertOk()->assertJsonCount(1, 'props.table.rows')->assertJsonPath('props.table.rows.0.key', 'route-a');
        $this->post($url.'/_actions/detach', $this->invocation(['kind' => 'record', 'recordKey' => 'route-b']))->assertNotFound();
        $this->post($url.'/_actions/detach', $this->invocation(['kind' => 'bulk', 'selection' => ['mode' => 'ids', 'ids' => ['route-a', 'route-b']]]))->assertNotFound();
        $this->assertSame(3, DB::table('relation_post_tag')->where('post_id', $post->id)->count());
        $this->post($url.'/_actions/detach', $this->invocation(['kind' => 'bulk', 'selection' => ['mode' => 'all', 'excluded' => []]]))->assertSessionHasNoErrors();
        $this->assertSame(['b', 'c'], DB::table('relation_post_tag')->where('post_id', $post->id)->orderBy('tag_code')->pluck('tag_code')->all());
        $this->assertSame(3, DB::table('relation_post_tag')->where('post_id', $other->id)->count());
        $this->assertSame(3, DB::table('relation_tags')->count());
    }

    public function test_pair_denials_on_included_trashed_targets_still_block_or_skip_atomically(): void
    {
        [$post, $other, $url] = $this->softRecipients();
        $selection = ['kind' => 'bulk', 'selection' => ['mode' => 'ids', 'ids' => ['route-a', 'route-b', 'route-c']]];
        foreach (['detachSoftRelationTag', 'detachRelationFieldPost'] as $ability) {
            Gate::define($ability, fn () => Response::deny('Pair denied'));
            $this->post($url.'/_actions/detach', $this->invocation(['kind' => 'record', 'recordKey' => 'route-b']))->assertSessionHasErrorsIn('laraloopAction', '_action');
            $this->post($url.'/_actions/detach', $this->invocation($selection))->assertSessionHasErrorsIn('laraloopAction', '_action');
            $this->assertSame(3, $post->softTags()->withTrashed()->count());
            Gate::define($ability, fn () => true);
        }
        Gate::define('detachSoftRelationTag', fn ($user, $parent, $tag) => $tag->code !== 'b');
        $this->post($url.'/_actions/detach', $this->invocation($selection))->assertSessionHasErrorsIn('laraloopAction', '_action');
        $this->assertSame(3, $post->softTags()->withTrashed()->count());
        RelationFieldResource::$related[0]->table($this->relatedTable()->bulkActions([DetachAction::make()->skipUnauthorizedRecords()]));
        $this->post($url.'/_actions/detach', $this->invocation($selection))->assertSessionHasNoErrors();
        $this->assertSame(['b'], $post->softTags()->withTrashed()->pluck('code')->all());
        $this->post($url.'/_actions/detach', $this->invocation(['kind' => 'bulk', 'selection' => ['mode' => 'all', 'excluded' => []]]))->assertSessionHasErrorsIn('laraloopAction', '_action');
        $this->assertSame(3, $other->softTags()->withTrashed()->count());
        $this->assertSame(3, SoftRelationTag::withTrashed()->count());
        $this->assertSame(2, SoftRelationTag::onlyTrashed()->count());
    }
}
