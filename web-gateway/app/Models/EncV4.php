<?php

namespace App\Models;

class EncV4
{
    public static $HEAD = [4, 25, 1, 129];
    public static $XOR_KEY = [132, 94, 78, 66, 57, 162, 31, 96, 28];

    public function __construct()
    {
    }

    public function enc($data)
    {
        $output = [];
        $data = json_encode($data);
        $len = mb_strlen($data);
        foreach (str_split($data) as $t) {
            $I = mb_ord($t);
            $G = (23 ^ $len) + 5 * count($output) + self::$XOR_KEY[count($output) % count(self::$XOR_KEY)]&255;
            $output[] = $I ^ $G;
        }
        return base64_encode(pack('C*', ...self::$HEAD) . pack('C*', ...$output));
    }
}
