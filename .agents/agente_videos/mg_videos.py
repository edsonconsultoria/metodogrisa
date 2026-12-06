#!/usr/bin/env python3
"""mg_videos — ferramentas do Agente de Vídeos do Método Grisa.

CLI independente de IA: qualquer agente (Claude, GPT/Codex, Gemini CLI...) ou uma pessoa
pode executar os passos. A IA só decide os pontos de corte lendo as transcrições.

Subcomandos (use  `python mg_videos.py <cmd> -h`  para detalhes):
  verificar     confere dependências e configuração (.env)
  aulas         lista as aulas do cronograma (por data e/ou etapa)
  baixar        baixa as gravações de um link do Zoom (API Server-to-Server ou yt-dlp)
  info          lista vídeos de uma pasta com início (BRT), duração e tamanho
  transcrever   transcreve início/fim (ou uma janela) de um vídeo com faster-whisper
  mosaico       gera uma imagem com 1 quadro por minuto (para achar trechos visualmente)
  cortar        corta (e junta) trechos sem reencodar
  nome          gera o nome de arquivo no padrão do sistema
  capa          gera a capa 1280x720 com o logo do Método Grisa
  canal         mostra o canal do YouTube autenticado
  publicar      envia ao YouTube como NÃO LISTADO, com capa, e devolve o link
  link          grava o link do YouTube numa aula do cronograma
  nova-aula     cria uma aula nova no cronograma (ex.: recorte de prática)
"""
from __future__ import annotations

import argparse
import base64
import datetime as dt
import json
import os
import re
import shutil
import subprocess
import sys
import unicodedata
import urllib.parse
import urllib.request
from pathlib import Path

AQUI = Path(__file__).resolve().parent
BRT = dt.timezone(dt.timedelta(hours=-3))


# ----------------------------------------------------------------- utilidades
def carregar_env() -> None:
    """Lê .env da pasta do agente (sem sobrescrever variáveis já definidas)."""
    arq = Path(os.environ.get("MG_ENV", AQUI / ".env"))
    if not arq.exists():
        return
    for linha in arq.read_text(encoding="utf-8").splitlines():
        linha = linha.strip()
        if not linha or linha.startswith("#") or "=" not in linha:
            continue
        k, v = linha.split("=", 1)
        os.environ.setdefault(k.strip(), v.strip().strip('"').strip("'"))


def env(nome: str, obrigatorio: bool = True) -> str:
    v = os.environ.get(nome, "")
    if obrigatorio and not v:
        sys.exit(f"ERRO: defina {nome} no arquivo .env (veja .env.example)")
    return v


def seg(t: str | float) -> float:
    """'1:02:03', '62:03', '3723' ou '3723.5' -> segundos."""
    if isinstance(t, (int, float)):
        return float(t)
    partes = [float(p) for p in str(t).strip().split(":")]
    total = 0.0
    for p in partes:
        total = total * 60 + p
    return total


def hms(s: float) -> str:
    s = int(round(s))
    return f"{s // 3600:d}:{s % 3600 // 60:02d}:{s % 60:02d}"


def duracao(arq: str | Path) -> float:
    out = subprocess.check_output(
        ["ffprobe", "-v", "error", "-show_entries", "format=duration", "-of", "csv=p=0", str(arq)]
    )
    return float(out.strip())


def para_nome(s: str) -> str:
    """Mesma regra da sugestão de nome do sistema (aulas/list.php)."""
    s = unicodedata.normalize("NFD", s or "")
    s = "".join(c for c in s if not unicodedata.combining(c))
    s = re.sub(r"[^a-zA-Z0-9\s_-]", "", s)
    return re.sub(r"\s+", "_", s.strip())


def ffmpeg(*args: str) -> None:
    subprocess.run(["ffmpeg", "-v", "error", "-y", *args], check=True)


# ----------------------------------------------------------------- banco
def conectar():
    import pymysql  # noqa: WPS433

    return pymysql.connect(
        host=env("MG_DB_HOST"),
        port=int(os.environ.get("MG_DB_PORT", "3306")),
        user=env("MG_DB_USER"),
        password=env("MG_DB_PASS"),
        database=env("MG_DB_NAME"),
        charset="utf8mb4",
        cursorclass=pymysql.cursors.DictCursor,
        autocommit=False,
    )


