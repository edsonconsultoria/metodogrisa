-- Etapa 12/2026 (05 e 06/12/2026): importada do 'Cronograma de dezembro de 2026.docx'. Turma 2025 (id 8) primeiro, depois Turma 2026 (id 17).
INSERT INTO 104_etapas (nome, dia_1, dia_2) VALUES ('Etapa 12/2026','2026-12-05','2026-12-06');
SET @etapa = LAST_INSERT_ID();
INSERT INTO 104_etapas_turmas (etapa, turma, etapa_da_turma) VALUES (@etapa, 8, '19º encontro'), (@etapa, 17, '7º encontro');

-- Turma 8
INSERT INTO 104_cronograma (etapa, turma, data, inicio, termino, aula, professor_1, sem_video) VALUES
(@etapa,8,'2026-12-05','08:30:00','10:00:00','Regressão e Vidas Passadas sob a ótica do Sistema Grisa',4,'0'),
(@etapa,8,'2026-12-05','10:15:00','11:45:00','As emoções e as sensações de prazer, satisfação e felicidade',8,'0'),
(@etapa,8,'2026-12-05','13:15:00','14:45:00','A Mente Decodificada: Segredos do Cérebro Humano',30,'0'),
(@etapa,8,'2026-12-05','15:00:00','16:30:00','A Mente Decodificada: Segredos do Cérebro Humano',30,'0'),
(@etapa,8,'2026-12-05','16:45:00','18:15:00','Ética Empresarial',1,'0'),
(@etapa,8,'2026-12-05','18:30:00','20:00:00','Marketing digital e comunicação',1,'0'),
(@etapa,8,'2026-12-06','09:00:00','10:30:00','Análise de tabelas familiares: prática II',2,'0'),
(@etapa,8,'2026-12-06','10:45:00','12:15:00','Módulo III ECO: Atendimento ao Cliente/Parte 2',11,'0'),
(@etapa,8,'2026-12-06','13:45:00','15:15:00','Saúde e doença segundo o Método Grisa (doença não existe)',8,'0'),
(@etapa,8,'2026-12-06','15:30:00','17:00:00','Culpa, perdão e compreensão',8,'0');

-- Turma 17
INSERT INTO 104_cronograma (etapa, turma, data, inicio, termino, aula, professor_1, sem_video) VALUES
(@etapa,17,'2026-12-05','08:30:00','10:00:00','Programações relativas ao processo de nascimento',8,'0'),
(@etapa,17,'2026-12-05','10:15:00','11:45:00','Personalidade e o Método Grisa I: O Estudo da estrutura da personalidade',4,'0'),
(@etapa,17,'2026-12-05','13:15:00','14:45:00','A Mente Decodificada: Segredos do Cérebro Humano',30,'0'),
(@etapa,17,'2026-12-05','15:00:00','16:30:00','A Mente Decodificada: Segredos do Cérebro Humano',30,'0'),
(@etapa,17,'2026-12-05','16:45:00','18:15:00','Personalidade e o Método Grisa II: pragmáticos e suas características',8,'0'),
(@etapa,17,'2026-12-05','18:30:00','20:00:00','Personalidade e o Método Grisa III: idealistas, suas características e os cinco papéis',9,'0'),
(@etapa,17,'2026-12-06','09:00:00','10:30:00','Sonhos – Visão Geral',8,'0'),
(@etapa,17,'2026-12-06','10:45:00','12:15:00','Estudo de caso',8,'0'),
(@etapa,17,'2026-12-06','13:45:00','15:15:00','Apresentação do EDO',11,'0'),
(@etapa,17,'2026-12-06','15:30:00','17:00:00','Orientação do Módulo I do EDO: microaulas',11,'0');
