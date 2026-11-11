<?php

declare(strict_types=1);

namespace Laraloop\Accounts;

use InvalidArgumentException;
use Laraloop\Forms\Data\FormData;
use Laraloop\Forms\Fields\Select;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Panels\Panel;

final class AppearanceForm extends AccountForm
{
    protected const KEY = 'appearance';

    /** @return array<string, string> */
    private function options(FormContext $context): array
    {
        $themes = $context->panel?->themeOptions();
        if (empty($themes)) {
            throw new InvalidArgumentException('AppearanceForm requires themes offered by the Panel.');
        }

        return [Panel::DEFAULT_THEME_OPTION => __('laraloop::messages.account_theme_default')] + $themes;
    }

    protected function defaultForm(FormContext $context, Account $account): Form
    {
        return Form::make()->schema([
            Select::make('theme')->label(__('laraloop::messages.account_theme'))->options($this->options($context)),
        ]);
    }

    public function assertComplete(FormContext $context, Account $account): void
    {
        parent::assertComplete($context, $account);
        $this->options($context);
        foreach ($this->getForm($context, $account)->fields($context) as $field) {
            if ($field->name === 'theme') {
                return;
            }
        }
        throw new InvalidArgumentException('AppearanceForm requires a participating theme Field.');
    }

    public function data(FormContext $context, Account $account): FormData
    {
        return $this->getForm($context, $account)->toData($context, ['theme' => Panel::DEFAULT_THEME_OPTION]);
    }
}
