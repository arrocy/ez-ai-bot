@extends('layouts.main')

@section('title', __('Ai Bots'))
@section('page-heading', __('Ai Bots overview'))

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">@lang('Ai Bots')</h1>
        <p class="text-body-secondary mb-0">@lang('Search and manage Ai Bots across your workspace.')</p>
    </div>
    <x-button variant="dark" type="button" data-bs-toggle="modal" data-bs-target="#createRecordModal">
        <i class="fa-solid fa-plus me-2"></i>@lang('Add New Ai Bot')
    </x-button>
</div>

<x-card>
    <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-3">
        <form action="{{ route('ai-bot.index') }}" method="GET" class="d-flex gap-2">
            <div class="flex-grow-1">
                <x-input name="search" id="search" type="search" label="" :value="request('search')" icon="fa-solid fa-magnifying-glass text-body-secondary" placeholder="Search Ai Bots..." aria-label="Search Ai Bots" />
            </div>
            <x-button variant="secondary" outline type="submit">@lang('Search')</x-button>
        </form>
        <div class="d-flex gap-2">
            <x-button variant="secondary" outline type="button" data-bs-toggle="modal" data-bs-target="#importRecordsModal">
                <i class="fa-solid fa-file-import me-2"></i>@lang('Import')
            </x-button>
            <a href="{{ route('ai-bot.export') }}" class="btn btn-outline-secondary"><i class="fa-solid fa-file-export me-2"></i>@lang('Export')</a>
        </div>
    </div>

    <form action="{{ route('ai-bot.bulk-destroy') }}" method="POST" data-bulk-delete-form>
        @csrf
        @method('DELETE')
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="small text-body-secondary">{{ $aiBots->total() }} @lang('Ai Bots found')</span>
            <x-button variant="danger" outline size="sm" type="submit" data-bulk-delete-button hidden><i class="fa-solid fa-trash-can me-1"></i>@lang('Bulk Delete')</x-button>
        </div>
        <div class="table-responsive">
            <table class="table align-middle table-hover mb-0">
                <thead>
                    <tr>
                        <th scope="col" style="width:2.5rem"><input class="form-check-input" type="checkbox" aria-label="Select all rows" data-select-all="input[name='ids[]']"></th>
                        <th scope="col">@lang('Name')</th>
                        <th scope="col">@lang('Provider')</th>
                        <th scope="col">@lang('Botname')</th>
                        <th scope="col" class="text-end">@lang('Actions')</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($aiBots as $aiBot)
                    @php
                        $aiBotProvider = $aiBot->provider ?? 'openai';
                        $aiBot->avatar = "https://raw.githubusercontent.com/lobehub/lobe-icons/refs/heads/master/packages/static-png/light/{$aiBotProvider}.png";
                    @endphp
                        <tr>
                            <td><input class="form-check-input" type="checkbox" name="ids[]" value="{{ $aiBot->getKey() }}" aria-label="Select row"></td>
                            <td class="text-body-secondary"><div class="d-flex align-items-center gap-2"><x-avatar :src="$aiBot->avatar" :name="$aiBot->name" />{{ $aiBot->name }}</div></td>
                            <td class="text-body-secondary">{{ $aiBotProvider }}</td>
                            <td class="text-body-secondary">{{ $aiBot->botname }}</td>
                            <td class="text-end text-nowrap">
                                <button type="submit" form="toggle-ai-bot-{{ $aiBot->getKey() }}" class="btn btn-sm btn-outline-{{ $aiBot->enabled ? 'success' : 'secondary' }}" title="Ai Bot {{ $aiBot->enabled ? 'enabled' : 'disabled' }}. Click to change!" aria-label="Toggle enabled"><i class="fa-solid fa-toggle-{{ $aiBot->enabled ? 'on' : 'off' }}"></i></button>
                                <a href="{{ route('ai-bot.edit', $aiBot) }}" class="btn btn-sm btn-outline-primary" title="Edit aiBot" aria-label="Edit aiBot"><i class="fa-solid fa-pen-to-square"></i></a>
                                <x-button variant="danger" outline size="sm" type="button" data-bs-toggle="modal" data-bs-target="#delete-ai-bot-modal-{{ $aiBot->getKey() }}" title="Delete aiBot" aria-label="Delete aiBot"><i class="fa-solid fa-trash-can"></i></x-button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-empty-state title="No Ai Bots found" description="Try another search or add a new Ai Bot." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 border-top pt-3 mt-2">
            <span class="small text-body-secondary">@lang('Showing') {{ $aiBots->firstItem() ?? 0 }}–{{ $aiBots->lastItem() ?? 0 }} @lang('of') {{ $aiBots->total() }}</span>
            {{ $aiBots->links('pagination::bootstrap-5') }}
        </div>
    </form>
</x-card>

<x-modal id="importRecordsModal" title="Import Ai Bots">
    <form id="import-ai-bot-form" method="POST" action="{{ route('ai-bot.import') }}" enctype="multipart/form-data">
        @csrf
        <div class="mb-3">
            <label class="form-label" for="import-file">@lang('CSV file')</label>
            <input class="form-control @error('file') is-invalid @enderror" type="file" id="import-file" name="file" accept=".csv,text/csv" required>
            @error('file')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <p class="small text-body-secondary mb-2">@lang('CSV columns and example row:')</p>
        <pre class="bg-body-tertiary p-3 rounded small"><code>enabled,name,avatar,apikey,provider,model,botname,system_prompt
1,Example,https://picsum.photos/200/300,sk-abcdefghijk,openai,gpt-3.5-turbo,Example Bot,You are a helpful assistant.</code></pre>
    </form>
    <x-slot:footer>
        <x-button variant="light" type="button" data-bs-dismiss="modal">@lang('Cancel')</x-button>
        <x-button variant="dark" type="submit" form="import-ai-bot-form">@lang('Import')</x-button>
    </x-slot:footer>
</x-modal>

<x-modal id="createRecordModal" title="Add New Ai Bot">
    <form id="create-ai-bot-form" method="POST" action="{{ route('ai-bot.store') }}">
        @csrf
        <x-input name="name" id="new-name" label="Name" icon="fa-solid fa-tag" required />
    </form>
    <x-slot:footer>
        <x-button variant="light" type="button" data-bs-dismiss="modal">@lang('Cancel')</x-button>
        <x-button variant="dark" type="submit" form="create-ai-bot-form">@lang('Create Ai Bot')</x-button>
    </x-slot:footer>
</x-modal>

@foreach ($aiBots as $aiBot)
    <form id="toggle-ai-bot-{{ $aiBot->getKey() }}" method="POST" action="{{ route('ai-bot.toggle', $aiBot) }}">
        @csrf
        @method('PATCH')
    </form>

    <x-modal id="delete-ai-bot-modal-{{ $aiBot->getKey() }}" title="Delete Ai Bot?">
        <form id="delete-ai-bot-form-{{ $aiBot->getKey() }}" method="POST" action="{{ route('ai-bot.destroy', $aiBot) }}">
            @csrf
            @method('DELETE')
            @lang('Are you sure you want to delete') <strong>{{ $aiBot->name }}</strong>? @lang('This action cannot be undone.')
        </form>
        <x-slot:footer>
            <x-button variant="light" type="button" data-bs-dismiss="modal">@lang('Cancel')</x-button>
            <x-button variant="danger" type="submit" form="delete-ai-bot-form-{{ $aiBot->getKey() }}">@lang('Delete Ai Bot')</x-button>
        </x-slot:footer>
    </x-modal>
@endforeach
@endsection