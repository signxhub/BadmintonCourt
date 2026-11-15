<?php

namespace App\Livewire\Admin;

use App\Domain\Tournament\TournamentService;
use App\Livewire\Admin\Concerns\StaffAction;
use App\Models\Tournament;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Tournaments extends Component
{
    use StaffAction;

    public string $name = '';

    public string $description = '';

    public string $format = 'knockout';

    public string $entry_fee = '0';

    public string $fee_mode = 'wallet';

    public ?string $reg_start = null;

    public ?string $reg_end = null;

    public ?int $max_teams = null;

    public int $groups_count = 2;

    public int $advance_per_group = 2;

    public string $rules_text = '';

    public function mount(): void
    {
        $this->authorizeAny(['tournament.manage']);
    }

    public function create(TournamentService $svc)
    {
        $d = $this->validate([
            'name' => 'required|string|max:150', 'description' => 'nullable|string|max:2000',
            'format' => 'required|in:knockout,league,group_knockout', 'entry_fee' => 'required|numeric|min:0',
            'fee_mode' => 'required|in:wallet,cash,free', 'reg_start' => 'nullable|date', 'reg_end' => 'nullable|date|after_or_equal:reg_start',
            'max_teams' => 'nullable|integer|min:2|max:128', 'groups_count' => 'integer|min:1|max:8', 'advance_per_group' => 'integer|min:1|max:4',
            'rules_text' => 'nullable|string|max:3000',
        ]);
        $t = $svc->create([
            'name' => $d['name'], 'description' => $d['description'] ?: null, 'format' => $d['format'],
            'entry_fee' => $d['fee_mode'] === 'free' ? 0 : $d['entry_fee'], 'fee_mode' => $d['fee_mode'],
            'registration_starts_at' => $d['reg_start'], 'registration_ends_at' => $d['reg_end'] ? Carbon::parse($d['reg_end'])->endOfDay() : null,
            'max_teams' => $d['max_teams'], 'groups_count' => $d['groups_count'], 'advance_per_group' => $d['advance_per_group'],
            'rules_text' => $d['rules_text'] ?: null,
        ], auth()->user());
        session()->flash('toast', __('tournament.created'));

        return $this->redirectRoute('admin.tournaments.show', $t, navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.tournaments', [
            'tournaments' => Tournament::query()->withCount(['teams' => fn ($q) => $q->where('status', 'confirmed')])->latest()->get(),
        ])->title(__('tournament.title'));
    }
}
