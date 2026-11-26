<?php

/** @noinspection PhpUnhandledExceptionInspection */

namespace Generators;

use PHPUnit\Framework\TestCase;

class GeneratorTests extends TestCase
{
    public function testGeneratorCreatesRandomStringsWithOnlyLettersInAlphabet()
    {
        $alphabets = [
            RandomStringGenerator::ALPHABET_ALPHANUMERIC,
            RandomStringGenerator::ALPHABET_ASCII,
            RandomStringGenerator::ALPHABET_HEX,
            RandomStringGenerator::ALPHABET_HEX_LOWER,
            RandomStringGenerator::ALPHABET_HEX_UPPER
        ];

        foreach ($alphabets as $alphabet) {
            $desiredLength = rand(10, 20);
            $generator = new RandomStringGenerator($alphabet);
            $string = $generator->createString($desiredLength);
            $length = strlen($string);
            $alphabetArray = $generator->alphabet();

            $this->assertEquals($desiredLength, $length);

            for ($i = 0; $i < $length; $i++) {
                $this->assertTrue(in_array($string[$i], $alphabetArray, true));
            }
        }
    }

    /**
     * Chi-squared goodness-of-fit test against a uniform distribution. The printable ASCII
     * alphabet (95 characters) previously produced a statistic of roughly 5,500 for this sample
     * size due to modulo bias; a uniform generator averages ~94 (df = 94). The threshold of 200
     * corresponds to a false-failure probability well below one in a million.
     */
    public function testCharacterDistributionIsUniform()
    {
        $alphabet = RandomStringGenerator::ALPHABET_ASCII;
        $alphabetLength = strlen($alphabet);
        $expectedPerCharacter = 2000;
        $sampleSize = $alphabetLength * $expectedPerCharacter;

        $string = new RandomStringGenerator($alphabet)->createString($sampleSize);
        $counts = count_chars($string, 1);

        $chiSquared = 0.0;
        foreach (str_split($alphabet) as $character) {
            $observed = $counts[ord($character)] ?? 0;
            $chiSquared += ($observed - $expectedPerCharacter) ** 2 / $expectedPerCharacter;
        }

        $this->assertLessThan(200, $chiSquared);
    }
}
