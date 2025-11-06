<?php

declare(strict_types=1);

namespace GumPHP\VideoParser\Parser;

use GumPHP\VideoParser\Exception\ParseException;
use GumPHP\VideoParser\Model\ImgInfo;
use GumPHP\VideoParser\Model\VideoAuthor;
use GumPHP\VideoParser\Model\VideoInfo;

class RedBook extends BaseParser
{
    public function parseShareUrl(string $shareUrl): VideoInfo
    {
        // Use Windows user agent for RedBook (like Python version)
        $headers = [
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36',
        ];

        try {
            $response = $this->httpGet($shareUrl, [
                'headers' => $headers,
            ]);

            // Extract JSON data using the same pattern as Python version
            $pattern = '/window\.__INITIAL_STATE__\s*=\s*(.*?)<\/script>/s';

            if (!preg_match($pattern, $response, $matches)) {
                throw new ParseException("parse video json info from html fail");
            }

            $jsonText = trim($matches[1]);

            // Try to fix common JSON issues
            $jsonText = str_replace(['undefined', '(', ')'], ['null', '', ''], $jsonText);

            $jsonData = json_decode($jsonText, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new ParseException("Invalid JSON: " . json_last_error_msg());
            }

            // Get note data
            $noteId = $jsonData['note']['currentNoteId'] ?? null;
            if (!$noteId || $noteId === 'undefined') {
                throw new ParseException("parse fail: note id in response is undefined");
            }

            $noteData = $jsonData['note']['noteDetailMap'][$noteId]['note'] ?? null;
            if (!$noteData) {
                throw new ParseException("Failed to extract note data from response");
            }

            return $this->buildVideoInfo($noteData);

        } catch (\Exception $e) {
            throw new ParseException("Failed to parse RedBook URL: " . $e->getMessage(), 0, $e);
        }
    }

    public function parseVideoId(string $videoId): VideoInfo
    {
        throw new ParseException("小红书暂不支持直接解析视频ID");
    }

    private function buildVideoInfo(array $data): VideoInfo
    {
        // Get video URL
        $videoUrl = '';
        $h264Data = $data['video']['media']['stream']['h264'] ?? [];
        if (!empty($h264Data) && isset($h264Data[0]['masterUrl'])) {
            $videoUrl = $h264Data[0]['masterUrl'];
        }

        // Get cover URL
        $coverUrl = '';
        if (!empty($data['imageList']) && isset($data['imageList'][0]['urlDefault'])) {
            $coverUrl = $data['imageList'][0]['urlDefault'];
        }

        // Get title
        $title = $data['title'] ?? '';

        // Get author information
        $author = new VideoAuthor(
            uid: $data['user']['userId'] ?? '',
            name: $data['user']['nickname'] ?? '',
            avatar: $data['user']['avatar'] ?? ''
        );

        // Get images (for image albums)
        $images = [];
        if (empty($videoUrl) && !empty($data['imageList'])) {
            foreach ($data['imageList'] as $imgItem) {
                $imgInfo = $this->processImageItem($imgItem);
                $images[] = $imgInfo;
            }
        }

        $videoInfo = new VideoInfo(
            videoUrl: $videoUrl,
            coverUrl: $coverUrl,
            title: $title,
            musicUrl: '',
            author: $author
        );
        return $videoInfo->setImages($images);
    }

    private function processImageItem(array $imgItem): ImgInfo
    {
        $urlDefault = $imgItem['urlDefault'] ?? '';
        $newUrl = $urlDefault;

        // Process image URL like Python version
        if ($urlDefault) {
            $imageId = $this->extractImageId($urlDefault);
            $spectrumStr = $this->extractSpectrumStr($urlDefault);

            if ($imageId) {
                $newUrl = "https://ci.xiaohongshu.com/notes_pre_post/" . $spectrumStr . $imageId . "?imageView2/format/jpg";

                // If original URL doesn't have notes_pre_post, use original
                if (strpos($urlDefault, 'notes_pre_post') === false) {
                    $newUrl = $urlDefault;
                }
            }
        }

        $imgInfo = new ImgInfo(url: $newUrl);

        // Handle Live Photo
        if (!empty($imgItem['livePhoto']) && !empty($imgItem['stream']['h264'])) {
            $h264Data = $imgItem['stream']['h264'];
            if (!empty($h264Data[0]['masterUrl'])) {
                $imgInfo->setLivePhotoUrl($h264Data[0]['masterUrl']);
            }
        }

        return $imgInfo;
    }

    private function extractImageId(string $url): string
    {
        // Extract image ID from URL like Python version
        $parts = explode('/', $url);
        $lastPart = end($parts);
        $idParts = explode('!', $lastPart);
        return $idParts[0] ?? '';
    }

    private function extractSpectrumStr(string $url): string
    {
        // Extract spectrum string like Python version
        return strpos($url, 'spectrum') !== false ? 'spectrum/' : '';
    }
}