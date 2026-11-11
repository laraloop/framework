<?php

declare(strict_types=1);

namespace Laraloop\Accounts;

use InvalidArgumentException;
use Laraloop\Forms\FormContext;

class Account
{
    final public function __construct() {}

    public static function make(): static
    {
        return new static;
    }

    /**
     * Declare a nonempty ordered list of AccountForm definitions.
     *
     * @return array<array-key, mixed>
     */
    public function forms(FormContext $context): array
    {
        $forms = [ProfileForm::make(), PasswordForm::make()];
        if ($this->locales() !== []) {
            $forms[] = LanguageForm::make();
        }
        if (($context->panel?->themeOptions() ?? []) !== []) {
            $forms[] = AppearanceForm::make();
        }

        return $forms;
    }

    /** @return non-empty-array<string, AccountForm> */
    public function resolveForms(FormContext $context): array
    {
        $forms = $this->forms($context);
        if ($forms === [] || ! array_is_list($forms)) {
            throw new InvalidArgumentException('Account requires a nonempty ordered list of Forms.');
        }
        $resolved = [];
        foreach ($forms as $form) {
            if (! $form instanceof AccountForm || isset($resolved[$form->key])) {
                throw new InvalidArgumentException('Account requires unique AccountForm definitions.');
            }
            $form->assertComplete($context, $this);
            $resolved[$form->key] = $form;
        }

        return $resolved;
    }

    /** @return array<string, string> */
    public function locales(): array
    {
        return [];
    }
}
