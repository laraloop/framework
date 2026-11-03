<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Laraloop\Accounts\Account;
use Laraloop\Accounts\LanguageForm;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Tests\AccountTestCase;
use Laraloop\Tests\Fixtures\AccountPanel;
use Laraloop\Tests\Fixtures\AuthenticationUser;
use Laraloop\Tests\Fixtures\CustomAccountPanel;

class AccountLocaleTest extends AccountTestCase
{
    public function test_disabled_language_never_reads_locale_or_requires_a_column(): void
    {
        $record = $this->member();
        $user = new class extends AuthenticationUser
        {
            public function getAttribute($key)
            {
                if ($key === 'locale') {
                    throw new \LogicException('Locale must not be read.');
                }

                return parent::getAttribute($key);
            }
        };
        $user->setRawAttributes($record->getAttributes(), true);
        $user->exists = true;
        $this->assertFalse(Schema::hasColumn('users', 'locale'));
        $this->actingAs($user, 'panel')->page('/personal/account/profile')->assertOk()->assertJsonCount(2, 'props.accountNavigation');
        $this->patch('/personal/account/language', ['locale' => 'it'])->assertNotFound();
    }

    private function enableLanguage(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->string('locale')->nullable());
        CustomAccountPanel::$definition = new class extends Account
        {
            public function locales(): array
            {
                return ['en' => 'English', 'it' => 'Italiano'];
            }
        };
    }

    public function test_preference_fallback_and_select_do_not_rewrite_user_during_reads(): void
    {
        $this->enableLanguage();
        $user = $this->member();
        $this->actingAs($user, 'web')->page('/personal-custom/account/language')->assertJsonPath('props.accountForm.form.values.locale', 'en');
        $this->assertNull($user->fresh()->locale);
        $user->forceFill(['locale' => 'fr'])->save();
        $this->page('/personal-custom/account/language')->assertJsonPath('props.localization.locale', 'en')->assertJsonPath('props.accountForm.form.values.locale', 'en');
        $this->page('/personal-custom/account/language', ['X-Locale' => 'de'])->assertJsonPath('props.localization.locale', 'de')->assertJsonPath('props.accountForm.form.values.locale', null);
        $this->assertSame('fr', $user->fresh()->locale);
        $user->forceFill(['locale' => 'it'])->save();
        $this->page('/personal-custom/account/language')->assertJsonPath('props.localization.locale', 'it')->assertJsonPath('props.accountForm.form.values.locale', 'it');
        $this->actingAs($user, 'panel')->page('/personal/account/profile')->assertJsonPath('props.localization.locale', 'en')->assertJsonCount(2, 'props.accountNavigation');
    }

    public function test_language_save_changes_only_locale_and_applies_to_pages_json_and_feedback(): void
    {
        $this->enableLanguage();
        $user = $this->member();
        $other = AuthenticationUser::create(['email' => 'other@example.test', 'password' => $user->password, 'locale' => 'en']);
        $this->actingAs($other, 'panel')->actingAs($user, 'web');
        $this->from('/personal-custom/account')->patch('/personal-custom/account/language', ['locale' => 'fr'])->assertSessionHasErrors(['locale'], errorBag: 'laraloopAccount');
        $this->assertNull($user->fresh()->locale);
        $this->patch('/personal-custom/account/language', ['locale' => 'it', 'name' => 'Do not save', 'user_id' => $other->id])->assertRedirect('/personal-custom/account/language');
        $this->assertSame('it', $user->fresh()->locale);
        $this->assertSame('Editor', $user->fresh()->name);
        $this->assertSame('en', $other->fresh()->locale);
        $this->page('/personal-custom/account/profile')->assertJsonPath('flash.laraloop.toast.message', 'Lingua salvata')->assertJsonPath('props.accountForm.form.schema.0.label', 'Nome');
        $this->page('/personal-custom/posts')->assertJsonPath('props.resource.label', 'Articoli');
        $this->getJson('/personal-custom/posts/create')->assertOk()->assertJsonPath('title', 'Crea');
        $this->assertSame('en', app()->getLocale());
        $this->assertSame('web', Auth::getDefaultDriver());
    }

    public function test_invalid_language_definitions_fail_and_restore_context(): void
    {
        foreach (['missing-field', 'disabled-with-form'] as $case) {
            AccountPanel::$definition = new class extends Account
            {
                public string $case;

                public function locales(): array
                {
                    return $this->case === 'disabled-with-form' ? [] : ['en' => 'English'];
                }

                public function forms(FormContext $context): array
                {
                    return [LanguageForm::make()->form(Form::make()->schema([Text::make('company')]))];
                }
            };
            AccountPanel::$definition->case = $case;
            $user = AuthenticationUser::first() ?? $this->member();
            $this->actingAs($user, 'panel');
            Auth::shouldUse('web');
            app()->setLocale('fr');
            $this->get('/personal/account')->assertServerError();
            $this->assertSame('web', Auth::getDefaultDriver());
            $this->assertSame('fr', app()->getLocale());
        }
    }

    public function test_language_command_enforces_offered_codes_beyond_custom_schema_and_save_result(): void
    {
        $this->enableLanguage();
        CustomAccountPanel::$definition = new class extends Account
        {
            public function locales(): array
            {
                return ['en' => 'English', 'it' => 'Italiano'];
            }

            public function forms(FormContext $context): array
            {
                return [LanguageForm::make()->form(Form::make()->schema([Text::make('locale'), Text::make('company')]))];
            }
        };
        $user = $this->member();
        $this->actingAs($user, 'web')->patch('/personal-custom/account/language', ['locale' => 'fr'])->assertSessionHasErrors(['locale'], errorBag: 'laraloopAccount');
        AuthenticationUser::$rejectSave = true;
        $this->patch('/personal-custom/account/language', ['locale' => 'it'])->assertServerError();
        $this->assertNull($user->fresh()->locale);
        $this->assertEmpty(Inertia::getFlashed());
        $this->assertSame('en', app()->getLocale());
    }
}
