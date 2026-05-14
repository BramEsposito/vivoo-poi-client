<?php

declare(strict_types=1);

namespace B35\Vivoo;

class CqlFilter
{
    /** @var string[] */
    private array $parts = [];

    public function equals(string $field, string $value): static
    {
        $this->parts[] = "{$field}='" . $this->escape($value) . "'";

        return $this;
    }

    public function like(string $field, string $pattern): static
    {
        $this->parts[] = "{$field} LIKE '" . $this->escape($pattern) . "'";

        return $this;
    }

    public function address(
        ?string $straat = null,
        ?string $huisnummer = null,
        ?string $postcode = null,
        ?string $gemeente = null,
    ): static {
        if ($straat !== null) {
            $this->like('STRAAT', $straat);
        }
        if ($huisnummer !== null) {
            $this->equals('HUISNUMMER', $huisnummer);
        }
        if ($postcode !== null) {
            $this->equals('POSTCODE', $postcode);
        }
        if ($gemeente !== null) {
            $this->equals('GEMEENTE', $gemeente);
        }

        return $this;
    }

    public function build(): string
    {
        return implode(' AND ', $this->parts);
    }

    private function escape(string $value): string
    {
        return str_replace("'", "''", $value);
    }
}
