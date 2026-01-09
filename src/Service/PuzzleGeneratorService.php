<?php

 
namespace App\Service;

class PuzzleGeneratorService
{
    
    private array $letterPatterns = [
        'AELRTXB',
        'BCDEHNO',
        'AEILNRT',
        'AERSTNO',
        'ABEILRT',
        'ACDELRT',
        'ADEIMRT',
        'AEILMNT',
        'AELORST',
        'CDEINRS',
    ];
    
    public function generatePuzzle(): string
    {
        $randomIndex = array_rand($this->letterPatterns);
        $pattern = $this->letterPatterns[$randomIndex];
        $letters = str_split($pattern);
        shuffle($letters);
        return implode('', $letters);
    }

    public function generatePuzzleWithLength(int $length = 7): string
    {
        $puzzle = $this->generatePuzzle();
        if (strlen($puzzle) > $length) {
            $puzzle = substr($puzzle, 0, $length);
        }
        while (strlen($puzzle) < $length) {
            $vowels = ['A', 'E', 'I', 'O', 'U'];
            $puzzle .= $vowels[array_rand($vowels)];
        }
        return $puzzle;
    }

    public function getAvailablePatterns(): array
    {
        return $this->letterPatterns;
    }

    public function countLetters(string $puzzle): array
    {
        $letters = str_split(strtoupper($puzzle));
        return array_count_values($letters);
    }
}
