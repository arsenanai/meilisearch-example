<?php

declare(strict_types=1);

namespace Tests\Unit\Search;

use App\Search\EloquentStrategy;
use App\Search\MeilisearchStrategy;
use App\Search\PdoStrategy;
use App\Search\RawSqlStrategy;
use App\Search\SearchStrategy;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SearchStrategyTest extends TestCase
{
    // ------------------------------------------------------------------ //
    // Interface contract
    // ------------------------------------------------------------------ //

    /**
     * @param class-string<SearchStrategy> $class
     */
    #[DataProvider('strategyClasses')]
    public function test_each_strategy_implements_search_strategy_interface(string $class): void
    {
        $this->assertInstanceOf(SearchStrategy::class, new $class());
    }

    // ------------------------------------------------------------------ //
    // Labels
    // ------------------------------------------------------------------ //

    public function test_meilisearch_strategy_label(): void
    {
        $this->assertSame('Meilisearch', (new MeilisearchStrategy())->label());
    }

    public function test_eloquent_strategy_label(): void
    {
        $this->assertSame('Eloquent', (new EloquentStrategy())->label());
    }

    public function test_rawsql_strategy_label(): void
    {
        $this->assertSame('Raw SQL', (new RawSqlStrategy())->label());
    }

    public function test_pdo_strategy_label(): void
    {
        $this->assertSame('PDO', (new PdoStrategy())->label());
    }

    // ------------------------------------------------------------------ //
    // Timeout — all strategies must enforce the same 1 000 ms cutoff
    // ------------------------------------------------------------------ //

    /**
     * @param class-string<SearchStrategy> $class
     */
    #[DataProvider('strategyClasses')]
    public function test_each_strategy_has_1000ms_timeout(string $class): void
    {
        $this->assertSame(1_000, (new $class())->timeoutMs());
    }

    // ------------------------------------------------------------------ //
    // Data providers
    // ------------------------------------------------------------------ //

    /**
     * @return array<string, array{0: class-string<SearchStrategy>}>
     */
    public static function strategyClasses(): array
    {
        return [
            'meilisearch' => [MeilisearchStrategy::class],
            'eloquent'    => [EloquentStrategy::class],
            'rawsql'      => [RawSqlStrategy::class],
            'pdo'         => [PdoStrategy::class],
        ];
    }
}
