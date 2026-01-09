<?php
namespace App\Tests\Service;

use App\Service\WordValidatorService;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class WordValidatorCanFormTest extends TestCase
{
    private WordValidatorService $validator;

    protected function setUp(): void
    {
        // WordValidatorService requires HttpClientInterface and CacheInterface
        // For testing canFormWord we don't need them to do network calls,
        // so we provide simple mocks.
        $http = $this->createMock(HttpClientInterface::class);
        $cache = $this->createMock(CacheInterface::class);

        $this->validator = new WordValidatorService($http, $cache);
    }

    public function testCanFormWordTrue()
    {
        $this->assertTrue($this->validator->canFormWord('ART', 'AELRTXB'));
    }

    public function testCanFormWordFalse()
    {
        $this->assertFalse($this->validator->canFormWord('CAT', 'AELRTXB'));
    }
}
