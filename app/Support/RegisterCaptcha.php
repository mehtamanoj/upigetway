<?php

namespace App\Support;

class RegisterCaptcha
{
    /** Stroke glyphs on a 10 x 16 grid. */
    private const GLYPHS = [
        'A' => '0,16 5,0 10,16|2,10 8,10',
        'C' => '10,3 7,0 3,0 0,4 0,12 3,16 7,16 10,13',
        'E' => '10,0 0,0 0,16 10,16|0,8 7,8',
        'F' => '10,0 0,0 0,16|0,8 7,8',
        'H' => '0,0 0,16|10,0 10,16|0,8 10,8',
        'J' => '10,0 10,12 7,16 3,16 0,12',
        'K' => '0,0 0,16|10,0 0,9|3,6 10,16',
        'L' => '0,0 0,16 10,16',
        'M' => '0,16 0,0 5,9 10,0 10,16',
        'N' => '0,16 0,0 10,16 10,0',
        'P' => '0,16 0,0 7,0 10,3 10,5 7,8 0,8',
        'R' => '0,16 0,0 7,0 10,3 10,5 7,8 0,8|5,8 10,16',
        'T' => '0,0 10,0|5,0 5,16',
        'U' => '0,0 0,12 3,16 7,16 10,12 10,0',
        'V' => '0,0 5,16 10,0',
        'W' => '0,0 2,16 5,6 8,16 10,0',
        'X' => '0,0 10,16|10,0 0,16',
        'Y' => '0,0 5,8 10,0|5,8 5,16',
        'Z' => '0,0 10,0 0,16 10,16',
        '2' => '0,3 3,0 7,0 10,3 10,6 0,16 10,16',
        '3' => '0,2 3,0 7,0 10,3 10,5 7,8 3,8|7,8 10,11 10,13 7,16 3,16 0,14',
        '4' => '8,16 8,0 0,11 10,11',
        '5' => '10,0 1,0 0,7 6,6 10,9 10,13 7,16 3,16 0,14',
        '6' => '9,1 6,0 3,0 0,4 0,13 3,16 7,16 10,13 10,10 7,7 3,7 0,10',
        '7' => '0,0 10,0 4,16',
        '8' => '3,0 7,0 9,2 9,6 7,8 3,8 1,6 1,2 3,0|3,8 0,11 0,13 3,16 7,16 10,13 10,11 7,8',
        '9' => '10,6 7,9 3,9 0,6 0,3 3,0 7,0 10,3 10,12 7,16 4,16 1,15',
    ];

    public static function code(): string
    {
        $chars = array_keys(self::GLYPHS);
        $code = '';
        for ($i = 0; $i < 5; $i++) {
            $code .= $chars[random_int(0, count($chars) - 1)];
        }

        return $code;
    }

    /** @return array{0: string, 1: string} */
    public static function image(string $code): array
    {
        $lines = [];
        foreach (str_split($code) as $i => $char) {
            $angle = deg2rad(random_int(-10, 10));
            $ox = 13 + $i * 27 + random_int(-1, 1);
            $oy = 13 + random_int(-3, 3);
            foreach (explode('|', self::GLYPHS[$char]) as $stroke) {
                $points = [];
                foreach (explode(' ', $stroke) as $pair) {
                    [$x, $y] = array_map('floatval', explode(',', $pair));
                    $x = ($x - 5) * 1.5;
                    $y = ($y - 8) * 1.5;
                    $points[] = [
                        $ox + 8 + $x * cos($angle) - $y * sin($angle),
                        $oy + 12 + $x * sin($angle) + $y * cos($angle),
                    ];
                }
                $lines[] = $points;
            }
        }
        $glyphCount = count($lines);
        for ($i = 0; $i < 2; $i++) {
            $lines[] = [[random_int(0, 20), random_int(8, 42)], [random_int(60, 90), random_int(8, 42)], [random_int(130, 150), random_int(8, 42)]];
        }

        if (function_exists('imagecreatetruecolor')) {
            $s = 3;
            $img = imagecreatetruecolor(150 * $s, 50 * $s);
            imagealphablending($img, false);
            imagesavealpha($img, true);
            imagefill($img, 0, 0, imagecolorallocatealpha($img, 255, 255, 255, 127));
            imagealphablending($img, true);
            $dark = imagecolorallocatealpha($img, 35, 35, 35, 0);
            $light = imagecolorallocatealpha($img, 170, 170, 170, 0);
            foreach (array_reverse($lines, true) as $n => $points) {
                $ink = $n < $glyphCount ? $dark : $light;
                $width = $n < $glyphCount ? 6 : 4;
                for ($p = 1; $p < count($points); $p++) {
                    [$x1, $y1] = $points[$p - 1];
                    [$x2, $y2] = $points[$p];
                    $steps = max(1, (int) ceil(hypot($x2 - $x1, $y2 - $y1) * $s / 2));
                    for ($k = 0; $k <= $steps; $k++) {
                        $x = ($x1 + ($x2 - $x1) * $k / $steps) * $s;
                        $y = ($y1 + ($y2 - $y1) * $k / $steps) * $s;
                        imagefilledellipse($img, (int) $x, (int) $y, $width, $width, $ink);
                    }
                }
            }
            ob_start();
            imagepng($img);
            $png = (string) ob_get_clean();
            imagedestroy($img);

            return [$png, 'image/png'];
        }

        $paths = '';
        foreach ($lines as $n => $points) {
            $d = implode(' ', array_map(fn ($pt) => round($pt[0], 1).','.round($pt[1], 1), $points));
            $paths .= '<polyline points="'.$d.'"'.($n < $glyphCount ? '' : ' stroke-opacity=".35" stroke-width="1.3"').'/>';
        }

        return ['<svg xmlns="http://www.w3.org/2000/svg" width="150" height="50" viewBox="0 0 150 50" fill="none" stroke="#232323" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">'.$paths.'</svg>', 'image/svg+xml'];
    }
}
