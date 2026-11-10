<?php

namespace Laraloop\Tests\Feature;

use Laraloop\Tests\AuthenticationTestCase;
use Laraloop\Tests\Fixtures\AuthenticationPanel;
use Laraloop\Tests\Fixtures\TestPanel;

class PanelThemeTest extends AuthenticationTestCase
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