def registrar_sql(cur, sql: str, params) -> None:
    """Anexa o comando executado (com valores) ao arquivo de log SQL, se definido."""
    log = os.environ.get("MG_SQL_LOG")
    if not log:
        return
    texto = cur.mogrify(sql, params)
    Path(log).parent.mkdir(parents=True, exist_ok=True)
    with open(log, "a", encoding="utf-8") as f:
        f.write(" ".join(texto.split()) + ";\n")


def cmd_aulas(a) -> None:
    filtros, params = [], []
    if a.data:
        filtros.append("c.data = %s")
        params.append(a.data)
    if a.etapa:
        filtros.append("c.etapa = %s")
        params.append(a.etapa)
    if a.turma:
        filtros.append("c.turma = %s")
        params.append(a.turma)
    if not filtros:
        sys.exit("Informe --data e/ou --etapa")
    sql = f"""
        SELECT c.id, c.etapa, e.nome AS etapa_nome, c.turma, t.nome AS turma_nome,
               c.data, c.inicio, c.termino, c.aula, c.link_para_aula, c.sem_video,
               CONCAT_WS(', ', p1.apelido, p2.apelido, p3.apelido, p4.apelido) AS professores,
               CONCAT_WS(',', c.professor_1, NULLIF(c.professor_2,0), NULLIF(c.professor_3,0),
                         NULLIF(c.professor_4,0)) AS professor_ids
        FROM 104_cronograma c
        LEFT JOIN 104_etapas e ON e.id = c.etapa
        LEFT JOIN 104_turmas t ON t.id = c.turma
        LEFT JOIN 104_professores p1 ON p1.id = c.professor_1
        LEFT JOIN 104_professores p2 ON p2.id = c.professor_2
        LEFT JOIN 104_professores p3 ON p3.id = c.professor_3
        LEFT JOIN 104_professores p4 ON p4.id = c.professor_4
        WHERE {' AND '.join(filtros)}
        ORDER BY c.data, c.turma, c.inicio"""
    con = conectar()
    with con, con.cursor() as cur:
        cur.execute(sql, params)
        linhas = cur.fetchall()
    if a.json:
        print(json.dumps(linhas, default=str, ensure_ascii=False, indent=1))
        return
    for r in linhas:
        print(
            f"id={r['id']} | etapa={r['etapa']} ({r['etapa_nome']}) | turma={r['turma']} ({r['turma_nome']}) | "
            f"{r['data']} {r['inicio']}-{r['termino']} | {r['aula']} | prof: {r['professores']} "
            f"[{r['professor_ids']}] | link: {r['link_para_aula'] or '-'}"
        )


def cmd_link(a) -> None:
    con = conectar()
    with con, con.cursor() as cur:
        cond = "" if a.forcar else " AND (link_para_aula IS NULL OR link_para_aula = '')"
        sql = f"UPDATE 104_cronograma SET link_para_aula = %s WHERE id = %s{cond}"
        for aula_id in a.id:
            cur.execute(sql, (a.url, aula_id))
            print(f"id {aula_id}: {cur.rowcount} linha(s) alterada(s)")
            if cur.rowcount:
                registrar_sql(cur, sql, (a.url, aula_id))
        con.commit()


def cmd_nova_aula(a) -> None:
    con = conectar()
    with con, con.cursor() as cur:
        for turma in a.turma:
            cur.execute(
                "SELECT id FROM 104_cronograma WHERE etapa=%s AND turma=%s AND data=%s AND aula=%s",
                (a.etapa, turma, a.data, a.aula),
            )
            existe = cur.fetchone()
            if existe:
                print(f"turma {turma}: já existe (id {existe['id']}), nada feito")
                continue
            sql = (
                "INSERT INTO 104_cronograma (etapa, turma, data, inicio, termino, aula, professor_1, "
                "link_para_aula, sem_video) VALUES (%s, %s, %s, %s, %s, %s, %s, %s, '0')"
            )
            params = (a.etapa, turma, a.data, a.inicio, a.termino, a.aula[:150], a.prof, a.url or "")
            cur.execute(sql, params)
            registrar_sql(cur, sql, params)
            print(f"turma {turma}: criada aula id {cur.lastrowid}")
        con.commit()


