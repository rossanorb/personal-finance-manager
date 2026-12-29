<?php

declare(strict_types=1);

namespace App\Domain\Category\Model;

use InvalidArgumentException;

final readonly class CategoryType
{
    public function __construct(private string $value)
    {
        if (CategoryTypeEnum::tryFrom($this->value) === null) {
            throw new InvalidArgumentException('Invalid category type.');
        }
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
