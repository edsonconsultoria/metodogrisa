<?php

namespace App\Services;

use App\Models\Pessoa;

/** Telas especiais (relatórios, financeiro, mailling…) que aparecem no menu junto de cada grupo. */
class Extras
{
    public static function do(string $grupo, Pessoa $u): array
    {
        $admin = $u->ehAdmin();
        $itens = match ($grupo) {
            'Cadastros' => [['Aniversariantes', 'rel.aniversariantes']],
            'Aulas e Professores' => [['Relatório de pendências', 'rel.pendencias'], ['Aulas por professor', 'rel.aulas']],
            'Documentos' => [['Gerar documentos', 'docs.gerar']],
            'Financeiro' => [['Dashboard financeiro', 'fin.dashboard'], ['Relatórios financeiros', 'fin.relatorios']],
            'Contabilidade' => [['Notas fiscais (NFS-e)', 'fiscal.index'], ['Configuração fiscal', 'fiscal.config']],
            'Marketing' => [['Processar fila de envio', 'mailling.fila']],
            'Site e Loja' => Modulos::tabelaExiste('site_pedidos') ? [['Resumo da loja', 'site.resumo']] : [],
            'Sistema' => [['Backup', 'backup']],
            default => [],
        };

        return $admin || $grupo === 'Aulas e Professores' ? $itens : [];
    }
}