# ----------------------------------------------------------------- Zoom
def zoom_token() -> str:
    conta, cid, seg_ = env("ZOOM_ACCOUNT_ID"), env("ZOOM_CLIENT_ID"), env("ZOOM_CLIENT_SECRET")
    req = urllib.request.Request(
        "https://zoom.us/oauth/token?grant_type=account_credentials&account_id=" + urllib.parse.quote(conta),
        method="POST",
        headers={"Authorization": "Basic " + base64.b64encode(f"{cid}:{seg_}".encode()).decode()},
    )
    with urllib.request.urlopen(req, timeout=30) as r:
        return json.load(r)["access_token"]


def zoom_meeting_id(link: str) -> str | None:
    q = urllib.parse.parse_qs(urllib.parse.urlparse(link).query)
    if "meeting_id" in q:
        return q["meeting_id"][0]  # parse_qs já decodifica (%3D -> =)
    m = re.search(r"/recording/(?:detail/)?([^/?#]+)", link)
    return urllib.parse.unquote(m.group(1)) if m else None


def baixar_arquivo(url: str, destino: Path, token: str) -> None:
    req = urllib.request.Request(url, headers={"Authorization": f"Bearer {token}"})
    tmp = destino.with_suffix(destino.suffix + ".part")
    with urllib.request.urlopen(req, timeout=60) as r, open(tmp, "wb") as f:
        shutil.copyfileobj(r, f, length=1 << 20)
    tmp.rename(destino)


def cmd_baixar(a) -> None:
    pasta = Path(a.pasta).expanduser()
    pasta.mkdir(parents=True, exist_ok=True)
    if "/rec/share/" in a.link or "/rec/play/" in a.link:
        if not shutil.which("yt-dlp"):
            sys.exit("Link compartilhado: instale yt-dlp (pip install yt-dlp) ou use o navegador.")
        cmd = ["yt-dlp", "-o", str(pasta / "%(title)s_%(id)s.%(ext)s")]
        if a.senha:
            cmd += ["--video-password", a.senha]
        subprocess.run(cmd + [a.link], check=True)
        return
    uuid = zoom_meeting_id(a.link)
    if not uuid:
        sys.exit("Não reconheci o meeting_id no link do Zoom.")
    token = zoom_token()
    enc = urllib.parse.quote(urllib.parse.quote(uuid, safe=""), safe="")  # UUID duplamente codificado
    req = urllib.request.Request(
        f"https://api.zoom.us/v2/meetings/{enc}/recordings", headers={"Authorization": f"Bearer {token}"}
    )
    with urllib.request.urlopen(req, timeout=30) as r:
        dados = json.load(r)
    arquivos = [f for f in dados.get("recording_files", []) if f.get("file_type") == "MP4"]
    print(f"Reunião: {dados.get('topic')} — {len(arquivos)} arquivo(s) MP4")
    for f in sorted(arquivos, key=lambda x: x["recording_start"]):
        ini = dt.datetime.fromisoformat(f["recording_start"].replace("Z", "+00:00"))
        nome = f"GMT{ini:%Y%m%d-%H%M%S}_Recording_{f.get('recording_type', 'video')}.mp4"
        destino = pasta / nome
        if destino.exists() and destino.stat().st_size == f.get("file_size"):
            print("já baixado:", nome)
            continue
        print(f"baixando {nome} ({f.get('file_size', 0) / 1e6:.0f} MB, início BRT {ini.astimezone(BRT):%H:%M})")
        baixar_arquivo(f["download_url"], destino, token)
    print("Pasta:", pasta)


def cmd_info(a) -> None:
    for arq in sorted(Path(a.pasta).expanduser().glob("*.mp4")):
        m = re.search(r"GMT(\d{8})-(\d{6})", arq.name)
        ini = ""
        if m:
            t = dt.datetime.strptime(m.group(1) + m.group(2), "%Y%m%d%H%M%S").replace(tzinfo=dt.timezone.utc)
            ini = t.astimezone(BRT).strftime("%d/%m %H:%M:%S BRT")
        try:
            d = hms(duracao(arq))
        except Exception:  # noqa: BLE001
            d = "?"
        print(f"{arq.name} | início {ini or '-'} | duração {d} | {arq.stat().st_size / 1e6:.0f} MB")


# ----------------------------------------------------------------- análise
_modelo = None


