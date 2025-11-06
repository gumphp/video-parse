<?php

declare(strict_types=1);

namespace GumPHP\VideoParser\Exception;

use Exception;

class UnsupportedSourceException extends Exception
{
    // Don't override the message property as it conflicts with parent Exception
}