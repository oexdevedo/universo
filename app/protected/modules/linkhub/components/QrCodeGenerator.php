<?php

namespace humhub\modules\linkhub\components;

use RuntimeException;

/**
 * Self-contained ISO/IEC 18004 QR Code encoder (Byte mode, Error Correction Level M, Versions 1..10).
 *
 * Zero external dependencies — generates scannable vector SVG and PNG (via GD)
 * completely offline for any URL up to 213 UTF-8 bytes.
 */
class QrCodeGenerator
{
    /**
     * Version parameters for Error Correction Level M (ISO/IEC 18004 Table 9):
     * version => [dataCapacityBytes, ecCodewordsPerBlock, group1Blocks, group1DataCW, group2Blocks, group2DataCW]
     */
    private const VERSION_SPEC_M = [
        1  => [14,  10, 1, 16, 0,  0],
        2  => [26,  16, 1, 28, 0,  0],
        3  => [42,  26, 1, 44, 0,  0],
        4  => [62,  18, 2, 32, 0,  0],
        5  => [84,  24, 2, 43, 0,  0],
        6  => [106, 16, 4, 27, 0,  0],
        7  => [122, 18, 4, 31, 0,  0],
        8  => [152, 22, 2, 38, 2, 39],
        9  => [180, 22, 3, 36, 2, 37],
        10 => [213, 26, 4, 43, 1, 44],
    ];

    /** Alignment pattern center coordinates per version (ISO/IEC 18004 Annex E). */
    private const ALIGNMENT_POSITIONS = [
        1  => [],
        2  => [6, 18],
        3  => [6, 22],
        4  => [6, 26],
        5  => [6, 30],
        6  => [6, 34],
        7  => [6, 22, 38],
        8  => [6, 24, 42],
        9  => [6, 26, 46],
        10 => [6, 28, 50],
    ];

    /** 15-bit Format Information strings for EC Level M (00) + Masks 0..7 (ISO/IEC 18004 Annex C). */
    private const FORMAT_BITS_M = [
        0 => 0x5412,
        1 => 0x5125,
        2 => 0x5E7C,
        3 => 0x5B4B,
        4 => 0x45F9,
        5 => 0x40CE,
        6 => 0x4F97,
        7 => 0x4AA0,
    ];

    /** 18-bit Version Information strings for Versions 7..10 (ISO/IEC 18004 Annex D). */
    private const VERSION_BITS = [
        7  => 0x07C94,
        8  => 0x085BC,
        9  => 0x09A99,
        10 => 0x0A4D3,
    ];

    /**
     * Encodes $text into a 2D boolean QR matrix (true = dark module).
     *
     * @return array<int, array<int, bool>>
     */
    public static function encodeMatrix(string $text): array
    {
        $bytes = array_values(unpack('C*', $text) ?: []);
        $len = count($bytes);

        $version = null;
        foreach (self::VERSION_SPEC_M as $v => $spec) {
            if ($len <= $spec[0]) {
                $version = $v;
                break;
            }
        }

        if ($version === null) {
            throw new RuntimeException('Texto/URL muito longo para QR Code (máximo 213 bytes).');
        }

        [$cap, $ecPerBlock, $g1Blocks, $g1Data, $g2Blocks, $g2Data] = self::VERSION_SPEC_M[$version];
        $totalDataCw = $g1Blocks * $g1Data + $g2Blocks * $g2Data;

        // 1. Build bit stream: Byte mode indicator (0100) + character count (8 bits for V1-9, 16 bits for V10) + data
        $bits = [];
        self::pushBits($bits, 0b0100, 4);
        self::pushBits($bits, $len, $version >= 10 ? 16 : 8);
        foreach ($bytes as $b) {
            self::pushBits($bits, $b, 8);
        }

        // Terminator (up to 4 zero bits)
        $maxBits = $totalDataCw * 8;
        $termLen = min(4, $maxBits - count($bits));
        self::pushBits($bits, 0, $termLen);

        // Pad to byte boundary
        while ((count($bits) % 8) !== 0) {
            $bits[] = 0;
        }

        // Convert to codewords and pad with 0xEC, 0x11
        $dataCodewords = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $val = 0;
            for ($j = 0; $j < 8; $j++) {
                $val = ($val << 1) | $bits[$i + $j];
            }
            $dataCodewords[] = $val;
        }
        $padBytes = [0xEC, 0x11];
        $padIdx = 0;
        while (count($dataCodewords) < $totalDataCw) {
            $dataCodewords[] = $padBytes[$padIdx % 2];
            $padIdx++;
        }

