<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Attempt;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TkcReportController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['search'] ?? '');

        $attempts = Attempt::query()
            ->with('package:id,code,name')
            ->whereNotNull('submitted_at')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('full_name', 'like', "%{$search}%")
                        ->orWhere('license_no', 'like', "%{$search}%");
                });
            })
            ->latest('submitted_at')
            ->paginate(20)
            ->through(fn (Attempt $attempt): array => $this->summary($attempt));

        return response()->json($attempts);
    }

    public function show(Attempt $attempt): JsonResponse
    {
        abort_unless($attempt->isSubmitted(), 404);

        return response()->json($this->report($attempt->load('package')));
    }

    public function update(Request $request, Attempt $attempt): JsonResponse
    {
        abort_unless($attempt->isSubmitted(), 404);

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'license_no' => ['required', 'string', 'max:255'],
            'position' => ['required', 'string', 'in:Instructor,Line Captain,First Officer (FO)'],
        ]);

        $attempt->update($data);

        return response()->json($this->report($attempt->load('package')));
    }

    public function destroy(Attempt $attempt): JsonResponse
    {
        abort_unless($attempt->isSubmitted(), 404);

        $attempt->delete();

        return response()->json(['success' => true]);
    }

    public function saveSignature(Request $request, Attempt $attempt): JsonResponse
    {
        abort_unless($attempt->isSubmitted(), 404);

        $data = $request->validate([
            'instructor_name' => ['required', 'string', 'max:150'],
            'instructor_loa' => ['required', 'string', 'max:60'],
            'instructor_signature' => [
                'required',
                'string',
                'max:700000',
                'regex:/^data:image\/jpeg;base64,[A-Za-z0-9+\/=]+$/',
            ],
        ]);

        $attempt->update($data + ['signed_at' => now()]);

        return response()->json($this->report($attempt->load('package')));
    }

    public function downloadPdf(Attempt $attempt): Response|JsonResponse
    {
        abort_unless($attempt->isSubmitted(), 404);

        if ($attempt->signed_at === null) {
            throw ValidationException::withMessages([
                'signature' => 'Pengesahan instructor wajib disimpan sebelum PDF dapat diunduh.',
            ]);
        }

        $attempt->load('package');
        $questions = $attempt->package->questions()
            ->orderBy('number')
            ->get();

        return Pdf::loadView('tkc.report-pdf', [
            'attempt' => $attempt,
            'questions' => $questions,
            'passPercent' => config('tkc.pass_percent'),
        ])
            ->setPaper('a4')
            ->download('tkc-ec155-'.$attempt->package->code.'-'.Str::slug($attempt->full_name).'.pdf');
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Attempt $attempt): array
    {
        return [
            'id' => $attempt->id,
            'full_name' => $attempt->full_name,
            'license_no' => $attempt->license_no,
            'package' => [
                'code' => $attempt->package->code,
                'name' => $attempt->package->name,
            ],
            'correct_count' => $attempt->correct_count,
            'total_questions' => $attempt->total_questions,
            'score' => $attempt->score,
            'result' => $attempt->result,
            'submitted_at' => $attempt->submitted_at?->toIso8601String(),
            'signed_at' => $attempt->signed_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function report(Attempt $attempt): array
    {
        return $this->summary($attempt) + [
            'position' => $attempt->position,
            'instructor_name' => $attempt->instructor_name,
            'instructor_loa' => $attempt->instructor_loa,
            'instructor_signature' => $attempt->instructor_signature,
        ];
    }
}
