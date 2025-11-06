<?php

declare(strict_types=1);

namespace GumPHP\VideoParser\Contract;

use GumPHP\VideoParser\Model\VideoInfo;

interface BaseParserInterface
{
    /**
     * Parse share URL to get video information
     *
     * @param string $shareUrl Video share URL
     * @return VideoInfo
     * @throws \Exception
     */
    public function parseShareUrl(string $shareUrl): VideoInfo;

    /**
     * Parse video ID to get video information
     *
     * @param string $videoId Video ID
     * @return VideoInfo
     * @throws \Exception
     */
    public function parseVideoId(string $videoId): VideoInfo;

    /**
     * Get default HTTP headers for requests
     *
     * @return array<string, string>
     */
    public function getDefaultHeaders(): array;
}