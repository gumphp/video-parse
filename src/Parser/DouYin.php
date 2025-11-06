<?php

declare(strict_types=1);

namespace GumPHP\VideoParser\Parser;

use GumPHP\VideoParser\Exception\ParseException;
use GumPHP\VideoParser\Model\ImgInfo;
use GumPHP\VideoParser\Model\VideoAuthor;
use GumPHP\VideoParser\Model\VideoInfo;

class DouYin extends BaseParser
{
    /**
     * Parse share URL to get video information
     *
     * @param string $shareUrl
     * @return VideoInfo
     * @throws ParseException
     */
    public function parseShareUrl(string $shareUrl): VideoInfo
    {
        $parsedUrl = parse_url($shareUrl);
        $host = $parsedUrl['host'] ?? '';

        if (in_array($host, ['www.iesdouyin.com', 'www.douyin.com'])) {
            // PC web version links
            $videoId = $this->parseVideoIdFromPath($shareUrl);
            if (!$videoId) {
                throw new ParseException("Failed to parse video ID from PC share URL");
            }
            $requestUrl = $this->getRequestUrlByVideoId($videoId);
        } elseif ($host === 'v.douyin.com') {
            // App share links
            $videoId = $this->parseAppShareUrl($shareUrl);
            if (!$videoId) {
                throw new ParseException("Failed to parse video ID from app share URL");
            }
            $requestUrl = $this->getRequestUrlByVideoId($videoId);
        } else {
            throw new ParseException("Douyin not support this host: {$host}");
        }

        $html = $this->httpGet($requestUrl, [
            'headers' => [
                'User-Agent' => $this->getRandomIOSUserAgent(),
            ]
        ]);

        // Check if it's image album content
        $isNote = $this->isNoteContent($html, $shareUrl);

        $jsonData = null;
        if ($isNote) {
            // For image albums, use specialized API
            $jsonData = $this->getSlidesInfo($videoId);
        }

        if (!$jsonData) {
            // 如果专用API失败或者不是图集，使用标准解析方式 (same as Python)
            $pattern = '/window\._ROUTER_DATA\s*=\s*(.*?)<\/script>/s';
            try {
                if (preg_match($pattern, $html, $matches)) {
                    $jsonText = trim($matches[1]);
                    $jsonData = json_decode($jsonText, true);
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        throw new \Exception("Invalid JSON: " . json_last_error_msg());
                    }
                    error_log("Douyin debug - Successfully extracted JSON from HTML");
                } else {
                    throw new \Exception("Pattern not found");
                }
            } catch (\Exception $e) {
                error_log("Douyin debug - Standard parsing failed: " . $e->getMessage());
                $jsonData = null;
            }

            if (!$jsonData) {
                throw new ParseException("parse video json info from html fail");
            }
        }

        // Process different data structures (same as Python)
        $data = null;
        if (isset($jsonData['aweme_details']) && is_array($jsonData['aweme_details']) && !empty($jsonData['aweme_details'])) {
            // 专用API返回的数据结构 (same as Python)
            $data = $jsonData['aweme_details'][0];
        } elseif (isset($jsonData['loaderData'])) {
            // 标准HTML解析返回的数据结构 (same as Python)
            $VIDEO_ID_PAGE_KEY = "video_(id)/page";
            $NOTE_ID_PAGE_KEY = "note_(id)/page";

            $originalVideoInfo = null;
            if (isset($jsonData['loaderData'][$VIDEO_ID_PAGE_KEY])) {
                $originalVideoInfo = $jsonData['loaderData'][$VIDEO_ID_PAGE_KEY]['videoInfoRes'] ?? null;
            } elseif (isset($jsonData['loaderData'][$NOTE_ID_PAGE_KEY])) {
                $originalVideoInfo = $jsonData['loaderData'][$NOTE_ID_PAGE_KEY]['videoInfoRes'] ?? null;
            } else {
                throw new ParseException("failed to parse Videos or Photo Gallery info from json");
            }

            // 如果没有视频信息，获取并抛出异常 (same as Python)
            if (empty($originalVideoInfo['item_list'])) {
                $errDetailMsg = 'failed to parse video info from HTML';
                if (!empty($originalVideoInfo['filter_list'])) {
                    $errDetailMsg = $originalVideoInfo['filter_list'][0]['detail_msg'] ?? $errDetailMsg;
                }
                throw new ParseException($errDetailMsg);
            }

            $data = $originalVideoInfo['item_list'][0];
        } else {
            throw new ParseException("Unknown data structure");
        }

