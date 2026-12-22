<?php

namespace Arrocy\AiBot\Http\Controllers;

use App\Http\Controllers\Controller;
use Arrocy\AiBot\Models\AiBot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AiBotController extends Controller
{
    public function index(Request $request): View
    {
        \Helper::checkEnJson([base_path('arrocy/ez-ai-bot/src'), base_path('arrocy/ez-ai-bot/resources')], 'ez-ai-bot');
        \Helper::checkBrowserLang($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '');

        $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $aiBots = AiBot::query()
            ->where('user_id', auth()->id())
            ->search($request->string('search')->toString())
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('ai-bot::index', compact('aiBots'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $aiBot = new AiBot($validated);
        $aiBot->user()->associate($request->user());
        $aiBot->save();

        return back()->with('success', __('Ai Bot created successfully.'));
    }

    public function edit(Request $request, AiBot $aiBot): View
    {
        $this->authorizeOwner($request, $aiBot);

        $allModels = config('ai-bot.models');

        return view('ai-bot::edit', compact('aiBot', 'allModels'));
    }

    public function update(Request $request, AiBot $aiBot): RedirectResponse
    {
        $this->authorizeOwner($request, $aiBot);

        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
            'name' => ['required', 'string', 'max:255'],
            'avatar' => ['nullable', 'url:http,https'],
            'apikey' => ['nullable', 'string', 'max:255'],
            'provider' => ['required', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'botname' => ['nullable', 'string', 'max:255'],
            'system_prompt' => ['nullable', 'string'],
            'contain' => ['nullable', 'string', 'max:255'],
        ]);

        $validated['avatar'] = "https://raw.githubusercontent.com/lobehub/lobe-icons/refs/heads/master/packages/static-png/light/{$validated['provider']}.png";

        $aiBot->update($validated);

        return redirect()->route('ai-bot.index')->with('success', __('Ai Bot updated successfully.'));
    }

    public function toggle(Request $request, AiBot $aiBot): RedirectResponse
    {
        $this->authorizeOwner($request, $aiBot);
        $aiBot->update(['enabled' => ! $aiBot->enabled]);

        return back()->with('success', __('Ai Bot updated successfully.'));
    }

    public function destroy(Request $request, AiBot $aiBot): RedirectResponse
    {
        $this->authorizeOwner($request, $aiBot);
        $aiBot->delete();

        return back()->with('success', __('Ai Bot deleted successfully.'));
    }

    public function bulkDelete(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'distinct'],
        ]);

        DB::transaction(function () use ($validated, $request): void {
            AiBot::query()
                ->where('user_id', $request->user()->getAuthIdentifier())
                ->whereIn('id', $validated['ids'])
                ->delete();
        });

        return back()->with('success', __('Selected Ai Bots were deleted.'));
    }

    public function export(Request $request): StreamedResponse
    {
        return \Helper::csvDownload(
            'aiBots.csv',
            ['id', 'user_id', 'enabled', 'name', 'avatar', 'apikey', 'provider', 'model', 'botname', 'system_prompt', 'created_at', 'updated_at'],
            AiBot::query()
                ->where('user_id', $request->user()->getAuthIdentifier())
                ->orderBy('id')
                ->cursor()
                ->map(static fn (AiBot $aiBot): array => [
                    $aiBot->getKey(),
                    $aiBot->user_id,
                    $aiBot->enabled ? 1 : 0,
                    $aiBot->name,
                    $aiBot->avatar,
                    $aiBot->apikey,
                    $aiBot->provider,
                    $aiBot->model,
                    $aiBot->botname,
                    $aiBot->system_prompt,
                    $aiBot->created_at?->toDateTimeString(),
                    $aiBot->updated_at?->toDateTimeString(),
                ]),
        );
    }

    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'extensions:csv', 'max:10240'],
        ]);

        $filePath = $validated['file']->getRealPath();
        $stream = $filePath === false ? false : fopen($filePath, 'r');

        if ($stream === false) {
            throw new \RuntimeException('Unable to open the uploaded CSV file.');
        }

        $expectedHeaders = ['enabled', 'name', 'avatar', 'apikey', 'provider', 'model', 'botname', 'system_prompt'];
        $records = [];
        $rowNumber = 1;

        try {
            $headers = fgetcsv($stream, null, ',', '"', '');

            if ($headers === false) {
                throw ValidationException::withMessages([
                    'file' => __('The CSV file is empty.'),
                ]);
            }

            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]) ?? (string) $headers[0];

            if ($headers !== $expectedHeaders) {
                throw ValidationException::withMessages([
                    'file' => __('The CSV headers must be: :headers.', [
                        'headers' => implode(',', $expectedHeaders),
                    ]),
                ]);
            }

            while (true) {
                $row = fgetcsv($stream, null, ',', '"', '');

                if ($row === false) {
                    if (! feof($stream)) {
                        throw new \RuntimeException('Unable to read the uploaded CSV file.');
                    }

                    break;
                }

                $rowNumber++;

                if ($row === [null]) {
                    continue;
                }

                if (count($row) !== count($expectedHeaders)) {
                    throw ValidationException::withMessages([
                        'file' => __('CSV row :row has an unexpected number of columns.', [
                            'row' => $rowNumber,
                        ]),
                    ]);
                }

                $attributes = array_combine($expectedHeaders, $row);
                $attributes['avatar'] = $attributes['avatar'] === '' ? null : $attributes['avatar'];
                $attributes['apikey'] = $attributes['apikey'] === '' ? null : $attributes['apikey'];
                $attributes['provider'] = $attributes['provider'] === '' ? null : $attributes['provider'];
                $attributes['model'] = $attributes['model'] === '' ? null : $attributes['model'];
                $attributes[''] = $attributes['botname'] === '' ? null : $attributes['botname'];
                $attributes['system_prompt'] = $attributes['system_prompt'] === '' ? null : $attributes['system_prompt'];

                $validator = Validator::make($attributes, [
                    'enabled' => ['sometimes', 'boolean'],
                    'name' => ['required', 'string', 'max:255'],
                    'avatar' => ['nullable', 'url:http,https'],
                    'apikey' => ['nullable', 'string', 'max:255'],
                    'provider' => ['nullable', 'string', 'max:255'],
                    'model' => ['nullable', 'string', 'max:255'],
                    'botname' => ['nullable', 'string', 'max:255'],
                ]);

                if ($validator->fails()) {
                    throw ValidationException::withMessages([
                        'file' => __('CSV row :row is invalid: :error', [
                            'row' => $rowNumber,
                            'error' => $validator->errors()->first(),
                        ]),
                    ]);
                }

                $attributes = $validator->validated();

                $records[] = $attributes;
            }
        } finally {
            fclose($stream);
        }

        if ($records === []) {
            throw ValidationException::withMessages([
                'file' => __('The CSV file does not contain any records.'),
            ]);
        }

        DB::transaction(function () use ($records, $request): void {
            foreach ($records as $attributes) {
                $aiBot = new AiBot($attributes);
                $aiBot->user()->associate($request->user());
                $aiBot->save();
            }
        });

        return back()->with('success', __('Imported :count Ai Bots.', [
            'count' => count($records),
        ]));
    }

    private function authorizeOwner(Request $request, AiBot $aiBot): void
    {
        abort_unless($aiBot->user_id === $request->user()->getAuthIdentifier(), 403, __('You are not the owner of this ai bot.'));
    }
}