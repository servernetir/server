<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class FrameworkNumericValidationTest extends TestCase
{
    public function test_extreme_exponents_are_rejected_without_expanding_numeric_input(): void
    {
        // A modest, deterministic fixture exercises the same exponent guard
        // without attempting resource exhaustion, even against the old version.
        $this->assertTrue(Validator::make(['amount' => '1e1001'], [
            'amount' => ['numeric', 'multiple_of:2'],
        ])->fails());

        $this->assertTrue(Validator::make(['tax' => '1e-1001', 'source' => '200'], [
            'tax' => ['numeric', 'lte:source'], 'source' => ['numeric'],
        ])->fails());
    }

    public function test_normal_tax_comparison_and_multiple_rules_keep_their_behavior(): void
    {
        foreach (['0', '20', '200'] as $amount) {
            $this->assertTrue(Validator::make(['tax' => $amount, 'source' => '200'], [
                'tax' => ['numeric', 'lte:source', 'multiple_of:2'], 'source' => ['numeric'],
            ])->passes());
        }
        $this->assertTrue(Validator::make(['tax' => '202', 'source' => '200'], [
            'tax' => ['numeric', 'lte:source'], 'source' => ['numeric'],
        ])->fails());
    }
}
