<?php

declare(strict_types=1);

namespace GumPHP\VideoParser\Parser;

use GumPHP\VideoParser\Exception\ParseException;
use GumPHP\VideoParser\Model\VideoInfo;

class LiShiPin extends BaseParser
{
    public function parseShareUrl(string $shareUrl): VideoInfo
    {
        throw new ParseException("LiShiPin parser not implemented yet");
    }

    public function parseVideoId(string $videoId): VideoInfo
    {
        throw new ParseException("LiShiPin parser not implemented yet");
    }
}