        // 2. Split into RS blocks and compute Reed-Solomon EC codewords
        $dataBlocks = [];
        $ecBlocks = [];
        $offset = 0;
        for ($i = 0; $i < $g1Blocks; $i++) {
            $block = array_slice($dataCodewords, $offset, $g1Data);
            $offset += $g1Data;
            $dataBlocks[] = $block;
            $ecBlocks[] = self::rsCompute($block, $ecPerBlock);
        }
        for ($i = 0; $i < $g2Blocks; $i++) {
            $block = array_slice($dataCodewords, $offset, $g2Data);
            $offset += $g2Data;
            $dataBlocks[] = $block;
            $ecBlocks[] = self::rsCompute($block, $ecPerBlock);
        }

        // 3. Interleave data codewords, then EC codewords
        $finalCodewords = [];
        $maxDataLen = max($g1Data, $g2Data);
        for ($i = 0; $i < $maxDataLen; $i++) {
            foreach ($dataBlocks as $block) {
                if (isset($block[$i])) {
                    $finalCodewords[] = $block[$i];
                }
            }
        }
        for ($i = 0; $i < $ecPerBlock; $i++) {
            foreach ($ecBlocks as $ec) {
                $finalCodewords[] = $ec[$i];
            }
        }

        // 4. Construct base matrix with function patterns
        $size = $version * 4 + 17;
        $modules = array_fill(0, $size, array_fill(0, $size, false));
        $isFunction = array_fill(0, $size, array_fill(0, $size, false));

        self::drawFinder($modules, $isFunction, 0, 0);
        self::drawFinder($modules, $isFunction, $size - 7, 0);
        self::drawFinder($modules, $isFunction, 0, $size - 7);

        // Timing patterns
        for ($i = 8; $i < $size - 8; $i++) {
            $dark = ($i % 2) === 0;
            $modules[6][$i] = $dark;
            $isFunction[6][$i] = true;
            $modules[$i][6] = $dark;
            $isFunction[$i][6] = true;
        }

