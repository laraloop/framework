<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laraloop\Accounts\Account;
use Laraloop\Accounts\AppearanceForm;
use Laraloop\Forms\FormContext;
use Laraloop\Notifications\Notification;
use Laraloop\Panels\Panel;
use Laraloop\Panels\PanelRegistry;
use LogicException;
use RuntimeException;

final class AccountController
{
    public function __construct(private readonly PanelRegistry $panels, private readonly PanelPageData $pages) {}

    /** @return array{Panel, Account, Model&Authenticatable, FormContext} */
    private function context(Request $request): array
    {
        $panel = $this->panels->get((string) $request->route('_laraloop_panel'));
        $account = $panel->account();
        abort_if($account === null, 404);
        $user = $request->user($panel->guard());
        if (! $user instanceof Model) {
            throw new LogicException('Account requires an authenticated Eloquent model.');
        }

        return [$panel, $account, $user, new FormContext('edit', record: $user, request: $request, panel: $panel)];
    }

    public function index(Request $request): RedirectResponse
    {
        [$panel, $account, , $context] = $this->context($request);
        $forms = $account->resolveForms($context);

        return redirect()->to($this->url($panel, array_key_first($forms)));
    }

    public function show(Request $request, string $form): Response
    {
        [$panel, $account, , $context] = $this->context($request);
        $forms = $account->resolveForms($context);
        $active = $forms[$form] ?? abort(404);

        return Inertia::render('Account', [
            ...$this->pages->forPanel($panel),
            'accountNavigation' => array_values(array_map(fn ($definition) => ['key' => $definition->key, 'label' => $definition->getLabel(), 'url' => $this->url($panel, $definition->key)], $forms)),
            'accountForm' => [
                'key' => $active->key, 'label' => $active->getLabel(), 'description' => $active->description(),
                'submitLabel' => $active->submitLabel(), 'clearOnFinish' => $active->clearOnFinish(),
                'form' => $active->data($context, $account)->toArray(),
                'submit' => $active instanceof AppearanceForm
                    ? ['method' => 'local', 'message' => $active->successMessage()]
                    : ['method' => 'patch', 'url' => route("laraloop.{$panel->key()}.account.update", ['form' => $active->key], absolute: false)],
            ],
        ]);
    }

    public function update(Request $request, string $form): RedirectResponse
    {
        [$panel, $account, , $context] = $this->context($request);
        $forms = $account->resolveForms($context);
        $active = $forms[$form] ?? abort(404);
        abort_if($active instanceof AppearanceForm, 405, '', ['Allow' => 'GET, HEAD']);
        try {
            $data = $active->validate($context, $account);
            if (! $active->save($context, $account, $data)) {
                throw new RuntimeException('Account could not be saved.');
            }
        } catch (ValidationException $exception) {
            throw $exception->errorBag('laraloopAccount')->redirectTo($this->url($panel, $form));
        }
        Notification::make($active->successMessage())->success()->toast();

        return redirect()->to($this->url($panel, $form));
    }

    private function url(Panel $panel, string $form): string
    {
        return route("laraloop.{$panel->key()}.account.show", ['form' => $form], absolute: false);
    }
}
