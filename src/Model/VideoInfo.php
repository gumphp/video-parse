<?php

declare(strict_types=1);

namespace GumPHP\VideoParser\Model;

class VideoInfo
{
    /** @var ImgInfo[] */
    private array $images = [];

    public function __construct(
        private string $videoUrl,
        private string $coverUrl,
        private string $title = '',
        private string $musicUrl = '',
        private ?VideoAuthor $author = null
    ) {
        $this->author = $author ?? new VideoAuthor();
    }

    public function getVideoUrl(): string
    {
        return $this->videoUrl;
    }

    public function setVideoUrl(string $videoUrl): self
    {
        $this->videoUrl = $videoUrl;
        return $this;
    }

    public function getCoverUrl(): string
    {
        return $this->coverUrl;
    }

    public function setCoverUrl(string $coverUrl): self
    {
        $this->coverUrl = $coverUrl;
        return $this;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): self
    {
        $this->title = $title;
        return $this;
    }

    public function getMusicUrl(): string
    {
        return $this->musicUrl;
    }

    public function setMusicUrl(string $musicUrl): self
    {
        $this->musicUrl = $musicUrl;
        return $this;
    }

    /**
     * @return ImgInfo[]
     */
    public function getImages(): array
    {
        return $this->images;
    }

    /**
     * @param ImgInfo[] $images
     */
    public function setImages(array $images): self
    {
        $this->images = $images;
        return $this;
    }

    public function addImage(ImgInfo $image): self
    {
        $this->images[] = $image;
        return $this;
    }

    public function getAuthor(): VideoAuthor
    {
        return $this->author;
    }

    public function setAuthor(VideoAuthor $author): self
    {
        $this->author = $author;
        return $this;
    }

    /**
     * Convert to array for JSON serialization
     */
    public function toArray(): array
    {
        return [
            'video_url' => $this->videoUrl,
            'cover_url' => $this->coverUrl,
            'title' => $this->title,
            'music_url' => $this->musicUrl,
            'images' => array_map(fn($img) => $img->toArray(), $this->images),
            'author' => $this->author->toArray(),
        ];
    }
}