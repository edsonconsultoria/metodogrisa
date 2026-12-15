<?php
// app/core/services/fiscal/QrCode.php
// Gerador de QR Code (ISO/IEC 18004) sem dependências: modo byte, correção de erro nível M, versões 1 a 10.
// Suficiente para URLs de consulta da NFS-e (até ~210 bytes). Saída em PNG (GD) ou SVG, como data URI.

class NfQrCode
{
    // Nível M: códigos de correção por bloco e número de blocos, por versão (índice 1..10).
    private const ECC_POR_BLOCO = [0, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26];
    private const BLOCOS = [0, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5];

    private int $versao;
    private int $tam;
    /** @var bool[][] */
    private array $mod = [];
    /** @var bool[][] */
    private array $func = [];

    public function __construct(string $texto)
    {
        $bytes = array_values(unpack('C*', $texto) ?: []);
        for ($v = 1; $v <= 10; $v++) {
            $capacidade = $this->dadosPorVersao($v) * 8;
            $usado = 4 + ($v <= 9 ? 8 : 16) + count($bytes) * 8;
            if ($usado <= $capacidade) {
                $this->versao = $v;
                break;
            }
        }
        if (!isset($this->versao)) {
            throw new RuntimeException('Texto longo demais para o QR Code.');
        }
        $this->tam = $this->versao * 4 + 17;
        $this->mod = array_fill(0, $this->tam, array_fill(0, $this->tam, false));
        $this->func = $this->mod;

        $this->desenharPadroes();
        $this->desenharCodewords($this->intercalar($this->codificar($bytes)));

        // Escolhe a máscara de menor penalidade
        $melhor = 0;
        $menor = PHP_INT_MAX;
        for ($m = 0; $m < 8; $m++) {
            $this->aplicarMascara($m);
            $this->desenharFormato($m);
            $p = $this->penalidade();
            if ($p < $menor) {
                $menor = $p;
                $melhor = $m;
            }
            $this->aplicarMascara($m); // desfaz (XOR)
        }
        $this->aplicarMascara($melhor);
        $this->desenharFormato($melhor);
    }

    public function tamanho(): int
    {
        return $this->tam;
    }

    public function escuro(int $x, int $y): bool
    {
        return $x >= 0 && $y >= 0 && $x < $this->tam && $y < $this->tam && $this->mod[$y][$x];
    }

    /** Data URI da imagem (PNG se houver GD, senão SVG). */
    public function dataUri(int $escala = 4, int $borda = 4): string
    {
        if (function_exists('imagecreatetruecolor')) {
            $px = ($this->tam + $borda * 2) * $escala;
            $img = imagecreatetruecolor($px, $px);
            $branco = imagecolorallocate($img, 255, 255, 255);
            $preto = imagecolorallocate($img, 0, 0, 0);
            imagefilledrectangle($img, 0, 0, $px, $px, $branco);
            for ($y = 0; $y < $this->tam; $y++) {
                for ($x = 0; $x < $this->tam; $x++) {
                    if ($this->mod[$y][$x]) {
                        $x0 = ($x + $borda) * $escala;
                        $y0 = ($y + $borda) * $escala;
                        imagefilledrectangle($img, $x0, $y0, $x0 + $escala - 1, $y0 + $escala - 1, $preto);
                    }
                }
            }
            ob_start();
            imagepng($img);
            $png = ob_get_clean();

            return 'data:image/png;base64,' . base64_encode($png);
        }

        return 'data:image/svg+xml;base64,' . base64_encode($this->svg($borda));
    }

