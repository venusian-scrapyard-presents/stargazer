@template
{{-- The sidebar and the page beside it, filling whatever the layout is put in: a window, or a page's overlay --}}
<Row fill>
    <Sidebar :search="$search" :searchKind="$searchKind" />

    {{-- Page --}}
    <Column padding="0 24 24 24" fill :background="sg_color('page')">
        <Children />
    </Column>
</Row>
@endtemplate

@script
/** What the sidebar's search field holds as the page opens: the query, on the results page. */
public string $search = '';

/** What the sidebar's search looks among as the page opens: its index, on the results page. */
public int $searchKind = 0;
@endscript
