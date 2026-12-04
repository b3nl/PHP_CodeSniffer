<?php

declare(strict_types=1);

namespace BestIt\Sniffs\Formatting;

use BestIt\CodeSniffer\CodeError;
use BestIt\CodeSniffer\CodeWarning;
use BestIt\CodeSniffer\Helper\ImportStatement;
use BestIt\CodeSniffer\Helper\UseStatementHelper;
use BestIt\Sniffs\AbstractSniff;
use SlevomatCodingStandard\Helpers\NamespaceHelper;
use SlevomatCodingStandard\Helpers\UseStatement;

use function array_map;
use function count;
use function end;
use function explode;
use function implode;
use function min;
use function reset;
use function strcasecmp;
use function usort;

use const T_OPEN_TAG;

/**
 * Checks if the use statements are sorted alphabetically by PSR-12 Standard.
 *
 * Group use statements are sorted like Pint's ordered_imports does (by their prefix and body) and are moved as they
 * are written.
 *
 * @author blange <bjoern.lange@bestit-online.de>
 * @package BestIt\Sniffs\Formatting
 */
class AlphabeticallySortedUsesSniff extends AbstractSniff
{
    /**
     * You MUST provide your imports in alphabetically order, PSR-12 compatible.
     */
    public const CODE_INCORRECT_ORDER = 'IncorrectlyOrderedUses';

    /**
     * The found import statements in file order.
     *
     * @var ImportStatement[]
     */
    private array $importStatements;

    /**
     * Returns true if we have use statements.
     *
     * @return bool
     */
    protected function areRequirementsMet(): bool
    {
        return (bool) $this->importStatements = UseStatementHelper::getImportStatements(
            $this->getFile(),
            $this->getStackPos(),
        );
    }

    /**
     * Will removing a compare marker for the given import statements.
     *
     * @param ImportStatement $prevStatement
     * @param ImportStatement $nextStatement
     *
     * @return int 1 <=> -1 To move statements in a direction.
     */
    private function compareImportStatements(ImportStatement $prevStatement, ImportStatement $nextStatement): int
    {
        $callbacks = [
            'compareImportStatementsByType',
            'compareImportStatementsByContent',
            // This will return something in any case!
            'compareImportStatementsByNamespaceCount',
        ];

        foreach ($callbacks as $callback) {
            $compared = $this->$callback($prevStatement, $nextStatement);

            if ($compared !== null) {
                return $compared;
            }
        }
    }

    /**
     * Compares the given import statements by their sort key, part by part.
     *
     * @SuppressWarnings(PHPMD.UnusedPrivateMethod)
     *
     * @param ImportStatement $prevStatement
     * @param ImportStatement $nextStatement
     *
     * @return int|null 1 <=> -1 To move statements in a direction.
     */
    private function compareImportStatementsByContent(
        ImportStatement $prevStatement,
        ImportStatement $nextStatement,
    ): ?int {
        $compareByContent = null;

        $prevParts = explode(NamespaceHelper::NAMESPACE_SEPARATOR, $prevStatement->getSortKey());
        $nextParts = explode(NamespaceHelper::NAMESPACE_SEPARATOR, $nextStatement->getSortKey());

        $minPartsCount = min(count($prevParts), count($nextParts));

        for ($i = 0; $i < $minPartsCount; ++$i) {
            $comparison = strcasecmp($prevParts[$i], $nextParts[$i]);

            if ($comparison) {
                $compareByContent = $comparison;
                break;
            }
        }

        return $compareByContent;
    }

    /**
     * The shorted usage comes at top.
     *
     * @SuppressWarnings(PHPMD.UnusedPrivateMethod)
     *
     * @param ImportStatement $prevStatement
     * @param ImportStatement $nextStatement
     *
     * @return int 1 <=> -1 To move statements in a direction.
     */
    private function compareImportStatementsByNamespaceCount(
        ImportStatement $prevStatement,
        ImportStatement $nextStatement,
    ): int {
        $aNameParts = explode(NamespaceHelper::NAMESPACE_SEPARATOR, $prevStatement->getSortKey());
        $bNameParts = explode(NamespaceHelper::NAMESPACE_SEPARATOR, $nextStatement->getSortKey());

        return count($aNameParts) <=> count($bNameParts);
    }

