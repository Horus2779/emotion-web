<?php

namespace App\Livewire;

use App\Services\EmotionApiService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class AudioAnalyzer extends Component
{
    use WithFileUploads;

    #[Rule('nullable|file|mimes:wav,mp3,ogg,flac,m4a|max:51200')]
    public $audioFile = null;

    public string $sessionLabel = '';

    public ?array $result   = null;
    public ?string $error   = null;

    public bool $apiOnline   = false;
    public bool $modelLoaded = false;

    public function mount(EmotionApiService $api): void
    {
        $this->checkApiStatus($api);
    }

    public function analyze(EmotionApiService $api): void
    {
        $this->reset(['result', 'error']);
        $this->validate();

        if (! $this->audioFile) {
            $this->error = 'Selecione um arquivo de áudio antes de analisar.';
            return;
        }

        try {

            $sessionUuid = null;
            if (filled($this->sessionLabel)) {
                $session     = $api->createSession($this->sessionLabel);
                $sessionUuid = $session['session_uuid'] ?? null;
            }

            $result = $api->analyzeFile($this->audioFile, $sessionUuid);

            if ($result === null) {
                $this->error = 'Não foi possível analisar o áudio. Verifique se a API Flask está rodando.';
                return;
            }

            $this->result = $result;
            $this->dispatch('analysis-completed', analysisUuid: $result['analysis_uuid'] ?? null);

        } catch (\Exception $e) {
            $this->error = 'Erro inesperado: ' . $e->getMessage();
        } finally {
            $this->audioFile = null;
        }
    }

    public function refreshStatus(EmotionApiService $api): void
    {
        $this->checkApiStatus($api);
    }

    public function reset_result(): void
    {
        $this->reset(['result', 'error', 'audioFile', 'sessionLabel']);
    }

    #[Computed]
    public function emotionLabel(): string
    {
        $emotion = $this->result['detected_emotion'] ?? null;
        return config("emotion.emotion_labels.{$emotion}", $emotion ?? '—');
    }

    #[Computed]
    public function emotionColor(): string
    {
        $emotion = $this->result['detected_emotion'] ?? null;
        return config("emotion.emotion_colors.{$emotion}", '#6C757D');
    }

    #[Computed]
    public function emotionIcon(): string
    {
        return match($this->result['detected_emotion'] ?? '') {
            'angry'   => '😡',
            'happy'   => '😄',
            'sad'     => '😢',
            'fearful' => '😨',
            'disgust' => '🤢',
            'neutral' => '😐',
            default   => '❓',
        };
    }

    #[Computed]
    public function sortedDistribution(): array
    {
        $distribution = $this->result['emotion_distribution'] ?? [];
        uasort($distribution, fn ($a, $b) => $b['probability'] <=> $a['probability']);
        return $distribution;
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.audio-analyzer');
    }

    private function checkApiStatus(EmotionApiService $api): void
    {
        $status            = $api->health();
        $this->apiOnline   = $status['online'];
        $this->modelLoaded = $status['model_loaded'];
    }
}
