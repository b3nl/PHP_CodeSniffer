<?php

declare(strict_types=1);

namespace BestIt\CodeSniffer\Helper;

use PHP_CodeSniffer\Files\File;
use SlevomatCodingStandard\Helpers\UseStatement;
use SlevomatCodingStandard\Helpers\UseStatementHelper as BaseHelper;

use function array_diff;
use function ltrim;
use function rtrim;
use function strtolower;

use const T_AS;
use const T_CLOSE_TAG;
use const T_CLOSE_USE_GROUP;
use const T_COMMA;
use const T_NAMESPACE;
use const T_OPEN_PARENTHESIS;
use const T_OPEN_TAG;
use const T_OPEN_USE_GROUP;
use const T_SEMICOLON;
use const T_USE;

/**
 * Helper for use statements.
 *
 * @author blange <bjoern.lange@bestit-online.de>
 * @package BestIt\CodeSniffer\Helper
 */
class UseStatementHelper extends BaseHelper
{
    /**
     * Creates the import statement from the given use keyword to the given semicolon.
     *
     * @param File $file
     * @param int $usePointer
     * @param int $semicolonPointer
     *
     * @return ImportStatement
     */
    private static function createImportStatement(File $file, int $usePointer, int $semicolonPointer): ImportStatement
    {
        $tokens = $file->getTokens();
        $namePointer = TokenHelper::findNextEffective($file, $usePointer + 1);
        $type = match (strtolower($tokens[$namePointer]['content'])) {
            'const' => UseStatement::TYPE_CONSTANT,
            'function' => UseStatement::TYPE_FUNCTION,
            default => UseStatement::TYPE_CLASS,
        };

        if ($type !== UseStatement::TYPE_CLASS) {
            $namePointer = TokenHelper::findNextEffective($file, $namePointer + 1);
        }

        return new ImportStatement(
            $usePointer,
            $semicolonPointer,
            $type,
            self::getSortKey($file, $namePointer, $semicolonPointer),
            $file->getTokensAsString($usePointer, $semicolonPointer - $usePointer + 1),
        );
    }

    /**
     * Returns the pointer of the first import after the given pointer, before the next open tag.
     *
     * @param File $file
     * @param int $startPointer
     *
     * @return int|null
     */
    private static function findFirstImportPointer(File $file, int $startPointer): ?int
    {
        $tokens = $file->getTokens();
        $pointer = $startPointer;

        do {
            $pointer = TokenHelper::findNext($file, [T_OPEN_TAG, T_USE], $pointer + 1);
        } while ($pointer !== null && $tokens[$pointer]['code'] === T_USE && !self::isTopLevelImport($file, $pointer));

        return $pointer !== null && $tokens[$pointer]['code'] === T_USE ? $pointer : null;
    }

    /**
     * Returns the pointer of the import right after the given statement end, with only whitespace or comments between.
     *
     * @param File $file
     * @param int $semicolonPointer
     *
     * @return int|null
     */
    private static function findFollowingImportPointer(File $file, int $semicolonPointer): ?int
    {
        $nextPointer = TokenHelper::findNextEffective($file, $semicolonPointer + 1);

        return $nextPointer !== null && $file->getTokens()[$nextPointer]['code'] === T_USE ? $nextPointer : null;
    }

    /**
     * Returns the pointer of the semicolon ending the given use statement, or null if it has none (yet).
     *
     * @param File $file
     * @param int $usePointer
     *
     * @return int|null
     */
    private static function findSemicolonPointer(File $file, int $usePointer): ?int
    {
        $endPointer = TokenHelper::findNext($file, [T_CLOSE_TAG, T_SEMICOLON], $usePointer + 1);

        return $endPointer !== null && $file->getTokens()[$endPointer]['code'] === T_SEMICOLON ? $endPointer : null;
    }

    /**
     * Returns the import statements of the block after the given pointer, as written and in file order.
     *
     * The block is the first top-level use statement (single or group statement, function and const ones included)
     * and the ones right after it, with only whitespace or comments between them: the fixer may rewrite the whole
     * block without touching code. Trait uses in class bodies and closure uses are no import statements.
     *
     * @param File $file
     * @param int $startPointer
     *
     * @return ImportStatement[]
     */
    public static function getImportStatements(File $file, int $startPointer): array
    {
        $statements = [];
        $usePointer = self::findFirstImportPointer($file, $startPointer);

        while ($usePointer !== null && ($semicolonPointer = self::findSemicolonPointer($file, $usePointer)) !== null) {
            $statements[] = self::createImportStatement($file, $usePointer, $semicolonPointer);
            $usePointer = self::findFollowingImportPointer($file, $semicolonPointer);
        }

        return $statements;
    }

    /**
     * Returns the imported name starting at the given pointer; for a group, its prefix and body without the "{".
     *
     * The group body stays as written (whitespace included), so the key orders like Pint's ordered_imports: a
     * group on one line by its first member, a group over several lines before its prefix's other statements.
     *
     * @param File $file
     * @param int $namePointer
     * @param int $semicolonPointer
     *
     * @return string
     */
    private static function getSortKey(File $file, int $namePointer, int $semicolonPointer): string
    {
        $tokens = $file->getTokens();
        $groupClosePointer = TokenHelper::findNext($file, T_CLOSE_USE_GROUP, $namePointer, $semicolonPointer);
        $endPointer = $groupClosePointer !== null
            ? $groupClosePointer + 1
            : TokenHelper::findNext($file, [T_AS, T_COMMA, T_SEMICOLON], $namePointer);
        $sortKey = '';

        for ($pointer = $namePointer; $pointer < $endPointer; ++$pointer) {
            if ($tokens[$pointer]['code'] !== T_OPEN_USE_GROUP) {
                $sortKey .= $tokens[$pointer]['content'];
            }
        }

        return ltrim(rtrim($sortKey), '\\');
    }

    /**
     * Returns the type for the given use statement.
     *
     * @param File $file
     * @param UseStatement $useStatement
     *
     * @return string
     */
    public static function getType(File $file, UseStatement $useStatement): string
    {
        // Satisfy php md
        unset($file);

        $type = $useStatement->getType();

        return $type;
    }

    /**
     * Returns the type name for the given use statement.
     *
     * @param File $file
     * @param UseStatement $useStatement
     *
     * @return string
     */
    public static function getTypeName(File $file, UseStatement $useStatement): string
    {
        return UseStatement::getTypeName(static::getType($file, $useStatement)) ?? '';
    }

    /**
     * Is the given use keyword an import at file or namespace level (not a trait use, not a closure use)?
     *
     * @param File $file
     * @param int $usePointer
     *
     * @return bool
     */
    private static function isTopLevelImport(File $file, int $usePointer): bool
    {
        $tokens = $file->getTokens();
        $nextPointer = TokenHelper::findNextEffective($file, $usePointer + 1);

        return !array_diff($tokens[$usePointer]['conditions'], [T_NAMESPACE]) &&
            $tokens[$nextPointer]['code'] !== T_OPEN_PARENTHESIS;
    }
}
