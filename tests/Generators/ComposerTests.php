<?php
	/** @noinspection PhpUnhandledExceptionInspection */
	
	namespace Generators;
	
	use Exception;
	use InvalidArgumentException;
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
	
	    public function testOverlappingDefaultAlphabetSatisfiesOwnOutput()
	    {
	        // Previously every generated string was rejected because default-alphabet matches
	        // were counted across the whole string, including the required digits.
	        $composer = new RandomStringComposer(RandomStringGenerator::ALPHABET_ALPHANUMERIC);
	        $composer->requireDigits(2);
	
	        for ($i = 0; $i < 1000; $i++) {
	            $string = $composer->createString(16);
	            $this->assertTrue($composer->satisfiesRequirements($string, 16, false));
	        }
	    }
	
	    public function testOverlappingRequirementsRejectCharactersOutsideAllAlphabets()
	    {
	        // Previously double counting drove the remaining length negative, which skipped the
	        // final character check and accepted disallowed characters.
	        $composer = new RandomStringComposer(RandomStringGenerator::ALPHABET_DIGITS);
	        $composer->requireLetters(10, 0);
	        $composer->requireLowercaseLetters(10, 0);
	
	        $this->assertFalse($composer->satisfiesRequirements("abc\x00\n<", 0, false));
	        $this->assertFalse($composer->satisfiesRequirements('abc def', 0, false));
	        $this->assertTrue($composer->satisfiesRequirements('abcDEF123', 0, false));
	    }
	
	    public function testOverlappingRequirementsStillEnforceCounts()
	    {
	        $composer = new RandomStringComposer(RandomStringGenerator::ALPHABET_DIGITS);
	        $composer->requireLetters(4, 2);
	        $composer->requireLowercaseLetters(2, 1);
	
	        $this->assertTrue($composer->satisfiesRequirements('aB12345'));
	        $this->assertFalse($composer->satisfiesRequirements('AB12345'), 'missing lowercase minimum');
	        $this->assertFalse($composer->satisfiesRequirements('a1234567'), 'missing letters minimum');
	        $this->assertFalse($composer->satisfiesRequirements('abc1234'), 'too many lowercase (strict)');
	        $this->assertTrue($composer->satisfiesRequirements('abc1234', 0, false));
	    }
	
	    public function testCreateStringThrowsWhenRequirementsExceedLength()
	    {
	        $composer = new RandomStringComposer();
	        $composer->requireDigits(10)->requirePunctuation(10);
	
	        $this->assertSame(20, $composer->maximumRequiredLength());
	        $this->expectException(InvalidArgumentException::class);
	        $composer->createString(8);
	    }
	
	    public function testCreateStringThrowsWhenOptionalRequirementMaximumsExceedLength()
	    {
	        // Maximums are used (not minimums) so the outcome does not depend on random draws.
	        $composer = new RandomStringComposer();
	        $composer->requireDigits(5, 0)->requirePunctuation(5, 0);
	
	        $this->expectException(InvalidArgumentException::class);
	        $composer->createString(9);
	    }
	
	    public function testCreateStringAllowsRequirementsEqualToLength()
	    {
	        $composer = new RandomStringComposer();
	        $composer->requireDigits(4)->requirePunctuation(4);
	
	        $string = $composer->createString(8);
	
	        $this->assertSame(8, mb_strlen($string));
	        $this->assertTrue($composer->satisfiesRequirements($string, 8));
	    }
	
	    public function testComposeHelperThrowsWhenRequirementsExceedLength()
	    {
	        $this->expectException(InvalidArgumentException::class);
	        compose_random_string(3, 2, 2);
	    }
	
	    public function testEmptyAlphabetsAreRejected()
	    {
	        $factories = [
	            'composer default' => fn() => new RandomStringComposer(''),
	            'requirement' => fn() => new RandomStringRequirement(1, ''),
	            'addRequirement' => fn() => new RandomStringComposer()->addRequirement(1, ''),
	        ];
	
	        foreach ($factories as $name => $factory) {
	            try {
	                $factory();
	                $this->fail("Expected InvalidArgumentException for $name");
	            } catch (InvalidArgumentException) {
	                $this->addToAssertionCount(1);
	            }
	        }
	    }
	
	    public function testZeroAlphabetIsNotTreatedAsEmpty()
	    {
	        $requirement = new RandomStringRequirement(1, '0');
	
	        $this->assertTrue($requirement->contains('0'));
	        $this->assertFalse($requirement->contains('a'));
	
	        $composer = new RandomStringComposer('0');
	        $this->assertSame('0000', $composer->createString(4));
	    }
	
	    public function testNullDefaultAlphabetUsesLetters()
	    {
	        $composer = new RandomStringComposer(null);
	
	        $this->assertMatchesRegularExpression('/^[a-zA-Z]{32}$/', $composer->createString(32));
	        $this->assertFalse($composer->satisfiesRequirements('abc5'));
	    }
	
	    public function testComposerWithoutRequirementsUsesDefaultAlphabet()
	    {
	        $composer = new RandomStringComposer(RandomStringGenerator::ALPHABET_HEX_UPPER);
	
	        $this->assertSame(0, $composer->maximumRequiredLength());
	        $string = $composer->createString(20);
	        $this->assertMatchesRegularExpression('/^[0-9A-F]{20}$/', $string);
	        $this->assertTrue($composer->satisfiesRequirements($string, 20));
	        $this->assertSame(16, strlen($composer->createString()));
	    }
	
	    public function testNonPositiveLengths()
	    {
	        $composer = new RandomStringComposer();
	        $this->assertSame('', $composer->createString(0));
	        $this->assertSame('', $composer->createString(-5));
	
	        $composer->requireDigits();
	        $this->expectException(InvalidArgumentException::class);
	        $composer->createString(-5);
	    }
	
	    public function testZeroCountRequirementsAreIgnored()
	    {
	        $composer = new RandomStringComposer();
	        $composer->requireDigits(0)->requirePunctuation(-1)->addRequirement(0, 'xyz');
	
	        $this->assertSame(0, $composer->maximumRequiredLength());
	        $this->assertMatchesRegularExpression('/^[a-zA-Z]{16}$/', $composer->createString());
	    }
	
	    public function testRequireUppercaseAndLowercaseLetters()
	    {
	        $composer = new RandomStringComposer(RandomStringGenerator::ALPHABET_DIGITS);
	        $composer->requireUppercaseLetters(3)->requireLowercaseLetters(2);
	
	        for ($i = 0; $i < 100; $i++) {
	            $string = $composer->createString(10);
	
	            $this->assertSame(3, preg_match_all('/[A-Z]/', $string));
	            $this->assertSame(2, preg_match_all('/[a-z]/', $string));
	            $this->assertSame(5, preg_match_all('/[0-9]/', $string));
	            $this->assertTrue($composer->satisfiesRequirements($string, 10));
	        }
	    }
	
	    public function testRequirementCountsAreClamped()
	    {
	        $belowOne = new RandomStringRequirement(0, RandomStringGenerator::ALPHABET_DIGITS);
	        $this->assertSame(1, $belowOne->maximumCount());
	        $this->assertSame(1, $belowOne->minimumCount());
	
	        $minimumAboveMaximum = new RandomStringRequirement(3, RandomStringGenerator::ALPHABET_DIGITS, 5);
	        $this->assertSame(3, $minimumAboveMaximum->maximumCount());
	        $this->assertSame(3, $minimumAboveMaximum->minimumCount());
	
	        $negativeMinimum = new RandomStringRequirement(3, RandomStringGenerator::ALPHABET_DIGITS, -2);
	        $this->assertSame(0, $negativeMinimum->minimumCount());
	
	        $defaultMinimum = new RandomStringRequirement(4, RandomStringGenerator::ALPHABET_DIGITS);
	        $this->assertSame(4, $defaultMinimum->minimumCount());
	        $this->assertSame(4, strlen($defaultMinimum->generate()));
	    }
	
	    public function testRequirementGenerateStaysWithinBounds()
	    {
	        $requirement = new RandomStringRequirement(5, RandomStringGenerator::ALPHABET_DIGITS, 2);
	        $lengths = [];
	
	        for ($i = 0; $i < 500; $i++) {
	            $generated = $requirement->generate();
	            $this->assertMatchesRegularExpression('/^[0-9]*$/', $generated);
	            $lengths[strlen($generated)] = true;
	        }
	
	        ksort($lengths);
	        $this->assertSame([2, 3, 4, 5], array_keys($lengths));
	    }
	
	    public function testStringShorterThanMinimumLengthIsNotSatisfied()
	    {
	        $composer = new RandomStringComposer();
	        $composer->requireDigits(1);
	
	        $this->assertTrue($composer->satisfiesRequirements('abc1', 4));
	        $this->assertFalse($composer->satisfiesRequirements('abc1', 5));
	        $this->assertFalse($composer->satisfiesRequirements('abcd', 4), 'missing required digit');
	    }
	
	    public function testInvalidUtf8IsNotSatisfied()
	    {
	        $composer = new RandomStringComposer();
	
	        $this->assertFalse($composer->satisfiesRequirements("abc\xC3\x28", 0, false));
	    }
	}