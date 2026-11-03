<?php

declare(strict_types=1);

namespace Laraloop\Accounts;

use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Laraloop\Forms\Data\FormData;
use Laraloop\Forms\Fields\Select;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use LogicException;

final class LanguageForm extends AccountForm
{
    protected const KEY = 'language';

    protected function defaultForm(FormContext $context, Account $account): Form
    {
        return Form::make()->schema([
            Select::make('locale')->label(__('laraloop::messages.account_language'))->options($account->locales())->rules(['required']),
        ]);
    }

    public function assertComplete(FormContext $context, Account $account): void
    {
        parent::assertComplete($context, $account);
        if ($account->locales() === [] || ! in_array('locale', array_map(fn ($field) => $field->name, $this->getForm($context, $account)->fields($context)), true)) {
            throw new InvalidArgumentException('LanguageForm requires offered locales and a locale Field.');
        }
    }

    public function data(FormContext $context, Account $account): FormData
    {
        $data = parent::data($context, $account);
        $locales = $account->locales();
        $user = $context->record ?? throw new LogicException('Account requires a record.');
        $panel = $context->panel ?? throw new LogicException('Account requires a Panel.');
        $preferred = $user->getAttribute('locale');
        $data->values['locale'] = is_string($preferred) && array_key_exists($preferred, $locales)
            ? $preferred : (array_key_exists($panel->locale(), $locales) ? $panel->locale() : null);

        return $data;
    }

    public function validate(FormContext $context, Account $account): array
    {
        $request = $context->request ?? throw new LogicException('Account validation requires a request.');
        $input = $request->validate(['locale' => ['required', 'string', Rule::in(array_keys($account->locales()))]], [], ['locale' => __('laraloop::messages.account_language')]);
        parent::validate($context, $account);

        return $input;
    }

    public function save(FormContext $context, Account $account, array $data): bool
    {
        $user = $context->record ?? throw new LogicException('Account requires a record.');
        $user->setAttribute('locale', $data['locale']);
        if (! $user->save()) {
            return false;
        }
        app()->setLocale($data['locale']);

        return true;
    }
}
