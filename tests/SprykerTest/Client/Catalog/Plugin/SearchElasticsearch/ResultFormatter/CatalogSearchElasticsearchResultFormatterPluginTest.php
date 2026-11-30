<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Client\Catalog\Plugin\SearchElasticsearch\ResultFormatter;

use Codeception\Test\Unit;
use Elastica\Query;
use Elastica\Response;
use Elastica\Result;
use Elastica\ResultSet;
use Generated\Shared\Search\PageIndexMap;
use Spryker\Client\Catalog\Plugin\SearchElasticsearch\ResultFormatter\ProductConcreteCatalogSearchResultFormatterPlugin;
use Spryker\Client\Catalog\Plugin\SearchElasticsearch\ResultFormatter\RawCatalogSearchResultFormatterPlugin;
use SprykerTest\Client\Catalog\CatalogClientTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Client
 * @group Catalog
 * @group Plugin
 * @group SearchElasticsearch
 * @group ResultFormatter
 * @group CatalogSearchElasticsearchResultFormatterPluginTest
 * Add your own group annotations below this line
 */
class CatalogSearchElasticsearchResultFormatterPluginTest extends Unit
{
    protected const int ID_PRODUCT = 1001;

    protected CatalogClientTester $tester;

    public function testRawCatalogSearchResultFormatterPluginReturnsSearchResultDataOfEveryDocument(): void
    {
        // Arrange
        $searchResultData = [['id_product_abstract' => 1], ['id_product_abstract' => 2]];

        // Act
        $formattedResult = (new RawCatalogSearchResultFormatterPlugin())->formatResult($this->createResultSet($searchResultData));

        // Assert
        $this->assertSame($searchResultData, $formattedResult);
    }

    public function testProductConcreteCatalogSearchResultFormatterPluginMapsDocumentsToTransfersWithProductId(): void
    {
        // Arrange
        $resultSet = $this->createResultSet([['id_product' => static::ID_PRODUCT]]);

        // Act
        $productConcretePageSearchTransfers = (new ProductConcreteCatalogSearchResultFormatterPlugin())->formatResult($resultSet);

        // Assert
        $this->assertCount(1, $productConcretePageSearchTransfers);
        $this->assertSame(static::ID_PRODUCT, $productConcretePageSearchTransfers[0]->getFkProduct());
    }

    /**
     * @param array<array<string, mixed>> $searchResultData
     */
    protected function createResultSet(array $searchResultData): ResultSet
    {
        $results = array_map(
            fn (array $data): Result => new Result(['_source' => [PageIndexMap::SEARCH_RESULT_DATA => $data]]),
            $searchResultData,
        );

        return new ResultSet(new Response([]), new Query(), $results);
    }
}
