<?php

namespace App\Entity;

use App\Repository\WishlistRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: WishlistRepository::class)]
class Wishlist
{
    public const VISIBILITY_EVERYONE = 'everyone';
    public const VISIBILITY_LINK = 'link';
    public const VISIBILITY_PRIVATE = 'private';

    public const PURCHASE_EVERYONE = 'everyone';
    public const PURCHASE_FRIENDS = 'friends';
    public const PURCHASE_LINK = 'link';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    /** @var list<string>|null */
    #[ORM\Column(nullable: true)]
    private ?array $tags = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $deletedAt = null;

    #[ORM\Column(length: 255)]
    private ?string $deletedBy = null;

    #[ORM\Column(length: 255, options: ['default' => self::VISIBILITY_EVERYONE])]
    private string $visibility = self::VISIBILITY_EVERYONE;
    
    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $whoCanBuy = [self::PURCHASE_EVERYONE];

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?Image $image = null;

    private ?string $uploadedImage = null;


    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): static
    {
        $this->id = $id;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getImage(): ?Image
    {
        return $this->image;
    }

    public function setImage(?Image $image): static
    {
        $this->image = $image;

        return $this;
    }

    public function getUploadedImage(): ?string
    {
        return $this->uploadedImage;
    }

    public function setUploadedImage(?string $uploadedImage): static
    {
        $this->uploadedImage = $uploadedImage;

        return $this;
    }

    public function __toString(): string
    {
        return $this->name ?? ('Wishlist #' . $this->id);
    }

    public function getName(): ?string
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

    /** @return list<string>|null */
    public function getTags(): ?array
    {
        return $this->tags;
    }

    /** @param list<string>|null $tags */
    public function setTags(?array $tags): static
    {
        $this->tags = $tags;

        return $this;
    }

    public function getDeletedAt(): ?\DateTimeImmutable
    {
        return $this->deletedAt;
    }

    public function setDeletedAt(?\DateTimeImmutable $deletedAt): static
    {
        $this->deletedAt = $deletedAt;

        return $this;
    }

    public function getDeletedBy(): ?string
    {
        return $this->deletedBy;
    }

    public function setDeletedBy(?string $deletedBy): static
    {
        $this->deletedBy = $deletedBy;

        return $this;
    }

    public function getVisibility(): ?string
    {
        return $this->visibility;
    }

    public function setVisibility(string $visibility): static
    {
        if (!in_array($visibility, self::getVisibilityChoices(), true)) {
            throw new \InvalidArgumentException('Invalid wishlist visibility.');
        }

        $this->visibility = $visibility;

        return $this;
    }

    /**
     * @return list<string>
     */
    public static function getVisibilityChoices(): array
    {
        return [
            self::VISIBILITY_EVERYONE,
            self::VISIBILITY_PRIVATE,
            self::VISIBILITY_LINK,
        ];
    }

    /** @param list<string> $whoCanBuy */
    public function setWhoCanBuy(array $whoCanBuy): static
    {
        $whoCanBuy = array_values(array_unique($whoCanBuy));
        if ([] === $whoCanBuy || array_diff($whoCanBuy, self::getWhoCanBuyChoices())) {
            throw new \InvalidArgumentException('Invalid wishlist buyer permissions.');
        }

        if (in_array(self::PURCHASE_EVERYONE, $whoCanBuy, true) && count($whoCanBuy) > 1) {
            throw new \InvalidArgumentException('Everyone is exclusive and cannot be combined.');
        }

        $this->whoCanBuy = $whoCanBuy;

        return $this;
    }

    /** @return list<string> */
    public function getWhoCanBuy(): array
    {
        return $this->whoCanBuy;
    }

    /**
     * @return list<string>
     */
    public static function getWhoCanBuyChoices(): array
    {
        return [
            self::PURCHASE_EVERYONE,
            self::PURCHASE_FRIENDS,
            self::PURCHASE_LINK,
        ];
    }
}
