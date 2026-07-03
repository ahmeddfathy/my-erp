<?php

namespace App\OpenApi\Module02CatalogProcurement;

/**
 * @OA\Post(
 *     path="/api/goods-receipts/{receipt}/receive",
 *     summary="Process a Goods Receipt and process stock intake",
 *     tags={"Procurement & Stock"},
 *     security={{"bearerAuth":{}}},
 *     @OA\Parameter(
 *         name="receipt",
 *         in="path",
 *         description="Goods Receipt ID",
 *         required=true,
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\Response(response=200, description="Goods receipt processed, stock increased"),
 *     @OA\Response(response=400, description="Receipt already processed or error occurred")
 * )
 */
class ProcurementDocs {}
