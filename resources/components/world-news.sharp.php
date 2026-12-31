@template
{{-- What astronomers settled the user's stars as: one at a time, with the answer
     crossing its star beside it. A click opens the star. Arrows and dots only when there are more. --}}
<Column fill="horizontal" spacing="8">
    <Row key="case" fill="horizontal" spacing="28" align="start start" cursor="pointer" @click="open">
        <Overlay fill="horizontal" clip minSize="0 250" maxSize="0 250">
            @foreach ($news as $place => $settled)
                <Column :key="$settled->star->id" fill spacing="10" :visible="$place === $this->place()" :appear="$this->arrives()">
                    <Row spacing="10" align="start center">
                        <Label font="11 semibold" :color="sg_color('text-secondary')">OTHER WORLDS</Label>
                        <Column padding="2 8" cornerRadius="8" :background="sg_color($settled->color())">
                            <Label font="10 semibold" :color="sg_color('on-picture')">SETTLED</Label>
                        </Column>
                        <Spacer />
                    </Row>
                    <Label wrap font="24 semibold" :color="sg_color('text')">{{ $settled->headline() }}</Label>
                    <Column spacing="10" margin="8 0 0">
                        @foreach ($settled->sides() as $side => $words)
                            <Row :key="'side-'.$side" spacing="10" align="start start">
                                <Column minSize="10 10" maxSize="10 10" cornerRadius="5" margin="4 0 0" :background="sg_color($words[0])" />
                                <Column spacing="1" fill="horizontal">
                                    <Label font="13 semibold" :color="sg_color('text')">{{ $words[1] }}</Label>
                                    <Label wrap font="12" :color="sg_color('text-secondary')">{{ $words[2] }}</Label>
                                </Column>
                            </Row>
                        @endforeach
                    </Column>
                    <Spacer />
                </Column>
            @endforeach
        </Overlay>
        <Column minSize="400 0" maxSize="400 0" spacing="8">
            <WorldOpening key="answer" :star="$news[$this->place()]->star" :settled="$news[$this->place()]" :still="$still" />
        </Column>
    </Row>
    <Row key="places" spacing="6" align="center center" :visible="count($news) > 1">
        <Button style="borderless" font="17" minSize="28 24" :color="sg_color('text-secondary')" @click="previous">‹</Button>
        @foreach ($news as $place => $settled)
            <Column :key="'dot-'.$place" padding="8 4" cursor="pointer" @click="fn () => $this->turnTo($place)">
                <Column minSize="8 8" maxSize="8 8" cornerRadius="4" :background="sg_color($place === $this->place() ? 'text' : 'separator')" />
            </Column>
        @endforeach
        <Button style="borderless" font="17" minSize="28 24" :color="sg_color('text-secondary')" @click="next">›</Button>
    </Row>
</Column>
@endtemplate

@script
use Closure;
use App\Worlds\Settlement;
use Surface\Contracts\Toolkits\UI\TKTransition;

/** @var non-empty-list<Settlement> */
public array $news;

/** Something is over the page: what crosses the star waits where it is. */
public bool $still = false;

/** Run with the star's id when it is clicked. */
public ?Closure $onOpen = null;

/** The one on show, before any opened since are gone from the list. */
public int $at = 0;

/** It was turned back to: it does not come in from ahead. */
private bool $back = false;

/** @return array{TKTransition, float} one further on comes in from the right; one gone back to fades in */
public function arrives(): array
{
    return [$this->back ? TKTransition::FADE : TKTransition::MOVE_RIGHT, 0.45];
}

/** The one on show. */
public function place(): int
{
    return min($this->at, count($this->news) - 1);
}

/** Past the last is the first again. */
public function next(): void
{
    $this->turnTo(($this->place() + 1) % count($this->news));
    $this->back = false;
}

public function previous(): void
{
    $this->turnTo(($this->place() + count($this->news) - 1) % count($this->news));
    $this->back = true;
}

public function turnTo(int $place): void
{
    $this->back = $place < $this->place();
    $this->at = $place;
}

public function open(): void
{
    if (! is_null($this->onOpen)) {
        ($this->onOpen)($this->news[$this->place()]->star->id);
    }
}
@endscript
