<?php

namespace App\Services\Export;

use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Escreve um ZIP sem compressão ("store"), uma entrada de cada vez, diretamente no ficheiro final.
 * Ao contrário do ZipArchive, não precisa de guardar todas as fotografias no disco antes de fechar:
 * no servidor só ocupa o ZIP e a fotografia que está a ser acrescentada. As fotografias (JPEG) já vêm
 * comprimidas, por isso não se perde tamanho. Usa ZIP64 só quando é preciso (mais de 4 GB ou 65 535 ficheiros).
 */
class ZipWriter
{
    private const MAX32 = 0xFFFFFFFF;

    private const MAX16 = 0xFFFF;

    /** @var resource */
    private $out;

    private int $offset = 0;

    /** @var list<array{name: string, crc: int, size: int, offset: int, time: int, date: int}> */
    private array $entries = [];

    /** @param  int  $zip64From  limite a partir do qual usa ZIP64 (os testes baixam-no para o exercitar) */
    public function __construct(string $path, private int $zip64From = self::MAX32)
    {
        $out = fopen($path, 'wb');
        if ($out === false) {
            throw new RuntimeException("Não foi possível criar {$path}.");
        }
        $this->out = $out;
    }

    /** Acrescenta um ficheiro já no disco (lido em blocos; nunca inteiro em memória). */
    public function addFile(string $name, string $source, ?Carbon $modified = null): void
    {
        $size = filesize($source);
        if ($size >= self::MAX32) {
            throw new RuntimeException("{$name} tem mais de 4 GB.");
        }
        $crc = (int) hexdec(hash_file('crc32b', $source));
        [$time, $date] = $this->dosTime($modified ?? now());

        $offset = $this->offset;
        $this->write(pack('VvvvvvVVVvv', 0x04034B50, 20, 0x0800, 0, $time, $date, $crc, $size, $size, strlen($name), 0).$name);

        $in = fopen($source, 'rb');
        while (! feof($in)) {
            $this->write((string) fread($in, 1 << 20));
        }
        fclose($in);

        $this->entries[] = compact('name', 'crc', 'size', 'offset', 'time', 'date');
    }

    public function addFromString(string $name, string $contents, ?Carbon $modified = null): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'gtz');
        file_put_contents($tmp, $contents);
        try {
            $this->addFile($name, $tmp, $modified);
        } finally {
            @unlink($tmp);
        }
    }

    public function count(): int
    {
        return count($this->entries);
    }

    /** Escreve o índice (diretório central) e fecha o ficheiro. */
    public function close(): void
    {
        $cdStart = $this->offset;

        foreach ($this->entries as $e) {
            $zip64 = $e['offset'] >= $this->zip64From;
            $extra = $zip64 ? pack('vvP', 0x0001, 8, $e['offset']) : '';
            $this->write(pack('VvvvvvvVVVvvvvvVV',
                0x02014B50, $zip64 ? 45 : 20, $zip64 ? 45 : 20, 0x0800, 0, $e['time'], $e['date'], $e['crc'],
                $e['size'], $e['size'], strlen($e['name']), strlen($extra), 0, 0, 0, 0,
                $zip64 ? self::MAX32 : $e['offset'],
            ).$e['name'].$extra);
        }

        $cdSize = $this->offset - $cdStart;
        $count = count($this->entries);

        if ($count >= self::MAX16 || $cdStart >= $this->zip64From || $cdSize >= $this->zip64From) {
            $eocd64 = $this->offset;
            // registo e localizador do fim do diretório central ZIP64
            $this->write(pack('VPvvVVPPPP', 0x06064B50, 44, 45, 45, 0, 0, $count, $count, $cdSize, $cdStart));
            $this->write(pack('VVPV', 0x07064B50, 0, $eocd64, 1));
            $this->write(pack('VvvvvVVv', 0x06054B50, 0, 0, self::MAX16, self::MAX16, self::MAX32, self::MAX32, 0));
        } else {
            $this->write(pack('VvvvvVVv', 0x06054B50, 0, 0, $count, $count, $cdSize, $cdStart, 0));
        }

        fclose($this->out);
    }

    private function write(string $bytes): void
    {
        if (fwrite($this->out, $bytes) !== strlen($bytes)) {
            throw new RuntimeException('Falha ao escrever o ZIP (disco cheio?).');
        }
        $this->offset += strlen($bytes);
    }

    /** @return array{int, int} hora e data no formato MS-DOS (hora local de apresentação) */
    private function dosTime(Carbon $at): array
    {
        $t = $at->copy()->timezone(config('geotrack.display_timezone'));
        $year = max(1980, (int) $t->year);

        return [
            ($t->hour << 11) | ($t->minute << 5) | intdiv($t->second, 2),
            (($year - 1980) << 9) | ($t->month << 5) | $t->day,
        ];
    }
}
