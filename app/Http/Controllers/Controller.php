<?php

namespace App\Http\Controllers;
use OpenApi\Attributes as OA;
#[OA\Info(
    version:"1.0.0",
    title:"BaobaFac API",
    description:"API para o sistema de Facturamento Electronico BaobaFac"
)]
#[OA\Server(
    url:"http://zm5tmta9up4ew8ozrh8xqien.77.216.168.72.sslip.io",
    description:"coolify Url"
)]
#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    
    type: 'http',
    scheme: 'bearer'
)]
#[OA\Tag(name: 'Autenticação', description: 'Login, recuperação de palavra-passe e sessão')]
#[OA\Tag(name: 'Utilizadores', description: 'Gestão dos utilizadores do sistema')]
#[OA\Tag(name: 'Clientes', description: 'Gestão dos clientes')]
#[OA\Tag(name: 'Empresa', description: 'Configuração e consulta da empresa')]
#[OA\Tag(name: 'Categorias', description: 'Gestão das categorias de produtos')]
#[OA\Tag(name: 'Unidades de medida', description: 'Gestão das unidades de medida')]
#[OA\Tag(name: 'Produtos', description: 'Gestão dos produtos')]
#[OA\Tag(name: 'Stocks', description: 'Gestão dos stocks')]
#[OA\Tag(name: 'Movimentos de stock', description: 'Consulta e registo dos movimentos de stock')]
#[OA\Tag(name: 'Vendas', description: 'Registo e gestão das vendas')]
#[OA\Tag(name: 'Itens de venda', description: 'Gestão dos itens das vendas')]
#[OA\Tag(name: 'Métodos de Pagamento', description: 'Gestão dos métodos de pagamento disponíveis')]
#[OA\Tag(name: 'Pagamentos', description: 'Operações e situação financeira dos pagamentos')]
#[OA\Tag(name: 'Facturas', description: 'Emissão e consulta de facturas')]
abstract class Controller
{
    //
}
