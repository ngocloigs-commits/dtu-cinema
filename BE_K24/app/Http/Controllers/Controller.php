<?php

namespace App\Http\Controllers;

/**
 * @OA\OpenApi(
 *     @OA\Info(
 *         title="Cinema Management API",
 *         version="1.0.0",
 *         description="API quản lý rạp chiếu phim",
 *         @OA\Contact(
 *             email="admin@cinema.com",
 *             name="Cinema Admin"
 *         ),
 *         @OA\License(
 *             name="MIT",
 *             url="https://opensource.org/licenses/MIT"
 *         )
 *     ),
 *
 *     @OA\Server(
 *         url="http://localhost:8000/api",
 *         description="Development Server"
 *     ),
 *     @OA\Server(
 *         url="https://be24.deloydz.com/api",
 *         description="Production Server"
 *     )
 * )
 */
abstract class Controller extends BaseController
{
    //
}
