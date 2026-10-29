# Site Método Grisa (Laravel 13 + Tailwind)

Novo site do Instituto Método Grisa com a loja de livros e CDs integrada (39 produtos).

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed   # importa os produtos de database/data/produtos.json
php artisan serve
```

- Tailwind carregado via CDN (cores da marca em `layouts/app.blade.php`: azul-marinho `#1D1D36` / `#001D44`, dourado `#F5D536`).
- Conteúdo institucional: `resources/views/site`, `config/grisa.php`, `resources/content`.
- Loja: `app/Http/Controllers/LojaController.php`, `CarrinhoController.php`; pedidos ficam na tabela `pedidos`.
