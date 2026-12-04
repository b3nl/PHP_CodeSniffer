<?php

declare(strict_types=1);

namespace BestIt\CodeSniffer\Helper;

use PHP_CodeSniffer\Files\File;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SlevomatCodingStandard\Helpers\UseStatement;
use SlevomatCodingStandard\Helpers\UseStatementHelper as BaseHelper;

use function array_map;
use function mt_rand;

use const DIRECTORY_SEPARATOR;
use const T_OPEN_TAG;
use const T_SEMICOLON;
use const T_USE;

/**
 * Tests UseStatementHelper.
 *
 * @author blange <bjoern.lange@bestit-online.de>
 * @package BestIt\CodeSniffer\Helper
 */
class UseStatementHelperTest extends TestCase
{
    use FileHelperTrait;

    /**
     * Returns the import statements of the given fixture after the given pointer.
     *
     * @param string $fixture
     * @param int $startPointer
     *
     * @return ImportStatement[]
     */
    private function getImportStatementsOfFixture(string $fixture, int $startPointer = 0): array
    {
        $this->file = $this->getFile(
            __DIR__ . DIRECTORY_SEPARATOR . 'Fixtures/UseStatementHelper' . DIRECTORY_SEPARATOR . $fixture,
        );

        return UseStatementHelper::getImportStatements($this->file, $startPointer);
    }

    /**
     * Returns the sort keys of the import statements of the given fixture after the given pointer.
     *
     * @param string $fixture
     * @param int $startPointer
     *
     * @return string[]
     */
    private function getSortKeysOfFixture(string $fixture, int $startPointer = 0): array
    {
        return array_map(
            static fn (ImportStatement $statement): string => $statement->getSortKey(),
            $this->getImportStatementsOfFixture($fixture, $startPointer),
        );
    }

    /**
     * Returns values to check the type getters.
     *
     * @return array
     */
    public static function getTypeAsserts(): array
    {
        return [
            UseStatement::TYPE_CONSTANT => [UseStatement::TYPE_CONSTANT, 'const'],
            UseStatement::TYPE_CLASS => [UseStatement::TYPE_CLASS, ''],
            UseStatement::TYPE_FUNCTION => [UseStatement::TYPE_FUNCTION, 'function'],
        ];
    }

    public static function getTypeOnlyAsserts(): array
    {
        return [
            UseStatement::TYPE_CONSTANT => [UseStatement::TYPE_CONSTANT],
            UseStatement::TYPE_CLASS => [UseStatement::TYPE_CLASS],
            UseStatement::TYPE_FUNCTION => [UseStatement::TYPE_FUNCTION],
        ];
    }

    /**
     * Checks that a statement written after the start pointer is collected only.
     *
     * @return void
     */
    public function testGetImportStatementsAfterTheStartPointer(): void
    {
        $firstStatement = $this->getImportStatementsOfFixture('ImportStatements.php')[0];

        static::assertSame(
            [
                'App\\Repositories\\WebhookRepository',
                'Illuminate\\Support\\collect, now}',
                'PHP_EOL',
                'App\\Support\\ First}',
            ],
            array_map(
                static fn (ImportStatement $statement): string => $statement->getSortKey(),
                $this->getImportStatementsOfFixture('ImportStatements.php', $firstStatement->getSemicolonPointer()),
            ),
        );
    }

    /**
     * Checks that the statements keep their text and point to their use keyword and semicolon.
     *
     * @return void
     */
    public function testGetImportStatementsKeepsTheWrittenStatements(): void
    {
        $statements = $this->getImportStatementsOfFixture('ImportStatements.php');
        $tokens = $this->file->getTokens();

        static::assertSame(
            [
                'use \\App\\Models\\{Monitor, Webhook};',
                'use App\\Repositories\\WebhookRepository as Repository;',
                'use FUNCTION Illuminate\\Support\\{collect, now};',
                'use const PHP_EOL, E_ALL;',
                'use App\\Support\\ {First};',
            ],
            array_map(static fn (ImportStatement $statement): string => $statement->getContent(), $statements),
        );

        foreach ($statements as $statement) {
            static::assertSame(T_USE, $tokens[$statement->getUsePointer()]['code']);
            static::assertSame(T_SEMICOLON, $tokens[$statement->getSemicolonPointer()]['code']);
        }
    }

