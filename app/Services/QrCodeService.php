<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Pure PHP offline QR Code and SVG generator.
 * Implements ISO/IEC 18004 QR Code Model 2 with zero external dependencies.
 */
class QrCodeService
{
    /**
     * GF(256) tables with primitive polynomial 0x11D (285).
     *
     * @var array<int, int>
     */
    private static array $exp = [];
    private static array $log = [];
    private static bool $gfInitialized = false;

    /**
     * Initialize Galois Field (256) tables.
     */
    private static function initGF(): void
    {
        if (self::$gfInitialized) {
            return;
        }

        self::$exp = array_fill(0, 512, 0);
        self::$log = array_fill(0, 256, 0);

        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            self::$exp[$i] = $x;
            self::$log[$x] = $i;
            $x <<= 1;
            if ($x & 0x100) {
                $x ^= 0x11D;
            }
        }
        for ($i = 255; $i < 512; $i++) {
            self::$exp[$i] = self::$exp[$i - 255];
        }

        self::$gfInitialized = true;
    }

    /**
     * Multiply two numbers in GF(256).
     */
    private static function gfMul(int $x, int $y): int
    {
        if ($x === 0 || $y === 0) {
            return 0;
        }
        return self::$exp[self::$log[$x] + self::$log[$y]];
    }

    /**
     * Generate Reed-Solomon error correction generator polynomial coefficients.
     *
     * @return array<int, int>
     */
    private static function rsGeneratorPoly(int $ecCount): array
    {
        $poly = [1];
        for ($i = 0; $i < $ecCount; $i++) {
            $next = [1, self::$exp[$i]];
            $product = array_fill(0, count($poly) + 1, 0);
            for ($j = 0; $j < count($poly); $j++) {
                for ($k = 0; $k < count($next); $k++) {
                    $product[$j + $k] ^= self::gfMul($poly[$j], $next[$k]);
                }
            }
            $poly = $product;
        }
        return $poly;
    }

    /**
     * Calculate Reed-Solomon error correction codewords for a block.
     *
     * @param array<int, int> $data
     * @param int $ecCount
     * @return array<int, int>
     */
    private static function rsCalculate(array $data, int $ecCount): array
    {
        $gen = self::rsGeneratorPoly($ecCount);
        $remainder = array_fill(0, $ecCount, 0);

        foreach ($data as $byte) {
            $factor = $byte ^ $remainder[0];
            array_shift($remainder);
            $remainder[] = 0;
            for ($j = 0; $j < $ecCount; $j++) {
                $remainder[$j] ^= self::gfMul($gen[$j + 1], $factor);
            }
        }

        return $remainder;
    }

    /**
     * QR Code Version configurations (versions 1 through 6).
     * Format: [version => [size, total_cw, data_cw_L, ec_cw_L, blocks_L, data_cw_M, ec_cw_M, blocks_M, [align_coords]]]
     */
    private static function getVersionSpecs(int $version): array
    {
        $specs = [
            1 => ['size' => 21, 'total' => 26, 'L' => ['data' => 19, 'ec' => 7, 'blocks' => 1], 'M' => ['data' => 16, 'ec' => 10, 'blocks' => 1], 'align' => []],
            2 => ['size' => 25, 'total' => 44, 'L' => ['data' => 34, 'ec' => 10, 'blocks' => 1], 'M' => ['data' => 28, 'ec' => 16, 'blocks' => 1], 'align' => [6, 18]],
            3 => ['size' => 29, 'total' => 70, 'L' => ['data' => 55, 'ec' => 15, 'blocks' => 1], 'M' => ['data' => 44, 'ec' => 26, 'blocks' => 1], 'align' => [6, 22]],
            4 => ['size' => 33, 'total' => 100, 'L' => ['data' => 80, 'ec' => 20, 'blocks' => 1], 'M' => ['data' => 64, 'ec' => 18, 'blocks' => 2], 'align' => [6, 26]],
            5 => ['size' => 37, 'total' => 134, 'L' => ['data' => 108, 'ec' => 26, 'blocks' => 1], 'M' => ['data' => 86, 'ec' => 24, 'blocks' => 2], 'align' => [6, 30]],
            6 => ['size' => 41, 'total' => 172, 'L' => ['data' => 136, 'ec' => 18, 'blocks' => 2], 'M' => ['data' => 108, 'ec' => 16, 'blocks' => 4], 'align' => [6, 34]],
        ];

        return $specs[$version] ?? $specs[3];
    }

    /**
     * Determine minimum QR version needed for given data length.
     */
    private static function selectVersion(int $dataLen, string $level = 'M'): int
    {
        for ($v = 1; $v <= 6; $v++) {
            $spec = self::getVersionSpecs($v);
            // 4 bits mode + 8 bits char count = 12 bits -> 2 bytes overhead
            $maxData = $spec[$level]['data'] - 2;
            if ($dataLen <= $maxData) {
                return $v;
            }
        }
        return 6;
    }

    /**
     * Encode text into binary bit stream using 8-bit byte mode.
     *
     * @return array<int, int> Array of 8-bit codewords
     */
    private static function encodeData(string $text, int $targetCount): array
    {
        $bits = '';

        // Mode indicator: 0100 for 8-bit Byte Mode
        $bits .= '0100';

        // Character count indicator: 8 bits for versions 1-9
        $len = strlen($text);
        $bits .= str_pad(decbin($len), 8, '0', STR_PAD_LEFT);

        // Data bytes
        for ($i = 0; $i < $len; $i++) {
            $bits .= str_pad(decbin(ord($text[$i])), 8, '0', STR_PAD_LEFT);
        }

        // Terminator: up to 4 zeros
        $bitsNeeded = $targetCount * 8;
        $termLen = min(4, $bitsNeeded - strlen($bits));
        if ($termLen > 0) {
            $bits .= str_repeat('0', $termLen);
        }

        // Padding to byte boundary
        while (strlen($bits) % 8 !== 0 && strlen($bits) < $bitsNeeded) {
            $bits .= '0';
        }

        // Convert bitstream to bytes
        $bytes = [];
        for ($i = 0; $i < strlen($bits); $i += 8) {
            $bytes[] = (int) bindec(substr($bits, $i, 8));
        }

        // Pad bytes (0xEC, 0x11) until target capacity is reached
        $padBytes = [0xEC, 0x11];
        $padIndex = 0;
        while (count($bytes) < $targetCount) {
            $bytes[] = $padBytes[$padIndex % 2];
            $padIndex++;
        }

        return $bytes;
    }

    /**
     * Build the 2D QR matrix for given text and level.
     *
     * @return array{matrix: array<int, array<int, int>>, size: int}
     */
    public static function createMatrix(string $text, string $level = 'M'): array
    {
        self::initGF();

        $version = self::selectVersion(strlen($text), $level);
        $spec = self::getVersionSpecs($version);
        $size = $spec['size'];
        $ecConfig = $spec[$level];

        $totalDataCw = $ecConfig['data'];
        $ecCwPerBlock = $ecConfig['ec'];
        $blockCount = $ecConfig['blocks'];

        // Encode data
        $dataCw = self::encodeData($text, $totalDataCw);

        // Partition data into blocks and compute EC
        $dataBlocks = [];
        $ecBlocks = [];
        $baseBlockSize = intdiv($totalDataCw, $blockCount);
        $remainder = $totalDataCw % $blockCount;

        $offset = 0;
        for ($b = 0; $b < $blockCount; $b++) {
            $blockSize = $baseBlockSize + ($b >= ($blockCount - $remainder) ? 1 : 0);
            $blockData = array_slice($dataCw, $offset, $blockSize);
            $offset += $blockSize;

            $dataBlocks[] = $blockData;
            $ecBlocks[] = self::rsCalculate($blockData, $ecCwPerBlock);
        }

        // Interleave data codewords
        $finalCodewords = [];
        $maxBlockData = max(array_map('count', $dataBlocks));
        for ($i = 0; $i < $maxBlockData; $i++) {
            for ($b = 0; $b < $blockCount; $b++) {
                if ($i < count($dataBlocks[$b])) {
                    $finalCodewords[] = $dataBlocks[$b][$i];
                }
            }
        }

        // Interleave EC codewords
        for ($i = 0; $i < $ecCwPerBlock; $i++) {
            for ($b = 0; $b < $blockCount; $b++) {
                $finalCodewords[] = $ecBlocks[$b][$i];
            }
        }

        // Convert codewords to binary bit array
        $allBits = [];
        foreach ($finalCodewords as $cw) {
            for ($bit = 7; $bit >= 0; $bit--) {
                $allBits[] = ($cw >> $bit) & 1;
            }
        }

        // Initialize matrix: -1 = unassigned, 0 = white, 1 = dark
        $matrix = array_fill(0, $size, array_fill(0, $size, -1));
        $isFunction = array_fill(0, $size, array_fill(0, $size, false));

        // Place Finder Patterns & Separators
        self::placeFinder($matrix, $isFunction, 0, 0, $size);
        self::placeFinder($matrix, $isFunction, $size - 7, 0, $size);
        self::placeFinder($matrix, $isFunction, 0, $size - 7, $size);

        // Place Alignment Patterns
        $alignCoords = $spec['align'];
        if (! empty($alignCoords)) {
            foreach ($alignCoords as $r) {
                foreach ($alignCoords as $c) {
                    // Skip if overlaps with any of the 3 finder pattern zones (including separators)
                    if (($r < 9 && $c < 9) || ($r < 9 && $c >= $size - 9) || ($r >= $size - 9 && $c < 9)) {
                        continue;
                    }
                    if ($matrix[$r][$c] === -1) {
                        self::placeAlignment($matrix, $isFunction, $r, $c);
                    }
                }
            }
        }

        // Place Timing Patterns
        for ($i = 8; $i < $size - 8; $i++) {
            $val = ($i % 2 === 0) ? 1 : 0;
            if (! $isFunction[6][$i]) {
                $matrix[6][$i] = $val;
                $isFunction[6][$i] = true;
            }
            if (! $isFunction[$i][6]) {
                $matrix[$i][6] = $val;
                $isFunction[$i][6] = true;
            }
        }

        // Dark Module at (4 * version + 9, 8)
        $matrix[4 * $version + 9][8] = 1;
        $isFunction[4 * $version + 9][8] = true;

        // Reserve Format Information areas
        for ($i = 0; $i < 9; $i++) {
            $isFunction[8][$i] = true;
            $isFunction[$i][8] = true;
        }
        for ($i = $size - 8; $i < $size; $i++) {
            $isFunction[8][$i] = true;
            $isFunction[$i][8] = true;
        }

        // Try masks and select the best mask pattern (0 to 7)
        $bestMask = 0;
        $bestPenalty = PHP_INT_MAX;
        $bestMatrix = null;

        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = $matrix;
            $bitIndex = 0;
            $totalBits = count($allBits);

            // Zigzag column placement right to left, skipping col 6
            $goingUp = true;
            for ($rightCol = $size - 1; $rightCol > 0; $rightCol -= 2) {
                if ($rightCol === 6) {
                    $rightCol--;
                }

                $rowRange = $goingUp ? range($size - 1, 0, -1) : range(0, $size - 1, 1);

                foreach ($rowRange as $r) {
                    foreach ([$rightCol, $rightCol - 1] as $c) {
                        if (! $isFunction[$r][$c]) {
                            $dataBit = ($bitIndex < $totalBits) ? $allBits[$bitIndex++] : 0;
                            $maskBit = self::evalMask($mask, $r, $c);
                            $candidate[$r][$c] = $dataBit ^ $maskBit;
                        }
                    }
                }

                $goingUp = ! $goingUp;
            }

            // Apply format information bits for this mask
            self::applyFormatInfo($candidate, $level, $mask, $size);

            $penalty = self::calculatePenalty($candidate, $size);
            if ($penalty < $bestPenalty) {
                $bestPenalty = $penalty;
                $bestMask = $mask;
                $bestMatrix = $candidate;
            }
        }

        return [
            'matrix' => $bestMatrix ?? $matrix,
            'size' => $size,
        ];
    }

    /**
     * Place 7x7 Finder pattern and surrounding 1-module separator.
     *
     * @param array<int, array<int, int>> $matrix
     * @param array<int, array<int, bool>> $isFunction
     */
    private static function placeFinder(array &$matrix, array &$isFunction, int $startR, int $startC, int $size): void
    {
        for ($r = -1; $r <= 7; $r++) {
            for ($c = -1; $c <= 7; $c++) {
                $row = $startR + $r;
                $col = $startC + $c;
                if ($row < 0 || $row >= $size || $col < 0 || $col >= $size) {
                    continue;
                }
                $isFunction[$row][$col] = true;

                if ($r >= 0 && $r <= 6 && $c >= 0 && $c <= 6) {
                    $isDark = ($r === 0 || $r === 6 || $c === 0 || $c === 6 || ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4));
                    $matrix[$row][$col] = $isDark ? 1 : 0;
                } else {
                    $matrix[$row][$col] = 0; // Separator
                }
            }
        }
    }

    /**
     * Place 5x5 Alignment pattern centered at ($centerR, $centerC).
     *
     * @param array<int, array<int, int>> $matrix
     * @param array<int, array<int, bool>> $isFunction
     */
    private static function placeAlignment(array &$matrix, array &$isFunction, int $centerR, int $centerC): void
    {
        for ($r = -2; $r <= 2; $r++) {
            for ($c = -2; $c <= 2; $c++) {
                $row = $centerR + $r;
                $col = $centerC + $c;
                $isFunction[$row][$col] = true;
                $isDark = (abs($r) === 2 || abs($c) === 2 || ($r === 0 && $c === 0));
                $matrix[$row][$col] = $isDark ? 1 : 0;
            }
        }
    }

    /**
     * Evaluate mask pattern condition at ($r, $c).
     */
    private static function evalMask(int $mask, int $r, int $c): int
    {
        return match ($mask) {
            0 => (($r + $c) % 2 === 0) ? 1 : 0,
            1 => ($r % 2 === 0) ? 1 : 0,
            2 => ($c % 3 === 0) ? 1 : 0,
            3 => (($r + $c) % 3 === 0) ? 1 : 0,
            4 => ((intdiv($r, 2) + intdiv($c, 3)) % 2 === 0) ? 1 : 0,
            5 => ((($r * $c) % 2) + (($r * $c) % 3) === 0) ? 1 : 0,
            6 => (((($r * $c) % 2) + (($r * $c) % 3)) % 2 === 0) ? 1 : 0,
            7 => (((($r + $c) % 2) + (($r * $c) % 3)) % 2 === 0) ? 1 : 0,
            default => 0,
        };
    }

    /**
     * Apply 15-bit BCH format information.
     *
     * @param array<int, array<int, int>> $matrix
     */
    private static function applyFormatInfo(array &$matrix, string $level, int $mask, int $size): void
    {
        // 2-bit EC level: L='01', M='00', Q='11', H='10'
        $ecBits = match ($level) {
            'L' => 0b01,
            'M' => 0b00,
            'Q' => 0b11,
            'H' => 0b10,
            default => 0b00,
        };

        $formatData = ($ecBits << 3) | ($mask & 0x07);
        $rem = $formatData << 10;
        for ($i = 4; $i >= 0; $i--) {
            if (($rem >> ($i + 10)) & 1) {
                $rem ^= (0x537 << $i);
            }
        }

        $formatBits = (($formatData << 10) | $rem) ^ 0x5412;

        // Place around top-left finder
        $coords1 = [
            [8, 0], [8, 1], [8, 2], [8, 3], [8, 4], [8, 5],
            [8, 7], [8, 8], [7, 8],
            [5, 8], [4, 8], [3, 8], [2, 8], [1, 8], [0, 8]
        ];

        // Place around bottom-left & top-right finders
        $coords2 = [
            [$size - 1, 8], [$size - 2, 8], [$size - 3, 8], [$size - 4, 8],
            [$size - 5, 8], [$size - 6, 8], [$size - 7, 8],
            [8, $size - 8], [8, $size - 7], [8, $size - 6], [8, $size - 5],
            [8, $size - 4], [8, $size - 3], [8, $size - 2], [8, $size - 1]
        ];

        for ($i = 0; $i < 15; $i++) {
            $bit1 = ($formatBits >> (14 - $i)) & 1;
            [$r1, $c1] = $coords1[$i];
            $matrix[$r1][$c1] = $bit1;

            $bit2 = ($formatBits >> $i) & 1;
            [$r2, $c2] = $coords2[$i];
            $matrix[$r2][$c2] = $bit2;
        }
    }

    /**
     * Compute penalty score for a matrix candidate.
     *
     * @param array<int, array<int, int>> $matrix
     */
    private static function calculatePenalty(array $matrix, int $size): int
    {
        $penalty = 0;

        // N1: 5 or more consecutive modules of the same color
        for ($r = 0; $r < $size; $r++) {
            $count = 1;
            for ($c = 1; $c < $size; $c++) {
                if ($matrix[$r][$c] === $matrix[$r][$c - 1]) {
                    $count++;
                } else {
                    if ($count >= 5) {
                        $penalty += 3 + ($count - 5);
                    }
                    $count = 1;
                }
            }
            if ($count >= 5) {
                $penalty += 3 + ($count - 5);
            }
        }

        for ($c = 0; $c < $size; $c++) {
            $count = 1;
            for ($r = 1; $r < $size; $r++) {
                if ($matrix[$r][$c] === $matrix[$r - 1][$c]) {
                    $count++;
                } else {
                    if ($count >= 5) {
                        $penalty += 3 + ($count - 5);
                    }
                    $count = 1;
                }
            }
            if ($count >= 5) {
                $penalty += 3 + ($count - 5);
            }
        }

        // N2: 2x2 blocks of same color
        for ($r = 0; $r < $size - 1; $r++) {
            for ($c = 0; $c < $size - 1; $c++) {
                $color = $matrix[$r][$c];
                if ($color === $matrix[$r + 1][$c] && $color === $matrix[$r][$c + 1] && $color === $matrix[$r + 1][$c + 1]) {
                    $penalty += 3;
                }
            }
        }

        // N4: Balance of dark and light modules
        $darkCount = 0;
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($matrix[$r][$c] === 1) {
                    $darkCount++;
                }
            }
        }
        $totalModules = $size * $size;
        $darkPercent = ($darkCount * 100) / $totalModules;
        $penalty += (int) (floor(abs($darkPercent - 50) / 5) * 10);

        return $penalty;
    }

    /**
     * Generate pure SVG string for a given text.
     *
     * @param string $text Content to encode (e.g. URL)
     * @param int $displaySize Output SVG width/height in px
     * @param int $margin Quiet zone in modules (default 4)
     * @param string $darkColor Hex code for modules (default #0f172a / dark slate)
     * @param string $lightColor Hex code for background (default #ffffff)
     */
    public static function generateSvg(
        string $text,
        int $displaySize = 200,
        int $margin = 4,
        string $darkColor = '#0f172a',
        string $lightColor = '#ffffff'
    ): string {
        $data = self::createMatrix($text, 'M');
        $matrix = $data['matrix'];
        $matrixSize = $data['size'];

        $totalSize = $matrixSize + ($margin * 2);

        // Build SVG path data for dark modules
        $pathData = '';
        for ($r = 0; $r < $matrixSize; $r++) {
            for ($c = 0; $c < $matrixSize; $c++) {
                if ($matrix[$r][$c] === 1) {
                    $x = $c + $margin;
                    $y = $r + $margin;
                    $pathData .= "M{$x},{$y}h1v1h-1z ";
                }
            }
        }

        $cleanPath = trim($pathData);

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" width="%d" height="%d" class="block w-full h-full" role="img" aria-label="QR Code for %s"><rect width="%d" height="%d" fill="%s"/><path d="%s" fill="%s"/></svg>',
            $totalSize,
            $totalSize,
            $displaySize,
            $displaySize,
            htmlspecialchars($text, ENT_QUOTES, 'UTF-8'),
            $totalSize,
            $totalSize,
            htmlspecialchars($lightColor, ENT_QUOTES, 'UTF-8'),
            $cleanPath,
            htmlspecialchars($darkColor, ENT_QUOTES, 'UTF-8')
        );
    }
}
