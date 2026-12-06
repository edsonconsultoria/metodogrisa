# Prompt: editar e publicar gravações das aulas (Zoom → YouTube → sistema)

> Versão automatizada e independente de IA: `.agents/agente_videos/AGENTE.md` (use-a de preferência).

Copie o bloco abaixo, preencha os campos entre `< >` e envie ao Claude Code nesta pasta do projeto.

---

```
Edite e publique as gravações das aulas da etapa <Etapa NN/AAAA> (dia <DD/MM/AAAA>).

Gravações do Zoom: <link(s) https://zoom.us/recording/detail?meeting_id=...>
Turma(s): <Turma 2025 / Turma 2026 / ambas>
Upload do YouTube: <link do YouTube Studio do canal Método Grisa>
Observações: <ex.: aula X dada para as duas turmas; recortar a prática do professor Y como "Prática 1 do Professor Y"; etc.>

Siga exatamente o fluxo descrito em .agents/prompts/editar_videos_aulas.md (seção "Fluxo").
```

---

## Fluxo (instruções para o Claude)

### 1. Levantar as aulas no banco
- Tabela `104_cronograma` (MySQL remoto; credenciais em `sistema/app/config/config.php`/`.env`, **nunca** expor).
  Colunas relevantes: `id, etapa, turma, data, inicio, termino, aula, professor_1..4, link_para_aula, sem_video`.
- Ache o `id` da etapa (ex.: Etapa 12/2026 = 152) e liste as aulas do dia por turma e horário,
  com o nome dos professores. Use scripts PHP com PDO e prepared statements na scratchpad.

### 2. Baixar as gravações
- Abra o link do Zoom no Chrome (extensão Claude in Chrome) e clique em "Download" de cada gravação.
  Os arquivos chegam em `~/Downloads` como `GMT<AAAAMMDD>-<HHMMSS>_Recording_<WxH>.mp4`
  (hora em GMT; horário de Brasília = GMT − 3).
- Associe cada gravação à aula do cronograma pelo horário de início. Ignore gravações de poucos segundos.
  Uma aula pode estar dividida em mais de um arquivo (junte com o concat do ffmpeg).

### 3. Achar início e fim reais da aula
- Transcreva só o começo (primeiros ~12 min) e o fim (últimos ~15 min) de cada arquivo com
  faster-whisper (`small`, `int8`, CPU, `language="pt"`, `vad_filter=True`) num venv na scratchpad.
- Início = quando o professor começa a aula (depois de testes de áudio, espera, conversas).
  Fim = encerramento/despedida da aula (antes de intervalos, conversa solta, tela parada).
- Se o fim estiver vazio/silencioso, transcreva janelas anteriores até achar o encerramento.
  Para localizar trechos no meio (ex.: práticas), use contact sheets
  (`ffmpeg -vf "fps=1/60,scale=320:-1,tile=6x5"`) e depois transcreva só a janela suspeita.
- Corte trechos com áudio mudo longo, se houver.

### 4. Cortar
- `ffmpeg -ss <ini> -to <fim> -i in.mp4 -c copy -movflags +faststart out.mp4` (sem reencodar).
- Saída em `~/Downloads/Etapa_<NNAAAA>_editadas/`.
- Nome do arquivo = mesmo padrão da sugestão do sistema (aulas/list.php):
  `Turma-Etapa-Titulo-Professores`, sem acentos, sem caracteres especiais, espaços → `_`.
  Ex.: `Turma_2026-Etapa_122026-Programacoes_relativas_ao_processo_de_nascimento-Cesar.mp4`.
  Aula dada às duas turmas: `Turmas_2025_e_2026-...`.
- Recortes extras (práticas etc.): `Turmas_..._Etapa_..._Pratica_1_do_Professor_<Nome>.mp4`.

### 5. Capa (thumbnail)
- O Python do sistema não tem Pillow: crie um venv na scratchpad (`python3 -m venv v && v/bin/pip install pillow faster-whisper`).
- `v/bin/python -I .agents/agente_videos/capa.py <saida.jpg> "<Título>" "Prof. <Nome>" "<Turma • Etapa NN/AAAA>"`
  (1280×720, fundo escuro, logo do Método Grisa, título em dourado/branco).
- Salve a capa em `~/Downloads/Etapa_<NNAAAA>_editadas/Capa-<...>.jpg` e uma cópia na scratchpad
  (o upload pelo Chrome só aceita arquivos da scratchpad).

### 6. Publicar no YouTube (não listado)
- Conta/canal: **Método Grisa**. Se o Studio disser "sem permissão", troque de conta pelo menu do avatar.
- O `file_upload` do Chrome aceita no máximo ~10 MB por chamada. Para vídeos grandes:
  1. Divida: `split -b 9000000 -a 2 video.mp4 <pasta>/p_`
  2. Injete na página do Studio um `<input type=file id="__chunk">` oculto com listener que guarda
     cada arquivo recebido em `window.__chunks[nome]`.
  3. Envie cada parte com `file_upload` (uma por chamada; várias chamadas em paralelo funcionam).
  4. Confira a quantidade de partes e a soma dos bytes contra o arquivo original.
  5. Abra "Criar → Enviar vídeos", monte `new File(partes_ordenadas, '<nome>.mp4', {type:'video/mp4'})`
     e atribua ao `input[name=Filedata]` via `DataTransfer` + evento `change`.
- O título vem do nome do arquivo (`_` → espaço). Limite de 100 caracteres: se passar, encurte o nome.
- Copie o link `https://youtu.be/...` exibido no diálogo.
- Miniatura: `file_upload` da capa no input de imagem oculto do diálogo.
- Avance até "Visibilidade", marque **Não listado** e publique. Feche o diálogo de processamento
  e mantenha a aba aberta até terminar o envio (status sai de "Envio em X%").

### 7. Gravar no sistema
- `UPDATE 104_cronograma SET link_para_aula=? WHERE id=? AND etapa=? AND (link_para_aula IS NULL OR link_para_aula='')`.
- Aula dada às duas turmas: gravar o mesmo link nas linhas das duas turmas.
- Recortes que viram aula nova (ex.: práticas): `INSERT` com etapa, turma, data, horário estimado
  de início/fim (horário da aula + posição do trecho na gravação), `aula`, `professor_1`,
  `link_para_aula`, `sem_video='0'` — uma linha por turma. Verifique antes se já não existe.

### 8. Registrar e finalizar
- Grave os comandos aplicados em `sql/<AAAA-MM-DD>_etapa_<NN>_<AAAA>_links.sql`, faça `git add`
  só desse arquivo, commit em português (com Co-Authored-By) e `git push`.
  Não publique SQL nem arquivos de `.agents/` em produção.
- Apague as partes (`p_*`) e o input `#__chunk` da página.
- Relatório final em pt-br: tabela aula → link, pontos de corte e observações (trechos removidos etc.).
