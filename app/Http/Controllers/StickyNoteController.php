<?php

namespace App\Http\Controllers;

use App\Models\StickyNote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// Personal sticky notes: each user only sees and changes their own notes.
// The page sends all changes together in one "sync" request (new, changed, deleted).
class StickyNoteController extends Controller
{
    private const MAX_NOTES = 100;

    public function index()
    {
        $notes = StickyNote::where('user_id', auth()->user()->id)
            ->orderByDesc('updated_at')
            ->get(['id', 'body', 'color', 'pinned', 'pos_x', 'pos_y', 'width', 'height', 'updated_at']);

        return response()->json(['notes' => $notes]);
    }

    public function sync(Request $request)
    {
        $fields = [
            'body' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'color' => ['sometimes', Rule::in(StickyNote::COLORS)],
            'pinned' => ['sometimes', 'boolean'],
            'pos_x' => ['sometimes', 'nullable', 'numeric', 'between:0,1'],
            'pos_y' => ['sometimes', 'nullable', 'numeric', 'between:0,1'],
            'width' => ['sometimes', 'nullable', 'integer', 'between:160,640'],
            'height' => ['sometimes', 'nullable', 'integer', 'between:120,640'],
        ];
        $rules = [
            'created' => ['sometimes', 'array', 'max:20'],
            'created.*.tmp' => ['required', 'string', 'max:40'],
            'updated' => ['sometimes', 'array', 'max:' . self::MAX_NOTES],
            'updated.*.id' => ['required', 'integer'],
            'deleted' => ['sometimes', 'array', 'max:' . self::MAX_NOTES],
            'deleted.*' => ['integer'],
        ];
        foreach ($fields as $name => $rule) {
            $rules['created.*.' . $name] = $rule;
            $rules['updated.*.' . $name] = $rule;
        }
        $data = $request->validate($rules);
        $userId = auth()->user()->id;
        $names = array_keys($fields);

        $result = DB::transaction(function () use ($data, $userId, $names) {
            if (!empty($data['deleted'])) {
                StickyNote::where('user_id', $userId)->whereIn('id', $data['deleted'])->delete();
            }

            foreach ($data['updated'] ?? [] as $row) {
                $values = array_intersect_key($row, array_flip($names));
                if ($values) {
                    // only the user's own notes; a missing id is skipped
                    $note = StickyNote::where('user_id', $userId)->find($row['id']);
                    if ($note) {
                        $note->update($values);
                    }
                }
            }

            $created = [];
            $room = self::MAX_NOTES - StickyNote::where('user_id', $userId)->count();
            foreach ($data['created'] ?? [] as $row) {
                if ($room <= 0) {
                    abort(response()->json(['message' => 'You can keep up to ' . self::MAX_NOTES . ' notes. Delete some old notes first.'], 422));
                }
                $values = array_intersect_key($row, array_flip($names));
                $note = StickyNote::create($values + ['user_id' => $userId, 'color' => $values['color'] ?? 'yellow']);
                $created[] = ['tmp' => $row['tmp'], 'id' => $note->id];
                $room--;
            }

            return ['created' => $created];
        });

        return response()->json(['ok' => true] + $result);
    }
}
