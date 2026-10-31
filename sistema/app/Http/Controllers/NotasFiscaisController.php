<?php

namespace App\Http\Controllers;

use App\Services\Auditoria;
use App\Services\Fiscal\Certificado;
use App\Services\Fiscal\DpsBuilder;
use App\Services\Fiscal\Nfse;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/** Notas fiscais de serviço (NFS-e Padrão Nacional). Somente administradores. */
class NotasFiscaisController extends Controller
{
    private function admin(Request $r): void
    {
        abort_unless($r->user()->ehAdmin(), 403, 'Apenas administradores acessam o módulo fiscal.');
    }

    private function instalado(): bool
    {
        return Schema::hasTable('nf_notas') && Schema::hasTable('nf_config');
    }

    public function index(Request $r): View|RedirectResponse
    {
        $this->admin($r);
        if (! $this->instalado()) {
            return redirect()->route('fiscal.config');
        }
        $q = DB::table('nf_notas')->orderByDesc('id');
        if ($r->filled('status')) {
            $q->where('status', $r->query('status'));
        }
        if ($r->filled('busca')) {
            $b = '%'.$r->query('busca').'%';
            $q->where(fn ($w) => $w->where('tomador_nome', 'like', $b)->orWhere('tomador_doc', 'like', $b)->orWhere('chave_acesso', 'like', $b)->orWhere('numero_nfse', 'like', $b));
        }
        $mes = preg_match('/^\d{4}-\d{2}$/', (string) $r->query('mes')) ? $r->query('mes') : null;
        if ($mes) {
            $q->whereBetween('competencia', [$mes.'-01', date('Y-m-t', strtotime($mes.'-01'))]);
        }
        $emitidas = DB::table('nf_notas')->where('status', 'emitida');
        $totais = [
            'mes' => (float) (clone $emitidas)->whereBetween('competencia', [date('Y-m-01'), date('Y-m-t')])->sum('valor'),
            'ano' => (float) (clone $emitidas)->whereBetween('competencia', [date('Y-01-01'), date('Y-12-31')])->sum('valor'),
            'qtd' => (clone $emitidas)->count(), 'pendentes' => DB::table('nf_notas')->whereIn('status', ['pendente', 'rejeitada'])->count(),
        ];

        return view('fiscal.index', ['notas' => $q->paginate(25)->withQueryString(), 'totais' => $totais, 'cfg' => Nfse::config()]);
    }

    public function create(Request $r): View|RedirectResponse
    {
        $this->admin($r);
        if (! $this->instalado()) {
            return redirect()->route('fiscal.config');
        }
        $cfg = Nfse::config();
        $v = ['competencia' => date('Y-m-d'), 'c_trib_nac' => $cfg->c_trib_nac, 'descricao' => $cfg->descricao_padrao, 'valor' => ''];
        if ($r->filled('copiar') && ($o = DB::table('nf_notas')->find((int) $r->query('copiar')))) {
            // copia tomador, serviço e valor; competência volta a ser hoje
            foreach (['tomador_pessoa_id', 'pedido_id', 'tomador_doc', 'tomador_nome', 'tomador_email', 'tomador_fone', 'tomador_cep', 'tomador_logradouro', 'tomador_numero', 'tomador_complemento', 'tomador_bairro', 'tomador_cod_municipio', 'c_trib_nac', 'descricao'] as $k) {
                $v[$k] = $o->$k;
            }
            $v['valor'] = number_format($o->valor, 2, ',', '');
        } elseif ($r->filled('pessoa') && ($p = DB::table('101_pessoas')->find((int) $r->query('pessoa')))) {
            $v += $this->tomadorDePessoa($p);
        } elseif ($r->filled('pedido') && ($p = DB::table('site_pedidos')->find((int) $r->query('pedido')))) {
            $v += ['pedido_id' => $p->id, 'tomador_nome' => $p->nome, 'tomador_email' => $p->email, 'tomador_fone' => $p->telefone, 'tomador_cep' => preg_replace('/\D/', '', $p->cep), 'tomador_logradouro' => $p->endereco];
            $v['valor'] = number_format($p->total, 2, ',', '');
        }

        return view('fiscal.form', ['v' => $v, 'cfg' => $cfg]);
    }

    private function tomadorDePessoa(object $p): array
    {
        return [
            'tomador_pessoa_id' => $p->id, 'tomador_doc' => preg_replace('/\D/', '', (string) $p->cpf_cnpj), 'tomador_nome' => $p->razao_social ?: $p->nome,
            'tomador_email' => $p->email, 'tomador_fone' => preg_replace('/\D/', '', (string) $p->fone_1), 'tomador_cep' => preg_replace('/\D/', '', (string) $p->cep),
            'tomador_logradouro' => $p->endereco, 'tomador_numero' => $p->numero, 'tomador_complemento' => $p->complemento, 'tomador_bairro' => $p->bairro,
        ];
    }

