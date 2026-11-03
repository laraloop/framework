<?php

namespace Laraloop\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Laraloop\Accounts\Account;
use Laraloop\Accounts\PasswordForm;
use Laraloop\Accounts\ProfileForm;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Tests\Fixtures\AccountPanel;
use Laraloop\Tests\Fixtures\AccountProvider;
use Laraloop\Tests\Fixtures\CustomAccountPanel;

abstract class AccountTestCase extends AuthenticationTestCase
{
    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), AccountProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        AccountPanel::$definition = Account::make();
        CustomAccountPanel::$definition = new class extends Account
        {
            public function forms(FormContext $context): array
            {
                return [ProfileForm::make()->form(Form::make()->schema([...ProfileForm::make()->getForm($context, $this)->fields($context), Text::make('company')->rules(['nullable', 'max:100'])])), PasswordForm::make()];
            }
        };
    }

    protected function setUp(): void
    {
        parent::setUp();
        Schema::table('users', function (Blueprint $table) {
            $table->string('name')->default('Editor');
            $table->string('company')->nullable();
            $table->timestamp('email_verified_at')->nullable();
        });
    }
}