    /**
     * Classes to the top, functions next, constants last.
     *
     * @SuppressWarnings(PHPMD.UnusedPrivateMethod)
     *
     * @param ImportStatement $prevStatement
     * @param ImportStatement $nextStatement
     *
     * @return int|null 1 <=> -1 To move statements in a direction.
     */
    private function compareImportStatementsByType(
        ImportStatement $prevStatement,
        ImportStatement $nextStatement,
    ): ?int {
        $comparedByType = null;

        if ($prevStatement->getType() !== $nextStatement->getType()) {
            $order = [
                UseStatement::TYPE_CLASS => 1,
                UseStatement::TYPE_FUNCTION => 2,
                UseStatement::TYPE_CONSTANT => 3,
            ];

            $comparedByType = $order[$prevStatement->getType()] <=> $order[$nextStatement->getType()];
        }

        return $comparedByType;
    }

    /**
     * Sorts the statements and writes them back in place of the old block, each as it was written.
     *
     * @param CodeWarning $error
     *
     * @return void
     */
    protected function fixDefaultProblem(CodeWarning $error): void
    {
        // Satisfy phpmd
        unset($error);

        $file = $this->getFile();
        $firstUsePointer = reset($this->importStatements)->getUsePointer();

        $file->fixer->beginChangeset();

        $this->removeOldImportStatements($firstUsePointer);

        $file->fixer->addContent($firstUsePointer, $this->getNewImportStatements());

        $file->fixer->endChangeset();
    }

    /**
     * Returns the sorted statements as a string for fixing.
     *
     * @return string
     */
    private function getNewImportStatements(): string
    {
        $importStatements = $this->importStatements;

        usort($importStatements, $this->compareImportStatements(...));

        return implode(
            $this->getFile()->eolChar,
            array_map(
                static fn (ImportStatement $importStatement): string => $importStatement->getContent(),
                $importStatements,
            ),
        );
    }

    /**
     * Checks if the uses are in the correct order.
     *
     * @throws CodeError
     *
     * @return void
     */
    protected function processToken(): void
    {
        $prevStatement = null;

        foreach ($this->importStatements as $importStatement) {
            if ($prevStatement && ($this->compareImportStatements($prevStatement, $importStatement) > 0)) {
                $exception = new CodeError(
                    static::CODE_INCORRECT_ORDER,
                    'Use statements should be sorted alphabetically. The first wrong one is %s.',
                    $importStatement->getUsePointer(),
                );

                $exception
                    ->setPayload([$importStatement->getSortKey()])
                    ->isFixable(true);

                throw $exception;
            }

            $prevStatement = $importStatement;
        }
    }

    /**
     * Registers the tokens that this sniff wants to listen for.
     *
     * An example return value for a sniff that wants to listen for whitespace
     * and any comments would be:
     *
     * <code>
     *    return array(
     *            T_WHITESPACE,
     *            T_DOC_COMMENT,
     *            T_COMMENT,
     *           );
     * </code>
     *
     * @return int[]
     */
    public function register(): array
    {
        return [T_OPEN_TAG];
    }

    /**
     * Removes the old statements and everything between them.
     *
     * @param int $firstUsePointer
     *
     * @return void
     */
    private function removeOldImportStatements(int $firstUsePointer): void
    {
        $file = $this->getFile();
        $lastSemicolonPointer = end($this->importStatements)->getSemicolonPointer();

        for ($i = $firstUsePointer; $i <= $lastSemicolonPointer; $i++) {
            $file->fixer->replaceToken($i, '');
        }
    }
}
