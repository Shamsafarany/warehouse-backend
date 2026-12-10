<?php

namespace App\Domains\Catalog\Presentation\Http\Controllers;

use App\Domains\Catalog\Application\Services\ProductService;
use App\Domains\Catalog\Infrastructure\Models\Product;
use App\Domains\Catalog\Presentation\Http\Requests\ProductIndexRequest;
use App\Domains\Catalog\Presentation\Http\Requests\StoreProductRequest;
use App\Domains\Catalog\Presentation\Http\Requests\UpdateProductRequest;
use App\Domains\Catalog\Presentation\Http\Resources\ProductResource;
use App\Domains\Catalog\Presentation\Http\Resources\ProductCollection;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class ProductController extends Controller
{
    use ApiResponse;

    public function __construct(protected ProductService $productService)
    {}
    public function index(ProductIndexRequest $request): JsonResponse
    {
        $products = $this->productService->paginate($request->validated());

        return $this->successResponse(
            new ProductCollection($products),
            'تم استرجاع قائمة المنتجات بنجاح'
        );
    }

    public function show(Product $product): JsonResponse
    {
        $product->load(['category', 'images', 'inventories']);

        return $this->successResponse(
            new ProductResource($product),
            'تم استرجاع تفاصيل المنتج بنجاح'
        );
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = $this->productService->create($request->validated());

        return $this->successResponse(
            new ProductResource($product),
            'تم إنشاء المنتج بنجاح',
            Response::HTTP_CREATED
        );
    }

    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $updatedProduct = $this->productService->update($product, $request->validated());

        return $this->successResponse(
            new ProductResource($updatedProduct),
            'تم تحديث المنتج بنجاح'
        );
    }

    public function destroy(Product $product): JsonResponse
    {
        $this->productService->delete($product);

        return $this->successResponse(
            null,
            'تم حذف المنتج بنجاح'
        );
    }
}