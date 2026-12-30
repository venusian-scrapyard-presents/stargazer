@template
{{-- The message on show: a pill that fades in and out --}}
<Column padding="7" cornerRadius="10" minSize="0 32" align="end center"
        :background="$this->tint()" :visible="! is_null($this->message())"
        appear="fade 0.2" disappear="fade 0.25">
    <Label font="14 medium" :color="sg_color('on-picture')" minSize="0 18">{{ $this->message()[0] ?? '' }}</Label>
</Column>
@endtemplate

@script
use App\Toast\Toaster;
use Surface\NutsAndBolts\Color;

public function __construct(private Toaster $toaster)
{
    $toaster->shownBy($this);
}

/** @return array{0: string, 1: string}|null */
public function message(): ?array
{
    return $this->toaster->current();
}

public function tint(): Color
{
    return match ($this->message()[1] ?? 'info') {
        'success' => sg_color('toast-success'),
        'error' => sg_color('toast-error'),
        default => sg_color('toast-info'),
    };
}
@endscript
