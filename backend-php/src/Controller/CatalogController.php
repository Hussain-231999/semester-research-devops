<?php

declare(strict_types=1);

namespace App\Controller;

use App\Json;
use App\Service\Catalog;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class CatalogController
{
    public function __construct(private readonly Catalog $catalog)
    {
    }

    public function overview(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return Json::respond($response, $this->catalog->overview());
    }

    public function airlines(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return Json::respond($response, ['airlines' => $this->catalog->airlines()]);
    }

    /**
     * @param array{code: string} $args
     */
    public function airline(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        return Json::respond($response, ['airline' => $this->catalog->airline($args['code'])]);
    }

    public function airports(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $query = $request->getQueryParams();
        $search = is_string($query['search'] ?? null) ? $query['search'] : '';
        $limit = is_numeric($query['limit'] ?? null) ? (int) $query['limit'] : 0;

        return Json::respond($response, ['airports' => $this->catalog->airports($search, $limit)]);
    }

    /**
     * @param array{code: string} $args
     */
    public function airport(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        return Json::respond($response, ['airport' => $this->catalog->airport($args['code'])]);
    }
}
