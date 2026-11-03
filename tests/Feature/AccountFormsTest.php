<?php

namespace Laraloop\Tests\Feature;

use Closure;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use InvalidArgumentException;
use Laraloop\Accounts\Account;
use Laraloop\Accounts\AccountForm;
use Laraloop\Accounts\LanguageForm;
use Laraloop\Accounts\PasswordForm;
use Laraloop\Accounts\ProfileForm;
use Laraloop\Forms\Fields\Password;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Tests\AccountTestCase;
use Laraloop\Tests\Fixtures\AccountPanel;
use Laraloop\Tests\Fixtures\AuthenticationUser;

class AccountFormsTest extends AccountTestCase
{
    private function collection(array $forms): void
    {
        AccountPanel::$definition = new class extends Account
        {
            public array $definitions;

            public function forms(FormContext $context): array
            {
                return $this->definitions;
            }
        };
        AccountPanel::$definition->definitions = $forms;
    }

    private function work(Closure $save): AccountForm
    {
        return AccountForm::make('work')->label('Work')->form(Form::make()->maxWidth(null)->schema([
            Text::make('company')->rules(['required', 'max:100']),
        ]))->saveUsing($save);
    }

    public function test_custom_form_reads_only_active_values_and_passes_only_validated_data(): void
    {
        $user = $this->member();
        $user->forceFill(['company' => 'Initial company'])->save();
        $received = [];
        $this->collection([$this->work(function (AuthenticationUser $current, array $data) use (&$received, $user): bool {
            $this->assertTrue($current->is($user));
            $this->assertSame('Initial company', $current->company);
            $received[] = $data;
            $current->company = $data['company'];

            return $current->save();
        }), ProfileForm::make()]);
        $this->actingAs($user, 'panel')->get('/personal/account')->assertRedirect('/personal/account/work');
        $page = $this->page('/personal/account/work')->assertOk()
            ->assertJsonPath('props.accountNavigation.0.key', 'work')->assertJsonPath('props.accountNavigation.1.key', 'profile')
            ->assertJsonCount(2, 'props.accountNavigation')->assertJsonPath('props.accountForm.key', 'work')
            ->assertJsonPath('props.accountForm.form.values', ['company' => 'Initial company'])
            ->assertJsonPath('props.accountForm.form.maxWidth', null)->assertJsonPath('props.accountForm.clearOnFinish', [])
            ->assertJsonPath('props.accountForm.submit', ['method' => 'patch', 'url' => '/personal/account/work'])
            ->assertJsonMissingPath('props.forms')->assertJsonMissingPath('props.accountForm.form.values.email');
        $this->assertStringNotContainsString($user->password, $page->getContent());
        $this->from('/wrong-return')->patch('/personal/account/work', ['company' => ''])->assertRedirect('/personal/account/work')
            ->assertSessionHasErrors(['company'], errorBag: 'laraloopAccount');
        $this->assertSame([], $received);
        $this->patch('/personal/account/work', ['company' => 'Saved company', 'name' => 'Ignored', 'user_id' => 999, 'guard' => 'web'])->assertRedirect('/personal/account/work');
        $this->assertSame([['company' => 'Saved company']], $received);
        $this->assertSame('Saved company', $user->fresh()->company);
        $this->assertSame('Editor', $user->fresh()->name);
        $this->page('/personal/account/work')->assertJsonPath('flash.laraloop.toast.message', 'Saved');
        foreach (['password', 'missing'] as $absent) {
            $this->get('/personal/account/'.$absent)->assertNotFound();
            $this->patch('/personal/account/'.$absent, ['company' => 'Forbidden'])->assertNotFound();
        }
    }

    public function test_custom_callback_owns_persistence_and_failure_has_no_success(): void
    {
        $user = $this->member();
        $this->actingAs($user, 'panel');
        $this->collection([$this->work(function (AuthenticationUser $current, array $data): bool {
            $this->assertNull($current->company);
            $current->company = $data['company'];

            return true;
        })]);
        $this->patch('/personal/account/work', ['company' => 'Never persisted'])->assertRedirect('/personal/account/work');
        $this->assertNull($user->fresh()->company);
    }

