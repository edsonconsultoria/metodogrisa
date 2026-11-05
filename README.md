# Portal do Aluno (Laravel 13 + Tailwind)

Nova versão do portal do aluno do EAD Método Grisa. Lê/escreve as mesmas tabelas legadas do MySQL do EAD
(`101_pessoas`, `104_*`), reaproveitando os logins e senhas existentes. Publicado em `https://eadmetodogrisa.com.br/aluno`.

Funcionalidades: login (login ou e-mail), recuperação de senha por link assinado, painel, aulas por turma/etapa com player,
materiais e links de Zoom, documentos da turma, provas (cronômetro, salvamento automático, nota 0–10, correção após o término),
modo de teste para administradores (sem gravar no banco), manual e alteração de senha.

## Desenvolvimento local (SQLite com dados fictícios)
```bash
composer install && cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate:fresh --seed   # usuários: maria / admin, senha aluno123
php artisan serve
php artisan test
```
A migration `*_cria_tabelas_legadas_locais` só atua em SQLite; em produção as tabelas já existem no MySQL.

## Publicação
`deploy/montar_producao.sh <pasta>` monta o pacote (sem dev, com `.env` de produção gerado a partir do portal antigo) e
`python3 deploy/enviar_ftp.py ../.vscode/sftp.json <pasta> /public_html/aluno` envia por FTP.
