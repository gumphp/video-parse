<?php

declare(strict_types=1);

namespace GumPHP\VideoParser\Parser;

use GumPHP\VideoParser\Exception\ParseException;
use GumPHP\VideoParser\Model\VideoAuthor;
use GumPHP\VideoParser\Model\VideoInfo;

class BiliBili extends BaseParser
{
    public function parseShareUrl(string $shareUrl): VideoInfo
    {
        // Handle different Bilibili URL formats
        $parsedUrl = parse_url($shareUrl);
        $host = $parsedUrl['host'] ?? '';
        $path = $parsedUrl['path'] ?? '';

        $videoId = null;

        if ($host === 'b23.tv') {
            // Short URL, need to follow redirects
            $videoId = $this->parseShortUrl($shareUrl);
        } elseif (in_array($host, ['www.bilibili.com', 'm.bilibili.com'])) {
            // Direct URL
            if (preg_match('/video\/([Bb][Vv][a-zA-Z0-9]+)/', $path, $matches)) {
                $videoId = $matches[1];
            } elseif (preg_match('/medialist\/play\/(\d+)\/(\d+)/', $path, $matches)) {
                $videoId = $matches[2]; // Use the second ID for media list
            }
        }

        if (!$videoId) {
            throw new ParseException("Failed to extract Bilibili video ID from URL: {$shareUrl}");
        }

        return $this->parseVideoId($videoId);
    }

    public function parseVideoId(string $videoId): VideoInfo
    {
        try {
            // First: Get video information
            $viewApiUrl = "https://api.bilibili.com/x/web-interface/view?bvid={$videoId}";
            $viewResponse = $this->httpGet($viewApiUrl, [
                'headers' => $this->getDefaultHeaders(),
            ]);

            $viewData = json_decode($viewResponse, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new ParseException("Invalid JSON response from Bilibili view API");
            }

            if ($viewData['code'] !== 0 || empty($viewData['data']['pages'])) {
                throw new ParseException("无法获取该视频: " . ($viewData['message'] ?? '未知错误'));
            }

            $data = $viewData['data'];
            $firstPageCid = $data['pages'][0]['cid'];

            // Second: Get play URL
            $playApiUrl = "https://api.bilibili.com/x/player/playurl?" . http_build_query([
                'otype' => 'json',
                'fnver' => '0',
                'fnval' => '0',
                'qn' => '80',
                'bvid' => $videoId,
                'cid' => $firstPageCid,
                'platform' => 'html5',
            ]);

            $playResponse = $this->httpGet($playApiUrl, [
                'headers' => $this->getDefaultHeaders(),
            ]);

            $playData = json_decode($playResponse, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new ParseException("Invalid JSON response from Bilibili play API");
            }

            if ($playData['code'] !== 0) {
                throw new ParseException("B站API返回错误: " . ($playData['message'] ?? '未知错误') . " (code: {$playData['code']})");
            }

            // Extract video URL like Python version
            $videoUrl = '';
            $playDataResult = $playData['data'] ?? [];
            if (!empty($playDataResult['durl']) && isset($playDataResult['durl'][0]['url'])) {
                $videoUrl = $playDataResult['durl'][0]['url'];
            }

            if (empty($videoUrl)) {
                throw new ParseException("无法获取该视频播放链接");
            }

            return $this->buildVideoInfo($data, $videoUrl);

        } catch (\Exception $e) {
            throw new ParseException("Failed to parse Bilibili video: " . $e->getMessage(), 0, $e);
        }
    }

    private function parseShortUrl(string $shortUrl): ?string
    {
        try {
            $response = $this->httpClient->get($shortUrl, [
                'allow_redirects' => true,
                'headers' => $this->getDefaultHeaders(),
            ]);

            $finalUrl = (string) $response->getUri();

            if (preg_match('/video\/([Bb][Vv][a-zA-Z0-9]+)/', $finalUrl, $matches)) {
                return $matches[1];
            }

            return null;
        } catch (\Exception $e) {
            return null;
        }
    }

    private function buildVideoInfo(array $data, string $videoUrl): VideoInfo
    {
        $title = $data['title'] ?? '';
        $coverUrl = $data['pic'] ?? '';

        // Author information
        $owner = $data['owner'] ?? [];
        $author = new VideoAuthor(
            uid: (string) ($owner['mid'] ?? ''),
            name: $owner['name'] ?? '',
            avatar: $owner['face'] ?? ''
        );

        // Music/audio URL (optional)
        $musicUrl = '';
        if (isset($data['dash']['audio'][0]['baseUrl'])) {
            $musicUrl = $data['dash']['audio'][0]['baseUrl'];
        }

        return new VideoInfo(
            videoUrl: $videoUrl,
            coverUrl: $coverUrl,
            title: $title,
            musicUrl: $musicUrl,
            author: $author
        );
    }
}
