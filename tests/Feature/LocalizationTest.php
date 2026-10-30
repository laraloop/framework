<?php

namespace Laraloop\Tests\Feature;

use Laraloop\Actions\Action;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Tests\Fixtures\ActionResource;
use Laraloop\Tests\TestCase;

class LocalizationTest extends TestCase
{
    public function test_panel_localizes_pages_and_restores_locale_between_requests(): void
    {
        $this->actingAs($this->user());
        app()->setLocale('fr');
        $it = $this->page('/admin/posts', ['X-Locale' => 'it'])->assertOk();
        $it->assertJsonPath('props.localization.locale', 'it')
            ->assertJsonMissingPath('props.ui');
        self::assertSame('Salva', $it->json('props.localization.messages')['@laraloop.save']);
        self::assertSame('fr', app()->getLocale());
        $en = $this->page('/admin/posts', ['X-Locale' => 'en'])->assertOk();
        $en->assertJsonPath('props.localization.locale', 'en');
        self::assertSame('fr', app()->getLocale());
        self::assertSame('Save', $en->json('props.localization.messages')['@laraloop.save']);
        $this->get('/admin/posts', ['X-Locale' => 'it_IT'])->assertOk()->assertSee('lang="it-IT"', false);
    }

    public function test_criteria_and_builtin_actions_are_localized_without_changing_identifiers(): void
    {
        $this->actingAs($this->user());
        $page = $this->page('/admin/query?sort=', ['X-Locale' => 'it']);
        $page->assertOk();
        self::assertStringContainsString('Ordinamento non valido', $page->getContent());
        $this->page('/admin/posts', ['X-Locale' => 'it'])->assertJsonPath('props.actions.header.0.label', 'Crea')->assertJsonPath('props.resource.label', 'Articoli');
    }

    public function test_json_form_detail_and_save_keep_the_locale_without_duplicate_catalogs(): void
    {
        $this->actingAs($this->user());
        $record = $this->record();
        $headers = ['X-Locale' => 'it'];
        $this->getJson('/admin/posts/create', $headers)->assertOk()
            ->assertJsonPath('title', 'Crea')->assertJsonPath('subtitle', null)->assertJsonMissingPath('localization');
        $this->getJson('/admin/posts/'.$record->id.'/edit', $headers)->assertOk()->assertJsonPath('title', 'Modifica')->assertJsonPath('subtitle', 'Articoli #'.$record->id);
        $this->getJson('/admin/posts/'.$record->id, $headers)->assertOk()
            ->assertJsonPath('title', 'Articoli · #'.$record->id)->assertJsonMissingPath('localization');
        app('translator')->addLines(['validation.required' => 'Il campo :attribute è obbligatorio.'], 'it');
        $this->postJson('/admin/posts', ['title' => '', 'status' => 'draft'], $headers)
            ->assertUnprocessable()->assertJsonValidationErrors(['title'])
            ->assertJsonPath('errors.title.0', 'Il campo title è obbligatorio.');
        $this->patchJson('/admin/posts/'.$record->id, ['title' => 'Italian saved', 'status' => 'draft', 'is_featured' => false], $headers)->assertOk();
        $this->assertDatabaseHas('posts', ['title' => 'Italian saved']);
        $this->page('/admin/posts', $headers)->assertJsonPath('flash.laraloop.toast.message', 'Salvato');
        self::assertSame('en', app()->getLocale());
    }

    public function test_public_denial_preserves_the_panel_language(): void
    {
        $this->actingAs($this->user(['manage_posts' => false]));
        $this->getJson('/admin/posts/create', ['X-Locale' => 'it'])->assertForbidden()->assertJsonPath('message', 'Operazione non consentita');
    }

    public function test_action_json_translates_builtins_but_preserves_literal_host_labels(): void
    {
        $this->actingAs($this->user());
        ActionResource::$standalone = [
            Action::make('localized')->label('@laraloop.save')->authorize('viewAny')
                ->requiresConfirmation()->form(Form::make()->schema([
                    Text::make('note')->label('@laraloop.save'),
                ]))->action(fn () => null),
        ];
        $this->page('/admin/actions', ['X-Locale' => 'it'])->assertJsonPath('props.actions.header.0.label', '@laraloop.save');
        $this->getJson('/admin/actions/_actions/localized/form?'.http_build_query([
            'target' => ['kind' => 'standalone'], 'origin' => ['page' => 'index', 'query' => ['filters' => '[]', 'page' => 1]],
        ]), ['X-Locale' => 'it'])->assertOk()->assertJsonPath('dialog.title', '@laraloop.save')
            ->assertJsonPath('dialog.cancelLabel', 'Annulla')->assertJsonPath('dialog.description', 'Conferma questa operazione.')
            ->assertJsonPath('form.schema.0.label', '@laraloop.save')->assertJsonMissingPath('localization')->assertJsonMissingPath('ui');
        self::assertSame('en', app()->getLocale());
    }
}
