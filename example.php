<?php

declare(strict_types=1);

require_once 'vendor/autoload.php';

use GumPHP\VideoParser\VideoParser;
use GumPHP\VideoParser\Enum\VideoSource;

$parser = new VideoParser();

// Example URLs for testing
$exampleUrls = [
    'Douyin' => 'https://v.douyin.com/abc123',
    'Kuaishou' => 'https://v.kuaishou.com/xyz789',
    'Bilibili' => 'https://www.bilibili.com/video/BV1234567890',
    'Weibo' => 'https://weibo.com/tv/show/123456',
];

echo "=== GumPHP Video Parser Demo ===\n\n";

// Test URL detection
echo "1. Testing URL source detection:\n";
foreach ($exampleUrls as $platform => $url) {
    $source = $parser->detectVideoSource($url);
    $supported = $parser->isUrlSupported($url);

    echo "  {$platform}: {$url}\n";
    echo "    Detected source: " . ($source ? $source->value : 'None') . "\n";
    echo "    Supported: " . ($supported ? 'Yes' : 'No') . "\n\n";
}

// Test getting supported sources
echo "2. Supported video sources:\n";
$sources = $parser->getSupportedSources();
foreach ($sources as $source => $domains) {
    echo "  {$source}: " . implode(', ', $domains) . "\n";
}
echo "\n";

// Test parsing by video ID (safe test - doesn't require network)
echo "3. Testing error handling with invalid video ID:\n";
try {
    $videoInfo = $parser->parseVideoId(VideoSource::DOUYIN, '');
    echo "   This should not print\n";
} catch (\InvalidArgumentException $e) {
    echo "   ✓ Caught expected error: " . $e->getMessage() . "\n";
}

echo "\n";

// Test unsupported URL
echo "4. Testing unsupported URL handling:\n";
try {
    $videoInfo = $parser->parseShareUrl('https://example.com/video');
    echo "   This should not print\n";
} catch (\GumPHP\VideoParser\Exception\UnsupportedSourceException $e) {
    echo "   ✓ Caught expected error: " . $e->getMessage() . "\n";
}

echo "\n";

// Note: Actual parsing would require real URLs and internet connectivity
echo "5. To parse actual video information, use:\n";
echo "   \$videoInfo = \$parser->parseShareUrl('https://v.douyin.com/real-url');\n";
echo "   echo 'Video URL: ' . \$videoInfo->getVideoUrl() . \"\\n\";\n";
echo "   echo 'Title: ' . \$videoInfo->getTitle() . \"\\n\";\n";
echo "   echo 'Author: ' . \$videoInfo->getAuthor()->getName() . \"\\n\";\n\n";

echo "Demo completed successfully!\n";