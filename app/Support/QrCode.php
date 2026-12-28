<?php

namespace App\Support;

class QrCode
{
    private const EC_LEVEL_M_BITS = 0b00;
    private const MASK_PATTERN = 0;

    private const VERSIONS = [
        1 => [10, 1, 16, 0, 0, []],
        2 => [16, 1, 28, 0, 0, [6, 18]],
        3 => [26, 1, 44, 0, 0, [6, 22]],
        4 => [18, 2, 32, 0, 0, [6, 26]],
        5 => [24, 2, 43, 0, 0, [6, 30]],
        6 => [16, 4, 27, 0, 0, [6, 34]],
        7 => [18, 4, 31, 0, 0, [6, 22, 38]],
        8 => [22, 2, 38, 2, 39, [6, 24, 42]],
        9 => [22, 3, 36, 2, 37, [6, 26, 46]],
        10 => [26, 4, 43, 1, 44, [6, 28, 50]],
    ];

    private array $exp = [];
    private array $log = [];

    public static function svg(string $text, int $pixelSize = 160): string
    {
        return (new self())->render($text, $pixelSize);
    }

    public static function payload(array $data, int $maxBytes = 180): string
    {
        $parts = [];
        foreach ($data as $key => $value) {
            $value = trim((string) $value);
            if ($value === '') {
                continue;
            }
            $parts[] = strtoupper((string) $key).':'.$value;
        }

        $payload = implode('|', $parts);
        if (strlen($payload) > $maxBytes) {
            $payload = substr($payload, 0, $maxBytes);
        }

        return $payload;
    }

