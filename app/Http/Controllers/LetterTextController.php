<?php

namespace App\Http\Controllers;

use App\Models\PrintLetterText;
use App\Support\LetterText;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Saves / resets the edited text of a printed letter (print-letter layout).
 */
class LetterTextController extends Controller
{
    public function save(Request $request)
    {
        $validated = $this->validateLetter($request, [
            'content' => ['present', 'array', 'max:60'],
            'content.*' => ['nullable', 'string', 'max:20000'],
        ]);

        $content = [];
        foreach ($validated['content'] as $key => $html) {
            abort_unless(is_string($key) && preg_match('/^[a-z0-9_]{1,60}$/', $key), 422, 'Invalid text block.');
            $content[$key] = LetterText::sanitize($html);
        }

        $record = PrintLetterText::updateOrCreate(
            ['letter_type' => $validated['type'], 'record_id' => $validated['record_id']],
            [
                'company_id' => getCurrentCompany()?->id,
                'content' => $content,
                'updated_by' => auth()->user()?->id,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Letter text saved.',
            'content' => $record->content,
            'saved_at' => $record->updated_at->format('d-M-Y h:i A'),
            'saved_by' => auth()->user()?->name,
        ]);
    }

    public function reset(Request $request)
    {
        $validated = $this->validateLetter($request);

        PrintLetterText::where('letter_type', $validated['type'])
            ->where('record_id', $validated['record_id'])
            ->delete();

        return response()->json(['success' => true, 'message' => 'Default text restored.']);
    }

    /** Type must be editable and the record must exist for the current company. */
    protected function validateLetter(Request $request, array $rules = []): array
    {
        $validated = $request->validate([
            'type' => ['required', 'string', Rule::in(array_keys(config('letterhead.editable_types', [])))],
            'record_id' => ['required', 'integer', 'min:1'],
        ] + $rules);

        $model = LetterText::modelFor($validated['type']);
        abort_unless($model, 422, 'This letter cannot be edited.');

        $query = method_exists($model, 'scopeForCurrentCompany') ? $model::forCurrentCompany() : $model::query();
        abort_unless($query->whereKey($validated['record_id'])->exists(), 404);

        return $validated;
    }
}
