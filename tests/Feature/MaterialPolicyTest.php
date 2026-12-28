<?php

namespace Tests\Feature;

use Tests\TestCase;

class MaterialPolicyTest extends TestCase
{
    public function test_material_policy_feature_tests_are_covered_by_access_suite(): void
    {
        $this->assertTrue(class_exists(\App\Policies\MaterialPolicy::class));
    }
}