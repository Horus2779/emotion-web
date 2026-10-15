<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\UploadedFile;

/**
 * EmotionApiService
 *
 * Encapsula toda comunicação com a API Flask de reconhecimento de emoções.
 *
 * Configure a URL base no .env:
 *   EMOTION_API_URL=http://localhost:5000
 *   EMOTION_API_TIMEOUT=30
 */
class EmotionApiService
{
    private string $baseUrl;
    private int $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('emotion.api_url'), '/');
        $this->timeout = (int) config('emotion.api_timeout', 30);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Health & Status
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Verifica se a API Flask está online e com o modelo carregado.
     *
     * @return array{online: bool, model_loaded: bool, message: string}
     */
    public function health(): array
    {
        try {
            $response = $this->client()->get('/api/v1/health');

            if ($response->successful()) {
                $data = $response->json('data', []);
                return [
                    'online'       => true,
                    'model_loaded' => $data['model_loaded'] ?? false,
                    'message'      => 'API online',
                ];
            }

            return ['online' => false, 'model_loaded' => false, 'message' => 'API respondeu com erro'];
        } catch (\Exception $e) {
            Log::warning('EmotionApi: falha no health check', ['error' => $e->getMessage()]);
            return ['online' => false, 'model_loaded' => false, 'message' => 'API inacessível'];
        }
    }

    /**
     * Retorna informações sobre o modelo carregado na API.
     */
    public function modelInfo(): ?array
    {
        return $this->get('/api/v1/model/info');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Análise de Áudio
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Envia um arquivo de áudio para análise emocional.
     *
     * @param  UploadedFile  $file       Arquivo de áudio (wav, mp3, ogg, flac)
     * @param  string|null   $sessionUuid UUID da sessão (opcional)
     * @return array|null    Resultado da análise ou null em caso de erro
     */
    public function analyzeFile(UploadedFile $file, ?string $sessionUuid = null): ?array
    {
        try {
            $request = $this->client()
                ->attach(
                    'audio_file',
                    file_get_contents($file->getRealPath()),
                    $file->getClientOriginalName()
                );

            if ($sessionUuid) {
                $request = $request->withBody(
                    http_build_query(['session_uuid' => $sessionUuid]),
                    'application/x-www-form-urlencoded'
                );
            }

            $response = Http::baseUrl($this->baseUrl)
                ->timeout($this->timeout)
                ->attach('audio_file', file_get_contents($file->getRealPath()), $file->getClientOriginalName())
                ->post('/api/v1/analyze/file', $sessionUuid ? ['session_uuid' => $sessionUuid] : []);

            return $this->handleResponse($response, 'analyzeFile');
        } catch (\Exception $e) {
            Log::error('EmotionApi: erro ao analisar arquivo', [
                'file'  => $file->getClientOriginalName(),
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Solicita gravação de áudio pelo microfone do servidor (uso local).
     *
     * @param  int  $duration Duração em segundos (padrão: 5, máx: 30)
     */
    public function analyzeMicrophone(int $duration = 5): ?array
    {
        return $this->post('/api/v1/analyze/microphone', [
            'duration' => min($duration, 30),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Histórico de Análises
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Lista análises com suporte a filtros e paginação.
     *
     * @param  array  $filters  Filtros disponíveis:
     *                          - emotion: string (angry|happy|sad|fearful|disgust|neutral)
     *                          - session_uuid: string
     *                          - from_date: string (ISO 8601)
     *                          - to_date: string (ISO 8601)
     *                          - limit: int (padrão 50, máx 200)
     *                          - offset: int
     */
    public function listAnalyses(array $filters = []): ?array
    {
        return $this->get('/api/v1/analyses', $filters);
    }

    /**
     * Retorna os detalhes de uma análise específica.
     */
    public function getAnalysis(string $uuid): ?array
    {
        return $this->get("/api/v1/analyses/{$uuid}");
    }

    /**
     * Remove uma análise do banco de dados da API.
     */
    public function deleteAnalysis(string $uuid): bool
    {
        try {
            $response = $this->client()->delete("/api/v1/analyses/{$uuid}");
            return $response->successful();
        } catch (\Exception $e) {
            Log::error('EmotionApi: erro ao deletar análise', ['uuid' => $uuid, 'error' => $e->getMessage()]);
            return false;
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Sessões
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Cria uma nova sessão de análise.
     *
     * @param  string       $label    Nome da sessão
     * @param  array|null   $metadata Dados extras livres (JSON)
     */
    public function createSession(string $label, ?array $metadata = null): ?array
    {
        return $this->post('/api/v1/sessions', [
            'label'    => $label,
            'metadata' => $metadata,
        ]);
    }

    /**
     * Lista todas as sessões.
     */
    public function listSessions(): ?array
    {
        return $this->get('/api/v1/sessions');
    }

    /**
     * Retorna detalhes de uma sessão, incluindo suas análises.
     */
    public function getSession(string $uuid): ?array
    {
        return $this->get("/api/v1/sessions/{$uuid}");
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Estatísticas
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Retorna estatísticas gerais — totais, distribuição por emoção,
     * confiança média. Ideal para dashboards.
     */
    public function stats(): ?array
    {
        return $this->get('/api/v1/stats');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Helpers internos
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Cria o cliente HTTP base com timeout e cabeçalhos padrão.
     */
    private function client(): \Illuminate\Http\Client\PendingRequest
    {
        return Http::baseUrl($this->baseUrl)
            ->timeout($this->timeout)
            ->acceptJson()
            ->withHeaders([
                'X-Source' => 'laravel-emotion-web',
            ]);
    }

    /**
     * Executa um GET e retorna o campo `data` da resposta.
     */
    private function get(string $endpoint, array $query = []): ?array
    {
        try {
            $response = $this->client()->get($endpoint, $query);
            return $this->handleResponse($response, "GET {$endpoint}");
        } catch (\Exception $e) {
            Log::error("EmotionApi: GET {$endpoint} falhou", ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Executa um POST com body JSON e retorna o campo `data` da resposta.
     */
    private function post(string $endpoint, array $body = []): ?array
    {
        try {
            $response = $this->client()->post($endpoint, $body);
            return $this->handleResponse($response, "POST {$endpoint}");
        } catch (\Exception $e) {
            Log::error("EmotionApi: POST {$endpoint} falhou", ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Trata a resposta HTTP: loga erros, retorna o campo `data` no sucesso.
     */
    private function handleResponse(Response $response, string $context): ?array
    {
        if ($response->successful()) {
            return $response->json('data');
        }

        Log::warning("EmotionApi: resposta não-OK em [{$context}]", [
            'status' => $response->status(),
            'body'   => $response->body(),
        ]);

        return null;
    }
}