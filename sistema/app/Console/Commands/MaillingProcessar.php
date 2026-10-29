<?php

namespace App\Console\Commands;

use App\Http\Controllers\MaillingController;
use Illuminate\Console\Command;

class MaillingProcessar extends Command
{
    protected $signature = 'mailling:processar {--limite=30}';

    protected $description = 'Envia o próximo lote de e-mails pendentes da fila de mailling (use no cron).';

    public function handle(): int
    {
        [$ok, $erro] = app(MaillingController::class)->enviarLote((int) $this->option('limite'));
        $this->info("Enviados: $ok · Erros: $erro");

        return self::SUCCESS;
    }
}
