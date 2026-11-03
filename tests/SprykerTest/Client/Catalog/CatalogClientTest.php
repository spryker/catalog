<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Client\Catalog;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\ProductConcreteCriteriaFilterTransfer;
use Generated\Shared\Transfer\ProductConcretePageSearchTransfer;
use PHPUnit\Framework\MockObject\MockObject;
use Spryker\Client\Catalog\CatalogClientInterface;
use Spryker\Client\Catalog\CatalogDependencyProvider;
use Spryker\Client\CatalogExtension\Dependency\Plugin\ProductConcreteStorageSearchPluginInterface;
use Spryker\Client\CatalogExtension\Dependency\Plugin\ProductConcreteStorageSearchResultFilterPluginInterface;
use Spryker\Client\Search\Dependency\Plugin\QueryInterface;
use Spryker\Client\Search\SearchClientInterface;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Client
 * @group Catalog
 * @group CatalogClientTest
 * Add your own group annotations below this line
 */
class CatalogClientTest extends Unit
{
    /**
     * @uses \Spryker\Client\Catalog\Plugin\Elasticsearch\ResultFormatter\ProductConcreteCatalogSearchResultFormatterPlugin::NAME
     */
    protected const string PRODUCT_CONCRETE_SEARCH_RESULT_KEY = 'ProductConcreteCatalogSearchResultFormatterPlugin';

    /**
     * @uses \Spryker\Client\Catalog\Plugin\Elasticsearch\ResultFormatter\RawCatalogSearchResultFormatterPlugin::NAME
     */
    protected const string CATALOG_SEARCH_PRODUCTS_KEY = 'products';

    /**
     * @uses \Spryker\Client\Catalog\CatalogConfig::PRODUCT_CONCRETE_SEARCH_IN_STORAGE_ENABLED
     */
    protected const string PRODUCT_CONCRETE_SEARCH_IN_STORAGE_ENABLED = 'ProductPageSearch:PRODUCT_CONCRETE_SEARCH_IN_STORAGE_ENABLED';

    protected const string CUSTOM_SEARCH_RESULT_KEY = 'CustomProductConcreteSearchResult';

    protected const int ID_PRODUCT_CONCRETE_ALLOWED = 1;

    protected const int ID_PRODUCT_CONCRETE_FILTERED_OUT = 2;

    protected const int ID_PRODUCT_ABSTRACT = 10;

    /**
     * @var \SprykerTest\Client\Catalog\CatalogClientTester
     */
    protected $tester;

    public function testSearchProductConcretesByFullTextFiltersConcreteProductsExpandedFromAbstractSearchInStorageMode(): void
    {
        // Arrange
        $productConcreteStorageSearchPluginMock = $this->createProductConcreteStorageSearchPluginMock(
            [],
            $this->createProductConcreteSearchResult([static::ID_PRODUCT_CONCRETE_ALLOWED, static::ID_PRODUCT_CONCRETE_FILTERED_OUT]),
        );
        $catalogClient = $this->createCatalogClient(
            true,
            [$productConcreteStorageSearchPluginMock],
            [$this->createProductConcreteStorageSearchResultFilterPluginStub(static::ID_PRODUCT_CONCRETE_ALLOWED)],
        );

        // Act
        $productConcreteSearchResult = $catalogClient->searchProductConcretesByFullText(new ProductConcreteCriteriaFilterTransfer());

        // Assert
        $this->assertSame([static::ID_PRODUCT_CONCRETE_ALLOWED], $this->extractProductConcreteIds($productConcreteSearchResult));
    }

    public function testSearchProductConcretesByFullTextFiltersSkuSearchResultInStorageMode(): void
    {
        // Arrange
        $productConcreteStorageSearchPluginMock = $this->createProductConcreteStorageSearchPluginMock(
            $this->createProductConcreteSearchResult([static::ID_PRODUCT_CONCRETE_ALLOWED]),
            [],
        );
        $productConcreteStorageSearchPluginMock->expects($this->never())->method('searchProductConcretesByAbstractSearchResults');
        $catalogClient = $this->createCatalogClient(
            true,
            [$productConcreteStorageSearchPluginMock],
            [$this->createProductConcreteStorageSearchResultFilterPluginStub(static::ID_PRODUCT_CONCRETE_ALLOWED)],
        );

        // Act
        $productConcreteSearchResult = $catalogClient->searchProductConcretesByFullText(new ProductConcreteCriteriaFilterTransfer());

        // Assert
        $this->assertSame([static::ID_PRODUCT_CONCRETE_ALLOWED], $this->extractProductConcreteIds($productConcreteSearchResult));
    }

