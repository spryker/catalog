<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Client\Catalog\Plugin\SearchElasticsearch\ResultFormatter;

use Elastica\Result;
use Elastica\ResultSet;
use Spryker\Client\SearchElasticsearch\Plugin\ResultFormatter\AbstractElasticsearchResultFormatterPlugin;

/**
 * @method \Spryker\Client\Catalog\CatalogFactory getFactory()
 */
class ProductConcreteCatalogSearchResultFormatterPlugin extends AbstractElasticsearchResultFormatterPlugin
{
    public const string NAME = 'ProductConcreteCatalogSearchResultFormatterPlugin';

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getName(): string
    {
        return static::NAME;
    }

    /**
     * @param array<string, mixed> $requestParameters
     *
     * @return array<\Generated\Shared\Transfer\ProductConcretePageSearchTransfer>
     */
    protected function formatSearchResult(ResultSet $searchResult, array $requestParameters): array
    {
        return $this->getFactory()
            ->createCatalogSearchResultFormatter()
            ->formatProductConcreteCatalogSearchResult($this->getDocumentSources($searchResult));
    }

    /**
     * @return array<array<string, mixed>>
     */
    protected function getDocumentSources(ResultSet $searchResult): array
    {
        return array_map(static fn (Result $result): array => $result->getSource(), $searchResult->getResults());
    }
}
