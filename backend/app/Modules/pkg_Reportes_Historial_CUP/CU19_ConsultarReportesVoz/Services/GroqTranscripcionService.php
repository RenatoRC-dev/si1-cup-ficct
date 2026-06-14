<?php

namespace App\Modules\pkg_Reportes_Historial_CUP\CU19_ConsultarReportesVoz\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GroqTranscripcionService
{
    public function validarConfiguracionGroq(): array
    {
        $config = [
            'api_key' => (string) config('services.groq.api_key'),
            'base_url' => rtrim((string) config('services.groq.base_url', 'https://api.groq.com/openai/v1'), '/'),
            'transcription_model' => (string) config('services.groq.transcription_model', 'whisper-large-v3-turbo'),
            'timeout' => (int) config('services.groq.timeout', 60),
        ];

        if ($config['api_key'] === '') {
            throw new RuntimeException('La configuracion de Groq no esta completa en el backend.', 500);
        }

        return $config;
    }

    public function transcribirAudio(UploadedFile $audio): string
    {
        $config = $this->validarConfiguracionGroq();
        [$resource, $filename] = $this->prepararArchivoAudio($audio);

        try {
            $response = Http::timeout($config['timeout'])
                ->withToken($config['api_key'])
                ->attach('file', $resource, $filename)
                ->post($config['base_url'].'/audio/transcriptions', [
                    'model' => $config['transcription_model'],
                    'language' => 'es',
                    'temperature' => '0',
                    'response_format' => 'json',
                ]);
        } finally {
            if (is_resource($resource)) {
                fclose($resource);
            }
        }

        if (! $response->successful()) {
            $mensaje = (string) ($response->json('error.message') ?? $response->json('message') ?? 'No se pudo procesar la consulta por voz.');
            throw new RuntimeException($mensaje, 422);
        }

        $texto = $this->limpiarTextoTranscrito((string) ($response->json('text') ?? ''));

        if ($texto === '') {
            throw new RuntimeException('No se pudo interpretar la consulta por voz. Intente hablar mas claro.', 422);
        }

        return $texto;
    }

    public function prepararArchivoAudio(UploadedFile $audio): array
    {
        $rutaTemporal = $audio->getRealPath();

        if (! $rutaTemporal || ! is_file($rutaTemporal)) {
            throw new RuntimeException('No se pudo leer el archivo de audio enviado.', 422);
        }

        $resource = fopen($rutaTemporal, 'rb');

        if ($resource === false) {
            throw new RuntimeException('No se pudo abrir el audio para transcribirlo.', 422);
        }

        return [$resource, $audio->getClientOriginalName() ?: 'consulta.webm'];
    }

    public function limpiarTextoTranscrito(string $texto): string
    {
        $limpio = trim(preg_replace('/\s+/', ' ', $texto) ?? $texto);

        return trim($limpio, " \t\n\r\0\x0B.,;:!?");
    }
}