def modelo():
    global _modelo
    if _modelo is None:
        from faster_whisper import WhisperModel

        _modelo = WhisperModel(
            os.environ.get("MG_WHISPER_MODEL", "small"),
            device="cpu",
            compute_type="int8",
            cpu_threads=int(os.environ.get("MG_WHISPER_THREADS", "4")),
        )
    return _modelo


def transcrever_janela(arq: Path, ini: float, dur: float, saida: Path) -> None:
    wav = saida.with_suffix(".wav")
    ffmpeg("-ss", str(ini), "-t", str(dur), "-i", str(arq), "-ac", "1", "-ar", "16000", str(wav))
    segs, _ = modelo().transcribe(str(wav), language="pt", vad_filter=True)
    with open(saida, "w", encoding="utf-8") as f:
        f.write(f"# {arq.name} | janela {hms(ini)} - {hms(ini + dur)} | duração total {hms(duracao(arq))}\n")
        for s in segs:
            t = s.start + ini
            f.write(f"[{hms(t)} = {int(t)}s] {s.text.strip()}\n")
    wav.unlink(missing_ok=True)
    print("ok:", saida)


def cmd_transcrever(a) -> None:
    arq = Path(a.arquivo).expanduser()
    pasta = Path(a.saida).expanduser()
    pasta.mkdir(parents=True, exist_ok=True)
    base = arq.stem
    if a.ini is not None:
        dur = seg(a.dur or 600)
        transcrever_janela(arq, seg(a.ini), dur, pasta / f"{base}_{int(seg(a.ini))}s.txt")
        return
    total = duracao(arq)
    transcrever_janela(arq, 0, min(seg(a.inicio_dur), total), pasta / f"{base}_INICIO.txt")
    fim_dur = min(seg(a.fim_dur), total)
    transcrever_janela(arq, max(0, total - fim_dur), fim_dur, pasta / f"{base}_FIM.txt")


def cmd_mosaico(a) -> None:
    arq = Path(a.arquivo).expanduser()
    saida = Path(a.saida).expanduser()
    ffmpeg(
        "-i", str(arq), "-vf",
        f"fps=1/{int(a.intervalo)},scale=320:-1:force_original_aspect_ratio=decrease,tile={a.colunas}x{a.linhas}",
        "-frames:v", "1", str(saida),
    )
    print(f"ok: {saida} (quadro i = minuto {int(a.intervalo) // 60}*i, da esquerda p/ direita, de cima p/ baixo)")


# ----------------------------------------------------------------- edição
def cmd_cortar(a) -> None:
    """--trecho arquivo@ini-fim (repetível; vários trechos são concatenados na ordem)."""
    saida = Path(a.saida).expanduser()
    saida.parent.mkdir(parents=True, exist_ok=True)
    partes = []
    for i, t in enumerate(a.trecho):
        arq, faixa = t.rsplit("@", 1)
        ini, fim = faixa.split("-", 1)
        destino = saida if len(a.trecho) == 1 else saida.with_name(f".{saida.stem}_parte{i}.mp4")
        args = ["-ss", str(seg(ini))]
        if fim:
            args += ["-to", str(seg(fim))]
        ffmpeg(*args, "-i", str(Path(arq).expanduser()), "-c", "copy", "-avoid_negative_ts", "make_zero",
               "-movflags", "+faststart", str(destino))
        partes.append(destino)
    if len(partes) > 1:
        lista = saida.with_suffix(".txt")
        lista.write_text("".join(f"file '{p.resolve()}'\n" for p in partes), encoding="utf-8")
        ffmpeg("-f", "concat", "-safe", "0", "-i", str(lista), "-c", "copy", "-movflags", "+faststart", str(saida))
        lista.unlink()
        for p in partes:
            p.unlink()
    print(f"ok: {saida} ({hms(duracao(saida))}, {saida.stat().st_size / 1e6:.0f} MB)")


def cmd_nome(a) -> None:
    profs = "_".join(para_nome(p) for p in a.prof)
    partes = [para_nome(a.turma), para_nome(a.etapa), para_nome(a.titulo)]
    if profs:
        partes.append(profs)
    print("-".join(p for p in partes if p) + ".mp4")


def cmd_capa(a) -> None:
    sys.path.insert(0, str(AQUI))
    from capa import make

    make(a.saida, a.titulo, a.prof, a.linha)
    print("ok:", a.saida)


# ----------------------------------------------------------------- YouTube
ESCOPOS = ["https://www.googleapis.com/auth/youtube.upload", "https://www.googleapis.com/auth/youtube"]