    public function testSearchProductConcretesByFullTextFallsBackToAbstractSearchWhenSkuSearchResultIsFilteredOutInStorageMode(): void
    {
        // Arrange
        $productConcreteStorageSearchPluginMock = $this->createProductConcreteStorageSearchPluginMock(
            $this->createProductConcreteSearchResult([static::ID_PRODUCT_CONCRETE_FILTERED_OUT]),
            $this->createProductConcreteSearchResult([static::ID_PRODUCT_CONCRETE_ALLOWED, static::ID_PRODUCT_CONCRETE_FILTERED_OUT]),
        );
        $productConcreteStorageSearchPluginMock->expects($this->once())->method('searchProductConcretesByAbstractSearchResults');
        $catalogClient = $this->createCatalogClient(
            true,
            [$productConcreteStorageSearchPluginMock],
            [$this->createProductConcreteStorageSearchResultFilterPluginStub(static::ID_PRODUCT_CONCRETE_ALLOWED)],
        );

        // Act
        $productConcreteSearchResult = $catalogClient->searchProductConcretesByFullText(new ProductConcreteCriteriaFilterTransfer());

        // Assert
        $this->assertSame([static::ID_PRODUCT_CONCRETE_ALLOWED], $this->extractProductConcreteIds($productConcreteSearchResult));
    }

    public function testSearchProductConcretesByFullTextReturnsAllExpandedConcreteProductsWithoutProductListInStorageMode(): void
    {
        // Arrange
        $productConcreteStorageSearchPluginMock = $this->createProductConcreteStorageSearchPluginMock(
            [],
            $this->createProductConcreteSearchResult([static::ID_PRODUCT_CONCRETE_ALLOWED, static::ID_PRODUCT_CONCRETE_FILTERED_OUT]),
        );
        $catalogClient = $this->createCatalogClient(true, [$productConcreteStorageSearchPluginMock], null);

        // Act
        $productConcreteSearchResult = $catalogClient->searchProductConcretesByFullText(new ProductConcreteCriteriaFilterTransfer());

        // Assert
        $this->assertSame(
            [static::ID_PRODUCT_CONCRETE_ALLOWED, static::ID_PRODUCT_CONCRETE_FILTERED_OUT],
            $this->extractProductConcreteIds($productConcreteSearchResult),
        );
    }

    public function testSearchProductConcretesByFullTextPassesResultOfOneFilterPluginToTheNextInStorageMode(): void
    {
        // Arrange
        $productConcreteStorageSearchPluginMock = $this->createProductConcreteStorageSearchPluginMock(
            [],
            $this->createProductConcreteSearchResult([static::ID_PRODUCT_CONCRETE_ALLOWED, static::ID_PRODUCT_CONCRETE_FILTERED_OUT]),
        );
        $secondProductConcreteStorageSearchResultFilterPluginMock = $this->getMockBuilder(ProductConcreteStorageSearchResultFilterPluginInterface::class)->getMock();
        $secondProductConcreteStorageSearchResultFilterPluginMock->expects($this->once())
            ->method('filter')
            ->willReturnCallback(function (array $productConcretePageSearchTransfers): array {
                $this->assertSame(
                    [static::ID_PRODUCT_CONCRETE_ALLOWED],
                    $this->extractProductConcreteIds([static::PRODUCT_CONCRETE_SEARCH_RESULT_KEY => $productConcretePageSearchTransfers]),
                );

                return $productConcretePageSearchTransfers;
            });
        $catalogClient = $this->createCatalogClient(
            true,
            [$productConcreteStorageSearchPluginMock],
            [
                $this->createProductConcreteStorageSearchResultFilterPluginStub(static::ID_PRODUCT_CONCRETE_ALLOWED),
                $secondProductConcreteStorageSearchResultFilterPluginMock,
            ],
        );

        // Act
        $productConcreteSearchResult = $catalogClient->searchProductConcretesByFullText(new ProductConcreteCriteriaFilterTransfer());

        // Assert
        $this->assertSame([static::ID_PRODUCT_CONCRETE_ALLOWED], $this->extractProductConcreteIds($productConcreteSearchResult));
    }

