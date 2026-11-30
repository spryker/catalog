<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Client\Catalog\ResultFormatter;

use Generated\Shared\Search\PageIndexMap;
use Generated\Shared\Transfer\ProductConcretePageSearchTransfer;

class CatalogSearchResultFormatter implements CatalogSearchResultFormatterInterface
{
    protected const string KEY_ID_PRODUCT = 'id_product';

    /**
     * @param array<array<string, mixed>> $documentSources
     *
     * @return array<array<string, mixed>>
     */
    public function formatRawCatalogSearchResult(array $documentSources): array
    {
        $products = [];

        foreach ($documentSources as $documentSource) {
            $products[] = $documentSource[PageIndexMap::SEARCH_RESULT_DATA];
        }

        return $products;
    }

    /**
     * @param array<array<string, mixed>> $documentSources
     *
     * @return array<\Generated\Shared\Transfer\ProductConcretePageSearchTransfer>
     */
    public function formatProductConcreteCatalogSearchResult(array $documentSources): array
    {
        $productConcretePageSearchTransfers = [];

        foreach ($documentSources as $documentSource) {
            $productConcretePageSearchTransfers[] = $this->mapSearchResultDataToProductConcretePageSearchTransfer(
                $documentSource[PageIndexMap::SEARCH_RESULT_DATA],
            );
        }

        return $productConcretePageSearchTransfers;
    }

    /**
     * @param array<string, mixed> $searchResultData
     */
    protected function mapSearchResultDataToProductConcretePageSearchTransfer(array $searchResultData): ProductConcretePageSearchTransfer
    {
        return (new ProductConcretePageSearchTransfer())
            ->fromArray($searchResultData, true)
            ->setFkProduct($searchResultData[static::KEY_ID_PRODUCT]);
    }
}
