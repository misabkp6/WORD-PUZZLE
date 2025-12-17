<?php

// ============================================
// WORD VALIDATOR SERVICE
// ============================================
// This service checks if:
// 1. A word is valid English
// 2. A word can be formed from available letters

namespace App\Service;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class WordValidatorService
{
    // ============================================
    // PROPERTIES
    // ============================================

    // List of valid English words
    // In a real app, you'd use a dictionary API or file
    // For beginner simplicity, we're using a small list
    private array $validWords = [
        // 3-letter words
        'ACE', 'ACT', 'ALE', 'ART', 'AXE', 'BAD', 'BAT', 'BED', 'BIG', 'BOX',
        'CAR', 'CAT', 'COD', 'DOG', 'EAR', 'EAT', 'END', 'FAR', 'FAT', 'FOX',
        'HAT', 'HIT', 'HOT', 'LAD', 'LAT', 'LET', 'MAD', 'MAN', 'MAT', 'MEN',
        'NET', 'NOR', 'NOT', 'OAK', 'OAR', 'OLD', 'ONE', 'PAN', 'PAT', 'PEN',
        'RAT', 'RED', 'RUN', 'SAD', 'SAT', 'SEA', 'SET', 'SIT', 'SIX', 'TAN',
        'TAR', 'TEA', 'TEN', 'THE', 'TIN', 'TON', 'TOP', 'TWO', 'VAN', 'WAR',
        
        // 4-letter words
        'ABLE', 'AREA', 'BALE', 'BALL', 'BAND', 'BARE', 'BARN', 'BASE', 'BEAN', 'BEAR',
        'BEAT', 'BELT', 'BENT', 'BEST', 'BIRD', 'BLADE', 'BOAT', 'BONE', 'BORN', 'CARD',
        'CARE', 'CART', 'DONE', 'EARN', 'EAST', 'IDEA', 'LATE', 'LINE', 'MADE', 'MAIL',
        'NAIL', 'NAME', 'NEAR', 'NICE', 'NOTE', 'RAIN', 'REAL', 'SIDE', 'TAIL', 'TALE',
        'TEAR', 'TIDE', 'TIME', 'TONE', 'TRADE', 'TAIL', 'TRAIN',
        
        // 5-letter words
        'ALIEN', 'ALTER', 'BREAD', 'CRIED', 'DELTA', 'DREAM', 'LATER', 'LEARN', 'MEDIA',
        'METAL', 'NAILS', 'NOTES', 'STONE', 'STORE', 'TABLE', 'TEARS', 'TRADE', 'TRAIL',
        'TRIAL'
    ];

    // ============================================
    // PUBLIC METHODS
    // ============================================

    private HttpClientInterface $http;
    private CacheInterface $cache;

    public function __construct(HttpClientInterface $http, CacheInterface $cache)
    {
        $this->http = $http;
        $this->cache = $cache;
    }

    // Check if a word is valid English
    // Returns true if word exists in our local dictionary or the external API
    public function isValidEnglishWord(string $word): bool
    {
        // Normalize input
        $word = strtoupper(trim($word));

        // Word must be at least 3 letters
        if (strlen($word) < 3) {
            return false;
        }

        // Fast local check first
        if (in_array($word, $this->validWords, true)) {
            return true;
        }

        // Fallback: query free DictionaryAPI.dev (cached)
        $key = 'dictapi_' . md5($word);

        try {
            $exists = $this->cache->get($key, function (ItemInterface $item) use ($word) {
                // Positive results can be cached longer
                $item->expiresAfter(86400); // 1 day

                $url = 'https://api.dictionaryapi.dev/api/v2/entries/en/' . rawurlencode(strtolower($word));

                try {
                    $response = $this->http->request('GET', $url, ['timeout' => 5.0]);
                    $status = $response->getStatusCode();

                    if ($status === 200) {
                        return true;
                    }

                    if ($status === 404) {
                        // Not found: shorter cache
                        $item->expiresAfter(3600);
                        return false;
                    }

                    // Other responses: treat as negative but short cache
                    $item->expiresAfter(600);
                    return false;
                } catch (\Throwable $e) {
                    // Network error or API down — do not cache long; assume false
                    $item->expiresAfter(300);
                    return false;
                }
            });
        } catch (\Throwable $e) {
            // Cache layer failed for some reason — fallback to false
            $exists = false;
        }

        return (bool) $exists;
    }

    // Check if a word can be formed from available letters
    // Example: Can "CAT" be formed from "AELRTXB"? No (no C)
    // Example: Can "ART" be formed from "AELRTXB"? Yes!
    public function canFormWord(string $word, string $availableLetters): bool
    {
        // Convert both to uppercase
        $word = strtoupper(trim($word));
        $availableLetters = strtoupper($availableLetters);

        // Convert available letters to array
        $available = str_split($availableLetters);

        // Check each letter in the word
        foreach (str_split($word) as $letter) {
            // Find this letter in available array
            $key = array_search($letter, $available);

            // If letter not found, word cannot be formed
            if ($key === false) {
                return false;
            }

            // Remove used letter from available (can't use it twice)
            unset($available[$key]);
        }

        // All letters found! Word can be formed
        return true;
    }

    // Validate word completely
    // Checks both: valid English AND can be formed from letters
    // Returns array with result and message
    public function validateWord(string $word, string $availableLetters): array
    {
        // Trim and uppercase
        $word = strtoupper(trim($word));

        // Check 1: Is word at least 3 letters?
        if (strlen($word) < 3) {
            return [
                'valid' => false,
                'message' => 'Word must be at least 3 letters long'
            ];
        }

        // Check 2: Is it a valid English word?
        if (!$this->isValidEnglishWord($word)) {
            return [
                'valid' => false,
                'message' => 'Not a valid English word'
            ];
        }

        // Check 3: Can it be formed from available letters?
        if (!$this->canFormWord($word, $availableLetters)) {
            return [
                'valid' => false,
                'message' => 'Cannot form this word from available letters'
            ];
        }

        // All checks passed!
        return [
            'valid' => true,
            'message' => 'Valid word!'
        ];
    }

    // Remove used letters from available letters
    // Example: remove "CAT" from "CATDOG" = "DOG"
    public function removeUsedLetters(string $word, string $availableLetters): string
    {
        // Convert to uppercase
        $word = strtoupper($word);
        $availableLetters = strtoupper($availableLetters);

        // Convert available to array
        $available = str_split($availableLetters);

        // Remove each letter of the word
        foreach (str_split($word) as $letter) {
            $key = array_search($letter, $available);
            if ($key !== false) {
                unset($available[$key]);
            }
        }

        // Convert back to string
        return implode('', $available);
    }

    // Get the word dictionary (for admin/testing)
    public function getValidWords(): array
    {
        return $this->validWords;
    }

    // Get count of words in dictionary
    public function getWordCount(): int
    {
        return count($this->validWords);
    }
}
