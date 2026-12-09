<?php

namespace App\Dto;

use Symfony\Component\HttpFoundation\File\UploadedFile;

class ProfileUpdateData
{
    public function __construct(
        private string $email,
        private ?string $description = null,
        private ?UploadedFile $avatar = null,
    ) {
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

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

    public function getAvatar(): ?UploadedFile
    {
        return $this->avatar;
    }

    public function setAvatar(?UploadedFile $avatar): static
    {
        $this->avatar = $avatar;

        return $this;
    }
}
