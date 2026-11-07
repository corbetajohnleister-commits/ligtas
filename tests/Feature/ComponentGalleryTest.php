<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class ComponentGalleryTest extends TestCase
{
    public function test_gallery_renders_each_role_shell_locally(): void
    {
        foreach (['resident', 'barangay_admin', 'municipal_admin'] as $role) {
            $this->get('/_ui/'.$role)
                ->assertOk()
                ->assertSee(__('ui.component_gallery'))
                ->assertSee(__('ui.'.$role));
        }
    }

    public function test_gallery_rejects_unknown_role(): void
    {
        $this->get('/_ui/unknown')->assertNotFound();
    }
}
