<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Client\Catalog;

use ArrayObject;
use Codeception\Test\Unit;
use LogicException;
use Spryker\Client\Catalog\CatalogDependencyProvider;
use Spryker\Client\Catalog\Search\ResultFormatter\RawResultFormatter;
use Spryker\Client\Search\Dependency\Plugin\QueryInterface as LegacyQueryInterface;
use Spryker\Client\Search\Dependency\Plugin\SearchStringSetterInterface;
use Spryker\Client\Search\SearchClientInterface;
use Spryker\Client\SearchExtension\Dependency\Plugin\MultiQueryExpanderPluginInterface;
use Spryker\Client\SearchExtension\Dependency\Plugin\MultiResultFormatterPluginInterface;
use Spryker\Client\SearchExtension\Dependency\Plugin\QueryExpanderPluginInterface;
use Spryker\Client\SearchExtension\Dependency\Plugin\QueryInterface;
use Spryker\Client\SearchExtension\Dependency\Plugin\ResultFormatterPluginInterface;
use Spryker\Client\SearchExtension\Dependency\Plugin\SearchTypeIdentifierInterface;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Client
 * @group Catalog
 * @group CatalogSuggestMultiSearchTest
 * Add your own group annotations below this line
 */
class CatalogSuggestMultiSearchTest extends Unit
{
    protected const string KEY_FIRST = 'first';

    protected const string KEY_SECOND = 'second';

    protected const string TYPE_PREFIX = 'type-';

    /**
     * @var \SprykerTest\Client\Catalog\CatalogClientTester
     */
    protected $tester;

    public function testCatalogSuggestMultiSearchExpandsAllQueriesWithAMultiQueryExpanderPluginInOneCall(): void
    {
        // Arrange
        $calls = new ArrayObject();
        $queryExpanderPlugin = $this->createMock(QueryExpanderPluginInterface::class);
        $multiQueryExpanderPlugin = $this->createMultiQueryExpanderPlugin($calls);
        $this->tester->setDependency(CatalogDependencyProvider::SUGGESTION_QUERY_PLUGIN, $this->createQuery());
        $this->tester->setDependency(CatalogDependencyProvider::SUGGESTION_QUERY_EXPANDER_PLUGIN_VARIANTS, []);
        $this->tester->setDependency(CatalogDependencyProvider::SUGGESTION_QUERY_EXPANDER_PLUGINS, [$queryExpanderPlugin, $multiQueryExpanderPlugin]);
        $this->tester->setDependency(CatalogDependencyProvider::SUGGESTION_RESULT_FORMATTER_PLUGIN_VARIANTS, []);
        $this->tester->setDependency(CatalogDependencyProvider::SUGGESTION_RESULT_FORMATTER_PLUGINS, []);

        $searchClientMock = $this->createMock(SearchClientInterface::class);
        $searchClientMock->expects($this->exactly(2))
            ->method('expandQuery')
            ->willReturnCallback(function (QueryInterface $searchQuery, array $queryExpanderPlugins) use ($queryExpanderPlugin): QueryInterface {
                $this->assertSame([$queryExpanderPlugin], $queryExpanderPlugins);

                return $searchQuery;
            });
        $searchClientMock->expects($this->once())
            ->method('multiSearch')
            ->willReturnCallback(function (array $searchQueries): array {
                $this->assertSame([static::KEY_FIRST, static::KEY_SECOND], array_keys($searchQueries));
                $this->assertTrue($searchQueries[static::KEY_FIRST]->isExpanded);
                $this->assertTrue($searchQueries[static::KEY_SECOND]->isExpanded);

                return [static::KEY_FIRST => [], static::KEY_SECOND => []];
            });
        $this->tester->setDependency(CatalogDependencyProvider::CLIENT_SEARCH, $searchClientMock);

        // Act
        $results = $this->tester->getClient()->catalogSuggestMultiSearch([static::KEY_FIRST => 'canon', static::KEY_SECOND => 'acer']);

        // Assert
        $this->assertSame([static::KEY_FIRST => [], static::KEY_SECOND => []], $results);
        $this->assertSame([[static::KEY_FIRST, static::KEY_SECOND]], $calls->getArrayCopy());
    }

