-- Etapa 11/2026 (07 e 08/11/2026) - cronograma da coordenação.
-- ANTES de rodar: confira o resultado das 2 consultas abaixo (turmas e professores).
-- Ajuste os LIKE se algum nome não bater. Rode tudo em uma única execução.

SELECT id, nome FROM 104_turmas WHERE nome LIKE '%2026%' OR nome LIKE '%2025%';
SELECT id, apelido FROM 104_professores WHERE apelido REGEXP 'César|Cesar|Arlete|Lair|Tere|Edson|Juliana|Vania|Vânia|Noronha|Paulo';

SET @t26 = (SELECT id FROM 104_turmas WHERE nome LIKE '%2026%' ORDER BY id DESC LIMIT 1);
SET @t25 = (SELECT id FROM 104_turmas WHERE nome LIKE '%2025%' ORDER BY id DESC LIMIT 1);

INSERT INTO 104_etapas (nome, dia_1, dia_2) VALUES ('Etapa 11/2026', '2026-11-07', '2026-11-08');
SET @etapa = LAST_INSERT_ID();

INSERT INTO 104_etapas_turmas (etapa, turma, etapa_da_turma) VALUES
(@etapa, @t26, '6º encontro'),
(@etapa, @t25, '18º encontro');

INSERT INTO 104_cronograma (etapa, turma, data, inicio, termino, aula, professor_1, sem_video) VALUES
(@etapa, @t26, '2026-11-07', '08:30:00', '10:00:00', 'Conceitos psicanalíticos básicos (Freud e Jung)', (SELECT id FROM 104_professores WHERE apelido LIKE 'C_sar%' LIMIT 1), '0'),
(@etapa, @t26, '2026-11-07', '10:15:00', '11:45:00', 'Meditação: Teoria e Prática', (SELECT id FROM 104_professores WHERE apelido LIKE 'Arlete%' LIMIT 1), '0'),
(@etapa, @t26, '2026-11-07', '13:15:00', '14:45:00', 'Elaboração de tabelas familiares (símbolos utilizados)', (SELECT id FROM 104_professores WHERE apelido LIKE 'Tere%' LIMIT 1), '0'),
(@etapa, @t26, '2026-11-07', '15:00:00', '16:30:00', 'Classificação dos seres humanos: diferentes enfoques', (SELECT id FROM 104_professores WHERE apelido LIKE 'C_sar%' LIMIT 1), '0'),
(@etapa, @t26, '2026-11-07', '16:45:00', '18:15:00', 'Programações hereditárias: Teoria', (SELECT id FROM 104_professores WHERE apelido LIKE 'Lair%' LIMIT 1), '0'),
(@etapa, @t26, '2026-11-07', '18:30:00', '20:00:00', 'Fundamentos Teóricos da Didática', (SELECT id FROM 104_professores WHERE apelido LIKE 'Lair%' LIMIT 1), '0'),
(@etapa, @t26, '2026-11-08', '09:00:00', '10:30:00', 'Programações de vida intrauterina I: vida intrauterina e a formação da personalidade', (SELECT id FROM 104_professores WHERE apelido LIKE 'Juliana%' LIMIT 1), '0'),
(@etapa, @t26, '2026-11-08', '10:45:00', '12:15:00', 'Programações de vida intrauterina II: relativas ao sexo de nascimento', (SELECT id FROM 104_professores WHERE apelido LIKE 'Lair%' LIMIT 1), '0'),
(@etapa, @t26, '2026-11-08', '13:45:00', '15:15:00', 'Programações de vida intrauterina III: rejeição à gravidez e a Filhos', (SELECT id FROM 104_professores WHERE apelido LIKE 'V_nia%' LIMIT 1), '0'),
(@etapa, @t26, '2026-11-08', '15:30:00', '17:00:00', 'Programações de vida intrauterina IV: ameaça de morte na vida intrauterina', (SELECT id FROM 104_professores WHERE apelido LIKE 'C_sar%' LIMIT 1), '0'),
(@etapa, @t25, '2026-11-07', '08:30:00', '10:00:00', 'O Poder das Metáforas na Orientação Parapsicológica', (SELECT id FROM 104_professores WHERE apelido LIKE 'Arlete%' LIMIT 1), '0'),
(@etapa, @t25, '2026-11-07', '10:15:00', '11:45:00', 'Módulo II ECO: Atendimento ao cliente/Parte 1', (SELECT id FROM 104_professores WHERE apelido LIKE 'Lair%' LIMIT 1), '0'),
(@etapa, @t25, '2026-11-07', '13:15:00', '14:45:00', 'Plano de Negócios', (SELECT id FROM 104_professores WHERE apelido LIKE 'Edson%' LIMIT 1), '0'),
(@etapa, @t25, '2026-11-07', '15:00:00', '16:30:00', 'Plano de Negócios', (SELECT id FROM 104_professores WHERE apelido LIKE 'Edson%' LIMIT 1), '0'),
(@etapa, @t25, '2026-11-07', '16:45:00', '18:15:00', 'Recém-nascido – Semente Humana', (SELECT id FROM 104_professores WHERE apelido LIKE 'Tere%' LIMIT 1), '0'),
(@etapa, @t25, '2026-11-07', '18:30:00', '20:00:00', 'Demonstração do primeiro atendimento', (SELECT id FROM 104_professores WHERE apelido LIKE 'C_sar%' LIMIT 1), '0'),
(@etapa, @t25, '2026-11-08', '09:00:00', '10:30:00', 'Depressão sob a ótica Médica', (SELECT id FROM 104_professores WHERE apelido LIKE 'Noronha%' LIMIT 1), '0'),
(@etapa, @t25, '2026-11-08', '10:45:00', '12:15:00', 'Depressão e o Sistema Grisa: causas e terapia', (SELECT id FROM 104_professores WHERE apelido LIKE 'Paulo%' LIMIT 1), '0'),
(@etapa, @t25, '2026-11-08', '13:45:00', '15:15:00', 'Homoafetividade e o Método Grisa', (SELECT id FROM 104_professores WHERE apelido LIKE 'C_sar%' LIMIT 1), '0'),
(@etapa, @t25, '2026-11-08', '15:30:00', '17:00:00', 'Relato de um caso clínico: VII (depressão)', (SELECT id FROM 104_professores WHERE apelido LIKE 'Paulo%' LIMIT 1), '0');

-- Conferência: deve listar 20 aulas
SELECT turma, data, inicio, termino, aula, professor_1 FROM 104_cronograma WHERE etapa = @etapa ORDER BY turma, data, inicio;
