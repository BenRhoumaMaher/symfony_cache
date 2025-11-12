<?php

namespace App\Service;

use App\Repository\ProductRepository;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\cache;

class StatsService
{
    private TagAwareCacheInterface $cache;
    private ProductRepository $productRepo;

    public function __construct(
        TagAwareCacheInterface $cache,
        ProductRepository $productRepo
    ) {
        $this->cache = $cache;
        $this->productRepo = $productRepo;
    }

    public function getTotalProducts(): int
    {
        return $this->cache->get('stats_total_products', function (ItemInterface $item) {

            $item->expiresAfter(3600);

            $item->tag('products_stats');

            return $this->productRepo->count([]);
        });
    }
}
