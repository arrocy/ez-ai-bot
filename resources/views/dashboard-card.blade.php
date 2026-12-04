<div class="col-md-6">
    <x-card class="h-100">
        <div class="d-flex align-items-center justify-content-between">
            <div><div class="text-body-secondary small mb-2">@lang('Total AI Bots')</div><div class="display-6 fw-bold">{{ number_format(\Arrocy\AiBot\Models\AiBot::where('user_id', auth()->id())->count()) }}</div></div>
            <span class="stat-icon"><i class="fa-brands fa-openai"></i></span>
        </div>
        <a href="{{ route('ai-bot.index') }}" class="small">@lang('Manage AI Bots') <i class="fa-solid fa-arrow-right ms-1"></i></a>
    </x-card>
</div>
