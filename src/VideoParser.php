<?php

declare(strict_types=1);

namespace GumPHP\VideoParser;

use GumPHP\VideoParser\Contract\BaseParserInterface;
use GumPHP\VideoParser\Enum\VideoSource;
use GumPHP\VideoParser\Exception\ParseException;
use GumPHP\VideoParser\Exception\UnsupportedSourceException;
use GumPHP\VideoParser\Model\VideoInfo;
use GumPHP\VideoParser\Parser\AcFun;
use GumPHP\VideoParser\Parser\BiliBili;
use GumPHP\VideoParser\Parser\DouPai;
use GumPHP\VideoParser\Parser\DouYin;
use GumPHP\VideoParser\Parser\HaoKan;
use GumPHP\VideoParser\Parser\HuYa;
use GumPHP\VideoParser\Parser\KuaiShou;
use GumPHP\VideoParser\Parser\LiShiPin;
use GumPHP\VideoParser\Parser\LvZhou;
use GumPHP\VideoParser\Parser\MeiPai;
use GumPHP\VideoParser\Parser\PiPiGaoXiao;
use GumPHP\VideoParser\Parser\PiPiXia;
use GumPHP\VideoParser\Parser\QuanMin;
use GumPHP\VideoParser\Parser\QuanMinKGe;
use GumPHP\VideoParser\Parser\RedBook;
use GumPHP\VideoParser\Parser\SixRoom;
use GumPHP\VideoParser\Parser\WeiBo;
use GumPHP\VideoParser\Parser\WeiShi;
use GumPHP\VideoParser\Parser\XiGua;
use GumPHP\VideoParser\Parser\XinPianChang;
use GumPHP\VideoParser\Parser\ZuiYou;

class VideoParser
{
    /**
     * Video source to parser class mapping
     */
    private const PARSER_MAPPING = [
        VideoSource::ACFUN->value => AcFun::class,
        VideoSource::DOUPAI->value => DouPai::class,
        VideoSource::DOUYIN->value => DouYin::class,
        VideoSource::HAOKAN->value => HaoKan::class,
        VideoSource::BILIBILI->value => BiliBili::class,
        VideoSource::HUYA->value => HuYa::class,
        VideoSource::KUAIHOU->value => KuaiShou::class,
        VideoSource::LISHIPIN->value => LiShiPin::class,
        VideoSource::LVZHOU->value => LvZhou::class,
        VideoSource::MEIPAI->value => MeiPai::class,
        VideoSource::PIPIGAOXIAO->value => PiPiGaoXiao::class,
        VideoSource::PIPIXIA->value => PiPiXia::class,
        VideoSource::QUANMIN->value => QuanMin::class,
        VideoSource::QUANMINKGE->value => QuanMinKge::class,
        VideoSource::SIXROOM->value => SixRoom::class,
        VideoSource::WEIBO->value => WeiBo::class,
        VideoSource::WEISHI->value => WeiShi::class,
        VideoSource::XIGUA->value => XiGua::class,
        VideoSource::XINPIANCHANG->value => XinPianChang::class,
        VideoSource::ZUIYOU->value => ZuiYou::class,
        VideoSource::REDBOOK->value => RedBook::class,
    ];

    /**
     * Parse video information from share URL
     *
     * @param string $shareUrl Video share URL
     * @return VideoInfo
     * @throws UnsupportedSourceException
     * @throws ParseException
     */
    public function parseShareUrl(string $shareUrl): VideoInfo
    {
        $source = $this->detectVideoSource($shareUrl);

        if (!$source) {
            throw new UnsupportedSourceException("Share URL [{$shareUrl}] does not have source config");
        }

        $parser = $this->getParser($source);
        return $parser->parseShareUrl($shareUrl);
    }

    /**
     * Parse video information from video ID and source
     *
     * @param VideoSource $source Video source
     * @param string $videoId Video ID
     * @return VideoInfo
     * @throws UnsupportedSourceException
     * @throws ParseException
     */
    public function parseVideoId(VideoSource $source, string $videoId): VideoInfo
    {
        if (empty($videoId)) {
            throw new \InvalidArgumentException("Video ID cannot be empty");
        }

        $parser = $this->getParser($source);
        return $parser->parseVideoId($videoId);
    }

    /**
     * Detect video source from URL
     *
     * @param string $url
     * @return VideoSource|null
     */
    public function detectVideoSource(string $url): ?VideoSource
    {
        $domainMapping = VideoSource::getDomainMapping();

        foreach ($domainMapping as $sourceValue => $domains) {
            foreach ($domains as $domain) {
                if (str_contains($url, $domain)) {
                    return VideoSource::from($sourceValue);
                }
            }
        }

        return null;
    }

    /**
     * Get parser instance for video source
     *
     * @param VideoSource $source
     * @return BaseParserInterface
     * @throws UnsupportedSourceException
     */
    private function getParser(VideoSource $source): BaseParserInterface
    {
        $parserClass = self::PARSER_MAPPING[$source->value] ?? null;

        if (!$parserClass) {
            throw new UnsupportedSourceException("Source {$source->value} has no video parser");
        }

        if (!class_exists($parserClass)) {
            throw new UnsupportedSourceException("Parser class {$parserClass} not found");
        }

        return new $parserClass();
    }

    /**
     * Get all supported video sources
     *
     * @return array<string, array<int, string>>
     */
    public function getSupportedSources(): array
    {
        return VideoSource::getDomainMapping();
    }

    /**
     * Check if a URL is supported
     *
     * @param string $url
     * @return bool
     */
    public function isUrlSupported(string $url): bool
    {
        return $this->detectVideoSource($url) !== null;
    }
}