    public function testCatalogSuggestMultiSearchExpandsEachQueryWithAllPluginsWithoutAMultiQueryExpanderPlugin(): void
    {
        // Arrange
        $queryExpanderPlugin = $this->createMock(QueryExpanderPluginInterface::class);
        $this->setUpSuggestionPlugins([$queryExpanderPlugin]);
        $searchClientMock = $this->createMock(SearchClientInterface::class);
        $searchClientMock->expects($this->exactly(2))
            ->method('expandQuery')
            ->willReturnCallback(function (QueryInterface $searchQuery, array $queryExpanderPlugins) use ($queryExpanderPlugin): QueryInterface {
                $this->assertSame([$queryExpanderPlugin], $queryExpanderPlugins);

                return $searchQuery;
            });
        $searchClientMock->expects($this->once())
            ->method('multiSearch')
            ->willReturnCallback(function (array $searchQueries, array $resultFormattersPerQuery): array {
                $this->assertSame([static::KEY_FIRST, static::KEY_SECOND], array_keys($searchQueries));
                $this->assertSame([static::KEY_FIRST => [], static::KEY_SECOND => []], $resultFormattersPerQuery);

                return [static::KEY_FIRST => ['first result'], static::KEY_SECOND => ['second result']];
            });
        $this->tester->setDependency(CatalogDependencyProvider::CLIENT_SEARCH, $searchClientMock);

        // Act
        $results = $this->tester->getClient()->catalogSuggestMultiSearch([static::KEY_FIRST => 'canon', static::KEY_SECOND => 'acer']);

        // Assert
        $this->assertSame([static::KEY_FIRST => ['first result'], static::KEY_SECOND => ['second result']], $results);
    }

    public function testCatalogSuggestMultiSearchKeepsTheQueryKeysWhenAMultiQueryExpanderPluginReturnsOtherKeys(): void
    {
        // Arrange
        $this->setUpSuggestionPlugins([$this->createPartialMultiQueryExpanderPlugin()]);
        $searchClientMock = $this->createMock(SearchClientInterface::class);
        $searchClientMock->method('expandQuery')->willReturnArgument(0);
        $searchClientMock->expects($this->once())
            ->method('multiSearch')
            ->willReturnCallback(function (array $searchQueries): array {
                $this->assertSame([static::KEY_FIRST, static::KEY_SECOND], array_keys($searchQueries));
                $this->assertTrue($searchQueries[static::KEY_FIRST]->isExpanded);
                $this->assertFalse($searchQueries[static::KEY_SECOND]->isExpanded);

                return [static::KEY_FIRST => [], static::KEY_SECOND => []];
            });
        $this->tester->setDependency(CatalogDependencyProvider::CLIENT_SEARCH, $searchClientMock);

        // Act
        $results = $this->tester->getClient()->catalogSuggestMultiSearch([static::KEY_FIRST => 'canon', static::KEY_SECOND => 'acer']);

        // Assert
        $this->assertSame([static::KEY_FIRST, static::KEY_SECOND], array_keys($results));
    }

    public function testCatalogSuggestMultiSearchFormatsAllResultsWithAMultiResultFormatterPluginInOneCall(): void
    {
        // Arrange
        $calls = new ArrayObject();
        $resultFormatterPlugin = $this->createMock(ResultFormatterPluginInterface::class);
        $resultFormatterPlugin->method('getName')->willReturn('plain');
        $multiResultFormatterPlugin = $this->createMultiResultFormatterPlugin($calls);
        $this->tester->setDependency(CatalogDependencyProvider::SUGGESTION_QUERY_PLUGIN, $this->createQuery());
        $this->tester->setDependency(CatalogDependencyProvider::SUGGESTION_QUERY_EXPANDER_PLUGIN_VARIANTS, []);
        $this->tester->setDependency(CatalogDependencyProvider::SUGGESTION_QUERY_EXPANDER_PLUGINS, []);
        $this->tester->setDependency(CatalogDependencyProvider::SUGGESTION_RESULT_FORMATTER_PLUGIN_VARIANTS, []);
        $this->tester->setDependency(CatalogDependencyProvider::SUGGESTION_RESULT_FORMATTER_PLUGINS, [$resultFormatterPlugin, $multiResultFormatterPlugin]);

        $searchClientMock = $this->createMock(SearchClientInterface::class);
        $searchClientMock->method('expandQuery')->willReturnArgument(0);
        $searchClientMock->expects($this->once())
            ->method('multiSearch')
            ->willReturnCallback(function (array $searchQueries, array $resultFormattersPerQuery) use ($resultFormatterPlugin): array {
                foreach ($resultFormattersPerQuery as $resultFormatters) {
                    $this->assertSame($resultFormatterPlugin, $resultFormatters[0]);
                    $this->assertCount(2, $resultFormatters);
                    $this->assertNotInstanceOf(MultiResultFormatterPluginInterface::class, $resultFormatters[1]);
                }
                $results = [];

                foreach ($resultFormattersPerQuery as $key => $resultFormatters) {
                    $results[$key] = ['plain' => 'p-' . $key, $resultFormatters[1]->getName() => $resultFormatters[1]->formatResult('raw-' . $key)];
                }

                return $results;
            });
        $this->tester->setDependency(CatalogDependencyProvider::CLIENT_SEARCH, $searchClientMock);

        // Act
        $results = $this->tester->getClient()->catalogSuggestMultiSearch([static::KEY_FIRST => 'canon', static::KEY_SECOND => 'acer']);

        // Assert
        $this->assertSame([
            static::KEY_FIRST => ['plain' => 'p-first', 'multi' => 'multi-raw-first'],
            static::KEY_SECOND => ['plain' => 'p-second', 'multi' => 'multi-raw-second'],
        ], $results);
        $this->assertSame([['raw-first', 'raw-second']], $calls->getArrayCopy());
    }

