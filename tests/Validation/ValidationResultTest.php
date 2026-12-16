<?php

declare(strict_types=1);

namespace Neos\JsonSchema\Tests\Validation;

use Neos\JsonSchema\StringSchema;
use Neos\JsonSchema\Validation\IssueCode;
use Neos\JsonSchema\Validation\ValidationFailedException;
use Neos\JsonSchema\Validation\ValidationResult;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ValidationResult::class)]
#[CoversClass(ValidationFailedException::class)]
final class ValidationResultTest extends TestCase
{
    /**
     * Asking the result this question also consumes it, so `$schema->validate($v)->throwIfInvalid()` satisfies the
     * `#[\NoDiscard]` on `validate()` — which is what makes the one-liner honest rather than a discarded result.
     */
    public function test_throwIfInvalid_returnsForAValidValue(): void
    {
        $result = StringSchema::create(minLength: 1)->validate('ada');
        $result->throwIfInvalid();

        self::assertTrue($result->valid);
    }

    public function test_throwIfInvalid_throwsWithTheIssuesForAnInvalidValue(): void
    {
        $result = StringSchema::create(minLength: 1, pattern: '^[a-z]+$')->validate('');

        try {
            $result->throwIfInvalid();
            self::fail('expected the validation to be raised');
        } catch (ValidationFailedException $exception) {
            self::assertSame([IssueCode::TooShort->value], $exception->issues->codes());
            self::assertStringContainsString('Validation failed:', $exception->getMessage());
        }
    }

    public function test_because_carriesOneIssueAtTheRoot(): void
    {
        $exception = ValidationFailedException::because('Not a valid JSON document');

        $issues = $exception->issues->toArray();
        self::assertCount(1, $issues);
        self::assertSame([], $issues[0]->path);
        self::assertSame('invalid_value', $issues[0]->code);
        self::assertSame('Not a valid JSON document', $issues[0]->message);
        self::assertStringContainsString('Not a valid JSON document', $exception->getMessage());
    }

    public function test_because_takesACode(): void
    {
        self::assertSame([IssueCode::InvalidPattern->value], ValidationFailedException::because('nope', IssueCode::InvalidPattern)->issues->codes());
    }

    /**
     * It reports an argument that is not a valid value, which is what an `\InvalidArgumentException` means.
     */
    public function test_itIsAnInvalidArgumentException(): void
    {
        self::assertInstanceOf(\InvalidArgumentException::class, ValidationFailedException::because('nope'));
    }
}
