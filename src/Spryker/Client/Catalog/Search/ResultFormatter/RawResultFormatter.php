<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Client\Catalog\Search\ResultFormatter;

use Spryker\Client\SearchExtension\Dependency\Plugin\ResultFormatterPluginInterface;

/**
 * Keeps the raw search result of a query, so a `MultiResultFormatterPluginInterface` can format the results of all queries at once.
 */
class RawResultFormatter implements ResultFormatterPluginInterface
{
    public const string NAME = 'catalogSuggestMultiSearchRawResult';

    public function getName(): string
    {
        return static::NAME;
    }

    /**
     * @param mixed $searchResult
     * @param array<string, mixed> $requestParameters
     */
    public function formatResult($searchResult, array $requestParameters = []): mixed
    {
        return $searchResult;
    }
}
