<?php
	namespace Generators;
	
	use Exception;
	use InvalidArgumentException;
	
	/**
	 * Specifies a requirement for a random string composition.
	 * @package Generators
	 */
	class RandomStringRequirement
	{
	    private int $maximumCount;
	    private int $minimumCount;
	    private RandomStringGenerator $generator;
	
	    /**
	     * @param int $maximumCount The maximum number of characters to include. Values below 1 are treated as 1.
	     * @param string $alphabet The alphabet to require characters from.
	     * @param int|null $minimumCount The minimum number of characters to include. Defaults to $maximumCount,
	     * and is clamped between 0 and $maximumCount.
	     * @throws InvalidArgumentException If the alphabet is empty or not valid UTF-8.
	     */
	    public function __construct(int $maximumCount, string $alphabet, ?int $minimumCount = null)
	    {
	        $this->maximumCount = max(1, $maximumCount);
	        $this->minimumCount = max(0, min($this->maximumCount, $minimumCount ?? $this->maximumCount));
	        $this->generator = new RandomStringGenerator($alphabet);
	    }
	
	    /**
	     * Gets the maximum number of characters to require from this alphabet.
	     * @return int
	     */
	    public function maximumCount(): int
	    {
	        return $this->maximumCount;
	    }
	
	    /**
	     * Gets the minimum number of characters to require from this alphabet.
	     * @return int
	     */
	    public function minimumCount(): int
	    {
	        return $this->minimumCount;
	    }
	
	    /**
	     * Generates the required number of characters for the requirement.
	     * @return string
	     * @throws Exception
	     */
	    public function generate(): string
	    {
	        $count = random_int($this->minimumCount, $this->maximumCount);
	        return $this->generator->createString($count);
	    }
	
	    /**
	     * Determines whether a single character (UTF-8 code point) is part of the requirement's alphabet.
	     * @param string $character
	     * @return bool
	     */
	    public function contains(string $character): bool
	    {
	        return $this->generator->contains($character);
	    }
	
	    /**
	     * Determines the number of characters found in the requirement's alphabet.
	     * @param string $string A UTF-8 string.
	     * @return int
	     */
	    public function matchedCount(string $string): int
	    {
	        $count = 0;
	        foreach (mb_str_split($string, 1, 'UTF-8') as $character) {
	            if ($this->generator->contains($character)) {
	                $count++;
	            }
	        }
	        return $count;
	    }
	}