<?php

declare(strict_types=1);

namespace GumPHP\VideoParser\Parser;

use GumPHP\VideoParser\Contract\BaseParserInterface;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RequestOptions;

abstract class BaseParser implements BaseParserInterface
{
    protected Client $httpClient;

    /**
     * List of iOS user agents to rotate through
     */
    private const IOS_USER_AGENTS = [
        'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1',
        'Mozilla/5.0 (iPhone; CPU iPhone OS 16_6 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/16.6 Mobile/15E148 Safari/604.1',
        'Mozilla/5.0 (iPhone; CPU iPhone OS 15_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/15.6 Mobile/15E148 Safari/604.1',
        'Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1',
    ];

    public function __construct()
    {
        $this->httpClient = new Client([
            RequestOptions::TIMEOUT => 30,
            RequestOptions::CONNECT_TIMEOUT => 10,
            RequestOptions::ALLOW_REDIRECTS => true,
            RequestOptions::HEADERS => $this->getDefaultHeaders(),
        ]);
    }

    /**
     * Get default HTTP headers with random iOS user agent
     *
     * @return array<string, string>
     */
    public function getDefaultHeaders(): array
    {
        return [
            'User-Agent' => $this->getRandomIOSUserAgent(),
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            'Accept-Language' => 'zh-CN,zh;q=0.9,en;q=0.8',
            'Accept-Encoding' => 'gzip, deflate, br',
            'Connection' => 'keep-alive',
        ];
    }

    /**
     * Get a random iOS user agent
     */
    protected function getRandomIOSUserAgent(): string
    {
        return self::IOS_USER_AGENTS[array_rand(self::IOS_USER_AGENTS)];
    }

    /**
     * Make HTTP GET request
     *
     * @param string $url
     * @param array<string, mixed> $options
     * @return string
     * @throws \Exception
     */
    protected function httpGet(string $url, array $options = []): string
    {
        try {
            $response = $this->httpClient->get($url, $options);
            return $response->getBody()->getContents();
        } catch (GuzzleException $e) {
            throw new \Exception("HTTP request failed: " . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Make HTTP POST request
     *
     * @param string $url
     * @param array<string, mixed> $options
     * @return string
     * @throws \Exception
     */
    protected function httpPost(string $url, array $options = []): string
    {
        try {
            $response = $this->httpClient->post($url, $options);
            return $response->getBody()->getContents();
        } catch (GuzzleException $e) {
            throw new \Exception("HTTP request failed: " . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Extract JSON data from HTML using regex
     *
     * @param string $html
     * @param string $pattern
     * @return array<string, mixed>
     * @throws \Exception
     */
    protected function extractJsonFromHtml(string $html, string $pattern): array
    {
        if (!preg_match($pattern, $html, $matches)) {
            throw new \Exception("Failed to extract JSON from HTML");
        }

        $jsonString = $matches[1] ?? '';
        if (empty($jsonString)) {
            throw new \Exception("Empty JSON string extracted");
        }

        $data = json_decode($jsonString, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception("Invalid JSON: " . json_last_error_msg());
        }

        return $data;
    }

    /**
     * Parse video ID from URL path
     *
     * @param string $url
     * @return string|null
     */
    protected function parseVideoIdFromPath(string $url): ?string
    {
        $parsedUrl = parse_url($url);
        $path = $parsedUrl['path'] ?? '';

        // Common patterns for video IDs
        $patterns = [
            '/\/video\/(\w+)/',
            '/\/share\/video\/(\w+)/',
            '/\/v\/(\w+)/',
            '/\/aweme\/v1\/aweme\/detail\/\?aweme_id=(\w+)/',
            '/note\/(\w+)/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $path, $matches)) {
                return $matches[1];
            }
        }

        return null;
    }
}