    public function testSearchProductConcretesByFullTextReturnsEmptyResultWhenSkuAndAbstractSearchResultsAreFilteredOutInStorageMode(): void
    {
        // Arrange
        $productConcreteStorageSearchPluginMock = $this->createProductConcreteStorageSearchPluginMock(
            $this->createProductConcreteSearchResult([static::ID_PRODUCT_CONCRETE_FILTERED_OUT]),
            $this->createProductConcreteSearchResult([static::ID_PRODUCT_CONCRETE_FILTERED_OUT]),
        );
        $catalogClient = $this->createCatalogClient(
            true,
            [$productConcreteStorageSearchPluginMock],
            [$this->createProductConcreteStorageSearchResultFilterPluginStub(static::ID_PRODUCT_CONCRETE_ALLOWED)],
        );

        // Act
        $productConcreteSearchResult = $catalogClient->searchProductConcretesByFullText(new ProductConcreteCriteriaFilterTransfer());

        // Assert
        $this->assertSame([static::PRODUCT_CONCRETE_SEARCH_RESULT_KEY => []], $productConcreteSearchResult);
    }

    public function testSearchProductConcretesByFullTextDoesNotExecuteResultFilterPluginsForResultWithoutProductConcretesInStorageMode(): void
    {
        // Arrange
        $productConcreteStorageSearchPluginMock = $this->createProductConcreteStorageSearchPluginMock([], []);
        $productConcreteStorageSearchResultFilterPluginMock = $this->getMockBuilder(ProductConcreteStorageSearchResultFilterPluginInterface::class)->getMock();
        $productConcreteStorageSearchResultFilterPluginMock->expects($this->never())->method('filter');
        $catalogClient = $this->createCatalogClient(true, [$productConcreteStorageSearchPluginMock], [$productConcreteStorageSearchResultFilterPluginMock]);

        // Act
        $productConcreteSearchResult = $catalogClient->searchProductConcretesByFullText(new ProductConcreteCriteriaFilterTransfer());

        // Assert
        $this->assertSame([], $productConcreteSearchResult);
    }

    public function testSearchProductConcretesByFullTextReturnsSkuSearchResultWithoutProductConcreteResultKeyUnfilteredInStorageMode(): void
    {
        // Arrange
        $skuSearchResult = [static::CUSTOM_SEARCH_RESULT_KEY => [(new ProductConcretePageSearchTransfer())->setFkProduct(static::ID_PRODUCT_CONCRETE_FILTERED_OUT)]];
        $productConcreteStorageSearchPluginMock = $this->createProductConcreteStorageSearchPluginMock($skuSearchResult, []);
        $productConcreteStorageSearchPluginMock->expects($this->never())->method('searchProductConcretesByAbstractSearchResults');
        $productConcreteStorageSearchResultFilterPluginMock = $this->getMockBuilder(ProductConcreteStorageSearchResultFilterPluginInterface::class)->getMock();
        $productConcreteStorageSearchResultFilterPluginMock->expects($this->never())->method('filter');
        $catalogClient = $this->createCatalogClient(true, [$productConcreteStorageSearchPluginMock], [$productConcreteStorageSearchResultFilterPluginMock]);

        // Act
        $productConcreteSearchResult = $catalogClient->searchProductConcretesByFullText(new ProductConcreteCriteriaFilterTransfer());

        // Assert
        $this->assertSame($skuSearchResult, $productConcreteSearchResult);
    }

    public function testSearchProductConcretesByFullTextDoesNotExecuteResultFilterPluginsInSearchEngineMode(): void
    {
        // Arrange
        $productConcreteStorageSearchResultFilterPluginMock = $this->getMockBuilder(ProductConcreteStorageSearchResultFilterPluginInterface::class)->getMock();
        $productConcreteStorageSearchResultFilterPluginMock->expects($this->never())->method('filter');
        $catalogClient = $this->createCatalogClient(false, [], [$productConcreteStorageSearchResultFilterPluginMock]);

        // Act
        $productConcreteSearchResult = $catalogClient->searchProductConcretesByFullText(new ProductConcreteCriteriaFilterTransfer());

        // Assert
        $this->assertSame([static::CATALOG_SEARCH_PRODUCTS_KEY => [['id_product_abstract' => static::ID_PRODUCT_ABSTRACT]]], $productConcreteSearchResult);
    }

