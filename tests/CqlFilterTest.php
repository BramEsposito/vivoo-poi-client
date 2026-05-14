<?php

declare(strict_types=1);

namespace B35\Vivoo\Tests;

use B35\Vivoo\CqlFilter;
use PHPUnit\Framework\TestCase;

class CqlFilterTest extends TestCase
{
    public function testEqualsProducesCorrectCql(): void
    {
        $filter = (new CqlFilter())->equals('GEMEENTE', 'Gent')->build();

        $this->assertSame("GEMEENTE='Gent'", $filter);
    }

    public function testLikeProducesCorrectCql(): void
    {
        $filter = (new CqlFilter())->like('STRAAT', 'Kerk%')->build();

        $this->assertSame("STRAAT LIKE 'Kerk%'", $filter);
    }

    public function testMultipleConditionsJoinedWithAnd(): void
    {
        $filter = (new CqlFilter())
            ->equals('GEMEENTE', 'Gent')
            ->like('STRAAT', 'Kerk%')
            ->build();

        $this->assertSame("GEMEENTE='Gent' AND STRAAT LIKE 'Kerk%'", $filter);
    }

    public function testEmptyBuildReturnsEmptyString(): void
    {
        $this->assertSame('', (new CqlFilter())->build());
    }

    public function testSingleQuotesAreEscapedInEquals(): void
    {
        $filter = (new CqlFilter())->equals('NAAM', "O'Brien")->build();

        $this->assertSame("NAAM='O''Brien'", $filter);
    }

    public function testSingleQuotesAreEscapedInLike(): void
    {
        $filter = (new CqlFilter())->like('STRAAT', "D'Herbouville%")->build();

        $this->assertSame("STRAAT LIKE 'D''Herbouville%'", $filter);
    }

    public function testAddressWithAllFields(): void
    {
        $filter = (new CqlFilter())->address(
            straat:     'Bergensesteenweg',
            huisnummer: '709',
            postcode:   '1600',
            gemeente:   'Sint-Pieters-Leeuw',
        )->build();

        $this->assertSame(
            "STRAAT LIKE 'Bergensesteenweg' AND HUISNUMMER='709' AND POSTCODE='1600' AND GEMEENTE='Sint-Pieters-Leeuw'",
            $filter,
        );
    }

    public function testAddressSkipsNullFields(): void
    {
        $filter = (new CqlFilter())->address(gemeente: 'Antwerpen')->build();

        $this->assertSame("GEMEENTE='Antwerpen'", $filter);
    }

    public function testAddressWithNoFieldsProducesNothing(): void
    {
        $filter = (new CqlFilter())->address()->build();

        $this->assertSame('', $filter);
    }

    public function testChainingReturnsStaticInstance(): void
    {
        $filter = new CqlFilter();

        $this->assertSame($filter, $filter->equals('A', 'b'));
        $this->assertSame($filter, $filter->like('C', 'd%'));
        $this->assertSame($filter, $filter->address(gemeente: 'Gent'));
    }
}
