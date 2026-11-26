# Changelog

## Unreleased (0.7.0)

### Breaking changes

- `RandomStringComposer::createString()` throws `InvalidArgumentException` when the sum of the requirements' maximum counts exceeds the requested length. It previously returned a string longer than requested.
- Alphabets must be valid UTF-8; otherwise `InvalidArgumentException` is thrown.
- Alphabets are split into Unicode code points rather than bytes, and lengths are measured in characters. Behaviour for ASCII alphabets is unchanged.
- `ext-mbstring` is now required.

### Security

- `RandomStringGenerator::createString()` no longer has modulo bias. Characters were previously chosen with `random byte % alphabet length`, which made some characters more likely than others (e.g. `0`–`7` were 25% more likely in the alphanumeric alphabet) and made characters past the 256th unreachable.

### Fixed

- `RandomStringComposer::satisfiesRequirements()` no longer rejects valid strings when the default alphabet overlaps a requirement alphabet.
- `RandomStringComposer::satisfiesRequirements()` no longer accepts disallowed characters when requirement alphabets overlap each other.
- README examples called the static `generate()` on an instance, which silently ignored the instance's alphabet.

### Added

- `RandomStringGenerator::contains()` and `RandomStringRequirement::contains()`.
- `RandomStringComposer::maximumRequiredLength()`.
