# API, autenticação e permissões

## Base URL e autenticação

Os endpoints da API usam o prefixo `/api/v1`. O login e os endpoints de recuperação de palavra-passe são públicos:

| Método | Endpoint | Acesso |
| --- | --- | --- |
| `POST` | `/api/v1/login` | Público |
| `POST` | `/api/v1/recuperar-senha` | Público |
| `POST` | `/api/v1/redefinir-senha` | Público |
| `GET` | `/api/v1/me` | Sanctum |
| `POST` | `/api/v1/logout` | Sanctum |
| `POST` | `/api/v1/refresh` | Sanctum |

O login recebe `email` e `password` e devolve um token Sanctum. Inclua-o nos pedidos protegidos:

```http
Authorization: Bearer <TOKEN>
```

Exemplo de login:

```bash
curl -X POST http://127.0.0.1:8000/api/v1/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email":"<EMAIL_DO_ADMIN>","password":"<PALAVRA-PASSE_DEFINIDA>"}'
```

Use os dados escolhidos ao criar o administrador inicial. `logout` revoga o token actual e `refresh` emite outro token e revoga o anterior.

## Recursos e papéis

As rotas abaixo exigem autenticação Sanctum, além do papel indicado. Os nomes dos papéis são `admin`, `gerente` e `caixa`.

| Recurso | Rotas principais | Papéis |
| --- | --- | --- |
| Utilizadores | `/users` e `/users/{id}` (CRUD) | `admin` |
| Empresa | `/empresa` (criar), `/empresa/{id}` (consultar/actualizar) | `admin` |
| Auditoria | `/auditoria`, `/auditoria/{id}`, `/auditoria/modulo/{modulo}`, `/auditoria/entidade/{entidade}/{id}`, `/auditoria/utilizador/{id}` | `admin`, `gerente` |
| Categorias | `/categorias` e `/categorias/{categoria}` (CRUD); também existe o caminho compatível `/categoria` | Leitura: todos; escrita: `admin` |
| Produtos | `/produtos` e `/produtos/{produto}` (CRUD) | Leitura: todos; escrita: `admin` |
| Clientes | `/clientes` e `/clientes/{cliente}` (CRUD) | Leitura/criação/actualização: `admin`, `gerente`; eliminação: `admin` |
| Stock | `/stocks` e `/stocks/{stock}` (CRUD) | Leitura: `admin`, `gerente`; escrita: `admin` |
| Movimentos de stock | `/stock-moviments`, `/stock-moviments/{stockMoviment}` e criação | Leitura: `admin`, `gerente`; criação: `admin` |
| Unidades de medida | `/unidades-medidas` e `/unidades-medidas/{unidadeMedida}` (CRUD) | `admin` |
| Vendas e itens | `/vendas`, `/vendas/{id}`, `/vendas/{id}/itens`, `/venda-itens` | `admin`, `gerente`, `caixa` |
| Métodos de pagamento | `/metodos-pagamento` e `/metodos-pagamento/{metodo}` | Leitura: todos; escrita: `admin` |
| Pagamentos | `/pagamentos`, `/vendas/{venda}/pagamentos`, `/pagamentos/{pagamento}/confirmar` e `/cancelar`, `/vendas/{venda}/situacao-financeira` | `admin`, `gerente`, `caixa` |
| Facturas | `/facturas`, `/facturas/{factura}`, `/facturas/{factura}/itens`, `/facturas/{factura}/pdf` | `admin`, `gerente`, `caixa` |
| Relatórios | `/relatorios/dashboard`, `/relatorios/vendas`, `/relatorios/pagamentos`, `/relatorios/produtos`, `/relatorios/stock`, `/relatorios/clientes`, `/relatorios/facturas` | `admin`, `gerente` |

Os relatórios devolvem PDF. Existe ainda a rota compatível `/relatorios/{tipo}/pdf`. Os filtros, formatos e regras dos relatórios estão documentados em [Relatórios](relatorios-tecnico.md). A lista exacta de métodos e caminhos está em [`routes/api.php`](../routes/api.php); o Swagger pode não incluir todas as rotas.

## Recuperação de palavra-passe

Os endpoints estão implementados, mas o fluxo actual não deve ser usado como mecanismo de recuperação em produção sem revisão:

- responde `404` para um email inexistente;
- inclui o token de redefinição na resposta de `recuperar-senha`;
- o link gerado usa `http://127.0.0.1:8000`;
- o job envia a mensagem para um destinatário fixo no código;
- o envio depende da configuração de mail e de um worker da fila.

Para processar jobs em desenvolvimento, execute num terminal separado:

```bash
php artisan queue:work
```

O `.env.example` usa a fila `database` e o mailer de log. A configuração de email e o destinatário actual não representam um serviço de envio pronto para produção.
