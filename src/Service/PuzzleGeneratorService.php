<?php

// ============================================
// PUZZLE GENERATOR SERVICE
// ============================================
// This service creates random puzzle letters
// It makes sure the letters can form at least one valid word

namespace App\Service;

class PuzzleGeneratorService
{
    // ============================================
    // PROPERTIES
    // ============================================

    // Common letter groups that form words
    // These are guaranteed to make valid English words
    private array $letterPatterns = [
        'AELRTXB',  // Can make: ART, ALE, AXE, BAT, RAT, EAT, etc.
        'BCDEHNO',  // Can make: BED, CODE, DONE, BONE, etc.
        'AEILNRT',  // Can make: LINE, NAIL, RAIN, TAIL, etc.
        'AERSTNO',  // Can make: STONE, NOTES, TEARS, etc.
        'ABEILRT',  // Can make: TABLE, TRIAL, LATER, etc.
        'ACDELRT',  // Can make: CART, CARD, TRADE, etc.
        'ADEIMRT',  // Can make: DREAM, TRADE, MEDIA, etc.
        'AEILMNT',  // Can make: MENTAL, NAIL, MALE, etc.
        'AELORST',  // Can make: STORE, TEARS, LATER, etc.
        'CDEINRS',  // Can make: CRIED, NICE, SIDE, etc.
    ];

    // ============================================
    // PUBLIC METHODS
    // ============================================

    // Generate a random puzzle
    // Returns a string of letters like "AELRTXB"
    public function generatePuzzle(): string
    {
        // Pick a random pattern from our list
        $randomIndex = array_rand($this->letterPatterns);
        $pattern = $this->letterPatterns[$randomIndex];

        // Shuffle the letters so they're in random order
        // "AELRTXB" might become "BXTRAEL"
        $letters = str_split($pattern);  // Convert to array
        shuffle($letters);                // Randomize order
        $shuffled = implode('', $letters); // Convert back to string

        // Return the shuffled letters
        return $shuffled;
    }

    // Generate a puzzle with specific length
    // $length = how many letters (default: 7)
    public function generatePuzzleWithLength(int $length = 7): string
    {
        // Get a base puzzle
        $puzzle = $this->generatePuzzle();

        // If puzzle is longer than needed, cut it down
        if (strlen($puzzle) > $length) {
            $puzzle = substr($puzzle, 0, $length);
        }

        // If puzzle is shorter than needed, add random vowels
        while (strlen($puzzle) < $length) {
            $vowels = ['A', 'E', 'I', 'O', 'U'];
            $randomVowel = $vowels[array_rand($vowels)];
            $puzzle .= $randomVowel;
        }

        return $puzzle;
    }

    // Get all available letter patterns (for testing/admin)
    public function getAvailablePatterns(): array
    {
        return $this->letterPatterns;
    }

    // Count how many of each letter is in the puzzle
    // Example: "AELRTXB" returns ['A'=>1, 'E'=>1, 'L'=>1, ...]
    public function countLetters(string $puzzle): array
    {
        // Convert string to array
        $letters = str_split(strtoupper($puzzle));

        // Count occurrences of each letter
        $counts = array_count_values($letters);

        return $counts;
    }
}
