@extends('layouts.main')

@section('title', __('Edit Ai Bot'))
@section('page-heading', __('Edit Ai Bot'))

@section('content')
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">@lang('Edit Ai Bot')</h1>
        <p class="text-body-secondary mb-0">{{ $aiBot->name }}</p>
    </div>

    @php
        $aiBotProvider = $aiBot->provider ?? 'openai';
        $aiBot->avatar = "https://raw.githubusercontent.com/lobehub/lobe-icons/refs/heads/master/packages/static-png/light/{$aiBotProvider}.png";
        $selectedProvider = old('provider', $aiBotProvider);
        $selectedProvider = is_string($selectedProvider) ? $selectedProvider : $aiBotProvider;
        $selectedModel = old('model', $aiBot->model);
        $selectedModel = is_string($selectedModel) ? $selectedModel : $aiBot->model;
        $providerModels = $allModels[$selectedProvider] ?? [];

        if (filled($selectedModel) && ! in_array($selectedModel, $providerModels, true)) {
            $providerModels[] = $selectedModel;
        }
    @endphp
    <x-card>
        <form method="POST" action="{{ route('ai-bot.update', $aiBot) }}">
            @csrf
            @method('PUT')
            <div class="row row-cols-md-2 g-3 pb-4">
                <x-select name="enabled" id="edit-enabled" label="Enabled" :value="$aiBot->enabled">
                    <option value="1" @selected((string) old('enabled', (int) $aiBot->enabled) === '1')>Yes</option>
                    <option value="0" @selected((string) old('enabled', (int) $aiBot->enabled) === '0')>No</option>
                </x-select>
                <x-input name="name" id="edit-name" :value="$aiBot->name" label="Name" icon="fa-solid fa-tag" required />
                <x-input name="avatar" id="edit-avatar" :value="$aiBot->avatar" label="Avatar" icon="fa-solid fa-image" />
                <x-input name="botname" id="edit-botname" :value="$aiBot->botname" icon="fa-solid fa-robot" />
                <x-input name="apikey" id="edit-apikey" :value="$aiBot->apikey" icon="fa-solid fa-key" />
                <x-select name="provider" id="edit-provider" label="Provider" :value="$aiBotProvider">
                    @foreach (config('ai-bot.default') as $provider)
                    <option value="{{ $provider['provider'] }}" @selected($selectedProvider === $provider['provider'])>{{ $provider['provider'] }}</option>
                    @endforeach
                </x-select>
                <x-select name="model" id="edit-model" label="Model" :value="$aiBot->model">
                    <option value="" @selected($selectedModel === null || $selectedModel === '')>@lang('Select a model')</option>
                    @foreach ($providerModels as $modelOption)
                    <option value="{{ $modelOption }}" @selected($selectedModel === $modelOption)>{{ $modelOption }}</option>
                    @endforeach
                </x-select>
            </div>
            <div class="pb-4">
                <x-textarea name="system_prompt" id="edit-system-prompt" :value="$aiBot->system_prompt" icon="fa-solid fa-file-lines" rows="5" />
            </div>

            <div class="d-flex justify-content-end gap-2 border-top pt-3">
                <a href="{{ route('ai-bot.index') }}" class="btn btn-light">@lang('Cancel')</a>
                <x-button variant="dark" type="submit">@lang('Save changes')</x-button>
            </div>
        </form>
    </x-card>
    @push('scripts')
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const providerSelect = document.getElementById('edit-provider');
        const modelSelect = document.getElementById('edit-model');

        if (!(providerSelect instanceof HTMLSelectElement) || !(modelSelect instanceof HTMLSelectElement)) {
            return;
        }

        const modelsByProvider = @json($allModels);
        const updateModelOptions = (selectedModel = '') => {
            const models = modelsByProvider[providerSelect.value] ?? [];
            modelSelect.replaceChildren(new Option(@json(__('Select a model')), ''));

            for (const model of models) {
                modelSelect.add(new Option(model, model));
            }

            if (selectedModel && !models.includes(selectedModel)) {
                modelSelect.add(new Option(selectedModel, selectedModel));
            }

            modelSelect.value = selectedModel;
        };

        providerSelect.addEventListener('change', () => updateModelOptions());
        updateModelOptions(@json($selectedModel));
    });
    </script>
    @endpush
@endsection