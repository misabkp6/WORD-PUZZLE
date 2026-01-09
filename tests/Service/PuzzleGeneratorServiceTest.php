<?php
namespace App\Tests\Service;

use App\Service\PuzzleGeneratorService;
use PHPUnit\Framework\TestCase;

class PuzzleGeneratorServiceTest extends TestCase
{
    private PuzzleGeneratorService $generator;

    protected function setUp(): void
    {
        $this->generator = new PuzzleGeneratorService();
    }

    public function testGeneratePuzzleWithLengthProducesRequestedLength()
    {
        $p = $this->generator->generatePuzzleWithLength(5);
        $this->assertIsString($p);
        $this->assertSame(5, strlen($p));

        $p2 = $this->generator->generatePuzzleWithLength(10);
        $this->assertIsString($p2);
        $this->assertSame(10, strlen($p2));
    }

    public function testCountLettersReturnsCorrectCounts()
    {
        $counts = $this->generator->countLetters('AABBC');
        $this->assertArrayHasKey('A', $counts);
        $this->assertSame(2, $counts['A']);
        $this->assertSame(2, $counts['B']);
        $this->assertSame(1, $counts['C']);
    }
}
