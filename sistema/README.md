# Sistema administrativo Método Grisa (Laravel 13 + Tailwind)

Painel administrativo (tudo do sistema raiz, exceto o portal do aluno) sobre o mesmo MySQL do EAD, mais a administração do
site/loja `metodogrisa`. Publicado em `https://eadmetodogrisa.com.br/sistema`. Acesso: perfis ADMIN, SUPERADMIN e PROFESSOR (limitado).

- **Motor de CRUD por metadados**: `config/modulos.php` declara ~60 módulos; colunas, tipos, obrigatoriedade e enums vêm do próprio banco
  (`app/Services/Modulos.php`, `app/Http/Controllers/ModuloController.php`). Busca, filtros, ordenação, CSV, lote, cópia, auditoria em `log`.
- **Telas especiais**: dashboard, turmas (vincular alunos/disciplinas), provas (questões, alunos, autorização, reabrir, PDF de notas),
  geração de aulas por etapa, financeiro (dashboard e relatórios), mailling (fila e envio), documentos (.docx/HTML → arquivo/zip),
  relatórios (pendências, aulas por professor, aniversariantes), backup SQL, loja (produtos, pedidos, contatos).
- **Loja**: tabelas `site_*` criadas pelo botão "Instalar tabelas da loja" (superadmin) no dashboard — aditivo, não altera tabelas existentes.
- **Notas fiscais (NFS-e Padrão Nacional)**: menu Financeiro → "Notas fiscais" e "Configuração fiscal" (`/fiscal`). Monta a DPS (XML v1.00), assina (XMLDSig, certificado A1 `.pfx` guardado criptografado),
  envia ao Sefin Nacional por TLS mútuo, guarda chave/XML, gera o DANFSe (oficial do ADN ou PDF local igual ao modelo), reconsulta e cancela. Tabelas `nf_config` e `nf_notas` (migration `2026_10_31_…`,
  instalada pelo botão da tela de configuração). Código em `app/Services/Fiscal`, `config/fiscal.php`. Sempre testar em **homologação** antes de virar para produção.

## Desenvolvimento local (SQLite com dados fictícios)
```bash
composer install && cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate:fresh --seed   # admin/super/prof/maria — senha senha123
php artisan serve && php artisan test
```
## Publicação
`deploy/montar_producao.sh <pasta>` e `python3 deploy/enviar_ftp.py ../.vscode/sftp.json <pasta> /public_html/sistema`.
Para envio automático de e-mails, agende no cron: `php artisan mailling:processar`.