    public function test_failed_custom_save_has_no_success(): void
    {
        $user = $this->member();
        $this->actingAs($user, 'panel');
        $this->collection([$this->work(fn () => false)]);
        $this->patch('/personal/account/work', ['company' => 'Rejected'])->assertServerError();
        $this->assertNull($user->fresh()->company);
        $this->assertEmpty(Inertia::getFlashed());
    }

    public function test_callback_validation_returns_to_same_form_with_shared_bag(): void
    {
        $this->collection([$this->work(fn () => throw ValidationException::withMessages(['company' => 'Company unavailable.']))]);
        $user = $this->member();
        $this->actingAs($user, 'panel')->from('/personal/account/profile')->patch('/personal/account/work', ['company' => 'Taken'])
            ->assertRedirect('/personal/account/work')->assertSessionHasErrors(['company' => 'Company unavailable.'], errorBag: 'laraloopAccount');
        $this->assertNull($user->fresh()->company);
        $this->assertEmpty(Inertia::getFlashed());
    }

    public function test_password_command_schema_never_reads_additional_model_values(): void
    {
        $user = $this->member();
        $user->forceFill(['company' => 'Private company'])->save();
        $this->collection([PasswordForm::make()->form(Form::make()->schema([
            Password::make('password'),
            Text::make('company'),
        ]))]);
        $this->actingAs($user, 'panel')->page('/personal/account/password')->assertOk()
            ->assertJsonPath('props.accountForm.form.values', ['password' => '', 'company' => ''])
            ->assertJsonPath('props.accountForm.clearOnFinish', ['current_password', 'password', 'password_confirmation']);
    }

    public function test_invalid_collections_are_explicit_configuration_errors(): void
    {
        $context = new FormContext('edit', record: $this->member());
        $cases = [
            fn () => [],
            fn () => ['work' => $this->work(fn () => true)],
            fn () => [new \stdClass],
            fn () => [$this->work(fn () => true), $this->work(fn () => true)],
            fn () => [AccountForm::make('work')],
            fn () => [AccountForm::make('work')->label('Work')->saveUsing(fn () => true)],
            fn () => [AccountForm::make('work')->label('Work')->form(Form::make()->schema([]))],
            fn () => [AccountForm::make('Bad/key')],
            fn () => [AccountForm::make('work')->label(' ')],
            fn () => [ProfileForm::make()->saveUsing(fn () => true)],
            fn () => [PasswordForm::make()->saveUsing(fn () => true)],
            fn () => [LanguageForm::make()->saveUsing(fn () => true)],
        ];
        foreach ($cases as $case) {
            try {
                $this->collection($case());
                AccountPanel::$definition->resolveForms($context);
                $this->fail('Invalid definition was accepted.');
            } catch (InvalidArgumentException $exception) {
                $this->assertNotEmpty($exception->getMessage());
            }
        }
    }

    public function test_omitted_language_form_keeps_locale_preference_and_route_cache_resolves_current_collection(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->string('locale')->nullable());
        $user = $this->member();
        $user->forceFill(['locale' => 'it'])->save();
        // Compile ordinary routes before changing the request-time Account definition.
        app('router')->setCompiledRoutes(app('router')->getRoutes()->compile());
        AccountPanel::$definition = new class extends Account
        {
            public function forms(FormContext $context): array
            {
                return [PasswordForm::make(), ProfileForm::make()];
            }

            public function locales(): array
            {
                return ['en' => 'English', 'it' => 'Italiano'];
            }
        };
        $this->actingAs($user, 'panel')->get('/personal/account')->assertRedirect('/personal/account/password');
        $this->page('/personal/account/password')->assertOk()->assertJsonPath('props.localization.locale', 'it')
            ->assertJsonCount(2, 'props.accountNavigation')->assertJsonPath('props.accountForm.form.values', ['current_password' => '', 'password' => '', 'password_confirmation' => '']);
        $this->get('/personal/account/language')->assertNotFound();
        $this->patch('/personal/account/language', ['locale' => 'en'])->assertNotFound();
        $this->assertSame('it', $user->fresh()->locale);
        $this->patch('/personal/account/profile', ['name' => 'Cached routes', 'email' => $user->email])->assertRedirect('/personal/account/profile');
        $this->assertSame('Cached routes', $user->fresh()->name);
    }
}
