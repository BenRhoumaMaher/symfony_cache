<?php

namespace App\Controller;

use App\Entity\Product;
use App\Form\ProductType;
use App\Service\StatsService;
use App\Repository\ProductRepository;
use Psr\Cache\CacheItemPoolInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Contracts\Cache\TagAwareCacheInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

#[Route('/product')]
final class ProductController extends AbstractController
{
    private TagAwareCacheInterface $appCache;
    private CacheItemPoolInterface $doctrineResultCache;

    public function __construct(
        TagAwareCacheInterface $appCache,
        #[Autowire(service: 'doctrine.result_cache_pool')]
        CacheItemPoolInterface $doctrineResultCache
    ) {
        $this->appCache = $appCache;
        $this->doctrineResultCache = $doctrineResultCache;
    }
    #[Route(name: 'app_product_index', methods: ['GET'])]
    public function index(ProductRepository $productRepository, StatsService $stats): Response
    {
        return $this->render('product/index.html.twig', [
            'products' => $productRepository->findAll(),
            'totalProducts' => $stats->getTotalProducts(),
        ]);
    }

    #[Route('/new', name: 'app_product_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, TagAwareCacheInterface $cache): Response
    {
        $product = new Product();
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($product);
            $entityManager->flush();

            $cache->invalidateTags(['products_stats']);

            $this->doctrineResultCache->deleteItem('product_list');

            return $this->redirectToRoute(
                'app_product_index',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        return $this->render('product/new.html.twig', [
            'product' => $product,
            'form' => $form,
        ]);
    }

    #[Cache(public: true, maxAge: 3600)]
    #[Route('/{id}', name: 'app_product_show', methods: ['GET'])]
    public function show(Product $product): Response
    {
        return $this->render('product/show.html.twig', [
            'product' => $product,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_product_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Product $product, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->appCache->invalidateTags(['products_stats']);

            $this->doctrineResultCache->deleteItem('product_list');

            return $this->redirectToRoute('app_product_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('product/edit.html.twig', [
            'product' => $product,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_product_delete', methods: ['POST'])]
    public function delete(Request $request, Product $product, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$product->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($product);
            $entityManager->flush();

            $this->appCache->invalidateTags(['products_stats']);

            $this->doctrineResultCache->deleteItem('product_list');
        }

        return $this->redirectToRoute(
            route: 'app_product_index',
            [],
            Response::HTTP_SEE_OTHER
        );
    }
}
