<?php

/** @noinspection PhpUnhandledExceptionInspection */

namespace Generators;

use InvalidArgumentException;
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

    public function testAlphabetIsSplitIntoUnicodeCharacters()
    {
        $generator = new RandomStringGenerator('aé€😀');

        $this->assertSame(['a', 'é', '€', '😀'], $generator->alphabet());
        $this->assertEqualsWithDelta(2.0 * 16, $generator->calculateEntropyBits(16), 0.0001);
    }

    public function testUnicodeAlphabetProducesValidUtf8StringsOfCharacterLength()
    {
        $alphabet = 'äöüßéèêñ€£¥😀🎉中文字';
        $generator = new RandomStringGenerator($alphabet);

        for ($i = 0; $i < 200; $i++) {
            $length = random_int(1, 40);
            $string = $generator->createString($length);

            $this->assertTrue(mb_check_encoding($string, 'UTF-8'));
            $this->assertSame($length, mb_strlen($string, 'UTF-8'));
            foreach (mb_str_split($string, 1, 'UTF-8') as $character) {
                $this->assertTrue($generator->contains($character));
            }
        }
    }

    public function testEveryCharacterOfAnAlphabetLongerThan256IsReachable()
    {
        // 300 distinct code points (U+0100 to U+022B). Previously only the first 256
        // alphabet entries could ever be selected.
        $alphabet = '';
        for ($codePoint = 0x100; $codePoint < 0x100 + 300; $codePoint++) {
            $alphabet .= mb_chr($codePoint, 'UTF-8');
        }
        $generator = new RandomStringGenerator($alphabet);
        $string = $generator->createString(300 * 50);

        $seen = array_unique(mb_str_split($string, 1, 'UTF-8'));

        $this->assertCount(300, $seen);
    }

    public function testInvalidUtf8AlphabetIsRejected()
    {
        $this->expectException(InvalidArgumentException::class);
        new RandomStringGenerator("abc\xC3\x28");
    }

    public function testContainsChecksWholeCharacters()
    {
        $generator = new RandomStringGenerator('é');

        $this->assertTrue($generator->contains('é'));
        $this->assertFalse($generator->contains("\xC3"));
        $this->assertFalse($generator->contains('e'));
    }
}
