<?php

declare(strict_types=1);

namespace RewardBox\Services;

/**
 * Class QrCodeService
 * Pure Core PHP QR Code generator (Model 2, Byte Mode, ECC Level L/M).
 * Renders standard scalable vector graphics (SVG) without any external libraries or extensions.
 */
class QrCodeService
{
    /**
     * Generate the canonical public claim URL for a given box UID.
     * Note: This public URL NEVER exposes the secret claim code.
     */
    public static function getClaimUrl(string $boxUid): string
    {
        return url('/claim?box_uid=' . rawurlencode($boxUid));
    }

    /**
     * Render a standard scalable vector graphics (SVG) QR code string for the given text.
     *
     * @param string $text Content to encode (e.g. claim URL)
     * @param int $size Display size in pixels (viewBox width & height)
     * @param string $foregroundColor Hex color for dark modules (default '#1e293b')
     * @param string $backgroundColor Hex color for light modules (default '#ffffff')
     * @return string Valid SVG XML string
     */
    public static function renderSvg(
        string $text,
        int $size = 200,
        string $foregroundColor = '#0f172a',
        string $backgroundColor = '#ffffff'
    ): string {
        $matrix = self::generateMatrix($text);
        $moduleCount = count($matrix);
        $quietZone = 4;
        $totalModules = $moduleCount + ($quietZone * 2);

        $pathParts = [];
        for ($r = 0; $r < $moduleCount; $r++) {
            for ($c = 0; $c < $moduleCount; $c++) {
                if ($matrix[$r][$c] === 1) {
                    $x = $c + $quietZone;
                    $y = $r + $quietZone;
                    $pathParts[] = "M{$x},{$y}h1v1h-1z";
                }
            }
        }
        $pathData = implode('', $pathParts);

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" width="%d" height="%d" shape-rendering="crispEdges">' .
            '<rect width="100%%" height="100%%" fill="%s"/>' .
            '<path d="%s" fill="%s"/>' .
            '</svg>',
            $totalModules,
            $totalModules,
            $size,
            $size,
            htmlspecialchars($backgroundColor),
            $pathData,
            htmlspecialchars($foregroundColor)
        );
    }

    /**
     * Render the QR code as a base64 Data URI for direct embedding into HTML <img> tags.
     */
    public static function renderDataUri(string $text, int $size = 200): string
    {
        $svg = self::renderSvg($text, $size);
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    // =========================================================================
    // QR Code Model 2 Matrix Generator Engine
    // Supports Version 1 to 5, Byte Mode, ECC Level L & M.
    // =========================================================================

    private static array $expTable = [];
    private static array $logTable = [];
    private static bool $tablesInitialized = false;

    // Version definitions: [version => [totalCodewords, ecCodewords, ecBlocks, alignmentCenters]]
    private static array $versions = [
        1 => ['total' => 26, 'ec' => 10, 'blocks' => 1, 'align' => []],
        2 => ['total' => 44, 'ec' => 16, 'blocks' => 1, 'align' => [6, 18]],
        3 => ['total' => 70, 'ec' => 26, 'blocks' => 1, 'align' => [6, 22]],
        4 => ['total' => 100, 'ec' => 36, 'blocks' => 2, 'align' => [6, 26]],
        5 => ['total' => 134, 'ec' => 48, 'blocks' => 2, 'align' => [6, 30]],
        6 => ['total' => 172, 'ec' => 64, 'blocks' => 4, 'align' => [6, 34]],
    ];

    private static function initGaloisField(): void
    {
        if (self::$tablesInitialized) {
            return;
        }

        self::$expTable = array_fill(0, 512, 0);
        self::$logTable = array_fill(0, 256, 0);

        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            self::$expTable[$i] = $x;
            self::$expTable[$i + 255] = $x;
            self::$logTable[$x] = $i;
            $x <<= 1;
            if ($x & 0x100) {
                $x ^= 0x11d; // Primitive polynomial x^8 + x^4 + x^3 + x^2 + 1
            }
        }
        self::$tablesInitialized = true;
    }

    private static function gfMul(int $x, int $y): int
    {
        if ($x === 0 || $y === 0) {
            return 0;
        }
        return self::$expTable[self::$logTable[$x] + self::$logTable[$y]];
    }

    private static function generateEcPolynomial(int $ecLength): array
    {
        $poly = [1];
        for ($i = 0; $i < $ecLength; $i++) {
            $next = [1];
            $factor = self::$expTable[$i];
            $newPoly = array_fill(0, count($poly) + 1, 0);
            for ($j = 0; $j < count($poly); $j++) {
                $newPoly[$j] ^= $poly[$j];
                $newPoly[$j + 1] ^= self::gfMul($poly[$j], $factor);
            }
            $poly = $newPoly;
        }
        return $poly;
    }

    private static function calculateErrorCorrection(array $data, int $ecLength): array
    {
        $generator = self::generateEcPolynomial($ecLength);
        $message = array_pad($data, count($data) + $ecLength, 0);

        for ($i = 0; $i < count($data); $i++) {
            $lead = $message[$i];
            if ($lead !== 0) {
                for ($j = 0; $j < count($generator); $j++) {
                    $message[$i + $j] ^= self::gfMul($generator[$j], $lead);
                }
            }
        }

        return array_slice($message, count($data));
    }

    public static function generateMatrix(string $text): array
    {
        self::initGaloisField();

        $bytes = array_values(unpack('C*', $text));
        $len = count($bytes);

        // Find minimum viable version
        $selectedVersion = null;
        foreach (self::$versions as $ver => $spec) {
            $maxData = $spec['total'] - $spec['ec'];
            // Mode (4 bits) + Length (8 bits for V1-9) + data bytes <= maxData bytes
            $overhead = ($ver <= 9) ? 2 : 3;
            if ($len + $overhead <= $maxData) {
                $selectedVersion = $ver;
                break;
            }
        }

        if ($selectedVersion === null) {
            $selectedVersion = 6;
        }

        $spec = self::$versions[$selectedVersion];
        $totalCodewords = $spec['total'];
        $ecCodewords = $spec['ec'];
        $dataCodewordsCount = $totalCodewords - $ecCodewords;

        // 1. Bit stream encoding (Byte mode: 0100)
        $bits = '0100';
        $bits .= str_pad(decbin($len), 8, '0', STR_PAD_LEFT);
        foreach ($bytes as $b) {
            $bits .= str_pad(decbin($b), 8, '0', STR_PAD_LEFT);
        }

        // Terminator
        $maxBits = $dataCodewordsCount * 8;
        $remBits = $maxBits - strlen($bits);
        if ($remBits > 0) {
            $bits .= str_repeat('0', min(4, $remBits));
        }

        // Pad to byte boundary
        while (strlen($bits) % 8 !== 0) {
            $bits .= '0';
        }

        // Pad bytes (0xEC, 0x11)
        $padBytes = [0xec, 0x11];
        $padIndex = 0;
        while (strlen($bits) < $maxBits) {
            $bits .= str_pad(decbin($padBytes[$padIndex % 2]), 8, '0', STR_PAD_LEFT);
            $padIndex++;
        }

        // Convert bits to data codeword array
        $dataCodewords = [];
        for ($i = 0; $i < strlen($bits); $i += 8) {
            $dataCodewords[] = bindec(substr($bits, $i, 8));
        }

        // 2. Interleave blocks & calculate Reed-Solomon Error Correction
        $numBlocks = $spec['blocks'];
        $ecPerBlock = (int)($ecCodewords / $numBlocks);
        $dataPerBlock = (int)($dataCodewordsCount / $numBlocks);

        $dataBlocks = [];
        $ecBlocks = [];
        for ($b = 0; $b < $numBlocks; $b++) {
            $chunk = array_slice($dataCodewords, $b * $dataPerBlock, $dataPerBlock);
            $dataBlocks[] = $chunk;
            $ecBlocks[] = self::calculateErrorCorrection($chunk, $ecPerBlock);
        }

        // Interleave data and EC codewords
        $finalCodewords = [];
        for ($i = 0; $i < $dataPerBlock; $i++) {
            for ($b = 0; $b < $numBlocks; $b++) {
                $finalCodewords[] = $dataBlocks[$b][$i];
            }
        }
        for ($i = 0; $i < $ecPerBlock; $i++) {
            for ($b = 0; $b < $numBlocks; $b++) {
                $finalCodewords[] = $ecBlocks[$b][$i];
            }
        }

        // 3. Matrix sizing: (version - 1) * 4 + 21
        $matrixSize = ($selectedVersion - 1) * 4 + 21;
        $matrix = array_fill(0, $matrixSize, array_fill(0, $matrixSize, null));
        $reserved = array_fill(0, $matrixSize, array_fill(0, $matrixSize, false));

        // Place Finder Patterns
        $placeFinder = function (int $top, int $left) use (&$matrix, &$reserved, $matrixSize) {
            for ($r = -1; $r <= 7; $r++) {
                for ($c = -1; $c <= 7; $c++) {
                    $row = $top + $r;
                    $col = $left + $c;
                    if ($row >= 0 && $row < $matrixSize && $col >= 0 && $col < $matrixSize) {
                        $reserved[$row][$col] = true;
                        if ($r >= 0 && $r <= 6 && $c >= 0 && $c <= 6) {
                            if ($r === 0 || $r === 6 || $c === 0 || $c === 6 || ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4)) {
                                $matrix[$row][$col] = 1;
                            } else {
                                $matrix[$row][$col] = 0;
                            }
                        } else {
                            $matrix[$row][$col] = 0; // Separator
                        }
                    }
                }
            }
        };

        $placeFinder(0, 0);
        $placeFinder(0, $matrixSize - 7);
        $placeFinder($matrixSize - 7, 0);

        // Timing Patterns
        for ($i = 8; $i < $matrixSize - 8; $i++) {
            if (!$reserved[6][$i]) {
                $matrix[6][$i] = ($i % 2 === 0) ? 1 : 0;
                $reserved[6][$i] = true;
            }
            if (!$reserved[$i][6]) {
                $matrix[$i][6] = ($i % 2 === 0) ? 1 : 0;
                $reserved[$i][6] = true;
            }
        }

        // Alignment Patterns (if any)
        $align = $spec['align'];
        if (!empty($align)) {
            foreach ($align as $ar) {
                foreach ($align as $ac) {
                    if ($reserved[$ar][$ac]) {
                        continue;
                    }
                    for ($r = -2; $r <= 2; $r++) {
                        for ($c = -2; $c <= 2; $c++) {
                            $row = $ar + $r;
                            $col = $ac + $c;
                            $reserved[$row][$col] = true;
                            if (abs($r) === 2 || abs($c) === 2 || ($r === 0 && $c === 0)) {
                                $matrix[$row][$col] = 1;
                            } else {
                                $matrix[$row][$col] = 0;
                            }
                        }
                    }
                }
            }
        }

        // Dark module (always at row 4 * version + 9, col 8)
        $matrix[4 * $selectedVersion + 9][8] = 1;
        $reserved[4 * $selectedVersion + 9][8] = true;

        // Reserve Format Information areas
        for ($i = 0; $i < 9; $i++) {
            $reserved[8][$i] = true;
            $reserved[$i][8] = true;
        }
        for ($i = 0; $i < 8; $i++) {
            $reserved[8][$matrixSize - 1 - $i] = true;
            $reserved[$matrixSize - 1 - $i][8] = true;
        }

        // 4. Place Data Bits
        $dataBits = '';
        foreach ($finalCodewords as $cw) {
            $dataBits .= str_pad(decbin($cw), 8, '0', STR_PAD_LEFT);
        }

        $bitIndex = 0;
        $totalBits = strlen($dataBits);
        $upward = true;

        for ($col = $matrixSize - 1; $col > 0; $col -= 2) {
            if ($col === 6) {
                $col--; // Skip vertical timing pattern
            }

            $rows = $upward ? range($matrixSize - 1, 0) : range(0, $matrixSize - 1);
            foreach ($rows as $row) {
                for ($cOffset = 0; $cOffset < 2; $cOffset++) {
                    $c = $col - $cOffset;
                    if (!$reserved[$row][$c]) {
                        $bit = ($bitIndex < $totalBits) ? (int)$dataBits[$bitIndex] : 0;
                        $bitIndex++;

                        // Apply standard mask 0: (row + col) % 2 == 0
                        $mask = (($row + $c) % 2 === 0);
                        $matrix[$row][$c] = $mask ? ($bit ^ 1) : $bit;
                    }
                }
            }
            $upward = !$upward;
        }

        // 5. Place Format Information (ECC Level M = 00, Mask 0 = 000 -> 00000 -> BCH 101010000010010)
        // Format bits for ECC M, mask 0:
        $formatBits = '101010000010010';
        for ($i = 0; $i < 15; $i++) {
            $b = (int)$formatBits[$i];

            // Top-left vertical
            if ($i <= 5) {
                $matrix[$i][8] = $b;
            } elseif ($i === 6) {
                $matrix[7][8] = $b;
            } elseif ($i === 7) {
                $matrix[8][8] = $b;
            } elseif ($i === 8) {
                $matrix[8][7] = $b;
            } else {
                $matrix[8][14 - $i] = $b;
            }

            // Top-right and bottom-left copies
            if ($i < 8) {
                $matrix[8][$matrixSize - 1 - $i] = $b;
            } else {
                $matrix[$matrixSize - 15 + $i][8] = $b;
            }
        }

        return $matrix;
    }
}