        if (!$data) {
            throw new ParseException("Failed to extract data from response");
        }

        return $this->buildVideoInfo($data);
    }

    /**
     * Parse video ID to get video information
     *
     * @param string $videoId
     * @return VideoInfo
     * @throws ParseException
     */
    public function parseVideoId(string $videoId): VideoInfo
    {
        $requestUrl = $this->getRequestUrlByVideoId($videoId);
        $html = $this->httpGet($requestUrl);

        // Similar parsing logic as parseShareUrl
        $pattern = '/window\._ROUTER_DATA\s*=\s*(.*?)<\/script>/s';
        $jsonData = $this->extractJsonFromHtml($html, $pattern);

        // Process data structure (similar to above)
        if (!isset($jsonData['loaderData']['video_' . $videoId . '/page']['videoInfoRes']['item_list'][0])) {
            throw new ParseException("Failed to parse video info from ID");
        }

        $data = $jsonData['loaderData']['video_' . $videoId . '/page']['videoInfoRes']['item_list'][0];

        return $this->buildVideoInfo($data);
    }

    /**
     * Get request URL by video ID
     */
    private function getRequestUrlByVideoId(string $videoId): string
    {
        return "https://www.iesdouyin.com/share/video/{$videoId}/";
    }

    /**
     * Parse video ID from path (same as Python)
     */
    protected function parseVideoIdFromPath(string $urlPath): string
    {
        if (empty($urlPath)) {
            return "";
        }

        try {
            $parsedUrl = parse_url($urlPath);

            // 判断网页精选页面的视频 (same as Python)
            // https://www.douyin.com/jingxuan?modal_id=7555093909760789812
            if (isset($parsedUrl['query'])) {
                parse_str($parsedUrl['query'], $queryParams);
                if (isset($queryParams['modal_id'])) {
                    return $queryParams['modal_id'];
                }
            }

            // 判断其他页面的视频 (same as Python)
            // https://www.iesdouyin.com/share/video/7424432820954598707/?region=CN&mid=7424432976273869622&u_code=0
            // https://www.douyin.com/video/xxxxxx
            $path = trim($parsedUrl['path'] ?? '', '/');
            if ($path) {
                $pathParts = explode('/', $path);
                if (!empty($pathParts)) {
                    return end($pathParts);
                }
            }
        } catch (\Exception $e) {
            // pass
        }

        return "";
    }

    /**
     * Parse app share URL to extract video ID
     */
    private function parseAppShareUrl(string $shareUrl): ?string
    {
        try {
            // First, try to follow redirects to get the final URL
            $response = $this->httpClient->get($shareUrl, [
                'allow_redirects' => [
                    'max' => 5,
                    'track_redirects' => true
                ],
                'headers' => $this->getDefaultHeaders(),
            ]);

            // Get the final effective URL using effective Uri
            $effectiveUri = $response->getHeaderLine('X-Guzzle-Effective-URL');
            if (empty($effectiveUri)) {
                // If no effective URL header, we need to handle this differently
                $effectiveUri = $shareUrl; // Fallback to original URL
            }

            $redirectHistory = $response->getHeaderLine('X-Guzzle-Redirect-History');

            // Debug information
            error_log("Douyin debug - Final URL: {$effectiveUri}");
            error_log("Douyin debug - Redirect history: {$redirectHistory}");

            // Extract video ID from redirect history first (preferred)
            if (!empty($redirectHistory)) {
                $redirectUrls = explode(', ', $redirectHistory);
                foreach ($redirectUrls as $redirectUrl) {
                    $videoId = $this->parseVideoIdFromPath($redirectUrl);
                    if ($videoId && is_numeric($videoId)) {
                        error_log("Douyin debug - Found numeric video ID from redirect: {$videoId}");
                        return $videoId;
                    }
                }
            }

            // Extract video ID from the final URL
            $videoId = $this->parseVideoIdFromPath($effectiveUri);
            if ($videoId) {
                error_log("Douyin debug - Found video ID from final URL: {$videoId}");
                return $videoId;
            }

            // If still no ID, try to get from response body
            $html = $response->getBody()->getContents();
            error_log("Douyin debug - Response body length: " . strlen($html));

            // Try different patterns for video ID
            $patterns = [
                '/"video_id":"([^"]+)"/',
                '/"aweme_id":"([^"]+)"/',
                '/video_id=([^&\s]+)/',
                '/aweme_id=([^&\s]+)/',
                '/\/video\/(\d+)/',
                '/\/note\/(\d+)/',
                '/"id":"(\d+)"/',
                '/"share_video_id":"([^"]+)"/',
            ];

            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $html, $matches)) {
                    error_log("Douyin debug - Found video ID from pattern {$pattern}: {$matches[1]}");
                    return $matches[1];
                }
            }

            // As a fallback, try to extract from the original share URL pattern
            if (preg_match('/\/([a-zA-Z0-9]{8,})$/', $shareUrl, $matches)) {
                error_log("Douyin debug - Using fallback ID from share URL: {$matches[1]}");
                return $matches[1];
            }

            // Last resort: try using the short code as video ID directly
            if (preg_match('/v\.douyin\.com\/([a-zA-Z0-9]+)/', $shareUrl, $matches)) {
                error_log("Douyin debug - Using short code as video ID: {$matches[1]}");
                return $matches[1];
            }

            error_log("Douyin debug - Could not extract video ID");
            return null;

        } catch (\Exception $e) {
            error_log("Douyin debug - Exception: " . $e->getMessage());

            // As a fallback, try to extract from the original share URL pattern
            if (preg_match('/\/([a-zA-Z0-9]{8,})$/', $shareUrl, $matches)) {
                return $matches[1];
            }

            return null;
        }
    }

    /**
     * Check if content is image album
     */
    private function isNoteContent(string $htmlContent, string $shareUrl): bool
    {
        try {
            // 方法1: 检查canonical URL是否包含/note/ (same as Python)
            if (preg_match('/<link[^>]*rel=["\']canonical["\'][^>]*href=["\']([^"\']+)["\']/i', $htmlContent, $matches)) {
                $canonicalUrl = $matches[1];
                if (strpos($canonicalUrl, '/note/') !== false) {
                    return true;
                }
            }

            // 方法2: 检查URL路径是否包含note相关路径 (same as Python)
            $parsedUrl = parse_url($shareUrl);
            if (isset($parsedUrl['path']) && strpos($parsedUrl['path'], '/note/') !== false) {
                return true;
            }

            // 方法3: 检查HTML中是否有图集相关的标识 (same as Python)
            if (strpos($htmlContent, 'note_') !== false || strpos($htmlContent, '图文') !== false) {
                return true;
            }

            return false;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Get slides info for image albums
     */
    private function getVideoInfoFromApi(string $videoId): ?array
    {
        try {
            // First try the slides info API (same as Python version)
            $webId = "75" . $this->generateFixedLengthNumericId(15);
            $aBogus = $this->randSeq(64);

            $apiUrl = "https://www.iesdouyin.com/web/api/v2/aweme/slidesinfo/?" . http_build_query([
                'reflow_source' => 'reflow_page',
                'web_id' => $webId,
                'device_id' => $webId,
                'aweme_ids' => "[{$videoId}]",
                'request_source' => '200',
                'a_bogus' => $aBogus
            ]);

            $response = $this->httpGet($apiUrl, [
                'headers' => [
                    'User-Agent' => $this->getRandomIOSUserAgent(),
                ]
            ]);

            $data = json_decode($response, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                error_log("Douyin debug - API response: " . json_encode($data));
                if (isset($data['aweme_details']) && !empty($data['aweme_details'])) {
                    error_log("Douyin debug - Found aweme_details in API response");
                    return $data;
                } else {
                    error_log("Douyin debug - No aweme_details in API response");
                }
            } else {
                error_log("Douyin debug - API JSON decode error: " . json_last_error_msg());
            }

            // Try alternative API endpoint
            $apiUrl2 = "https://www.iesdouyin.com/web/api/v2/aweme/iteminfo/?item_ids={$videoId}";
            $response2 = $this->httpGet($apiUrl2, [
                'headers' => [
                    'Referer' => 'https://www.iesdouyin.com/',
                    'User-Agent' => $this->getRandomIOSUserAgent(),
                ]
            ]);

            error_log("Douyin debug - Alternative API raw response: " . substr($response2, 0, 500));
            $data2 = json_decode($response2, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                error_log("Douyin debug - Alternative API response: " . json_encode($data2));
                if (isset($data2['item_list']) && !empty($data2['item_list'])) {
                    error_log("Douyin debug - Found item_list in alternative API response");
                    return $data2;
                } else {
                    error_log("Douyin debug - No item_list in alternative API response");
                }
            } else {
                error_log("Douyin debug - Alternative API JSON decode error: " . json_last_error_msg());
            }

            return null;
        } catch (\Exception $e) {
            error_log("Douyin debug - getVideoInfoFromApi failed: " . $e->getMessage());
            return null;
        }
    }

    private function generateFixedLengthNumericId(int $length): string
    {
        $result = '';
        for ($i = 0; $i < $length; $i++) {
            $result .= random_int(0, 9);
        }
        return $result;
    }

    private function randSeq(int $length): string
    {
        $chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $result = '';
        for ($i = 0; $i < $length; $i++) {
            $result .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $result;
    }

    private function getSlidesInfo(string $videoId): ?array
    {
        try {
            $apiUrl = "https://www.douyin.com/aweme/v1/web/aweme/detail/?aweme_id={$videoId}";
            $response = $this->httpGet($apiUrl);
            return json_decode($response, true);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Get video redirect URL (same as Python)
     */
    private function getVideoRedirectUrl(string $videoUrl): string
    {
        try {
            $response = $this->httpClient->get($videoUrl, [
                'allow_redirects' => false,
                'headers' => $this->getDefaultHeaders(),
            ]);

            $location = $response->getHeaderLine('Location');
            // 返回重定向后的地址，如果没有重定向则返回原地址(抖音中的西瓜视频,重定向地址为空)
            return $location ?: $videoUrl;
        } catch (\Exception $e) {
            return $videoUrl;
        }
    }

    /**
     * Build VideoInfo object from extracted data
     */
    private function buildVideoInfo(array $data): VideoInfo
    {
        // Get video URL and remove watermark (same as Python)
        $videoUrl = '';
        if (isset($data['video']['play_addr']['url_list']) && is_array($data['video']['play_addr']['url_list']) && !empty($data['video']['play_addr']['url_list'])) {
            $videoUrl = str_replace('playwm', 'play', $data['video']['play_addr']['url_list'][0]);
        }

        // Get cover URL, prioritize non-webp format (same as Python)
        $coverUrl = '';
        if (isset($data['video']['cover']['url_list']) && is_array($data['video']['cover']['url_list'])) {
            $coverUrl = $this->getNoWebpUrl($data['video']['cover']['url_list']);
        }

        $title = $data['desc'] ?? '';

        // Handle images (same as Python)
        $images = [];
        if (isset($data['images']) && is_array($data['images'])) {
            foreach ($data['images'] as $img) {
                if (isset($img['url_list']) && is_array($img['url_list']) && !empty($img['url_list'])) {
                    $imageUrl = $this->getNoWebpUrl($img['url_list']);
                    if ($imageUrl) {
                        $livePhotoUrl = '';
                        if (isset($img['video']['play_addr']['url_list']) && is_array($img['video']['play_addr']['url_list']) && !empty($img['video']['play_addr']['url_list'])) {
                            $livePhotoUrl = $img['video']['play_addr']['url_list'][0];
                        }
                        $images[] = new ImgInfo(
                            url: $imageUrl,
                            livePhotoUrl: $livePhotoUrl
                        );
                    }
                }
            }
        }

        // 如果图集地址不为空时，因为没有视频，上面抖音返回的视频地址无法访问，置空处理 (same as Python)
        if (!empty($images)) {
            $videoUrl = '';
        }

        // 获取重定向后的mp4视频地址 (same as Python)
        $videoMp4Url = '';
        if (!empty($videoUrl)) {
            $videoMp4Url = $this->getVideoRedirectUrl($videoUrl);
        }

        $author = new VideoAuthor(
            uid: $data['author']['sec_uid'] ?? '',
            name: $data['author']['nickname'] ?? '',
            avatar: ($data['author']['avatar_thumb']['url_list'][0] ?? '') ?? ''
        );

        $videoInfo = new VideoInfo(
            videoUrl: $videoMp4Url,
            coverUrl: $coverUrl,
            title: $title,
            author: $author
        );

        // Add images if present
        foreach ($images as $image) {
            $videoInfo->addImage($image);
        }

        return $videoInfo;
    }

    /**
     * Get non-webp URL preferentially (same as Python)
     */
    private function getNoWebpUrl(array $urlList): string
    {
        if (empty($urlList)) {
            return '';
        }

        // 优先获取非 .webp 格式的图片 url (same as Python)
        foreach ($urlList as $url) {
            if ($url && !str_ends_with($url, '.webp')) {
                return $url;
            }
        }

        // 如果没找到，使用第一项 (same as Python)
        return $urlList[0] ?? '';
    }
}