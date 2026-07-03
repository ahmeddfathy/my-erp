<?php

namespace App\OpenApi\Module01Foundation;

/**
 * @OA\Get(
 *     path="/api/stores",
 *     summary="Get all stores",
 *     tags={"Stores Integration"},
 *     security={{"bearerAuth":{}}},
 *     @OA\Response(response=200, description="Paginated stores list")
 * )
 *
 * @OA\Post(
 *     path="/api/stores",
 *     summary="Create a new store",
 *     tags={"Stores Integration"},
 *     security={{"bearerAuth":{}}},
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"name"},
 *             @OA\Property(property="name", type="string"),
 *             @OA\Property(property="domain", type="string", nullable=true),
 *             @OA\Property(property="is_active", type="boolean")
 *         )
 *     ),
 *     @OA\Response(response=201, description="Store created")
 * )
 *
 * @OA\Get(
 *     path="/api/stores/{store}",
 *     summary="Get store details",
 *     tags={"Stores Integration"},
 *     security={{"bearerAuth":{}}},
 *     @OA\Parameter(name="store", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Response(response=200, description="Store info")
 * )
 *
 * @OA\Put(
 *     path="/api/stores/{store}",
 *     summary="Update a store",
 *     tags={"Stores Integration"},
 *     security={{"bearerAuth":{}}},
 *     @OA\Parameter(name="store", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\RequestBody(
 *         @OA\JsonContent(
 *             @OA\Property(property="name", type="string"),
 *             @OA\Property(property="domain", type="string", nullable=true),
 *             @OA\Property(property="is_active", type="boolean")
 *         )
 *     ),
 *     @OA\Response(response=200, description="Store updated")
 * )
 *
 * @OA\Delete(
 *     path="/api/stores/{store}",
 *     summary="Delete a store",
 *     tags={"Stores Integration"},
 *     security={{"bearerAuth":{}}},
 *     @OA\Parameter(name="store", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Response(response=204, description="Store deleted")
 * )
 */
class StoresDocs {}
