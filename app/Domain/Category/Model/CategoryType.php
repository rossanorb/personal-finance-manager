<?php

declare(strict_types=1);

namespace App\Domain\Category\Model;
use CategoryTypeEnum;

final readonly class CategoryType
{
    public function __construct(private string $value)
    {
        if (!in_array($this->value, [CategoryTypeEnum::INCOME->value, CategoryTypeEnum::EXPENSE->value])) {
            throw new \InvalidArgumentException('Invalid category type.');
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