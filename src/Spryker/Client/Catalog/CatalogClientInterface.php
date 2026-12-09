<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Client\Catalog;

use Generated\Shared\Transfer\ProductConcreteCriteriaFilterTransfer;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

interface CatalogClientInterface
{
    /**
     * Specification:
     * - A query based on the given search string and request parameters will be executed
     * - The query will also create facet aggregations, pagination and sorting based on the request parameters
     * - The result is a formatted associative array where the used result formatters' name are the keys and their results are the values
     *
     * @api
     *
     * @param string $searchString
     * @param array<string, mixed> $requestParameters
     *
     * @return array<string, mixed>
     */
    public function catalogSearch($searchString, array $requestParameters);

    /**
     * Specification:
     * - A query based on the given search string and request parameters will be executed
     * - The query will be extended with the provided plugins via {@link \Spryker\Client\Catalog\CatalogDependencyProvider::SUGGESTION_QUERY_EXPANDER_PLUGINS}.
     * - The result will be formatted with the provided plugins via {@link \Spryker\Client\Catalog\CatalogDependencyProvider::SUGGESTION_RESULT_FORMATTER_PLUGINS}.
     * - The result is a formatted associative array where the provided result formatters' name are the keys and their results are the values.
     *
     * @api
     *
     * @param string $searchString
     * @param array<string, mixed> $requestParameters
     *
     * @return array<string, mixed>
     */
    public function catalogSuggestSearch($searchString, array $requestParameters = []);

    /**
     * Specification:
     * - Executes multiple suggest search queries in a single batch request to the search engine.
     * - Each search string is identified by a string key.
     * - Each query will be extended with the provided plugins via {@link \Spryker\Client\Catalog\CatalogDependencyProvider::SUGGESTION_QUERY_EXPANDER_PLUGINS}.
     * - A plugin of this stack that implements {@link \Spryker\Client\SearchExtension\Dependency\Plugin\MultiQueryExpanderPluginInterface}
     *   expands all queries in one call, after the other plugins, instead of one call per query.
     * - Each result will be formatted with the provided plugins via {@link \Spryker\Client\Catalog\CatalogDependencyProvider::SUGGESTION_RESULT_FORMATTER_PLUGINS}.
     * - A plugin of this stack that implements {@link \Spryker\Client\SearchExtension\Dependency\Plugin\MultiResultFormatterPluginInterface}
     *   formats all results in one call, after the search, instead of one call per result.
     * - Returns results keyed by the same keys as the input search strings.
     *
     * @api
     *
     * @param array<string, string> $searchStrings
     * @param array<string, mixed> $requestParameters
     *
     * @return array<string, mixed>
     */
    public function catalogSuggestMultiSearch(array $searchStrings, array $requestParameters = []): array;

    /**
     * Specification:
     *  - Reads current view mode as store in cookie, the view mode is listing mode for catalog.
     *
     * @api
     *
     * @param \Symfony\Component\HttpFoundation\Request $request
     *
     * @return string
     */
    public function getCatalogViewMode(Request $request);

    /**
     * Specification:
     *  - Stores current catalog view mode to cookie.
     *  - Updates Response object with cookie information.
     *
     * @api
     *
     * @param string $mode
     * @param \Symfony\Component\HttpFoundation\Response $response
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function setCatalogViewMode($mode, Response $response);

    /**
     * Specification:
     * - A query based on the given search string and request parameters will be executed
     * - The result is a number of hits
     *
     * @api
     *
     * @param string $searchString
     * @param array<string, mixed> $requestParameters
     *
     * @return int
     */
    public function catalogSearchCount(string $searchString, array $requestParameters): int;

    /**
     * Specification:
     * - Finds concrete products at Elasticsearch by full-text.
     * - Filters results by searchString and locale.
     * - Limit can be specified.
     * - When the concrete product search in storage is enabled, executes the stack of {@link \Spryker\Client\CatalogExtension\Dependency\Plugin\ProductConcreteStorageSearchResultFilterPluginInterface} plugins on the found concrete products.
     * - A storage search result without the `ProductConcreteCatalogSearchResultFormatterPlugin` result key is returned unfiltered.
     *
     * @api
     *
     * @param \Generated\Shared\Transfer\ProductConcreteCriteriaFilterTransfer $productConcreteCriteriaFilterTransfer
     *
     * @return \Elastica\ResultSet|array<string, mixed>
     */
    public function searchProductConcretesByFullText(ProductConcreteCriteriaFilterTransfer $productConcreteCriteriaFilterTransfer);
}
