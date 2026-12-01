# Arquitectura e processamento em fila

## Organização da aplicação

As rotas em `routes/api.php` definem os caminhos, a autenticação e as restrições de papel. Os pedidos são tratados por Controllers, validados por Form Requests e encaminhados para Services e Repositories nos módulos que usam essas camadas. Models Eloquent e migrations definem os dados e as relações.

O fluxo Repository → Service → Controller é usado em vários módulos comerciais, mas não é universal; a autenticação, por exemplo, é tratada directamente no `AuthController`.

Relações principais:

- categorias e unidades de medida têm vários produtos;
- produtos pertencem a uma categoria e a uma unidade de medida e têm stock;
- vendas têm itens; cada item pertence a uma venda e a um produto;
- stocks pertencem a produtos e têm movimentos;
- facturas guardam os itens e valores históricos da venda no momento da emissão;
- pagamentos pertencem a vendas.

## Filas

O `.env.example` define `QUEUE_CONNECTION=database`, e as migrations criam as tabelas de jobs. O job `EnviarEmailRecuperacaoSenha` envia a mensagem de recuperação. Em desenvolvimento, mantenha um worker em execução:

```bash
php artisan queue:work
```

O processamento de fila não configura o serviço de email. Consulte [API e autenticação](api.md#recuperação-de-palavra-passe) para as limitações conhecidas do envio actual.
