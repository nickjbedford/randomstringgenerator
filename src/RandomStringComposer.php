<?php
	/** @noinspection PhpUnused */
	
	namespace Generators;
	
	use Exception;
	use InvalidArgumentException;
	
	/**
	 * Provides methods to generate cryptographically strong random strings based
	 * on input alphabets of certain requirements.
	 * @package Generators
	 */
	class RandomStringComposer
	{
	    /** @var RandomStringRequirement[] $requirements */
	    private array $requirements = [];
	
	    private RandomStringGenerator $default;
	
	    /**
	     * Initialises the composer with a default alphabet (defaults to letter characters only).
	     * @param string|null $defaultAlphabet The alphabet used to fill the rest of the string. Null uses letters.
	     * @throws InvalidArgumentException If the alphabet is empty or not valid UTF-8.
	     */
	    public function __construct(?string $defaultAlphabet = RandomStringGenerator::ALPHABET_LETTERS)
	    {
	        $this->default = new RandomStringGenerator($defaultAlphabet ?? RandomStringGenerator::ALPHABET_LETTERS);
	    }
	
	    /**
	     * Adds a requirement of a specific count of included characters of a specific alphabet.
	     * @param int $maximumCount The number of characters to include from this alphabet. If $minimumCount is
	     * specified, this will specify the maximum number of characters to include.
	     * @param string $alphabet The alphabet to require characters from.
	     * @param int|null $minimumCount Optional. A minimum number of characters to include.
	     * @return self
	     */
	    public function addRequirement(int $maximumCount, string $alphabet, ?int $minimumCount = null): self
	    {
	        if ($maximumCount > 0) {
	            return $this->requireExisting(new RandomStringRequirement($maximumCount, $alphabet, $minimumCount));
	        }
	        return $this;
	    }
	
	    /**
	     * Adds a requirement object of a specific count of included characters of a specific alphabet.
	     * @param RandomStringRequirement $requirement
	     * @return self
	     */
	    public function requireExisting(RandomStringRequirement $requirement): self
	    {
	        $this->requirements[] = $requirement;
	        return $this;
	    }
	
	    /**
	     * Requires the specified count of digit characters in generated strings.
	     * @param int $maximumCount The number of characters to include from this alphabet. If $minimumCount is
	     * specified, this will specify the maximum number of characters to include.
	     * @param int|null $minimumCount Optional. A minimum number of characters to include.
	     * @return self
	     */
	    public function requireDigits(int $maximumCount = 1, ?int $minimumCount = null): self
	    {
	        return $this->addRequirement($maximumCount, RandomStringGenerator::ALPHABET_DIGITS, $minimumCount);
	    }
	
	    /**
	     * Requires the specified count of punctuation characters in generated strings.
	     * @param int $maximumCount The number of characters to include from this alphabet. If $minimumCount is
	     * specified, this will specify the maximum number of characters to include.
	     * @param int|null $minimumCount Optional. A minimum number of characters to include.
	     * @return self
	     */
	    public function requirePunctuation(int $maximumCount = 1, ?int $minimumCount = null): self
	    {
	        return $this->addRequirement($maximumCount, RandomStringGenerator::ALPHABET_PUNCTUATION, $minimumCount);
	    }
	
	    /**
	     * Requires the specified count of letter characters in generated strings.
	     * @param int $maximumCount The number of characters to include from this alphabet. If $minimumCount is
	     * specified, this will specify the maximum number of characters to include.
	     * @param int|null $minimumCount Optional. A minimum number of characters to include.
	     * @return self
	     */
	    public function requireLetters(int $maximumCount = 1, ?int $minimumCount = null): self
	    {
	        return $this->addRequirement($maximumCount, RandomStringGenerator::ALPHABET_LETTERS, $minimumCount);
	    }
	
	    /**
	     * Requires the specified count of lowercase letter characters in generated strings.
	     * @param int $maximumCount The number of characters to include from this alphabet. If $minimumCount is
	     * specified, this will specify the maximum number of characters to include.
	     * @param int|null $minimumCount Optional. A minimum number of characters to include.
	     * @return self
	     */
	    public function requireLowercaseLetters(int $maximumCount = 1, ?int $minimumCount = null): self
	    {
	        return $this->addRequirement($maximumCount, RandomStringGenerator::ALPHABET_LOWERCASE, $minimumCount);
	    }
	
	    /**
	     * Requires the specified count of uppercase letter characters in generated strings.
	     * @param int $maximumCount The number of characters to include from this alphabet. If $minimumCount is
	     * specified, this will specify the maximum number of characters to include.
	     * @param int|null $minimumCount Optional. A minimum number of characters to include.
	     * @return self
	     */
	    public function requireUppercaseLetters(int $maximumCount = 1, ?int $minimumCount = null): self
	    {
	        return $this->addRequirement($maximumCount, RandomStringGenerator::ALPHABET_UPPERCASE, $minimumCount);
	    }
	
	    /**
	     * Creates a new string based on the specified requirements.
	     * @param int $length The length of the generated string, in characters. Negative lengths are treated as 0.
	     * @return string
	     * @throws InvalidArgumentException If the sum of the requirements' maximum counts exceeds $length.
	     * @throws Exception If it was not possible to gather sufficient entropy.
	     */
	    public function createString(int $length = 16): string
	    {
	        $length = max(0, $length);
	        $required = $this->maximumRequiredLength();
	        if ($required > $length) {
	            throw new InvalidArgumentException(sprintf(
	                'The requirements may include up to %d characters, which exceeds the requested length of %d.',
	                $required,
	                $length
	            ));
	        }
	
	        $input = $this->generateInputCharacterSet($length);
	
	        $string = '';
	        while ($count = count($input)) {
	            $i = random_int(0, $count - 1);
	            $string .= $input[$i];
	            array_splice($input, $i, 1);
	        }
	        return $string;
	    }
	
	    /**
	     * Gets the maximum number of characters the requirements can contribute to a generated string.
	     * Strings passed to createString() must be at least this long.
	     * @return int
	     */
	    public function maximumRequiredLength(): int
	    {
	        $total = 0;
	        foreach ($this->requirements as $requirement) {
	            $total += $requirement->maximumCount();
	        }
	        return $total;
	    }
	
	    /**
	     * Generates the input character set for random shuffling.
	     * @param int $length
	     * @return string[]
	     * @throws Exception
	     */
	    private function generateInputCharacterSet(int $length): array
	    {
	        $input = '';
	        foreach ($this->requirements as $requirement) {
	            $input .= $requirement->generate();
	        }
	
	        if ($remaining = max(0, $length - mb_strlen($input, 'UTF-8'))) {
	            $input .= $this->default->createString($remaining);
	        }
	
	        return mb_str_split($input, 1, 'UTF-8');
	    }
	
	    /**
	     * Determines if a string value satisfies the composer's requirements.
	     *
	     * A string satisfies the requirements when it is valid UTF-8, meets the minimum length, every
	     * character belongs to the default alphabet or at least one requirement's alphabet, and each
	     * requirement's character count is within its bounds.
	     *
	     * Note that when a requirement's alphabet overlaps the default alphabet, characters drawn from
	     * the default alphabet also count towards that requirement, so generated strings may exceed the
	     * requirement's maximum. Use $strictCounting = false for such configurations.
	     *
	     * @param string $string The string to test.
	     * @param int $minimumLength Specifies the minimum length required, in characters.
	     * @param bool $strictCounting Whether to require that no more than the maximum count of characters
	     * from each requirement is included.
	     * @return bool
	     */
	    public function satisfiesRequirements(string $string, int $minimumLength = 0, bool $strictCounting = true): bool
	    {
	        if (!mb_check_encoding($string, 'UTF-8')) {
	            return false;
	        }
	
	        $characters = mb_str_split($string, 1, 'UTF-8');
	        if (count($characters) < $minimumLength) {
	            return false;
	        }
	
	        $counts = array_fill(0, count($this->requirements), 0);
	        foreach ($characters as $character) {
	            $allowed = $this->default->contains($character);
	            foreach ($this->requirements as $index => $requirement) {
	                if ($requirement->contains($character)) {
	                    $counts[$index]++;
	                    $allowed = true;
	                }
	            }
	
	            if (!$allowed) {
	                return false;
	            }
	        }
	
	        foreach ($this->requirements as $index => $requirement) {
	            if ($counts[$index] < $requirement->minimumCount()) {
	                return false;
	            }
	
	            if ($strictCounting && $counts[$index] > $requirement->maximumCount()) {
	                return false;
	            }
	        }
	        return true;
	    }
	}