    /** Busca de pessoas para preencher o tomador. */
    public function pessoas(Request $r): JsonResponse
    {
        $this->admin($r);
        $q = trim((string) $r->query('q'));
        if (mb_strlen($q) < 3) {
            return response()->json([]);
        }
        $dig = preg_replace('/\D/', '', $q);
        $rows = DB::table('101_pessoas')->where(function ($w) use ($q, $dig) {
            $w->where('nome', 'like', "%$q%")->orWhere('email', 'like', "%$q%");
            if ($dig !== '') {
                $w->orWhere('cpf_cnpj', 'like', "%$dig%");
            }
        })->orderBy('nome')->limit(10)->get();

        return response()->json($rows->map(fn ($p) => $this->tomadorDePessoa($p) + ['rotulo' => $p->nome.($p->cpf_cnpj ? ' · '.$p->cpf_cnpj : '')]));
    }

    public function store(Request $r): RedirectResponse
    {
        $this->admin($r);
        $d = $r->validate([
            'competencia' => ['required', 'date', 'before_or_equal:today'],
            'tomador_nome' => ['nullable', 'string', 'max:150'], 'tomador_doc' => ['nullable', 'string', 'max:20'],
            'tomador_email' => ['nullable', 'email', 'max:255'], 'tomador_fone' => ['nullable', 'string', 'max:20'],
            'tomador_cep' => ['nullable', 'string', 'max:12'], 'tomador_logradouro' => ['nullable', 'string', 'max:255'], 'tomador_numero' => ['nullable', 'string', 'max:20'],
            'tomador_complemento' => ['nullable', 'string', 'max:80'], 'tomador_bairro' => ['nullable', 'string', 'max:80'], 'tomador_cod_municipio' => ['nullable', 'digits:7'],
            'c_trib_nac' => ['required', 'digits:6'], 'descricao' => ['required', 'string', 'max:2000'], 'valor' => ['required', 'string'],
            'tomador_pessoa_id' => ['nullable', 'integer'], 'pedido_id' => ['nullable', 'integer'],
        ]);
        $d['valor'] = round((float) str_replace(',', '.', str_replace('.', '', $d['valor'])), 2);
        $d['tomador_doc'] = DpsBuilder::digitos($d['tomador_doc'] ?? '');
        $d['tomador_cep'] = DpsBuilder::digitos($d['tomador_cep'] ?? '');
        $erros = [];
        if ($d['valor'] <= 0) {
            $erros['valor'] = 'Informe um valor maior que zero.';
        }
        if ($d['tomador_doc'] !== '' && ! Nfse::documentoValido($d['tomador_doc'])) {
            $erros['tomador_doc'] = 'CPF/CNPJ do tomador inválido.';
        }
        if ($d['tomador_doc'] !== '' && empty($d['tomador_nome'])) {
            $erros['tomador_nome'] = 'Informe o nome do tomador.';
        }
        if ($erros) {
            return back()->withInput()->withErrors($erros);
        }
        try {
            $nota = Nfse::emitir($d, $r->user()->id);
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->withErrors(['geral' => $e->getMessage()]);
        }
        Auditoria::registrar('nf_notas', 'INCLUSAO', "NFS-e: DPS {$nota->n_dps} ({$nota->status}) — R$ ".number_format($nota->valor, 2, ',', '.'));
        $msg = match ($nota->status) {
            'emitida' => "NFS-e nº {$nota->numero_nfse} emitida.",
            'rejeitada' => 'A NFS-e foi rejeitada: '.$nota->retorno,
            default => 'Sem resposta do Sefin Nacional. Use "Reconsultar" para confirmar se a nota foi gerada.',
        };

        return redirect()->route('fiscal.show', $nota->id)->with($nota->status === 'emitida' ? 'status' : 'erro', $msg);
    }

    public function show(Request $r, int $id): View
    {
        $this->admin($r);
        $nota = DB::table('nf_notas')->find($id);
        abort_unless($nota, 404);

        return view('fiscal.show', ['n' => $nota, 'cfg' => Nfse::config()]);
    }

