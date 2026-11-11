<?php

namespace Laraloop\Tests\Feature;

use Laraloop\Panels\PanelRegistry;
use Laraloop\Tests\AccountTestCase;
use Laraloop\Tests\Fixtures\AuthenticationPanel;
use Laraloop\Tests\Fixtures\AuthenticationUser;
use Laraloop\Tests\Fixtures\CustomAccountPanel;
use Laraloop\Tests\Fixtures\TestPanel;

class PanelThemeTest extends AccountTestCase
{
    public function test_theme_defaults_to_neutral_and_can_be_selected_by_the_panel(): void
    {
        $this->assertSame('laraloop:neutral', TestPanel::make()->theme());
        $this->assertSame('laraloop:petrol', AuthenticationPanel::make()->theme());
        $custom = new class extends TestPanel
        {
            public function theme(): string
            {
                return 'app:ocean';
            }
        };
        $this->assertSame('app:ocean', $custom->theme());
    }

    public function test_panel_props_scope_the_local_key_to_the_authenticated_provider_and_user(): void
    {
        $editor = $this->member();
        $other = AuthenticationUser::create(['email' => 'other@example.test', 'password' => $editor->password]);
        $panels = app(PanelRegistry::class);
        $panels->get('tests:account')->themes = ['laraloop:sage' => 'Sage'];
        $panels->get('tests:custom-account')->themes = ['laraloop:sand' => 'Sand'];
        CustomAccountPanel::$definition = null;
        $this->page('/personal/login')->assertJsonMissingPath('props.panel.appearance')->assertJsonPath('props.panel.theme', 'laraloop:petrol');
        $this->actingAs($editor, 'panel')->actingAs($editor, 'web');
        $page = $this->page('/personal/account/appearance')->assertJsonPath('props.panel.theme', 'laraloop:petrol')
            ->assertJsonPath('props.panel.appearance.themes', ['laraloop:sage']);
        $key = $page->json('props.panel.appearance.userKey');
        $this->assertIsString($key);
        $this->assertNotSame('', $key);
        $this->page('/personal-custom/posts')->assertJsonPath('props.panel.appearance.themes', ['laraloop:sand'])
            ->assertJsonPath('props.panel.appearance.userKey', $key);
        $this->actingAs($other, 'web');
        $this->assertNotSame($key, $this->page('/personal-custom/posts')->assertOk()->json('props.panel.appearance.userKey'));
        $this->page('/personal/account/appearance')->assertJsonPath('props.panel.appearance.userKey', $key);
        config(['auth.guards.web.provider' => 'other-members', 'auth.providers.other-members' => config('auth.providers.users')]);
        $this->actingAs($editor, 'web');
        $this->assertNotSame($key, $this->page('/personal-custom/posts')->assertOk()->json('props.panel.appearance.userKey'));
    }

    public function test_fixed_panel_works_without_local_appearance_or_a_user_theme_column(): void
    {
        $this->actingAs($this->member(), 'panel')->page('/personal/account/profile')->assertOk()
            ->assertJsonPath('props.panel.theme', 'laraloop:petrol')->assertJsonPath('props.panel.appearance', null)
            ->assertJsonCount(2, 'props.accountNavigation');
        $this->get('/personal/account/appearance')->assertNotFound();
    }

    public function test_invalid_theme_maps_are_configuration_errors(): void
    {
        $panel = app(PanelRegistry::class)->get('tests:account');
        foreach ([['Oops'], ['@panel' => 'Reserved'], [' ' => 'Empty'], ['key' => ' '], ['key' => false], ['app:mint ' => 'A', 'app:mint' => 'B'], [' app:mint' => 'C'], ["app:mint\u{00A0}" => 'D']] as $map) {
            $panel->themes = $map;
            try {
                $panel->themeOptions();
                $this->fail('An invalid theme option was accepted.');
            } catch (\InvalidArgumentException $error) {
                $this->assertStringContainsString('theme key', $error->getMessage());
            }
        }
    }

    public function test_guest_and_protected_props_keep_the_server_theme_despite_client_parameters(): void
    {
        foreach (['/auth/login', '/auth/forgot-password', '/auth/reset-password/example-token'] as $url) {
            $this->page($url.'?theme=app:foreign&panel[theme]=laraloop:sand')
                ->assertOk()->assertJsonPath('props.panel.theme', 'laraloop:petrol');
        }
        $this->actingAs($this->user(), 'panel');
        foreach (['/auth/posts', '/auth/posts/create'] as $url) {
            $this->page($url.'?theme=app:foreign')->assertOk()
                ->assertJsonPath('props.panel.theme', 'laraloop:petrol');
        }
        $this->actingAs($this->user(), 'web');
        $this->page('/admin/posts?theme=laraloop:petrol')->assertOk()
            ->assertJsonPath('props.panel.theme', 'laraloop:neutral');
    }
}
