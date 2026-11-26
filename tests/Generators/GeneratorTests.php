<?php
	/** @noinspection PhpUnhandledExceptionInspection */
	
	namespace Generators;
	
	use InvalidArgumentException;
	use PHPUnit\Framework\Attributes\IgnoreDeprecations;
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
	
	    public function testEmptyAlphabetIsRejected()
	    {
	        $this->expectException(InvalidArgumentException::class);
	        new RandomStringGenerator('');
	    }
	
	    public function testSettingEmptyAlphabetIsRejected()
	    {
	        $generator = new RandomStringGenerator('abc');
	
	        try {
	            $generator->alphabet('');
	            $this->fail('Expected InvalidArgumentException');
	        } catch (InvalidArgumentException) {
	            $this->assertSame('abc', $generator->alphabetString);
	        }
	    }
	
	    public function testZeroAlphabetIsNotTreatedAsEmpty()
	    {
	        $generator = new RandomStringGenerator('0');
	
	        $this->assertSame(['0'], $generator->alphabet());
	        $this->assertSame('0000', $generator->createString(4));
	    }
	
	    public function testNullAlphabetUsesAlphanumeric()
	    {
	        $generator = new RandomStringGenerator(null);
	
	        $this->assertSame(RandomStringGenerator::ALPHABET_ALPHANUMERIC, $generator->alphabetString);
	    }
	
	    public function testAlphabetCanBeChangedAfterConstruction()
	    {
	        $generator = new RandomStringGenerator();
	
	        $this->assertSame(['x', 'y'], $generator->alphabet('xy'));
	        $this->assertSame('xy', $generator->alphabetString);
	        $this->assertSame(['x', 'y'], $generator->alphabet());
	        $this->assertFalse($generator->contains('a'));
	        $this->assertMatchesRegularExpression('/^[xy]{32}$/', $generator->createString(32));
	    }
	
	    /**
	     * @noinspection PhpDeprecationInspection
	     */
	    #[IgnoreDeprecations]
	    public function testDeprecatedGetAlphabetStringReturnsAlphabet()
	    {
	        $this->assertSame('abc', new RandomStringGenerator('abc')->getAlphabetString());
	    }
	
	    public function testNonPositiveLengthsReturnEmptyString()
	    {
	        $generator = new RandomStringGenerator();
	
	        $this->assertSame('', $generator->createString(0));
	        $this->assertSame('', $generator->createString(-5));
	    }
	
	    public function testDefaultLengthIsSixteen()
	    {
	        $this->assertSame(16, strlen(new RandomStringGenerator()->createString()));
	        $this->assertSame(16, strlen(RandomStringGenerator::generate()));
	        $this->assertSame(16, strlen(generate_random_string()));
	    }
	
	    public function testStaticGenerateAndHelperUseGivenAlphabet()
	    {
	        $this->assertMatchesRegularExpression(
	            '/^[0-9A-F]{24}$/',
	            RandomStringGenerator::generate(24, RandomStringGenerator::ALPHABET_HEX_UPPER)
	        );
	        $this->assertMatchesRegularExpression(
	            '/^[0-9a-f]{24}$/',
	            generate_random_string(24, RandomStringGenerator::ALPHABET_HEX_LOWER)
	        );
	    }
	
	    public function testSingleCharacterShortcuts()
	    {
	        for ($i = 0; $i < 100; $i++) {
	            $digit = RandomStringGenerator::randomDigit();
	            $punctuation = RandomStringGenerator::randomPunctuation();
	            $lowercase = RandomStringGenerator::randomLowercase();
	            $uppercase = RandomStringGenerator::randomUppercase();
	
	            $this->assertSame(1, strlen($digit));
	            $this->assertStringContainsString($digit, RandomStringGenerator::ALPHABET_DIGITS);
	            $this->assertSame(1, strlen($punctuation));
	            $this->assertStringContainsString($punctuation, RandomStringGenerator::ALPHABET_PUNCTUATION);
	            $this->assertSame(1, strlen($lowercase));
	            $this->assertStringContainsString($lowercase, RandomStringGenerator::ALPHABET_LOWERCASE);
	            $this->assertSame(1, strlen($uppercase));
	            $this->assertStringContainsString($uppercase, RandomStringGenerator::ALPHABET_UPPERCASE);
	        }
	    }
	
	    public function testEntropyBitsForStandardAlphabets()
	    {
	        $hex = new RandomStringGenerator(RandomStringGenerator::ALPHABET_HEX_LOWER);
	        $alphanumeric = new RandomStringGenerator(RandomStringGenerator::ALPHABET_ALPHANUMERIC);
	        $single = new RandomStringGenerator('a');
	
	        $this->assertEqualsWithDelta(4.0 * 16, $hex->calculateEntropyBits(), 0.0001);
	        $this->assertEqualsWithDelta(0.0, $hex->calculateEntropyBits(0), 0.0001);
	        $this->assertEqualsWithDelta(log(62, 2) * 10, $alphanumeric->calculateEntropyBits(10), 0.0001);
	        $this->assertEqualsWithDelta(0.0, $single->calculateEntropyBits(), 0.0001);
	    }
	
	    public function testMinimumEntropyUsesOnlyTheSampleCharacters()
	    {
	        $this->assertEqualsWithDelta(0.0, RandomStringGenerator::calculateMinimumEntropyBits(''), 0.0001);
	        $this->assertEqualsWithDelta(0.0, RandomStringGenerator::calculateMinimumEntropyBits('aaaa'), 0.0001);
	        $this->assertEqualsWithDelta(4.0, RandomStringGenerator::calculateMinimumEntropyBits('abab'), 0.0001);
	        $this->assertEqualsWithDelta(8.0, RandomStringGenerator::calculateMinimumEntropyBits('abcd'), 0.0001);
	
	        // 'aab': p(a) = 2/3, p(b) = 1/3, so H = log2(3) - 2/3 ≈ 0.9183 bits per character.
	        $this->assertEqualsWithDelta(
	            (log(3, 2) - 2 / 3) * 3,
	            RandomStringGenerator::calculateMinimumEntropyBits('aab'),
	            0.0001
	        );
	    }
	
	    public function testMinimumEntropyIgnoresTheGeneratorAlphabet()
	    {
	        $hex = new RandomStringGenerator(RandomStringGenerator::ALPHABET_HEX);
	        $digits = new RandomStringGenerator(RandomStringGenerator::ALPHABET_DIGITS);
	
	        $this->assertSame(
	            $hex->calculateMinimumEntropyBits('xyzw'),
	            $digits->calculateMinimumEntropyBits('xyzw')
	        );
	        $this->assertEqualsWithDelta(8.0, $digits->calculateMinimumEntropyBits('xyzw'), 0.0001);
	    }
	
	    public function testMinimumEntropyCountsUnicodeCharacters()
	    {
	        // Four distinct code points: 2 bits each, regardless of their byte lengths.
	        $this->assertEqualsWithDelta(8.0, RandomStringGenerator::calculateMinimumEntropyBits('aé€😀'), 0.0001);
	        $this->assertEqualsWithDelta(0.0, RandomStringGenerator::calculateMinimumEntropyBits('😀😀😀'), 0.0001);
	    }
	
	    public function testMinimumEntropyNeverExceedsNominalEntropy()
	    {
	        $generator = new RandomStringGenerator(RandomStringGenerator::ALPHABET_ALPHANUMERIC);
	
	        for ($i = 0; $i < 100; $i++) {
	            $sample = $generator->createString(32);
	            $this->assertLessThanOrEqual(
	                $generator->calculateEntropyBits(32) + 0.0001,
	                RandomStringGenerator::calculateMinimumEntropyBits($sample)
	            );
	        }
	    }
	
	    public function testMinimumEntropyRejectsInvalidUtf8()
	    {
	        $this->expectException(InvalidArgumentException::class);
	        RandomStringGenerator::calculateMinimumEntropyBits("abc\xC3\x28");
	    }
	
	    public function testContainsChecksWholeCharacters()
	    {
	        $generator = new RandomStringGenerator('é');
	
	        $this->assertTrue($generator->contains('é'));
	        $this->assertFalse($generator->contains("\xC3"));
	        $this->assertFalse($generator->contains('e'));
	    }
	}