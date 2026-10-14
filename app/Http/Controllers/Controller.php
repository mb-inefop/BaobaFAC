<?php

namespace App\Http\Controllers;
use OpenApi\Attributes as OA;
#[OA\Info(
    version:"1.0.0",
    title:"BaobaFac API",
    description:"API para o sistema de Facturamento Electronico BaobaFac"
)]
#[OA\Server(
    url:"http://localhost:8000/api/V1.0",
    description:"Servidor Local"
)]
abstract class Controller
{
    //
}
