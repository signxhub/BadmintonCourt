<?php

namespace App\Livewire\Admin;

use App\Models\TextOverride;
use App\Support\Audit;
use App\Support\Translation\OverridableLoader;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.admin')]
class Texts extends Component
{
    /** Groups that admins may customise (flat key => string files). */
    public const GROUPS = ['ui', 'match', 'wallet', 'tournament', 'finance', 'ops', 'notify', 'permissions'];

    #[Url]
    public string $group = 'ui';

    #[Url]
    public string $q = '';

    #[Url]
    public bool $onlyEdited = false;

    public ?string $editing = null;

    public string $value = '';

    public function updatedGroup(): void
    {
        abort_unless(in_array($this->group, self::GROUPS, true), 404);
        $this->editing = null;
    }

    public function edit(string $key): void
    {
        $this->editing = $key;
        $this->value = (string) __("{$this->group}.{$key}");
    }

    public function save(): void
    {
        $this->validate(['value' => ['nullable', 'string', 'max:2000']]);
        $defaults = $this->defaults();
        abort_unless($this->editing && array_key_exists($this->editing, $defaults), 404);

        $value = trim($this->value);
        $before = $this->overrides()[$this->editing] ?? null;

        if ($value === '' || $value === $defaults[$this->editing]) {
            TextOverride::query()->where(['locale' => 'bn', 'group' => $this->group, 'key' => $this->editing])->delete();
            $msg = __('ui.text_reset');
        } else {
            TextOverride::query()->updateOrCreate(
                ['locale' => 'bn', 'group' => $this->group, 'key' => $this->editing],
                ['value' => $value, 'updated_by' => auth()->id()],
            );
            $msg = __('ui.text_saved');
        }

        Cache::forget(OverridableLoader::cacheKey('bn', $this->group));
        app('translator')->setLoaded([]);
        Audit::log('text.updated', null, ['key' => "{$this->group}.{$this->editing}", 'before' => $before, 'after' => $value ?: null]);

        $this->editing = null;
        $this->dispatch('toast', message: $msg);
    }

    public function resetText(string $key): void
    {
        $this->editing = $key;
        $this->value = '';
        $this->save();
    }

    private function defaults(): array
    {
        $path = lang_path("bn/{$this->group}.php");

        return collect(is_file($path) ? require $path : [])->filter(fn ($v) => is_string($v))->all();
    }

    private function overrides(): array
    {
        return TextOverride::query()->where('locale', 'bn')->where('group', $this->group)->pluck('value', 'key')->all();
    }

    public function render()
    {
        abort_unless(in_array($this->group, self::GROUPS, true), 404);
        $overrides = $this->overrides();
        $term = mb_strtolower($this->q);

        $rows = collect($this->defaults())
            ->map(fn ($default, $key) => ['key' => $key, 'default' => $default, 'current' => $overrides[$key] ?? null])
            ->when($term !== '', fn ($c) => $c->filter(fn ($r) => str_contains(mb_strtolower($r['key'].' '.$r['default'].' '.$r['current']), $term)))
            ->when($this->onlyEdited, fn ($c) => $c->filter(fn ($r) => $r['current'] !== null))
            ->values();

        return view('livewire.admin.texts', ['rows' => $rows, 'editedCount' => count($overrides)])
            ->title(__('ui.texts_title'));
    }
}
