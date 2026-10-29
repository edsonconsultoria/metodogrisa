<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportarProdutosSite extends Command
{
    protected $signature = 'site:importar-produtos {--arquivo=database/data/produtos_site.json}';

    protected $description = 'Importa o catálogo inicial da loja (livros e CDs) para a tabela site_produtos. Não sobrescreve produtos existentes.';

    public function handle(): int
    {
        $itens = json_decode(file_get_contents(base_path($this->option('arquivo'))), true);
        $destaques = ['liberte-o-seu-poder-extra', 'paranormalidade-um-potencial-mental', 'a-cura-pela-imposicao-das-maos'];
        $novos = 0;
        foreach ($itens as $i) {
            if (DB::table('site_produtos')->where('slug', $i['slug'])->exists()) {
                continue;
            }
            DB::table('site_produtos')->insert([
                'categoria' => $i['categoria'], 'slug' => $i['slug'], 'nome' => trim(preg_replace('/\s+/', ' ', $i['nome'])), 'sku' => $i['sku'], 'preco' => $i['preco'],
                'imagem' => $i['imagem'], 'descricao' => $i['descricao'], 'destaque' => in_array($i['slug'], $destaques, true) ? 1 : 0, 'ativo' => 1, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $novos++;
        }
        $this->info("$novos produto(s) importado(s).");

        return self::SUCCESS;
    }
}
