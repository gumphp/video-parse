<?php

declare(strict_types=1);

namespace GumPHP\VideoParser\Model;

class ImgInfo
{
    public function __construct(
        private string $url = '',
        private string $livePhotoUrl = ''
    ) {}

    public function getUrl(): string
    {
        return $this->url;
    }

    public function setUrl(string $url): self
    {
        $this->url = $url;
        return $this;
    }

    public function getLivePhotoUrl(): string
    {
        return $this->livePhotoUrl;
    }

    public function setLivePhotoUrl(string $livePhotoUrl): self
    {
        $this->livePhotoUrl = $livePhotoUrl;
        return $this;
    }

    /**
     * Convert to array for JSON serialization
     */
    public function toArray(): array
    {
        return [
            'url' => $this->url,
            'live_photo_url' => $this->livePhotoUrl,
        ];
    }
}