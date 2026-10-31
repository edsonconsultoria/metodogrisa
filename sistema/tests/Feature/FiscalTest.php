<?php

namespace Tests\Feature;

use App\Models\Pessoa;
use App\Services\Fiscal\Certificado;
use App\Services\Fiscal\DpsBuilder;
use App\Services\Fiscal\Nfse;
use App\Services\Fiscal\NfseClient;
use App\Services\Fiscal\XmlSigner;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FiscalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
    }

    /** Gera um .pfx autoassinado de teste. */
    private function pfx(string $senha = 'teste123'): string
    {
        $k = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $csr = openssl_csr_new(['commonName' => 'EMPRESA TESTE:44450776000189'], $k);
        $x = openssl_csr_sign($csr, null, $k, 30);
        openssl_pkcs12_export($x, $out, $k, $senha);

        return $out;
    }

    private function instalarCertificado(): void
    {
        $this->como()->post('/fiscal/configuracao/certificado', ['pfx' => UploadedFile::fake()->createWithContent('c.pfx', $this->pfx()), 'senha' => 'teste123'])->assertSessionHasNoErrors();
    }

    private function como(): static
    {
        return $this->actingAs(Pessoa::where('login', 'admin')->firstOrFail());
    }

    public function test_id_da_dps_bate_com_a_nota_de_exemplo(): void
    {
        $this->assertSame('DPS420540724445077600018970000'.'000000000000042', DpsBuilder::idDps('4205407', '44450776000189', '70000', 42));
        $this->assertSame(45, strlen(DpsBuilder::idDps('4205407', '44450776000189', '70000', 42)));
    }

    public function test_dps_do_exemplo_tem_os_campos_esperados(): void
    {
        $cfg = Nfse::config();
        [$xml, $id] = (new DpsBuilder)->build($cfg, ['serie' => '70000', 'n_dps' => 42, 'competencia' => '2026-10-02', 'tomador_doc' => '05151290975', 'tomador_nome' => 'TATIANE LONGO DE OLIVEIRA', 'c_trib_nac' => '041501', 'descricao' => 'Consulta & cia', 'valor' => 200], now());
        $dom = new \DOMDocument;
        $dom->loadXML($xml);
        $x = new \DOMXPath($dom);
        $x->registerNamespace('n', DpsBuilder::NS);
        $this->assertSame($id, $x->evaluate('string(//n:infDPS/@Id)'));
        $this->assertSame('44450776000189', $x->evaluate('string(//n:prest/n:CNPJ)'));
        $this->assertSame(0, (int) $x->evaluate('count(//n:prest/n:IM)')); // homologação não envia IM
        $cfg->ambiente = 1;
        [$prod] = (new DpsBuilder)->build($cfg, ['serie' => '70000', 'n_dps' => 42, 'competencia' => '2026-10-02', 'c_trib_nac' => '041501', 'descricao' => 'x', 'valor' => 1], now());
        $this->assertStringContainsString('<IM>5985390</IM>', $prod);
        $this->assertStringNotContainsString('finNFSe', $prod); // esquema de produção não aceita a tag
        $this->assertSame('05151290975', $x->evaluate('string(//n:toma/n:CPF)'));
        $this->assertSame('200.00', $x->evaluate('string(//n:vServ)'));
        $this->assertSame('041501', $x->evaluate('string(//n:cTribNac)'));
        $this->assertSame('0', $x->evaluate('string(//n:tpEmit/following-sibling::n:finNFSe[1])'));
        $this->assertSame('cLocEmi', $x->evaluate('name(//n:finNFSe/following-sibling::*[1])'));
        $this->assertSame('Consulta & cia', $x->evaluate('string(//n:xDescServ)'));
        $this->assertSame('16.23', $x->evaluate('string(//n:pTotTribSN)'));
        $this->assertSame(0, (int) $x->evaluate('count(//n:pTotTrib)'));
        $this->assertSame('3', $x->evaluate('string(//n:opSimpNac)'));
        $this->assertSame('1', $x->evaluate('string(//n:regApTribSN)'));
    }

    public function test_assinatura_e_verificavel_e_detecta_adulteracao(): void
    {
        $c = Certificado::ler($this->pfx(), 'teste123');
        [$xml] = (new DpsBuilder)->build(Nfse::config(), ['serie' => '70000', 'n_dps' => 43, 'competencia' => '2026-10-02', 'c_trib_nac' => '041501', 'descricao' => 'Consulta', 'valor' => 200], now());
        $assinado = XmlSigner::assinar($xml, 'infDPS', $c);
        $this->assertStringStartsWith('<?xml version="1.0" encoding="UTF-8"?><DPS', $assinado);
        $this->assertTrue(XmlSigner::verificar($assinado, 'infDPS', $c->cert));
        $this->assertFalse(XmlSigner::verificar(str_replace('200.00', '900.00', $assinado), 'infDPS', $c->cert));
        $this->assertStringContainsString('<Signature xmlns="http://www.w3.org/2000/09/xmldsig#">', $assinado);
    }

    public function test_certificado_com_senha_errada_e_recusado(): void
    {
        $this->como()->post('/fiscal/configuracao/certificado', ['pfx' => UploadedFile::fake()->createWithContent('c.pfx', $this->pfx()), 'senha' => 'errada'])->assertSessionHasErrors('pfx');
    }

    public function test_emite_nota_e_guarda_chave_numero_e_xml(): void
    {
        $this->instalarCertificado();
        $chave = '42054072244450776000189000000000004926100703947880';
        $nfse = '<NFSe xmlns="http://www.sped.fazenda.gov.br/nfse"><infNFSe Id="NFS'.$chave.'"><nNFSe>49</nNFSe><dhProc>2026-10-02T10:47:49-03:00</dhProc></infNFSe></NFSe>';
        Http::fake(['*' => Http::response(['chaveAcesso' => $chave, 'nfseXmlGZipB64' => NfseClient::compactar($nfse)], 201)]);

        $r = $this->como()->post('/fiscal', ['competencia' => date('Y-m-d'), 'tomador_nome' => 'TATIANE LONGO DE OLIVEIRA', 'tomador_doc' => '051.512.909-75', 'c_trib_nac' => '041501', 'descricao' => 'Consulta', 'valor' => '200,00']);
        $nota = DB::table('nf_notas')->first();
        $r->assertRedirect(route('fiscal.show', $nota->id));
        $this->assertSame('emitida', $nota->status);
        $this->assertSame($chave, $nota->chave_acesso);
        $this->assertSame(49, (int) $nota->numero_nfse);
        $this->assertSame(1, (int) $nota->n_dps);
        $this->assertSame(2, (int) DB::table('nf_config')->value('proximo_numero'));
        Http::assertSent(fn ($req) => str_ends_with($req->url(), '/SefinNacional/nfse') && NfseClient::descompactar($req['dpsXmlGZipB64']) !== null && str_contains(NfseClient::descompactar($req['dpsXmlGZipB64']), '<SignatureValue>'));

        $this->como()->get("/fiscal/{$nota->id}")->assertOk()->assertSee('NFS-e nº 49');
        $this->como()->get("/fiscal/{$nota->id}/danfse?local=1")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->como()->get('/fiscal')->assertOk()->assertSee('TATIANE');
    }

    public function test_rejeicao_do_sefin_marca_a_nota_como_rejeitada(): void
    {
        $this->instalarCertificado();
        Http::fake(['*' => Http::response(['erro' => [['codigo' => 'E0014', 'descricao' => 'DPS duplicada']]], 400)]);
        $this->como()->post('/fiscal', ['competencia' => date('Y-m-d'), 'c_trib_nac' => '041501', 'descricao' => 'Consulta', 'valor' => '10,00'])->assertSessionHas('erro');
        $n = DB::table('nf_notas')->first();
        $this->assertSame('rejeitada', $n->status);
        $this->assertStringContainsString('E0014', $n->retorno);
    }

    public function test_validacoes_e_permissao(): void
    {
        $this->instalarCertificado();
        $this->como()->post('/fiscal', ['competencia' => date('Y-m-d'), 'tomador_nome' => 'X', 'tomador_doc' => '11111111111', 'c_trib_nac' => '041501', 'descricao' => 'Consulta', 'valor' => '10,00'])->assertSessionHasErrors('tomador_doc');
        $this->como()->post('/fiscal', ['competencia' => date('Y-m-d'), 'c_trib_nac' => '041501', 'descricao' => 'Consulta', 'valor' => '0'])->assertSessionHasErrors('valor');
        $this->assertSame(0, DB::table('nf_notas')->count());
        auth()->logout();
        $this->actingAs(Pessoa::where('login', 'prof')->firstOrFail())->get('/fiscal')->assertForbidden();
    }

    public function test_cancelamento_registra_evento(): void
    {
        $this->instalarCertificado();
        $chave = '42054072244450776000189000000000004926100703947880';
        DB::table('nf_notas')->insert(['ambiente' => 2, 'serie' => '70000', 'n_dps' => 42, 'status' => 'emitida', 'competencia' => '2026-10-02', 'c_trib_nac' => '041501', 'descricao' => 'Consulta', 'valor' => 200, 'chave_acesso' => $chave, 'created_at' => now(), 'updated_at' => now()]);
        Http::fake(['*' => Http::response(['eventoXmlGZipB64' => NfseClient::compactar('<evento/>')], 200)]);
        $this->como()->post('/fiscal/1/cancelar', ['codigo' => '1', 'motivo' => 'Emitida com valor incorreto'])->assertSessionHas('status');
        $this->assertSame('cancelada', DB::table('nf_notas')->value('status'));
        Http::assertSent(fn ($req) => str_contains($req->url(), "/nfse/$chave/eventos"));
    }

    public function test_validador_de_documento(): void
    {
        $this->assertTrue(Nfse::documentoValido('05151290975'));
        $this->assertTrue(Nfse::documentoValido('44450776000189'));
        $this->assertFalse(Nfse::documentoValido('44450776000180'));
        $this->assertFalse(Nfse::documentoValido('123'));
    }

    public function test_copiar_preenche_o_formulario_com_a_nota_original(): void
    {
        DB::table('nf_notas')->insert(['ambiente' => 2, 'serie' => '70000', 'n_dps' => 42, 'status' => 'emitida', 'competencia' => '2026-10-02', 'c_trib_nac' => '041501', 'descricao' => 'Consulta especial', 'valor' => 200, 'tomador_nome' => 'TATIANE', 'tomador_doc' => '05151290975', 'created_at' => now(), 'updated_at' => now()]);
        $this->como()->get('/fiscal/nova?copiar=1')->assertOk()->assertSee('TATIANE')->assertSee('Consulta especial')->assertSee('200,00')->assertSee(date('Y-m-d'));
        $this->como()->get('/fiscal')->assertSee('Copiar');
    }

    public function test_serie_fora_da_faixa_da_api_e_recusada_na_configuracao(): void
    {
        $dados = (array) Nfse::config();
        unset($dados['certificado'], $dados['certificado_senha'], $dados['id']);
        $this->como()->post('/fiscal/configuracao', array_merge($dados, ['serie' => '70000']))->assertSessionHasErrors('serie');
        $this->como()->post('/fiscal/configuracao', array_merge($dados, ['serie' => '00001', 'proximo_numero' => 1]))->assertSessionHasNoErrors();
        $this->assertSame('00001', DB::table('nf_config')->value('serie'));
    }

    public function test_serie_invalida_salva_na_configuracao_e_corrigida_na_emissao(): void
    {
        $this->instalarCertificado();
        DB::table('nf_config')->update(['serie' => '70000', 'proximo_numero' => 48]);
        Http::fake(['*' => Http::response(['erro' => [['codigo' => 'X', 'descricao' => 'y']]], 400)]);
        $this->como()->post('/fiscal', ['competencia' => date('Y-m-d'), 'c_trib_nac' => '041501', 'descricao' => 'Consulta', 'valor' => '10,00']);
        $n = DB::table('nf_notas')->first();
        $this->assertSame('00001', $n->serie);
        $this->assertSame(1, (int) $n->n_dps);
        $this->assertStringContainsString('versao="1.01"', $n->xml_dps);
        $this->assertSame('00001', DB::table('nf_config')->value('serie'));
    }

    public function test_apagar_homologacao_preserva_producao_e_exige_superadmin(): void
    {
        $base = ['serie' => '00001', 'status' => 'emitida', 'competencia' => '2026-10-02', 'c_trib_nac' => '041501', 'descricao' => 'x', 'valor' => 1, 'created_at' => now(), 'updated_at' => now()];
        DB::table('nf_notas')->insert([$base + ['ambiente' => 2, 'n_dps' => 1], $base + ['ambiente' => 2, 'n_dps' => 2], $base + ['ambiente' => 1, 'n_dps' => 1]]);
        $this->como()->post('/fiscal/limpar-homologacao')->assertForbidden(); // admin comum
        $this->actingAs(Pessoa::where('perfil', 'SUPERADMIN')->firstOrFail())->post('/fiscal/limpar-homologacao')->assertRedirect(route('fiscal.index'));
        $this->assertSame([1], DB::table('nf_notas')->pluck('ambiente')->map(fn ($a) => (int) $a)->all());
    }

    public function test_botao_muda_para_producao_e_ajusta_a_numeracao(): void
    {
        DB::table('nf_config')->update(['ambiente' => 2, 'serie' => '70000', 'proximo_numero' => 99]);
        DB::table('nf_notas')->insert(['ambiente' => 1, 'serie' => '00001', 'n_dps' => 3, 'status' => 'emitida', 'competencia' => '2026-10-02', 'c_trib_nac' => '041501', 'descricao' => 'x', 'valor' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $this->como()->post('/fiscal/ambiente/producao')->assertRedirect(route('fiscal.index'));
        $c = Nfse::config();
        $this->assertSame([1, '00001', 4], [(int) $c->ambiente, $c->serie, (int) $c->proximo_numero]);
    }

    public function test_importa_notas_anteriores_e_cadastra_o_tomador(): void
    {
        $this->instalarCertificado();
        $chave = str_repeat('1', 50);
        $xml = '<NFSe xmlns="http://www.sped.fazenda.gov.br/nfse"><infNFSe Id="NFS'.$chave.'"><nNFSe>49</nNFSe><dhProc>2026-10-02T10:00:00-03:00</dhProc><emit><CNPJ>44450776000189</CNPJ></emit>'
            .'<DPS><infDPS Id="DPS1"><tpAmb>1</tpAmb><serie>1</serie><nDPS>7</nDPS><dCompet>2026-10-02</dCompet><toma><CPF>05151290975</CPF><xNome>TATIANE LONGO</xNome><end><endNac><cMun>4205407</cMun><CEP>88015400</CEP></endNac><xLgr>RUA A</xLgr><nro>10</nro><xBairro>CENTRO</xBairro></end><email>t@x.com</email></toma>'
            .'<serv><cServ><cTribNac>041501</cTribNac><xDescServ>Consulta</xDescServ></cServ></serv><valores><vServPrest><vServ>150.00</vServ></vServPrest></valores></infDPS></DPS></infNFSe></NFSe>';
        $dfe = ['LoteDFe' => [['NSU' => 1, 'ChaveAcesso' => $chave, 'TipoDocumento' => 'NFSE', 'ArquivoXml' => NfseClient::compactar($xml)]]];
        Http::fakeSequence()->push($dfe)->push(['StatusProcessamento' => 'NENHUM_DOCUMENTO_LOCALIZADO'], 404);
        $this->como()->post('/fiscal/importar')->assertRedirect(route('fiscal.index'))->assertSessionHas('status');
        $n = DB::table('nf_notas')->where('chave_acesso', $chave)->first();
        $this->assertSame([49, 150.0, '00001', 7], [(int) $n->numero_nfse, (float) $n->valor, $n->serie, (int) $n->n_dps]);
        $p = DB::table('101_pessoas')->where('cpf_cnpj', '05151290975')->first();
        $this->assertSame('TATIANE LONGO', $p->nome);
        $this->assertSame($p->id, (int) $n->tomador_pessoa_id);
    }
}
