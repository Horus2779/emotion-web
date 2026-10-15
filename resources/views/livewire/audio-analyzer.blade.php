<div>

    <div class="d-flex align-items-center gap-3 mb-4">
        @if($apiOnline)
            <span>
                <span class="status-dot dot-ok"></span>
                <span class="text-success fw-semibold small">API Online</span>
            </span>
            @if($modelLoaded)
                <span>
                    <span class="status-dot dot-ok"></span>
                    <span class="text-success fw-semibold small">Modelo carregado</span>
                </span>
            @else
                <span>
                    <span class="status-dot dot-warn"></span>
                    <span class="text-warning fw-semibold small">Modelo não carregado — execute o treino</span>
                </span>
            @endif
        @else
            <span>
                <span class="status-dot dot-off"></span>
                <span class="text-danger fw-semibold small">API offline — inicie o Flask</span>
            </span>
        @endif

        {{-- Botão de refresh manual do status --}}
        <button wire:click="refreshStatus" class="btn btn-sm btn-outline-secondary py-0">
            <i class="bi bi-arrow-clockwise" wire:loading.class="spin" wire:target="refreshStatus"></i>
        </button>
    </div>

    @if($error)
        <div class="alert alert-danger alert-dismissible d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>{{ $error }}</div>
            <button type="button" class="btn-close" wire:click="$set('error', null)"></button>
        </div>
    @endif

    <div class="row g-4">

        <div class="col-12 col-lg-5">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-mic me-2 text-primary"></i>Análise de Áudio
                    </h5>
                </div>
                <div class="card-body d-flex flex-column gap-3">

                    {{-- Zona de upload --}}
                    <label class="upload-zone" for="audioInput" id="uploadZone">
                        @if($audioFile)
                            <i class="bi bi-file-earmark-music fs-2 text-primary"></i>
                            <p class="mt-2 mb-0 fw-semibold text-primary">{{ $audioFile->getClientOriginalName() }}</p>
                            <p class="text-muted small mb-0">
                                {{ number_format($audioFile->getSize() / 1024, 1) }} KB
                                &middot; Clique para trocar
                            </p>
                        @else
                            <i class="bi bi-cloud-upload fs-2 text-secondary"></i>
                            <p class="mt-2 mb-1 fw-semibold">Arraste ou clique para selecionar</p>
                            <p class="text-muted small mb-0">WAV &bull; MP3 &bull; OGG &bull; FLAC &bull; M4A &mdash; máx. 50 MB</p>
                        @endif
                        <input id="audioInput" type="file" wire:model="audioFile"
                               accept=".wav,.mp3,.ogg,.flac,.m4a">
                    </label>
                    @error('audioFile')
                        <div class="text-danger small"><i class="bi bi-exclamation-circle me-1"></i>{{ $message }}</div>
                    @enderror

                    {{-- Progresso do upload --}}
                    <div wire:loading wire:target="audioFile">
                        <div class="progress" style="height:4px">
                            <div class="progress-bar progress-bar-striped progress-bar-animated w-100"></div>
                        </div>
                        <p class="text-muted small mt-1 mb-0">Carregando arquivo…</p>
                    </div>

                    {{-- Nome da sessão (opcional) --}}
                    <div>
                        <label class="form-label small text-muted mb-1">Sessão (opcional)</label>
                        <input type="text"
                               class="form-control form-control-sm"
                               wire:model="sessionLabel"
                               placeholder="Ex: Consulta paciente A">
                    </div>

                    {{-- Botão analisar --}}
                    <button class="btn btn-primary mt-auto"
                            wire:click="analyze"
                            wire:loading.attr="disabled"
                            wire:target="analyze"
                            @if(!$audioFile || !$apiOnline || !$modelLoaded) disabled @endif>
                        <span wire:loading.remove wire:target="analyze">
                            <i class="bi bi-play-circle me-1"></i>Analisar Emoção
                        </span>
                        <span wire:loading wire:target="analyze">
                            <span class="spinner-border spinner-border-sm me-1"></span>
                            Analisando…
                        </span>
                    </button>

                    {{-- Limpar resultado --}}
                    @if($result)
                        <button class="btn btn-outline-secondary btn-sm" wire:click="reset_result">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>Nova análise
                        </button>
                    @endif

                </div>
            </div>
        </div>

        {{-- ── Coluna direita: resultado ──────────────────────── --}}
        <div class="col-12 col-lg-7">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-bar-chart-line me-2 text-primary"></i>Resultado
                    </h5>
                    @if($result)
                        <span class="badge {{ $result['is_reliable'] ? 'text-bg-success' : 'text-bg-warning' }}">
                            {{ $result['is_reliable'] ? 'Alta confiança' : 'Baixa confiança' }}
                        </span>
                    @endif
                </div>
                <div class="card-body">

                    @if(!$result)
                        {{-- Placeholder --}}
                        <div class="d-flex flex-column align-items-center justify-content-center h-100 text-muted" style="min-height:220px">
                            <i class="bi bi-waveform fs-1 opacity-25"></i>
                            <p class="mt-2 mb-0">Envie um áudio para ver o resultado aqui</p>
                        </div>

                    @else
                        {{-- Resultado --}}
                        <div class="d-flex align-items-center gap-4 mb-4">

                            {{-- Badge circular com a emoção --}}
                            <div class="emotion-badge" style="background-color: {{ $this->emotionColor }}">
                                <span class="fs-5">{{ $this->emotionIcon }}</span>
                                <span class="mt-1" style="font-size:.85rem">{{ $this->emotionLabel }}</span>
                            </div>

                            {{-- Dados numéricos --}}
                            <div>
                                <div class="fs-2 fw-bold lh-1">{{ $result['confidence_pct'] }}%</div>
                                <div class="text-muted small">de confiança</div>
                                @if(isset($result['processing_time_ms']))
                                    <div class="text-muted small mt-1">
                                        <i class="bi bi-clock me-1"></i>{{ $result['processing_time_ms'] }} ms
                                    </div>
                                @endif
                                @if(isset($result['file_name']))
                                    <div class="text-muted small text-truncate" style="max-width:180px">
                                        <i class="bi bi-file-earmark-music me-1"></i>{{ $result['file_name'] }}
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- Gráfico Highcharts --}}
                        <div id="emotion-chart" style="height:100px"></div>

                        {{-- Barras de distribuição textual --}}
                        <div class="mt-3">
                            @foreach($this->sortedDistribution as $emotion => $info)
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="emo-bar-label text-muted" style="width:80px">{{ $info['name_pt'] }}</span>
                                    <div class="flex-grow-1 bg-secondary bg-opacity-25 rounded" style="height:8px;overflow:hidden">
                                        <div class="rounded"
                                             style="height:8px;width:{{ $info['percentage'] }}%;background:{{ config('emotion.emotion_colors.'.$emotion, '#6C757D') }}">
                                        </div>
                                    </div>
                                    <span class="emo-bar-pct">{{ $info['percentage'] }}%</span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                </div>
            </div>
        </div>

    </div>

