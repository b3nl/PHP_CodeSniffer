<?php

declare(strict_types=1);

namespace BestIt\CodeSniffer\Helper;

/**
 * One top-level use statement of a file as it is written: a single or a group statement.
 *
 * @author b3nl <code@b3nl.de>
 * @package BestIt\CodeSniffer\Helper
 */
final readonly class ImportStatement
{
    /**
     * ImportStatement constructor.
     *
     * @param int $usePointer The pointer of the use keyword.
     * @param int $semicolonPointer The pointer of the semicolon ending the statement.
     * @param string $type One of the UseStatement::TYPE_* constants of Slevomat.
     * @param string $sortKey The imported name; for a group, its prefix and body without the "{".
     * @param string $content The original text of the statement from the use keyword to the semicolon.
     */
    public function __construct(
        private int $usePointer,
        private int $semicolonPointer,
        private string $type,
        private string $sortKey,
        private string $content,
    ) {
    }

    /**
     * Returns the original text of the statement from the use keyword to the semicolon.
     *
     * @return string
     */
    public function getContent(): string
    {
        return $this->content;
    }

    /**
     * Returns the pointer of the semicolon ending the statement.
     *
     * @return int
     */
    public function getSemicolonPointer(): int
    {
        return $this->semicolonPointer;
    }

    /**
     * Returns the imported name; for a group, its prefix and body without the "{".
     *
     * @return string
     */
    public function getSortKey(): string
    {
        return $this->sortKey;
    }

    /**
     * Returns one of the UseStatement::TYPE_* constants of Slevomat.
     *
     * @return string
     */
    public function getType(): string
    {
        return $this->type;
    }

    /**
     * Returns the pointer of the use keyword.
     *
     * @return int
     */
    public function getUsePointer(): int
    {
        return $this->usePointer;
    }
}
