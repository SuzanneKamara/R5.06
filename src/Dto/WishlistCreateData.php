<?php

namespace App\Dto;

use App\Entity\Wishlist;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class WishlistCreateData
{
    /**
     * @param list<string> $tags
     * @param list<string> $whoCanBuy
     */
    public function __construct(
        private string $name = '',
        private ?string $description = null,
        private array $tags = [],
        private string $visibility = Wishlist::VISIBILITY_EVERYONE,
        private array $whoCanBuy = [Wishlist::PURCHASE_EVERYONE],
        private ?UploadedFile $image = null,
    ) {
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    /**
     * @return list<string>
     */
    public function getTags(): array
    {
        return $this->tags;
    }

    /**
     * @param list<string> $tags
     */
    public function setTags(array $tags): static
    {
        $this->tags = $tags;

        return $this;
    }

    public function getVisibility(): string
    {
        return $this->visibility;
    }

    public function setVisibility(string $visibility): static
    {
        $this->visibility = $visibility;

        return $this;
    }

    /**
     * @return list<string>
     */
    public function getWhoCanBuy(): array
    {
        return $this->whoCanBuy;
    }

    /**
     * @param list<string> $whoCanBuy
     */
    public function setWhoCanBuy(array $whoCanBuy): static
    {
        $this->whoCanBuy = $whoCanBuy;

        return $this;
    }

    public function getImage(): ?UploadedFile
    {
        return $this->image;
    }

    public function setImage(?UploadedFile $image): static
    {
        $this->image = $image;

        return $this;
    }
}
