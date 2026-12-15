<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\Package;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TkcController extends Controller
{
    private const POSITIONS = ['Instructor', 'Line Captain', 'First Officer (FO)'];

    public function biodata(): View
    {
        return view('tkc.biodata', ['positions' => self::POSITIONS]);
    }

    public function storeBiodata(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => 'required|string|max:150',
            'license_no' => 'required|string|max:60',
            'position' => 'required|in:'.implode(',', self::POSITIONS),
        ]);

        $request->session()->put('tkc.biodata', $data);

        return redirect()->route('tkc.paket');
    }

    public function choosePackage(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('tkc.biodata')) {
            return redirect()->route('tkc.biodata');
        }

        return view('tkc.paket', [
            'biodata' => $request->session()->get('tkc.biodata'),
            'packages' => Package::query()->orderBy('code')->withCount('questions')->get(),
        ]);
    }

    public function start(Request $request): RedirectResponse
    {
        $biodata = $request->session()->get('tkc.biodata');
        if (! $biodata) {
            return redirect()->route('tkc.biodata');
        }

        $request->validate(['package_id' => 'required|exists:packages,id']);
        $package = Package::withCount('questions')->findOrFail($request->package_id);

        if ($package->code !== '01' || ! $package->is_active || $package->questions_count === 0) {
            return back()->withErrors(['package_id' => 'Paket ini belum tersedia.']);
        }

        $attempt = Attempt::create([
            'token' => (string) Str::uuid(),
            'package_id' => $package->id,
            'full_name' => $biodata['full_name'],
            'license_no' => $biodata['license_no'],
            'position' => $biodata['position'],
            'total_questions' => $package->questions_count,
            'started_at' => now(),
        ]);

        return redirect()->route('tkc.test', $attempt->token);
    }

    public function test(string $token): View|RedirectResponse
    {
        $attempt = Attempt::where('token', $token)->firstOrFail();
        if ($attempt->isSubmitted()) {
            return redirect()->route('landing');
        }

        $questions = $attempt->package->questions()
            ->select('id', 'package_id', 'number', 'text', 'option_a', 'option_b', 'option_c', 'option_d')
            ->get();

        return view('tkc.test', compact('attempt', 'questions'));
    }

    public function submit(Request $request, string $token): RedirectResponse
    {
        $attempt = Attempt::where('token', $token)->firstOrFail();
        if ($attempt->isSubmitted()) {
            return redirect()->route('tkc.complete');
        }

        $given = collect($request->input('answers', []))
            ->filter(fn ($v) => in_array($v, ['a', 'b', 'c', 'd'], true))
            ->all();

        $questions = $attempt->package->questions()->get(['number', 'correct']);

        $correct = 0;
        foreach ($questions as $question) {
            if (($given[$question->number] ?? null) === $question->correct) {
                $correct++;
            }
        }

        $total = $questions->count();
        $percent = $total > 0 ? round($correct / $total * 100, 2) : 0;

        $attempt->update([
            'answers' => $given,
            'total_questions' => $total,
            'correct_count' => $correct,
            'score' => $percent,
            'result' => $percent >= config('tkc.pass_percent') ? 'PASS' : 'FAIL',
            'submitted_at' => now(),
        ]);
        $request->session()->forget('tkc.biodata');

        return redirect()->route('landing');
    }
}