def youtube():
    from google.auth.transport.requests import Request
    from google.oauth2.credentials import Credentials
    from google_auth_oauthlib.flow import InstalledAppFlow
    from googleapiclient.discovery import build

    token = Path(os.environ.get("YT_TOKEN_FILE", AQUI / "youtube_token.json"))
    cred = Credentials.from_authorized_user_file(str(token), ESCOPOS) if token.exists() else None
    if cred and cred.expired and cred.refresh_token:
        cred.refresh(Request())
    if not cred or not cred.valid:
        segredo = Path(os.environ.get("YT_CLIENT_SECRET", AQUI / "client_secret.json"))
        if not segredo.exists():
            sys.exit(f"ERRO: falta {segredo} (credencial OAuth 'App para computador' do Google Cloud).")
        cred = InstalledAppFlow.from_client_secrets_file(str(segredo), ESCOPOS).run_local_server(port=0)
    token.write_text(cred.to_json(), encoding="utf-8")
    return build("youtube", "v3", credentials=cred)


def canal_do_link(link: str) -> str | None:
    m = re.search(r"/channel/(UC[\w-]{22})", link or "")
    return m.group(1) if m else None


def cmd_canal(a) -> None:
    yt = youtube()
    for c in yt.channels().list(part="snippet", mine=True).execute().get("items", []):
        print(c["id"], "|", c["snippet"]["title"])


def cmd_publicar(a) -> None:
    from googleapiclient.http import MediaFileUpload

    yt = youtube()
    meus = [c["id"] for c in yt.channels().list(part="id", mine=True).execute().get("items", [])]
    esperado = canal_do_link(a.canal) if a.canal else None
    if esperado and esperado not in meus:
        sys.exit(f"ERRO: a conta autenticada ({', '.join(meus)}) não é o canal do link ({esperado}). "
                 "Apague youtube_token.json e autentique com a conta certa.")
    arq = Path(a.arquivo).expanduser()
    titulo = (a.titulo or arq.stem.replace("_", " ").replace("-", " ")).replace("<", "").replace(">", "")
    titulo = re.sub(r"\s+", " ", titulo).strip()
    if len(titulo) > 100:
        titulo = titulo[:100].rsplit(" ", 1)[0]
        print("aviso: título encurtado para 100 caracteres:", titulo)
    corpo = {
        "snippet": {"title": titulo, "description": a.descricao or "", "categoryId": "27"},
        "status": {"privacyStatus": "unlisted", "selfDeclaredMadeForKids": False},
    }
    req = yt.videos().insert(
        part="snippet,status", body=corpo,
        media_body=MediaFileUpload(str(arq), mimetype="video/mp4", chunksize=64 * 1024 * 1024, resumable=True),
    )
    resp = None
    while resp is None:
        status, resp = req.next_chunk()
        if status:
            print(f"enviando... {status.progress() * 100:.0f}%", flush=True)
    vid = resp["id"]
    if a.capa:
        yt.thumbnails().set(videoId=vid, media_body=MediaFileUpload(a.capa, mimetype="image/jpeg")).execute()
    print(json.dumps({"id": vid, "link": f"https://youtu.be/{vid}", "titulo": titulo, "visibilidade": "unlisted"},
                     ensure_ascii=False))


# ----------------------------------------------------------------- verificação
def cmd_verificar(a) -> None:
    ok = True
    for prog in ("ffmpeg", "ffprobe"):
        tem = bool(shutil.which(prog))
        ok &= tem
        print(f"[{'ok' if tem else 'FALTA'}] {prog}")
    for mod, uso in (("PIL", "capa"), ("faster_whisper", "transcrever"), ("pymysql", "banco"),
                     ("googleapiclient", "publicar"), ("google_auth_oauthlib", "publicar")):
        try:
            __import__(mod)
            print(f"[ok] {mod} ({uso})")
        except ImportError:
            ok = False
            print(f"[FALTA] {mod} ({uso}) -> pip install -r requirements.txt")
    for var in ("MG_DB_HOST", "MG_DB_USER", "MG_DB_PASS", "MG_DB_NAME"):
        print(f"[{'ok' if os.environ.get(var) else 'FALTA'}] {var}")
    zoom = all(os.environ.get(v) for v in ("ZOOM_ACCOUNT_ID", "ZOOM_CLIENT_ID", "ZOOM_CLIENT_SECRET"))
    print(f"[{'ok' if zoom else 'opcional'}] credenciais Zoom API (sem elas: baixar pelo navegador)")
    yt = Path(os.environ.get("YT_CLIENT_SECRET", AQUI / "client_secret.json")).exists()
    print(f"[{'ok' if yt else 'opcional'}] client_secret.json do YouTube (sem ele: publicar pelo navegador)")
    sys.exit(0 if ok else 1)