    public function danfse(Request $r, int $id): Response
    {
        $this->admin($r);
        $nota = DB::table('nf_notas')->find($id);
        abort_unless($nota, 404);
        $pdf = $r->boolean('local') ? null : Nfse::danfseOficial($nota);
        if (! $pdf) {
            $op = new Options;
            $op->set('isRemoteEnabled', false);
            $d = new Dompdf($op);
            $d->loadHtml(view('fiscal.danfse', ['n' => $nota, 'cfg' => Nfse::config()])->render());
            $d->setPaper('A4');
            $d->render();
            $pdf = $d->output();
        }

        return response($pdf, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="NFSe-'.($nota->numero_nfse ?: 'DPS'.$nota->n_dps).'.pdf"']);
    }

    public function xml(Request $r, int $id): Response
    {
        $this->admin($r);
        $nota = DB::table('nf_notas')->find($id);
        $tipo = $r->query('tipo') === 'nfse' ? 'xml_nfse' : 'xml_dps';
        abort_unless($nota && $nota->$tipo, 404);

        return response($nota->$tipo, 200, ['Content-Type' => 'application/xml', 'Content-Disposition' => 'attachment; filename="'.($tipo === 'xml_nfse' ? 'NFSe-'.$nota->chave_acesso : $nota->id_dps).'.xml"']);
    }

    public function reconsultar(Request $r, int $id): RedirectResponse
    {
        $this->admin($r);
        try {
            $nota = Nfse::reconsultar($id);
        } catch (\Throwable $e) {
            return back()->with('erro', $e->getMessage());
        }
        Auditoria::registrar('nf_notas', 'ALTERACAO', "NFS-e DPS {$nota->n_dps} reconsultada: {$nota->status}");

        return back()->with($nota->status === 'emitida' ? 'status' : 'erro', $nota->status === 'emitida' ? 'Nota confirmada no Sefin Nacional.' : ($nota->retorno ?: 'Situação: '.$nota->status));
    }

    public function cancelar(Request $r, int $id): RedirectResponse
    {
        $this->admin($r);
        $d = $r->validate(['codigo' => ['required', 'in:1,2,9'], 'motivo' => ['required', 'string', 'min:15', 'max:255']]);
        try {
            $nota = Nfse::cancelar($id, $d['codigo'], $d['motivo']);
        } catch (\Throwable $e) {
            return back()->with('erro', $e->getMessage());
        }
        Auditoria::registrar('nf_notas', 'EXCLUSAO', "NFS-e nº {$nota->numero_nfse} cancelada: {$d['motivo']}");

        return back()->with('status', 'NFS-e cancelada.');
    }

    /** Importa do portal nacional as notas já emitidas e cadastra os tomadores que ainda não são pessoas. */
    public function importar(Request $r): RedirectResponse
    {
        $this->admin($r);
        @set_time_limit(300);
        $amb = $r->input('ambiente') === '2' ? 2 : 1;
        try {
            $res = Nfse::importar($amb, $r->user()->id);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('erro', $e->getMessage());
        }
        Auditoria::registrar('nf_notas', 'INCLUSAO', "Importou NFS-e do portal nacional: {$res['notas']} nova(s), {$res['atualizadas']} atualizada(s), {$res['canceladas']} cancelada(s), {$res['pessoas']} pessoa(s) cadastrada(s)");

        return redirect()->route('fiscal.index')->with('status', "Importação concluída: {$res['notas']} nota(s) nova(s), {$res['atualizadas']} atualizada(s), {$res['canceladas']} cancelamento(s) e {$res['pessoas']} pessoa(s) cadastrada(s).");
    }

    /** Passa a emitir em produção (notas com valor fiscal): série 00001 e numeração seguindo as notas de produção já emitidas. */
    public function producao(Request $r): RedirectResponse
    {
        $this->admin($r);
        $cfg = Nfse::config();
        $maior = (int) DB::table('nf_notas')->where('ambiente', 1)->where('serie', '00001')->max('n_dps');
        DB::table('nf_config')->where('id', $cfg->id)->update(['ambiente' => 1, 'serie' => '00001', 'proximo_numero' => $maior + 1, 'updated_at' => now()]);
        Auditoria::registrar('nf_config', 'ALTERACAO', 'Mudou o ambiente fiscal para PRODUÇÃO');

        return redirect()->route('fiscal.index')->with('status', 'Ambiente alterado para PRODUÇÃO: as próximas notas terão valor fiscal.');
    }

    /** Apaga somente as notas de homologação (ambiente 2), que não têm valor fiscal. Notas de produção nunca são tocadas. */
    public function limparHomologacao(Request $r): RedirectResponse
    {
        abort_unless($r->user()->perfil === 'SUPERADMIN', 403, 'Apenas o superadministrador apaga as notas de teste.');
        $ids = DB::table('nf_notas')->where('ambiente', 2)->pluck('chave_acesso', 'id');
        DB::table('nf_notas')->where('ambiente', 2)->delete();
        foreach ($ids as $chave) {
            if ($chave) {
                @unlink(storage_path("app/private/fiscal/$chave.pdf"));
            }
        }
        Auditoria::registrar('nf_notas', 'EXCLUSAO', 'Apagou '.count($ids).' nota(s) de homologação');

        return redirect()->route('fiscal.index')->with('status', count($ids).' nota(s) de homologação apagada(s).');
    }

    public function config(Request $r): View
    {
        $this->admin($r);

        return view('fiscal.config', ['instalado' => $this->instalado(), 'cfg' => $this->instalado() ? Nfse::config() : null]);
    }

    public function instalar(Request $r): RedirectResponse
    {
        abort_unless($r->user()->perfil === 'SUPERADMIN', 403, 'Apenas o superadministrador instala o módulo fiscal.');
        Artisan::call('migrate', ['--force' => true]);
        Auditoria::registrar('nf_notas', 'INCLUSAO', 'Instalou as tabelas do módulo fiscal');

        return redirect()->route('fiscal.config')->with('status', 'Módulo fiscal instalado.');
    }

    public function salvar(Request $r): RedirectResponse
    {
        $this->admin($r);
        $d = $r->validate([
            'cnpj' => ['required', 'string'], 'razao_social' => ['required', 'string', 'max:255'], 'inscricao_municipal' => ['nullable', 'string', 'max:20'],
            'cod_municipio' => ['required', 'digits:7'], 'municipio' => ['required', 'string', 'max:80'], 'uf' => ['required', 'size:2'], 'cep' => ['nullable', 'string', 'max:12'],
            'logradouro' => ['nullable', 'string', 'max:255'], 'numero' => ['nullable', 'string', 'max:20'], 'complemento' => ['nullable', 'string', 'max:80'], 'bairro' => ['nullable', 'string', 'max:80'],
            'fone' => ['nullable', 'string', 'max:20'], 'email' => ['nullable', 'email', 'max:255'], 'op_simp_nac' => ['required', 'in:1,2,3'], 'reg_ap_trib_sn' => ['required', 'in:1,2,3'],
            'reg_esp_trib' => ['required', 'in:0,1,2,3,4,5,6'], 'serie' => ['required', 'regex:/^\d{1,5}$/', fn ($a, $v, $fail) => ((int) $v >= 1 && (int) $v <= 49999) ?: $fail('A série deve estar entre 1 e 49999 (faixa da API).')], 'proximo_numero' => ['required', 'integer', 'min:1'], 'ambiente' => ['required', 'in:1,2'],
            'c_trib_nac' => ['required', 'digits:6'], 'descricao_padrao' => ['required', 'string', 'max:255'],
            'p_trib_fed' => ['nullable', 'numeric', 'between:0,100'], 'p_trib_est' => ['nullable', 'numeric', 'between:0,100'], 'p_trib_mun' => ['nullable', 'numeric', 'between:0,100'],
        ]);
        $d['cnpj'] = DpsBuilder::digitos($d['cnpj']);
        if (! Nfse::documentoValido($d['cnpj']) || strlen($d['cnpj']) !== 14) {
            return back()->withInput()->withErrors(['cnpj' => 'CNPJ inválido.']);
        }
        $d['cep'] = DpsBuilder::digitos($d['cep'] ?? '');
        $d['fone'] = DpsBuilder::digitos($d['fone'] ?? '');
        $d['serie'] = str_pad($d['serie'], 5, '0', STR_PAD_LEFT);
        foreach (['p_trib_fed', 'p_trib_est', 'p_trib_mun'] as $k) {
            $d[$k] = (float) ($d[$k] ?? 0);
        }
        DB::table('nf_config')->where('id', Nfse::config()->id)->update($d + ['updated_at' => now()]);
        Auditoria::registrar('nf_config', 'ALTERACAO', 'Atualizou a configuração fiscal');

        return back()->with('status', 'Configuração fiscal salva.');
    }

    public function certificado(Request $r): RedirectResponse
    {
        $this->admin($r);
        $r->validate(['pfx' => ['required', 'file', 'max:512'], 'senha' => ['required', 'string']]);
        $bin = file_get_contents($r->file('pfx')->getRealPath());
        try {
            $c = Certificado::ler($bin, $r->input('senha'));
        } catch (\Throwable $e) {
            return back()->withErrors(['pfx' => $e->getMessage()]);
        }
        DB::table('nf_config')->where('id', Nfse::config()->id)->update([
            'certificado' => Crypt::encryptString(base64_encode($bin)), 'certificado_senha' => Crypt::encryptString($r->input('senha')),
            'certificado_validade' => $c->validade, 'certificado_titular' => mb_substr($c->titular, 0, 255), 'updated_at' => now(),
        ]);
        Auditoria::registrar('nf_config', 'ALTERACAO', 'Enviou o certificado digital: '.$c->titular);

        return back()->with('status', 'Certificado de '.$c->titular.' validado e salvo (válido até '.date('d/m/Y', strtotime($c->validade)).').');
    }
}