    public function testCatalogSuggestMultiSearchGivesAMultiQueryExpanderPluginOnlyTheQueriesItIsResolvedFor(): void
    {
        // Arrange
        $calls = new ArrayObject();
        $multiQueryExpanderPlugin = $this->createMultiQueryExpanderPlugin($calls);
        $this->tester->setDependency(CatalogDependencyProvider::SUGGESTION_QUERY_PLUGIN, $this->createTypedQuery());
        $this->tester->setDependency(CatalogDependencyProvider::SUGGESTION_QUERY_EXPANDER_PLUGIN_VARIANTS, [
            static::TYPE_PREFIX . 'canon' => [$multiQueryExpanderPlugin],
            static::TYPE_PREFIX . 'acer' => [],
        ]);
        $this->tester->setDependency(CatalogDependencyProvider::SUGGESTION_QUERY_EXPANDER_PLUGINS, []);
        $this->tester->setDependency(CatalogDependencyProvider::SUGGESTION_RESULT_FORMATTER_PLUGIN_VARIANTS, []);
        $this->tester->setDependency(CatalogDependencyProvider::SUGGESTION_RESULT_FORMATTER_PLUGINS, []);

        $searchClientMock = $this->createMock(SearchClientInterface::class);
        $searchClientMock->method('expandQuery')->willReturnArgument(0);
        $searchClientMock->expects($this->once())
            ->method('multiSearch')
            ->willReturnCallback(function (array $searchQueries): array {
                $this->assertTrue($searchQueries[static::KEY_FIRST]->isExpanded);
                $this->assertFalse($searchQueries[static::KEY_SECOND]->isExpanded);

                return [static::KEY_FIRST => [], static::KEY_SECOND => []];
            });
        $this->tester->setDependency(CatalogDependencyProvider::CLIENT_SEARCH, $searchClientMock);

        // Act
        $this->tester->getClient()->catalogSuggestMultiSearch([static::KEY_FIRST => 'canon', static::KEY_SECOND => 'acer']);

        // Assert
        $this->assertSame([[static::KEY_FIRST]], $calls->getArrayCopy());
    }

    public function testCatalogSuggestMultiSearchGivesAMultiResultFormatterPluginOnlyTheResultsOfTheQueriesItIsResolvedFor(): void
    {
        // Arrange
        $calls = new ArrayObject();
        $multiResultFormatterPlugin = $this->createMultiResultFormatterPlugin($calls);
        $this->tester->setDependency(CatalogDependencyProvider::SUGGESTION_QUERY_PLUGIN, $this->createTypedQuery());
        $this->tester->setDependency(CatalogDependencyProvider::SUGGESTION_QUERY_EXPANDER_PLUGIN_VARIANTS, []);
        $this->tester->setDependency(CatalogDependencyProvider::SUGGESTION_QUERY_EXPANDER_PLUGINS, []);
        $this->tester->setDependency(CatalogDependencyProvider::SUGGESTION_RESULT_FORMATTER_PLUGIN_VARIANTS, [
            static::TYPE_PREFIX . 'canon' => [$multiResultFormatterPlugin],
            static::TYPE_PREFIX . 'acer' => [],
        ]);
        $this->tester->setDependency(CatalogDependencyProvider::SUGGESTION_RESULT_FORMATTER_PLUGINS, []);

        $searchClientMock = $this->createMock(SearchClientInterface::class);
        $searchClientMock->method('expandQuery')->willReturnArgument(0);
        $searchClientMock->method('multiSearch')->willReturn([
            static::KEY_FIRST => [RawResultFormatter::NAME => 'raw-first'],
            static::KEY_SECOND => [RawResultFormatter::NAME => 'raw-second'],
        ]);
        $this->tester->setDependency(CatalogDependencyProvider::CLIENT_SEARCH, $searchClientMock);

        // Act
        $results = $this->tester->getClient()->catalogSuggestMultiSearch([static::KEY_FIRST => 'canon', static::KEY_SECOND => 'acer']);

        // Assert
        $this->assertSame([['raw-first']], $calls->getArrayCopy());
        $this->assertSame([static::KEY_FIRST => ['multi' => 'multi-raw-first'], static::KEY_SECOND => []], $results);
    }

