<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Testing\TestResponse;
use Laraloop\Http\HandleInertiaRequests;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    private function page(string $url): TestResponse
    {
        $request = Request::create($url);
        $request->setRouteResolver(fn () => app('router')->getRoutes()->match($request));

        return $this->get($url, ['X-Inertia' => 'true', 'X-Inertia-Version' => (new HandleInertiaRequests)->version($request)]);
    }

    public function test_host_overrides_application_labels_validation_and_lookup_share_the_panel_locale(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $this->actingAs($user);
        $post = Post::factory()->create(['user_id' => $user->id, 'title' => 'Literal record title', 'status' => 'published']);
        $it = $this->page('/localization/posts')->assertOk();
        $it->assertJsonPath('props.resource.label', 'Articoli')->assertJsonPath('props.actions.header.0.label', 'Crea');
        $messages = $it->json('props.localization.messages');
        self::assertSame('Salva modifiche', $messages['@laraloop.save']);
        self::assertSame('Annulla', $messages['@laraloop.cancel']);
        self::assertSame('Pagina successiva', $messages['@astryx.pagination.next']);
        self::assertArrayHasKey('@app.editor.word_count', $messages);
        self::assertArrayNotHasKey('required', $messages);
        $this->getJson('/localization/posts/create')->assertJsonPath('title', 'Crea')->assertJsonPath('subtitle', null)->assertJsonMissingPath('localization');
        $this->getJson('/localization/form-dialog-posts/'.$post->id.'/edit')->assertOk()->assertJsonPath('title', 'Modifica')->assertJsonPath('subtitle', 'Literal record title');
        $this->postJson('/localization/posts', ['title' => '', 'status' => 'draft'])->assertUnprocessable()
            ->assertJsonPath('errors.title.0', 'Il campo Titolo è obbligatorio.');
        $this->getJson('/localization/comments/_fields/post/options?operation=create&search=Literal')->assertOk()->assertSee('Literal record title');
        $this->getJson('/localization/posts/'.$post->id)->assertOk()->assertSee('Literal record title')->assertJsonMissingPath('localization');
        $en = $this->page('/admin/posts')->assertOk();
        self::assertSame('Save', $en->json('props.localization.messages')['@laraloop.save']);
        self::assertArrayNotHasKey('@astryx.pagination.next', $en->json('props.localization.messages'));
        self::assertSame('en', app()->getLocale());
        $this->get('/localization/posts')->assertSee('lang="it"', false);
        $this->get('/admin/posts')->assertSee('lang="en"', false);
    }

    public function test_remove_returns_to_the_current_panel_and_resource_in_both_languages(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $this->actingAs($user);
        foreach (['localization' => 'it', 'admin' => 'en'] as $panel => $locale) {
            foreach (['posts', 'extended-posts'] as $resource) {
                $post = Post::factory()->create(['user_id' => $user->id]);
                $index = "/{$panel}/{$resource}";
                $this->post($index.'/_actions/remove', [
                    'target' => ['kind' => 'record', 'recordKey' => (string) $post->id],
                    'origin' => ['page' => 'detail'],
                ])->assertRedirect($index);
                $this->assertDatabaseMissing('posts', ['id' => $post->id]);
                $this->get($index)->assertOk()->assertSee('lang="'.$locale.'"', false);
            }
        }
    }

    public function test_comment_filter_and_extension_description_follow_the_panel_locale(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create());
        foreach ([
            'localization' => ['Approvato', 'Un’estensione locale che usa lo stesso contratto dei campi.'],
            'admin' => ['Approved', 'A local extension using the same field contract.'],
        ] as $panel => [$label, $description]) {
            $page = $this->page("/{$panel}/comments")->assertOk();
            $filter = collect($page->json('props.tableQuery.config.fields'))->firstWhere('key', 'approved');
            self::assertSame($label, $filter['label']);
            $this->getJson("/{$panel}/extended-posts/create")->assertOk()
                ->assertJsonPath('form.schema.0.props.description', $description);
        }
    }

    public function test_panel_switch_requires_a_new_document_and_json_denials_use_the_host_override(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create(['can_manage_posts' => false]));
        $request = Request::create('/admin/posts');
        $request->setRouteResolver(fn () => app('router')->getRoutes()->match($request));
        $this->get('/localization/posts', ['X-Inertia' => 'true', 'X-Inertia-Version' => (new HandleInertiaRequests)->version($request)])
            ->assertStatus(409)->assertHeader('X-Inertia-Location', url('/localization/posts'));
        $this->getJson('/localization/posts/create')->assertForbidden()->assertJsonPath('message', 'Non hai il permesso di eseguire questa operazione.');
        self::assertSame('en', app()->getLocale());
    }
}
