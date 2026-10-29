<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Laraloop\Actions\Action;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Relations\HasMany;
use Laraloop\Tests\Fixtures\ActionResource;
use Laraloop\Tests\Fixtures\LookupComment;
use Laraloop\Tests\Fixtures\RelatedProvider;
use Laraloop\Tests\Fixtures\RelatedResource;
use Laraloop\Tests\Fixtures\RelationResource;
use Laraloop\Tests\Fixtures\SoftRelatedComment;
use Laraloop\Tests\Fixtures\SoftRelatedResource;
use Laraloop\Tests\TestCase;
use RuntimeException;

class ResourceDetailDialogTest extends TestCase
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
            $table->softDeletes();
        });
        $this->actingAs($this->user());
        $this->record(['title' => '0007', 'status' => 'published']);
    }

    private function child(array $data = []): LookupComment
    {
        return LookupComment::create(['body' => 'Existing', 'parent_title' => '0007', ...$data]);
    }

    public function test_panel_behavior_reuses_the_resource_preparation_url(): void
    {
        ActionResource::$rows = [ViewAction::make()->panel()];
        $this->page('/admin/actions')->assertJsonPath('props.table.rows.0.actions.0.behavior', ['presentation' => 'panel', 'kind' => 'resource-detail', 'detailUrl' => '/admin/actions/1']);
        $this->getJson('/admin/actions/1')->assertOk()->assertJsonPath('detail.schema.0.content.text', '0007');
        RelatedResource::$rows = [ViewAction::make()->panel()];
        $this->child(['slug' => 'panel-child']);
        $this->page('/related/parents/0007/comments')->assertJsonPath('props.table.rows.0.actions.0.behavior.presentation', 'panel');
        $this->getJson('/related/parents/0007/comments/panel-child')->assertOk();
    }

    public function test_view_dialog_is_opt_in_and_only_available_for_table_rows(): void
    {
        foreach ([ViewAction::make(), ViewAction::make()->dialog(false)] as $view) {
            ActionResource::$rows = [$view];
            $this->page('/admin/actions')->assertJsonPath('props.table.rows.0.actions.0.behavior', ['kind' => 'link', 'url' => '/admin/actions/1', 'visit' => 'inertia']);
        }
        ActionResource::$rows = [ViewAction::make()->dialog()];
        $this->page('/admin/actions')->assertJsonPath('props.table.rows.0.actions.0.behavior', ['presentation' => 'dialog', 'kind' => 'resource-detail', 'detailUrl' => '/admin/actions/1']);
        foreach (['Table.standaloneActions', 'Table.bulkActions', 'Detail.actions', 'Form.actions'] as $group) {
            try {
                Action::definitions([ViewAction::make()->dialog()], $group);
                $this->fail('Unsupported View Dialog group was accepted.');
            } catch (InvalidArgumentException $exception) {
                $this->assertStringContainsString($group, $exception->getMessage());
            }
        }
    }

    public function test_show_negotiates_the_same_schema_without_requiring_the_ui_flag(): void
    {
        $url = '/admin/actions/1';
        $page = $this->page($url, ['Accept' => 'application/json'])->assertOk()->assertJsonPath('component', 'ResourceDetail');
        $json = $this->getJson($url)->assertOk()->assertJsonPath('title', 'Posts · #1');
        $this->assertEqualsCanonicalizing(['title', 'detail'], array_keys($json->json()));
        $this->assertSame($page->json('props.detail'), $json->json('detail'));
        $html = $this->get($url, ['Accept' => 'text/html'])->assertOk()->assertSee('data-page', false);
        foreach ([$page, $json, $html] as $response) {
            $this->assertContains('Accept', $response->baseResponse->getVary());
            $this->assertContains('X-Inertia', $response->baseResponse->getVary());
        }
        ActionResource::$detail = [EditAction::make()->label(fn () => throw new RuntimeException('Header must not be prepared'))];
        $this->getJson($url)->assertOk();
        $calls = RelationResource::$relationCalls;
        $this->getJson('/admin/relation-posts/0007')->assertOk();
        $this->assertSame($calls, RelationResource::$relationCalls);
    }

    public function test_json_uses_the_same_panel_resource_record_and_query_authorization(): void
    {
        foreach ([['panel' => false], ['view_posts' => false], ['read_posts' => false]] as $flags) {
            $this->actingAs($this->user($flags));
            $this->getJson('/admin/actions/1')->assertForbidden();
        }
        $this->actingAs($this->user());
        $foreign = $this->record(['user_id' => 2]);
        $this->getJson('/admin/actions/'.$foreign->id)->assertNotFound();
        $this->getJson('/admin/actions/missing')->assertNotFound();
    }

    public function test_related_view_uses_its_registered_resource_and_string_key_without_index_query(): void
    {
        $child = $this->child(['slug' => '0009']);
        RelatedResource::$rows = [ViewAction::make()->dialog()];
        $url = '/related/parents/0007/comments/0009';
        $this->page('/related/parents/0007/comments')->assertJsonPath('props.table.rows.0.actions.0.behavior', ['presentation' => 'dialog', 'kind' => 'resource-detail', 'detailUrl' => $url]);
        $json = $this->getJson($url)->assertOk()->assertJsonPath('title', 'Comments · #0009')->assertJsonPath('detail.schema.0.content.text', 'Existing');
        $this->assertSame($this->page($url)->assertOk()->json('props.detail'), $json->json('detail'));
        // The registered indexQuery excludes every row; it must not apply to show.
        $this->getJson('/related/comments/'.$child->slug)->assertOk()->assertJsonPath('detail', $json->json('detail'));
        RelatedResource::$rows = [ViewAction::make()];
        $this->getJson($url)->assertOk();
    }

    public function test_related_view_preserves_parent_membership_query_and_child_authorization(): void
    {
        $child = $this->child();
        $url = '/related/parents/0007/comments/';
        foreach ([['panel' => false], ['view_posts' => false], ['read_posts' => false], ['view_comments' => false]] as $flags) {
            $this->actingAs($this->user($flags));
            $this->getJson($url.$child->slug)->assertForbidden();
        }
        $this->actingAs($this->user());
        $denied = $this->child(['body' => 'hidden-link']);
        $this->getJson($url.$denied->slug)->assertForbidden();
        $this->getJson('/related/comments/'.$denied->slug)->assertForbidden();
        foreach ([['parent_title' => 'elsewhere'], ['tenant' => 2], ['body' => 'filtered']] as $data) {
            $foreign = $this->child($data);
            $this->getJson($url.$foreign->slug)->assertNotFound();
        }
        $this->record(['title' => 'foreign-parent', 'user_id' => 2]);
        $this->getJson('/related/parents/foreign-parent/comments/'.$child->slug)->assertNotFound();
    }

    public function test_trashed_detail_is_readable_in_ordinary_and_related_contexts_while_edit_remains_closed(): void
    {
        RelationResource::$definitions = [HasMany::make('softComments')->resource(SoftRelatedResource::class)];
        $child = SoftRelatedComment::create(['body' => 'Trashed', 'parent_title' => '0007']);
        $child->delete();
        foreach (['/related/soft-comments/', '/related/parents/0007/softComments/'] as $base) {
            $url = $base.$child->slug;
            $json = $this->getJson($url)->assertOk()->assertJsonPath('detail.schema.0.content.text', 'Trashed');
            $this->assertSame($this->page($url)->assertOk()->json('props.detail'), $json->json('detail'));
            $this->getJson($url.'/edit')->assertNotFound();
        }
    }
}
