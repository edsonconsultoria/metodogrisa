-- Etapa 12/2026 (etapa=152), sábado 05/12/2026
-- Links das gravações editadas (YouTube, não listados) e aulas de prática do Prof. André Pércia.
-- Já aplicado em produção em 05/12/2026.

-- Turma 2025 (turma=8)
UPDATE 104_cronograma SET link_para_aula='https://youtu.be/JN4U4FmHbdo' WHERE id=2069 AND etapa=152; -- Regressão (Arlete)
UPDATE 104_cronograma SET link_para_aula='https://youtu.be/OeYvySGARHc' WHERE id=2070 AND etapa=152; -- Emoções/prazer (César)
UPDATE 104_cronograma SET link_para_aula='https://youtu.be/d4Li5Ia3YY4' WHERE id=2071 AND etapa=152; -- A Mente Decodificada parte 1 (André Pércia)
UPDATE 104_cronograma SET link_para_aula='https://youtu.be/arGqbZSR_eE' WHERE id=2072 AND etapa=152; -- A Mente Decodificada parte 2 (André Pércia)
UPDATE 104_cronograma SET link_para_aula='https://youtu.be/hpx7AtYLrlY' WHERE id=2073 AND etapa=152; -- Ética Empresarial (Edson)
UPDATE 104_cronograma SET link_para_aula='https://youtu.be/iU6X4-IkKRs' WHERE id=2074 AND etapa=152; -- Marketing digital (Edson)

-- Turma 2026 (turma=17)
UPDATE 104_cronograma SET link_para_aula='https://youtu.be/8_FazvXtT80' WHERE id=2079 AND etapa=152; -- Programações do nascimento (César)
UPDATE 104_cronograma SET link_para_aula='https://youtu.be/CU1oEbkwE8E' WHERE id=2080 AND etapa=152; -- Personalidade I (Arlete)
UPDATE 104_cronograma SET link_para_aula='https://youtu.be/d4Li5Ia3YY4' WHERE id=2081 AND etapa=152; -- A Mente Decodificada parte 1 (André Pércia)
UPDATE 104_cronograma SET link_para_aula='https://youtu.be/arGqbZSR_eE' WHERE id=2082 AND etapa=152; -- A Mente Decodificada parte 2 (André Pércia)
UPDATE 104_cronograma SET link_para_aula='https://youtu.be/rNlepkZRy1k' WHERE id=2083 AND etapa=152; -- Personalidade II (César)
UPDATE 104_cronograma SET link_para_aula='https://youtu.be/MoHCo5I-Vqg' WHERE id=2084 AND etapa=152; -- Personalidade III (Paulo)

-- Práticas de hipnose do Prof. André Pércia (professor_1=30), recortes das aulas das 13:15 e 15:00, nas duas turmas
-- (ids gerados em produção: 2089, 2090 na turma 8; 2091, 2092 na turma 17)
INSERT INTO 104_cronograma (etapa, turma, data, inicio, termino, aula, professor_1, link_para_aula, sem_video) VALUES
(152, 8,  '2026-12-05', '14:33:00', '15:02:00', 'Prática 1 do Professor André Pércia', 30, 'https://youtu.be/UqE2NoYDu5o', '0'),
(152, 8,  '2026-12-05', '16:14:00', '16:31:00', 'Prática 2 do Professor André Pércia', 30, 'https://youtu.be/S4gyQckE04I', '0'),
(152, 17, '2026-12-05', '14:33:00', '15:02:00', 'Prática 1 do Professor André Pércia', 30, 'https://youtu.be/UqE2NoYDu5o', '0'),
(152, 17, '2026-12-05', '16:14:00', '16:31:00', 'Prática 2 do Professor André Pércia', 30, 'https://youtu.be/S4gyQckE04I', '0');
