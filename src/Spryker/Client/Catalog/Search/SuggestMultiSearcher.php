<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Client\Catalog\Search;

use Spryker\Client\Catalog\PluginResolver\QueryExpanderPluginResolverInterface;
use Spryker\Client\Catalog\PluginResolver\ResultFormatterPluginResolverInterface;
use Spryker\Client\Catalog\Search\ResultFormatter\RawResultFormatter;
use Spryker\Client\Search\Dependency\Plugin\SearchStringSetterInterface;
use Spryker\Client\Search\SearchClientInterface;
use Spryker\Client\SearchExtension\Dependency\Plugin\MultiQueryExpanderPluginInterface;
use Spryker\Client\SearchExtension\Dependency\Plugin\MultiResultFormatterPluginInterface;
use Spryker\Client\SearchExtension\Dependency\Plugin\QueryInterface;

readonly class SuggestMultiSearcher implements SuggestMultiSearcherInterface
{
    /**
     * @param array<string, array<\Spryker\Client\SearchExtension\Dependency\Plugin\QueryExpanderPluginInterface>> $suggestionQueryExpanderPluginVariants
     * @param array<\Spryker\Client\SearchExtension\Dependency\Plugin\QueryExpanderPluginInterface> $suggestionQueryExpanderPlugins
     * @param array<string, array<\Spryker\Client\SearchExtension\Dependency\Plugin\ResultFormatterPluginInterface>> $suggestionResultFormatterPluginVariants
     * @param array<\Spryker\Client\SearchExtension\Dependency\Plugin\ResultFormatterPluginInterface> $suggestionResultFormatterPlugins
     */
    public function __construct(
        protected SearchClientInterface $searchClient,
        protected QueryInterface $suggestSearchQueryPlugin,
        protected QueryExpanderPluginResolverInterface $queryExpanderPluginResolver,
        protected ResultFormatterPluginResolverInterface $resultFormatterPluginResolver,
        protected array $suggestionQueryExpanderPluginVariants,
        protected array $suggestionQueryExpanderPlugins,
        protected array $suggestionResultFormatterPluginVariants,
        protected array $suggestionResultFormatterPlugins,
    ) {
    }

    /**
     * {@inheritDoc}
     *
     * @param array<string, string> $searchStrings
     * @param array<string, mixed> $requestParameters
     *
     * @return array<string, mixed>
     */
    public function search(array $searchStrings, array $requestParameters): array
    {
        $searchQueries = [];
        $multiQueryExpanderPlugins = [];
        $searchQueryKeysByMultiQueryExpanderPlugin = [];

        foreach ($searchStrings as $key => $searchString) {
            $searchQuery = clone $this->suggestSearchQueryPlugin;

            if ($searchQuery instanceof SearchStringSetterInterface) {
                $searchQuery->setSearchString($searchString);
            }

            $queryExpanderPlugins = [];

            foreach ($this->resolveQueryExpanderPlugins($searchQuery) as $queryExpanderPlugin) {
                if (!$queryExpanderPlugin instanceof MultiQueryExpanderPluginInterface) {
                    $queryExpanderPlugins[] = $queryExpanderPlugin;

                    continue;
                }

                $idMultiQueryExpanderPlugin = spl_object_id($queryExpanderPlugin);
                $multiQueryExpanderPlugins[$idMultiQueryExpanderPlugin] = $queryExpanderPlugin;
                $searchQueryKeysByMultiQueryExpanderPlugin[$idMultiQueryExpanderPlugin][] = $key;
            }

            $searchQueries[$key] = $this->searchClient->expandQuery($searchQuery, $queryExpanderPlugins, $requestParameters);
        }

        $searchQueries = $this->executeMultiQueryExpanderPlugins(
            $searchQueries,
            $multiQueryExpanderPlugins,
            $searchQueryKeysByMultiQueryExpanderPlugin,
            $requestParameters,
        );

        $resultFormattersPerQuery = [];
        $multiResultFormatterPlugins = [];
        $searchQueryKeysByMultiResultFormatterPlugin = [];

        foreach ($searchQueries as $key => $searchQuery) {
            $resultFormatterPlugins = [];

            foreach ($this->resolveResultFormatters($searchQuery) as $resultFormatterPlugin) {
                if (!$resultFormatterPlugin instanceof MultiResultFormatterPluginInterface) {
                    $resultFormatterPlugins[] = $resultFormatterPlugin;

                    continue;
                }

                $idMultiResultFormatterPlugin = spl_object_id($resultFormatterPlugin);
                $multiResultFormatterPlugins[$idMultiResultFormatterPlugin] = $resultFormatterPlugin;
                $searchQueryKeysByMultiResultFormatterPlugin[$idMultiResultFormatterPlugin][] = $key;
            }

            $resultFormattersPerQuery[$key] = $resultFormatterPlugins;
        }

        if ($multiResultFormatterPlugins === []) {
            return $this->searchClient->multiSearch($searchQueries, $resultFormattersPerQuery, $requestParameters);
        }

        $rawResultFormatter = new RawResultFormatter();

        foreach ($resultFormattersPerQuery as $key => $resultFormatterPlugins) {
            $resultFormattersPerQuery[$key][] = $rawResultFormatter;
        }

        return $this->executeMultiResultFormatterPlugins(
            $this->searchClient->multiSearch($searchQueries, $resultFormattersPerQuery, $requestParameters),
            $multiResultFormatterPlugins,
            $searchQueryKeysByMultiResultFormatterPlugin,
            $requestParameters,
        );
    }

    /**
     * @param array<string, mixed> $searchResults
     * @param array<int, \Spryker\Client\SearchExtension\Dependency\Plugin\MultiResultFormatterPluginInterface> $multiResultFormatterPlugins
     * @param array<int, list<string>> $searchQueryKeysByMultiResultFormatterPlugin
     * @param array<string, mixed> $requestParameters
     *
     * @return array<string, mixed>
     */
    protected function executeMultiResultFormatterPlugins(
        array $searchResults,
        array $multiResultFormatterPlugins,
        array $searchQueryKeysByMultiResultFormatterPlugin,
        array $requestParameters
    ): array {
        $rawSearchResults = [];

        foreach ($searchResults as $key => $searchResult) {
            $rawSearchResults[$key] = $searchResult[RawResultFormatter::NAME] ?? null;
            unset($searchResults[$key][RawResultFormatter::NAME]);
        }

        foreach ($multiResultFormatterPlugins as $idMultiResultFormatterPlugin => $multiResultFormatterPlugin) {
            $rawSearchResultsToFormat = array_intersect_key(
                $rawSearchResults,
                array_flip($searchQueryKeysByMultiResultFormatterPlugin[$idMultiResultFormatterPlugin]),
            );

            foreach ($multiResultFormatterPlugin->formatResults($rawSearchResultsToFormat, $requestParameters) as $key => $formattedSearchResult) {
                if (isset($rawSearchResultsToFormat[$key])) {
                    $searchResults[$key][$multiResultFormatterPlugin->getName()] = $formattedSearchResult;
                }
            }
        }

        return $searchResults;
    }

    /**
     * @param array<string, \Spryker\Client\SearchExtension\Dependency\Plugin\QueryInterface> $searchQueries
     * @param array<int, \Spryker\Client\SearchExtension\Dependency\Plugin\MultiQueryExpanderPluginInterface> $multiQueryExpanderPlugins
     * @param array<int, list<string>> $searchQueryKeysByMultiQueryExpanderPlugin
     * @param array<string, mixed> $requestParameters
     *
     * @return array<string, \Spryker\Client\SearchExtension\Dependency\Plugin\QueryInterface>
     */
    protected function executeMultiQueryExpanderPlugins(
        array $searchQueries,
        array $multiQueryExpanderPlugins,
        array $searchQueryKeysByMultiQueryExpanderPlugin,
        array $requestParameters
    ): array {
        foreach ($multiQueryExpanderPlugins as $idMultiQueryExpanderPlugin => $multiQueryExpanderPlugin) {
            $searchQueriesToExpand = array_intersect_key(
                $searchQueries,
                array_flip($searchQueryKeysByMultiQueryExpanderPlugin[$idMultiQueryExpanderPlugin]),
            );

            $searchQueries = array_replace(
                $searchQueries,
                array_intersect_key($multiQueryExpanderPlugin->expandQueries($searchQueriesToExpand, $requestParameters), $searchQueriesToExpand),
            );
        }

        return $searchQueries;
    }

    /**
     * @return array<\Spryker\Client\SearchExtension\Dependency\Plugin\QueryExpanderPluginInterface>
     */
    protected function resolveQueryExpanderPlugins(QueryInterface $searchQuery): array
    {
        return $this->queryExpanderPluginResolver->resolve(
            $searchQuery,
            $this->suggestionQueryExpanderPluginVariants,
            $this->suggestionQueryExpanderPlugins,
        );
    }

    /**
     * @return array<\Spryker\Client\SearchExtension\Dependency\Plugin\ResultFormatterPluginInterface>
     */
    protected function resolveResultFormatters(QueryInterface $searchQuery): array
    {
        return $this->resultFormatterPluginResolver->resolve(
            $searchQuery,
            $this->suggestionResultFormatterPluginVariants,
            $this->suggestionResultFormatterPlugins,
        );
    }
}
