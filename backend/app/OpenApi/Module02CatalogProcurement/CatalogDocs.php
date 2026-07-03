<?php

namespace App\OpenApi\Module02CatalogProcurement;

/**
 * @OA\Post(
 *     path="/api/products",
 *     summary="Create a new Product with its Variants",
 *     tags={"Catalog & Products"},
 *     security={{"bearerAuth":{}}},
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"name", "variants"},
 *             @OA\Property(property="name", type="string", example="Basic T-Shirt"),
 *             @OA\Property(property="description", type="string", nullable=true),
 *             @OA\Property(
 *                 property="variants",
 *                 type="array",
 *                 @OA\Items(
 *                     @OA\Property(property="color_id", type="integer", nullable=true),
 *                     @OA\Property(property="size_id", type="integer", nullable=true),
 *                     @OA\Property(property="sku", type="string", example="TSHIRT-RED-M"),
 *                     @OA\Property(property="selling_price", type="number", format="float", example=150.00)
 *                 )
 *             )
 *         )
 *     ),
 *     @OA\Response(response=201, description="Product and variants created successfully")
 * )
 */
class CatalogDocs {}