    /**
     * @param bool $isProductConcreteSearchInStorageEnabled
     * @param array<\Spryker\Client\CatalogExtension\Dependency\Plugin\ProductConcreteStorageSearchPluginInterface> $productConcreteStorageSearchPlugins
     * @param array<\Spryker\Client\CatalogExtension\Dependency\Plugin\ProductConcreteStorageSearchResultFilterPluginInterface>|null $productConcreteStorageSearchResultFilterPlugins
     *
     * @return \Spryker\Client\Catalog\CatalogClientInterface
     */
    protected function createCatalogClient(
        bool $isProductConcreteSearchInStorageEnabled,
        array $productConcreteStorageSearchPlugins,
        ?array $productConcreteStorageSearchResultFilterPlugins
    ): CatalogClientInterface {
        $this->tester->setConfig(static::PRODUCT_CONCRETE_SEARCH_IN_STORAGE_ENABLED, $isProductConcreteSearchInStorageEnabled);

        $queryMock = $this->getMockBuilder(QueryInterface::class)->getMock();
        $searchClientMock = $this->getMockBuilder(SearchClientInterface::class)->getMock();
        $searchClientMock->method('expandQuery')->willReturn($queryMock);
        $searchClientMock->method('search')->willReturn([
            static::CATALOG_SEARCH_PRODUCTS_KEY => [['id_product_abstract' => static::ID_PRODUCT_ABSTRACT]],
        ]);

        $this->tester->setDependency(CatalogDependencyProvider::CLIENT_SEARCH, $searchClientMock);
        $this->tester->setDependency(CatalogDependencyProvider::CATALOG_SEARCH_QUERY_PLUGIN, $queryMock);
        $this->tester->setDependency(CatalogDependencyProvider::PLUGIN_PRODUCT_CONCRETE_CATALOG_SEARCH_QUERY, $queryMock);
        $this->tester->setDependency(CatalogDependencyProvider::PLUGINS_PRODUCT_CONCRETE_STORAGE_SEARCH, $productConcreteStorageSearchPlugins);

        if ($productConcreteStorageSearchResultFilterPlugins !== null) {
            $this->tester->setDependency(CatalogDependencyProvider::PLUGINS_PRODUCT_CONCRETE_STORAGE_SEARCH_RESULT_FILTER, $productConcreteStorageSearchResultFilterPlugins);
        }

        /** @var \Spryker\Client\Catalog\CatalogClientInterface $catalogClient */
        $catalogClient = $this->tester->getClient();

        return $catalogClient;
    }

    /**
     * @param array<string, array<\Generated\Shared\Transfer\ProductConcretePageSearchTransfer>> $skuSearchResult
     * @param array<string, array<\Generated\Shared\Transfer\ProductConcretePageSearchTransfer>> $abstractSearchExpansionResult
     */
    protected function createProductConcreteStorageSearchPluginMock(
        array $skuSearchResult,
        array $abstractSearchExpansionResult
    ): ProductConcreteStorageSearchPluginInterface&MockObject {
        $productConcreteStorageSearchPluginMock = $this->getMockBuilder(ProductConcreteStorageSearchPluginInterface::class)->getMock();
        $productConcreteStorageSearchPluginMock->method('isApplicable')->willReturn(true);
        $productConcreteStorageSearchPluginMock->method('searchProductConcretes')->willReturn($skuSearchResult);
        $productConcreteStorageSearchPluginMock->method('searchProductConcretesByAbstractSearchResults')->willReturn($abstractSearchExpansionResult);

        return $productConcreteStorageSearchPluginMock;
    }

    protected function createProductConcreteStorageSearchResultFilterPluginStub(
        int $idProductConcreteToKeep
    ): ProductConcreteStorageSearchResultFilterPluginInterface {
        $productConcreteStorageSearchResultFilterPluginMock = $this->getMockBuilder(ProductConcreteStorageSearchResultFilterPluginInterface::class)->getMock();
        $productConcreteStorageSearchResultFilterPluginMock->method('filter')->willReturnCallback(
            static fn (array $productConcretePageSearchTransfers): array => array_values(array_filter(
                $productConcretePageSearchTransfers,
                static fn (ProductConcretePageSearchTransfer $productConcretePageSearchTransfer): bool => $productConcretePageSearchTransfer->getFkProduct() === $idProductConcreteToKeep,
            )),
        );

        return $productConcreteStorageSearchResultFilterPluginMock;
    }

    /**
     * @param array<int> $productConcreteIds
     *
     * @return array<string, array<\Generated\Shared\Transfer\ProductConcretePageSearchTransfer>>
     */
    protected function createProductConcreteSearchResult(array $productConcreteIds): array
    {
        return [
            static::PRODUCT_CONCRETE_SEARCH_RESULT_KEY => array_map(
                static fn (int $idProductConcrete): ProductConcretePageSearchTransfer => (new ProductConcretePageSearchTransfer())->setFkProduct($idProductConcrete),
                $productConcreteIds,
            ),
        ];
    }

    /**
     * @return array<int>
     */
    protected function extractProductConcreteIds(mixed $productConcreteSearchResult): array
    {
        $this->assertIsArray($productConcreteSearchResult);

        return array_map(
            static fn (ProductConcretePageSearchTransfer $productConcretePageSearchTransfer): int => $productConcretePageSearchTransfer->getFkProductOrFail(),
            $productConcreteSearchResult[static::PRODUCT_CONCRETE_SEARCH_RESULT_KEY] ?? [],
        );
    }
}
