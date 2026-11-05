<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Auth\Access\Response;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Laraloop\Forms\Contracts\ProvidesOptions;
use Laraloop\Forms\Fields\BelongsTo;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Relations\BelongsToQuery;
use Laraloop\Tests\Fixtures\LookupComment;
use Laraloop\Tests\Fixtures\LookupPolicy;
use Laraloop\Tests\Fixtures\LookupProvider;
use Laraloop\Tests\Fixtures\LookupResource;
use Laraloop\Tests\Fixtures\Post;
use Laraloop\Tests\Fixtures\PostPolicy;
use Laraloop\Tests\Fixtures\PostResource;
use Laraloop\Tests\Fixtures\RelationPost;
use Laraloop\Tests\Fixtures\RelationResource;
use Laraloop\Tests\TestCase;

class BelongsToFieldTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), LookupProvider::class];
    }

    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('lookup_comments', function (Blueprint $table) {
            $table->id();
            $table->string('slug');
            $table->integer('tenant');
            $table->string('parent_title')->nullable();
            $table->string('body');
        });
        $this->actingAs($this->user());
    }

    private function field(string $name = 'post'): BelongsTo
    {
        return BelongsTo::make($name)->resource(RelationResource::class, 'target')->titleAttribute('title')->descriptionAttribute('status');
    }

    private function context(?LookupComment $record = null): FormContext
    {
        $panels = app(PanelRegistry::class);
        $request = Request::create('/lookup/comments');
        $request->setUserResolver(fn () => auth()->user());

        return new FormContext($record?->exists ? 'edit' : 'create', $record ?? new LookupComment, $request, $panels->get('tests:lookup'), $panels->resolveResource('tests:lookup', LookupResource::class));
    }

    private function comment(string $parent = 'A', array $attributes = []): LookupComment
    {
        return LookupComment::create(['body' => 'Existing', 'parent_title' => $parent, ...$attributes]);
    }

    private function lookup(array $query = []): string
    {
        return '/lookup/comments/_fields/post/options?'.http_build_query(['operation' => 'create', ...$query]);
    }

    public function test_addition_denial_blocks_create_and_reparenting_but_not_unchanged_or_null(): void
    {
        $this->record(['title' => 'A', 'status' => 'published']);
        $this->record(['title' => 'B', 'status' => 'published']);
        $child = $this->comment();
        Gate::policy(RelationPost::class, BelongsToAdditionPolicy::class);
        $this->getJson($this->lookup(['q' => 'B']))->assertJsonPath('items.0.label', 'B');
        $this->post('/lookup/comments', ['body' => 'Denied', 'post' => 'B'])->assertSessionHasErrors(['post' => 'Closed to new links'], errorBag: 'laraloopResource');
        $url = '/lookup/comments/'.$child->slug;
        $this->patch($url, ['body' => 'Denied', 'post' => 'B'])->assertSessionHasErrors(['post' => 'Closed to new links'], errorBag: 'laraloopResource');
        $this->assertSame('Existing', $child->fresh()->body);
        $this->assertSame('A', $child->fresh()->parent_title);
        $this->patch($url, ['body' => 'Kept', 'post' => 'A'])->assertRedirect();
        $this->assertSame('Kept', $child->fresh()->body);
        LookupResource::$definition = Form::make()->schema([$this->field()->rules(['nullable'])]);
        $this->patch($url, ['post' => null])->assertRedirect();
        $this->assertNull($child->fresh()->parent_title);
        $this->assertSame(1, LookupComment::count());
    }

    public function test_resource_create_edit_uses_owner_key_and_only_saves_the_comment(): void
    {
        $a = $this->record(['title' => '0007', 'status' => 'published']);
        $b = $this->record(['title' => 'Other', 'status' => 'published']);
        $before = Post::all()->toArray();
        $this->page('/lookup/comments/create')->assertOk()->assertJsonPath('props.form.values.post', null);
        $this->post('/lookup/comments', ['body' => 'Created', 'post' => '0007', 'tenant' => 999])->assertRedirect();
        $comment = LookupComment::firstOrFail();
        $this->assertSame('0007', $comment->parent_title);
        $this->assertSame(1, $comment->tenant);
        $url = '/lookup/comments/'.$comment->slug;
        $this->page($url.'/edit')->assertOk()->assertJsonPath('props.form.values.post', '0007')
            ->assertJsonPath('props.form.schema.0.schema.1.schema.0.props.selectedOption.id', '0007')
            ->assertJsonPath('props.form.schema.0.schema.1.schema.0.props.selectedOption.auxiliaryData.description', 'published');
        $this->patch($url, ['body' => 'Updated', 'post' => 'Other'])->assertRedirect($url.'/edit');
        $this->assertSame('Other', $comment->fresh()->parent_title);
        $this->assertSame($before, Post::all()->toArray());
        $this->assertNotSame((string) $a->id, '0007');
        $this->assertNotSame($comment->slug, $b->title);
    }

    public function test_nullable_omitted_required_and_numeric_owner_key_share_the_form_cycle(): void
    {
        $post = $this->record(['title' => 'Route label', 'status' => 'published']);
        $comment = $this->comment((string) $post->id);
        $context = $this->context($comment);
        $form = Form::make()->schema([$this->field('numbered')->rules(['nullable'])]);
        $data = $form->toData($context);
        $this->assertSame((string) $post->id, $data->values['numbered']);
        $this->assertSame('Route label', $data->schema[0]['props']->selectedOption['label']);
        $form->fill($context, $form->validate($context, []));
        $this->assertSame((string) $post->id, $comment->parent_title);
        $form->fill($context, $form->validate($context, ['numbered' => null]));
        $comment->save();
        $this->assertNull($comment->fresh()->parent_title);
        LookupResource::$definition = Form::make()->schema([$this->field()->rules(['required'])]);
        $this->patch('/lookup/comments/'.$comment->slug, ['post' => null])->assertSessionHasErrors('post', errorBag: 'laraloopResource');
        $this->assertNull($comment->fresh()->parent_title);
    }

    public function test_lookup_bounds_title_search_focus_and_order_preserve_native_query_configuration(): void
    {
        foreach (range(1, 12) as $n) {
            $this->record(['title' => sprintf('Post %02d', $n), 'status' => 'published']);
        }
        $this->record(['title' => 'Post foreign', 'status' => 'published', 'user_id' => 9]);
        $this->record(['title' => 'Post blocked', 'status' => 'blocked']);
        $this->record(['title' => 'Post draft']);
        RelationPost::addGlobalScope('hidden', fn ($q) => $q->whereRaw('0 = 1'));
        $field = $this->field()->minQueryLength(2)->debounceMs(0)->optionsLimit(3)->hasEntriesOnFocus()->query(fn ($q) => $q->where('status', 'published')->orderBy('id', 'desc'));
        LookupResource::$definition = Form::make()->schema([$field]);
        $this->getJson($this->lookup(['q' => 'P']))->assertExactJson(['items' => []]);
        $this->getJson($this->lookup(['q' => 'published']))->assertExactJson(['items' => []]);
        $items = $this->getJson($this->lookup(['q' => 'Post', 'limit' => 999]))->assertOk()->assertJsonCount(3, 'items')->json('items');
        $this->assertSame(['Post 12', 'Post 11', 'Post 10'], array_column($items, 'label'));
        $this->getJson($this->lookup(['q' => 'Post 01']))->assertJsonPath('items.0.id', 'Post 01');
        $this->getJson($this->lookup())->assertJsonCount(3, 'items');
        $field->hasEntriesOnFocus(false);
        $this->getJson($this->lookup())->assertExactJson(['items' => []]);
        $builder = (new BelongsToQuery($field, $this->context()))->query();
        $found = $builder->firstOrFail();
        $this->assertTrue($found->relationLoaded('comments'));
        $this->assertSame(0, $found->comments_count);
        $this->assertContains('hidden', $builder->removedScopes());
    }

    public function test_current_local_exclusion_and_unavailable_record_are_preserved_without_disclosure(): void
    {
        $this->record(['title' => 'Draft current']);
        $this->record(['title' => 'Published new', 'status' => 'published']);
        $comment = $this->comment('Draft current');
        $url = '/lookup/comments/'.$comment->slug;
        $this->page($url.'/edit')->assertJsonPath('props.form.schema.0.schema.1.schema.0.props.selectedOption.label', 'Draft current');
        $this->getJson($this->lookup(['q' => 'Draft']))->assertExactJson(['items' => []]);
        $this->patch($url, ['body' => 'Keep local exclusion', 'post' => 'Draft current'])->assertRedirect();
        $this->post('/lookup/comments', ['body' => 'Fake original', 'post' => 'Draft current', 'selectedOption' => ['id' => 'Draft current']])->assertSessionHasErrors('post', errorBag: 'laraloopResource');
        Post::where('title', 'Draft current')->update(['user_id' => 2]);
        $option = $this->page($url.'/edit')->assertOk()->json('props.form.schema.0.schema.1.schema.0.props.selectedOption');
        $this->assertSame(['id' => 'Draft current', 'label' => 'Record inaccessible'], $option);
        $this->patch($url, ['body' => 'Keep unavailable', 'post' => 'Draft current'])->assertRedirect();
        $this->assertSame('Draft current', $comment->fresh()->parent_title);
        $this->patch($url, ['body' => 'Replace', 'post' => 'Published new'])->assertRedirect();
        $this->assertSame('Published new', $comment->fresh()->parent_title);
        $this->assertSame(1, LookupComment::count());
    }

    public function test_direct_access_and_forged_assignments_recheck_source_and_target(): void
    {
        $this->record(['title' => 'A', 'status' => 'published']);
        $this->record(['title' => 'Foreign', 'status' => 'published', 'user_id' => 2]);
        $this->record(['title' => 'Blocked', 'status' => 'blocked']);
        $comment = $this->comment();
        $other = $this->comment('A', ['tenant' => 2]);
        $this->getJson($this->lookup(['operation' => 'edit', 'record' => $other->slug]))->assertNotFound();
        foreach ([['panel' => false], ['view_comments' => false], ['manage_comments' => false], ['view_posts' => false]] as $flags) {
            $this->actingAs($this->user($flags));
            $this->getJson($this->lookup(['q' => 'A']))->assertForbidden();
            $this->getJson($this->lookup())->assertForbidden();
        }
        $url = '/lookup/comments/'.$comment->slug;
        $this->page($url.'/edit')->assertOk()->assertJsonPath('props.form.schema.0.schema.1.schema.0.props.selectedOption.label', 'Record inaccessible');
        $this->patch($url, ['body' => 'Allowed unchanged', 'post' => 'A'])->assertRedirect();
        $this->post('/lookup/comments', ['body' => 'Denied target', 'post' => 'A'])->assertSessionHasErrors('post', errorBag: 'laraloopResource');
        $this->actingAs($this->user(['read_posts' => false, 'manage_posts' => false]));
        $this->getJson($this->lookup(['q' => 'A']))->assertJsonPath('items.0.label', 'A');
        foreach (['Foreign', 'Blocked', 'missing', ['A'], 42] as $value) {
            $this->patch($url, ['body' => 'Attack', 'post' => $value])->assertSessionHasErrors('post', errorBag: 'laraloopResource');
            $this->assertSame('Allowed unchanged', $comment->fresh()->body);
        }
        $this->patch($url, ['body' => '', 'post' => 'A'])->assertSessionHasErrors('body', errorBag: 'laraloopResource');
        // A stale page cannot grant a new choice that left the common scope before submit.
        $this->record(['title' => 'Revoked', 'status' => 'published'])->update(['user_id' => 2]);
        $this->patch($url, ['body' => 'Attack', 'post' => 'Revoked'])->assertSessionHasErrors('post', errorBag: 'laraloopResource');
    }

    public function test_endpoint_validates_context_and_resolves_only_searchable_participating_fields(): void
    {
        foreach ([['operation' => 'action'], ['operation' => 'edit'], ['q' => ['bad']], ['operation' => 'create', 'record' => 'bad']] as $query) {
            $this->getJson($this->lookup($query))->assertUnprocessable();
        }
        $this->getJson('/lookup/comments/_fields/body/options?operation=create')->assertNotFound();
        $this->getJson('/lookup/comments/_fields/missing/options?operation=create')->assertNotFound();
        LookupResource::$definition = Form::make()->schema([$this->field()->onlyOnEdit()]);
        $this->getJson($this->lookup())->assertNotFound();
        $this->getJson($this->lookup(['operation' => 'edit', 'record' => 'missing']))->assertNotFound();
        $extension = new class('local') extends Text implements ProvidesOptions
        {
            public function options(FormContext $context, string $query): array
            {
                return [['id' => $query, 'label' => $context->operation]];
            }

            protected function props(?FormContext $context = null): array
            {
                throw new \LogicException('Lookup must not serialize fields.');
            }
        };
        LookupResource::$definition = Form::make()->schema([$extension]);
        $this->getJson('/lookup/comments/_fields/local/options?operation=create&q=hello')->assertExactJson(['items' => [['id' => 'hello', 'label' => 'create']]]);
    }

    public function test_invalid_configuration_fails_loudly_and_action_context_is_not_supported(): void
    {
        $cases = [
            fn () => $this->field()->optionsLimit(0), fn () => $this->field()->minQueryLength(0), fn () => $this->field()->debounceMs(-1),
            fn () => $this->field()->titleAttribute('title desc'), fn () => $this->field()->descriptionAttribute('status.path'),
            fn () => BelongsTo::make('post')->resource(\stdClass::class),
            fn () => BelongsTo::make('post')->titleAttribute('title')->options($this->context(), 'A'),
            fn () => BelongsTo::make('post')->resource(RelationResource::class, 'target')->options($this->context(), 'A'),
            fn () => $this->field()->resource(RelationResource::class)->options($this->context(), 'A'),
            fn () => $this->field()->resource(RelationResource::class, 'missing')->options($this->context(), 'A'),
            fn () => $this->field()->resource(PostResource::class)->options($this->context(), 'A'),
            fn () => $this->field('wrongType')->options($this->context(), 'A'),
            fn () => $this->field('missing')->options($this->context(), 'A'),
            fn () => $this->field('polymorphic')->options($this->context(), 'A'),
            fn () => $this->field()->toData(new FormContext('action', new LookupComment)),
        ];
        foreach ($cases as $case) {
            try {
                $case();
                $this->fail('Expected invalid BelongsTo configuration.');
            } catch (InvalidArgumentException $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }
    }

    public function test_unchanged_value_still_applies_application_rules_and_create_defaults_are_not_persisted(): void
    {
        $this->record(['title' => 'A']);
        $comment = $this->comment();
        LookupResource::$definition = Form::make()->schema([$this->field()->rules(['required', 'not_in:A'])]);
        $this->patch('/lookup/comments/'.$comment->slug, ['post' => 'A'])->assertSessionHasErrors('post', errorBag: 'laraloopResource');
        $this->assertSame('A', $comment->fresh()->parent_title);
        $context = $this->context(new LookupComment(['parent_title' => 'A']));
        $form = Form::make()->schema([$this->field()->query(fn ($q) => $q->where('status', 'published'))->rules(['required'])]);
        $this->expectException(ValidationException::class);
        $form->validate($context, ['post' => 'A']);
    }

    public function test_missing_target_policy_denies_lookup_but_keeps_the_persisted_key(): void
    {
        $this->record(['title' => 'A', 'status' => 'published']);
        $comment = $this->comment();
        $gate = new \Illuminate\Auth\Access\Gate(app(), fn () => auth()->user());
        $gate->guessPolicyNamesUsing(fn () => []);
        $gate->define('accessLaraloopPanel', fn () => true);
        $gate->policy(LookupComment::class, LookupPolicy::class);
        Gate::swap($gate);
        $this->getJson($this->lookup(['q' => 'A']))->assertForbidden();
        $this->page('/lookup/comments/'.$comment->slug.'/edit')->assertOk()->assertJsonPath('props.form.schema.0.schema.1.schema.0.props.selectedOption', ['id' => 'A', 'label' => 'Record inaccessible']);
        $this->patch('/lookup/comments/'.$comment->slug, ['post' => 'A', 'body' => 'Kept'])->assertRedirect();
        $this->assertSame('A', $comment->fresh()->parent_title);
    }
}

class BelongsToAdditionPolicy extends PostPolicy
{
    public function addLookupComment($user, $parent): Response
    {
        return Response::deny('Closed to new links');
    }
}
