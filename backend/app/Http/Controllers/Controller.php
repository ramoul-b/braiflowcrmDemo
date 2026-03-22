<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

/**
 * @OA\Info(
 *     version="1.0.0",
 *     title="CRM API",
 *     description="Documentation des endpoints CRM.\n\nUtilisez le paramètre de requête ?lang (en|fr|it) ou le header Accept-Language pour choisir la langue des messages."
 * )
 * @OA\Server(url="/", description="Application base URL")
 *
 * @OA\SecurityScheme(
 *     securityScheme="BearerAuth",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="Token",
 *     description="Envoyez le header Authorization: Bearer {access_token}"
 * )
 */
abstract class Controller extends BaseController
{
    use AuthorizesRequests;
    use ValidatesRequests;
}
