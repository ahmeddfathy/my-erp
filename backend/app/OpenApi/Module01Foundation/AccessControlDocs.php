<?php

namespace App\OpenApi\Module01Foundation;

/**
 * @OA\Info(
 *     version="1.0.0",
 *     title="Mutfasla ERP API",
 *     description="API Endpoints for Mutfasla System"
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT"
 * )
 */

/**
 * @OA\Get(
 *     path="/api/users",
 *     summary="Get all users",
 *     tags={"Access Control"},
 *     security={{"bearerAuth":{}}},
 *     @OA\Response(response=200, description="Paginated users list")
 * )
 *
 * @OA\Post(
 *     path="/api/users",
 *     summary="Create a new user",
 *     tags={"Access Control"},
 *     security={{"bearerAuth":{}}},
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"name", "email", "password", "role"},
 *             @OA\Property(property="name", type="string"),
 *             @OA\Property(property="email", type="string"),
 *             @OA\Property(property="password", type="string"),
 *             @OA\Property(property="role", type="string"),
 *             @OA\Property(property="is_active", type="boolean"),
 *             @OA\Property(property="assigned_store_id", type="integer", nullable=true)
 *         )
 *     ),
 *     @OA\Response(response=201, description="User created")
 * )
 *
 * @OA\Get(
 *     path="/api/users/{user}",
 *     summary="Get user details",
 *     tags={"Access Control"},
 *     security={{"bearerAuth":{}}},
 *     @OA\Parameter(name="user", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Response(response=200, description="User info")
 * )
 *
 * @OA\Put(
 *     path="/api/users/{user}",
 *     summary="Update existing user",
 *     tags={"Access Control"},
 *     security={{"bearerAuth":{}}},
 *     @OA\Parameter(name="user", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\RequestBody(
 *         @OA\JsonContent(
 *             @OA\Property(property="name", type="string"),
 *             @OA\Property(property="email", type="string"),
 *             @OA\Property(property="role", type="string"),
 *             @OA\Property(property="is_active", type="boolean"),
 *             @OA\Property(property="assigned_store_id", type="integer", nullable=true)
 *         )
 *     ),
 *     @OA\Response(response=200, description="User updated")
 * )
 *
 * @OA\Delete(
 *     path="/api/users/{user}",
 *     summary="Delete a user",
 *     tags={"Access Control"},
 *     security={{"bearerAuth":{}}},
 *     @OA\Parameter(name="user", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Response(response=204, description="User deleted")
 * )
 *
 * @OA\Get(
 *     path="/api/roles",
 *     summary="Get all roles",
 *     tags={"Access Control"},
 *     security={{"bearerAuth":{}}},
 *     @OA\Response(response=200, description="Roles list")
 * )
 *
 * @OA\Get(
 *     path="/api/roles/{role}",
 *     summary="Get specific role details",
 *     tags={"Access Control"},
 *     security={{"bearerAuth":{}}},
 *     @OA\Parameter(name="role", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Response(response=200, description="Role details")
 * )
 *
 * @OA\Post(
 *     path="/api/roles/{role}/permissions",
 *     summary="Sync permissions for role",
 *     tags={"Access Control"},
 *     security={{"bearerAuth":{}}},
 *     @OA\Parameter(name="role", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"permissions"},
 *             @OA\Property(property="permissions", type="array", @OA\Items(type="string"))
 *         )
 *     ),
 *     @OA\Response(response=200, description="Permissions synced")
 * )
 */
class AccessControlDocs {}