</div>

@script
<script>
    
    const chartData = @js($result ? collect($this->sortedDistribution)->map(function ($v, $k) {
        return [
            'name'  => $v['name_pt'],
            'y'     => $v['percentage'],
            'color' => config('emotion.emotion_colors.'.$k, '#6C757D'),
        ];
    })->values()->all() : null);

    let emotionChart = null;

    function initChart(data) {
        const container = document.getElementById('emotion-chart');
        if (!container || !data) return;

        if (emotionChart) { emotionChart.destroy(); }

        emotionChart = Highcharts.chart('emotion-chart', {
            chart: {
                type: 'pie',
                backgroundColor: 'transparent',
                margin: [0, 0, 0, 0],
                height: 220,
            },
            title: { text: null },
            credits: { enabled: false },
            tooltip: {
                pointFormat: '<b>{point.y:.1f}%</b>',
            },
            plotOptions: {
                pie: {
                    innerSize: '58%',
                    dataLabels: {
                        enabled: true,
                        format: '{point.name}: {point.y:.1f}%',
                        style: { fontSize: '11px', fontWeight: '500', textOutline: 'none' },
                        filter: { property: 'y', operator: '>', value: 5 },
                    },
                    showInLegend: false,
                    startAngle: -90,
                },
            },
            series: [{
                name: 'Probabilidade',
                colorByPoint: true,
                data: data,
            }],
        });
    }

    if (chartData) initChart(chartData);

    Livewire.on('analysis-completed', () => {
        
        setTimeout(() => {
            const fresh = document.querySelector('[data-chart-json]');
            if (fresh) initChart(JSON.parse(fresh.dataset.chartJson));
        }, 150);
    });
</script>
@endscript
