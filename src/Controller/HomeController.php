<?php

namespace App\Controller;

use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use App\Repository\SupplierRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class HomeController extends AbstractController
{
    /**
     * @Route("/", name="app_home", methods={"GET"})
     */
    public function index(
        CategoryRepository $categoryRepository,
        ProductRepository $productRepository,
        SupplierRepository $supplierRepository
    ): Response {
        $categories = $categoryRepository->findAll();
        $products = $productRepository->findAll();
        $suppliers = $supplierRepository->findAll();

        // Stats
        $totalProducts = count($products);
        $totalCategories = count($categories);
        $totalSuppliers = count($suppliers);

        $totalStockValue = 0;
        $totalStockQty = 0;
        $lowStockProducts = [];
        foreach ($products as $product) {
            $totalStockValue += $product->getPrice() * $product->getStockQuantity();
            $totalStockQty += $product->getStockQuantity();
            if ($product->getStockQuantity() < 10) {
                $lowStockProducts[] = $product;
            }
        }

        // Latest 5 products
        $latestProducts = $productRepository->findBy([], ['createdAt' => 'DESC'], 5);

        return $this->render('home/index.html.twig', [
            'totalProducts' => $totalProducts,
            'totalCategories' => $totalCategories,
            'totalSuppliers' => $totalSuppliers,
            'totalStockValue' => $totalStockValue,
            'totalStockQty' => $totalStockQty,
            'lowStockProducts' => $lowStockProducts,
            'latestProducts' => $latestProducts,
            'categories' => $categories,
        ]);
    }
}
