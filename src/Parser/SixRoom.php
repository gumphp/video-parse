<?php

declare(strict_types=1);

namespace GumPHP\VideoParser\Parser;

use GumPHP\VideoParser\Exception\ParseException;
use GumPHP\VideoParser\Model\VideoInfo;

class SixRoom extends BaseParser
{
    public function parseShareUrl(string $shareUrl): VideoInfo
    {
        throw new ParseException("SixRoom parser not implemented yet");
    }

    public function parseVideoId(string $videoId): VideoInfo
    {
        throw new ParseException("SixRoom parser not implemented yet");
    }
}