        // Alignment patterns
        $align = self::ALIGNMENT_POSITIONS[$version];
        $alignCount = count($align);
        for ($i = 0; $i < $alignCount; $i++) {
            for ($j = 0; $j < $alignCount; $j++) {
                // Skip corners overlapping finder patterns
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $alignCount - 1) || ($i === $alignCount - 1 && $j === 0)) {
                    continue;
                }
                self::drawAlignment($modules, $isFunction, $align[$i], $align[$j]);
            }
        }

        // Reserve format info & dark module
        self::reserveFormatAndVersion($modules, $isFunction, $version, $size);

        // 5. Place data bits in zigzag order
        $allBits = [];
        foreach ($finalCodewords as $cw) {
            self::pushBits($allBits, $cw, 8);
        }
        $bitIdx = 0;
        $totalBits = count($allBits);
        $upward = true;
        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($vert = 0; $vert < $size; $vert++) {
                $y = $upward ? ($size - 1 - $vert) : $vert;
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    if (!$isFunction[$y][$x]) {
                        $modules[$y][$x] = ($bitIdx < $totalBits) ? ($allBits[$bitIdx] === 1) : false;
                        $bitIdx++;
                    }
                }
            }
            $upward = !$upward;
        }

        // 6. Choose optimal mask 0..7 minimizing penalty score
        $bestMask = 0;
        $bestPenalty = PHP_INT_MAX;
        $bestMatrix = $modules;

        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = self::applyMask($modules, $isFunction, $mask, $size);
            self::drawFormatBits($candidate, $mask, $size);
            if ($version >= 7) {
                self::drawVersionBits($candidate, $version, $size);
            }
            $penalty = self::evaluatePenalty($candidate, $size);
            if ($penalty < $bestPenalty) {
                $bestPenalty = $penalty;
                $bestMask = $mask;
                $bestMatrix = $candidate;
            }
        }

        return $bestMatrix;
    }

    /**
     * Renders an inline/downloadable crisp SVG QR Code.
     */
    public static function renderSvg(string $text, string $fgHex = '#05001a', string $bgHex = '#ffffff', int $pixelSize = 320, string $caption = ''): string
    {
        $matrix = self::encodeMatrix($text);
        $count = count($matrix);
        $quiet = 4;
        $total = $count + $quiet * 2;

        $fg = self::sanitizeHex($fgHex, '#05001a');
        $bg = self::sanitizeHex($bgHex, '#ffffff');
        $pixelSize = max(120, min(2048, $pixelSize));
        $caption = trim($caption);

        $path = '';
        for ($y = 0; $y < $count; $y++) {
            for ($x = 0; $x < $count; $x++) {
                if ($matrix[$y][$x]) {
                    $mx = $x + $quiet;
                    $my = $y + $quiet;
                    $path .= "M{$mx} {$my}h1v1h-1z";
                }
            }
        }

        if ($caption === '') {
            return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $total . ' ' . $total . '" width="' . $pixelSize . '" height="' . $pixelSize . '" shape-rendering="crispEdges">'
                . '<rect width="100%" height="100%" fill="' . $bg . '"/>'
                . '<path d="' . $path . '" fill="' . $fg . '"/>'
                . '</svg>';
        }

        $safeCaption = htmlspecialchars(mb_substr($caption, 0, 60), ENT_QUOTES | ENT_XML1, 'UTF-8');
        $extraUnits = 5;
        $viewH = $total + $extraUnits;
        $imgH = (int)round($pixelSize * ($viewH / $total));
        $textY = $total + 2.2;

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $total . ' ' . $viewH . '" width="' . $pixelSize . '" height="' . $imgH . '">'
            . '<rect width="100%" height="100%" fill="' . $bg . '"/>'
            . '<path d="' . $path . '" fill="' . $fg . '" shape-rendering="crispEdges"/>'
            . '<text x="' . ($total / 2) . '" y="' . $textY . '" text-anchor="middle" fill="' . $fg . '" font-family="Inter, system-ui, sans-serif" font-size="2.3" font-weight="700">'
            . $safeCaption
            . '</text>'
            . '</svg>';
    }

    /**
     * Renders a crisp PNG QR Code using PHP GD.
     */
    public static function renderPng(string $text, string $fgHex = '#05001a', string $bgHex = '#ffffff', int $pixelSize = 720): string
    {
        if (!function_exists('imagecreatetruecolor')) {
            throw new RuntimeException('Extensão GD não disponível para exportar PNG.');
        }

        $matrix = self::encodeMatrix($text);
        $count = count($matrix);
        $quiet = 4;
        $total = $count + $quiet * 2;
        $pixelSize = max(180, min(2048, $pixelSize));
        $scale = max(2, (int)floor($pixelSize / $total));
        $imgDim = $total * $scale;

        $im = imagecreatetruecolor($imgDim, $imgDim);
        [$fr, $fg, $fb] = self::hexToRgb(self::sanitizeHex($fgHex, '#05001a'));
        [$br, $bg, $bb] = self::hexToRgb(self::sanitizeHex($bgHex, '#ffffff'));

        $bgColor = imagecolorallocate($im, $br, $bg, $bb);
        $fgColor = imagecolorallocate($im, $fr, $fg, $fb);
        imagefilledrectangle($im, 0, 0, $imgDim - 1, $imgDim - 1, $bgColor);

        for ($y = 0; $y < $count; $y++) {
            for ($x = 0; $x < $count; $x++) {
                if ($matrix[$y][$x]) {
                    $x1 = ($x + $quiet) * $scale;
                    $y1 = ($y + $quiet) * $scale;
                    imagefilledrectangle($im, $x1, $y1, $x1 + $scale - 1, $y1 + $scale - 1, $fgColor);
                }
            }
        }

        ob_start();
        imagepng($im, null, 6);
        $png = (string)ob_get_clean();
        imagedestroy($im);

        return $png;
    }

    public static function sanitizeHex(string $hex, string $fallback): string
    {
        $hex = ltrim(trim($hex), '#');
        if (preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
            return '#' . strtolower($hex);
        }
        return $fallback;
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private static function hexToRgb(string $hex): array
    {
        $h = ltrim($hex, '#');
        return [
            hexdec(substr($h, 0, 2)),
            hexdec(substr($h, 2, 2)),
            hexdec(substr($h, 4, 2)),
        ];
    }

    /**
     * @param int[] $bits
     */
    private static function pushBits(array &$bits, int $value, int $count): void
    {
        for ($i = $count - 1; $i >= 0; $i--) {
            $bits[] = ($value >> $i) & 1;
        }
    }

    /**
     * Computes Reed-Solomon error correction bytes over GF(256) with primitive poly 0x11d.
     *
     * @param int[] $data
     * @return int[]
     */
    private static function rsCompute(array $data, int $degree): array
    {
        $gen = [1];
        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            $next = array_fill(0, count($gen) + 1, 0);
            for ($j = 0; $j < count($gen); $j++) {
                $next[$j] ^= $gen[$j];
                $next[$j + 1] ^= self::gfMul($gen[$j], $root);
            }
            $gen = $next;
            $root = self::gfMul($root, 2);
        }

        $rem = array_fill(0, $degree, 0);
        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($rem);
            $rem[] = 0;
            for ($i = 0; $i < $degree; $i++) {
                $rem[$i] ^= self::gfMul($gen[$i + 1], $factor);
            }
        }

        return $rem;
    }

    private static function gfMul(int $a, int $b): int
    {
        $res = 0;
        for ($i = 0; $i < 8; $i++) {
            if (($b & 1) !== 0) {
                $res ^= $a;
            }
            $hi = ($a & 0x80) !== 0;
            $a = ($a << 1) & 0xFF;
            if ($hi) {
                $a ^= 0x1D;
            }
            $b >>= 1;
        }
        return $res;
    }

    private static function drawFinder(array &$modules, array &$isFunction, int $x0, int $y0): void
    {
        $size = count($modules);
        for ($dy = -1; $dy <= 7; $dy++) {
            for ($dx = -1; $dx <= 7; $dx++) {
                $x = $x0 + $dx;
                $y = $y0 + $dy;
                if ($x < 0 || $y < 0 || $x >= $size || $y >= $size) {
                    continue;
                }
                $dist = max(abs($dx - 3), abs($dy - 3));
                $modules[$y][$x] = ($dist !== 2 && $dist !== 4);
                $isFunction[$y][$x] = true;
            }
        }
    }

    private static function drawAlignment(array &$modules, array &$isFunction, int $cx, int $cy): void
    {
        for ($dy = -2; $dy <= 2; $dy++) {
            for ($dx = -2; $dx <= 2; $dx++) {
                $dist = max(abs($dx), abs($dy));
                $modules[$cy + $dy][$cx + $dx] = ($dist !== 1);
                $isFunction[$cy + $dy][$cx + $dx] = true;
            }
        }
    }

    private static function reserveFormatAndVersion(array &$modules, array &$isFunction, int $version, int $size): void
    {
        for ($i = 0; $i <= 8; $i++) {
            $isFunction[8][$i] = true;
            $isFunction[$i][8] = true;
        }
        for ($i = 0; $i < 8; $i++) {
            $isFunction[8][$size - 1 - $i] = true;
            $isFunction[$size - 1 - $i][8] = true;
        }
        // Always-dark module at (8, 4*V + 9)
        $modules[$size - 8][8] = true;
        $isFunction[$size - 8][8] = true;

        if ($version >= 7) {
            for ($i = 0; $i < 6; $i++) {
                for ($j = 0; $j < 3; $j++) {
                    $isFunction[$i][$size - 11 + $j] = true;
                    $isFunction[$size - 11 + $j][$i] = true;
                }
            }
        }
    }

    private static function applyMask(array $modules, array $isFunction, int $mask, int $size): array
    {
        $out = $modules;
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($isFunction[$y][$x]) {
                    continue;
                }
                $invert = match ($mask) {
                    0 => (($x + $y) % 2) === 0,
                    1 => ($y % 2) === 0,
                    2 => ($x % 3) === 0,
                    3 => (($x + $y) % 3) === 0,
                    4 => ((intdiv($y, 2) + intdiv($x, 3)) % 2) === 0,
                    5 => ((($x * $y) % 2) + (($x * $y) % 3)) === 0,
                    6 => (((($x * $y) % 2) + (($x * $y) % 3)) % 2) === 0,
                    default => (((($x + $y) % 2) + (($x * $y) % 3)) % 2) === 0,
                };
                if ($invert) {
                    $out[$y][$x] = !$out[$y][$x];
                }
            }
        }
        return $out;
    }

    private static function drawFormatBits(array &$modules, int $mask, int $size): void
    {
        $bits = self::FORMAT_BITS_M[$mask];

        // Copy 1: around top-left finder
        for ($i = 0; $i <= 5; $i++) {
            $modules[8][$i] = (($bits >> (14 - $i)) & 1) === 1;
        }
        $modules[8][7] = (($bits >> 8) & 1) === 1;
        $modules[8][8] = (($bits >> 7) & 1) === 1;
        $modules[7][8] = (($bits >> 6) & 1) === 1;
        for ($i = 9; $i < 15; $i++) {
            $modules[14 - $i][8] = (($bits >> (14 - $i)) & 1) === 1;
        }

        // Copy 2: bottom-left vertical & top-right horizontal
        for ($i = 0; $i < 7; $i++) {
            $modules[$size - 1 - $i][8] = (($bits >> (14 - $i)) & 1) === 1;
        }
        for ($i = 7; $i < 15; $i++) {
            $modules[8][$size - 15 + $i] = (($bits >> (14 - $i)) & 1) === 1;
        }
    }

    private static function drawVersionBits(array &$modules, int $version, int $size): void
    {
        if (!isset(self::VERSION_BITS[$version])) {
            return;
        }
        $bits = self::VERSION_BITS[$version];
        for ($i = 0; $i < 18; $i++) {
            $bit = (($bits >> $i) & 1) === 1;
            $a = intdiv($i, 3);
            $b = ($i % 3) + $size - 11;
            $modules[$a][$b] = $bit;
            $modules[$b][$a] = $bit;
        }
    }

    private static function evaluatePenalty(array $m, int $size): int
    {
        $penalty = 0;

        // Rule 1: 5+ consecutive same-color modules in rows/cols
        for ($y = 0; $y < $size; $y++) {
            $runColor = $m[$y][0];
            $runLen = 1;
            for ($x = 1; $x < $size; $x++) {
                if ($m[$y][$x] === $runColor) {
                    $runLen++;
                    if ($runLen === 5) {
                        $penalty += 3;
                    } elseif ($runLen > 5) {
                        $penalty += 1;
                    }
                } else {
                    $runColor = $m[$y][$x];
                    $runLen = 1;
                }
            }
        }
        for ($x = 0; $x < $size; $x++) {
            $runColor = $m[0][$x];
            $runLen = 1;
            for ($y = 1; $y < $size; $y++) {
                if ($m[$y][$x] === $runColor) {
                    $runLen++;
                    if ($runLen === 5) {
                        $penalty += 3;
                    } elseif ($runLen > 5) {
                        $penalty += 1;
                    }
                } else {
                    $runColor = $m[$y][$x];
                    $runLen = 1;
                }
            }
        }

        // Rule 2: 2x2 blocks of same color
        for ($y = 0; $y < $size - 1; $y++) {
            for ($x = 0; $x < $size - 1; $x++) {
                $c = $m[$y][$x];
                if ($c === $m[$y][$x + 1] && $c === $m[$y + 1][$x] && $c === $m[$y + 1][$x + 1]) {
                    $penalty += 3;
                }
            }
        }

        // Rule 4: Balance of dark modules
        $dark = 0;
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($m[$y][$x]) {
                    $dark++;
                }
            }
        }
        $total = $size * $size;
        $k = intdiv(abs($dark * 20 - $total * 10) + $total - 1, $total) - 1;
        $penalty += max(0, $k) * 10;

        return $penalty;
    }
}
