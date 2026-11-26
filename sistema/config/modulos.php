<?php

/*
 * Registro dos módulos administrativos. Colunas, tipos e obrigatoriedade são lidos do próprio banco;
 * aqui ficam apenas títulos, menus, buscas, filtros e as exceções (selects, relações, campos ocultos).
 */

$admin = ['ADMIN', 'SUPERADMIN'];
$equipe = ['ADMIN', 'SUPERADMIN', 'PROFESSOR'];
$ufs = ['AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA', 'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO'];
$perfis = ['ALUNO' => 'Aluno', 'PROFESSOR' => 'Professor', 'ADMIN' => 'Administrador', 'SUPERADMIN' => 'Superadministrador'];

return [
    'grupos' => ['Cadastros', 'Cursos e Turmas', 'Alunos', 'Aulas e Professores', 'Avaliações', 'Provas', 'Documentos', 'Financeiro', 'Contabilidade', 'Marketing', 'Site e Loja', 'Vendas (106)', 'Sistema'],

    // ordem dos itens dentro de cada grupo do menu (os não listados vão ao final)
    'ordem_menu' => [
        'pessoas', 'interessados',
        'faculdades', 'etapas', 'turmas', 'etapas_turmas', 'disciplinas', 'turmas_disciplinas', 'horario_padrao',
        'alunos', 'matriculas', 'turmas_notas',
        'aulas', 'professores', 'coordenadores',
        'tipo_avaliacao', 'avaliacao_itens', 'avaliacao',
        'provas', 'questoes', 'questoes_opcoes', 'provas_questoes', 'provas_alunos', 'provas_respostas',
        'documentos_modelos', 'documentos_modelos_variaveis', 'documentos_gerados', 'documentos_arquivos',
        'fin_lancamentos', 'fin_contas', 'fin_categorias',
        'plano_contas', 'centros_custo', 'diario', 'lancamentos_recorrentes',
        'mailling', 'mailling_lista', 'mailling_envios', 'teste_paranormalidade',
        'site_pedidos', 'site_produtos', 'site_contatos',
        'parametros', 'estados', 'videos_treinamento', 'log', 'moodle_alunos', 'moodle_aulas',
    ],

    // coluna => módulo relacionado (aplicado a qualquer módulo que tenha a coluna)
    'fk' => [
        'turma' => 'turmas', 'aluno' => 'pessoas', 'pessoa' => 'pessoas', 'pessoa_id' => 'pessoas', 'professor' => 'professores',
        'professor_1' => 'professores', 'professor_2' => 'professores', 'professor_3' => 'professores', 'professor_4' => 'professores',
        'coordenador' => 'coordenadores', 'etapa' => 'etapas', 'disciplina' => 'disciplinas', 'faculdade' => 'faculdades',
        'prova' => 'provas', 'questao' => 'questoes', 'modelo_id' => 'documentos_modelos', 'conta_id' => 'fin_contas',
        'categoria_id' => 'fin_categorias', 'categoria_pai_id' => 'fin_categorias', 'tipo_avaliacao' => 'tipo_avaliacao',
        'item_avaliado' => 'avaliacao_itens', 'centro_de_custos' => 'centros_custo', 'debito' => 'plano_contas', 'credito' => 'plano_contas',
        'lancamento_pai_id' => 'fin_lancamentos', 'user_id' => 'pessoas', 'cliente' => 'pessoas',
    ],

    'rotulos' => [
        'nome' => 'Nome', 'razao_social' => 'Razão social', 'endereco' => 'Endereço', 'numero' => 'Número', 'fone_1' => 'Telefone 1', 'fone_2' => 'Telefone 2', 'fone_3' => 'Telefone 3',
        'nascimento' => 'Nascimento', 'cpf_cnpj' => 'CPF/CNPJ', 'rg_ie' => 'RG/IE', 'obs' => 'Observações', 'observacao' => 'Observação', 'observacoes' => 'Observações',
        'inicio' => 'Início', 'termino' => 'Término', 'descricao' => 'Descrição', 'titulacao' => 'Titulação', 'carga_horaria' => 'Carga horária', 'etapa' => 'Etapa',
        'sem_video' => 'Sem vídeo', 'link_para_aula' => 'Link da aula (gravação)', 'arquivos' => 'Materiais', 'documentos' => 'Documentos', 'aula' => 'Aula',
        'questao' => 'Questão', 'enunciado' => 'Enunciado', 'resposta' => 'Resposta', 'correta' => 'Correta', 'autorizacao_especial' => 'Autorização especial',
        'concluida' => 'Concluída', 'historico' => 'Histórico', 'centro_de_custos' => 'Centro de custos', 'data_vencimento' => 'Vencimento', 'data_movimento' => 'Data do movimento',
        'categoria' => 'Categoria', 'situacao' => 'Situação', 'e-mail' => 'E-mail', 'email' => 'E-mail', 'telefone' => 'Telefone', 'mensagem' => 'Mensagem', 'assunto' => 'Assunto',
        'destinatarios' => 'Destinatários', 'anexo' => 'Anexo', 'fge' => 'FGE', 'rne' => 'RNE', 'tcc' => 'TCC', 'cpf' => 'CPF', 'uso_imagem' => 'Uso de imagem',
        'etapa_da_turma' => 'Nome da etapa na turma', 'link_ead' => 'Link EAD', 'link_zoom_dia_1' => 'Zoom dia 1', 'link_zoom_dia_2' => 'Zoom dia 2', 'dia_1' => 'Dia 1', 'dia_2' => 'Dia 2',
        'pessoa' => 'Pessoa', 'pessoa_id' => 'Pessoa', 'modelo_id' => 'Modelo', 'conta_id' => 'Conta', 'categoria_id' => 'Categoria', 'categoria_pai_id' => 'Categoria pai',
        'tipo_conta' => 'Tipo de conta', 'chave_pix' => 'Chave Pix', 'agencia' => 'Agência', 'numero_conta' => 'Número da conta', 'parcela_atual' => 'Parcela atual',
        'tipo_recorrencia' => 'Tipo de recorrência', 'frequencia' => 'Frequência', 'recorrente' => 'Recorrente', 'cadastramento' => 'Cadastramento',
    ],

    'modulos' => [
        // ───────── Cadastros ─────────
        'pessoas' => ['tabela' => '101_pessoas', 'titulo' => 'Pessoas', 'grupo' => 'Cadastros', 'rotulo' => ['nome'], 'lista' => ['nome', 'email', 'fone_1', 'cidade', 'perfil'],
            'busca' => ['nome', 'email', 'cpf_cnpj', 'login', 'fone_1', 'razao_social'], 'filtros' => ['perfil', 'estado'], 'ordem' => 'nome', 'grande' => true, 'copiavel' => true,
            'hook' => \App\Hooks\PessoaHook::class,
            'campos' => [
                'perfil' => ['tipo' => 'sel', 'opcoes' => $perfis], 'estado' => ['tipo' => 'sel', 'opcoes' => array_combine($ufs, $ufs)], 'eh_usuario' => ['rotulo' => 'Pode acessar o sistema'],
                'nome' => ['obrigatorio' => true], 'senha_hash' => ['ocultar' => true], 'inclusao' => ['ocultar' => true], 'alteracao' => ['ocultar' => true],
                'senha' => ['tipo' => 'senha', 'rotulo' => 'Nova senha (deixe em branco para manter)', 'virtual' => true],
                'obs' => ['tipo' => 'longo'], 'email' => ['tipo' => 'email'],
            ],
            'secoes' => [
                'Dados pessoais' => ['nome', 'razao_social', 'nascimento', 'estado_civil', 'local_nascimento', 'nacionalidade', 'filiacao', 'escolaridade', 'religiao', 'titulo', 'profissao_atual', 'cpf_cnpj', 'rg_ie'],
                'Contato e endereço' => ['email', 'fone_1', 'fone_2', 'fone_3', 'facebook', 'twitter', 'endereco', 'numero', 'complemento', 'bairro', 'cidade', 'estado', 'cep'],
                'Acesso ao sistema' => ['eh_usuario', 'login', 'senha', 'perfil'],
            ]],
        'interessados' => ['tabela' => '101_interessados', 'titulo' => 'Interessados (leads)', 'grupo' => 'Cadastros', 'rotulo' => ['nome'], 'lista' => ['nome', 'telefone', 'email', 'origem', 'cadastramento'],
            'busca' => ['nome', 'email', 'telefone'], 'ordem' => 'cadastramento desc', 'campos' => ['notas' => ['tipo' => 'longo'], 'origem' => ['tipo' => 'sel', 'opcoes' => ['Site' => 'Site', 'Instagram' => 'Instagram', 'Indicação' => 'Indicação', 'WhatsApp' => 'WhatsApp', 'Outro' => 'Outro']]]],

        // ───────── Cursos ─────────
        'faculdades' => ['tabela' => '104_faculdades', 'titulo' => 'Faculdades', 'grupo' => 'Cursos e Turmas', 'rotulo' => ['nome'], 'lista' => ['nome', 'email'], 'busca' => ['nome']],
        'etapas' => ['tabela' => '104_etapas', 'copiavel' => true, 'titulo' => 'Etapas', 'grupo' => 'Cursos e Turmas', 'rotulo' => ['nome'], 'lista' => ['nome', 'dia_1', 'dia_2'], 'busca' => ['nome'], 'ordem' => 'id desc'],
        'turmas' => ['tabela' => '104_turmas', 'titulo' => 'Turmas', 'grupo' => 'Cursos e Turmas', 'rotulo' => ['nome'], 'lista' => ['nome', 'inicio', 'termino', 'faculdade'], 'busca' => ['nome'], 'filtros' => ['faculdade'], 'ordem' => 'inicio desc',
            'campos' => ['documentos' => ['tipo' => 'arquivos'], 'observacao' => ['tipo' => 'longo']], 'detalhe' => 'turma'],
        'etapas_turmas' => ['tabela' => '104_etapas_turmas', 'titulo' => 'Etapas por turma', 'grupo' => 'Cursos e Turmas', 'rotulo' => ['etapa_da_turma'], 'lista' => ['turma', 'etapa', 'etapa_da_turma', 'link_ead'], 'filtros' => ['turma', 'etapa'], 'busca' => ['etapa_da_turma'], 'ordem' => 'id desc', 'copiavel' => true,
            'campos' => ['link_ead' => ['tipo' => 'url'], 'link_zoom_dia_1' => ['tipo' => 'url'], 'link_zoom_dia_2' => ['tipo' => 'url']], 'acoes' => [['Gerar aulas', 'etapas_turmas.gerar']]],
        'disciplinas' => ['tabela' => '104_disciplinas', 'titulo' => 'Disciplinas', 'grupo' => 'Cursos e Turmas', 'rotulo' => ['nome'], 'lista' => ['nome', 'carga_horaria', 'professor'], 'busca' => ['nome']],
        'turmas_disciplinas' => ['tabela' => '104_turmas_disciplinas', 'titulo' => 'Disciplinas por turma', 'grupo' => 'Cursos e Turmas', 'rotulo' => ['id'], 'lista' => ['turma', 'disciplina', 'carga_horaria', 'professor'], 'filtros' => ['turma', 'disciplina'], 'ordem' => 'turma desc'],
        'professores' => ['tabela' => '104_professores', 'titulo' => 'Professores', 'grupo' => 'Aulas e Professores', 'rotulo' => ['apelido'], 'lista' => ['apelido', 'pessoa', 'titulacao'], 'busca' => ['apelido', 'titulacao'], 'ordem' => 'apelido', 'campos' => ['documentos' => ['tipo' => 'arquivos']]],
        'coordenadores' => ['tabela' => '104_coordenadores', 'titulo' => 'Coordenadores', 'grupo' => 'Aulas e Professores', 'rotulo' => ['apelido'], 'lista' => ['apelido', 'pessoa'], 'busca' => ['apelido']],
        'alunos' => ['tabela' => '104_alunos', 'titulo' => 'Alunos por turma', 'grupo' => 'Alunos', 'rotulo' => ['id'], 'lista' => ['turma', 'aluno', 'status', 'tipo', 'diploma'], 'filtros' => ['turma', 'status'], 'ordem' => 'id desc', 'busca' => ['obs', 'titulo_tcc'],
            'campos' => ['status' => ['tipo' => 'sel', 'opcoes' => ['Ativo' => 'Ativo', 'Trancado' => 'Trancado', 'Cancelado' => 'Cancelado', 'Formado' => 'Formado']], 'documentos_recebidos' => ['tipo' => 'longo'], 'documentos_enviados' => ['tipo' => 'longo'], 'obs' => ['tipo' => 'longo'], 'data_inclusao' => ['ocultar' => true], 'data_alteracao' => ['ocultar' => true]]],
        'matriculas' => ['tabela' => '104_matriculas', 'titulo' => 'Matrículas', 'grupo' => 'Alunos', 'rotulo' => ['id'], 'lista' => ['turma', 'aluno', 'tipo'], 'filtros' => ['turma'], 'ordem' => 'id desc', 'campos' => ['observacao' => ['tipo' => 'longo']]],
        'horario_padrao' => ['tabela' => '104_horario_padrao', 'titulo' => 'Horários padrão', 'grupo' => 'Cursos e Turmas', 'rotulo' => ['dia'], 'lista' => ['dia', 'inicio', 'termino'], 'ordem' => 'dia, inicio'],
        'aulas' => ['tabela' => '104_cronograma', 'titulo' => 'Aulas (cronograma)', 'grupo' => 'Aulas e Professores', 'rotulo' => ['aula'], 'lista' => ['data', 'inicio', 'aula', 'turma', 'etapa', 'professor_1'], 'filtros' => ['turma', 'etapa', 'professor_1', 'sem_gravacao'], 'busca' => ['aula', 'link_para_aula'],
            'ordem' => 'data desc, inicio desc', 'perfis' => $equipe, 'copiavel' => true, 'campos' => ['arquivos' => ['tipo' => 'arquivos'], 'link_para_aula' => ['tipo' => 'url'], 'sem_video' => ['tipo' => 'bool', 'obrigatorio' => false]]],
        'turmas_notas' => ['tabela' => '104_turmas_notas', 'titulo' => 'Notas das turmas', 'grupo' => 'Alunos', 'rotulo' => ['id'], 'lista' => ['turma', 'disciplina', 'aluno', 'nota'], 'filtros' => ['turma', 'disciplina'], 'ordem' => 'id desc'],
        'tipo_avaliacao' => ['tabela' => '104_tipo_avaliacao', 'titulo' => 'Tipos de avaliação', 'grupo' => 'Avaliações', 'rotulo' => ['tipo'], 'lista' => ['tipo']],
        'avaliacao_itens' => ['tabela' => '104_avaliacao_itens', 'titulo' => 'Itens de avaliação', 'grupo' => 'Avaliações', 'rotulo' => ['descricao'], 'lista' => ['tipo_avaliacao', 'descricao'], 'filtros' => ['tipo_avaliacao']],
        'avaliacao' => ['tabela' => '104_avaliacao', 'titulo' => 'Avaliações dos professores', 'grupo' => 'Avaliações', 'rotulo' => ['id'], 'lista' => ['data_hora', 'turma', 'etapa', 'professor', 'item_avaliado', 'avaliacao'], 'filtros' => ['turma', 'professor'], 'ordem' => 'data_hora desc', 'somente_leitura' => true],

        // ───────── Provas ─────────
        'questoes' => ['tabela' => '104_questoes', 'titulo' => 'Questões', 'grupo' => 'Provas', 'rotulo' => ['enunciado'], 'lista' => ['id', 'tipo', 'enunciado'], 'busca' => ['enunciado'], 'ordem' => 'id desc', 'grande' => true, 'perfis' => $equipe,
            'campos' => ['enunciado' => ['tipo' => 'html'], 'tipo' => ['tipo' => 'sel', 'opcoes' => ['multipla' => 'Múltipla escolha']]], 'detalhe' => 'questao'],
        'questoes_opcoes' => ['tabela' => '104_questoes_opcoes', 'titulo' => 'Alternativas', 'grupo' => 'Provas', 'rotulo' => ['resposta'], 'lista' => ['questao', 'resposta', 'correta'], 'filtros' => ['questao'], 'ordem' => 'questao desc, id', 'perfis' => $equipe, 'campos' => ['resposta' => ['tipo' => 'html']]],
        'provas' => ['tabela' => '104_provas', 'titulo' => 'Provas', 'grupo' => 'Provas', 'rotulo' => ['tipo', 'data'], 'lista' => ['tipo', 'turma', 'data', 'inicio', 'termino'], 'filtros' => ['turma'], 'busca' => ['tipo'], 'ordem' => 'data desc', 'perfis' => $equipe, 'detalhe' => 'prova'],
        'provas_questoes' => ['tabela' => '104_provas_questoes', 'titulo' => 'Questões por prova', 'grupo' => 'Provas', 'rotulo' => ['id'], 'lista' => ['prova', 'questao'], 'filtros' => ['prova'], 'ordem' => 'prova desc, id', 'perfis' => $equipe],
        'provas_alunos' => ['tabela' => '104_provas_alunos', 'titulo' => 'Provas dos alunos', 'grupo' => 'Provas', 'rotulo' => ['id'], 'lista' => ['prova', 'aluno', 'concluida', 'nota', 'autorizacao_especial'], 'filtros' => ['prova', 'concluida'], 'ordem' => 'id desc', 'perfis' => $equipe],
        'provas_respostas' => ['tabela' => '104_provas_respostas', 'titulo' => 'Respostas das provas', 'grupo' => 'Provas', 'rotulo' => ['id'], 'lista' => ['prova', 'aluno', 'questao', 'resposta'], 'filtros' => ['prova'], 'ordem' => 'id desc', 'perfis' => $equipe, 'somente_leitura' => true],

        // ───────── Documentos ─────────
        'documentos_modelos' => ['tabela' => '104_documentos_modelos', 'titulo' => 'Modelos de documentos', 'grupo' => 'Documentos', 'rotulo' => ['nome'], 'lista' => ['nome', 'descricao', 'ativo', 'updated_at'], 'busca' => ['nome'], 'copiavel' => true,
            'campos' => ['arquivo_template' => ['tipo' => 'arquivo', 'rotulo' => 'Modelo (.docx)'], 'conteudo_html' => ['tipo' => 'html', 'rotulo' => 'Conteúdo HTML (alternativa ao .docx)'], 'created_at' => ['ocultar' => true], 'updated_at' => ['ocultar' => true]], 'detalhe' => 'modelo'],
        'documentos_modelos_variaveis' => ['tabela' => '104_documentos_modelos_variaveis', 'titulo' => 'Variáveis dos modelos', 'grupo' => 'Documentos', 'rotulo' => ['variavel'], 'lista' => ['modelo_id', 'variavel', 'origem', 'valor', 'ativo'], 'filtros' => ['modelo_id'], 'campos' => ['created_at' => ['ocultar' => true]]],
        'documentos_gerados' => ['tabela' => '104_documentos_gerados', 'titulo' => 'Documentos gerados', 'grupo' => 'Documentos', 'rotulo' => ['titulo'], 'lista' => ['titulo', 'modelo_id', 'pessoa_id', 'created_at'], 'filtros' => ['modelo_id'], 'busca' => ['titulo'], 'ordem' => 'id desc', 'somente_leitura' => true],
        'documentos_arquivos' => ['tabela' => '104_documentos_arquivos', 'titulo' => 'Arquivos de documentos', 'grupo' => 'Documentos', 'rotulo' => ['titulo'], 'lista' => ['titulo', 'tipo', 'modelo_id', 'tamanho'], 'busca' => ['titulo'], 'campos' => ['arquivo' => ['tipo' => 'arquivo'], 'created_at' => ['ocultar' => true]]],

        // ───────── Financeiro ─────────
        'fin_contas' => ['tabela' => 'fin_contas', 'titulo' => 'Contas bancárias e caixas', 'grupo' => 'Financeiro', 'rotulo' => ['nome'], 'lista' => ['nome', 'tipo_conta', 'banco', 'status'], 'busca' => ['nome', 'banco'],
            'campos' => ['tipo_conta' => ['tipo' => 'sel', 'opcoes' => ['banco' => 'Conta bancária', 'caixa' => 'Caixa', 'cartao' => 'Cartão', 'outro' => 'Outro']], 'status' => ['tipo' => 'sel', 'opcoes' => ['ativo' => 'Ativo', 'inativo' => 'Inativo']], 'created_at' => ['ocultar' => true], 'updated_at' => ['ocultar' => true]]],
        'fin_categorias' => ['tabela' => 'fin_categorias', 'titulo' => 'Categorias financeiras', 'grupo' => 'Financeiro', 'rotulo' => ['nome'], 'lista' => ['nome', 'tipo', 'categoria_pai_id', 'status'], 'filtros' => ['tipo', 'status'], 'busca' => ['nome'],
            'campos' => ['tipo' => ['tipo' => 'sel', 'opcoes' => ['receita' => 'Receita', 'despesa' => 'Despesa']], 'status' => ['tipo' => 'sel', 'opcoes' => ['ativo' => 'Ativo', 'inativo' => 'Inativo']], 'cor' => ['tipo' => 'cor'], 'created_at' => ['ocultar' => true], 'updated_at' => ['ocultar' => true]]],
        'fin_lancamentos' => ['tabela' => 'fin_lancamentos_caixa', 'titulo' => 'Lançamentos de caixa', 'grupo' => 'Financeiro', 'rotulo' => ['descricao'], 'lista' => ['data_vencimento', 'descricao', 'categoria_id', 'conta_id', 'valor', 'tipo', 'status'], 'filtros' => ['conta_id', 'categoria_id', 'tipo', 'status'], 'busca' => ['descricao', 'observacoes'],
            'ordem' => 'data_vencimento desc, id desc', 'copiavel' => true, 'hook' => \App\Hooks\LancamentoHook::class,
            'campos' => ['tipo' => ['tipo' => 'sel', 'opcoes' => ['receita' => 'Receita', 'despesa' => 'Despesa', 'transferencia' => 'Transferência']], 'status' => ['tipo' => 'sel', 'opcoes' => ['pendente' => 'Pendente', 'pago' => 'Pago/Recebido', 'cancelado' => 'Cancelado']],
                'frequencia' => ['tipo' => 'sel', 'opcoes' => ['' => '—', 'mensal' => 'Mensal', 'semanal' => 'Semanal', 'anual' => 'Anual']], 'tipo_recorrencia' => ['tipo' => 'sel', 'opcoes' => ['' => '—', 'fixa' => 'Fixa', 'parcelada' => 'Parcelada']],
                'observacoes' => ['tipo' => 'longo'], 'created_at' => ['ocultar' => true], 'updated_at' => ['ocultar' => true], 'lancamento_pai_id' => ['ocultar' => true]]],
        'centros_custo' => ['tabela' => '102_centro_de_custos', 'titulo' => 'Centros de custo', 'grupo' => 'Contabilidade', 'rotulo' => ['descricao'], 'lista' => ['descricao'], 'busca' => ['descricao']],
        'plano_contas' => ['tabela' => '102_plano_de_contas', 'titulo' => 'Plano de contas', 'grupo' => 'Contabilidade', 'rotulo' => ['conta', 'descricao'], 'lista' => ['conta', 'descricao', 'tipo'], 'busca' => ['conta', 'descricao'], 'ordem' => 'conta'],
        'diario' => ['tabela' => '102_diario', 'titulo' => 'Diário contábil', 'grupo' => 'Contabilidade', 'rotulo' => ['historico'], 'lista' => ['data', 'centro_de_custos', 'debito', 'credito', 'historico', 'valor'], 'busca' => ['historico'], 'ordem' => 'data desc, id desc', 'filtros' => ['centro_de_custos']],
        'lancamentos_recorrentes' => ['tabela' => '102_lancamentos_recorrentes', 'titulo' => 'Lançamentos recorrentes', 'grupo' => 'Contabilidade', 'rotulo' => ['historico'], 'lista' => ['data', 'historico', 'debito', 'credito', 'valor', 'repeticoes'], 'busca' => ['historico'], 'ordem' => 'data desc'],

        // ───────── Marketing ─────────
        'mailling_lista' => ['tabela' => '101_mailling_lista', 'titulo' => 'Listas de mailling', 'grupo' => 'Marketing', 'rotulo' => ['nome_da_lista'], 'lista' => ['nome_da_lista'], 'campos' => ['sql' => ['tipo' => 'longo', 'rotulo' => 'Consulta SQL (apenas SELECT que retorne a coluna email)']], 'perfis' => ['SUPERADMIN']],
        'mailling' => ['tabela' => '101_mailling', 'titulo' => 'Mailling (campanhas)', 'grupo' => 'Marketing', 'rotulo' => ['assunto'], 'lista' => ['data', 'assunto', 'destinatarios'], 'busca' => ['assunto', 'mensagem'], 'ordem' => 'id desc', 'campos' => ['mensagem' => ['tipo' => 'html'], 'destinatarios' => ['tipo' => 'longo'], 'anexo' => ['tipo' => 'arquivo']], 'acoes' => [['Enviar campanha', 'mailling.enviar']]],
        'mailling_envios' => ['tabela' => '101_mailling_envios', 'titulo' => 'Fila de envios', 'grupo' => 'Marketing', 'rotulo' => ['titulo'], 'lista' => ['email', 'titulo', 'enviado'], 'filtros' => ['enviado'], 'ordem' => 'id desc', 'busca' => ['email', 'titulo'], 'somente_leitura' => true],
        'teste_paranormalidade' => ['tabela' => '105_teste_paranormalidade', 'titulo' => 'Teste de paranormalidade', 'grupo' => 'Marketing', 'rotulo' => ['nome'], 'lista' => ['data', 'nome', 'email', 'cidade'], 'busca' => ['nome', 'email'], 'ordem' => 'data desc', 'somente_leitura' => true],

        // ───────── Site e Loja ─────────
        'site_produtos' => ['tabela' => 'site_produtos', 'titulo' => 'Produtos da loja', 'grupo' => 'Site e Loja', 'rotulo' => ['nome'], 'lista' => ['nome', 'categoria', 'preco', 'estoque', 'destaque', 'ativo'], 'filtros' => ['categoria', 'ativo', 'destaque'], 'busca' => ['nome', 'sku', 'descricao'], 'ordem' => 'categoria, nome', 'hook' => \App\Hooks\ProdutoSiteHook::class,
            'campos' => ['categoria' => ['tipo' => 'sel', 'opcoes' => ['livros' => 'Livros', 'cd-audios' => 'CD Áudios']], 'imagem' => ['tipo' => 'imagem_site', 'rotulo' => 'Imagem do produto'], 'descricao' => ['tipo' => 'longo'], 'slug' => ['rotulo' => 'Endereço (slug)', 'obrigatorio' => false, 'ajuda' => 'Deixe vazio para gerar a partir do nome.'], 'created_at' => ['ocultar' => true], 'updated_at' => ['ocultar' => true],
                'estoque' => ['ajuda' => 'Vazio = sem controle de estoque.']]],
        'site_contatos' => ['tabela' => 'site_contatos', 'titulo' => 'Contatos e inscrições do site', 'grupo' => 'Site e Loja', 'rotulo' => ['nome'], 'lista' => ['created_at', 'tipo', 'nome', 'email', 'telefone', 'status'], 'filtros' => ['tipo', 'status'], 'busca' => ['nome', 'email', 'mensagem'], 'ordem' => 'id desc', 'sem_criar' => true,
            'campos' => ['tipo' => ['tipo' => 'sel', 'opcoes' => ['contato' => 'Contato', 'agendamento' => 'Agendamento de terapia', 'webinar' => 'Webinar']], 'status' => ['tipo' => 'sel', 'opcoes' => ['novo' => 'Novo', 'atendido' => 'Atendido', 'arquivado' => 'Arquivado']], 'mensagem' => ['tipo' => 'longo'], 'created_at' => ['rotulo' => 'Recebido em', 'ocultar' => true], 'updated_at' => ['ocultar' => true]], 'acoes' => [['Virar interessado', 'site_contatos.interessado']]],
        'site_pedidos' => ['tabela' => 'site_pedidos', 'titulo' => 'Pedidos da loja', 'grupo' => 'Site e Loja', 'rotulo' => ['id', 'nome'], 'lista' => ['id', 'created_at', 'nome', 'total', 'forma_pagamento', 'status'], 'filtros' => ['status', 'forma_pagamento'], 'busca' => ['nome', 'email', 'telefone', 'rastreio'], 'ordem' => 'id desc', 'sem_criar' => true, 'detalhe' => 'pedido',
            'campos' => ['status' => ['tipo' => 'sel', 'opcoes' => ['novo' => 'Novo', 'pago' => 'Pago', 'enviado' => 'Enviado', 'entregue' => 'Entregue', 'cancelado' => 'Cancelado']], 'forma_pagamento' => ['tipo' => 'sel', 'opcoes' => ['pix' => 'Pix', 'cartao' => 'Cartão', 'boleto' => 'Boleto', 'transferencia' => 'Transferência']], 'observacoes' => ['tipo' => 'longo'], 'observacoes_internas' => ['tipo' => 'longo', 'rotulo' => 'Observações internas'], 'created_at' => ['rotulo' => 'Feito em', 'ocultar' => true], 'updated_at' => ['ocultar' => true]]],

        // ───────── Vendas (106) ─────────
        'produtos106' => ['tabela' => '106_produtos', 'titulo' => 'Produtos', 'grupo' => 'Vendas (106)', 'rotulo' => ['nome'], 'lista' => ['nome', 'categoria', 'venda'], 'busca' => ['nome'], 'campos' => ['foto' => ['tipo' => 'arquivo'], 'descricao' => ['tipo' => 'longo'], 'obs' => ['tipo' => 'longo']]],
        'categorias106' => ['tabela' => '106_categorias', 'titulo' => 'Categorias', 'grupo' => 'Vendas (106)', 'rotulo' => ['categoria'], 'lista' => ['categoria']],
        'vendas106' => ['tabela' => '106_vendas', 'titulo' => 'Vendas', 'grupo' => 'Vendas (106)', 'rotulo' => ['id'], 'lista' => ['data', 'produto', 'tipo_venda', 'forma_pagto', 'quantidade', 'unitario'], 'ordem' => 'data desc', 'rel' => ['produto' => 'produtos106']],
        'compras106' => ['tabela' => '106_compras', 'titulo' => 'Compras', 'grupo' => 'Vendas (106)', 'rotulo' => ['id'], 'lista' => ['data', 'produto', 'quantidade', 'custo'], 'ordem' => 'data desc', 'rel' => ['produto' => 'produtos106']],
        'frases106' => ['tabela' => '106_frases', 'titulo' => 'Frases', 'grupo' => 'Vendas (106)', 'rotulo' => ['frase'], 'lista' => ['frase', 'autor', 'ultimo_uso'], 'busca' => ['frase', 'palavras_chave', 'autor'], 'campos' => ['frase' => ['tipo' => 'longo'], 'imagem' => ['tipo' => 'arquivo']]],
        'hashtags106' => ['tabela' => '106_hashtag', 'titulo' => 'Hashtags', 'grupo' => 'Vendas (106)', 'rotulo' => ['hashtag'], 'lista' => ['hashtag', 'categoria', 'usado_ulta_vez'], 'busca' => ['hashtag']],
        'audios106' => ['tabela' => '106_audios_venda', 'titulo' => 'Áudios de venda', 'grupo' => 'Vendas (106)', 'pk' => 'Id', 'rotulo' => ['nome'], 'lista' => ['nome', 'audio_1', 'audio_2', 'audio_3'], 'campos' => ['audio_1' => ['tipo' => 'arquivo'], 'audio_2' => ['tipo' => 'arquivo'], 'audio_3' => ['tipo' => 'arquivo']]],
        'enviar_audio106' => ['tabela' => '106_enviar_audio', 'titulo' => 'Envio de áudios', 'grupo' => 'Vendas (106)', 'rotulo' => ['id'], 'lista' => ['data', 'cliente', 'audio'], 'ordem' => 'data desc'],

        // ───────── Sistema ─────────
        'parametros' => ['tabela' => '000_parametros', 'titulo' => 'Parâmetros', 'grupo' => 'Sistema', 'rotulo' => ['id'], 'lista' => ['conta_estoque', 'aula_individual', 'aula_compartilhada'], 'perfis' => ['SUPERADMIN']],
        'estados' => ['tabela' => '000_estados', 'titulo' => 'Estados', 'grupo' => 'Sistema', 'pk' => 'ID', 'rotulo' => ['nome'], 'lista' => ['estado', 'nome', 'capital'], 'perfis' => ['SUPERADMIN']],
        'videos_treinamento' => ['tabela' => '000_videos_treinamento', 'titulo' => 'Vídeos de treinamento', 'grupo' => 'Sistema', 'rotulo' => ['titulo_do_video'], 'lista' => ['titulo_do_video', 'link'], 'campos' => ['link' => ['tipo' => 'url']]],
        'log' => ['tabela' => 'log', 'titulo' => 'Log de atividades', 'grupo' => 'Sistema', 'rotulo' => ['descricao'], 'lista' => ['data_hora', 'usuario_id', 'tabela_afetada', 'acao', 'descricao'], 'filtros' => ['tabela_afetada', 'acao'], 'busca' => ['descricao', 'ip'], 'ordem' => 'id desc', 'somente_leitura' => true, 'rel' => ['usuario_id' => 'pessoas'], 'perfis' => ['SUPERADMIN']],
        'moodle_alunos' => ['tabela' => 'xmoodle_alunos', 'titulo' => 'Moodle: alunos', 'grupo' => 'Sistema', 'pk' => 'aluno_id', 'rotulo' => ['nome'], 'lista' => ['nome', 'sobrenome', 'email', 'cidade'], 'busca' => ['nome', 'email'], 'somente_leitura' => true],
        'moodle_aulas' => ['tabela' => 'xmoodle_aulas', 'titulo' => 'Moodle: aulas', 'grupo' => 'Sistema', 'pk' => 'aula_id', 'rotulo' => ['aula_titulo'], 'lista' => ['curso_nome', 'etapa_nome', 'aula_titulo', 'youtube_url'], 'busca' => ['aula_titulo', 'curso_nome'], 'somente_leitura' => true],
    ],
];