    public function render(string $text, int $pixelSize = 160): string
    {
        $this->initGalois();

        $version = $this->chooseVersion(strlen($text));
        [$ecPerBlock, $g1Blocks, $g1Data, $g2Blocks, $g2Data, $alignCoords] = self::VERSIONS[$version];
        $size = 17 + 4 * $version;

        $codewords = $this->encodeBytes($text, $version, $g1Blocks * $g1Data + $g2Blocks * $g2Data);
        $blocks = [];
        $offset = 0;

        for ($b = 0; $b < $g1Blocks + $g2Blocks; $b++) {
            $length = $b < $g1Blocks ? $g1Data : $g2Data;
            $data = array_slice($codewords, $offset, $length);
            $offset += $length;
            $blocks[] = ['data' => $data, 'ec' => $this->reedSolomon($data, $ecPerBlock)];
        }

        $stream = $this->interleave($blocks);
        $bits = '';
        foreach ($stream as $byte) {
            $bits .= str_pad(decbin($byte), 8, '0', STR_PAD_LEFT);
        }

        $matrix = array_fill(0, $size, array_fill(0, $size, null));
        $reserved = array_fill(0, $size, array_fill(0, $size, false));

        $this->drawFinder($matrix, $reserved, 0, 0);
        $this->drawFinder($matrix, $reserved, $size - 7, 0);
        $this->drawFinder($matrix, $reserved, 0, $size - 7);

        for ($i = 8; $i < $size - 8; $i++) {
            $value = $i % 2 === 0;
            $matrix[6][$i] = $value;
            $reserved[6][$i] = true;
            $matrix[$i][6] = $value;
            $reserved[$i][6] = true;
        }

        $last = count($alignCoords) - 1;
        for ($i = 0; $i <= $last; $i++) {
            for ($j = 0; $j <= $last; $j++) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $last) || ($i === $last && $j === 0)) {
                    continue;
                }
                $this->drawAlignment($matrix, $reserved, $alignCoords[$i], $alignCoords[$j]);
            }
        }

        $matrix[4 * $version + 9][8] = true;
        $reserved[4 * $version + 9][8] = true;

        $this->reserveFormat($reserved, $size);
        if ($version >= 7) {
            $this->drawVersion($matrix, $reserved, $version, $size);
        }

        $this->placeBits($matrix, $reserved, $bits, $size);
        $this->drawFormat($matrix, $size);

        $quiet = 4;
        $total = $size + 2 * $quiet;
        $path = '';

        for ($row = 0; $row < $size; $row++) {
            for ($col = 0; $col < $size; $col++) {
                if ($matrix[$row][$col] === true) {
                    $x = $col + $quiet;
                    $y = $row + $quiet;
                    $path .= 'M'.$x.' '.$y.'h1v1h-1z';
                }
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$total.' '.$total.'" width="'.$pixelSize.'" height="'.$pixelSize.'" shape-rendering="crispEdges" role="img" aria-label="QR Code">'
            .'<rect width="'.$total.'" height="'.$total.'" fill="#ffffff"/>'
            .'<path d="'.$path.'" fill="#000000"/>'
            .'</svg>';
    }

    private function chooseVersion(int $byteLength): int
    {
        foreach (self::VERSIONS as $version => $spec) {
            $dataCodewords = $spec[1] * $spec[2] + $spec[3] * $spec[4];
            $countBits = $version >= 10 ? 16 : 8;
            $capacity = intdiv($dataCodewords * 8 - 4 - $countBits, 8);

            if ($byteLength <= $capacity) {
                return $version;
            }
        }

        return 10;
    }

    private function encodeBytes(string $text, int $version, int $capacity): array
    {
        $maxBytes = intdiv($capacity * 8 - 4 - ($version >= 10 ? 16 : 8), 8);
        $bytes = array_values(unpack('C*', substr($text, 0, $maxBytes)));

        $bits = '0100';
        $bits .= str_pad(decbin(count($bytes)), $version >= 10 ? 16 : 8, '0', STR_PAD_LEFT);
        foreach ($bytes as $byte) {
            $bits .= str_pad(decbin($byte), 8, '0', STR_PAD_LEFT);
        }

        $totalBits = $capacity * 8;
        $bits .= str_repeat('0', min(4, $totalBits - strlen($bits)));
        $bits .= str_repeat('0', (8 - strlen($bits) % 8) % 8);

        $pad = true;
        $codewords = [];
        foreach (str_split($bits, 8) as $chunk) {
            $codewords[] = bindec($chunk);
        }
        while (count($codewords) < $capacity) {
            $codewords[] = $pad ? 0xEC : 0x11;
            $pad = ! $pad;
        }

        return $codewords;
    }

    private function initGalois(): void
    {
        $this->exp = [];
        $this->log = [];
        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            $this->exp[$i] = $x;
            $this->log[$x] = $i;
            $x <<= 1;
            if ($x & 0x100) {
                $x ^= 0x11D;
            }
        }
    }

    private function gfMul(int $a, int $b): int
    {
        if ($a === 0 || $b === 0) {
            return 0;
        }

        return $this->exp[($this->log[$a] + $this->log[$b]) % 255];
    }

    private function generator(int $degree): array
    {
        $poly = [1];
        for ($i = 0; $i < $degree; $i++) {
            $next = array_fill(0, count($poly) + 1, 0);
            foreach ($poly as $index => $coeff) {
                $next[$index] ^= $coeff;
                $next[$index + 1] ^= $this->gfMul($coeff, $this->exp[$i]);
            }
            $poly = $next;
        }

        return $poly;
    }

    private function reedSolomon(array $data, int $degree): array
    {
        $remainder = array_fill(0, $degree, 0);
        $generator = $this->generator($degree);

        foreach ($data as $byte) {
            $factor = $byte ^ $remainder[0];
            array_shift($remainder);
            $remainder[] = 0;
            for ($i = 0; $i < $degree; $i++) {
                $remainder[$i] ^= $this->gfMul($generator[$i + 1], $factor);
            }
        }

        return $remainder;
    }

    private function interleave(array $blocks): array
    {
        $out = [];
        $maxData = max(array_map(fn ($b) => count($b['data']), $blocks));
        $maxEc = max(array_map(fn ($b) => count($b['ec']), $blocks));

        for ($i = 0; $i < $maxData; $i++) {
            foreach ($blocks as $block) {
                if (isset($block['data'][$i])) {
                    $out[] = $block['data'][$i];
                }
            }
        }

        for ($i = 0; $i < $maxEc; $i++) {
            foreach ($blocks as $block) {
                $out[] = $block['ec'][$i];
            }
        }

        return $out;
    }

    private function drawFinder(array &$matrix, array &$reserved, int $top, int $left): void
    {
        for ($r = -1; $r <= 7; $r++) {
            for ($c = -1; $c <= 7; $c++) {
                $row = $top + $r;
                $col = $left + $c;
                if ($row < 0 || $col < 0 || $row >= count($matrix) || $col >= count($matrix)) {
                    continue;
                }
                $dark = ($r >= 0 && $r <= 6 && $c >= 0 && $c <= 6)
                    && ($r === 0 || $r === 6 || $c === 0 || $c === 6 || ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4));
                $matrix[$row][$col] = $dark;
                $reserved[$row][$col] = true;
            }
        }
    }

    private function drawAlignment(array &$matrix, array &$reserved, int $centerRow, int $centerCol): void
    {
        for ($r = -2; $r <= 2; $r++) {
            for ($c = -2; $c <= 2; $c++) {
                $row = $centerRow + $r;
                $col = $centerCol + $c;
                $matrix[$row][$col] = max(abs($r), abs($c)) !== 1;
                $reserved[$row][$col] = true;
            }
        }
    }

    private function reserveFormat(array &$reserved, int $size): void
    {
        for ($i = 0; $i < 9; $i++) {
            $reserved[8][$i] = true;
            $reserved[$i][8] = true;
        }
        for ($i = 0; $i < 8; $i++) {
            $reserved[8][$size - 1 - $i] = true;
            $reserved[$size - 1 - $i][8] = true;
        }
    }

    private function drawVersion(array &$matrix, array &$reserved, int $version, int $size): void
    {
        $remainder = $version;
        for ($i = 0; $i < 12; $i++) {
            $remainder = ($remainder << 1) ^ ((($remainder >> 11) & 1) * 0x1F25);
        }
        $bits = ($version << 12) | $remainder;

        for ($i = 0; $i < 18; $i++) {
            $bit = (bool) (($bits >> $i) & 1);
            $a = $size - 11 + ($i % 3);
            $b = intdiv($i, 3);
            $matrix[$b][$a] = $bit;
            $matrix[$a][$b] = $bit;
            $reserved[$b][$a] = true;
            $reserved[$a][$b] = true;
        }
    }

    private function placeBits(array &$matrix, array &$reserved, string $bits, int $size): void
    {
        $index = 0;
        $length = strlen($bits);

        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            $upward = intdiv($size - 1 - $right, 2) % 2 === 0;
            for ($step = 0; $step < $size; $step++) {
                $row = $upward ? $size - 1 - $step : $step;
                for ($delta = 0; $delta < 2; $delta++) {
                    $col = $right - $delta;
                    if ($reserved[$row][$col]) {
                        continue;
                    }
                    $bit = $index < $length && $bits[$index] === '1';
                    $mask = self::MASK_PATTERN === 0
                        ? (($row + $col) % 2 === 0)
                        : false;
                    $matrix[$row][$col] = $bit xor $mask;
                    $index++;
                }
            }
        }
    }

    private function drawFormat(array &$matrix, int $size): void
    {
        $data = (self::EC_LEVEL_M_BITS << 3) | self::MASK_PATTERN;
        $remainder = $data;
        for ($i = 0; $i < 10; $i++) {
            $remainder = ($remainder << 1) ^ ((($remainder >> 9) & 1) * 0x537);
        }
        $bits = (($data << 10) | $remainder) ^ 0x5412;

        for ($i = 0; $i <= 5; $i++) {
            $matrix[8][$i] = (bool) (($bits >> $i) & 1);
        }
        $matrix[8][7] = (bool) (($bits >> 6) & 1);
        $matrix[8][8] = (bool) (($bits >> 7) & 1);
        $matrix[7][8] = (bool) (($bits >> 8) & 1);
        for ($i = 9; $i < 15; $i++) {
            $matrix[14 - $i][8] = (bool) (($bits >> $i) & 1);
        }

        for ($i = 0; $i < 8; $i++) {
            $matrix[$size - 1 - $i][8] = (bool) (($bits >> $i) & 1);
        }
        for ($i = 8; $i < 15; $i++) {
            $matrix[8][$size - 15 + $i] = (bool) (($bits >> $i) & 1);
        }
    }
}
