<?php

namespace Database\Seeders;

use App\Models\Produto;
use Illuminate\Database\Seeder;

class ProdutoSeeder extends Seeder
{
    public function run(): void
    {
        $itens = json_decode(file_get_contents(database_path('data/produtos.json')), true);
        $destaques = ['liberte-o-seu-poder-extra', 'paranormalidade-um-potencial-mental', 'a-cura-pela-imposicao-das-maos'];

        foreach ($itens as $i) {
            Produto::updateOrCreate(['slug' => $i['slug']], [
                'categoria' => $i['categoria'],
                'nome' => trim(preg_replace('/\s+/', ' ', $i['nome'])),
                'sku' => $i['sku'],
                'preco' => $i['preco'],
                'imagem' => $i['imagem'],
                'descricao' => $i['descricao'],
                'destaque' => in_array($i['slug'], $destaques, true),
            ]);
        }
    }
}
