<?php

namespace Laraloop\Tests\Feature;

use Laraloop\Tests\TestCase;

class PanelNavigationTest extends TestCase
{
    public function test_panel_boundary_uses_native_version_reload_and_keeps_asset_versioning(): void
    {
        $this->actingAs($this->user());
        $this->record();
        $first = $this->page('/admin/posts')->assertOk()->json('version');
        $this->page('/admin/query', ['X-Inertia-Version' => $first])->assertOk()->assertJsonPath('version', $first);
        $this->page('/other/posts?per_page=10', ['X-Inertia-Version' => $first])
            ->assertStatus(409)->assertHeader('X-Inertia-Location', url('/other/posts?per_page=10'));
        $this->get('/other/posts')->assertOk()->assertViewIs('laraloop::app');
        $other = $this->page('/other/posts')->assertOk()->json('version');
        $this->assertNotSame($first, $other);
        $this->page('/admin/posts', ['X-Inertia-Version' => $other])->assertStatus(409);
        config(['app.asset_url' => 'https://assets.example.test/new-build']);
        $this->page('/admin/posts', ['X-Inertia-Version' => $first])->assertStatus(409);
        $this->assertNotSame($first, $this->page('/admin/posts')->json('version'));
        $this->actingAs($this->user(['panel' => false]));
        $this->page('/other/posts', ['X-Inertia-Version' => $first])->assertForbidden();
        $this->actingAs($this->user(['view_posts' => false]));
        $this->page('/other/posts')->assertForbidden();
        $this->get('/other/posts')->assertForbidden();
    }
}
