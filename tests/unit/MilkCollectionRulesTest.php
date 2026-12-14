<?php

declare(strict_types=1);

use App\Services\MilkCollectionService as S;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class MilkCollectionRulesTest extends CIUnitTestCase
{
    private function rules(array $custom = []): array
    {
        return S::mergeRules($custom);
    }

    public function testGoodMilkPasses(): void
    {
        $r = S::evaluate($this->rules(), ['fat_percent' => 4.1, 'snf_percent' => 8.6, 'acidity' => 0.14, 'adulteration_status' => 'negative']);
        $this->assertSame('pass', $r['result']);
        $this->assertSame([], $r['failures']);
    }

    public function testEachRuleCanFail(): void
    {
        $r = S::evaluate($this->rules(['max_temperature_c' => 8]), [
            'fat_percent' => 3.0, 'snf_percent' => 8.0, 'temperature_c' => 12, 'acidity' => 0.2, 'adulteration_status' => 'positive',
        ]);
        $this->assertSame('fail', $r['result']);
        $this->assertCount(5, $r['failures']);
    }

    public function testBoundaryValuesPass(): void
    {
        $r = S::evaluate($this->rules(), ['fat_percent' => 3.2, 'snf_percent' => 8.3, 'acidity' => 0.18, 'adulteration_status' => 'negative']);
        $this->assertSame('pass', $r['result']);
    }

    public function testUntestedAdulterationFails(): void
    {
        $this->assertSame('fail', S::evaluate($this->rules(), ['fat_percent' => 4, 'adulteration_status' => 'not_tested'])['result']);
    }

    public function testBlankSettingSwitchesCheckOff(): void
    {
        $rules = $this->rules(['min_fat_percent' => '', 'min_snf_percent' => null]);
        $this->assertNull($rules['min_fat_percent']);
        $this->assertSame('pass', S::evaluate($rules, ['fat_percent' => 1.0, 'snf_percent' => 2.0, 'adulteration_status' => 'negative'])['result']);
    }

    public function testTemperatureCheckIsOffByDefault(): void
    {
        $this->assertSame('pass', S::evaluate($this->rules(), ['fat_percent' => 4, 'temperature_c' => 36, 'adulteration_status' => 'negative'])['result']);
    }

    public function testCloseReconcilesWithinTolerance(): void
    {
        // allocated 100 L, measured 99 L (1%), accepted 98.6 + rejected 0.5 = 99.1 (0.1 off, tolerance 0.5)
        $this->assertSame([], S::closeProblems($this->rules(), 100000, 99000, 98600, 500, 'pass'));
    }

    public function testCloseBlocksWhenNotReconciled(): void
    {
        $problems = S::closeProblems($this->rules(), 100000, 99000, 90000, 0, 'pass');
        $this->assertCount(1, $problems);
    }

    public function testCloseBlocksLargeAllocationVariance(): void
    {
        // measured 95 L vs allocated 100 L = 5% > 3%
        $this->assertCount(1, S::closeProblems($this->rules(), 100000, 95000, 95000, 0, 'pass'));
    }

    public function testFailedTestMeansNothingAccepted(): void
    {
        $this->assertCount(1, S::closeProblems($this->rules(), 100000, 100000, 100000, 0, 'fail'));
        $this->assertSame([], S::closeProblems($this->rules(), 100000, 100000, 0, 100000, 'fail'));
    }

    public function testCloseNeedsItemsMeasurementAndTest(): void
    {
        $this->assertCount(3, S::closeProblems($this->rules(), 0, 0, 0, 0, null));
    }
}
