@template
{{-- Back, forward, the page's title, and the toast at the right end --}}
<Row spacing="8" padding="12 0" fill="horizontal">
    <Button font="17" :enabled="$this->navigator()->canGoBack()" @click="back">‹</Button>
    <Button font="17" :enabled="$this->navigator()->canGoForward()" @click="forward">›</Button>
    <Label font="15 bold" align="start center">{{ $title }}</Label>
    <Spacer />
    <Toast />
</Row>
@endtemplate

@script
public string $title = '';

public function back(): void
{
    $this->navigator()->back();
}

public function forward(): void
{
    $this->navigator()->forward();
}
@endscript