    public function svg(int $borda = 4): string
    {
        $t = $this->tam + $borda * 2;
        $d = '';
        for ($y = 0; $y < $this->tam; $y++) {
            for ($x = 0; $x < $this->tam; $x++) {
                if ($this->mod[$y][$x]) {
                    $d .= 'M' . ($x + $borda) . ',' . ($y + $borda) . 'h1v1h-1z';
                }
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $t . ' ' . $t . '" shape-rendering="crispEdges"><rect width="100%" height="100%" fill="#fff"/><path d="' . $d . '" fill="#000"/></svg>';
    }

    // ------------------------------------------------------------------ codificação dos dados

    private function modulosBrutos(int $v): int
    {
        $r = (16 * $v + 128) * $v + 64;
        if ($v >= 2) {
            $n = intdiv($v, 7) + 2;
            $r -= (25 * $n - 10) * $n - 55;
            if ($v >= 7) {
                $r -= 36;
            }
        }

        return $r;
    }

    private function dadosPorVersao(int $v): int
    {
        return intdiv($this->modulosBrutos($v), 8) - self::ECC_POR_BLOCO[$v] * self::BLOCOS[$v];
    }

    private function codificar(array $bytes): array
    {
        $bits = [];
        $add = function (int $valor, int $n) use (&$bits) {
            for ($i = $n - 1; $i >= 0; $i--) {
                $bits[] = ($valor >> $i) & 1;
            }
        };
        $add(0b0100, 4);
        $add(count($bytes), $this->versao <= 9 ? 8 : 16);
        foreach ($bytes as $b) {
            $add($b, 8);
        }
        $cap = $this->dadosPorVersao($this->versao) * 8;
        $add(0, min(4, $cap - count($bits)));
        $add(0, (8 - count($bits) % 8) % 8);
        for ($pad = 0xEC; count($bits) < $cap; $pad ^= 0xEC ^ 0x11) {
            $add($pad, 8);
        }
        $dados = [];
        foreach (array_chunk($bits, 8) as $oct) {
            $dados[] = (int) bindec(implode('', $oct));
        }

        return $dados;
    }

    private static function gfMul(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = (($z << 1) ^ (($z >> 7) * 0x11D)) & 0xFF;
            $z ^= (($y >> $i) & 1) * $x;
        }

        return $z;
    }

    private static function divisor(int $grau): array
    {
        $r = array_fill(0, $grau, 0);
        $r[$grau - 1] = 1;
        $raiz = 1;
        for ($i = 0; $i < $grau; $i++) {
            for ($j = 0; $j < $grau; $j++) {
                $r[$j] = self::gfMul($r[$j], $raiz);
                if ($j + 1 < $grau) {
                    $r[$j] ^= $r[$j + 1];
                }
            }
            $raiz = self::gfMul($raiz, 0x02);
        }

        return $r;
    }

    private static function resto(array $dados, array $div): array
    {
        $r = array_fill(0, count($div), 0);
        foreach ($dados as $b) {
            $f = $b ^ array_shift($r);
            $r[] = 0;
            foreach ($div as $i => $c) {
                $r[$i] ^= self::gfMul($c, $f);
            }
        }

        return $r;
    }

    private function intercalar(array $dados): array
    {
        $nBlocos = self::BLOCOS[$this->versao];
        $eccLen = self::ECC_POR_BLOCO[$this->versao];
        $brutos = intdiv($this->modulosBrutos($this->versao), 8);
        $curtos = $nBlocos - $brutos % $nBlocos;
        $lenCurto = intdiv($brutos, $nBlocos);
        $div = self::divisor($eccLen);
        $blocos = [];
        $k = 0;
        for ($i = 0; $i < $nBlocos; $i++) {
            $n = $lenCurto - $eccLen + ($i < $curtos ? 0 : 1);
            $dat = array_slice($dados, $k, $n);
            $k += $n;
            $ecc = self::resto($dat, $div);
            if ($i < $curtos) {
                $dat[] = 0;
            }
            $blocos[] = array_merge($dat, $ecc);
        }
        $out = [];
        $len = count($blocos[0]);
        for ($i = 0; $i < $len; $i++) {
            foreach ($blocos as $j => $b) {
                if ($i !== $lenCurto - $eccLen || $j >= $curtos) {
                    $out[] = $b[$i];
                }
            }
        }

        return $out;
    }

    // ------------------------------------------------------------------ desenho da matriz

    private function set(int $x, int $y, bool $escuro): void
    {
        $this->mod[$y][$x] = $escuro;
        $this->func[$y][$x] = true;
    }

    private function desenharPadroes(): void
    {
        for ($i = 0; $i < $this->tam; $i++) {
            $this->set(6, $i, $i % 2 === 0);
            $this->set($i, 6, $i % 2 === 0);
        }
        foreach ([[3, 3], [$this->tam - 4, 3], [3, $this->tam - 4]] as [$cx, $cy]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    $x = $cx + $dx;
                    $y = $cy + $dy;
                    if ($x >= 0 && $x < $this->tam && $y >= 0 && $y < $this->tam) {
                        $dist = max(abs($dx), abs($dy));
                        $this->set($x, $y, $dist !== 2 && $dist !== 4);
                    }
                }
            }
        }
        $pos = $this->posicoesAlinhamento();
        $n = count($pos);
        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j < $n; $j++) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $n - 1) || ($i === $n - 1 && $j === 0)) {
                    continue;
                }
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $this->set($pos[$i] + $dx, $pos[$j] + $dy, max(abs($dx), abs($dy)) !== 1);
                    }
                }
            }
        }
        $this->desenharFormato(0); // reserva a área (valor real definido depois)
        if ($this->versao >= 7) {
            $rem = $this->versao;
            for ($i = 0; $i < 12; $i++) {
                $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
            }
            $bits = ($this->versao << 12) | $rem;
            for ($i = 0; $i < 18; $i++) {
                $bit = (($bits >> $i) & 1) === 1;
                $a = $this->tam - 11 + $i % 3;
                $b = intdiv($i, 3);
                $this->set($a, $b, $bit);
                $this->set($b, $a, $bit);
            }
        }
    }

    private function posicoesAlinhamento(): array
    {
        if ($this->versao === 1) {
            return [];
        }
        $n = intdiv($this->versao, 7) + 2;
        $passo = (int) (ceil(($this->versao * 4 + 4) / ($n * 2 - 2)) * 2);
        $r = [6];
        for ($p = $this->tam - 7; count($r) < $n; $p -= $passo) {
            array_splice($r, 1, 0, [$p]);
        }

        return $r;
    }

    private function desenharFormato(int $mascara): void
    {
        $dados = (0 << 3) | $mascara; // nível M = 00
        $rem = $dados;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $bits = (($dados << 10) | $rem) ^ 0x5412;
        $b = fn (int $i) => (($bits >> $i) & 1) === 1;
        for ($i = 0; $i <= 5; $i++) {
            $this->set(8, $i, $b($i));
        }
        $this->set(8, 7, $b(6));
        $this->set(8, 8, $b(7));
        $this->set(7, 8, $b(8));
        for ($i = 9; $i < 15; $i++) {
            $this->set(14 - $i, 8, $b($i));
        }
        for ($i = 0; $i < 8; $i++) {
            $this->set($this->tam - 1 - $i, 8, $b($i));
        }
        for ($i = 8; $i < 15; $i++) {
            $this->set(8, $this->tam - 15 + $i, $b($i));
        }
        $this->set(8, $this->tam - 8, true);
    }

    private function desenharCodewords(array $dados): void
    {
        $total = count($dados) * 8;
        $i = 0;
        for ($dir = $this->tam - 1; $dir >= 1; $dir -= 2) {
            if ($dir === 6) {
                $dir = 5;
            }
            for ($v = 0; $v < $this->tam; $v++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $dir - $j;
                    $subindo = (($dir + 1) & 2) === 0;
                    $y = $subindo ? $this->tam - 1 - $v : $v;
                    if (!$this->func[$y][$x] && $i < $total) {
                        $this->mod[$y][$x] = (($dados[$i >> 3] >> (7 - ($i & 7))) & 1) === 1;
                        $i++;
                    }
                }
            }
        }
    }

    private function aplicarMascara(int $m): void
    {
        for ($y = 0; $y < $this->tam; $y++) {
            for ($x = 0; $x < $this->tam; $x++) {
                if ($this->func[$y][$x]) {
                    continue;
                }
                $inv = match ($m) {
                    0 => ($x + $y) % 2 === 0,
                    1 => $y % 2 === 0,
                    2 => $x % 3 === 0,
                    3 => ($x + $y) % 3 === 0,
                    4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0,
                    5 => ($x * $y) % 2 + ($x * $y) % 3 === 0,
                    6 => (($x * $y) % 2 + ($x * $y) % 3) % 2 === 0,
                    default => ((($x + $y) % 2) + ($x * $y) % 3) % 2 === 0,
                };
                if ($inv) {
                    $this->mod[$y][$x] = !$this->mod[$y][$x];
                }
            }
        }
    }

    /** Penalidade simplificada (regras 1, 2 e 4 da norma) para escolher a máscara. */
    private function penalidade(): int
    {
        $p = 0;
        $t = $this->tam;
        for ($k = 0; $k < 2; $k++) {
            for ($a = 0; $a < $t; $a++) {
                $run = 1;
                for ($b = 1; $b < $t; $b++) {
                    $atual = $k === 0 ? $this->mod[$a][$b] : $this->mod[$b][$a];
                    $ant = $k === 0 ? $this->mod[$a][$b - 1] : $this->mod[$b - 1][$a];
                    if ($atual === $ant) {
                        $run++;
                    } else {
                        if ($run >= 5) {
                            $p += $run - 2;
                        }
                        $run = 1;
                    }
                }
                if ($run >= 5) {
                    $p += $run - 2;
                }
            }
        }
        $escuros = 0;
        for ($y = 0; $y < $t; $y++) {
            for ($x = 0; $x < $t; $x++) {
                $escuros += $this->mod[$y][$x] ? 1 : 0;
                if ($y < $t - 1 && $x < $t - 1) {
                    $c = $this->mod[$y][$x];
                    if ($c === $this->mod[$y][$x + 1] && $c === $this->mod[$y + 1][$x] && $c === $this->mod[$y + 1][$x + 1]) {
                        $p += 3;
                    }
                }
            }
        }
        $p += intdiv(abs($escuros * 20 - $t * $t * 10), $t * $t) * 10;

        return $p;
    }
}
