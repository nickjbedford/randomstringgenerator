<?php

/** @noinspection PhpUnhandledExceptionInspection */

namespace Generators;

use Exception;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ComposerTests extends TestCase
{
    public static function randomLengthPunctuationDataProvider(): array
    {
        $data = [];
        for ($i = 0; $i < 1000; $i++) {
            $data[] = [random_int(20, 30), random_int(1, 5), random_int(1, 5)];
        }
        return $data;
    }

    /**
     * @throws Exception
     */
    #[DataProvider('randomLengthPunctuationDataProvider')]
    public function testComposerCreatesStringWithCorrectRequirements(int $length, int $digits, int $punctuation)
    {
        $letters = $length - $digits - $punctuation;

        $string = compose_random_string($length, $digits, $punctuation, $composer);

        $this->assertEquals($length, strlen($string));

        $countDigits = 0;
        $countPunctuation = 0;
        $countLetters = 0;

        $digitArray = str_split(RandomStringGenerator::ALPHABET_DIGITS);
        $punctuationArray = str_split(RandomStringGenerator::ALPHABET_PUNCTUATION);
        $letterArray = str_split(RandomStringGenerator::ALPHABET_LETTERS);

        for ($i = 0; $i < strlen($string); $i++) {
            $char = $string[$i];
            if (in_array($char, $digitArray, true)) {
                $countDigits++;
            } elseif (in_array($char, $punctuationArray, true)) {
                $countPunctuation++;
            } elseif (in_array($char, $letterArray, true)) {
                $countLetters++;
            }
        }

        $this->assertEquals($digits, $countDigits);
        $this->assertEquals($punctuation, $countPunctuation);
        $this->assertEquals($letters, $countLetters);
        $this->assertTrue($composer->satisfiesRequirements($string, strlen($string)));
    }

    public function testComposingOptionalRequirementsSatisfiesRequirementsAndNotAlwaysMaxCount()
    {
        $actualDigits = 0;
        $actualPunctuation = 0;
        $maxDigits = 0;
        $maxPunctuation = 0;

        for ($i = 0; $i < 1000; $i++) {
            $composer = new RandomStringComposer();
            $digitRequirement = new RandomStringRequirement(
                random_int(1, 5),
                RandomStringGenerator::ALPHABET_DIGITS,
                0
            );
            $punctuationRequirement = new RandomStringRequirement(
                random_int(1, 5),
                RandomStringGenerator::ALPHABET_PUNCTUATION,
                0
            );
            $composer->requireExisting($digitRequirement);
            $composer->requireExisting($punctuationRequirement);
            $maxDigits += $digitRequirement->maximumCount();
            $maxPunctuation += $punctuationRequirement->maximumCount();

            $string = $composer->createString(random_int(20, 30));
            $actualDigits += $digitRequirement->matchedCount($string);
            $actualPunctuation += $punctuationRequirement->matchedCount($string);

            $this->assertTrue($composer->satisfiesRequirements($string, strlen($string)));
        }

        $this->assertLessThan($maxDigits, $actualDigits);
        $this->assertLessThan($maxPunctuation, $actualPunctuation);
    }

    public function testRandomStringsSatisfyComposerRequirements()
    {
        $valid = [
            'o-?^N_Yr4x*tdT3nkgvU',
            '2U_9w7%3NvM.?_%-n1ar',
            'C_@rU8>E#Q~2Hc8i]y4g',
            'rXQtMNA1C*~.t3cb'
        ];

        $invalid = [
            '12!@aC',
            '     ',
            'monkey123',
            'password',
            'Abc123',
            'Some Password That iS! Bad'
        ];

        $composer = new RandomStringComposer();
        $composer->requireDigits(2);
        $composer->requirePunctuation(2);

        foreach ($valid as $item) {
            $this->assertTrue($composer->satisfiesRequirements($item, 10, false));
        }

        foreach ($valid as $item) {
            $this->assertFalse($composer->satisfiesRequirements($item, 10));
        }

        foreach ($invalid as $item) {
            $this->assertFalse($composer->satisfiesRequirements($item, 10));
        }
    }

    public function testComposerSupportsUnicodeAlphabets()
    {
        $emoji = '😀🎉🚀🌈';
        $accented = 'äöüéèñ';

        for ($i = 0; $i < 200; $i++) {
            $composer = new RandomStringComposer($accented);
            $composer->addRequirement(3, $emoji);
            $composer->requireDigits(2);

            $length = random_int(10, 20);
            $string = $composer->createString($length);

            $this->assertTrue(mb_check_encoding($string, 'UTF-8'));
            $this->assertSame($length, mb_strlen($string, 'UTF-8'));
            $this->assertSame(3, new RandomStringRequirement(3, $emoji)->matchedCount($string));
            $this->assertTrue($composer->satisfiesRequirements($string, $length));
        }
    }
}
