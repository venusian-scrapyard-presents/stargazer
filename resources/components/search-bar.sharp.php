@template
<Row spacing="4" padding="0 8" minSize="0 28" margin="0 0 12" background="#FFFFFF14" cornerRadius="8">
    <Dropdown iconOnly :options="self::KINDS" :icons="$this->icons()" :selected="$picked ?? $kind"
              align="start center" @change="fn (int $index) => $this->picked = $index" />
    <TextInput
        borderless
        placeholder="Search"
        align="start center"
        :value="$typed ?? $query" @change="fn ($v) => $this->typed = $v" @submit="search"
    />
</Row>

@endtemplate

@script

/** What a search can look among, by the index the search page takes; each with its icon in config/icons.php. */
public const array KINDS = ['All', 'Images', 'Videos', 'Audio'];

private const array ICONS = ['search', 'images', 'videos', 'audio'];

/** What the field holds as the page opens: the query, on the results page. */
public string $query = '';

/** What the search looked among as the page opens: its index in KINDS, on the results page. */
public int $kind = 0;

/** What the user typed since; null until they do. */
public ?string $typed = null;

/** What the user picked to look among since; null until they do. */
public ?int $picked = null;

/** Return in the field: the results for what the field holds, among what is picked. */
public function search(): void
{
    $query = trim($this->typed ?? $this->query);
    if ($query !== '') {
        $this->navigator()->go('/search', ['query' => $query, 'kind' => $this->picked ?? $this->kind]);
    }
}

/** @return list<array{symbol: ?string, file: ?string}> */
public function icons(): array
{
    return array_map(static fn (string $name): array => ['symbol' => sg_icon($name), 'file' => sg_icon_file($name)], self::ICONS);
}

@endscript
