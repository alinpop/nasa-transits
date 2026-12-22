<?php declare(strict_types=1);

namespace AlinPop\NasaTransits;

use Psr\Http\Message\UriFactoryInterface;
use Psr\Http\Message\UriInterface;

final class QueryParameterUriBuilder
{
    public function __construct(
        private readonly UriFactoryInterface $uriFactory
    ) {
    }

    /**
     * @param array<string, string> $parameters
     */
    public function build(string $apiUrl, array $parameters): UriInterface
    {
        $uri = $this->uriFactory->createUri($apiUrl);
        parse_str($uri->getQuery(), $existingParameters);
        $query = http_build_query(
            array_merge($existingParameters, $parameters),
            '',
            '&',
            PHP_QUERY_RFC3986,
        );

        return $uri->withQuery($query);
    }
}
