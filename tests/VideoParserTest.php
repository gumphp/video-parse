<?php

declare(strict_types=1);

namespace GumPHP\VideoParser\Tests;

use GumPHP\VideoParser\Enum\VideoSource;
use GumPHP\VideoParser\Exception\UnsupportedSourceException;
use GumPHP\VideoParser\VideoParser;
use PHPUnit\Framework\TestCase;

class VideoParserTest extends TestCase
{
    private VideoParser $parser;

    protected function setUp(): void
    {
        $this->parser = new VideoParser();
    }

    public function testDetectVideoSource(): void
    {
        // Test Douyin URLs
        $this->assertEquals(VideoSource::DOUYIN, $this->parser->detectVideoSource('https://v.douyin.com/abc123'));
        $this->assertEquals(VideoSource::DOUYIN, $this->parser->detectVideoSource('https://www.douyin.com/video/abc123'));

        // Test Kuaishou URLs
        $this->assertEquals(VideoSource::KUAIHOU, $this->parser->detectVideoSource('https://v.kuaishou.com/abc123'));

        // Test Weibo URLs
        $this->assertEquals(VideoSource::WEIBO, $this->parser->detectVideoSource('https://weibo.com/tv/show/123'));

        // Test unsupported URLs
        $this->assertNull($this->parser->detectVideoSource('https://example.com/video'));
    }

    public function testIsUrlSupported(): void
    {
        $this->assertTrue($this->parser->isUrlSupported('https://v.douyin.com/abc123'));
        $this->assertTrue($this->parser->isUrlSupported('https://www.bilibili.com/video/BV123'));
        $this->assertFalse($this->parser->isUrlSupported('https://example.com/video'));
    }

    public function testGetSupportedSources(): void
    {
        $sources = $this->parser->getSupportedSources();

        $this->assertIsArray($sources);
        $this->assertArrayHasKey('douyin', $sources);
        $this->assertArrayHasKey('kuaishou', $sources);
        $this->assertArrayHasKey('bilibili', $sources);
        $this->assertContains('v.douyin.com', $sources['douyin']);
        $this->assertContains('www.bilibili.com', $sources['bilibili']);
    }

    public function testUnsupportedSourceThrowsException(): void
    {
        $this->expectException(UnsupportedSourceException::class);
        $this->parser->parseShareUrl('https://example.com/video');
    }

    public function testParseVideoIdWithEmptyId(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Video ID cannot be empty");
        $this->parser->parseVideoId(VideoSource::DOUYIN, '');
    }

    public function testVideoSourceEnum(): void
    {
        $this->assertEquals('douyin', VideoSource::DOUYIN->value);
        $this->assertEquals('kuaishou', VideoSource::KUAIHOU->value);
        $this->assertEquals('bilibili', VideoSource::BILIBILI->value);

        $mapping = VideoSource::getDomainMapping();
        $this->assertIsArray($mapping);
        $this->assertArrayHasKey('douyin', $mapping);
        $this->assertContains('v.douyin.com', $mapping['douyin']);
    }
}