# ----------------------------------------------------------------- CLI
def main() -> None:
    carregar_env()
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    sp = p.add_subparsers(dest="cmd", required=True)

    s = sp.add_parser("verificar"); s.set_defaults(f=cmd_verificar)

    s = sp.add_parser("aulas"); s.set_defaults(f=cmd_aulas)
    s.add_argument("--data", help="AAAA-MM-DD"); s.add_argument("--etapa", type=int)
    s.add_argument("--turma", type=int); s.add_argument("--json", action="store_true")

    s = sp.add_parser("baixar"); s.set_defaults(f=cmd_baixar)
    s.add_argument("link"); s.add_argument("--pasta", default="~/Downloads/mg_gravacoes")
    s.add_argument("--senha", help="senha do link compartilhado (yt-dlp)")

    s = sp.add_parser("info"); s.set_defaults(f=cmd_info); s.add_argument("pasta")

    s = sp.add_parser("transcrever"); s.set_defaults(f=cmd_transcrever)
    s.add_argument("arquivo"); s.add_argument("--saida", default="transcricoes")
    s.add_argument("--inicio-dur", default="720", help="duração analisada no início (padrão 12 min)")
    s.add_argument("--fim-dur", default="900", help="duração analisada no fim (padrão 15 min)")
    s.add_argument("--ini", help="transcrever só uma janela a partir deste tempo")
    s.add_argument("--dur", help="duração da janela (padrão 600 s)")

    s = sp.add_parser("mosaico"); s.set_defaults(f=cmd_mosaico)
    s.add_argument("arquivo"); s.add_argument("saida")
    s.add_argument("--intervalo", default=60, type=int); s.add_argument("--colunas", default=10, type=int)
    s.add_argument("--linhas", default=12, type=int)

    s = sp.add_parser("cortar"); s.set_defaults(f=cmd_cortar)
    s.add_argument("--trecho", action="append", required=True, help="arquivo@INI-FIM (ex.: in.mp4@0:02:21-1:28:50)")
    s.add_argument("--saida", required=True)

    s = sp.add_parser("nome"); s.set_defaults(f=cmd_nome)
    s.add_argument("--turma", required=True); s.add_argument("--etapa", required=True)
    s.add_argument("--titulo", required=True); s.add_argument("--prof", action="append", default=[])

    s = sp.add_parser("capa"); s.set_defaults(f=cmd_capa)
    s.add_argument("--saida", required=True); s.add_argument("--titulo", required=True)
    s.add_argument("--prof", required=True); s.add_argument("--linha", default="")

    s = sp.add_parser("canal"); s.set_defaults(f=cmd_canal)

    s = sp.add_parser("publicar"); s.set_defaults(f=cmd_publicar)
    s.add_argument("arquivo"); s.add_argument("--capa"); s.add_argument("--titulo")
    s.add_argument("--descricao"); s.add_argument("--canal", help="link do YouTube Studio do canal (confere a conta)")

    s = sp.add_parser("link"); s.set_defaults(f=cmd_link)
    s.add_argument("--id", type=int, action="append", required=True, help="id da aula (repetível)")
    s.add_argument("--url", required=True); s.add_argument("--forcar", action="store_true",
                                                           help="sobrescreve link existente")

    s = sp.add_parser("nova-aula"); s.set_defaults(f=cmd_nova_aula)
    s.add_argument("--etapa", type=int, required=True); s.add_argument("--turma", type=int, action="append",
                                                                       required=True)
    s.add_argument("--data", required=True); s.add_argument("--inicio", required=True)
    s.add_argument("--termino", required=True); s.add_argument("--aula", required=True)
    s.add_argument("--prof", type=int, required=True, help="id do professor_1"); s.add_argument("--url")

    a = p.parse_args()
    a.f(a)


if __name__ == "__main__":
    main()
