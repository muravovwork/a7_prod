<x-filament-widgets::widget>
    <div class="a7-dash">
        <div class="a7-dash__intro">
            <h2 class="a7-dash__title">Разделы</h2>
            <p class="a7-dash__subtitle">Быстрый переход к управлению контентом и системой</p>
        </div>

        <div class="a7-dash__grid">
            @foreach ($this->getCards() as $card)
                <a href="{{ $card['url'] }}" class="a7-dash-card">
                    <span class="a7-dash-card__icon" aria-hidden="true">
                        <x-filament::icon
                            :icon="$card['icon']"
                            class="h-6 w-6"
                        />
                    </span>

                    <span class="a7-dash-card__body">
                        <span class="a7-dash-card__label">{{ $card['label'] }}</span>
                        <span class="a7-dash-card__desc">{{ $card['description'] }}</span>
                    </span>

                    @if ($card['count'] !== null)
                        <span class="a7-dash-card__count">{{ number_format($card['count'], 0, '.', ' ') }}</span>
                    @else
                        <span class="a7-dash-card__count a7-dash-card__count--muted">→</span>
                    @endif
                </a>
            @endforeach
        </div>
    </div>
</x-filament-widgets::widget>
