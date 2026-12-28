<?php

namespace Tests\Feature;

use Tests\TestCase;

class MaterialRevisionPolicyTest extends TestCase
{
    public function test_material_revision_policy_exists(): void
    {
        $this->assertTrue(
            class_exists(\App\Policies\MaterialRevisionPolicy::class)
        );
    }
}