    /**
     * @param array<\Spryker\Client\SearchExtension\Dependency\Plugin\QueryExpanderPluginInterface> $queryExpanderPlugins
     */
    protected function setUpSuggestionPlugins(array $queryExpanderPlugins): void
    {
        $this->tester->setDependency(CatalogDependencyProvider::SUGGESTION_QUERY_PLUGIN, $this->createQuery());
        $this->tester->setDependency(CatalogDependencyProvider::SUGGESTION_QUERY_EXPANDER_PLUGIN_VARIANTS, []);
        $this->tester->setDependency(CatalogDependencyProvider::SUGGESTION_QUERY_EXPANDER_PLUGINS, $queryExpanderPlugins);
        $this->tester->setDependency(CatalogDependencyProvider::SUGGESTION_RESULT_FORMATTER_PLUGIN_VARIANTS, []);
        $this->tester->setDependency(CatalogDependencyProvider::SUGGESTION_RESULT_FORMATTER_PLUGINS, []);
    }

    /**
     * Returns only the first query (expanded) plus a key that was not given, like a faulty project plugin.
     *
     * @throws \LogicException
     */
    protected function createPartialMultiQueryExpanderPlugin(): QueryExpanderPluginInterface
    {
        $unknownQuery = $this->createQuery();

        return new class ($unknownQuery) implements QueryExpanderPluginInterface, MultiQueryExpanderPluginInterface {
            public function __construct(protected QueryInterface $unknownQuery)
            {
            }

            public function expandQuery(QueryInterface $searchQuery, array $requestParameters = []): QueryInterface
            {
                throw new LogicException('A multi-search must not expand the queries one by one.');
            }

            public function expandQueries(array $searchQueries, array $requestParameters = []): array
            {
                $firstSearchQuery = reset($searchQueries);
                $firstSearchQuery->isExpanded = true;

                return [(string)array_key_first($searchQueries) => $firstSearchQuery, 'unknown' => $this->unknownQuery];
            }
        };
    }

    protected function createTypedQuery(): QueryInterface
    {
        return new class implements LegacyQueryInterface, SearchStringSetterInterface, SearchTypeIdentifierInterface {
            public bool $isExpanded = false;

            protected string $searchString = '';

            /**
             * @return null
             */
            public function getSearchQuery()
            {
                return null;
            }

            public function setSearchString($searchString): void
            {
                $this->searchString = $searchString;
            }

            public function getSearchType(): string
            {
                return 'type-' . $this->searchString;
            }
        };
    }

    protected function createQuery(): QueryInterface
    {
        return new class implements LegacyQueryInterface {
            public bool $isExpanded = false;

            /**
             * @return null
             */
            public function getSearchQuery()
            {
                return null;
            }
        };
    }

    protected function createMultiQueryExpanderPlugin(ArrayObject $calls): QueryExpanderPluginInterface
    {
        return new class ($calls) implements QueryExpanderPluginInterface, MultiQueryExpanderPluginInterface {
            public function __construct(protected ArrayObject $calls)
            {
            }

            public function expandQuery(QueryInterface $searchQuery, array $requestParameters = []): QueryInterface
            {
                throw new LogicException('A multi-search must not expand the queries one by one.');
            }

            public function expandQueries(array $searchQueries, array $requestParameters = []): array
            {
                $this->calls->append(array_keys($searchQueries));

                foreach ($searchQueries as $searchQuery) {
                    $searchQuery->isExpanded = true;
                }

                return $searchQueries;
            }
        };
    }

    protected function createMultiResultFormatterPlugin(ArrayObject $calls): MultiResultFormatterPluginInterface
    {
        return new class ($calls) implements MultiResultFormatterPluginInterface {
            public function __construct(protected ArrayObject $calls)
            {
            }

            public function getName(): string
            {
                return 'multi';
            }

            public function formatResult($searchResult, array $requestParameters = []): mixed
            {
                throw new LogicException('A multi-search must not format the results one by one.');
            }

            public function formatResults(array $searchResults, array $requestParameters = []): array
            {
                $this->calls->append(array_values($searchResults));

                return array_map(static fn (string $searchResult): string => 'multi-' . $searchResult, $searchResults);
            }
        };
    }
}
