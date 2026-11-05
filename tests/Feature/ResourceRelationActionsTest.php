<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Laraloop\Actions\Action;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Forms\Fields\BelongsTo;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Relations\HasMany;
use Laraloop\Tests\Fixtures\LookupComment;
use Laraloop\Tests\Fixtures\LookupResource;
use Laraloop\Tests\Fixtures\Post;
use Laraloop\Tests\Fixtures\PostPolicy;
use Laraloop\Tests\Fixtures\RelatedParent;
use Laraloop\Tests\Fixtures\RelatedParentResource;
use Laraloop\Tests\Fixtures\RelatedProvider;
use Laraloop\Tests\Fixtures\RelatedResource;
use Laraloop\Tests\Fixtures\RelationPost;
use Laraloop\Tests\Fixtures\RelationResource;
use Laraloop\Tests\TestCase;

class ResourceRelationActionsTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), RelatedProvider::class];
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
        $this->record(['title' => '0007', 'status' => 'published']);
    }

    private function url(string $suffix = ''): string
    {
        return '/related/parents/0007/comments'.$suffix;
    }

    private function child(array $data = []): LookupComment
    {
        return LookupComment::create(['body' => 'Existing', 'parent_title' => '0007', ...$data]);
    }

    private function field(string $name = 'post'): BelongsTo
    {
        return BelongsTo::make($name)->resource(RelationResource::class, 'target')->titleAttribute('title')->rules(['required']);
    }

    public function test_related_create_presentation_asks_only_the_contextual_decision(): void
    {
        $checks = [];
        Gate::after(function ($user, $ability, $result, $arguments) use (&$checks): void {
            if ($ability === 'create' && $arguments[0] === LookupComment::class) {
                $checks[] = $ability;
            }
        });
        $this->page($this->url())->assertOk();
        $this->assertSame(['create'], $checks);
    }

    public function test_create_locks_inverse_by_eloquent_keys_and_preserves_origin_without_saving_parent(): void
    {
        foreach (['', '?page=2&per_page=25&sort=-body'] as $defaults) {
            $plain = $this->page($this->url($defaults))->assertOk()->json('props');
            $this->assertSame($this->url('/create'), $plain['relation']['actions'][0]['behavior']['url']);
            $this->page($this->url('/create').$defaults)->assertJsonPath('props.links.back.url', $this->url());
        }
        $formKey = $this->page($this->url('/create'))->json('props.formKey');
        $this->assertNotSame($formKey, $this->page('/related/parents/0007/otherComments/create')->json('props.formKey'));
        $this->assertNotSame($formKey, $this->page('/related/comments/create')->json('props.formKey'));
        $before = Post::all()->toArray();
        $criteria = '?page=2&per_page=25&sort=-body&returnTo=https://invalid.test';
        $form = $this->page($this->url('/create').$criteria)->assertOk()->json('props');
        $this->assertSame('0007', $form['form']['values']['post']);
        $this->assertTrue($form['form']['schema'][0]['schema'][1]['schema'][0]['props']['isDisabled']);
        $this->assertSame($this->url(), $form['links']['back']['url']);
        $this->assertSame('/related/comments', $form['links']['index']);
        $this->assertSame($this->url(), $form['submit']['url']);
        $this->assertStringContainsString('tests:related-parent:default|0007|comments', $form['formKey']);
        $this->from($this->url('/create').$criteria)->post($form['submit']['url'], ['body' => '', 'post' => 'forged'])->assertSessionHasErrors('body', errorBag: 'laraloopResource');
        $this->assertSame(0, LookupComment::count());
        foreach ([[], ['post' => 'forged', 'parent_title' => 'forged', 'tenant' => 9]] as $extra) {
            $this->post($form['submit']['url'], ['body' => 'Created', ...$extra])->assertRedirect($form['links']['back']['url']);
        }
        $this->assertSame(['0007', '0007'], LookupComment::pluck('parent_title')->all());
        $this->assertSame([1, 1], LookupComment::pluck('tenant')->all());
        $this->assertSame($before, Post::all()->toArray());
        // No inverse Field: SQL filters do not become defaults, and the relation still fixes the key.
        LookupResource::$definition = Form::make()->schema([Text::make('body')->rules(['required'])]);
        $this->post($this->url(), ['body' => 'filtered', 'parent_title' => 'forged'])->assertRedirect();
        $this->assertSame('0007', LookupComment::where('body', 'filtered')->firstOrFail()->parent_title);
        $this->page($this->url())->assertJsonPath('props.table.pagination.total', 2);
    }

    public function test_create_rechecks_permissions_candidates_and_ignores_list_criteria(): void
    {
        foreach ([['panel' => false], ['view_posts' => false], ['read_posts' => false], ['view_comments' => false], ['manage_comments' => false]] as $flags) {
            $this->actingAs($this->user($flags));
            $this->page($this->url('/create'))->assertForbidden();
            $this->post($this->url(), ['body' => 'No'])->assertForbidden();
        }
        $this->actingAs($this->user(['manage_posts' => false]));
        $this->page($this->url('/create'))->assertOk(); // No update permission on parent required.
        Gate::policy(RelatedParent::class, RelatedAdditionDeniedPolicy::class);
        $this->page($this->url('/create'))->assertStatus(409);
        $this->post($this->url(), ['body' => 'No'])->assertStatus(409);
        $this->getJson($this->url('/_fields/post/options?operation=create'))->assertStatus(409);
        Gate::policy(RelatedParent::class, PostPolicy::class);
        Post::where('title', '0007')->update(['status' => 'draft']);
        $this->page($this->url('/create'))->assertForbidden();
        $this->post($this->url(), ['body' => 'No'])->assertForbidden();
        Post::where('title', '0007')->update(['status' => 'published']);
        $this->page($this->url('/create?page=0&per_page=99&sort=unknown'))->assertOk();
        $this->post($this->url('?page[]=2&returnTo=https://invalid.test'), ['body' => 'Ignored criteria'])->assertRedirect($this->url());
        // Body fields cannot provide return criteria.
        $this->post($this->url(), ['body' => 'Body criteria ignored', 'sort' => 'unknown', 'page' => 0, 'per_page' => 99])->assertRedirect($this->url());
        $this->assertSame(2, LookupComment::count());
    }

    public function test_fixed_inverse_uses_the_concrete_parent_addition_decision_once(): void
    {
        Gate::policy(RelatedParent::class, RelatedAdditionAllowedPolicy::class);
        Gate::policy(RelationPost::class, RelatedAdditionDeniedPolicy::class);
        $parentsChecked = [];
        Gate::after(function ($user, $ability, $result, $arguments) use (&$parentsChecked): void {
            if ($ability === 'addLookupComment') {
                $parentsChecked[] = $arguments[0]::class;
            }
        });
        $this->page($this->url('/create'))->assertOk()
            ->assertJsonPath('props.form.schema.0.schema.1.schema.0.props.isDisabled', true);
        $this->assertSame([RelatedParent::class], $parentsChecked);
        $parentsChecked = [];
        $before = Post::all()->toArray();
        $this->from($this->url('/create'))->post($this->url(), ['body' => 'Concrete parent', 'post' => 'forged'])
            ->assertSessionHasNoErrors()->assertRedirect($this->url());
        $this->assertSame([RelatedParent::class], $parentsChecked);
        $this->assertSame('0007', LookupComment::sole()->parent_title);
        $this->assertSame($before, Post::all()->toArray());

        // Ordinary BelongsTo still authorizes the candidate's concrete model.
        $parentsChecked = [];
        $this->post('/related/comments', ['body' => 'Ordinary denied', 'post' => '0007'])
            ->assertSessionHasErrors(['post' => 'Comments closed'], errorBag: 'laraloopResource');
        $this->assertSame([RelationPost::class], $parentsChecked);
        $this->assertSame(1, LookupComment::count());

        // Being in a Related form does not exempt a different BelongsTo.
        LookupResource::$definition = Form::make()->schema([Text::make('body'), $this->field(), $this->field('numbered')]);
        $parentsChecked = [];
        $this->post($this->url(), ['body' => 'Other relation denied', 'numbered' => (string) Post::sole()->id])
            ->assertSessionHasErrors(['numbered' => 'Comments closed'], errorBag: 'laraloopResource');
        $this->assertSame([RelatedParent::class, RelationPost::class], $parentsChecked);
        $this->assertSame(['numbered'], session('errors')->getBag('laraloopResource')->keys());
        $this->assertSame(1, LookupComment::count());
    }

    public function test_fixed_inverse_still_checks_parent_permission_candidates_and_application_validation_on_save(): void
    {
        Gate::policy(RelatedParent::class, RelatedAdditionAllowedPolicy::class);
        Gate::policy(RelationPost::class, RelatedAdditionDeniedPolicy::class);
        $this->page($this->url('/create'))->assertOk();
        Gate::policy(RelatedParent::class, RelatedAdditionDeniedPolicy::class);
        $this->post($this->url(), ['body' => 'Permission changed'])->assertStatus(409);
        $this->assertSame(0, LookupComment::count());

        Gate::policy(RelatedParent::class, RelatedAdditionAllowedPolicy::class);
        $this->post($this->url(), [])->assertSessionHasErrors('body', errorBag: 'laraloopResource');
        $this->assertSame(['body'], session('errors')->getBag('laraloopResource')->keys());
        $this->page($this->url('/create'))->assertOk();
        Post::where('title', '0007')->update(['status' => 'draft']);
        $this->post($this->url(), ['body' => 'Candidate changed'])->assertForbidden();
        $this->assertSame(0, LookupComment::count());
    }

    public function test_lookup_rebuilds_context_and_keeps_non_inverse_fields_ordinary(): void
    {
        LookupResource::$definition = Form::make()->schema([$this->field(), $this->field('numbered')]);
        $props = $this->page($this->url('/create'))->assertOk()->json('props.form.schema');
        $this->assertTrue($props[0]['props']['isDisabled']);
        $this->assertFalse($props[1]['props']['isDisabled']);
        $this->getJson($props[0]['props']['optionsUrl'].'&q=0007')->assertExactJson(['items' => []]);
        $this->getJson($props[1]['props']['optionsUrl'].'&q=0007')->assertJsonPath('items.0.id', '1');
        $child = $this->child();
        $edit = $this->page($this->url('/'.$child->slug.'/edit'))->assertOk()->json('props.form.schema.1.props.optionsUrl');
        $this->assertStringContainsString('related_record='.$child->slug, $edit);
        $this->getJson($edit.'&q=0007')->assertOk();
        foreach (['operation=edit', 'operation=create&related_record=x'] as $query) {
            $this->getJson($this->url('/_fields/post/options?'.$query))->assertUnprocessable();
        }
        $this->getJson($this->url('/_fields/unknown/options?operation=create'))->assertNotFound();
        $this->getJson($this->url('/_fields/post/options?operation=edit&related_record=missing'))->assertNotFound();
        LookupResource::$definition = Form::make()->schema([Text::make('body'), $this->field(), $this->field('parentAlias')]);
        $form = $this->page($this->url('/create'))->assertOk()->json('props.form');
        $this->assertTrue($form['schema'][1]['props']['isDisabled']);
        $this->assertTrue($form['schema'][2]['props']['isDisabled']);
        $this->assertSame('0007', $form['values']['parentAlias']);
        $this->post($this->url(), ['body' => 'Aliased', 'post' => 'forged', 'parentAlias' => 'forged'])->assertRedirect();
        $this->assertSame('0007', LookupComment::where('body', 'Aliased')->firstOrFail()->parent_title);
    }

    public function test_view_edit_and_save_keep_context_scope_and_native_eloquent_configuration(): void
    {
        $child = $this->child();
        $other = $this->child(['parent_title' => 'other']);
        $foreign = $this->child(['tenant' => 9]);
        $filtered = $this->child(['body' => 'filtered']);
        $url = $this->url('/'.$child->slug);
        $criteria = '?page=2&per_page=25&sort=-body';
        LookupComment::addGlobalScope('hidden', fn ($q) => $q->whereRaw('0 = 1'));
        $props = $this->page($url.$criteria)->assertOk()->json('props');
        $this->assertCount(1, $props['recordNavigation']['items']);
        $this->assertSame($url.'/edit', $props['actions']['header'][0]['behavior']['url']);
        $this->assertSame($this->url(), $props['links']['back']['url']);
        $this->page('/related/comments')->assertJsonPath('props.table.pagination.total', 0); // indexQuery never affects Related.
        foreach ([$other, $foreign, $filtered] as $record) {
            $path = $this->url('/'.$record->slug);
            $this->page($path)->assertNotFound();
            $this->page($path.'/edit')->assertNotFound();
            $this->patch($path, ['body' => 'Attack'])->assertNotFound();
        }
        $child->body = 'hidden-link';
        $child->save();
        $this->page($url)->assertForbidden();
        $edit = $this->page($url.'/edit'.$criteria)->assertOk()->json('props');
        $this->assertSame([], $edit['actions']['header']); // view denied, edit itself remains authorized.
        Gate::policy(RelatedParent::class, RelatedAdditionDeniedPolicy::class);
        Post::where('title', '0007')->update(['status' => 'draft']);
        $this->patch($edit['submit']['url'], ['body' => 'filtered', 'post' => 'other', 'parent_title' => 'other'])->assertRedirect($this->url());
        $this->assertSame('0007', $child->fresh()->parent_title);
        $this->assertSame('filtered', $child->fresh()->body);
        $this->page($url.'/edit')->assertNotFound(); // Save can leave the local read scope.
        $this->assertSame('other', $other->fresh()->parent_title);
    }

    public function test_record_configuration_survives_and_stale_update_authorization_is_rechecked(): void
    {
        $child = $this->child();
        $url = $this->url('/'.$child->slug);
        LookupComment::addGlobalScope('hidden', fn ($q) => $q->whereRaw('0 = 1'));
        LookupResource::$definition = Form::make()->schema([new class('body') extends Text
        {
            public function resolve(Model $record): mixed
            {
                if (! $record->relationLoaded('post') || $record->post_count !== 1) {
                    throw new \LogicException('Relation builder configuration was lost.');
                }

                return parent::resolve($record);
            }
        }]);
        $this->page($url.'/edit')->assertOk()->assertJsonPath('props.form.values.body', 'Existing');
        $this->actingAs($this->user(['manage_comments' => false]));
        $this->patch($url, ['body' => 'Attack'])->assertForbidden();
        $this->assertSame('Existing', $child->fresh()->body);
        $this->actingAs($this->user());
        Post::where('title', '0007')->update(['user_id' => 9]);
        $this->patch($url, ['body' => 'Attack'])->assertNotFound();
    }

    public function test_actions_are_inherited_replaced_and_empty_without_becoming_endpoint_permissions(): void
    {
        $child = $this->child();
        RelatedResource::$rows = [ViewAction::make(), EditAction::make(), Action::make('custom')->authorize('update')->action(fn () => null)];
        $props = $this->page($this->url())->assertOk()->json('props');
        $this->assertSame(['create'], array_column($props['relation']['actions'], 'key'));
        $this->assertSame(['view', 'edit', 'custom'], array_column($props['table']['rows'][0]['actions'], 'key'));
        $this->assertSame($this->url('/'.$child->slug), $props['table']['rows'][0]['actions'][0]['behavior']['url']);
        RelatedParentResource::$definitions = [HasMany::make('comments')->resource(RelatedResource::class)->table(fn ($table) => $table->standaloneActions([])->rowActions([EditAction::make('change')->label('Change')])), HasMany::make('otherComments')->resource(RelatedResource::class)->table(fn ($table) => $table->standaloneActions([])->rowActions([])->bulkActions([]))];
        $props = $this->page($this->url())->assertOk()->json('props');
        $this->assertSame([], $props['relation']['actions']);
        $this->assertSame(['change'], array_column($props['table']['rows'][0]['actions'], 'key'));
        $this->page('/related/parents/0007/otherComments')->assertJsonPath('props.table.rows.0.actions', [])->assertJsonPath('props.relation.actions', []);
        $this->page($this->url('/create'))->assertOk();
        $this->page('/related/comments/create')->assertOk();
        // Table overrides never replace the child's own Detail or Edit actions.
        $this->page($this->url('/'.$child->slug))->assertJsonPath('props.actions.header.0.key', 'edit');
        $this->page($this->url('/'.$child->slug.'/edit'))->assertJsonPath('props.actions.header.0.key', 'view');
        $this->page('/related/parents/0007/otherComments/'.$child->slug)->assertJsonPath('props.actions.header.0.key', 'edit');
        RelatedParentResource::$definitions = [HasMany::make('comments')->resource(RelatedResource::class)->table(fn ($table) => $table->rowActions([ViewAction::make()->disabledWhenUnauthorized()]))];
        $child->update(['body' => 'hidden-link']);
        $this->page($this->url())->assertJsonPath('props.table.rows.0.actions.0.disabled', true)
            ->assertJsonPath('props.table.rows.0.actions.0.denial', 'Not allowed');
        RelatedResource::$standalone = RelatedResource::$rows = [];
        RelatedParentResource::$definitions = null;
        $this->page($this->url())->assertJsonPath('props.table.rows.0.actions', [])->assertJsonPath('props.relation.actions', []);
    }
}
class RelatedAdditionDeniedPolicy extends PostPolicy
{
    public function addLookupComment($user, $parent): Response
    {
        return Response::denyWithStatus(409, 'Comments closed');
    }
}

class RelatedAdditionAllowedPolicy extends PostPolicy
{
    public function addLookupComment($user, $parent): bool
    {
        return true;
    }
}
