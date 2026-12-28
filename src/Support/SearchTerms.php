<?php

declare(strict_types=1);

namespace Magna\Docs\Support;

/**
 * Turns what a reader typed into the words the public search looks for.
 *
 * Words are lower-cased, common filler words are dropped (so a full question
 * like "how to install lekha on android" searches for install, lekha and
 * android), and each word is turned into a LIKE pattern with `%` and `_`
 * escaped. The escape character is `!` rather than a backslash because
 * MySQL, PostgreSQL and SQLite only agree on an explicit `ESCAPE '!'`.
 */
final class SearchTerms
{
    /** The escape character that goes with `LIKE ? ESCAPE '!'`. */
    public const ESCAPE = '!';

    private const MAX_TERMS = 8;

    private const FILLER = [
        'a', 'an', 'and', 'any', 'are', 'as', 'at', 'be', 'by', 'can', 'could', 'did', 'do', 'does',
        'for', 'from', 'get', 'how', 'i', 'in', 'is', 'it', 'its', 'me', 'my', 'of', 'on', 'or',
        'should', 'so', 'that', 'the', 'there', 'this', 'to', 'was', 'we', 'what', 'when', 'where',
        'which', 'who', 'why', 'will', 'with', 'would', 'you', 'your',
    ];

    /**
     * @param  list<string>  $words  Lower-cased, de-duplicated search words.
     */
    private function __construct(private readonly array $words) {}

    public static function from(string $query): self
    {
        $all = [];

        foreach (preg_split('/\s+/u', mb_strtolower(trim($query)), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $token) {
            $word = trim($token, " \t\n\r\0\x0B.,;:!?\"'`()[]{}<>");

            if ($word !== '') {
                $all[$word] = $word;
            }
        }

        $meaningful = array_filter($all, fn (string $word): bool => ! in_array($word, self::FILLER, true));

        // A query made only of filler words ("how to") still searches for them.
        $words = array_values($meaningful !== [] ? $meaningful : $all);

        return new self(array_slice($words, 0, self::MAX_TERMS));
    }

    /**
     * @return list<string>
     */
    public function words(): array
    {
        return $this->words;
    }

    public function isEmpty(): bool
    {
        return $this->words === [];
    }

    /** The whole phrase as typed (minus filler), used to favour an exact phrase hit. */
    public function phrase(): string
    {
        return implode(' ', $this->words);
    }

    /** `%word%` with the LIKE wildcards in the word made literal. */
    public static function pattern(string $word): string
    {
        return '%'.str_replace(
            [self::ESCAPE, '%', '_'],
            [self::ESCAPE.self::ESCAPE, self::ESCAPE.'%', self::ESCAPE.'_'],
            $word,
        ).'%';
    }
}
