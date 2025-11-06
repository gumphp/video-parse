<?php

declare(strict_types=1);

require_once 'vendor/autoload.php';

use GumPHP\VideoParser\VideoParser;
use GumPHP\VideoParser\Exception\ParseException;
use GumPHP\VideoParser\Exception\UnsupportedSourceException;

echo "=== Real Usage Example (requires internet) ===\n\n";

$parser = new VideoParser();

// Replace these with real URLs to test
$testUrls = [
    'https://v.douyin.com/sv3C42lSEuE/',  // Douyin short URL
    'https://v.kuaishou.com/nq7L1HoI',
    'http://xhslink.com/o/AC8cUIPSG6x',
    'https://www.bilibili.com/video/BV1GJ411x7h7',  // Real Bilibili URL
];

foreach ($testUrls as $url) {
    echo "Testing URL: {$url}\n";

    try {
        // Check if URL is supported first
        if (!$parser->isUrlSupported($url)) {
            echo "  ❌ URL not supported\n\n";
            continue;
        }

        echo "  ✅ URL supported, attempting to parse...\n";

        // Parse the video information
        $videoInfo = $parser->parseShareUrl($url);

        echo "  📹 Video Information:\n";
        echo "    Title: " . $videoInfo->getTitle() . "\n";
        echo "    Video URL: " . $videoInfo->getVideoUrl() . "\n";
        echo "    Cover URL: " . $videoInfo->getCoverUrl() . "\n";
        echo "    Music URL: " . $videoInfo->getMusicUrl() . "\n";

        // Author information
        $author = $videoInfo->getAuthor();
        echo "    Author:\n";
        echo "      Name: " . $author->getName() . "\n";
        echo "      UID: " . $author->getUid() . "\n";
        echo "      Avatar: " . $author->getAvatar() . "\n";

        // Images (for image albums)
        $images = $videoInfo->getImages();
        if (!empty($images)) {
            echo "    Images (" . count($images) . "):\n";
            foreach ($images as $i => $image) {
                echo "      Image " . ($i + 1) . ": " . $image->getUrl() . "\n";
                if ($image->getLivePhotoUrl()) {
                    echo "        Live Photo: " . $image->getLivePhotoUrl() . "\n";
                }
            }
        }

        echo "  ✅ Parsing successful!\n\n";

    } catch (UnsupportedSourceException $e) {
        echo "  ❌ Unsupported platform: " . $e->getMessage() . "\n\n";
    } catch (ParseException $e) {
        echo "  ❌ Parsing failed: " . $e->getMessage() . "\n\n";
    } catch (\Exception $e) {
        echo "  ❌ Error: " . $e->getMessage() . "\n\n";
    }
}

echo "Real usage example completed.\n";
echo "Note: This script requires real URLs and internet connectivity.\n";