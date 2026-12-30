@template
{{-- One rounded field made of parts, as the Mac App Store builds its own: the fill, a magnifier,
     a frameless text field, and a clear button while there is text --}}
<Row spacing="2" padding="0 6" margin="0 0 12" fill="horizontal" minSize="0 26" maxSize="0 26"
     :background="sg_color('fill')" cornerRadius="5" :border="$focused ? '3 '.config('colors.focus') : null">
    <Button label="" style="borderless" :symbol="sg_icon('search')" :icon="sg_icon_file('search')"
            :color="sg_color('text-secondary')" align="start center" />
    <TextInput
        borderless
        placeholder="Search"
        fill="horizontal"
        align="start center"
        :color="sg_color('text')"
        font="13"
        :value="$typed ?? $query" @change="fn ($v) => $this->typed = $v" @submit="search"
        @focus="fn () => $this->focused = true" @blur="fn () => $this->focused = false"
    />
    <Button label="" style="borderless" :symbol="sg_icon('clear')" :icon="sg_icon_file('clear')"
            :color="sg_color('text-secondary')" align="end center" :visible="$this->holdsText()" @click="clear" />
</Row>

@endtemplate

@script
/** What the field holds as the page opens: the query, on the results page. */
public string $query = '';

/** What the search looked among as the page opens: a MediaKind's value, on the results page. */
public int $kind = 0;

/** The field has the keyboard focus: the ring is drawn around the whole bar. */
public bool $focused = false;

/** What the user typed since; null until they do. */
public ?string $typed = null;

public function holdsText(): bool
{
    return ($this->typed ?? $this->query) !== '';
}

/** The clear button: the field is emptied, and the page stays where it is. */
public function clear(): void
{
    $this->typed = '';
}

/** Return in the field: the results for what the field holds, among the kind the results page is on. */
public function search(): void
{
    $query = trim($this->typed ?? $this->query);
    if ($query !== '') {
        $this->navigator()->go('/search', ['query' => $query, 'kind' => $this->kind]);
    }
}

@endscript
