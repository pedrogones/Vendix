<?php

namespace Tests\Feature;

use Tests\TestCase;

class FilamentSidebarStateTest extends TestCase
{
    public function test_the_panel_repairs_sidebar_storage_before_filament_starts(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSeeInOrder([
                "localStorage.getItem('collapsedGroups')",
                "localStorage.setItem('collapsedGroups', '[]')",
                '/js/filament/filament/app.js',
            ], escape: false);
    }
}
