<?php

/** @noinspection PhpUnused */

namespace Generators;

use Deprecated;
use Exception;

/**
 * Provides methods to generate cryptographically strong random strings based on an input alphabet.
 * @package Generators
 */
class RandomStringGenerator
{
    /** Specifies the alphanumeric alphabet. */
    public const string ALPHABET_ALPHANUMERIC = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';

    /** Specifies the digits alphabet. */
    public const string ALPHABET_DIGITS = '0123456789';

    /** Specifies the letters alphabet. */
    public const string ALPHABET_LETTERS = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';

    /** Specifies the lowercase letters alphabet. */
    public const string ALPHABET_LOWERCASE = 'abcdefghijklmnopqrstuvwxyz';

    /** Specifies the uppercase letters alphabet. */
    public const string ALPHABET_UPPERCASE = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    /** Specifies the uppercase hexadecimal alphabet. */
    public const string ALPHABET_HEX_UPPER = '0123456789ABCDEF';

    /** Specifies the lowercase hexadecimal alphabet. */
    public const string ALPHABET_HEX_LOWER = '0123456789abcdef';

    /** Specifies the upper and lowercase hexadecimal alphabet. */
    public const string ALPHABET_HEX = '0123456789abcdefABCDEF';

    /** Specifies the set of non-alphanumeric punctuation related characters. */
    public const string ALPHABET_PUNCTUATION = '!"#$%&\'()*+,-./:;<=>?@[\]^_`{|}~';

    /** Specifies a simplified subset of non-alphanumeric punctuation related characters. */
    public const string ALPHABET_PUNCTUATION_SIMPLE = '!#$%&*+=@^_~`';

    /** Specifies the entire printable ASCII character set. */
    public const string ALPHABET_ASCII =
        ' !"#$%&\'()*+,-./0123456789:;<=>?@ABCDEFGHIJKLMNOPQRSTUVWXYZ[\]^_`abcdefghijklmnopqrstuvwxyz{|}~';

    /** @var string[] $alphabet */
    private array $alphabet = [];

    public private(set) string $alphabetString = '' {
        get {
            return $this->alphabetString;
        }
        set {
            $this->alphabetString = $value;
            $this->alphabet = str_split($value);
        }
    }

    /**
     * Initialises a new random string generator.
     * @param string|null $alphabet The alphabet to use in string or string array form. Defaults to alphanumeric.
     */
    public function __construct(?string $alphabet = self::ALPHABET_ALPHANUMERIC)
    {
        $this->alphabet(!empty($alphabet) ? $alphabet : self::ALPHABET_ALPHANUMERIC);
    }

    /**
     * Generates a string containing one random digit character.
     * @throws Exception
     */
    public static function randomDigit(): string
    {
        return new static(static::ALPHABET_DIGITS)->createString(1);
    }

    /**
     * Generates a string containing one random punctuation character.
     * @throws Exception
     */
    public static function randomPunctuation(): string
    {
        return new static(static::ALPHABET_PUNCTUATION)->createString(1);
    }

    /**
     * Generates a string containing one random lowercase alphabet character.
     * @throws Exception
     */
    public static function randomLowercase(): string
    {
        return new static(static::ALPHABET_LOWERCASE)->createString(1);
    }

    /**
     * Generates a string containing one random uppercase alphabet character.
     * @throws Exception
     */
    public static function randomUppercase(): string
    {
        return new static(static::ALPHABET_UPPERCASE)->createString(1);
    }

    /**
     * Gets and optionally sets the random string alphabet to use.
     *
     * @param string|null $alphabet The new alphabet to use, in string or string array form.
     * @return string[] The alphabet used by the random string generator.
     */
    public function alphabet(?string $alphabet = null): array
    {
        if (!empty($alphabet)) {
            $this->alphabetString = $alphabet;
        }
        return $this->alphabet;
    }

    /**
     * Gets the alphabet string used by the generator.
     * @return string
     */
    #[Deprecated('replace with $random->alphabetString property')]
    public function getAlphabetString(): string
    {
        return $this->alphabetString;
    }

    /**
     * Generates a random string using the generator's alphabet.
     * @param int $length The length of the random string to generate.
     * @return string The random string.
     * @throws Exception If it was not possible to gather sufficient entropy.
     */
    public function createString(int $length = 16): string
    {
        if ($length < 1) {
            return '';
        }

        // random_int() draws uniformly from the CSPRNG without modulo bias,
        // so every character in the alphabet is equally likely.
        $maxIndex = count($this->alphabet) - 1;

        $string = '';
        for ($i = 0; $i < $length; $i++) {
            $string .= $this->alphabet[random_int(0, $maxIndex)];
        }
        return $string;
    }

    /**
     * Generates a random string using the specified alphabet.
     * @param int $length The length of the random string to generate.
     * @param string|null $alphabet The alphabet to use to generate the string.
     * @return string The random string.
     * @throws Exception
     */
    public static function generate(int $length = 16, ?string $alphabet = self::ALPHABET_ALPHANUMERIC): string
    {
        $random = new self($alphabet);
        return $random->createString($length);
    }

    /**
     * Determines the theoretical number of bits of entropy in a random string for a specified length.
     *
     * @param int $length The length of the random string being generated.
     * @return float
     */
    public function calculateEntropyBits(int $length = 16): float
    {
        return (log(count($this->alphabet)) / log(2)) * $length;
    }
}
