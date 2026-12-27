<div class="block-actions flex flex-wrap">
    <x-button
        :href="$element['link']['href']"
        :variant="$element['variant']"
        :target="$element['new_tab'] ? '_blank' : null"
        :rel="$element['new_tab'] ? 'noopener' : null"
    >{{ $element['link']['label'] }}</x-button>
</div>
