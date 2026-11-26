<?php

/** @noinspection PhpUnused */

namespace Generators;

use Deprecated;
use Exception;
use InvalidArgumentException;

/**
 * Provides methods to generate cryptographically strong random strings based on an input alphabet.
 *
 * Alphabets are UTF-8 strings and are split into Unicode code points, so multibyte characters
 * (e.g. "é", "€", "😀") are treated as single characters. Lengths passed to and returned by the
 * generator are measured in code points, not bytes.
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

    /** @var string[] $alphabet The alphabet as a list of UTF-8 characters (code points). */
    private array $alphabet = [];

    /** @var array<string, true> $lookup Set of alphabet characters for membership tests. */
    private array $lookup = [];

    /**
     * The alphabet used by the generator.
     * @throws InvalidArgumentException When set to a string that is not valid UTF-8.
     */
    public private(set) string $alphabetString = '' {
        get {
            return $this->alphabetString;
        }
        set {
            if (!mb_check_encoding($value, 'UTF-8')) {
                throw new InvalidArgumentException('The alphabet must be a valid UTF-8 string.');
            }
            $this->alphabetString = $value;
            $this->alphabet = mb_str_split($value, 1, 'UTF-8');
            $this->lookup = array_fill_keys($this->alphabet, true);
        }
    }

    /**
     * Initialises a new random string generator.
     * @param string|null $alphabet The alphabet to use in string or string array form. Defaults to alphanumeric.
     * @throws InvalidArgumentException If the alphabet is not valid UTF-8.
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
     * @return string[] The alphabet used by the random string generator, as a list of UTF-8 characters.
     * @throws InvalidArgumentException If the alphabet is not valid UTF-8.
     */
    public function alphabet(?string $alphabet = null): array
    {
        if (!empty($alphabet)) {
            $this->alphabetString = $alphabet;
        }
        return $this->alphabet;
    }

    /**
     * Determines whether a single character (UTF-8 code point) is part of the generator's alphabet.
     * @param string $character The character to test.
     * @return bool
     */
    public function contains(string $character): bool
    {
        return isset($this->lookup[$character]);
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
     * @param int $length The length of the random string to generate, in characters (code points).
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
