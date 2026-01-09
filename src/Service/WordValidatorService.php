<?php


namespace App\Service;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class WordValidatorService
{
    
    private HttpClientInterface $http;
    private CacheInterface $cache;

    public function __construct(HttpClientInterface $http, CacheInterface $cache)
    {
        $this->http = $http;
        $this->cache = $cache;
    }

    public function isValidEnglishWord(string $word): bool
    {
        $word = strtoupper(trim($word));

        if (strlen($word) < 3) {
            return false;
        }

        $key = 'dictapi_' . md5($word);


        try {
            $exists = $this->cache->get($key, function (ItemInterface $item) use ($word) {
                $item->expiresAfter(86400);

                $url = 'https://api.dictionaryapi.dev/api/v2/entries/en/' . rawurlencode(strtolower($word));

                try {
                    $response = $this->http->request('GET', $url, ['timeout' => 5.0]);
                    $status = $response->getStatusCode();

                    if ($status === 200) {
                        return true;
                    }

                    if ($status === 404) {
                        $item->expiresAfter(3600);
                        return false;
                    }

                    $item->expiresAfter(600);
                    return false;
                } catch (\Throwable $e) {
                    $item->expiresAfter(300);
                    return false;
                }
            });
        } catch (\Throwable $e) {
            $exists = false;
        }

        return (bool) $exists;
    }

    public function canFormWord(string $word, string $availableLetters): bool
    {
        $word = strtoupper(trim($word));
        $availableLetters = strtoupper($availableLetters);

        $available = str_split($availableLetters);

        foreach (str_split($word) as $letter) {
            $key = array_search($letter, $available);

            if ($key === false) {
                return false;
            }

            unset($available[$key]);
        }

        return true;
    }

    public function validateWord(string $word, string $availableLetters): array
    {
        $word = strtoupper(trim($word));

        if (strlen($word) < 3) {
            return [
                'valid' => false,
                'message' => 'Word must be at least 3 letters long'
            ];
        }

        if (!$this->isValidEnglishWord($word)) {
            return [
                'valid' => false,
                'message' => 'Not a valid English word'
            ];
        }

        if (!$this->canFormWord($word, $availableLetters)) {
            return [
                'valid' => false,
                'message' => 'Cannot form this word from available letters'
            ];
        }

        return [
            'valid' => true,
            'message' => 'Valid word!'
        ];
    }

    public function removeUsedLetters(string $word, string $availableLetters): string
    {
        $word = strtoupper($word);
        $availableLetters = strtoupper($availableLetters);

        $available = str_split($availableLetters);

        foreach (str_split($word) as $letter) {
            $key = array_search($letter, $available);
            if ($key !== false) {
                unset($available[$key]);
            }
        }

        return implode('', $available);
    }

    public function getValidWords(): array
    {
        // No local dictionary available; return empty list.
        return [];
    }

    public function getWordCount(): int
    {
        return 0;
    }
}