    /**
     * Checks the kinds and sort keys (a group without its "{") without trait, closure and later namespace uses.
     *
     * @return void
     */
    public function testGetImportStatementsKindsAndSortKeys(): void
    {
        static::assertSame(
            [
                [UseStatement::TYPE_CLASS, 'App\\Models\\Monitor, Webhook}'],
                [UseStatement::TYPE_CLASS, 'App\\Repositories\\WebhookRepository'],
                [UseStatement::TYPE_FUNCTION, 'Illuminate\\Support\\collect, now}'],
                [UseStatement::TYPE_CONSTANT, 'PHP_EOL'],
                [UseStatement::TYPE_CLASS, 'App\\Support\\ First}'],
            ],
            array_map(
                static fn (ImportStatement $statement): array => [$statement->getType(), $statement->getSortKey()],
                $this->getImportStatementsOfFixture('ImportStatements.php'),
            ),
        );
    }

    /**
     * Checks that trait and closure uses before the imports are skipped.
     *
     * @return void
     */
    public function testGetImportStatementsSkipsTraitAndClosureUses(): void
    {
        static::assertSame(
            ['B\\Second', 'A\\First'],
            $this->getSortKeysOfFixture('ImportsAfterTraitAndClosureUses.php'),
        );
    }

    /**
     * Checks that a statement without its semicolon (a file being typed) ends the block instead of failing.
     *
     * @return void
     */
    public function testGetImportStatementsStopsAtAnUnterminatedStatement(): void
    {
        static::assertSame(['B\\Second'], $this->getSortKeysOfFixture('UnterminatedImport.php'));
    }

    /**
     * Checks that the block ends before code between two imports, so the fixer never removes that code.
     *
     * @return void
     */
    public function testGetImportStatementsStopsAtCode(): void
    {
        static::assertSame(['B\\Second'], $this->getSortKeysOfFixture('CodeBetweenImports.php'));
    }

    /**
     * Checks that an open tag before any import ends the search, and that the imports after it belong to that tag.
     *
     * @return void
     */
    public function testGetImportStatementsStopsAtTheNextOpenTag(): void
    {
        static::assertSame([], $this->getSortKeysOfFixture('TwoOpenTags.php'));
        static::assertSame(
            ['A\\First'],
            $this->getSortKeysOfFixture('TwoOpenTags.php', TokenHelper::findNext($this->file, T_OPEN_TAG, 1)),
        );
    }

    /**
     * Checks if the correct value is returned.
     *
     * @param string $type
     *
     * @return void
     */
    #[DataProvider('getTypeOnlyAsserts')]
    public function testGetType(string $type): void
    {
        $useStatement = new UseStatement(
            'bar',
            'foo\\bar',
            mt_rand(1, 1000),
            $type,
            null,
        );

        static::assertSame(
            $type,
            UseStatementHelper::getType($this->createStub(File::class), $useStatement),
        );
    }

    /**
     * Checks if the correct value is returned.
     *
     * @param string $type
     * @param string $name The name which should be used in php codes for uses.
     *
     * @return void
     */
    #[DataProvider('getTypeAsserts')]
    public function testGetTypeName(string $type, string $name): void
    {
        $useStatement = new UseStatement(
            'bar',
            'foo\\bar',
            mt_rand(1, 1000),
            $type,
            null,
        );

        static::assertSame(
            $name,
            UseStatementHelper::getTypeName($this->createStub(File::class), $useStatement),
        );
    }

    /**
     * Checks the type of the helper.
     *
     * @return void
     */
    public function testType(): void
    {
        $testedObject = new UseStatementHelper();

        static::assertInstanceOf(BaseHelper::class, $testedObject);
    }
}
