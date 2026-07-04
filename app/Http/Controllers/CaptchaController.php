<?php

namespace App\Http\Controllers;

use App\Services\CaptchaService;

class CaptchaController extends Controller
{
    public function image(CaptchaService $captcha)
    {
        $data = $captcha->generate();
        $png = $captcha->renderImage($data['question']);

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'X-Captcha-Token' => $data['token'],
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
