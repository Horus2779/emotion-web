<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Emotion AI — Configurações da API Flask
    |--------------------------------------------------------------------------
    |
    | Defina EMOTION_API_URL no seu .env apontando para o servidor Flask.
    | Em desenvolvimento local: http://localhost:5000
    | Em produção: https://api.seudominio.com
    |
    */

    'api_url' => env('EMOTION_API_URL', 'http://localhost:5000'),

    'api_timeout' => env('EMOTION_API_TIMEOUT', 30),

    /*
    |--------------------------------------------------------------------------
    | Formatos de áudio aceitos no upload
    |--------------------------------------------------------------------------
    */
    'allowed_audio_extensions' => ['wav', 'mp3', 'ogg', 'flac', 'm4a'],

    'max_audio_size_mb' => env('EMOTION_MAX_AUDIO_MB', 50),

    /*
    |--------------------------------------------------------------------------
    | Mapa de emoções para exibição em português
    |--------------------------------------------------------------------------
    */
    'emotion_labels' => [
        'angry'   => 'Raiva',
        'happy'   => 'Alegria',
        'sad'     => 'Tristeza',
        'fearful' => 'Medo',
        'disgust' => 'Aversão',
        'neutral' => 'Neutro',
    ],

    'emotion_colors' => [
        'angry'   => '#E63946',
        'happy'   => '#FFB703',
        'sad'     => '#457B9D',
        'fearful' => '#6A0572',
        'disgust' => '#588157',
        'neutral' => '#6C757D',
    ],
];