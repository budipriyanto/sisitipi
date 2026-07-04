<?php

namespace App\Services;

class CaptchaService
{
    public function generate(): array
    {
        $digits = function () {
            return random_int(0, 1) ? random_int(10, 99) : random_int(1, 9);
        };

        $op = ['+', '-'][random_int(0, 1)];
        $a = $digits();
        $b = $digits();

        if ($op === '-' && $a < $b) {
            [$a, $b] = [$b, $a];
        }

        $answer = match ($op) {
            '+' => $a + $b,
            '-' => $a - $b,
        };

        $token = bin2hex(random_bytes(16));
        session()->put('captcha_' . $token, hash('sha256', (string)$answer));
        session()->put('captcha_' . $token . '_expires', time() + 180);

        return [
            'token' => $token,
            'question' => "$a $op $b = ?",
            'answer' => $answer,
        ];
    }

    public function validate(string $token, string $answer): bool
    {
        $key = 'captcha_' . $token;
        $hash = session()->pull($key);
        $expires = session()->pull($key . '_expires', 0);

        if (!$hash || time() > $expires) {
            return false;
        }

        return hash('sha256', $answer) === $hash;
    }

    public function renderImage(string $question): string
    {
        $width = 220;
        $height = 60;
        $img = imagecreatetruecolor($width, $height);

        $bg = imagecolorallocate($img, 245, 245, 245);
        imagefill($img, 0, 0, $bg);

        $textColor = imagecolorallocate($img, 30, 30, 30);
        $lineColor = imagecolorallocate($img, 200, 200, 200);

        for ($i = 0; $i < 5; $i++) {
            imageline($img, random_int(0, $width), random_int(0, $height), random_int(0, $width), random_int(0, $height), $lineColor);
        }

        for ($i = 0; $i < 80; $i++) {
            $dotColor = imagecolorallocate($img, random_int(180, 220), random_int(180, 220), random_int(180, 220));
            imagesetpixel($img, random_int(0, $width), random_int(0, $height), $dotColor);
        }

        $fontSize = 5;
        $x = random_int(20, 40);
        $y = random_int(22, 32);
        imagestring($img, $fontSize, $x, $y, $question, $textColor);

        ob_start();
        imagepng($img);
        $data = ob_get_clean();
        imagedestroy($img);

        return $data;
    }
}
