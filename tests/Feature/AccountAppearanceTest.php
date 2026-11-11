<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Support\Facades\Schema;
use Laraloop\Accounts\Account;
use Laraloop\Accounts\AccountForm;
use Laraloop\Accounts\AppearanceForm;
use Laraloop\Accounts\ProfileForm;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Panels\PanelRegistry;
use Laraloop\Tests\AccountTestCase;
use Laraloop\Tests\Fixtures\AccountPanel;
use Laraloop\Tests\Fixtures\AuthenticationUser;

class AccountAppearanceTest extends AccountTestCase
{
    private AccountPanel $panel;

    private const URL = '/personal/account/appearance';

    protected function setUp(): void
    {
        parent::setUp();
        $this->panel = app(PanelRegistry::class)->get('tests:account');
        $this->panel->themes = ['laraloop:petrol' => 'Petrol', 'laraloop:sage' => 'Sage'];
    }

    public function test_appearance_exposes_local_choices_and_has_no_server_write_command(): void
    {
        $user = $this->member();
        $attributes = $user->fresh()->getAttributes();
        $this->actingAs($user, 'panel');
        $this->assertFalse(Schema::hasColumn('users', 'preferred_theme'));
        $this->page(self::URL)->assertOk()
            ->assertJsonPath('props.accountNavigation.2.key', 'appearance')
            ->assertJsonPath('props.accountForm.submit', ['method' => 'local', 'message' => 'Theme saved'])
            ->assertJsonPath('props.accountForm.form.values.theme', '@panel')
            ->assertJsonPath('props.accountForm.form.schema.0.props.options', [
                ['value' => '@panel', 'label' => 'Panel default'],
                ['value' => 'laraloop:petrol', 'label' => 'Petrol'],
                ['value' => 'laraloop:sage', 'label' => 'Sage'],
            ]);
        $this->patch(self::URL, ['theme' => 'laraloop:sage', 'name' => 'Ignored'])
            ->assertMethodNotAllowed()->assertHeader('Allow', 'GET, HEAD');
        $this->assertSame($attributes, $user->fresh()->getAttributes());
    }

    public function test_denied_omitted_and_custom_appearance_sections(): void
    {
        $editor = $this->member();
        $editor->panel = false;
        $this->actingAs($editor, 'panel')->get(self::URL)->assertForbidden();
        $this->patch(self::URL)->assertForbidden();
        unset($editor->panel);
        $this->forms([ProfileForm::make()]);
        $this->get(self::URL)->assertNotFound();
        $this->patch(self::URL)->assertNotFound();
        $this->page('/personal/account/profile')->assertJsonPath('props.panel.appearance.themes', array_keys($this->panel->themes));
        $this->forms([AccountForm::make('appearance')->label('Custom')
            ->form(Form::make()->schema([Text::make('company')->rules(['required'])]))
            ->saveUsing(fn (AuthenticationUser $user, array $data) => $user->update(['company' => $data['company']]))]);
        $this->page(self::URL)->assertOk()->assertJsonPath('props.accountForm.submit', ['method' => 'patch', 'url' => self::URL]);
        $this->patch(self::URL, ['company' => 'Example'])->assertRedirect(self::URL);
        $this->assertSame('Example', $editor->fresh()->company);
    }

    public function test_explicit_appearance_requires_an_offer_and_a_participating_field(): void
    {
        $this->actingAs($this->member(), 'panel');
        $this->forms([AppearanceForm::make()->form(Form::make()->schema([Text::make('theme')->onlyOnCreate()]))]);
        $this->get(self::URL)->assertServerError();
        $this->forms([AppearanceForm::make()]);
        $this->panel->themes = [];
        $this->get(self::URL)->assertServerError();
    }

    private function forms(array $forms): void
    {
        $account = new class extends Account
        {
            public array $definitions;

            public function forms(FormContext $context): array
            {
                return $this->definitions;
            }
        };
        $account->definitions = $forms;
        AccountPanel::$definition = $account;
    }
}
