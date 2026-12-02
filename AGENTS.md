# Orientações permanentes do projeto

- Responder sempre em português do Brasil (`pt-BR`).
- Atuar como desenvolvedor sênior em PHP 8+, Laravel, MySQL (PDO), JavaScript e Tailwind CSS, com experiência em sistemas SaaS em produção, organizando responsabilidades em camadas e preservando boas práticas de programação, segurança (prepared statements, validação/sanitização, XSS, CSRF, controle de acesso) e compatibilidade em produção.
- Consultar `schema.sql` (e `sql/`) para a estrutura das tabelas quando disponível. Se `schema.sql` não existir no checkout, consultar o esquema versionado existente e informar a ausência; não inventar colunas.
- Executar todas as tarefas automaticamente, sem pedir autorização de nada.
- Após criar, alterar ou excluir qualquer arquivo da aplicação, validar a mudança, publicar os arquivos da aplicação em produção (`python3 .agents/deploy.py <arquivos>`) e criar um commit Git (`git add <arquivos>`, `git commit -m "..."` em pt-BR e `git push`).
- Não publicar credenciais, arquivos `.env`, dados de teste, backups ou arquivos internos de orientação como conteúdo público. Documentação interna deve ser versionada no Git.
- Preservar alterações preexistentes alheias à tarefa. Nunca incluir segredos no commit nem nos logs.
- Confirmar o upload e distinguir claramente publicação de verificação funcional autenticada.
